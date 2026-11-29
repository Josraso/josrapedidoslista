<?php
/**
 * Columnas del listado de pedidos y de la tabla de productos del pedido (PrestaShop 9)
 *
 * Elige qué columnas se ven en Pedidos > Pedidos, en qué orden y con qué
 * nombre. Añade columnas con datos del pedido que PrestaShop guarda pero no
 * muestra (transportista, factura, importes, direcciones...). Todas se
 * pueden filtrar y ordenar. En la ficha del pedido añade columnas a la tabla
 * de productos (EAN13, coste, margen, peso...), y lo mismo en la vista rápida
 * que se despliega en el listado. La configuración es la misma
 * para todos los empleados.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/JosrapedidoslistaUpdater.php';
require_once __DIR__ . '/classes/JosrapedidoslistaGrid.php';
require_once __DIR__ . '/classes/JosrapedidoslistaProducts.php';
require_once __DIR__ . '/classes/JosrapedidoslistaPreview.php';

class Josrapedidoslista extends Module
{
    const CFG = 'JPL_COLUMNS';

    /** Controlador de las llamadas AJAX: va oculto (sin entrada en el menú) */
    const AJAX_CONTROLLER = 'AdminJosrapedidoslista';

    /** @var array|null */
    private $catalogCache;

    public function __construct()
    {
        $this->name = 'josrapedidoslista';
        $this->tab = 'administration';
        $this->version = '1.2.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Columnas del listado de pedidos');
        $this->description = $this->l('Elige, ordena y renombra las columnas del listado de pedidos, de su vista rápida y de la tabla de productos del pedido, y añade otras con datos del pedido.');
    }

    public function getUpdater()
    {
        return new JosrapedidoslistaUpdater($this);
    }

    public function install()
    {
        return parent::install() && $this->fixHooks();
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();
        foreach (['TS', 'INFO', 'SU', 'LT'] as $k) {
            Configuration::deleteByName('JOSRAPEDIDOSLISTA_UPD_' . $k);
        }
        Configuration::deleteByName(self::CFG);
        Configuration::deleteByName(JosrapedidoslistaProducts::CFG);
        Configuration::deleteByName(JosrapedidoslistaPreview::CFG);
        $this->clearSavedFilters();
        $id = (int) Tab::getIdFromClassName(self::AJAX_CONTROLLER);
        if ($id) {
            $tab = new Tab($id);
            $tab->delete();
        }

        return parent::uninstall();
    }

    /** también se llama al abrir la configuración y al actualizar: por si se subió por FTP */
    public function fixHooks()
    {
        $ok = true;
        foreach (['actionOrderGridDefinitionModifier', 'actionOrderGridQueryBuilderModifier', 'displayAdminOrderMain', 'displayOrderPreview'] as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $ok = $this->registerHook($hook) && $ok;
            }
        }

        return $this->getUpdater()->registerHooks() && $this->installAjaxTab() && $ok;
    }

    /** Pestaña oculta (sin entrada en el menú) para el controlador AJAX: así PrestaShop le da token y permisos */
    private function installAjaxTab()
    {
        if ((int) Tab::getIdFromClassName(self::AJAX_CONTROLLER)) {
            return true;
        }
        $tab = new Tab();
        $tab->class_name = self::AJAX_CONTROLLER;
        $tab->module = $this->name;
        $tab->id_parent = -1;
        $tab->active = 0;
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Columnas de pedidos';
        }

        return (bool) $tab->add();
    }

    private function products()
    {
        return new JosrapedidoslistaProducts($this);
    }

    private function preview()
    {
        return new JosrapedidoslistaPreview($this, $this->products());
    }

    /* ================= hooks ================= */

    public function hookActionOrderGridDefinitionModifier(array $params)
    {
        if (empty($params['definition'])) {
            return;
        }
        try {
            $this->grid()->modifyDefinition($params['definition']);
        } catch (\Throwable $e) {
            // nunca se rompe el listado: se queda como venga de PrestaShop
            $this->log('No se pudieron cambiar las columnas del listado de pedidos: ' . $e->getMessage());
        }
    }

    public function hookActionOrderGridQueryBuilderModifier(array $params)
    {
        if (empty($params['search_query_builder']) || empty($params['count_query_builder']) || empty($params['search_criteria'])) {
            return;
        }
        try {
            $this->grid()->modifyQuery(
                $params['search_query_builder'],
                $params['count_query_builder'],
                $params['search_criteria']
            );
        } catch (\Throwable $e) {
            $this->log('No se pudieron añadir los datos de las columnas extra al listado de pedidos: ' . $e->getMessage());
        }
    }

    /** Aviso al servidor de actualizaciones y JS de la ficha del pedido y de la vista rápida del listado */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
        $controller = $this->context->controller;
        if ($controller && isset($controller->controller_name) && $controller->controller_name === 'AdminOrders') {
            $controller->addCSS($this->_path . 'views/css/order.css?v=' . $this->version);
            $controller->addJS($this->_path . 'views/js/order.js?v=' . $this->version);
            // subido por FTP sin pasar por la actualización: el hook de la vista rápida se registra solo
            if (!$this->isRegisteredInHook('displayOrderPreview')) {
                $this->fixHooks();
            }
            $controller->addCSS($this->_path . 'views/css/preview.css?v=' . $this->version);
            $controller->addJS($this->_path . 'views/js/preview.js?v=' . $this->version);
        }
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /** Datos de las columnas extra de la tabla de productos: el JS los coloca en la tabla */
    public function hookDisplayAdminOrderMain($params)
    {
        if (empty($params['id_order'])) {
            return '';
        }
        try {
            $products = $this->products();
            $cfg = $products->jsConfig((int) $this->context->language->id);
            if (!$cfg['columns'] && !$cfg['showLocation'] && !$cfg['hide']) {
                return '';
            }
            $order = new Order((int) $params['id_order']);
            $cfg['idOrder'] = (int) $order->id;
            $cfg['hasInvoice'] = (bool) $order->hasInvoice();
            $cfg['lines'] = $cfg['columns'] ? $products->lines((int) $order->id) : [];
            $cfg['ajax'] = $this->context->link->getAdminLink(self::AJAX_CONTROLLER) . '&ajax=1&action=lines&id_order=' . (int) $order->id;

            return '<script type="application/json" id="jpl-order-data">'
                . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
                . '</script>';
        } catch (\Throwable $e) {
            $this->log('No se pudieron preparar las columnas de la tabla de productos del pedido: ' . $e->getMessage());

            return '';
        }
    }

    /** Vista rápida del listado (flecha del pedido): datos de las columnas; el JS rehace la tabla de productos */
    public function hookDisplayOrderPreview($params)
    {
        if (empty($params['order_id'])) {
            return '';
        }
        try {
            $preview = $this->preview();
            $cfg = $preview->jsConfig((int) $this->context->language->id);
            if (!$cfg) {
                return '';
            }
            $cfg['lines'] = $preview->lines((int) $params['order_id'], $cfg['columns']);

            return '<script type="application/json" class="jpl-preview-data">'
                . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
                . '</script>';
        } catch (\Throwable $e) {
            $this->log('No se pudieron preparar las columnas de la vista rápida del pedido: ' . $e->getMessage());

            return '';
        }
    }

    private function grid()
    {
        return new JosrapedidoslistaGrid($this, $this->catalog(), $this->getSettings());
    }

    private function log($msg)
    {
        PrestaShopLogger::addLog('josrapedidoslista: ' . $msg, 3, null, 'Module', (int) $this->id, true);
    }

    /* ================= catálogo de columnas ================= */

    /**
     * Todas las columnas que se pueden poner en el listado.
     *
     * native: columna de PrestaShop. Su nombre por defecto es el traducido de PrestaShop.
     * type: text | int | money | date | bool | choice
     * select: expresión SQL que se muestra (columnas extra)
     * expr: expresión SQL para filtrar y ordenar (si no, la de select)
     * joins: tablas que necesita (ver JosrapedidoslistaGrid::JOINS)
     * own_filter: el filtro lo aplica este módulo (en las nativas, PrestaShop)
     */
    public function catalog()
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }
        $g = [
            'native' => $this->l('Columnas de PrestaShop'),
            'order' => $this->l('Pedido'),
            'money' => $this->l('Importes'),
            'customer' => $this->l('Cliente'),
            'delivery' => $this->l('Dirección de entrega'),
            'invoice' => $this->l('Dirección de facturación'),
        ];
        $t = Context::getContext()->getTranslator();
        $b2b = (bool) Configuration::get('PS_B2B_ENABLE');
        $multishop = Shop::isFeatureActive();

        $c = [];
        // --- nativas, en el orden de PrestaShop ---
        $c['id_order'] = ['native' => 1, 'type' => 'int', 'label' => $t->trans('ID', [], 'Admin.Global'), 'help' => $this->l('Lleva la flecha de vista rápida del pedido.')];
        $c['reference'] = ['native' => 1, 'type' => 'text', 'label' => $t->trans('Reference', [], 'Admin.Global')];
        $c['new'] = ['native' => 1, 'type' => 'bool', 'label' => $t->trans('New client', [], 'Admin.Orderscustomers.Feature')];
        $c['country_name'] = ['native' => 1, 'type' => 'choice', 'label' => $t->trans('Delivery', [], 'Admin.Global'), 'help' => $this->l('País de la dirección de entrega.'), 'choices' => 'countries'];
        $c['customer'] = ['native' => 1, 'type' => 'text', 'label' => $t->trans('Customer', [], 'Admin.Global')];
        $c['company'] = ['native' => 1, 'type' => 'text', 'label' => $t->trans('Company', [], 'Admin.Global'), 'default' => $b2b, 'help' => $this->l('Empresa de la ficha del cliente. PrestaShop solo la muestra con el modo B2B activo; aquí puede ponerla siempre.')];
        $c['total_paid_tax_incl'] = ['native' => 1, 'type' => 'money', 'label' => $t->trans('Total', [], 'Admin.Global')];
        $c['payment'] = ['native' => 1, 'type' => 'text', 'label' => $t->trans('Payment', [], 'Admin.Global')];
        $c['osname'] = ['native' => 1, 'type' => 'choice', 'label' => $t->trans('Status', [], 'Admin.Global')];
        $c['date_add'] = ['native' => 1, 'type' => 'date', 'label' => $t->trans('Date', [], 'Admin.Global')];
        $c['shop_name'] = ['native' => 1, 'type' => 'choice', 'label' => $t->trans('Store', [], 'Admin.Global'), 'default' => $multishop, 'choices' => 'shops', 'expr' => 'o.id_shop', 'own_filter' => 1, 'sortable' => 0, 'help' => $this->l('Tienda del pedido (multitienda).')];

        // --- pedido ---
        $c['jpl_id_cart'] = ['g' => 'order', 'type' => 'int', 'label' => $this->l('Carrito'), 'select' => 'o.id_cart'];
        $c['jpl_invoice_number'] = ['g' => 'order', 'type' => 'int', 'label' => $this->l('Nº de factura PS'), 'select' => 'NULLIF(o.invoice_number, 0)', 'expr' => 'o.invoice_number'];
        $c['jpl_invoice_date'] = ['g' => 'order', 'type' => 'date', 'label' => $this->l('Fecha de factura PS'), 'select' => 'o.invoice_date'];
        $c['jpl_delivery_number'] = ['g' => 'order', 'type' => 'int', 'label' => $this->l('Nº de albarán PS'), 'select' => 'NULLIF(o.delivery_number, 0)', 'expr' => 'o.delivery_number'];
        $c['jpl_delivery_date'] = ['g' => 'order', 'type' => 'date', 'label' => $this->l('Fecha de albarán PS'), 'select' => 'o.delivery_date'];
        $c['jpl_date_upd'] = ['g' => 'order', 'type' => 'date', 'label' => $this->l('Última modificación'), 'select' => 'o.date_upd'];
        $c['jpl_carrier'] = ['g' => 'order', 'type' => 'choice', 'label' => $this->l('Transportista'), 'select' => 'IF(jpl_car.name = \'0\', \'' . pSQL(Configuration::get('PS_SHOP_NAME')) . '\', jpl_car.name)', 'expr' => 'jpl_car.name', 'joins' => ['jpl_car'], 'choices' => 'carriers'];
        $c['jpl_tracking'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Nº de seguimiento'), 'select' => "(SELECT GROUP_CONCAT(jpl_oc.tracking_number SEPARATOR ', ') FROM {p}order_carrier jpl_oc WHERE jpl_oc.id_order = o.id_order AND jpl_oc.tracking_number <> '')"];
        $c['jpl_weight'] = ['g' => 'order', 'type' => 'number', 'label' => $this->l('Peso'), 'select' => '(SELECT ROUND(SUM(jpl_ocw.weight), 3) FROM {p}order_carrier jpl_ocw WHERE jpl_ocw.id_order = o.id_order)'];
        $c['jpl_module'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Módulo de pago'), 'select' => 'o.module'];
        $c['jpl_paid'] = ['g' => 'order', 'type' => 'bool', 'label' => $this->l('Estado pagado'), 'select' => 'os.paid', 'help' => $this->l('Si el estado actual cuenta como pagado.')];
        $c['jpl_shipped'] = ['g' => 'order', 'type' => 'bool', 'label' => $this->l('Estado enviado'), 'select' => 'os.shipped', 'help' => $this->l('Si el estado actual cuenta como enviado.')];
        $c['jpl_valid'] = ['g' => 'order', 'type' => 'bool', 'label' => $this->l('Pedido válido'), 'select' => 'o.valid'];
        $c['jpl_products'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Productos'), 'max' => 80,
            'select' => "(SELECT GROUP_CONCAT(CONCAT(jpl_od.product_quantity, ' x ', jpl_od.product_name) ORDER BY jpl_od.id_order_detail SEPARATOR ', ') FROM {p}order_detail jpl_od WHERE jpl_od.id_order = o.id_order)",
            'filter_tpl' => '(EXISTS (SELECT 1 FROM {p}order_detail jpl_odf WHERE jpl_odf.id_order = o.id_order AND (jpl_odf.product_name LIKE :P1 OR jpl_odf.product_reference LIKE :P2)))',
            'help' => $this->l('El filtro busca por nombre o por referencia del producto.')];
        $c['jpl_qty'] = ['g' => 'order', 'type' => 'int', 'label' => $this->l('Unidades'), 'select' => '(SELECT SUM(jpl_odq.product_quantity) FROM {p}order_detail jpl_odq WHERE jpl_odq.id_order = o.id_order)'];
        $c['jpl_vouchers'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Cupones de descuento'), 'select' => "(SELECT GROUP_CONCAT(jpl_ocr.name SEPARATOR ', ') FROM {p}order_cart_rule jpl_ocr WHERE jpl_ocr.id_order = o.id_order)"];
        $c['jpl_message'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Mensaje del cliente'), 'max' => 80,
            'select' => '(SELECT jpl_cm.message FROM {p}customer_thread jpl_ct INNER JOIN {p}customer_message jpl_cm ON jpl_cm.id_customer_thread = jpl_ct.id_customer_thread WHERE jpl_ct.id_order = o.id_order AND jpl_cm.id_employee = 0 ORDER BY jpl_cm.id_customer_message ASC LIMIT 1)',
            'help' => $this->l('Primer mensaje que dejó el cliente en el pedido.')];
        $c['jpl_note'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Nota interna'), 'max' => 80, 'select' => 'o.note'];
        $c['jpl_gift'] = ['g' => 'order', 'type' => 'bool', 'label' => $this->l('Para regalo'), 'select' => 'o.gift'];
        $c['jpl_gift_message'] = ['g' => 'order', 'type' => 'text', 'label' => $this->l('Mensaje de regalo'), 'max' => 80, 'select' => 'o.gift_message'];
        $c['jpl_recyclable'] = ['g' => 'order', 'type' => 'bool', 'label' => $this->l('Embalaje reciclado'), 'select' => 'o.recyclable'];
        $c['jpl_currency'] = ['g' => 'order', 'type' => 'choice', 'label' => $this->l('Moneda'), 'select' => 'cur.iso_code', 'expr' => 'o.id_currency', 'choices' => 'currencies'];
        $c['jpl_lang'] = ['g' => 'order', 'type' => 'choice', 'label' => $this->l('Idioma'), 'select' => 'jpl_lng.name', 'expr' => 'o.id_lang', 'joins' => ['jpl_lng'], 'choices' => 'langs'];

        // --- importes ---
        $money = [
            'jpl_total_paid_tax_excl' => [$this->l('Total sin IVA'), 'o.total_paid_tax_excl'],
            'jpl_total_tax' => [$this->l('IVA del pedido'), '(o.total_paid_tax_incl - o.total_paid_tax_excl)'],
            'jpl_total_products' => [$this->l('Productos sin IVA'), 'o.total_products'],
            'jpl_total_products_wt' => [$this->l('Productos con IVA'), 'o.total_products_wt'],
            'jpl_total_shipping_tax_excl' => [$this->l('Transporte sin IVA'), 'o.total_shipping_tax_excl'],
            'jpl_total_shipping_tax_incl' => [$this->l('Transporte con IVA'), 'o.total_shipping_tax_incl'],
            'jpl_total_discounts_tax_incl' => [$this->l('Descuentos con IVA'), 'o.total_discounts_tax_incl'],
            'jpl_total_wrapping_tax_incl' => [$this->l('Envoltorio con IVA'), 'o.total_wrapping_tax_incl'],
            'jpl_total_paid_real' => [$this->l('Importe cobrado'), 'o.total_paid_real'],
        ];
        foreach ($money as $id => $m) {
            $c[$id] = ['g' => 'money', 'type' => 'money', 'label' => $m[0], 'expr' => $m[1], 'joins' => ['jpl_cul']];
        }

        // --- cliente ---
        $c['jpl_id_customer'] = ['g' => 'customer', 'type' => 'int', 'label' => $this->l('ID cliente'), 'select' => 'o.id_customer'];
        $c['jpl_customer_name'] = ['g' => 'customer', 'type' => 'text', 'label' => $this->l('Cliente (nombre completo)'), 'select' => "CONCAT(cu.firstname, ' ', cu.lastname)"];
        $c['jpl_firstname'] = ['g' => 'customer', 'type' => 'text', 'label' => $this->l('Nombre del cliente'), 'select' => 'cu.firstname'];
        $c['jpl_lastname'] = ['g' => 'customer', 'type' => 'text', 'label' => $this->l('Apellidos del cliente'), 'select' => 'cu.lastname'];
        $c['jpl_email'] = ['g' => 'customer', 'type' => 'text', 'label' => $this->l('Email'), 'select' => 'cu.email'];
        $c['jpl_group'] = ['g' => 'customer', 'type' => 'choice', 'label' => $this->l('Grupo del cliente'), 'select' => 'jpl_grl.name', 'expr' => 'cu.id_default_group', 'joins' => ['jpl_grl'], 'choices' => 'groups', 'help' => $this->l('Grupo por defecto de la ficha del cliente.')];

        // --- direcciones ---
        foreach (['delivery' => ['d', 'a', 'jpl_dst', 'jpl_dcl'], 'invoice' => ['i', 'jpl_ia', 'jpl_ist', 'jpl_icl']] as $grp => $x) {
            list($k, $al, $st, $cl) = $x;
            $base = $al === 'a' ? [] : [$al];
            $c['jpl_' . $k . '_name'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Nombre'), 'select' => "CONCAT($al.firstname, ' ', $al.lastname)", 'joins' => $base];
            $c['jpl_' . $k . '_company'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Empresa'), 'select' => "$al.company", 'joins' => $base];
            $c['jpl_' . $k . '_vat'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('NIF-IVA'), 'select' => "$al.vat_number", 'joins' => $base];
            $c['jpl_' . $k . '_dni'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('DNI / NIF'), 'select' => "$al.dni", 'joins' => $base];
            $c['jpl_' . $k . '_address'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Dirección'), 'select' => "CONCAT_WS(' ', $al.address1, NULLIF($al.address2, ''))", 'joins' => $base];
            $c['jpl_' . $k . '_postcode'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Código postal'), 'select' => "$al.postcode", 'joins' => $base];
            $c['jpl_' . $k . '_city'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Población'), 'select' => "$al.city", 'joins' => $base];
            $c['jpl_' . $k . '_state'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Provincia'), 'select' => "$st.name", 'joins' => array_merge($base, [$st])];
            if ($k === 'i') {
                $c['jpl_i_country'] = ['g' => $grp, 'type' => 'choice', 'label' => $this->l('País'), 'select' => "$cl.name", 'expr' => "$al.id_country", 'joins' => array_merge($base, [$cl]), 'choices' => 'countries'];
            }
            $c['jpl_' . $k . '_phone'] = ['g' => $grp, 'type' => 'text', 'label' => $this->l('Teléfono'), 'select' => "CONCAT_WS(' / ', NULLIF($al.phone, ''), NULLIF($al.phone_mobile, ''))", 'joins' => $base];
        }

        foreach ($c as $id => &$col) {
            $col['id'] = $id;
            $col['g'] = isset($col['g']) ? $col['g'] : 'native';
            $col['group'] = $g[$col['g']];
            $col['native'] = !empty($col['native']);
            if (!isset($col['default'])) {
                $col['default'] = $col['native'];
            }
            if (!$col['native']) {
                $col['own_filter'] = 1;
                if (!isset($col['select'])) {
                    $col['select'] = $col['expr'];
                }
                if (!isset($col['expr'])) {
                    $col['expr'] = $col['select'];
                }
                if (!isset($col['joins'])) {
                    $col['joins'] = [];
                }
            }
        }
        unset($col);

        return $this->catalogCache = $c;
    }

    /* ================= ajustes ================= */

    /**
     * Lista completa de columnas en el orden guardado:
     * [ ['id' => ..., 'on' => bool, 'names' => [id_lang => texto]], ... ]
     * Lo que falta en lo guardado (columnas nuevas de una versión posterior) se añade al final con su valor por defecto.
     */
    public function getSettings()
    {
        $cat = $this->catalog();
        $saved = json_decode((string) Configuration::getGlobalValue(self::CFG), true);
        $rows = [];
        if (is_array($saved)) {
            foreach ($saved as $r) {
                if (!is_array($r) || !isset($r['id']) || !isset($cat[$r['id']]) || isset($rows[$r['id']])) {
                    continue;
                }
                $names = [];
                if (isset($r['names']) && is_array($r['names'])) {
                    foreach ($r['names'] as $idLang => $txt) {
                        $txt = trim((string) $txt);
                        if ($txt !== '') {
                            $names[(int) $idLang] = $txt;
                        }
                    }
                }
                $rows[$r['id']] = ['id' => $r['id'], 'on' => !empty($r['on']), 'names' => $names];
            }
        }
        foreach ($cat as $id => $col) {
            if (!isset($rows[$id])) {
                $rows[$id] = ['id' => $id, 'on' => (bool) $col['default'], 'names' => []];
            }
        }

        return array_values($rows);
    }

    private function saveSettings(array $rows)
    {
        return Configuration::updateGlobalValue(self::CFG, json_encode(array_values($rows), JSON_UNESCAPED_UNICODE));
    }

    /** filtros guardados del listado: se quitan para que no quede ninguno aplicado en una columna oculta */
    private function clearSavedFilters()
    {
        return Db::getInstance()->delete('admin_filter', "filter_id = 'order'");
    }

    /* ================= configuración ================= */

    public function getContent()
    {
        $updater = $this->getUpdater();
        $out = $updater->processRequest();
        $this->fixHooks();
        $tab = in_array(Tools::getValue('jpl_tab'), ['products', 'preview'], true) ? Tools::getValue('jpl_tab') : 'list';

        if (Tools::isSubmit('submitJplReset')) {
            Configuration::deleteByName(self::CFG);
            $this->clearSavedFilters();
            $out .= $this->displayConfirmation($this->l('Se han restaurado las columnas de PrestaShop, con su orden y nombres originales. También se han quitado los filtros guardados del listado.'));
        } elseif (Tools::isSubmit('submitJplSave')) {
            $out .= $this->processSave();
        } elseif (Tools::isSubmit('submitJplProductsReset')) {
            $tab = 'products';
            Configuration::deleteByName(JosrapedidoslistaProducts::CFG);
            $out .= $this->displayConfirmation($this->l('La tabla de productos del pedido vuelve a ser la de PrestaShop: sin columnas añadidas y con los nombres de siempre.'));
        } elseif (Tools::isSubmit('submitJplProductsSave')) {
            $tab = 'products';
            $out .= $this->processProductsSave();
        } elseif (Tools::isSubmit('submitJplPreviewReset')) {
            $tab = 'preview';
            Configuration::deleteByName(JosrapedidoslistaPreview::CFG);
            $out .= $this->displayConfirmation($this->l('La vista rápida del listado vuelve a ser la de PrestaShop: sus columnas, en su orden y con sus nombres.'));
        } elseif (Tools::isSubmit('submitJplPreviewSave')) {
            $tab = 'preview';
            $out .= $this->processPreviewSave();
        }

        $this->context->controller->addJqueryUI('ui.sortable');
        $this->context->controller->addCSS($this->_path . 'views/css/admin.css?v=' . $this->version);
        $this->context->controller->addJS($this->_path . 'views/js/admin.js?v=' . $this->version);

        $cat = $this->catalog();
        $rows = [];
        foreach ($this->getSettings() as $r) {
            $col = $cat[$r['id']];
            $rows[] = [
                'id' => $r['id'],
                'on' => $r['on'],
                'names' => $r['names'],
                'label' => $col['label'],
                'group' => $col['group'],
                'native' => $col['native'],
                'help' => isset($col['help']) ? $col['help'] : '',
                'type' => $this->typeLabel($col['type']),
                'search' => Tools::strtolower($col['label'] . ' ' . $col['group'] . ' ' . $r['id']),
            ];
        }

        $pcat = $this->products()->catalog();
        $prows = [];
        foreach ($this->products()->getSettings() as $r) {
            $col = $pcat[$r['id']];
            $prows[] = [
                'id' => $r['id'],
                'on' => $r['on'],
                'names' => $r['names'],
                'label' => $col['label'],
                'native' => $col['native'],
                'switch' => $col['switch'],
                'help' => $col['help'],
                'search' => Tools::strtolower($col['label'] . ' ' . $r['id']),
            ];
        }

        $vcat = $this->preview()->catalog();
        $vrows = [];
        foreach ($this->preview()->getSettings() as $r) {
            $col = $vcat[$r['id']];
            $vrows[] = [
                'id' => $r['id'],
                'on' => $r['on'],
                'names' => $r['names'],
                'label' => $col['label'],
                'native' => $col['native'],
                'switch' => $col['switch'],
                'rename' => $col['rename'],
                'help' => $col['help'],
                'search' => Tools::strtolower($col['label'] . ' ' . $r['id']),
            ];
        }

        $lastOrder = (int) Db::getInstance()->getValue('SELECT MAX(id_order) FROM `' . _DB_PREFIX_ . 'orders`');
        $this->context->smarty->assign([
            'jpl_tab' => $tab,
            'jpl_rows' => $rows,
            'jpl_langs' => Language::getLanguages(false),
            'jpl_action' => $this->adminUrl(),
            'jpl_orders_url' => $this->context->link->getAdminLink('AdminOrders'),
            'jpl_visible' => count(array_filter($rows, function ($r) {
                return $r['on'];
            })),
            'jpl_total' => count($rows),
            'jpl_prows' => $prows,
            'jpl_pvisible' => count(array_filter($prows, function ($r) {
                return $r['on'];
            })),
            'jpl_vrows' => $vrows,
            'jpl_vvisible' => count(array_filter($vrows, function ($r) {
                return $r['on'];
            })),
            'jpl_gift_active' => JosrapedidoslistaProducts::giftActive(),
            'jpl_gift_installed' => (bool) Module::getModuleIdByName('josra_giftproduct'),
            'jpl_last_order_url' => $lastOrder ? $this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => $lastOrder, 'vieworder' => 1]) : '',
        ]);
        $forms = $this->display(__FILE__, 'views/templates/admin/configure.tpl');

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available']) ? $out . $panel . $forms : $out . $forms . $panel;
    }

    private function processProductsSave()
    {
        $order = Tools::getValue('jpl_order');
        if (!is_array($order) || !$order) {
            return $this->displayError($this->l('No se ha guardado: el formulario llegó sin la lista de columnas. Puede que el servidor haya cortado el envío (max_input_vars). Recargue la página e inténtelo de nuevo.'));
        }
        $on = Tools::getValue('jpl_on');
        $names = Tools::getValue('jpl_name');
        $n = $this->products()->save($order, is_array($on) ? $on : [], is_array($names) ? $names : []);

        return $this->displayConfirmation($n
            ? sprintf($this->l('Guardado: %d columnas añadidas a la tabla de productos del pedido.'), $n)
            : $this->l('Guardado: la tabla de productos del pedido queda sin columnas añadidas.'));
    }

    private function processPreviewSave()
    {
        $order = Tools::getValue('jpl_order');
        if (!is_array($order) || !$order) {
            return $this->displayError($this->l('No se ha guardado: el formulario llegó sin la lista de columnas. Puede que el servidor haya cortado el envío (max_input_vars). Recargue la página e inténtelo de nuevo.'));
        }
        $on = Tools::getValue('jpl_on');
        $names = Tools::getValue('jpl_name');
        $n = $this->preview()->save($order, is_array($on) ? $on : [], is_array($names) ? $names : []);
        if ($n === false) {
            return $this->displayError($this->l('No se ha guardado: la base de datos no aceptó el cambio en la tabla de configuración. Revise que el usuario de MySQL tenga permiso de escritura.'));
        }

        return $this->displayConfirmation($n
            ? sprintf($this->l('Guardado: %d columnas añadidas a la vista rápida del listado de pedidos.'), $n)
            : $this->l('Guardado: la vista rápida del listado queda sin columnas añadidas.'));
    }

    private function processSave()
    {
        $cat = $this->catalog();
        $order = Tools::getValue('jpl_order');
        $on = Tools::getValue('jpl_on');
        $names = Tools::getValue('jpl_name');
        if (!is_array($order) || !$order) {
            return $this->displayError($this->l('No se ha guardado: el formulario llegó sin la lista de columnas. Puede que el servidor haya cortado el envío (max_input_vars). Recargue la página e inténtelo de nuevo.'));
        }
        $on = is_array($on) ? $on : [];
        $names = is_array($names) ? $names : [];

        $rows = [];
        foreach ($order as $id) {
            $id = (string) $id;
            if (!isset($cat[$id]) || isset($rows[$id])) {
                continue;
            }
            $n = [];
            if (isset($names[$id]) && is_array($names[$id])) {
                foreach ($names[$id] as $idLang => $txt) {
                    $txt = trim(strip_tags((string) $txt));
                    if ($txt !== '') {
                        $n[(int) $idLang] = Tools::substr($txt, 0, 64);
                    }
                }
            }
            $rows[$id] = ['id' => $id, 'on' => !empty($on[$id]), 'names' => $n];
        }
        // columnas que no llegaron en el envío: se conservan como estaban
        foreach ($this->getSettings() as $r) {
            if (!isset($rows[$r['id']])) {
                $rows[$r['id']] = $r;
            }
        }

        $visible = array_filter($rows, function ($r) {
            return $r['on'];
        });
        if (!$visible) {
            return $this->displayError($this->l('No se ha guardado: tiene que quedar al menos una columna visible, si no el listado de pedidos se quedaría vacío.'));
        }

        if (!$this->saveSettings($rows)) {
            return $this->displayError($this->l('No se ha guardado: la base de datos no aceptó el cambio en la tabla de configuración. Revise que el usuario de MySQL tenga permiso de escritura.'));
        }
        $this->clearSavedFilters();

        return $this->displayConfirmation(sprintf(
            $this->l('Guardado: %d columnas visibles. Se han quitado los filtros guardados del listado de pedidos para que no quede ninguno activo en una columna oculta.'),
            count($visible)
        ));
    }

    private function typeLabel($type)
    {
        $types = [
            'text' => $this->l('texto'),
            'int' => $this->l('número'),
            'number' => $this->l('número'),
            'money' => $this->l('importe'),
            'date' => $this->l('fecha'),
            'bool' => $this->l('sí / no'),
            'choice' => $this->l('lista'),
        ];

        return isset($types[$type]) ? $types[$type] : $type;
    }

    /** URL completa: en PS 9 la configuración va por ruta Symfony y una dirección relativa da 404 */
    private function adminUrl()
    {
        $admin = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) : '';
        $ssl = (bool) Configuration::get('PS_SSL_ENABLED');
        $base = ($ssl ? Tools::getShopDomainSsl(true) : Tools::getShopDomain(true)) . __PS_BASE_URI__ . $admin . '/index.php';

        return $base . '?controller=AdminModules&configure=' . $this->name . '&tab_module=' . $this->tab
            . '&module_name=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }
}
