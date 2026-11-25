<?php
/**
 * 1.1.0: columnas en la tabla de productos de la ficha del pedido y actualizaciones desde el servidor de josra.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    // hooks nuevos (ficha del pedido y actualizador) y pestaña oculta del controlador AJAX
    return $module->fixHooks();
}
