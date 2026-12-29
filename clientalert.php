<?php
/**
 * Alertas de cliente: notas sobre clientes que se ven en sus pedidos y
 * detección automática de pedidos dudosos.
 *
 * Compatible con PrestaShop 1.7 a 9.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/ClientalertUpdater.php';
require_once dirname(__FILE__) . '/classes/ClientAlertStore.php';
require_once dirname(__FILE__) . '/classes/ClientAlertDetector.php';

class Clientalert extends Module
{
    const SCHEMA = 2;

    /** @var bool */
    protected static $orderShown = false;

    /** @var int carrito ya avisado por correo (un carrito puede dividirse en varios pedidos) */
    protected static $mailedCart = 0;

    public function __construct()
    {
        $this->name = 'clientalert';
        $this->tab = 'administration';
        $this->version = '2.0.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Alertas de Cliente');
        $this->description = $this->l('Notas sobre clientes que se ven en sus pedidos y detección automática de pedidos dudosos');
    }

    public function getUpdater()
    {
        return new ClientalertUpdater($this);
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function getOwnHooks()
    {
        $hooks = array('displayAdminCustomers', 'actionValidateOrder', 'actionObjectCustomerDeleteAfter');
        if ($this->hasNewOrderPage()) {
            $hooks[] = 'displayAdminOrderTop';
            $hooks[] = 'actionOrderGridDefinitionModifier';
            $hooks[] = 'actionOrderGridQueryBuilderModifier';
        } else {
            $hooks[] = 'displayAdminOrder';
            $hooks[] = 'actionAdminOrdersListingFieldsModifier';
        }

        return $hooks;
    }

    public function registerOwnHooks()
    {
        $ok = true;
        foreach ($this->getOwnHooks() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $ok = $this->registerHook($hook) && $ok;
            }
        }

        return $ok;
    }

    public function install()
    {
        return parent::install()
            && $this->setUp()
            && $this->getUpdater()->registerHooks();
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();
        foreach (array('_UPD_TS', '_UPD_INFO', '_UPD_SU', '_UPD_LT', '_CFG', '_SCHEMA') as $key) {
            Configuration::deleteByName('CLIENTALERT' . $key);
        }

        return parent::uninstall() && ClientAlertStore::drop();
    }

    /** Tablas, ajustes y hooks. Sirve para instalar, para actualizar y para repararse si se sube por FTP. */
    public function setUp()
    {
        if (!ClientAlertStore::migrate()) {
            return false;
        }
        if (!Configuration::hasKey('CLIENTALERT_CFG', null, 0, 0)) {
            $cfg = $this->getDefaults();
            // Ajustes de correo de la 1.x
            if (Configuration::hasKey('CLIENTALERT_MIN_SCORE_ALERT')) {
                $cfg['mail'] = (int) Configuration::get('CLIENTALERT_EMAIL_NOTIFICATIONS');
                $cfg['mail_to'] = (string) Configuration::get('CLIENTALERT_NOTIFICATION_EMAIL');
            }
            $this->saveConfig($cfg);
        }
        foreach (array('EMAIL_NOTIFICATIONS', 'NOTIFICATION_EMAIL', 'MIN_SCORE_ALERT', 'CONFIDENCE_THRESHOLD', 'AUTO_ACTIVATE_ALERTS') as $key) {
            Configuration::deleteByName('CLIENTALERT_' . $key);
        }
        $ok = $this->registerOwnHooks();
        Configuration::updateGlobalValue('CLIENTALERT_SCHEMA', self::SCHEMA);

        return $ok;
    }

    protected function ensureReady()
    {
        return (int) Configuration::getGlobalValue('CLIENTALERT_SCHEMA') === self::SCHEMA || $this->setUp();
    }

    protected function hasNewOrderPage()
    {
        return version_compare(_PS_VERSION_, '1.7.7.0', '>=');
    }

    /* ------------------------------------------------------------------ */
    /* Ajustes                                                             */
    /* ------------------------------------------------------------------ */

    protected function getDefaults()
    {
        return array(
            'auto' => 1,
            'amount' => 300,
            'accounts' => 3,
            'days' => 90,
            'failed' => 2,
            'states' => array_values(array_filter(array((int) Configuration::get('PS_OS_CANCELED'), (int) Configuration::get('PS_OS_ERROR')))),
            'burst' => 3,
            'countries' => 1,
            'groups' => array(),
            'mail' => 1,
            'mail_to' => '',
        );
    }

    public function getConfig()
    {
        $saved = json_decode((string) Configuration::getGlobalValue('CLIENTALERT_CFG'), true);

        return array_merge($this->getDefaults(), is_array($saved) ? $saved : array());
    }

    protected function saveConfig(array $cfg)
    {
        return Configuration::updateGlobalValue('CLIENTALERT_CFG', json_encode($cfg));
    }

    public function getReasons()
    {
        return array(
            'impago' => $this->l('Impago'),
            'fraude' => $this->l('Fraude'),
            'devoluciones' => $this->l('Devoluciones o pedidos rechazados'),
            'entrega' => $this->l('Problemas de dirección o entrega'),
            'especial' => $this->l('Trato especial'),
            'otro' => $this->l('Otro'),
        );
    }

    /* ------------------------------------------------------------------ */
    /* Detección al entrar un pedido                                       */
    /* ------------------------------------------------------------------ */

    public function hookActionValidateOrder($params)
    {
        // Un fallo aquí nunca debe estropear la compra
        try {
            if (isset($params['order']) && Validate::isLoadedObject($params['order'])) {
                $this->checkOrder($params['order']);
            }
        } catch (Exception $e) {
            $this->logError($e->getMessage());
        } catch (Throwable $e) {
            $this->logError($e->getMessage());
        }
    }

    protected function logError($message)
    {
        PrestaShopLogger::addLog('clientalert: no se pudo analizar el pedido: ' . $message, 3);
    }

    protected function checkOrder($order)
    {
        // Los pedidos que crea un empleado desde el panel ya los está viendo una persona
        $employee = $this->context->employee;
        if (($employee && $employee->id) || !$this->ensureReady()) {
            return;
        }
        $customer = new Customer((int) $order->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            return;
        }

        $cfg = $this->getConfig();
        $note = ClientAlertStore::getNote($customer->id);
        $signals = array();
        if ($cfg['auto'] && empty($note['has_alert'])
            && !in_array((int) $customer->id_default_group, array_map('intval', $cfg['groups']), true)
            && !ClientAlertStore::getNoteByEmail($customer->email, 'trusted')) {
            $addresses = array();
            foreach (array($order->id_address_delivery, $order->id_address_invoice) as $idAddress) {
                $addresses[] = get_object_vars(new Address((int) $idAddress));
            }
            $rate = (float) $order->conversion_rate;
            $detector = new ClientAlertDetector($cfg);
            $signals = $detector->analyze(array(
                'id_order' => (int) $order->id,
                'id_cart' => (int) $order->id_cart,
                'id_customer' => (int) $customer->id,
                'email' => $customer->email,
                'total' => (float) $order->total_paid_tax_incl / ($rate > 0 ? $rate : 1),
                'addresses' => $addresses,
            ));
            if ($signals) {
                ClientAlertStore::addOrderAlert($order->id, $customer->id, $signals);
            }
        }

        if ($cfg['mail'] && self::$mailedCart !== (int) $order->id_cart && ($signals || !empty($note['has_alert']))) {
            self::$mailedCart = (int) $order->id_cart;
            $this->sendMail($order, $customer, $signals, $note, $cfg);
        }
    }

    /** Señales en frases que entiende cualquiera */
    public function describe(array $signals)
    {
        $by = array(
            'email' => $this->l('el correo'),
            'dni' => $this->l('el DNI/NIF'),
            'phone' => $this->l('el teléfono'),
            'address' => $this->l('la dirección'),
        );
        $lines = array();
        foreach ($signals as $signal) {
            $fields = array();
            foreach (isset($signal['by']) ? $signal['by'] : array() as $field) {
                $fields[] = isset($by[$field]) ? $by[$field] : $field;
            }
            $fields = implode(', ', $fields);
            $n = isset($signal['n']) ? (int) $signal['n'] : 0;
            $line = array('text' => '', 'id_customer' => 0);
            switch ($signal['code']) {
                case 'marked':
                    $line['id_customer'] = (int) $signal['id_customer'];
                    $line['text'] = sprintf($this->l('Coincide con un cliente marcado (nº %1$d) en: %2$s.'), $line['id_customer'], $fields);
                    break;
                case 'accounts':
                    $line['text'] = sprintf($this->l('Han comprado con %1$d correos distintos usando el mismo dato en los últimos %2$d días: %3$s.'), $n, (int) $signal['days'], $fields);
                    break;
                case 'failed':
                    $line['text'] = sprintf($this->l('Tiene %d pedidos cancelados o fallidos en el último año.'), $n);
                    break;
                case 'first_big':
                    $line['text'] = $this->l('Es su primer pedido y es de importe alto.');
                    break;
                case 'burst':
                    $line['text'] = sprintf($this->l('Ha hecho %d pedidos en 24 horas.'), $n);
                    break;
                case 'countries':
                    $line['text'] = $this->l('El país de entrega y el de facturación son distintos.');
                    break;
            }
            if ($line['text'] !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    protected function sendMail($order, $customer, array $signals, array $note, array $cfg)
    {
        $lines = array();
        if (!empty($note['has_alert'])) {
            $reasons = $this->getReasons();
            $lines[] = sprintf($this->l('Cliente marcado: %s.'), isset($reasons[$note['reason']]) ? $reasons[$note['reason']] : $note['reason'])
                . ' ' . $note['alert_message'];
        }
        foreach ($this->describe($signals) as $line) {
            $lines[] = $line['text'];
        }
        $html = '';
        foreach ($lines as $line) {
            $html .= '<li>' . Tools::safeOutput($line) . '</li>';
        }

        $to = Validate::isEmail($cfg['mail_to']) ? $cfg['mail_to'] : Configuration::get('PS_SHOP_EMAIL');
        $sent = Mail::Send(
            (int) Configuration::get('PS_LANG_DEFAULT'),
            'clientalert_aviso',
            sprintf($this->l('Revisa el pedido %1$s (nº %2$d)'), $order->reference, (int) $order->id),
            array(
                '{pedido}' => (int) $order->id,
                '{referencia}' => Tools::safeOutput($order->reference),
                '{cliente}' => Tools::safeOutput($customer->firstname . ' ' . $customer->lastname),
                '{correo}' => Tools::safeOutput($customer->email),
                '{motivos_html}' => $html,
                '{motivos_txt}' => '- ' . implode("\n- ", $lines),
            ),
            $to,
            null,
            null,
            null,
            null,
            null,
            dirname(__FILE__) . '/mails/',
            false,
            (int) $order->id_shop
        );
        if (!$sent) {
            PrestaShopLogger::addLog('clientalert: no se pudo enviar el aviso del pedido ' . (int) $order->id . ' a ' . $to . '. Revisa la configuración de correo de la tienda.', 2);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Página de pedido                                                    */
    /* ------------------------------------------------------------------ */

    public function hookDisplayAdminOrderTop($params)
    {
        return $this->renderOrder($params);
    }

    /** Solo se registra antes de la 1.7.7, donde no existe displayAdminOrderTop */
    public function hookDisplayAdminOrder($params)
    {
        return $this->hasNewOrderPage() ? '' : $this->renderOrder($params);
    }

    protected function renderOrder($params)
    {
        $idOrder = isset($params['id_order']) ? (int) $params['id_order'] : (int) Tools::getValue('id_order');
        if (self::$orderShown || !$idOrder || !$this->ensureReady()) {
            return '';
        }
        $order = new Order($idOrder);
        $customer = new Customer((int) $order->id_customer);
        if (!Validate::isLoadedObject($order) || !Validate::isLoadedObject($customer)) {
            return '';
        }
        self::$orderShown = true;

        $canEdit = $this->canEdit('AdminOrders');
        $message = '';
        if (Tools::isSubmit('clientalert_order')) {
            $message = $canEdit
                ? $this->processOrder($order, $customer, Tools::getValue('clientalert_order'))
                : $this->displayError($this->l('No se ha guardado: tu perfil no tiene permiso para modificar pedidos.'));
        }

        $alert = ClientAlertStore::getOrderAlert($idOrder);
        $note = ClientAlertStore::getNote($customer->id);
        if (empty($note['has_alert'])) {
            $note = ClientAlertStore::getNoteByEmail($customer->email, 'has_alert');
        }
        if (!$alert && !$note && $message === '') {
            return '';
        }

        $this->context->smarty->assign(array(
            'ca_message' => $message,
            'ca_note' => $note ? $this->presentNote($note) : array(),
            'ca_alert' => $alert ? $this->presentAlert($alert) : array(),
            'ca_can_edit' => $canEdit,
            'ca_action' => $_SERVER['REQUEST_URI'],
        ));

        return $this->display(__FILE__, 'views/templates/admin/order.tpl');
    }

    protected function processOrder($order, $customer, $action)
    {
        $alert = ClientAlertStore::getOrderAlert($order->id);
        if (!$alert) {
            return $this->displayError($this->l('No se ha guardado: este pedido ya no tiene ningún aviso.'));
        }
        $idEmployee = (int) $this->context->employee->id;
        $note = ClientAlertStore::getNote($customer->id);
        switch ($action) {
            case 'ok':
                $ok = ClientAlertStore::setOrderStatus($order->id, ClientAlertStore::REVIEWED, $idEmployee);
                $text = $this->l('Pedido revisado.');
                break;
            case 'trust':
                $ok = ClientAlertStore::setOrderStatus($order->id, ClientAlertStore::REVIEWED, $idEmployee)
                    && ClientAlertStore::saveNote($customer->id, false, isset($note['reason']) ? $note['reason'] : 'otro', isset($note['alert_message']) ? $note['alert_message'] : '', true, $idEmployee);
                $text = $this->l('Pedido revisado. Este cliente ya no generará avisos automáticos.');
                break;
            case 'mark':
                $text = array();
                foreach ($this->describe($alert['signals']) as $line) {
                    $text[] = $line['text'];
                }
                $content = trim((isset($note['alert_message']) ? $note['alert_message'] . ' ' : '')
                    . sprintf($this->l('Marcado desde el pedido nº %d.'), (int) $order->id) . ' ' . implode(' ', $text));
                $ok = ClientAlertStore::setOrderStatus($order->id, ClientAlertStore::PROBLEM, $idEmployee)
                    && ClientAlertStore::saveNote($customer->id, true, 'fraude', $content, false, $idEmployee);
                $text = $this->l('Cliente marcado. Puedes cambiar el motivo y la nota en su ficha.');
                break;
            default:
                return '';
        }

        return $ok
            ? $this->displayConfirmation($text)
            : $this->displayError($this->l('No se ha podido guardar en la base de datos: ') . Tools::safeOutput(Db::getInstance()->getMsgError()));
    }

    protected function presentNote(array $note)
    {
        $reasons = $this->getReasons();
        $note['reason_label'] = isset($reasons[$note['reason']]) ? $reasons[$note['reason']] : $note['reason'];
        $note['date'] = $this->formatDate($note['date_upd']);
        $note['url'] = $this->customerUrl($note['id_customer']);

        return $note;
    }

    protected function presentAlert(array $alert)
    {
        $alert['lines'] = $this->describe($alert['signals']);
        foreach ($alert['lines'] as &$line) {
            $line['url'] = $line['id_customer'] ? $this->customerUrl($line['id_customer']) : '';
        }
        unset($line);
        $alert['status'] = (int) $alert['status'];
        $alert['date'] = $this->formatDate($alert['status'] === ClientAlertStore::PENDING ? $alert['date_add'] : $alert['date_upd']);

        return $alert;
    }

    protected function formatDate($date)
    {
        return date('d/m/Y H:i', strtotime($date));
    }

    protected function customerUrl($idCustomer)
    {
        return $this->context->link->getAdminLink('AdminCustomers', true, array(), array('viewcustomer' => 1, 'id_customer' => (int) $idCustomer));
    }

    protected function canEdit($tab)
    {
        $employee = $this->context->employee;

        return $employee && $employee->id
            && ($employee->isSuperAdmin() || Access::isGranted('ROLE_MOD_TAB_' . strtoupper($tab) . '_UPDATE', $employee->id_profile));
    }

    /* ------------------------------------------------------------------ */
    /* Listado de pedidos                                                  */
    /* ------------------------------------------------------------------ */

    protected function listCase()
    {
        return "CASE WHEN clal.has_alert = 1 THEN '" . pSQL($this->l('Cliente marcado')) . "'
            WHEN clao.status = " . ClientAlertStore::PROBLEM . " THEN '" . pSQL($this->l('Problema')) . "'
            WHEN clao.status = " . ClientAlertStore::PENDING . " THEN '" . pSQL($this->l('Revisar')) . "' ELSE '' END";
    }

    /** 1.7.7 en adelante */
    public function hookActionOrderGridDefinitionModifier($params)
    {
        if (!$this->ensureReady()) {
            return;
        }
        // La clase cambió de sitio en la 8.1
        $class = 'PrestaShop\\PrestaShop\\Core\\Grid\\Column\\Type\\Common\\DataColumn';
        if (!class_exists($class)) {
            $class = 'PrestaShop\\PrestaShop\\Core\\Grid\\Column\\Type\\DataColumn';
        }
        $column = new $class('clientalert');
        $column->setName($this->l('Alerta'))->setOptions(array('field' => 'clientalert', 'sortable' => false));
        $columns = $params['definition']->getColumns();
        try {
            $columns->addAfter('reference', $column);
        } catch (Exception $e) {
            // Otro módulo ha quitado la columna de referencia
            $columns->add($column);
        }
    }

    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        if (!$this->ensureReady()) {
            return;
        }
        $params['search_query_builder']
            ->addSelect($this->listCase() . ' AS clientalert')
            ->leftJoin('o', _DB_PREFIX_ . 'customer_alert', 'clal', 'clal.id_customer = o.id_customer')
            ->leftJoin('o', _DB_PREFIX_ . 'customer_alert_order', 'clao', 'clao.id_order = o.id_order');
    }

    /** Antes de la 1.7.7 */
    public function hookActionAdminOrdersListingFieldsModifier($params)
    {
        if (!$this->ensureReady()) {
            return;
        }
        if (isset($params['fields'])) {
            $params['fields']['clientalert'] = array(
                'title' => $this->l('Alerta'),
                'search' => false,
                'orderby' => false,
                'havingFilter' => true,
            );
        }
        if (array_key_exists('select', $params)) {
            $params['select'] = rtrim((string) $params['select'], ", \n\t") . ', ' . $this->listCase() . ' AS clientalert';
            $params['join'] .= ' LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` clal ON clal.`id_customer` = a.`id_customer`
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert_order` clao ON clao.`id_order` = a.`id_order`';
        }
    }

    /* ------------------------------------------------------------------ */
    /* Ficha del cliente                                                   */
    /* ------------------------------------------------------------------ */

    public function hookDisplayAdminCustomers($params)
    {
        $idCustomer = isset($params['id_customer']) ? (int) $params['id_customer'] : 0;
        if (!$idCustomer || !$this->ensureReady()) {
            return '';
        }

        $reasons = $this->getReasons();
        $canEdit = $this->canEdit('AdminCustomers');
        $message = '';
        if (Tools::isSubmit('clientalert_save')) {
            $reason = Tools::getValue('clientalert_reason');
            $state = Tools::getValue('clientalert_state');
            if (!$canEdit) {
                $message = $this->displayError($this->l('No se ha guardado: tu perfil no tiene permiso para modificar clientes.'));
            } elseif (ClientAlertStore::saveNote(
                $idCustomer,
                $state === 'marked',
                isset($reasons[$reason]) ? $reason : 'otro',
                Tools::substr(trim((string) Tools::getValue('clientalert_message')), 0, 1000),
                $state === 'trusted',
                (int) $this->context->employee->id
            )) {
                $message = $this->displayConfirmation($this->l('Nota guardada.'));
            } else {
                $message = $this->displayError($this->l('No se ha podido guardar en la base de datos: ') . Tools::safeOutput(Db::getInstance()->getMsgError()));
            }
        }

        $note = ClientAlertStore::getNote($idCustomer);
        $this->context->smarty->assign(array(
            'ca_message' => $message,
            'ca_note' => $note ? $this->presentNote($note) : array(),
            'ca_reasons' => $reasons,
            'ca_can_edit' => $canEdit,
            'ca_action' => $_SERVER['REQUEST_URI'],
        ));

        return $this->display(__FILE__, 'views/templates/admin/customer.tpl');
    }

    /** Al borrar un cliente se borran también sus notas y avisos */
    public function hookActionObjectCustomerDeleteAfter($params)
    {
        if (isset($params['object']) && (int) $params['object']->id && $this->ensureReady()) {
            ClientAlertStore::deleteCustomer((int) $params['object']->id);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Actualizaciones                                                     */
    /* ------------------------------------------------------------------ */

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    /** URL completa de la configuración: en PS 9 solo la ruta Symfony admite POST */
    protected function getModuleUrl()
    {
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            return $this->context->link->getAdminLink('AdminModules', true, array(
                'route' => 'admin_module_configure_action',
                'module_name' => $this->name,
            ));
        }

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_)
            . '/index.php?controller=AdminModules&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }

    public function getContent()
    {
        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        if (!$this->ensureReady()) {
            return $output . $this->displayError($this->l('No se han podido preparar las tablas del módulo: ') . Tools::safeOutput(Db::getInstance()->getMsgError()))
                . $updater->renderPanel();
        }
        $this->registerOwnHooks();

        if (Tools::isSubmit('clientalert_config')) {
            $output .= $this->processConfig();
        }

        $pending = array();
        foreach (ClientAlertStore::getPendingOrders(50) as $row) {
            $row = $this->presentAlert($row);
            $row['url'] = $this->context->link->getAdminLink('AdminOrders', true, array(), array('vieworder' => 1, 'id_order' => (int) $row['id_order']));
            $pending[] = $row;
        }
        $this->context->smarty->assign(array(
            'ca_pending' => $pending,
            'ca_marked' => array_map(array($this, 'presentNote'), ClientAlertStore::getMarked(200)),
        ));
        $body = $this->display(__FILE__, 'views/templates/admin/lists.tpl') . $this->renderForm();

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available']) ? $output . $panel . $body : $output . $body . $panel;
    }

    protected function processConfig()
    {
        $mailTo = trim((string) Tools::getValue('mail_to'));
        if ($mailTo !== '' && !Validate::isEmail($mailTo)) {
            return $this->displayError(sprintf($this->l('No se ha guardado: «%s» no es un correo válido.'), Tools::safeOutput($mailTo)));
        }
        $cfg = array(
            'mail_to' => $mailTo,
            'amount' => max(0, (float) str_replace(',', '.', (string) Tools::getValue('amount'))),
            'days' => max(1, (int) Tools::getValue('days')),
        );
        foreach (array('auto', 'countries', 'mail') as $key) {
            $cfg[$key] = Tools::getValue($key) ? 1 : 0;
        }
        foreach (array('accounts', 'failed', 'burst') as $key) {
            $cfg[$key] = max(0, (int) Tools::getValue($key));
        }
        foreach (array('states', 'groups') as $key) {
            $value = Tools::getValue($key);
            $cfg[$key] = is_array($value) ? array_values(array_map('intval', $value)) : array();
        }

        return $this->saveConfig($cfg)
            ? $this->displayConfirmation($this->l('Ajustes guardados.'))
            : $this->displayError($this->l('No se han podido guardar los ajustes en la base de datos.'));
    }

    protected function renderForm()
    {
        $idLang = (int) $this->context->language->id;
        $switch = array(
            array('id' => 'on', 'value' => 1, 'label' => $this->l('Sí')),
            array('id' => 'off', 'value' => 0, 'label' => $this->l('No')),
        );
        $zero = ' ' . $this->l('Con 0 no se comprueba.');
        $strong = $this->l('Avisa por sí solo.') . ' ';
        $weak = $this->l('Señal leve: solo avisa si coincide con otra.') . ' ';

        $form = array('form' => array(
            'legend' => array('title' => $this->l('Ajustes'), 'icon' => 'icon-cogs'),
            'input' => array(
                array('type' => 'switch', 'name' => 'auto', 'label' => $this->l('Detección automática'), 'is_bool' => true, 'values' => $switch,
                    'desc' => $this->l('Revisa cada pedido nuevo y avisa si es dudoso. No bloquea la compra ni marca al cliente. También compara sus datos con los de los clientes marcados.')),
                array('type' => 'text', 'name' => 'accounts', 'label' => $this->l('Correos distintos con el mismo DNI o teléfono'), 'class' => 'fixed-width-sm',
                    'desc' => $strong . $this->l('A partir de cuántos correos avisar.') . $zero),
                array('type' => 'text', 'name' => 'days', 'label' => $this->l('Periodo para contar esos correos'), 'class' => 'fixed-width-sm', 'suffix' => $this->l('días')),
                array('type' => 'text', 'name' => 'failed', 'label' => $this->l('Pedidos anteriores que acabaron mal'), 'class' => 'fixed-width-sm',
                    'desc' => $strong . $this->l('Cuenta los del último año con el mismo correo.') . $zero),
                array('type' => 'select', 'name' => 'states[]', 'label' => $this->l('Estados que cuentan como «acabó mal»'), 'multiple' => true, 'class' => 'chosen',
                    'desc' => $this->l('Si tienes un estado para paquetes rechazados o devueltos, añádelo.'),
                    'options' => array('query' => OrderState::getOrderStates($idLang), 'id' => 'id_order_state', 'name' => 'name')),
                array('type' => 'text', 'name' => 'amount', 'label' => $this->l('Primer pedido de importe alto'), 'class' => 'fixed-width-sm', 'suffix' => $this->l('IVA incl.'),
                    'desc' => $weak . $this->l('En la moneda principal de la tienda.') . $zero),
                array('type' => 'text', 'name' => 'burst', 'label' => $this->l('Pedidos en 24 horas'), 'class' => 'fixed-width-sm', 'desc' => $weak . $zero),
                array('type' => 'switch', 'name' => 'countries', 'label' => $this->l('País de entrega distinto al de facturación'), 'is_bool' => true, 'values' => $switch, 'desc' => $weak),
                array('type' => 'select', 'name' => 'groups[]', 'label' => $this->l('Grupos que no se revisan'), 'multiple' => true, 'class' => 'chosen',
                    'desc' => $this->l('Por ejemplo, revendedores o el cliente del TPV. Se mira el grupo predeterminado del cliente.'),
                    'options' => array('query' => Group::getGroups($idLang), 'id' => 'id_group', 'name' => 'name')),
                array('type' => 'switch', 'name' => 'mail', 'label' => $this->l('Avisar por correo'), 'is_bool' => true, 'values' => $switch,
                    'desc' => $this->l('Cuando entra un pedido dudoso o de un cliente marcado.')),
                array('type' => 'text', 'name' => 'mail_to', 'label' => $this->l('Correo para los avisos'), 'class' => 'fixed-width-xxl',
                    'desc' => $this->l('Vacío: el correo de la tienda.')),
            ),
            'submit' => array('title' => $this->l('Guardar')),
        ));

        $values = $this->getConfig();
        $values['states[]'] = $values['states'];
        $values['groups[]'] = $values['groups'];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->submit_action = 'clientalert_config';
        $helper->currentIndex = $this->getModuleUrl();
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = $idLang;
        $helper->tpl_vars = array('fields_value' => $values, 'languages' => $this->context->controller->getLanguages(), 'id_language' => $idLang);

        return $helper->generateForm(array($form));
    }
}
