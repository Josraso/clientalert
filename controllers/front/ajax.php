<?php
/**
 * Controlador AJAX mejorado para el módulo ClientAlert
 * Con mayor seguridad y validación
 */

// Incluir archivos necesarios de PrestaShop
require_once(dirname(__FILE__) . '/../../config/config.inc.php');
require_once(dirname(__FILE__) . '/../../init.php');

// Incluir Token de CSRF
require_once(_PS_MODULE_DIR_ . 'clientalert/clientalert.php');

// Verificar token CSRF para prevenir ataques
$token = Tools::getValue('token');
$expectedToken = Tools::encrypt(_PS_MODULE_DIR_ . 'clientalert/' . Context::getContext()->employee->id);

if (!Tools::isSubmit('ajax') || empty($token) || !hash_equals($expectedToken, $token)) {
    header('HTTP/1.1 403 Forbidden');
    die(json_encode([
        'success' => false,
        'message' => 'Acceso denegado. Token inválido.'
    ]));
}

// Verificar que la sesión de empleado está activa
$context = Context::getContext();
if (!$context->employee->isLoggedBack()) {
    header('HTTP/1.1 403 Forbidden');
    die(json_encode([
        'success' => false,
        'message' => 'Acceso denegado. Sesión inválida.'
    ]));
}

// Obtener y validar parámetros
$idCustomer = (int)Tools::getValue('id_customer');
$hasAlert = (int)Tools::getValue('has_alert');
$alertMessage = pSQL(Tools::getValue('alert_message', ''));

// Verificar ID de cliente
if (!$idCustomer) {
    header('HTTP/1.1 400 Bad Request');
    die(json_encode([
        'success' => false,
        'message' => 'ID de cliente no válido'
    ]));
}

// Verificar que el cliente existe
$customer = new Customer($idCustomer);
if (!Validate::isLoadedObject($customer)) {
    header('HTTP/1.1 404 Not Found');
    die(json_encode([
        'success' => false,
        'message' => 'Cliente no encontrado'
    ]));
}

// Validar valor de alerta
if (!in_array($hasAlert, [0, 1])) {
    $hasAlert = 0;
}

// Limitar longitud del mensaje de alerta
if (Tools::strlen($alertMessage) > 1000) {
    $alertMessage = Tools::substr($alertMessage, 0, 1000);
}

$success = false;
$db = Db::getInstance();

try {
    // Iniciar transacción para asegurar la integridad de los datos
    $db->execute('START TRANSACTION');
    
    // Verificar si ya existe un registro para este cliente
    $exists = $db->getValue(
        'SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_alert` WHERE id_customer = ' . $idCustomer
    );

    if ($exists) {
        // Actualizar registro existente
        $success = $db->update(
            'customer_alert',
            [
                'has_alert' => $hasAlert,
                'alert_message' => $alertMessage,
                'date_upd' => date('Y-m-d H:i:s')
            ],
            'id_customer = ' . $idCustomer
        );
    } else {
        // Crear nuevo registro
        $success = $db->insert(
            'customer_alert',
            [
                'id_customer' => $idCustomer,
                'has_alert' => $hasAlert,
                'alert_message' => $alertMessage,
                'risk_score' => 0,
                'risk_level' => '',
                'date_add' => date('Y-m-d H:i:s'),
                'date_upd' => date('Y-m-d H:i:s')
            ]
        );
    }
    
    // Registrar en log de actividad si es exitoso
    if ($success) {
        $action = $exists ? 'update' : 'create';
        Logger::addLog(
            sprintf('ClientAlert: %s alerta para cliente #%d por empleado #%d', 
                    $action, 
                    $idCustomer, 
                    $context->employee->id),
            1, // Severidad
            null, // Objeto_type
            $idCustomer, // Object_id
            true, // Object_id existe
            true // Permitir duplicados
        );
        
        $db->execute('COMMIT');
    } else {
        $db->execute('ROLLBACK');
    }
} catch (Exception $e) {
    $db->execute('ROLLBACK');
    Logger::addLog('ClientAlert Error: ' . $e->getMessage(), 3);
    $success = false;
}

// Enviar respuesta JSON
header('Content-Type: application/json');
die(json_encode([
    'success' => (bool)$success,
    'message' => $success ? 'Alerta guardada correctamente' : 'Error al guardar la alerta',
    'timestamp' => date('Y-m-d H:i:s')
]));