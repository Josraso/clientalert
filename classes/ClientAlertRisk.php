<?php
/**
 * Sistema de evaluación de riesgo para el módulo ClientAlert
 * Detecta relaciones entre clientes y evalúa el nivel de riesgo
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ClientAlertRisk
{
    private $db;
    private $context;
    
    public function __construct($db, $context)
    {
        $this->db = $db;
        $this->context = $context;
    }
  /**
* Calcular puntuación de riesgo para un cliente
* 
* @param Customer $customer Cliente a evaluar
* @param string $ip Dirección IP (opcional)
* @param string $fingerprint Fingerprint del navegador (opcional)
* @return array Resultado con puntuación y factores de riesgo
*/
public function calculateRiskScore($customer, $ip = null, $fingerprint = null)
{
   $score = 0;
   $factors = [];
   $relations = [];
   
   // Si no se proporciona IP, intentar obtenerla
   if ($ip === null) {
       $ip = $this->getCurrentIp();
   }
   
   // Factor 1: Coincidencia de IP con clientes alertados
   if (!empty($ip)) {
       $ipMatches = $this->checkIpMatches($customer->id, $ip);
       if (!empty($ipMatches)) {
           $score += 30;
           $factors[] = "Coincidencia de IP";
           $relations = array_merge($relations, array_map(function($match) {
               return [
                   'id_customer' => $match['id_customer'],
                   'type' => 'ip_match',
                   'confidence' => 90
               ];
           }, $ipMatches));
       }
   }
   
   // Factor 2: Coincidencia de fingerprint
   if (!empty($fingerprint)) {
       $fingerprintMatches = $this->checkFingerprintMatches($customer->id, $fingerprint);
       if (!empty($fingerprintMatches)) {
           $score += 35;
           $factors[] = "Mismo dispositivo/navegador";
           $relations = array_merge($relations, array_map(function($match) {
               return [
                   'id_customer' => $match['id_customer'],
                   'type' => 'fingerprint_match',
                   'confidence' => 95
               ];
           }, $fingerprintMatches));
       }
   }
   
   // Factor 3: Coincidencia de teléfono
   $phoneMatches = $this->checkPhoneMatches($customer);
   if (!empty($phoneMatches)) {
       $score += 25;
       $factors[] = "Coincidencia de teléfono";
       $relations = array_merge($relations, array_map(function($match) {
           return [
               'id_customer' => $match['id_customer'],
               'type' => 'phone_match',
               'confidence' => 85
           ];
       }, $phoneMatches));
   }
   
   // Factor 4: Coincidencia de dirección postal
   $addressMatches = $this->checkAddressMatches($customer);
   if (!empty($addressMatches)) {
       $score += 20;
       $factors[] = "Coincidencia de dirección";
       $relations = array_merge($relations, array_map(function($match) {
           return [
               'id_customer' => $match['id_customer'],
               'type' => 'address_match',
               'confidence' => 80
           ];
       }, $addressMatches));
   }
   // Factor adicional: Coincidencia de DNI
$dniMatches = $this->checkDNIMatches($customer);
if (!empty($dniMatches)) {
    $score += 40; // Mayor peso por ser identificación oficial
    $factors[] = "Coincidencia de DNI";
    $relations = array_merge($relations, array_map(function($match) {
        return [
            'id_customer' => $match['id_customer'],
            'type' => 'dni_match',
            'confidence' => 99 // Alta confianza por ser documento de identidad
        ];
    }, $dniMatches));
}
   // Factor 5: Similitud en nombres
   $nameMatches = $this->checkNameSimilarity($customer);
   if (!empty($nameMatches)) {
       $score += 15;
       $factors[] = "Similitud en nombre";
       $relations = array_merge($relations, array_map(function($match) {
           return [
               'id_customer' => $match['id_customer'],
               'type' => 'name_similarity',
               'confidence' => 70
           ];
       }, $nameMatches));
   }
   
   // Factor 6: Dominio de correo electrónico común con clientes alertados
   $emailDomainMatches = $this->checkEmailDomain($customer);
   if (!empty($emailDomainMatches)) {
       $score += 10;
       $factors[] = "Mismo dominio de correo";
       $relations = array_merge($relations, array_map(function($match) {
           return [
               'id_customer' => $match['id_customer'],
               'type' => 'email_domain_match',
               'confidence' => 60
           ];
       }, $emailDomainMatches));
   }
   
   // Factor 7: Tiempo de creación de cuenta (cuentas recién creadas = mayor riesgo)
   $creationTimeScore = $this->checkAccountCreationTime($customer);
   if ($creationTimeScore > 0) {
       $score += $creationTimeScore;
       $factors[] = "Cuenta creada recientemente";
   }
   
   // Factor 8: Clientes con alertas relacionados
   if (!empty($relations)) {
       $alertedRelationsCount = $this->countAlertedRelations($relations);
       if ($alertedRelationsCount > 0) {
           $additionalScore = min(20, $alertedRelationsCount * 5);
           $score += $additionalScore;
           $factors[] = "Relación con clientes alertados";
       }
   }
   
   // Determinar nivel de riesgo
   $riskLevel = $this->determineRiskLevel($score);
   
   return [
       'customer_id' => $customer->id,
       'score' => $score,
       'risk_level' => $riskLevel,
       'factors' => $factors,
       'relations' => $relations
   ];
}

