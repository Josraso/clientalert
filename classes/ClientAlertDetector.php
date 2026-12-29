<?php
/**
 * Detección automática de pedidos dudosos. Solo lee datos de PrestaShop.
 *
 * Señales fuertes: avisan por sí solas (marked, accounts, failed).
 * Señales leves: solo avisan si coinciden dos o más (first_big, burst, countries).
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ClientAlertDetector
{
    /** Motivos de nota que no hacen sospechosos a otros clientes con los mismos datos */
    const NEUTRAL_REASONS = "'especial','entrega'";

    /** @var array */
    protected $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    /**
     * @param array $data id_order, id_customer, email, total (moneda de la tienda), addresses (entrega y factura)
     *
     * @return array señales; vacío si no hay motivo para avisar
     */
    public function analyze(array $data)
    {
        $strong = array();
        $weak = array();

        $phones = array();
        $dnis = array();
        foreach ($data['addresses'] as $address) {
            foreach (array('phone', 'phone_mobile') as $field) {
                $phones[] = self::normPhone($address[$field]);
            }
            foreach (array('dni', 'vat_number') as $field) {
                $dnis[] = self::normDni($address[$field]);
            }
        }
        $phones = array_values(array_unique(array_filter($phones)));
        $dnis = array_values(array_unique(array_filter($dnis)));

        $marked = $this->matchMarked($data, $phones, $dnis);
        if ($marked) {
            $strong[] = $marked;
        }
        $accounts = $this->countAccounts($data, $phones, $dnis);
        if ($accounts) {
            $strong[] = $accounts;
        }
        $failed = $this->countFailed($data);
        if ($this->cfg['failed'] > 0 && $failed >= $this->cfg['failed']) {
            $strong[] = array('code' => 'failed', 'n' => $failed);
        }

        if ($this->cfg['amount'] > 0 && $data['total'] >= $this->cfg['amount'] && $this->isFirstOrder($data)) {
            $weak[] = array('code' => 'first_big');
        }
        $burst = $this->countBurst($data);
        if ($this->cfg['burst'] > 0 && $burst >= $this->cfg['burst']) {
            $weak[] = array('code' => 'burst', 'n' => $burst);
        }
        if ($this->cfg['countries'] && count($data['addresses']) > 1
            && (int) $data['addresses'][0]['id_country'] !== (int) $data['addresses'][1]['id_country']) {
            $weak[] = array('code' => 'countries');
        }

        return $strong || count($weak) > 1 ? array_merge($strong, $weak) : array();
    }

    /** Mismos datos que un cliente marcado */
    protected function matchMarked(array $data, array $phones, array $dnis)
    {
        $rows = Db::getInstance()->executeS('SELECT ca.`id_customer`, c.`email`, a.`phone`, a.`phone_mobile`, a.`dni`, a.`vat_number`,
                a.`address1`, a.`address2`, a.`city`, a.`id_country`
            FROM `' . _DB_PREFIX_ . 'customer_alert` ca
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = ca.`id_customer`
            LEFT JOIN `' . _DB_PREFIX_ . 'address` a ON a.`id_customer` = ca.`id_customer`
            WHERE ca.`has_alert` = 1 AND ca.`reason` NOT IN (' . self::NEUTRAL_REASONS . ')
            AND ca.`id_customer` <> ' . (int) $data['id_customer']);
        if (!$rows) {
            return null;
        }

        $email = self::normEmail($data['email']);
        $places = array();
        foreach ($data['addresses'] as $address) {
            $places[] = self::normPlace($address);
        }
        $places = array_filter($places);

        $found = array();
        foreach ($rows as $row) {
            $by = array();
            if ($email !== '' && $email === self::normEmail($row['email'])) {
                $by[] = 'email';
            }
            if (array_intersect($dnis, array(self::normDni($row['dni']), self::normDni($row['vat_number'])))) {
                $by[] = 'dni';
            }
            if (array_intersect($phones, array(self::normPhone($row['phone']), self::normPhone($row['phone_mobile'])))) {
                $by[] = 'phone';
            }
            if (in_array(self::normPlace($row), $places, true)) {
                $by[] = 'address';
            }
            if ($by) {
                $id = (int) $row['id_customer'];
                $found[$id] = array_values(array_unique(array_merge(isset($found[$id]) ? $found[$id] : array(), $by)));
            }
        }
        if (!$found) {
            return null;
        }
        // El cliente marcado con más datos en común
        uasort($found, function ($a, $b) {
            return count($b) - count($a);
        });
        reset($found);
        $id = key($found);

        return array('code' => 'marked', 'id_customer' => $id, 'by' => $found[$id]);
    }

    /** Mismo DNI o teléfono usado con varios correos distintos */
    protected function countAccounts(array $data, array $phones, array $dnis)
    {
        if ($this->cfg['accounts'] < 2 || (!$phones && !$dnis)) {
            return null;
        }
        // La consulta acota por aproximación; la comparación exacta se hace después en PHP
        $or = array();
        foreach ($phones as $phone) {
            foreach (array('phone', 'phone_mobile') as $field) {
                $or[] = self::cleanSql($field) . ' LIKE "%' . pSQL($phone) . '"';
            }
        }
        foreach ($dnis as $dni) {
            foreach (array('dni', 'vat_number') as $field) {
                $or[] = self::cleanSql($field) . ' LIKE "%' . pSQL($dni) . '"';
            }
        }
        $rows = Db::getInstance()->executeS('SELECT DISTINCT c.`email`, a.`phone`, a.`phone_mobile`, a.`dni`, a.`vat_number`
            FROM `' . _DB_PREFIX_ . 'orders` o
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = o.`id_customer`
            INNER JOIN `' . _DB_PREFIX_ . 'address` a ON a.`id_address` IN (o.`id_address_delivery`, o.`id_address_invoice`)
            WHERE o.`date_add` >= "' . pSQL(date('Y-m-d H:i:s', strtotime('-' . (int) $this->cfg['days'] . ' days'))) . '"
            AND (' . implode(' OR ', $or) . ')');

        $emails = array('dni' => array(), 'phone' => array());
        foreach ($rows ? $rows : array() as $row) {
            $email = self::normEmail($row['email']);
            foreach (array_intersect($dnis, array(self::normDni($row['dni']), self::normDni($row['vat_number']))) as $dni) {
                $emails['dni'][$dni][$email] = true;
            }
            foreach (array_intersect($phones, array(self::normPhone($row['phone']), self::normPhone($row['phone_mobile']))) as $phone) {
                $emails['phone'][$phone][$email] = true;
            }
        }
        $own = self::normEmail($data['email']);
        foreach ($emails as $by => $values) {
            foreach ($values as $list) {
                $list[$own] = true;
                if (count($list) >= $this->cfg['accounts']) {
                    return array('code' => 'accounts', 'by' => array($by), 'n' => count($list), 'days' => (int) $this->cfg['days']);
                }
            }
        }

        return null;
    }

    /** Pedidos anteriores del mismo correo que acabaron mal, en el último año */
    protected function countFailed(array $data)
    {
        $states = array_filter(array_map('intval', $this->cfg['states']));
        if (!$states) {
            return 0;
        }

        return $this->countOrders($data, 'DISTINCT o.`id_cart`', 'o.`current_state` IN (' . implode(',', $states) . ')
            AND o.`id_order` <> ' . (int) $data['id_order'] . '
            AND o.`date_add` >= "' . pSQL(date('Y-m-d H:i:s', strtotime('-1 year'))) . '"');
    }

    protected function countBurst(array $data)
    {
        return $this->countOrders($data, 'DISTINCT o.`id_cart`', 'o.`date_add` >= "' . pSQL(date('Y-m-d H:i:s', strtotime('-1 day'))) . '"');
    }

    protected function isFirstOrder(array $data)
    {
        return 0 === $this->countOrders($data, '*', 'o.`id_cart` <> ' . (int) $data['id_cart']);
    }

    protected function countOrders(array $data, $what, $where)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(' . $what . ')
            FROM `' . _DB_PREFIX_ . 'orders` o
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = o.`id_customer`
            WHERE c.`email` = "' . pSQL($data['email']) . '" AND ' . $where);
    }

    protected static function cleanSql($field)
    {
        return 'REPLACE(REPLACE(REPLACE(REPLACE(a.`' . $field . '`, " ", ""), "-", ""), ".", ""), "/", "")';
    }

    /** Últimas 9 cifras; vacío si es corto o de relleno (000000000, 600000000, 123456789) */
    public static function normPhone($phone)
    {
        $phone = preg_replace('/\D/', '', (string) $phone);
        $phone = strlen($phone) > 9 ? substr($phone, -9) : $phone;
        if (strlen($phone) < 7 || strlen(count_chars($phone, 3)) < 3 || strpos('0123456789', $phone) !== false) {
            return '';
        }

        return $phone;
    }

    public static function normDni($dni)
    {
        $dni = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $dni));
        // NIF-IVA español: ES + 9 caracteres
        if (strlen($dni) === 11 && strpos($dni, 'ES') === 0) {
            $dni = substr($dni, 2);
        }
        $digits = preg_replace('/\D/', '', $dni);
        if (strlen($dni) < 8 || strlen($digits) < 5 || strlen(count_chars($digits, 3)) < 2 || strpos($digits, '12345678') === 0) {
            return '';
        }

        return $dni;
    }

    /** nombre+algo@ es el mismo buzón que nombre@, y Gmail ignora los puntos */
    public static function normEmail($email)
    {
        $parts = explode('@', strtolower(trim((string) $email)));
        if (count($parts) !== 2) {
            return '';
        }
        list($user, $domain) = $parts;
        $user = preg_replace('/\+.*$/', '', $user);
        if ($domain === 'gmail.com' || $domain === 'googlemail.com') {
            $user = str_replace('.', '', $user);
            $domain = 'gmail.com';
        }

        return $user . '@' . $domain;
    }

    /** Dirección completa con número; vacío si no lleva número (no identifica a nadie) */
    public static function normPlace(array $address)
    {
        $street = $address['address1'] . ' ' . $address['address2'];
        if (!preg_match('/\d/', $street)) {
            return '';
        }
        $text = Tools::strtolower(Tools::replaceAccentedChars($street . '|' . $address['city']));

        return preg_replace('/[^a-z0-9|]/', '', $text) . '|' . (int) $address['id_country'];
    }
}
