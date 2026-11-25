<?php
/**
 * Datos de las columnas extra de la ficha del pedido, cuando PrestaShop repinta la tabla de productos
 * (producto añadido o cambiado). Pestaña oculta: no sale en el menú.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminJosrapedidoslistaController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    /** Sin pantalla propia: si alguien abre la dirección, va a la configuración del módulo */
    public function initContent()
    {
        if (!$this->ajax) {
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true, [], ['configure' => 'josrapedidoslista']));
        }
        parent::initContent();
    }

    public function ajaxProcessLines()
    {
        header('Content-Type: application/json; charset=utf-8');
        $employee = $this->context->employee;
        if (!$employee || !$employee->can('view', 'AdminOrders')) {
            exit(json_encode(['ok' => false, 'error' => 'Sin permiso para ver pedidos.']));
        }
        $idOrder = (int) Tools::getValue('id_order');
        try {
            $products = new JosrapedidoslistaProducts($this->module);
            exit(json_encode(['ok' => true, 'lines' => $products->lines($idOrder)], JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            exit(json_encode(['ok' => false, 'error' => $e->getMessage()]));
        }
    }
}
