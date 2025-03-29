<?php
/**
 * Clase para estadísticas del módulo ClientAlert
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ClientAlertStats
{
    private $db;
    private $context;
    
    public function __construct($db, $context)
    {
        $this->db = $db;
        $this->context = $context;
    }
    
    /**
     * Obtiene estadísticas generales
     */
    public function getGeneralStats()
    {
        $stats = [];
        
        // Total de alertas activas
        $stats['total_alerts'] = (int)$this->db->getValue('
            SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer_alert` 
            WHERE has_alert = 1
        ');
        
        // Total de clientes analizados
        $stats['total_customers_analyzed'] = (int)$this->db->getValue('
            SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer_alert`
        ');
        
        // Porcentaje de alertas
        $stats['alert_percentage'] = $stats['total_customers_analyzed'] > 0 
            ? round(($stats['total_alerts'] / $stats['total_customers_analyzed']) * 100, 2) 
            : 0;
        
        // Puntuación media de riesgo
        $stats['avg_risk_score'] = (float)$this->db->getValue('
            SELECT AVG(risk_score) FROM `' . _DB_PREFIX_ . 'customer_alert`
            WHERE risk_score > 0
        ');
        
        // Total de relaciones detectadas
        $stats['total_relations'] = (int)$this->db->getValue('
            SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer_alert_relation`
        ');
        
        // Distribución por nivel de riesgo
        $riskLevels = $this->db->executeS('
            SELECT 
                SUM(CASE WHEN risk_level = "alto" THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN risk_level = "medio" THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN risk_level = "bajo" THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN risk_level = "ninguno" OR risk_level IS NULL OR risk_level = "" THEN 1 ELSE 0 END) as none
            FROM `' . _DB_PREFIX_ . 'customer_alert`
        ');
        
        if ($riskLevels && isset($riskLevels[0])) {
            $stats['risk_distribution'] = [
                'high' => (int)$riskLevels[0]['high'],
                'medium' => (int)$riskLevels[0]['medium'],
                'low' => (int)$riskLevels[0]['low'],
                'none' => (int)$riskLevels[0]['none']
            ];
        } else {
            $stats['risk_distribution'] = [
                'high' => 0,
                'medium' => 0,
                'low' => 0,
                'none' => 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Obtiene estadísticas de relaciones
     */
    public function getRelationsStats()
    {
        $stats = [];
        
        // Relaciones por tipo
        $byType = $this->db->executeS('
            SELECT relation_type, COUNT(*) as count
            FROM `' . _DB_PREFIX_ . 'customer_alert_relation`
            GROUP BY relation_type
            ORDER BY count DESC
        ');
        
        $stats['by_type'] = [];
        if ($byType) {
            foreach ($byType as $type) {
                $stats['by_type'][$type['relation_type']] = (int)$type['count'];
            }
        }
        
        // Relaciones por nivel de confianza
        $byConfidence = $this->db->executeS('
            SELECT 
                SUM(CASE WHEN confidence >= 90 THEN 1 ELSE 0 END) as very_high,
                SUM(CASE WHEN confidence >= 80 AND confidence < 90 THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN confidence >= 70 AND confidence < 80 THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN confidence >= 60 AND confidence < 70 THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN confidence < 60 THEN 1 ELSE 0 END) as very_low
            FROM `' . _DB_PREFIX_ . 'customer_alert_relation`
        ');
        
        if ($byConfidence && isset($byConfidence[0])) {
            $stats['by_confidence'] = [
                'very_high' => (int)$byConfidence[0]['very_high'],
                'high' => (int)$byConfidence[0]['high'],
                'medium' => (int)$byConfidence[0]['medium'],
                'low' => (int)$byConfidence[0]['low'],
                'very_low' => (int)$byConfidence[0]['very_low']
            ];
        } else {
            $stats['by_confidence'] = [
                'very_high' => 0,
                'high' => 0,
                'medium' => 0,
                'low' => 0,
                'very_low' => 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Obtiene estadísticas de factores de riesgo
     */
    public function getRiskFactorsStats()
    {
        $factorsStats = [];
        
        $sql = 'SELECT risk_factors FROM `' . _DB_PREFIX_ . 'customer_alert` 
                WHERE risk_factors IS NOT NULL AND risk_factors != ""';
        
        $results = $this->db->executeS($sql);
        
        if ($results) {
            $allFactors = [];
            
            foreach ($results as $row) {
                $factors = explode(', ', $row['risk_factors']);
                foreach ($factors as $factor) {
                    $factor = trim($factor);
                    if (!empty($factor)) {
                        if (!isset($allFactors[$factor])) {
                            $allFactors[$factor] = 0;
                        }
                        $allFactors[$factor]++;
                    }
                }
            }
            
            // Ordenar por frecuencia
            arsort($allFactors);
            
            // Tomar los 10 más comunes
            $factorsStats = array_slice($allFactors, 0, 10, true);
        }
        
        return $factorsStats;
    }
    
    /**
     * Obtiene distribución geográfica de alertas
     */
    public function getGeoDistribution()
    {
        $geoStats = [];
        
        $sql = 'SELECT co.id_country, co.iso_code, cl.name, COUNT(DISTINCT ca.id_customer) as count
                FROM `' . _DB_PREFIX_ . 'customer_alert` ca
                JOIN `' . _DB_PREFIX_ . 'customer` c ON ca.id_customer = c.id_customer
                JOIN `' . _DB_PREFIX_ . 'address` a ON c.id_customer = a.id_customer
                JOIN `' . _DB_PREFIX_ . 'country` co ON a.id_country = co.id_country
                JOIN `' . _DB_PREFIX_ . 'country_lang` cl ON co.id_country = cl.id_country
                WHERE ca.has_alert = 1
                AND cl.id_lang = ' . (int)$this->context->language->id . '
                GROUP BY co.id_country
                ORDER BY count DESC
                LIMIT 10';
        
        $geoStats = $this->db->executeS($sql);
        
        return $geoStats ?: [];
    }
    
    /**
     * Obtiene tendencias de alertas (últimos 12 meses)
     */
    public function getAlertTrends()
    {
        $trends = [];
        
        // Obtener datos de los últimos 12 meses
        for ($i = 11; $i >= 0; $i--) {
            $date = new DateTime();
            $date->modify('-' . $i . ' months');
            $month = $date->format('Y-m');
            $monthName = $date->format('M Y');
            
            $startDate = $date->format('Y-m-01');
            $endDate = $date->format('Y-m-t');
            
            // Alertas creadas en este mes
            $alertsCount = (int)$this->db->getValue('
                SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer_alert`
                WHERE has_alert = 1
                AND date_add BETWEEN "' . $startDate . ' 00:00:00" AND "' . $endDate . ' 23:59:59"
            ');
            
            // Riesgo promedio en este mes
            $avgRisk = (float)$this->db->getValue('
                SELECT AVG(risk_score) FROM `' . _DB_PREFIX_ . 'customer_alert`
                WHERE risk_score > 0
                AND date_add BETWEEN "' . $startDate . ' 00:00:00" AND "' . $endDate . ' 23:59:59"
            ');
            
            $trends[] = [
                'month' => $month,
                'month_name' => $monthName,
                'alerts_count' => $alertsCount,
                'avg_risk' => round($avgRisk, 2)
            ];
        }
        
        return $trends;
    }
}