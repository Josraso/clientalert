<?php
/**
 * Módulo de Alertas de Cliente para PrestaShop
 * Versión mejorada con sistema de detección de clientes relacionados
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__).'/classes/ClientAlertRisk.php';

class ClientAlert extends Module
{
    public function __construct()
    {
        $this->name = 'clientalert';
        $this->tab = 'administration';
        $this->version = '1.2.0';
        $this->author = 'JosRaSo';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Alertas de Cliente');
        $this->description = $this->l('Permite marcar clientes con alertas y mostrar notificaciones en sus pedidos, con detección de clientes relacionados');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => '8.99.99'];
    }

    public function install()
    {
        return parent::install() &&
            $this->installDB() &&
            $this->registerHook('displayAdminCustomers') &&
            $this->registerHook('displayAdminOrder') && 
            $this->registerHook('displayBackOfficeHeader') &&
            $this->registerHook('displayAdminOrderTop') &&
            // Hooks para detección de clientes relacionados
            $this->registerHook('actionCustomerAccountAdd') &&
            $this->registerHook('actionValidateOrder') &&
            $this->registerHook('actionFrontControllerSetMedia');
    }

    public function uninstall()
    {
        return parent::uninstall() && $this->uninstallDB();
    }

    /**
     * Exporta estadísticas en formato CSV
     * 
     * @return void
     */
    public function exportStatisticsCSV()
    {
        // Crear objeto de estadísticas
        require_once dirname(__FILE__).'/classes/ClientAlertStats.php';
        $statsObj = new ClientAlertStats(Db::getInstance(), $this->context);
        $generalStats = $statsObj->getGeneralStats();
        $relationStats = $statsObj->getRelationsStats();
        $factorStats = $statsObj->getRiskFactorsStats();
        $geoStats = $statsObj->getGeoDistribution();
        
        // Preparar datos para CSV
        $data = [];
        
        // Información general
        $data[] = ['ESTADÍSTICAS GENERALES - ' . Configuration::get('PS_SHOP_NAME')];
        $data[] = ['Fecha de exportación', date('Y-m-d H:i:s')];
        $data[] = [''];
        
        $data[] = ['Total alertas activas', $generalStats['total_alerts']];
        $data[] = ['Total clientes analizados', $generalStats['total_customers_analyzed']];
        $data[] = ['Porcentaje de alertas', $generalStats['alert_percentage'] . '%'];
        $data[] = ['Puntuación media de riesgo', $generalStats['avg_risk_score']];
        $data[] = ['Total relaciones detectadas', $generalStats['total_relations']];
        $data[] = [''];
        
        // Distribución por nivel de riesgo
        $data[] = ['NIVELES DE RIESGO'];
        $data[] = ['Alto', $generalStats['risk_distribution']['high']];
        $data[] = ['Medio', $generalStats['risk_distribution']['medium']];
        $data[] = ['Bajo', $generalStats['risk_distribution']['low']];
        $data[] = ['Ninguno', $generalStats['risk_distribution']['none']];
        $data[] = [''];
        
        // Factores de riesgo
        $data[] = ['FACTORES DE RIESGO'];
        $data[] = ['Factor', 'Ocurrencias'];
        foreach ($factorStats as $factor => $count) {
            $data[] = [$factor, $count];
        }
        $data[] = [''];
        
        // Tipos de relaciones
        $data[] = ['TIPOS DE RELACIONES'];
        $data[] = ['Tipo', 'Cantidad'];
        foreach ($relationStats['by_type'] as $type => $count) {
            $friendlyType = $this->getFriendlyRelationType($type);
            $data[] = [$friendlyType, $count];
        }
        $data[] = [''];
        
        // Distribución geográfica
        if (!empty($geoStats)) {
            $data[] = ['DISTRIBUCIÓN GEOGRÁFICA'];
            $data[] = ['País', 'Código', 'Cantidad'];
            foreach ($geoStats as $country) {
                $data[] = [$country['name'], $country['iso_code'], $country['count']];
            }
        }
        
        // Generar CSV
        $filename = 'estadisticas_alertas_' . date('Ymd_His') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        
        // Establecer la codificación UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM para UTF-8
        
        foreach ($data as $row) {
            fputcsv($output, $row, ';');
        }
        
        fclose($output);
        exit;
    }

    /**
     * Obtiene nombre amigable para tipo de relación
     * 
     * @param string $type Tipo de relación
     * @return string Nombre amigable
     */
