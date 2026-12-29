<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_0_0($module)
{
    foreach (array('displayBackOfficeHeader', 'actionCustomerAccountAdd', 'actionFrontControllerSetMedia', 'displayAdminOrderMainBottom') as $hook) {
        if ($module->isRegisteredInHook($hook)) {
            $module->unregisterHook($hook);
        }
    }
    // Desde la 1.7.7 el aviso va solo en displayAdminOrderTop: con los dos salía repetido
    if (!in_array('displayAdminOrder', $module->getOwnHooks(), true) && $module->isRegisteredInHook('displayAdminOrder')) {
        $module->unregisterHook('displayAdminOrder');
    }

    // Archivos de la 1.x que ya no se usan
    $dir = _PS_MODULE_DIR_ . 'clientalert/';
    $files = array(
        'logo.jpg',
        'classes/ClientAlertRisk.php',
        'classes/ClientAlertStats.php',
        'controllers/front/ajax.php',
        'mails/es/alert_notificacion.html',
        'mails/es/alert_notificacion.txt',
        'views/css/admin.css',
        'views/css/clientalert.css',
        'views/js/admin.js',
        'views/js/clientalert-admin.js',
        'views/js/clientalert-stats.js',
        'views/js/clientalert.js',
        'views/js/fingerprint.js',
        'views/templates/admin/configure.tpl',
        'views/templates/admin/customer_alert.tpl',
        'views/templates/admin/customer_panel.tpl',
        'views/templates/admin/customer_relations.tpl',
        'views/templates/admin/dashboard.tpl',
        'views/templates/admin/header.tpl',
        'views/templates/admin/order_alert.tpl',
    );
    foreach ($files as $file) {
        if (is_file($dir . $file)) {
            @unlink($dir . $file);
        }
    }

    return $module->setUp() && $module->getUpdater()->registerHooks();
}
