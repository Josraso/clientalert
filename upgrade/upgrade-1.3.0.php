<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Sin nada que hacer: lo sustituye la 2.0.0. El archivo se mantiene para pisar el antiguo,
 * que registraba hooks inexistentes y se ejecutaría al actualizar desde la 1.2.0.
 */
function upgrade_module_1_3_0($module)
{
    return true;
}
