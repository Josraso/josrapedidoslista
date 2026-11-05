<?php
/**
 * 1.0.1: al arrastrar una columna ya no se desmarca «Visible».
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_0_1($module)
{
    // solo cambia el JS; los hooks se revisan por si se subió por FTP
    foreach (['actionOrderGridDefinitionModifier', 'actionOrderGridQueryBuilderModifier'] as $hook) {
        if (!$module->isRegisteredInHook($hook)) {
            $module->registerHook($hook);
        }
    }

    return true;
}