/**
* Guardar una relación entre clientes en la base de datos
*/
private function saveRelation($idCustomer, $idRelatedCustomer, $relationType, $confidence = 50)
{
   $idCustomer = (int)$idCustomer;
   $idRelatedCustomer = (int)$idRelatedCustomer;
   
   // Evitar guardar relación con uno mismo
   if ($idCustomer == $idRelatedCustomer) {
       return false;
   }
   
   // Verificar si ya existe esta relación
   $exists = $this->db->getValue(
       'SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_alert_relation` 
        WHERE id_customer = ' . $idCustomer . ' 
        AND id_related_customer = ' . $idRelatedCustomer . '
        AND relation_type = "' . pSQL($relationType) . '"'
   );
   
   if ($exists) {
       // Actualizar confianza si ya existe
       return $this->db->update(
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
       return $this->db->insert(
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
     * Verificar coincidencias de IP con clientes alertados
     */
    private function checkIpMatches($customerId, $ip)
    {
        if (empty($ip)) {
            return [];
        }
        
        // Buscar alertas con esta IP
        $sql = 'SELECT ca.id_customer, ca.has_alert 
                FROM `' . _DB_PREFIX_ . 'customer_alert` ca
                WHERE ca.ip_address = "' . pSQL($ip) . '" 
                AND ca.id_customer != ' . (int)$customerId;
        
        $matches = $this->db->executeS($sql);
        
        return is_array($matches) ? $matches : [];
    }
    
    /**
     * Verificar coincidencias de fingerprint
     */
    private function checkFingerprintMatches($customerId, $fingerprint)
    {
        if (empty($fingerprint)) {
            return [];
        }
        
        // Buscar alertas con este fingerprint
        $sql = 'SELECT ca.id_customer, ca.has_alert 
                FROM `' . _DB_PREFIX_ . 'customer_alert` ca
                WHERE ca.browser_fingerprint = "' . pSQL($fingerprint) . '" 
                AND ca.id_customer != ' . (int)$customerId;
        
        $matches = $this->db->executeS($sql);
        
        return is_array($matches) ? $matches : [];
    }
    
    /**
     * Verificar coincidencias de teléfono
     */
    private function checkPhoneMatches($customer)
    {
        $addresses = $this->getCustomerAddresses($customer->id);
        if (empty($addresses)) return [];
        
        $matches = [];
        $customerPhones = []; // Arreglo para almacenar todos los teléfonos del cliente actual
        
        // Primero recopilamos todos los teléfonos del cliente actual
        foreach ($addresses as $address) {
            if (!empty($address['phone'])) {
                $phoneNorm = $this->standardizePhone($address['phone']);
                if (!empty($phoneNorm)) {
                    $customerPhones[$phoneNorm] = true;
                }
            }
            
            if (!empty($address['phone_mobile'])) {
                $mobileNorm = $this->standardizePhone($address['phone_mobile']);
                if (!empty($mobileNorm)) {
                    $customerPhones[$mobileNorm] = true;
                }
            }
        }
        
        // Si no hay teléfonos válidos, salir
        if (empty($customerPhones)) return [];
        
        // Ahora buscamos otros clientes con los mismos teléfonos exactos
        $customerPhonesArray = array_keys($customerPhones);
        $normalizedPhones = "'" . implode("','", array_map('pSQL', $customerPhonesArray)) . "'";
        
        $sql = "SELECT DISTINCT c.id_customer, ca.has_alert 
                FROM `" . _DB_PREFIX_ . "customer` c
                LEFT JOIN `" . _DB_PREFIX_ . "customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE c.id_customer != " . (int)$customer->id . "
                AND EXISTS (
                    SELECT 1 FROM `" . _DB_PREFIX_ . "address` a
                    WHERE a.id_customer = c.id_customer
                    AND (
                        REPLACE(REPLACE(REPLACE(a.phone, ' ', ''), '-', ''), '.', '') IN (" . $normalizedPhones . ")
                        OR REPLACE(REPLACE(REPLACE(a.phone_mobile, ' ', ''), '-', ''), '.', '') IN (" . $normalizedPhones . ")
                    )
                )
                LIMIT 50"; // Limitar resultados por seguridad
        
        $phoneMatches = $this->db->executeS($sql);
        
        if (is_array($phoneMatches) && !empty($phoneMatches)) {
            $matches = $phoneMatches;
        }
        
        return $matches;
    }
    /**
 * Verificar coincidencias de DNI
 */
private function checkDNIMatches($customer)
{
    // Intentar obtener todos los posibles DNIs del cliente
    $possibleDNIs = $this->getCustomerPossibleDNIs($customer);
    
    if (empty($possibleDNIs)) {
        return [];
    }
    
    $matches = [];
    $customerDNIs = []; // Arreglo para almacenar todos los DNIs normalizados
    
    // Normalizar los DNIs del cliente actual
    foreach ($possibleDNIs as $dni) {
        if (!empty($dni)) {
            $dniNorm = $this->standardizeDNI($dni);
            if (!empty($dniNorm)) {
                $customerDNIs[$dniNorm] = true;
            }
        }
    }
    
    // Si no hay DNIs válidos, salir
    if (empty($customerDNIs)) {
        return [];
    }
    
    // Buscar coincidencias exactas de DNI en otros clientes
    $customerDNIsArray = array_keys($customerDNIs);
    $normalizedDNIs = "'" . implode("','", array_map('pSQL', $customerDNIsArray)) . "'";
    
    // Primero buscamos en la tabla de direcciones (address) donde podría estar el DNI
    $sql = "SELECT DISTINCT c.id_customer, ca.has_alert 
            FROM `" . _DB_PREFIX_ . "customer` c
            LEFT JOIN `" . _DB_PREFIX_ . "customer_alert` ca ON c.id_customer = ca.id_customer
            WHERE c.id_customer != " . (int)$customer->id . "
            AND EXISTS (
                SELECT 1 FROM `" . _DB_PREFIX_ . "address` a
                WHERE a.id_customer = c.id_customer
                AND (
                    (
                        a.dni IS NOT NULL AND 
                        a.dni != '' AND 
                        UPPER(REPLACE(REPLACE(REPLACE(a.dni, ' ', ''), '-', ''), '.', '')) IN (" . $normalizedDNIs . ")
                    )
                )
            )
            LIMIT 50"; // Limitar por seguridad
    
    $dniMatches = $this->db->executeS($sql);
    
    if (is_array($dniMatches) && !empty($dniMatches)) {
        $matches = array_merge($matches, $dniMatches);
    }
    
    // También podemos buscar en otras tablas o campos personalizados donde se pueda almacenar el DNI
    // Ejemplo: campos personalizados específicos de tu tienda
    
    return $matches;
}

/**
 * Obtener posibles DNIs de un cliente
 * Busca en dirección, campos personalizados, etc.
 */
private function getCustomerPossibleDNIs($customer)
{
    $possibleDNIs = [];
    
    // Obtener el DNI de las direcciones del cliente
    $addresses = $this->getCustomerAddresses($customer->id);
    
    if (!empty($addresses)) {
        foreach ($addresses as $address) {
            if (!empty($address['dni'])) {
                $possibleDNIs[] = $address['dni'];
            }
        }
    }
    
    // Si hay un campo personalizado para DNI en la tabla customer, añadirlo aquí
    // Por ejemplo, si tienes un campo 'national_id' en la tabla customer:
    // $sql = "SELECT national_id FROM `" . _DB_PREFIX_ . "customer` WHERE id_customer = " . (int)$customer->id;
    // $customDNI = $this->db->getValue($sql);
    // if (!empty($customDNI)) {
    //    $possibleDNIs[] = $customDNI;
    // }
    
    return $possibleDNIs;
}
    /**
     * Estandariza un número de teléfono para comparación exacta
     */
    private function standardizePhone($phone)
    {
        // Eliminar todos los caracteres no numéricos
        $clean = preg_replace('/[^0-9]/', '', $phone);
        
        // Verificar longitud mínima
        if (strlen($clean) < 6) {
            return '';
        }
        
        // Detectar y eliminar prefijos internacionales
        if (strlen($clean) > 9) {
            if (substr($clean, 0, 2) == '34') {
                $clean = substr($clean, 2);
            } else if (substr($clean, 0, 3) == '034') {
                $clean = substr($clean, 3);
            } else if (substr($clean, 0, 4) == '0034') {
                $clean = substr($clean, 4);
            } else if (substr($clean, 0, 1) == '0' && strlen($clean) > 10) {
                // Posible prefijo internacional con 0
                $clean = substr($clean, 1);
            }
            
            // Si sigue siendo más largo que 9, considerar solo los últimos 9 dígitos
            // para números españoles
            if (strlen($clean) > 9) {
                $clean = substr($clean, -9);
            }
        }
        
        return $clean;
    }
/**
 * Estandariza un DNI para comparación exacta
 * Elimina espacios, normaliza la letra y trata de extraer el patrón correcto
 */
private function standardizeDNI($dni)
{
    if (empty($dni)) {
        return '';
    }
    
    // Eliminar todos los caracteres no alfanuméricos
    $dni = preg_replace('/[^a-zA-Z0-9]/', '', $dni);
    
    // Convertir a mayúsculas para normalizar
    $dni = strtoupper($dni);
    
    // Si no hay letra al final y hay letra al inicio, movemos la letra al final
    if (preg_match('/^([A-Z])(\d+)$/', $dni, $matches)) {
        $dni = $matches[2] . $matches[1];
    }
    
    // Si tiene 8 dígitos seguidos y una letra, es un formato válido (8 números + letra)
    if (preg_match('/^(\d{8})([A-Z])$/', $dni)) {
        return $dni;
    }
    
    // Si tiene solo 8 dígitos, asumimos que es un DNI sin letra
    if (preg_match('/^(\d{8})$/', $dni)) {
        return $dni;
    }
    
    // Si tiene 9 caracteres y el último es una letra
    if (preg_match('/^(\d+)([A-Z])$/', $dni, $matches) && strlen($matches[1]) + 1 == 9) {
        return $dni;
    }
    
    // Si no encaja en patrones conocidos, devolver tal cual
    return $dni;
}
    /**
     * Verificar coincidencias de dirección
     */
    private function checkAddressMatches($customer)
    {
        // Obtener direcciones del cliente
        $addresses = $this->getCustomerAddresses($customer->id);
        
        if (empty($addresses)) {
            return [];
        }
        
        $matches = [];
        
        foreach ($addresses as $address) {
            if (empty($address['address1']) && empty($address['postcode'])) {
                continue;
            }
            
            // Obtener coincidencias exactas de dirección
            $exactMatches = $this->checkExactAddressMatch($customer->id, $address);
            if (!empty($exactMatches)) {
                $matches = array_merge($matches, $exactMatches);
                continue;
            }
            
            // Obtener coincidencias de código postal + ciudad
            if (!empty($address['postcode']) && !empty($address['city'])) {
                $zipCityMatches = $this->checkZipCityMatch($customer->id, $address);
                if (!empty($zipCityMatches)) {
                    $matches = array_merge($matches, $zipCityMatches);
                }
            }
        }
        
        // Eliminar duplicados por id_customer
        $uniqueMatches = [];
        foreach ($matches as $match) {
            $uniqueMatches[$match['id_customer']] = $match;
        }
        
        return array_values($uniqueMatches);
    }
    
    /**
     * Buscar coincidencia exacta de dirección
     */
    private function checkExactAddressMatch($customerId, $address)
    {
        if (empty($address['address1'])) {
            return [];
        }
        
        // Normalizar dirección
        $normalizedAddress = $this->normalizeAddress($address);
        
        $sql = 'SELECT DISTINCT c.id_customer, ca.has_alert
                FROM `' . _DB_PREFIX_ . 'address` a
                JOIN `' . _DB_PREFIX_ . 'customer` c ON a.id_customer = c.id_customer
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE c.id_customer != ' . (int)$customerId . '
                AND LOWER(REPLACE(CONCAT(a.address1, IFNULL(a.address2, ""), a.postcode), " ", "")) = "' . pSQL($normalizedAddress) . '"';
        
        $matches = $this->db->executeS($sql);
        
        return is_array($matches) ? $matches : [];
    }
    
    /**
     * Buscar coincidencia de código postal y ciudad
     */
    private function checkZipCityMatch($customerId, $address)
    {
        if (empty($address['postcode']) || empty($address['city'])) {
            return [];
        }
        
        $sql = 'SELECT DISTINCT c.id_customer, ca.has_alert
                FROM `' . _DB_PREFIX_ . 'address` a
                JOIN `' . _DB_PREFIX_ . 'customer` c ON a.id_customer = c.id_customer
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE c.id_customer != ' . (int)$customerId . '
                AND a.postcode = "' . pSQL($address['postcode']) . '"
                AND LOWER(a.city) = "' . pSQL(strtolower($address['city'])) . '"';
        
        $matches = $this->db->executeS($sql);
        
        return is_array($matches) ? $matches : [];
    }
    
    /**
     * Verificar similitud en nombres
     */
    private function checkNameSimilarity($customer)
    {
        $customerName = strtolower($customer->firstname . ' ' . $customer->lastname);
        $customerName = $this->removeAccents($customerName);
        
        // Eliminar nombres comunes para evitar falsos positivos
        $customerName = $this->removeCommonNames($customerName);
        
        // Si el nombre queda muy corto después de eliminar nombres comunes, no considerarlo
        if (strlen($customerName) < 6) {
            return [];
        }
        
        // Separar nombres y apellidos para comparación más precisa
        $nameParts = explode(' ', trim($customerName));
        if (count($nameParts) < 2) {
            return []; // Necesitamos al menos nombre y apellido
        }
        
        // Obtener nombres de otros clientes
        $sql = 'SELECT c.id_customer, CONCAT(c.firstname, " ", c.lastname) as name, ca.has_alert 
                FROM `' . _DB_PREFIX_ . 'customer` c
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE c.id_customer != ' . (int)$customer->id;
        
        $allCustomers = $this->db->executeS($sql);
        
        if (!is_array($allCustomers) || empty($allCustomers)) {
            return [];
        }
        
        $matches = [];
        
        foreach ($allCustomers as $otherCustomer) {
            $otherName = strtolower($otherCustomer['name']);
            $otherName = $this->removeAccents($otherName);
            $otherName = $this->removeCommonNames($otherName);
            
            if (strlen($otherName) < 6) {
                continue;
            }
            
            $otherParts = explode(' ', trim($otherName));
            if (count($otherParts) < 2) {
                continue;
            }
            
            // Comparar apellidos con más peso (deben ser muy similares)
            $lastNameMatched = false;
            foreach ($nameParts as $part) {
                if (strlen($part) < 4) continue; // Ignorar partes muy cortas
                
                foreach ($otherParts as $otherPart) {
                    if (strlen($otherPart) < 4) continue;
                    
                    // Comparación más estricta para apellidos (máximo 20% de diferencia)
                    $distance = levenshtein($part, $otherPart);
                    $maxLength = max(strlen($part), strlen($otherPart));
                    
                    if ($distance < ($maxLength * 0.2)) {
                        $lastNameMatched = true;
                        break 2;
                    }
                }
            }
            
            // Solo si hay coincidencia en apellido, considerar una posible relación
            if ($lastNameMatched) {
                // Distancia de Levenshtein global como verificación adicional
                $distance = levenshtein($customerName, $otherName);
                $maxLength = max(strlen($customerName), strlen($otherName));
                
                // Threshold más estricto (25% de diferencia máxima)
                if ($distance < ($maxLength * 0.25)) {
                    $matches[] = [
                        'id_customer' => $otherCustomer['id_customer'],
                        'has_alert' => $otherCustomer['has_alert']
                    ];
                }
            }
        }
        
        return $matches;
    }
    
    /**
     * Verificar dominio de correo electrónico
     */
    private function checkEmailDomain($customer)
    {
        $email = $customer->email;
        $emailParts = explode('@', $email);
        
        if (count($emailParts) != 2) {
            return [];
        }
        
        $domain = pSQL($emailParts[1]);
        
        // No considerar dominios comunes como gmail, hotmail, etc.
        $commonDomains = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'live.com', 'aol.com'];
        if (in_array($domain, $commonDomains)) {
            return [];
        }
        
        $sql = 'SELECT DISTINCT c.id_customer, ca.has_alert
                FROM `' . _DB_PREFIX_ . 'customer` c
                LEFT JOIN `' . _DB_PREFIX_ . 'customer_alert` ca ON c.id_customer = ca.id_customer
                WHERE c.id_customer != ' . (int)$customer->id . '
                AND c.email LIKE "%@' . $domain . '"';
        
        $matches = $this->db->executeS($sql);
        
        return is_array($matches) ? $matches : [];
    }
    
    /**
     * Verificar tiempo de creación de la cuenta
     */
    private function checkAccountCreationTime($customer)
    {
        $date_add = strtotime($customer->date_add);
        $now = time();
        $hoursDiff = ($now - $date_add) / 3600;
        
        // Cuentas creadas hace menos de 24 horas
        if ($hoursDiff < 24) {
            return 5; // Puntaje bajo solo por ser nueva
        }
        
        return 0;
    }
    
    /**
     * Contar cuántas relaciones tienen alertas
     */
    private function countAlertedRelations($relations)
    {
        $count = 0;
        $checkedIds = [];
        
        foreach ($relations as $relation) {
            if (isset($relation['id_customer']) && !in_array($relation['id_customer'], $checkedIds)) {
                $checkedIds[] = $relation['id_customer'];
                
                $sql = 'SELECT has_alert 
                        FROM `' . _DB_PREFIX_ . 'customer_alert` 
                        WHERE id_customer = ' . (int)$relation['id_customer'] . '
                        AND has_alert = 1';
                
                $hasAlert = $this->db->getValue($sql);
                
                if ($hasAlert) {
                    $count++;
                }
            }
        }
        
        return $count;
    }
    
    /**
     * Determinar nivel de riesgo basado en la puntuación
     */
    private function determineRiskLevel($score)
    {
        if ($score >= 40) {
            return 'alto';
        } elseif ($score >= 20) {
            return 'medio';
        } elseif ($score > 0) {
            return 'bajo';
        } else {
            return 'ninguno';
        }
    }
    
    /**
     * Normalizar y limpiar un número de teléfono 
     * para facilitar la comparación
     */
    private function normalizePhone($phone)
    {
        // Eliminar caracteres no numéricos
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        
        // Considerar solo los últimos 9 dígitos (para ignorar prefijos de país)
        if (strlen($cleanPhone) > 9) {
            $cleanPhone = substr($cleanPhone, -9);
        }
        
        // Si el teléfono queda muy corto, no es válido
        if (strlen($cleanPhone) < 6) {
            return '';
        }
        
        return $cleanPhone;
    }
    
    /**
     * Normalizar dirección para facilitar comparación
     */
    private function normalizeAddress($address)
    {
        $addressStr = $address['address1'];
        if (!empty($address['address2'])) {
            $addressStr .= $address['address2'];
        }
        $addressStr .= $address['postcode'];
        
        // Convertir a minúsculas y eliminar espacios
        $normalized = strtolower(preg_replace('/\s+/', '', $addressStr));
        
        // Eliminar caracteres especiales y acentos
        $normalized = $this->removeAccents($normalized);
        
        return $normalized;
    }
    
    /**
     * Eliminar acentos y caracteres especiales
     */
    private function removeAccents($str)
    {
        $unwanted_array = array(
            'á'=>'a', 'à'=>'a', 'â'=>'a', 'ã'=>'a', 'ä'=>'a', 'å'=>'a', 'æ'=>'a', 'ç'=>'c',
            'é'=>'e', 'è'=>'e', 'ê'=>'e', 'ë'=>'e', 'í'=>'i', 'ì'=>'i', 'î'=>'i', 'ï'=>'i',
            'ñ'=>'n', 'ó'=>'o', 'ò'=>'o', 'ô'=>'o', 'õ'=>'o', 'ö'=>'o', 'ø'=>'o',
            'ú'=>'u', 'ù'=>'u', 'û'=>'u', 'ü'=>'u', 'ý'=>'y'
        );
        return strtr($str, $unwanted_array);
    }
    
    /**
     * Eliminar nombres comunes para evitar falsos positivos
     */
    private function removeCommonNames($name)
    {
        $commonNames = array('jose', 'maria', 'juan', 'antonio', 'manuel', 'francisco', 'david',
                           'pedro', 'luis', 'javier', 'jesus', 'carlos', 'miguel', 'alejandro',
                           'rafael', 'pablo', 'fernandez', 'rodriguez', 'gonzalez', 'lopez',
                           'martinez', 'sanchez', 'perez', 'gomez', 'martin', 'jimenez');
        
        foreach ($commonNames as $common) {
            $name = str_replace($common, '', $name);
        }
        
        // Eliminar espacios múltiples
        return trim(preg_replace('/\s+/', ' ', $name));
    }
    
    /**
     * Obtener direcciones de un cliente
     */
    private function getCustomerAddresses($customerId)
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'address` WHERE id_customer = ' . (int)$customerId;
        
        $addresses = $this->db->executeS($sql);
        
        return is_array($addresses) ? $addresses : [];
    }
    
    /**
     * Obtener la IP actual
     */
    private function getCurrentIp()
    {
        return Tools::getRemoteAddr();
    }
    
    /**
     * Detectar relaciones entre todos los clientes
     * Útil para realizar un análisis inicial o periódico
     * 
     * @param bool $autoActivateAlerts Si se deben activar automáticamente alertas
     * @param int $confidenceThreshold Umbral de confianza para activar alertas
     * @return int Número de relaciones detectadas
     */
    public function detectAllCustomerRelations($autoActivateAlerts = true, $confidenceThreshold = 80)
    {
        // Obtener todos los clientes con alertas
        $sql = 'SELECT ca.id_customer FROM `' . _DB_PREFIX_ . 'customer_alert` ca 
                WHERE ca.has_alert = 1';
        
        $alertedCustomers = $this->db->executeS($sql);
        
        if (!is_array($alertedCustomers) || empty($alertedCustomers)) {
            return 0;
        }
        
        $relationsCount = 0;
        $processedRelations = []; // Para evitar duplicados
        
        // Para cada cliente con alerta, buscar posibles relaciones
        foreach ($alertedCustomers as $alertedCustomer) {
            $customer = new Customer($alertedCustomer['id_customer']);
            
            // Buscar coincidencias por IP
            $sql = 'SELECT DISTINCT c.id_customer 
                    FROM `' . _DB_PREFIX_ . 'customer_alert` ca1
                    JOIN `' . _DB_PREFIX_ . 'customer_alert` ca2 ON ca1.ip_address = ca2.ip_address AND ca1.ip_address != ""
                    JOIN `' . _DB_PREFIX_ . 'customer` c ON ca2.id_customer = c.id_customer
                    WHERE ca1.id_customer = ' . (int)$customer->id . '
                    AND ca2.id_customer != ' . (int)$customer->id;
            
            $ipMatches = $this->db->executeS($sql);
            
            if (is_array($ipMatches) && !empty($ipMatches)) {
                foreach ($ipMatches as $match) {
                    $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_ip_match';
                    
                    if (!in_array($relationKey, $processedRelations)) {
                        $processedRelations[] = $relationKey;
                        
                        $saved = $this->saveRelation(
                            $customer->id,
                            $match['id_customer'],
                            'ip_match',
                            90
                        );
                        if ($saved) {
                            $relationsCount++;
                        }
                    }
                }
            }
            
            // Buscar coincidencias por fingerprint
            $sql = 'SELECT DISTINCT c.id_customer 
                    FROM `' . _DB_PREFIX_ . 'customer_alert` ca1
                    JOIN `' . _DB_PREFIX_ . 'customer_alert` ca2 ON ca1.browser_fingerprint = ca2.browser_fingerprint AND ca1.browser_fingerprint != ""
                    JOIN `' . _DB_PREFIX_ . 'customer` c ON ca2.id_customer = c.id_customer
                    WHERE ca1.id_customer = ' . (int)$customer->id . '
                    AND ca2.id_customer != ' . (int)$customer->id;
            
            $fingerprintMatches = $this->db->executeS($sql);
            
            if (is_array($fingerprintMatches) && !empty($fingerprintMatches)) {
                foreach ($fingerprintMatches as $match) {
                    $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_fingerprint_match';
                    
                    if (!in_array($relationKey, $processedRelations)) {
                        $processedRelations[] = $relationKey;
                        
                        $saved = $this->saveRelation(
                            $customer->id,
                            $match['id_customer'],
                            'fingerprint_match',
                            95
                        );
                        if ($saved) {
                            $relationsCount++;
                        }
                    }
                }
            }
            
            // Buscar coincidencias por teléfono
            $phoneMatches = $this->checkPhoneMatches($customer);
            if (!empty($phoneMatches)) {
                foreach ($phoneMatches as $match) {
                    $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_phone_match';
                    
                    if (!in_array($relationKey, $processedRelations)) {
                        $processedRelations[] = $relationKey;
                        
                        $saved = $this->saveRelation(
                            $customer->id,
                            $match['id_customer'],
                            'phone_match',
                            85
                        );
                        if ($saved) {
                            $relationsCount++;
                        }
                    }
                }
            }
            
            // Buscar coincidencias por dirección
            $addressMatches = $this->checkAddressMatches($customer);
            if (!empty($addressMatches)) {
                foreach ($addressMatches as $match) {
                    $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_address_match';
                    
                    if (!in_array($relationKey, $processedRelations)) {
                        $processedRelations[] = $relationKey;
                        
                        $saved = $this->saveRelation(
                            $customer->id,
                            $match['id_customer'],
                            'address_match',
                            80
                        );
                        if ($saved) {
                            $relationsCount++;
                        }
                    }
                }
            }
            // Buscar coincidencias por DNI
$dniMatches = $this->checkDNIMatches($customer);
if (!empty($dniMatches)) {
    foreach ($dniMatches as $match) {
        $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_dni_match';
        
        if (!in_array($relationKey, $processedRelations)) {
            $processedRelations[] = $relationKey;
            
            $saved = $this->saveRelation(
                $customer->id,
                $match['id_customer'],
                'dni_match',
                99 // Alta confianza
            );
            if ($saved) {
                $relationsCount++;
            }
        }
    }
}
            // Buscar similitud en nombres
            $nameMatches = $this->checkNameSimilarity($customer);
            if (!empty($nameMatches)) {
                foreach ($nameMatches as $match) {
                    $relationKey = min($customer->id, $match['id_customer']) . '_' . max($customer->id, $match['id_customer']) . '_name_similarity';
                    
                    if (!in_array($relationKey, $processedRelations)) {
                        $processedRelations[] = $relationKey;
                        
                        $saved = $this->saveRelation(
                            $customer->id,
                            $match['id_customer'],
                            'name_similarity',
                            70
                        );
                        if ($saved) {
                            $relationsCount++;
                        }
                    }
                }
            }
        }
        
        // NUEVO: Activar alertas automáticamente para clientes con relaciones significativas
        if ($autoActivateAlerts) {
            // Identificar clientes con múltiples relaciones de alta confianza
            $sql = 'SELECT id_customer, COUNT(*) as relation_count 
                    FROM `' . _DB_PREFIX_ . 'customer_alert_relation` 
                    WHERE confidence >= ' . (int)$confidenceThreshold . '
                    GROUP BY id_customer 
                    HAVING relation_count >= 2';
            
            $highRiskCustomers = $this->db->executeS($sql);
            
            if (is_array($highRiskCustomers) && !empty($highRiskCustomers)) {
                foreach ($highRiskCustomers as $customerData) {
                    $id_customer = (int)$customerData['id_customer'];
                    
                    // Obtener cliente
                    $customer = new Customer($id_customer);
                    if (!Validate::isLoadedObject($customer)) {
                        continue;
                    }
                    
                    // Verificar si ya tiene alerta
                    $sql = 'SELECT has_alert FROM `' . _DB_PREFIX_ . 'customer_alert` 
                           WHERE id_customer = ' . $id_customer;
                    
                    $hasAlert = (int)$this->db->getValue($sql);
                    
                    if (!$hasAlert) {
                        // Crear alerta automática
                        $this->db->update(
                            'customer_alert',
                            [
                                'has_alert' => 1,
                                'alert_message' => 'ALERTA AUTOMÁTICA: Cliente con múltiples relaciones detectadas',
                                'risk_level' => 'alto',
                                'date_upd' => date('Y-m-d H:i:s')
                            ],
                            'id_customer = ' . $id_customer
                        );
                    }
                }
            }
        }
        
        return $relationsCount;
    }
}