<?php
/**
 * Actualización a la versión 1.3.0 del módulo ClientAlert
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Actualiza a la nueva versión
 */
function upgrade_module_1_3_0($module)
{
    // Añadir campo confirmed_fraud para estadísticas de efectividad
    $sql = 'ALTER TABLE `' . _DB_PREFIX_ . 'customer_alert` 
            ADD COLUMN `confirmed_fraud` tinyint(1) DEFAULT NULL 
            COMMENT "Confirmación de fraude (1=fraude, 0=falso positivo, NULL=sin confirmar)" 
            AFTER `has_alert`';
    
    try {
        Db::getInstance()->execute($sql);
    } catch (Exception $e) {
        // Si la columna ya existe, ignorar el error
        if (!strpos($e->getMessage(), 'Duplicate column name')) {
            return false;
        }
    }
    
    // Optimizar índices para mejorar el rendimiento
    $indices = [
        'ADD INDEX `idx_customer_alert_risk` (`risk_level`, `risk_score`)',
        'ADD INDEX `idx_customer_alert_has_alert` (`has_alert`)',
        'ADD INDEX `idx_customer_alert_date` (`date_add`)'
    ];
    
    foreach ($indices as $index) {
        try {
            Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . 'customer_alert` ' . $index);
        } catch (Exception $e) {
            // Ignorar errores de índices duplicados
            if (!strpos($e->getMessage(), 'Duplicate key name')) {
                return false;
            }
        }
    }
    
    // Añadir índices a la tabla de relaciones
    $relationIndices = [
        'ADD INDEX `idx_relation_type` (`relation_type`, `confidence`)',
        'ADD INDEX `idx_relation_customers` (`id_customer`, `id_related_customer`)'
    ];
    
    foreach ($relationIndices as $index) {
        try {
            Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . 'customer_alert_relation` ' . $index);
        } catch (Exception $e) {
            // Ignorar errores de índices duplicados
            if (!strpos($e->getMessage(), 'Duplicate key name')) {
                return false;
            }
        }
    }
    
    // Actualizar la configuración
    Configuration::updateValue('CLIENTALERT_EMAIL_NOTIFICATIONS', 1);
    Configuration::updateValue('CLIENTALERT_CONFIDENCE_THRESHOLD', 80);
    Configuration::updateValue('CLIENTALERT_AUTO_ACTIVATE_ALERTS', 1);
    
    return $module->registerHook('actionAdminControllerSetMedia') &&
           $module->registerHook('displayAdminOrderMainBottom');
}