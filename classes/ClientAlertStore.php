<?php
/**
 * Tablas del módulo: notas de clientes y avisos de pedidos.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ClientAlertStore
{
    /** Estados de un aviso de pedido */
    const PENDING = 0;
    const REVIEWED = 1;
    const PROBLEM = 2;

    /** Crea las tablas o las pasa al formato de la 2.0.0. Se puede repetir sin riesgo. */
    public static function migrate()
    {
        $db = Db::getInstance();
        $notes = _DB_PREFIX_ . 'customer_alert';

        $ok = $db->execute('CREATE TABLE IF NOT EXISTS `' . $notes . '` (
            `id_customer` int(10) unsigned NOT NULL,
            `has_alert` tinyint(1) NOT NULL DEFAULT 0,
            `alert_message` text,
            `reason` varchar(32) NOT NULL DEFAULT "otro",
            `trusted` tinyint(1) NOT NULL DEFAULT 0,
            `id_employee` int(10) unsigned NOT NULL DEFAULT 0,
            `date_add` datetime NOT NULL,
            `date_upd` datetime NOT NULL,
            PRIMARY KEY (`id_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4')
        && $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'customer_alert_order` (
            `id_order` int(10) unsigned NOT NULL,
            `id_customer` int(10) unsigned NOT NULL,
            `signals` text,
            `status` tinyint(1) NOT NULL DEFAULT 0,
            `id_employee` int(10) unsigned NOT NULL DEFAULT 0,
            `date_add` datetime NOT NULL,
            `date_upd` datetime NOT NULL,
            PRIMARY KEY (`id_order`),
            KEY `status` (`status`),
            KEY `id_customer` (`id_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
        if (!$ok) {
            return false;
        }

        $columns = self::columns($notes);
        $new = array(
            'reason' => 'varchar(32) NOT NULL DEFAULT "otro"',
            'trusted' => 'tinyint(1) NOT NULL DEFAULT 0',
            'id_employee' => 'int(10) unsigned NOT NULL DEFAULT 0',
        );
        foreach ($new as $name => $definition) {
            if (!in_array($name, $columns, true)) {
                $ok = $db->execute('ALTER TABLE `' . $notes . '` ADD COLUMN `' . $name . '` ' . $definition) && $ok;
            }
        }
        if (!$ok) {
            return false;
        }

        // Datos de la 1.x: se quedan las notas escritas a mano y los fraudes confirmados
        $confirmed = in_array('confirmed_fraud', $columns, true);
        if (in_array('risk_score', $columns, true)) {
            if ($confirmed) {
                $ok = $db->execute('UPDATE `' . $notes . '` SET `reason` = "fraude" WHERE `confirmed_fraud` = 1') && $ok;
            }
            $ok = $db->execute('DELETE FROM `' . $notes . '`
                WHERE ((`has_alert` = 0 AND IFNULL(`alert_message`, "") = "") OR `alert_message` LIKE "ALERTA AUTOM%")
                ' . ($confirmed ? 'AND IFNULL(`confirmed_fraud`, 0) <> 1' : '')) && $ok;
        }
        if ($ok) {
            // risk_score, la última: mientras exista, la limpieza se repite si algo falló
            foreach (array('confirmed_fraud', 'risk_level', 'risk_factors', 'ip_address', 'browser_fingerprint', 'risk_score') as $name) {
                if (in_array($name, $columns, true)) {
                    $ok = $ok && $db->execute('ALTER TABLE `' . $notes . '` DROP COLUMN `' . $name . '`');
                }
            }
            $ok = $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'customer_alert_relation`') && $ok;
        }

        return (bool) $ok;
    }

    protected static function columns($table)
    {
        $names = array();
        $rows = Db::getInstance()->executeS('SHOW COLUMNS FROM `' . bqSQL($table) . '`', true, false);
        foreach ($rows ? $rows : array() as $row) {
            $names[] = $row['Field'];
        }

        return $names;
    }

    public static function drop()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'customer_alert`, `'
            . _DB_PREFIX_ . 'customer_alert_order`, `' . _DB_PREFIX_ . 'customer_alert_relation`');
    }

    /** Nota de un cliente (o array vacío) */
    public static function getNote($idCustomer)
    {
        $row = Db::getInstance()->getRow(self::noteSql() . ' WHERE ca.`id_customer` = ' . (int) $idCustomer, false);

        return $row ? $row : array();
    }

    /** Nota que afecta a un correo: los invitados estrenan ficha de cliente en cada compra */
    public static function getNoteByEmail($email, $field)
    {
        $row = Db::getInstance()->getRow(self::noteSql() . ' WHERE c.`email` = "' . pSQL($email) . '"
            AND ca.`' . bqSQL($field) . '` = 1 ORDER BY ca.`date_upd` DESC', false);

        return $row ? $row : array();
    }

    public static function getMarked($limit)
    {
        $rows = Db::getInstance()->executeS(self::noteSql() . ' WHERE ca.`has_alert` = 1 ORDER BY ca.`date_upd` DESC LIMIT ' . (int) $limit, true, false);

        return $rows ? $rows : array();
    }

    protected static function noteSql()
    {
        return 'SELECT ca.*, c.`email`, CONCAT(c.`firstname`, " ", c.`lastname`) AS customer_name,
                CONCAT(e.`firstname`, " ", e.`lastname`) AS employee_name
            FROM `' . _DB_PREFIX_ . 'customer_alert` ca
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = ca.`id_customer`
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.`id_employee` = ca.`id_employee`';
    }

    /** Guarda la nota entera; un cliente no puede estar marcado y ser de confianza a la vez */
    public static function saveNote($idCustomer, $marked, $reason, $message, $trusted, $idEmployee)
    {
        $now = date('Y-m-d H:i:s');
        $marked = $marked ? 1 : 0;
        $trusted = $trusted && !$marked ? 1 : 0;

        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . 'customer_alert`
            (`id_customer`, `has_alert`, `alert_message`, `reason`, `trusted`, `id_employee`, `date_add`, `date_upd`)
            VALUES (' . (int) $idCustomer . ', ' . $marked . ', "' . pSQL($message) . '", "' . pSQL($reason) . '", '
            . $trusted . ', ' . (int) $idEmployee . ', "' . pSQL($now) . '", "' . pSQL($now) . '")
            ON DUPLICATE KEY UPDATE `has_alert` = VALUES(`has_alert`), `alert_message` = VALUES(`alert_message`),
            `reason` = VALUES(`reason`), `trusted` = VALUES(`trusted`), `id_employee` = VALUES(`id_employee`), `date_upd` = VALUES(`date_upd`)');
    }

    /** Aviso automático de un pedido (o array vacío), con las señales ya decodificadas */
    public static function getOrderAlert($idOrder)
    {
        $row = Db::getInstance()->getRow('SELECT cao.*, CONCAT(e.`firstname`, " ", e.`lastname`) AS employee_name
            FROM `' . _DB_PREFIX_ . 'customer_alert_order` cao
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.`id_employee` = cao.`id_employee`
            WHERE cao.`id_order` = ' . (int) $idOrder, false);

        return $row ? self::decode($row) : array();
    }

    public static function getPendingOrders($limit)
    {
        $rows = Db::getInstance()->executeS('SELECT cao.*, o.`reference`, c.`email`, CONCAT(c.`firstname`, " ", c.`lastname`) AS customer_name
            FROM `' . _DB_PREFIX_ . 'customer_alert_order` cao
            INNER JOIN `' . _DB_PREFIX_ . 'orders` o ON o.`id_order` = cao.`id_order`
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = cao.`id_customer`
            WHERE cao.`status` = ' . self::PENDING . ' ORDER BY cao.`id_order` DESC LIMIT ' . (int) $limit, true, false);

        return $rows ? array_map(array('ClientAlertStore', 'decode'), $rows) : array();
    }

    public static function decode(array $row)
    {
        $signals = json_decode((string) $row['signals'], true);
        $row['signals'] = is_array($signals) ? $signals : array();

        return $row;
    }

    public static function addOrderAlert($idOrder, $idCustomer, array $signals)
    {
        $now = pSQL(date('Y-m-d H:i:s'));

        return Db::getInstance()->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . 'customer_alert_order`
            (`id_order`, `id_customer`, `signals`, `status`, `date_add`, `date_upd`)
            VALUES (' . (int) $idOrder . ', ' . (int) $idCustomer . ', "' . pSQL(json_encode($signals)) . '", ' . self::PENDING . ', "' . $now . '", "' . $now . '")');
    }

    public static function setOrderStatus($idOrder, $status, $idEmployee)
    {
        return Db::getInstance()->execute('UPDATE `' . _DB_PREFIX_ . 'customer_alert_order`
            SET `status` = ' . (int) $status . ', `id_employee` = ' . (int) $idEmployee . ', `date_upd` = "' . pSQL(date('Y-m-d H:i:s')) . '"
            WHERE `id_order` = ' . (int) $idOrder);
    }

    public static function deleteCustomer($idCustomer)
    {
        $db = Db::getInstance();

        return $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'customer_alert` WHERE `id_customer` = ' . (int) $idCustomer)
            && $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'customer_alert_order` WHERE `id_customer` = ' . (int) $idCustomer);
    }
}