private function getFriendlyRelationType($type)
{
    $types = [
        'ip_match' => 'Coincidencia de IP',
        'fingerprint_match' => 'Mismo dispositivo/navegador',
        'phone_match' => 'Coincidencia de teléfono',
        'address_match' => 'Coincidencia de dirección',
        'name_similarity' => 'Similitud en nombre',
        'email_domain_match' => 'Mismo dominio de email',
        'dni_match' => 'Documento de identidad (DNI) idéntico'
    ];
    
    return isset($types[$type]) ? $types[$type] : $type;
}

    /**
     * Instala la tabla en la base de datos
     */
    protected function installDB()
    {
        $return = true;
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'customer_alert` (
            `id_customer` int(10) unsigned NOT NULL,
            `has_alert` tinyint(1) NOT NULL DEFAULT 0,
            `alert_message` text,
            `risk_score` int(11) DEFAULT 0,
            `risk_level` varchar(20) DEFAULT NULL,
            `risk_factors` text,
            `ip_address` varchar(45) DEFAULT NULL,
            `browser_fingerprint` varchar(255) DEFAULT NULL,
            `confirmed_fraud` tinyint(1) DEFAULT NULL,
            `date_add` datetime NOT NULL,
            `date_upd` datetime NOT NULL,
            PRIMARY KEY (`id_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        $return &= Db::getInstance()->execute($sql);

        // Crear tabla para relaciones entre clientes
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'customer_alert_relation` (
            `id_relation` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `id_customer` int(10) unsigned NOT NULL,
            `id_related_customer` int(10) unsigned NOT NULL,
            `relation_type` varchar(50) NOT NULL,
            `confidence` int(3) NOT NULL DEFAULT 0,
            `date_add` datetime NOT NULL,
            PRIMARY KEY (`id_relation`),
            KEY `id_customer` (`id_customer`),
            KEY `id_related_customer` (`id_related_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        $return &= Db::getInstance()->execute($sql);

        // Valores de configuración por defecto
        Configuration::updateValue('CLIENTALERT_EMAIL_NOTIFICATIONS', 0);
        Configuration::updateValue('CLIENTALERT_NOTIFICATION_EMAIL', '');
        Configuration::updateValue('CLIENTALERT_MIN_SCORE_ALERT', 30);

        return $return;
    }

    /**
     * Desinstala la tabla de la base de datos
     */
    protected function uninstallDB()
    {
        $sql = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'customer_alert`';
        $result = Db::getInstance()->execute($sql);
        
        $sql = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'customer_alert_relation`';
        $result &= Db::getInstance()->execute($sql);
        
        // Eliminar configuraciones
        Configuration::deleteByName('CLIENTALERT_EMAIL_NOTIFICATIONS');
        Configuration::deleteByName('CLIENTALERT_NOTIFICATION_EMAIL');
        Configuration::deleteByName('CLIENTALERT_MIN_SCORE_ALERT');
        
        return $result;
    }

    /**
     * Hook para incluir CSS y JS en el backoffice
     */
    public function hookDisplayBackOfficeHeader()
    {
        $controller = $this->context->controller->controller_name;
        
        // Cargar en páginas relevantes
        if (in_array($controller, ['AdminCustomers', 'AdminOrders', 'AdminModules'])) {
            $this->context->controller->addCSS($this->_path . 'views/css/clientalert.css');
            
            // Cargar JS solo en la página de configuración del módulo
            if ($controller == 'AdminModules' && Tools::getValue('configure') == $this->name) {
                $this->context->controller->addJS($this->_path . 'views/js/clientalert-admin.js');
                // Añadir Chart.js para las estadísticas
                $this->context->controller->addJS('https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js');
            }
        }
    }

    /**
     * Hook para incluir JS en el front-office para recoger fingerprint
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        if ($this->context->controller->php_self == 'authentication' ||
            $this->context->controller->php_self == 'order-confirmation' ||
            $this->context->controller->php_self == 'order') {
            $this->context->controller->registerJavascript(
                'clientalert-fingerprint',
                'modules/'.$this->name.'/views/js/fingerprint.js',
                ['position' => 'bottom', 'priority' => 150]
            );
        }
    }

    /**
     * Hook para mostrar el panel de alerta en la ficha del cliente
     */
    public function hookDisplayAdminCustomers($params)
    {
        if (!isset($params['id_customer'])) {
            return '';
        }

        $id_customer = (int)$params['id_customer'];
        
        // Procesar el formulario si se envió
        $saved = false;
        $error = false;
        
        if (Tools::isSubmit('submit_client_alert')) {
            $hasAlert = (int)Tools::getValue('has_alert');
            $alertMessage = pSQL(Tools::getValue('alert_message', ''));
            
            $saved = $this->saveClientAlert($id_customer, $hasAlert, $alertMessage, Tools::getRemoteAddr());
            
            if (!$saved) {
                $error = true;
            }
        }
        
        // Obtener datos de alerta del cliente
        $current_alert = $this->getClientAlertData($id_customer);
        
        // Obtener relaciones con otros clientes
        $relations = $this->getCustomerRelations($id_customer);
        
        $this->context->smarty->assign([
            'id_customer' => $id_customer,
            'has_alert' => $current_alert['has_alert'],
            'alert_message' => $current_alert['alert_message'],
            'risk_score' => isset($current_alert['risk_score']) ? $current_alert['risk_score'] : 0,
            'risk_level' => isset($current_alert['risk_level']) ? $current_alert['risk_level'] : '',
            'risk_factors' => isset($current_alert['risk_factors']) ? $current_alert['risk_factors'] : '',
            'customer_relations' => $relations,
            'client_alert_saved' => $saved,
            'client_alert_error' => $error,
            'current_url' => $_SERVER['REQUEST_URI'],
            'link' => $this->context->link
        ]);
        
        return $this->display(__FILE__, 'views/templates/admin/customer_alert.tpl');
    }

    /**
     * Hook para mostrar la alerta en la parte superior de la página de pedido
     */
    public function hookDisplayAdminOrderTop($params)
    {
        // Este hook se ejecuta en la parte superior de la página de pedido
        return $this->displayOrderAlert($params);
    }

    /**
     * Hook para mostrar la alerta en la página de pedido (posición antigua)
     * Mantenemos este hook por compatibilidad
     */
    public function hookDisplayAdminOrder($params)
    {
        // La versión 1.7.7+ ya tiene el hook DisplayAdminOrderTop
        // Verificamos si ya se mostró la alerta arriba para no mostrarla dos veces
        $controller = $this->context->controller->controller_name;
        if ($controller == 'AdminOrders' && method_exists($this->context->controller, 'isPrestaShop177')) {
            if ($this->context->controller->isPrestaShop177()) {
                return ''; // La alerta ya se mostrará arriba en PS 1.7.7+
            }
        }
        
        // Para versiones anteriores o si no podemos detectar, mostramos aquí
        return $this->displayOrderAlert($params);
    }
    
    /**
     * Función común para mostrar la alerta en páginas de pedido
     */
    protected function displayOrderAlert($params)
    {
        $id_order = 0;
        
        // Compatibilidad con diferentes versiones de PS
        if (isset($params['id_order'])) {
            $id_order = (int)$params['id_order'];
        } else {
            $id_order = (int)Tools::getValue('id_order');
        }
        
        if (!$id_order) {
            return '';
        }
        
        // Obtener cliente del pedido
        $order = new Order($id_order);
        $id_customer = (int)$order->id_customer;
        
        // Verificar si tiene alerta
        $current_alert = $this->getClientAlertData($id_customer);
        
        if (!$current_alert['has_alert']) {
            // Verificar si es un cliente con relaciones a clientes alertados
            $related_alerts = $this->getRelatedCustomerAlerts($id_customer);
            if (empty($related_alerts)) {
                return '';
            }
            
            // Si hay relaciones, mostrar alerta especial
            $customer = new Customer($id_customer);
            
            $this->context->smarty->assign([
                'customer_name' => $customer->firstname . ' ' . $customer->lastname,
                'customer_id' => $id_customer,
                'alert_message' => $this->l('Este cliente podría estar relacionado con clientes marcados con alertas'),
                'related_alerts' => $related_alerts,
                'is_related_alert' => true,
                'link' => $this->context->link
            ]);
            
            return $this->display(__FILE__, 'views/templates/admin/order_alert.tpl');
        }
        
        // Obtener datos del cliente
        $customer = new Customer($id_customer);
        
        $this->context->smarty->assign([
            'customer_name' => $customer->firstname . ' ' . $customer->lastname,
			'customer_id' => $id_customer,
            'alert_message' => $current_alert['alert_message'],
            'is_related_alert' => false,
            'risk_level' => isset($current_alert['risk_level']) ? $current_alert['risk_level'] : '',
            'risk_score' => isset($current_alert['risk_score']) ? $current_alert['risk_score'] : 0,
            'link' => $this->context->link
        ]);
        
        return $this->display(__FILE__, 'views/templates/admin/order_alert.tpl');
    }
    
    /**
     * Hook para analizar nuevo cliente
     */
    public function hookActionCustomerAccountAdd($params)
    {
        if (isset($params['newCustomer'])) {
            $newCustomer = $params['newCustomer'];
            
            // Obtener la dirección IP y el fingerprint
            $ip = Tools::getRemoteAddr();
            $fingerprint = isset($_COOKIE['browser_fingerprint']) ? pSQL($_COOKIE['browser_fingerprint']) : null;
            
            // Analizar riesgo del nuevo cliente
            $riskAnalyzer = new ClientAlertRisk(Db::getInstance(), $this->context);
            $riskResult = $riskAnalyzer->calculateRiskScore($newCustomer, $ip, $fingerprint);
            
            // Obtener umbral mínimo de puntuación para alertar
            $minScoreAlert = (int)Configuration::get('CLIENTALERT_MIN_SCORE_ALERT', 30);
            
            // Si el riesgo supera el umbral, crear alerta automática
            if ($riskResult['score'] >= $minScoreAlert) {
                $alertMessage = $this->l('ALERTA AUTOMÁTICA: Cliente con nivel de riesgo ') . 
                               $riskResult['risk_level'] . ' (' . 
                               implode(', ', $riskResult['factors']) . ')';
                
                $this->saveClientAlert(
                    $newCustomer->id, 
                    1, 
                    $alertMessage, 
                    $ip, 
                    $fingerprint,
                    $riskResult['score'],
                    $riskResult['risk_level'],
                    implode(', ', $riskResult['factors'])
                );
                
                // Guardar relaciones detectadas
                if (isset($riskResult['relations']) && !empty($riskResult['relations'])) {
                    foreach ($riskResult['relations'] as $relation) {
                        $this->saveCustomerRelation(
                            $newCustomer->id,
                            $relation['id_customer'],
                            $relation['type'],
                            $relation['confidence']
                        );
                    }
                }
                
                // Enviar notificación al administrador si está activada
                if ((int)Configuration::get('CLIENTALERT_EMAIL_NOTIFICATIONS', 0)) {
                    $this->sendAlertNotification(
                        $newCustomer, 
                        $alertMessage, 
                        $riskResult['risk_level']
                    );
                }
            } else {
                // Incluso si el riesgo es bajo, almacenamos la puntuación
                $this->saveRiskData(
                    $newCustomer->id,
                    $riskResult['score'],
                    $riskResult['risk_level'],
                    implode(', ', $riskResult['factors']),
                    $ip,
                    $fingerprint
                );
                
                // Guardar relaciones detectadas para futura referencia
                if (isset($riskResult['relations']) && !empty($riskResult['relations'])) {
                    foreach ($riskResult['relations'] as $relation) {
                        $this->saveCustomerRelation(
                            $newCustomer->id,
                            $relation['id_customer'],
                            $relation['type'],
                            $relation['confidence']
                        );
                    }
                }
            }
        }
    }
    
    /**
     * Hook tras crear un objeto cliente
     * Este método es necesario porque registramos el hook en install()
     */
    public function hookActionObjectCustomerAddAfter($params)
    {
        // Este hook ya está cubierto por actionCustomerAccountAdd, 
        // así que podemos dejarlo vacío o simplemente llamar al otro método
        if (isset($params['object']) && $params['object'] instanceof Customer) {
            $this->hookActionCustomerAccountAdd(['newCustomer' => $params['object']]);
        }
    }
    
    /**
     * Hook para analizar pedido nuevo
     */
    public function hookActionValidateOrder($params)
    {
        $order = $params['order'];
        $cart = $params['cart'];
        $customer = new Customer($cart->id_customer);
        
        // Si el cliente ya tiene una alerta, no es necesario hacer más comprobaciones
        $current_alert = $this->getClientAlertData($customer->id);
        if ($current_alert['has_alert']) {
            return;
        }
        
        // Obtener la dirección IP y el fingerprint
        $ip = Tools::getRemoteAddr();
        $fingerprint = isset($_COOKIE['browser_fingerprint']) ? pSQL($_COOKIE['browser_fingerprint']) : null;
        
        // Analizar riesgo al realizar el pedido
        $riskAnalyzer = new ClientAlertRisk(Db::getInstance(), $this->context);
        $riskResult = $riskAnalyzer->calculateRiskScore($customer, $ip, $fingerprint);
        
        // Actualizar los datos de riesgo
        $this->saveRiskData(
            $customer->id,
            $riskResult['score'],
            $riskResult['risk_level'],
            implode(', ', $riskResult['factors']),
            $ip,
            $fingerprint
        );
        
        // Obtener umbral mínimo de puntuación para alertar
        $minScoreAlert = (int)Configuration::get('CLIENTALERT_MIN_SCORE_ALERT', 30);
        
        // Si el riesgo supera el umbral, crear alerta automática
        if ($riskResult['score'] >= $minScoreAlert) {
            $alertMessage = $this->l('ALERTA AUTOMÁTICA EN PEDIDO: Cliente con nivel de riesgo alto ') . 
                          '(' . implode(', ', $riskResult['factors']) . ')';
            
            $this->saveClientAlert(
                $customer->id, 
                1, 
                $alertMessage, 
                $ip, 
                $fingerprint,
                $riskResult['score'],
                $riskResult['risk_level'],
                implode(', ', $riskResult['factors'])
            );
            
            // Guardar relaciones detectadas
            if (isset($riskResult['relations']) && !empty($riskResult['relations'])) {
                foreach ($riskResult['relations'] as $relation) {
                    $this->saveCustomerRelation(
                        $customer->id,
                        $relation['id_customer'],
                        $relation['type'],
                        $relation['confidence']
                    );
                }
            }
            
            // Enviar notificación al administrador si está activada
            if ((int)Configuration::get('CLIENTALERT_EMAIL_NOTIFICATIONS', 0)) {
                $this->sendAlertNotification(
                    $customer, 
                    $alertMessage . ' - ' . $this->l('Pedido #') . $order->id, 
                    $riskResult['risk_level']
                );
            }
        }
    }
    
    /**
     * Guarda la alerta de un cliente
     */
    protected function saveClientAlert($idCustomer, $hasAlert, $alertMessage, $ip = null, $fingerprint = null, $riskScore = 0, $riskLevel = '', $riskFactors = '')
    {
        $idCustomer = (int)$idCustomer;
        
        // Verificar si ya existe un registro para este cliente
        $exists = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_alert` WHERE id_customer = ' . $idCustomer
        );
        
        if ($exists) {
            // Actualizar registro existente
            return Db::getInstance()->update(
                'customer_alert',
                [
                    'has_alert' => $hasAlert,
                    'alert_message' => $alertMessage,
                    'risk_score' => (int)$riskScore,
                    'risk_level' => pSQL($riskLevel),
                    'risk_factors' => pSQL($riskFactors),
                    'ip_address' => pSQL($ip),
                    'browser_fingerprint' => pSQL($fingerprint),
                    'date_upd' => date('Y-m-d H:i:s')
                ],
                'id_customer = ' . $idCustomer
            );
        } else {
            // Crear nuevo registro
            return Db::getInstance()->insert(
                'customer_alert',
                [
                    'id_customer' => $idCustomer,
                    'has_alert' => $hasAlert,
                    'alert_message' => $alertMessage,
                    'risk_score' => (int)$riskScore,
                    'risk_level' => pSQL($riskLevel),
                    'risk_factors' => pSQL($riskFactors),
                    'ip_address' => pSQL($ip),
                    'browser_fingerprint' => pSQL($fingerprint),
                    'date_add' => date('Y-m-d H:i:s'),
                    'date_upd' => date('Y-m-d H:i:s')
                ]
            );
        }
    }
    
    /**
     * Guarda solo los datos de riesgo sin modificar la alerta
     */
    protected function saveRiskData($idCustomer, $riskScore, $riskLevel, $riskFactors, $ip = null, $fingerprint = null)
    {
        $idCustomer = (int)$idCustomer;
        
        // Verificar si ya existe un registro para este cliente
        $exists = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_alert` WHERE id_customer = ' . $idCustomer
        );
        
        if ($exists) {
            // Actualizar registro existente
            return Db::getInstance()->update(
                'customer_alert',
                [
                    'risk_score' => (int)$riskScore,
                    'risk_level' => pSQL($riskLevel),
                    'risk_factors' => pSQL($riskFactors),
                    'ip_address' => pSQL($ip),
                    'browser_fingerprint' => pSQL($fingerprint),
                    'date_upd' => date('Y-m-d H:i:s')
                ],
                'id_customer = ' . $idCustomer
            );
        } else {
            // Crear nuevo registro
            return Db::getInstance()->insert(
                'customer_alert',
                [
                    'id_customer' => $idCustomer,
                    'has_alert' => 0,
                    'alert_message' => '',
                    'risk_score' => (int)$riskScore,
                    'risk_level' => pSQL($riskLevel),
                    'risk_factors' => pSQL($riskFactors),
                    'ip_address' => pSQL($ip),
                    'browser_fingerprint' => pSQL($fingerprint),
                    'date_add' => date('Y-m-d H:i:s'),
                    'date_upd' => date('Y-m-d H:i:s')
                ]
            );
        }
    }
    
    /**
     * Guardar relación entre clientes
     */
    protected function saveCustomerRelation($idCustomer, $idRelatedCustomer, $relationType, $confidence = 50)
    {
        $idCustomer = (int)$idCustomer;
        $idRelatedCustomer = (int)$idRelatedCustomer;
        
        // Evitar guardar relación con uno mismo
        if ($idCustomer == $idRelatedCustomer) {
            return false;
        }
        
        // Verificar si ya existe esta relación
        $exists = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_alert_relation` 
             WHERE id_customer = ' . $idCustomer . ' 
             AND id_related_customer = ' . $idRelatedCustomer . '
             AND relation_type = "' . pSQL($relationType) . '"'
        );
        
        if ($exists) {
            // Actualizar confianza si ya existe
            return Db::getInstance()->update(
                'customer_alert_relation',
                [
                    'confidence' => (int)$confidence,
                    'date_add' => date('Y-m-d H:i:s')
                ],
                'id_customer = ' . $idCustomer . ' 
                 AND id_related_customer = ' . $idRelatedCustomer . '
                 AND relation_type = "' . pSQL($relationType) . '"'
            );
        } else {
            // Crear nueva relación
            return Db::getInstance()->insert(
                'customer_alert_relation',
                [
                    'id_customer' => $idCustomer,
                    'id_related_customer' => $idRelatedCustomer,
                    'relation_type' => pSQL($relationType),
                    'confidence' => (int)$confidence,
                    'date_add' => date('Y-m-d H:i:s')
                ]
            );
        }
    }
    
    /**
     * Obtiene los datos de alerta de un cliente
     */
    protected function getClientAlertData($idCustomer)
    {
        $idCustomer = (int)$idCustomer;
        
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'customer_alert` 
                WHERE id_customer = ' . $idCustomer;
        $result = Db::getInstance()->getRow($sql);
        
        if (!$result) {
            return array(
                'has_alert' => false,
                'alert_message' => '',
                'risk_score' => 0,
                'risk_level' => '',
                'risk_factors' => '',
                'confirmed_fraud' => null
            );
        }
        
        return array(
            'has_alert' => (bool)$result['has_alert'],
            'alert_message' => $result['alert_message'],
            'risk_score' => (int)$result['risk_score'],
            'risk_level' => $result['risk_level'],
            'risk_factors' => $result['risk_factors'],
            'ip_address' => $result['ip_address'],
            'browser_fingerprint' => $result['browser_fingerprint'],
            'confirmed_fraud' => isset($result['confirmed_fraud']) ? $result['confirmed_fraud'] : null
        );
    }
    
    /**
     * Obtiene las relaciones de un cliente
     */
    protected function getCustomerRelations($idCustomer)
    {
        $idCustomer = (int)$idCustomer;
        
        $sql = 'SELECT r.*, c.firstname, c.lastname, c.email, ca.has_alert, ca.alert_message
                FROM `' . _DB_PREFIX_ . 'customer_alert_relation` r
                JOIN `' . _DB_PREFIX_ . 'customer` c ON r.id_related_customer = c.id_customer
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE r.id_customer = ' . $idCustomer . '
                ORDER BY r.confidence DESC';
        
        $results = Db::getInstance()->executeS($sql);
        
        if (!$results) {
            return [];
        }
        
        return $results;
    }
    
    /**
     * Obtiene alertas de clientes relacionados
     */
    protected function getRelatedCustomerAlerts($idCustomer)
    {
        $idCustomer = (int)$idCustomer;
        
        $sql = 'SELECT r.*, c.firstname, c.lastname, c.email, ca.alert_message
                FROM `' . _DB_PREFIX_ . 'customer_alert_relation` r
                JOIN `' . _DB_PREFIX_ . 'customer` c ON r.id_related_customer = c.id_customer
                JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE r.id_customer = ' . $idCustomer . '
                AND ca.has_alert = 1
                ORDER BY r.confidence DESC';
        
        $results = Db::getInstance()->executeS($sql);
        
        if (!$results) {
            return [];
        }
        
        return $results;
    }
    
    /**
     * Envía una notificación por email al administrador
     */
    protected function sendAlertNotification($customer, $alertMessage, $riskLevel)
    {
        // Verificar si las notificaciones están activadas
        if (!(int)Configuration::get('CLIENTALERT_EMAIL_NOTIFICATIONS', 0)) {
            return false;
        }
        
        // Obtener email para notificaciones
        $email = Configuration::get('CLIENTALERT_NOTIFICATION_EMAIL');
        
        // Si no hay email configurado, usar el de la tienda
        if (empty($email)) {
            $emails = explode(',', Configuration::get('PS_SHOP_EMAIL'));
            $email = trim($emails[0]);
            
            // Si sigue sin haber email, usar el del primer empleado
            if (empty($email)) {
                $employees = Employee::getEmployeesByProfile(1, true);
                if (!empty($employees) && isset($employees[0]['email'])) {
                    $email = $employees[0]['email'];
                }
            }
        }
        
        if (empty($email)) {
            return false;
        }
        
        $subject = '[' . Configuration::get('PS_SHOP_NAME') . '] ' . 
                   $this->l('Alerta: Cliente con riesgo ') . strtoupper($riskLevel);
        
        $templateVars = [
            '{shop_name}' => Configuration::get('PS_SHOP_NAME'),
            '{customer_name}' => $customer->firstname . ' ' . $customer->lastname,
            '{customer_email}' => $customer->email,
            '{customer_id}' => $customer->id,
            '{alert_message}' => $alertMessage,
            '{risk_level}' => strtoupper($riskLevel),
            '{customer_url}' => $this->context->link->getAdminLink('AdminCustomers', true, [], ['viewcustomer' => 1, 'id_customer' => (int)$customer->id])
        ];
        
        return Mail::send(
            (int)Configuration::get('PS_LANG_DEFAULT'),
            'alert_notification',
            $subject,
            $templateVars,
            $email,
            null,
            null,
            null,
            null,
            null,
            dirname(__FILE__).'/mails/',
            false,
            (int)$this->context->shop->id
        );
    }
    
    /**
 * Renderiza la página de configuración del módulo
 */
public function getContent()
{
    $output = '';
    
    // Obtener pestaña actual para navegación
    $currentTab = Tools::getValue('current_tab', 'tab-alerts');
    
    // Obtener página actual para paginación
    $currentPage = (int)Tools::getValue('page', 1);
    if ($currentPage < 1) {
        $currentPage = 1;
    }
    
    // Ver relaciones de un cliente específico
    if (Tools::isSubmit('view_relations') && $idCustomer = (int)Tools::getValue('id_customer')) {
        $customer = new Customer($idCustomer);
        if (Validate::isLoadedObject($customer)) {
            $relations = $this->getCustomerRelations($idCustomer);
            
            $this->context->smarty->assign([
                'viewing_relations' => true,
                'relation_customer' => [
                    'id' => $customer->id,
                    'name' => $customer->firstname . ' ' . $customer->lastname,
                    'email' => $customer->email
                ],
                'relations' => $relations,
                'back_url' => $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name,
                'link' => $this->context->link,
                'current_url' => $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name
            ]);
            
            // Renderizar la plantilla de relaciones
            $output .= $this->display(__FILE__, 'views/templates/admin/customer_relations.tpl');
            return $output;
        }
    }

    // Exportar estadísticas
    if (Tools::isSubmit('export_stats')) {
        $this->exportStatisticsCSV();
    }

    // Activar alerta para un cliente relacionado
    if (Tools::isSubmit('activate_alert') && $idCustomer = (int)Tools::getValue('id_customer')) {
        $alertData = $this->getClientAlertData($idCustomer);
        if ($this->saveClientAlert(
            $idCustomer,
            1, // Activar
            $this->l('Cliente relacionado con otros clientes problemáticos'),
            $alertData['ip_address'],
            $alertData['browser_fingerprint'],
            $alertData['risk_score'],
            $alertData['risk_level'],
            $alertData['risk_factors']
        )) {
            $output .= $this->displayConfirmation($this->l('Alerta activada correctamente'));
        } else {
            $output .= $this->displayError($this->l('Error al activar la alerta'));
        }
    }
    
    // Procesar las acciones masivas
    if (Tools::isSubmit('clientalert_bulk_action')) {
        $action = Tools::getValue('clientalert_bulk_action');
        $selectedCustomers = Tools::getValue('clientalert_customer_select', []);
        
        if (!empty($selectedCustomers)) {
            switch ($action) {
                case 'delete':
                    foreach ($selectedCustomers as $idCustomer) {
                        Db::getInstance()->delete('customer_alert', 'id_customer = ' . (int)$idCustomer);
                    }
                    $output .= $this->displayConfirmation($this->l('Alertas eliminadas correctamente'));
                    break;
                    
                case 'enable':
                    foreach ($selectedCustomers as $idCustomer) {
                        $alertData = $this->getClientAlertData((int)$idCustomer);
                        $this->saveClientAlert(
                            (int)$idCustomer, 
                            1, 
                            $alertData['alert_message'] ?: $this->l('Cliente marcado con alerta'),
                            $alertData['ip_address'],
                            $alertData['browser_fingerprint'],
                            $alertData['risk_score'],
                            $alertData['risk_level'],
                            $alertData['risk_factors']
                        );
                    }
                    $output .= $this->displayConfirmation($this->l('Alertas activadas correctamente'));
                    break;
                    
                case 'disable':
                    foreach ($selectedCustomers as $idCustomer) {
                        $alertData = $this->getClientAlertData((int)$idCustomer);
                        $this->saveClientAlert(
                            (int)$idCustomer, 
                            0, 
                            $alertData['alert_message'],
                            $alertData['ip_address'],
                            $alertData['browser_fingerprint'],
                            $alertData['risk_score'],
                            $alertData['risk_level'],
                            $alertData['risk_factors']
                        );
                    }
                    $output .= $this->displayConfirmation($this->l('Alertas desactivadas correctamente'));
                    break;
            }
        } else {
            $output .= $this->displayError($this->l('No se seleccionaron clientes'));
        }
    }
    
    // Procesar acción individual
    if (Tools::isSubmit('clientalert_edit_submit')) {
        $idCustomer = (int)Tools::getValue('id_customer');
        $hasAlert = (int)Tools::getValue('has_alert');
        $alertMessage = pSQL(Tools::getValue('alert_message', ''));
        $confirmedFraud = Tools::getValue('confirmed_fraud') !== '' ? (int)Tools::getValue('confirmed_fraud') : null;
        
        // Obtener datos actuales para mantener la información de riesgo
        $currentData = $this->getClientAlertData($idCustomer);
        
        if (Db::getInstance()->update(
            'customer_alert',
            [
                'has_alert' => $hasAlert,
                'alert_message' => $alertMessage,
                'confirmed_fraud' => $confirmedFraud,
                'date_upd' => date('Y-m-d H:i:s')
            ],
            'id_customer = ' . $idCustomer
        )) {
            $output .= $this->displayConfirmation($this->l('Alerta actualizada correctamente'));
        } else {
            $output .= $this->displayError($this->l('Error al actualizar la alerta'));
        }
    }
    
    // Procesar la eliminación de alerta
    if (Tools::isSubmit('clientalert_delete') && $idCustomer = (int)Tools::getValue('id_customer')) {
        if (Db::getInstance()->delete('customer_alert', 'id_customer = ' . $idCustomer)) {
            // También eliminamos las relaciones
            Db::getInstance()->delete('customer_alert_relation', 'id_customer = ' . $idCustomer . ' OR id_related_customer = ' . $idCustomer);
            $output .= $this->displayConfirmation($this->l('Alerta eliminada correctamente'));
        } else {
            $output .= $this->displayError($this->l('Error al eliminar la alerta'));
        }
    }
    
    // Procesar el formulario de búsqueda y añadir
    if (Tools::isSubmit('clientalert_search_submit')) {
        $searchTerm = pSQL(Tools::getValue('client_search'));
        $this->context->smarty->assign([
            'search_term' => $searchTerm,
            'search_results' => $this->searchCustomers($searchTerm)
        ]);
    }
    
    // Procesar el formulario para añadir nueva alerta
    if (Tools::isSubmit('clientalert_add_submit')) {
        $idCustomer = (int)Tools::getValue('add_customer_id');
        $hasAlert = 1; // Por defecto activamos la alerta al añadir
        $alertMessage = pSQL(Tools::getValue('add_alert_message', ''));
        
        if ($idCustomer) {
            $ip = Tools::getRemoteAddr();
            
            // Analizar riesgo del cliente
            $customer = new Customer($idCustomer);
            $riskAnalyzer = new ClientAlertRisk(Db::getInstance(), $this->context);
            $riskResult = $riskAnalyzer->calculateRiskScore($customer);
            
            if ($this->saveClientAlert(
                $idCustomer, 
                $hasAlert, 
                $alertMessage, 
                $ip,
                null,
                $riskResult['score'],
                $riskResult['risk_level'],
                implode(', ', $riskResult['factors'])
            )) {
                $output .= $this->displayConfirmation($this->l('Alerta añadida correctamente'));
            } else {
                $output .= $this->displayError($this->l('Error al añadir la alerta'));
            }
        } else {
            $output .= $this->displayError($this->l('Cliente no válido'));
        }
    }
    
    // Procesar acción para detectar posibles relaciones
    if (Tools::isSubmit('detect_relations')) {
        $autoActivate = Tools::getValue('auto_activate', 1);
        $confidenceThreshold = (int)Tools::getValue('confidence_threshold', 80);
        
        $riskAnalyzer = new ClientAlertRisk(Db::getInstance(), $this->context);
        $detectedCount = $riskAnalyzer->detectAllCustomerRelations($autoActivate, $confidenceThreshold);
        
        $activatedMessage = $autoActivate ? 
            $this->l(' Se han activado alertas automáticamente para clientes con múltiples relaciones de alta confianza.') : '';
        
        $output .= $this->displayConfirmation(
            sprintf($this->l('Se han analizado relaciones entre clientes: %d conexiones detectadas.'), $detectedCount) . $activatedMessage
        );
    }
    
    // Procesar la configuración del sistema de alertas
    if (Tools::isSubmit('clientalert_save_config')) {
        $emailNotifications = (int)Tools::getValue('email_notifications', 0);
        $notificationEmail = Tools::getValue('notification_email', '');
        $minScoreAlert = (int)Tools::getValue('min_score_alert', 30);
        
        Configuration::updateValue('CLIENTALERT_EMAIL_NOTIFICATIONS', $emailNotifications);
        Configuration::updateValue('CLIENTALERT_NOTIFICATION_EMAIL', $notificationEmail);
        Configuration::updateValue('CLIENTALERT_MIN_SCORE_ALERT', $minScoreAlert);
        
        $output .= $this->displayConfirmation($this->l('Configuración guardada correctamente'));
    }
    
    // Cargar estadísticas
    if (Tools::isSubmit('load_stats')) {
        require_once dirname(__FILE__).'/classes/ClientAlertStats.php';
        $statsObj = new ClientAlertStats(Db::getInstance(), $this->context);
        
        $generalStats = $statsObj->getGeneralStats();
        $relationStats = $statsObj->getRelationsStats();
        $factorStats = $statsObj->getRiskFactorsStats();
        $geoStats = $statsObj->getGeoDistribution();
        $trendStats = $statsObj->getAlertTrends();
        
        $this->context->smarty->assign([
            'statsLoaded' => true,
            'generalStats' => $generalStats,
            'relationStats' => $relationStats,
            'factorStats' => $factorStats,
            'geoStats' => $geoStats,
            'trendStats' => $trendStats
        ]);
        
        $output .= $this->displayConfirmation($this->l('Estadísticas cargadas correctamente'));
    }
    
    // Obtener todas las alertas con paginación
    $itemsPerPage = 25;
    $alertsData = $this->getAllAlerts($currentPage, $itemsPerPage);
    
    // Obtener estadísticas de riesgo
    $riskStats = $this->getRiskStatistics();
    
    // Obtener configuración actual
    $config = [
        'email_notifications' => (int)Configuration::get('CLIENTALERT_EMAIL_NOTIFICATIONS', 0),
        'notification_email' => Configuration::get('CLIENTALERT_NOTIFICATION_EMAIL', ''),
        'min_score_alert' => (int)Configuration::get('CLIENTALERT_MIN_SCORE_ALERT', 30)
    ];
    
    // Comprobar si estamos editando una alerta específica
    $isEditing = false;
    $editingAlert = null;
    
    if (Tools::isSubmit('clientalert_edit') && $idCustomer = (int)Tools::getValue('id_customer')) {
        $isEditing = true;
        $editingAlert = $this->getClientAlertData($idCustomer);
        $customer = new Customer($idCustomer);
        $editingAlert['id_customer'] = $idCustomer;
        $editingAlert['customer_name'] = $customer->firstname . ' ' . $customer->lastname;
    }
    
    // Asignar variables a la plantilla
    $this->context->smarty->assign([
        'alerts' => $alertsData,
        'module_path' => $this->_path,
        'is_editing' => $isEditing,
        'editing_alert' => $editingAlert,
        'risk_stats' => $riskStats['levels'],
        'risk_factors_stats' => $riskStats['factors'],
        'high_risk_customers' => $this->getHighRiskCustomers(),
        'config' => $config,
        'current_url' => $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name,
        'link' => $this->context->link,
        'current_tab' => $currentTab // Mantener la pestaña activa
    ]);
    
    // Renderizar la plantilla
    $output .= $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    
    return $output;
}
    
    /**
     * Obtiene todas las alertas existentes con paginación
     */
    protected function getAllAlerts($page = 1, $itemsPerPage = 25)
    {
        $offset = ($page - 1) * $itemsPerPage;
        
        $sql = 'SELECT SQL_CALC_FOUND_ROWS ca.*, CONCAT(c.firstname, " ", c.lastname) as customer_name, c.email
                FROM `' . _DB_PREFIX_ . 'customer_alert` ca
                LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON ca.id_customer = c.id_customer
                ORDER BY ca.date_upd DESC
                LIMIT ' . (int)$offset . ', ' . (int)$itemsPerPage;
        
        $alerts = Db::getInstance()->executeS($sql);
        
        $totalItems = Db::getInstance()->getValue('SELECT FOUND_ROWS()');
        
        if (!$alerts) {
            return [
                'items' => [],
                'totalItems' => 0,
                'totalPages' => 0,
                'currentPage' => 1
            ];
        }
        
        return [
            'items' => $alerts,
            'totalItems' => (int)$totalItems,
            'totalPages' => ceil($totalItems / $itemsPerPage),
            'currentPage' => $page
        ];
    }
    
    /**
     * Obtiene clientes con alto riesgo
     */
    protected function getHighRiskCustomers()
    {
        $sql = 'SELECT ca.*, CONCAT(c.firstname, " ", c.lastname) as name, c.email, c.date_add
                FROM `' . _DB_PREFIX_ . 'customer_alert` ca
                JOIN `' . _DB_PREFIX_ . 'customer` c ON ca.id_customer = c.id_customer
                WHERE ca.risk_score > 20
                ORDER BY ca.risk_score DESC
                LIMIT 20';
        
        $customers = Db::getInstance()->executeS($sql);
        
        if (!$customers) {
            return [];
        }
        
        return $customers;
    }
    
    /**
     * Obtiene estadísticas de riesgo
     */
    protected function getRiskStatistics()
    {
        // Estadísticas por nivel de riesgo
        $sql = 'SELECT 
                SUM(CASE WHEN risk_level = "alto" THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN risk_level = "medio" THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN risk_level = "bajo" THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN risk_level = "ninguno" OR risk_level IS NULL OR risk_level = "" THEN 1 ELSE 0 END) as none
                FROM `' . _DB_PREFIX_ . 'customer_alert`';
        
        $levelStats = Db::getInstance()->getRow($sql);
        
        if (!$levelStats) {
            $levelStats = [
                'high' => 0,
                'medium' => 0,
                'low' => 0,
                'none' => 0
            ];
        }
        
        // Factores de riesgo más comunes
        $factorsStats = [];
        
        $sql = 'SELECT risk_factors FROM `' . _DB_PREFIX_ . 'customer_alert` 
                WHERE risk_factors IS NOT NULL AND risk_factors != ""';
        
        $results = Db::getInstance()->executeS($sql);
        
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
        
        return [
            'levels' => $levelStats,
            'factors' => $factorsStats
        ];
    }
    
    /**
     * Busca clientes por nombre o email
     */
    protected function searchCustomers($term)
    {
        $sql = 'SELECT c.id_customer, CONCAT(c.firstname, " ", c.lastname) as name, c.email
                FROM `' . _DB_PREFIX_ . 'customer` c
                WHERE c.active = 1 
                AND (
                    c.firstname LIKE "%' . pSQL($term) . '%"
                    OR c.lastname LIKE "%' . pSQL($term) . '%"
                    OR c.email LIKE "%' . pSQL($term) . '%"
                )
                LIMIT 10';
        
        return Db::getInstance()->executeS($sql);
    }
    
    /**
     * Obtiene la clase CSS para un nivel de riesgo
     */
    public function getRiskLevelClass($level)
    {
        switch ($level) {
            case 'alto':
                return 'danger';
            case 'medio':
                return 'warning';
            case 'bajo':
                return 'info';
            default:
                return 'secondary';
        }
    }
}