<?php
/**
 * 1.2.0: columnas en la vista rápida del listado de pedidos (hook displayOrderPreview).
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    return $module->fixHooks();
}
