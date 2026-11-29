<?php
/**
 * Columnas extra en la tabla de productos de la ficha del pedido (PrestaShop 9).
 *
 * PrestaShop no tiene hook para esa tabla: el módulo manda los datos de cada línea y el JS pone las columnas
 * donde diga la configuración (entre las de PrestaShop, que no cambian de orden), y las vuelve a poner cuando
 * PrestaShop repinta la tabla.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrapedidoslistaProducts
{
    const CFG = 'JPL_PRODUCT_COLUMNS';

    /** @var Module */
    private $module;

    /** @var array|null */
    private $catalogCache;

    public function __construct($module)
    {
        $this->module = $module;
    }

    private function l($s)
    {
        return $this->module->l($s, 'josrapedidoslistaproducts');
    }

    public static function giftActive()
    {
        return Module::isEnabled('josra_giftproduct')
            && (bool) Db::getInstance()->getValue('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'' . pSQL(_DB_PREFIX_ . 'josra_gift_order_log') . '\'');
    }

    /**
     * native: columna de PrestaShop (no se mueve ni se quita; la de ubicación se puede forzar a verse siempre)
     * anchor: posición lógica de la columna nativa en la tabla de PrestaShop (para colocar detrás las nuevas)
     */
    public function catalog()
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }
        $t = Context::getContext()->getTranslator();
        $c = [];
        $c['unit_price'] = ['native' => 1, 'anchor' => 'price', 'label' => $t->trans('Price per unit', [], 'Admin.Advparameters.Feature')];
        $c['quantity'] = ['native' => 1, 'anchor' => 'qty', 'label' => $t->trans('Quantity', [], 'Admin.Global')];
        $c['location'] = ['native' => 1, 'anchor' => 'location', 'label' => $t->trans('Stock location', [], 'Admin.Orderscustomers.Feature'),
            'switch' => 1, 'help' => $this->l('PrestaShop solo la enseña si algún producto del pedido tiene ubicación. Activada, sale siempre.')];
        $c['refunded'] = ['native' => 1, 'anchor' => 'refunded', 'label' => $t->trans('Refunded', [], 'Admin.Orderscustomers.Feature'),
            'switch' => 1, 'hideable' => 1, 'help' => $this->l('Sí: como en PrestaShop, sale solo si hay devoluciones. No: no sale nunca.')];
        $c['available'] = ['native' => 1, 'anchor' => 'available', 'label' => $t->trans('Available', [], 'Admin.Global'),
            'switch' => 1, 'hideable' => 1, 'help' => $this->l('Stock que hay ahora del producto. No: no sale.')];
        $c['total'] = ['native' => 1, 'anchor' => 'total', 'label' => $t->trans('Total', [], 'Admin.Global')];
        $c['invoice'] = ['native' => 1, 'anchor' => 'invoice', 'label' => $t->trans('Invoice', [], 'Admin.Global'),
            'help' => $this->l('Solo sale si el pedido tiene factura.')];

        $c['jpl_ean13'] = ['label' => $this->l('EAN13')];
        $c['jpl_supplier_reference'] = ['label' => $this->l('Ref. del proveedor')];
        $c['jpl_supplier'] = ['label' => $this->l('Proveedor')];
        $c['jpl_manufacturer'] = ['label' => $this->l('Marca')];
        $c['jpl_weight'] = ['label' => $this->l('Peso'), 'help' => $this->l('Peso de la línea (unidad × cantidad).')];
        $c['jpl_stock_order'] = ['label' => $this->l('Había stock'), 'help' => $this->l('Si al hacer el pedido había stock para servir la línea: «Sí», «No» o cuántas unidades había (2 de 3). PrestaShop no guarda cuánto stock había en total, solo esto.')];
        $c['jpl_cost'] = ['label' => $this->l('Coste'), 'help' => $this->l('Precio de coste por unidad guardado en el pedido; si el pedido no lo tiene, el de la ficha del producto (marcado con *).')];
        $c['jpl_margin'] = ['label' => $this->l('Margen'), 'help' => $this->l('Lo que se gana en la línea sin IVA: (precio sin IVA - coste) × cantidad, y su porcentaje sobre el precio.')];
        $c['jpl_price_excl'] = ['label' => $this->l('Precio sin IVA')];
        $c['jpl_tax_rate'] = ['label' => $this->l('% IVA'), 'help' => $this->l('Con recargo de equivalencia sale separado: 21 % + 5,2 % RE.')];
        $c['jpl_discount'] = ['label' => $this->l('Descuento'), 'help' => $this->l('Rebaja de la línea frente al precio sin descuento (precio específico, regla de catálogo...).')];
        if (self::giftActive()) {
            $c['jpl_gift'] = ['label' => $this->l('Regalo'), 'help' => $this->l('Marca las líneas que son regalo (módulo Producto regalo).')];
        }

        foreach ($c as $id => &$col) {
            $col['id'] = $id;
            $col['native'] = !empty($col['native']);
            $col['switch'] = !$col['native'] || !empty($col['switch']);
            $col['default'] = $col['native'] ? $id !== 'location' : false;
            $col['help'] = isset($col['help']) ? $col['help'] : '';
            $col['hideable'] = !empty($col['hideable']);
        }
        unset($col);

        return $this->catalogCache = $c;
    }

    /** Lista en el orden guardado; las nativas siempre en el orden de PrestaShop */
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
        // las nativas no pueden cambiar de orden entre ellas: se recolocan en su orden y las nuevas quedan donde estaban
        $natives = array_values(array_filter(array_keys($cat), function ($id) use ($cat) {
            return $cat[$id]['native'];
        }));
        $out = [];
        $n = 0;
        foreach ($rows as $id => $r) {
            if ($cat[$id]['native']) {
                $r = $rows[$natives[$n++]];
            }
            if (!$cat[$r['id']]['switch']) {
                $r['on'] = true;
            }
            $out[] = $r;
        }

        return $out;
    }

    public function save(array $order, array $on, array $names)
    {
        $cat = $this->catalog();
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
        foreach ($this->getSettings() as $r) {
            if (!isset($rows[$r['id']])) {
                $rows[$r['id']] = $r;
            }
        }
        Configuration::updateGlobalValue(self::CFG, json_encode(array_values($rows), JSON_UNESCAPED_UNICODE));
        $this->catalogCache = null;

        return count(array_filter($rows, function ($r) use ($cat) {
            return $r['on'] && !$cat[$r['id']]['native'];
        }));
    }

    /**
     * Lo que necesita el JS: columnas nuevas en orden con la columna nativa detrás de la que van, y opciones.
     */
    public function jsConfig($idLang)
    {
        $cat = $this->catalog();
        $after = 'total';
        $cols = [];
        $showLocation = false;
        $hide = [];
        // la primera nativa es el precio: lo que vaya antes se pone delante del precio
        $before = true;
        foreach ($this->getSettings() as $r) {
            $col = $cat[$r['id']];
            if ($col['native']) {
                $after = $col['anchor'];
                $before = false;
                if ($r['id'] === 'location') {
                    $showLocation = $r['on'];
                }
                if ($col['hideable'] && !$r['on']) {
                    $hide[] = $col['anchor'];
                }
                continue;
            }
            if (!$r['on']) {
                continue;
            }
            $cols[] = [
                'id' => $r['id'],
                'label' => isset($r['names'][$idLang]) ? $r['names'][$idLang] : $col['label'],
                'after' => $before ? 'name' : $after,
            ];
        }

        return ['columns' => $cols, 'showLocation' => $showLocation, 'hide' => $hide];
    }

    /**
     * Datos de cada línea del pedido para las columnas visibles: [id_order_detail => [col => texto]].
     */
    public function lines($idOrder)
    {
        $order = new Order((int) $idOrder);
        if (!Validate::isLoadedObject($order)) {
            return [];
        }
        $idLang = (int) Context::getContext()->language->id;
        $p = _DB_PREFIX_;
        // recargo de equivalencia (módulo equivalencesurcharge): sus impuestos van en líneas aparte en order_detail_tax
        $reIds = array_values(array_filter(array_map('intval', explode(',', (string) Configuration::get('EQUIVALENCESURCHARGE_RE_TAX_IDS')))));
        $reSql = $reIds ? '(SELECT SUM(t.rate) FROM `' . $p . 'order_detail_tax` odt INNER JOIN `' . $p . 'tax` t ON t.id_tax = odt.id_tax WHERE odt.id_order_detail = od.id_order_detail AND odt.id_tax IN (' . implode(',', $reIds) . '))' : '0';
        $rows = Db::getInstance()->executeS('
            SELECT od.*, ' . $reSql . ' AS detail_re_rate, s.name AS supplier_name, m.name AS manufacturer_name, pl.link_rewrite,
                IFNULL(NULLIF(pa.wholesale_price, 0), pr.wholesale_price) AS current_cost,
                (SELECT SUM(t.rate) FROM `' . $p . 'order_detail_tax` odt INNER JOIN `' . $p . 'tax` t ON t.id_tax = odt.id_tax WHERE odt.id_order_detail = od.id_order_detail) AS detail_tax_rate
            FROM `' . $p . 'order_detail` od
            LEFT JOIN `' . $p . 'product` pr ON pr.id_product = od.product_id
            LEFT JOIN `' . $p . 'product_attribute` pa ON pa.id_product_attribute = od.product_attribute_id AND od.product_attribute_id > 0
            LEFT JOIN `' . $p . 'supplier` s ON s.id_supplier = pr.id_supplier
            LEFT JOIN `' . $p . 'manufacturer` m ON m.id_manufacturer = pr.id_manufacturer
            LEFT JOIN `' . $p . 'product_lang` pl ON pl.id_product = od.product_id AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = od.id_shop
            WHERE od.id_order = ' . (int) $order->id);

        $gifts = [];
        if (self::giftActive()) {
            foreach ((array) Db::getInstance()->executeS('SELECT id_product, id_product_attribute, rule_name, status FROM `' . $p . 'josra_gift_order_log` WHERE id_order = ' . (int) $order->id) as $g) {
                $gifts[(int) $g['id_product'] . '-' . (int) $g['id_product_attribute']] = $g;
            }
        }

        $currency = new Currency((int) $order->id_currency);
        $iso = $currency->iso_code;
        $locale = Context::getContext()->getCurrentLocale();
        $money = function ($v) use ($locale, $iso) {
            return $locale ? $locale->formatPrice((float) $v, $iso) : Tools::displayPrice((float) $v);
        };
        $num = function ($v, $dec) use ($locale) {
            return $locale ? $locale->formatNumber(round((float) $v, $dec)) : number_format((float) $v, $dec, ',', '.');
        };
        $unit = Configuration::get('PS_WEIGHT_UNIT');
        // el precio «antes» se enseña igual que la tabla de PrestaShop: con o sin IVA según el pedido
        $withTax = (int) $order->getTaxCalculationMethod() === PS_TAX_INC;

        $link = Context::getContext()->link;
        $imageType = ImageType::getFormattedName('small');

        $out = [];
        foreach ((array) $rows as $r) {
            $qty = (int) $r['product_quantity'];
            // PrestaShop guarda cuántas unidades de la línea había en stock al pedir (no el stock total)
            $inStock = (int) $r['product_quantity_in_stock'];
            $price = (float) $r['unit_price_tax_excl'];
            $cost = (float) $r['purchase_supplier_price'] > 0 ? (float) $r['purchase_supplier_price'] : (float) $r['original_wholesale_price'];
            $costMark = '';
            if ($cost <= 0 && (float) $r['current_cost'] > 0) {
                $cost = (float) $r['current_cost'];
                $costMark = ' *';
            }
            $rate = (float) $r['detail_tax_rate'];
            if ($rate <= 0 && (float) $r['tax_rate'] > 0) {
                $rate = (float) $r['tax_rate'];
            }
            if ($rate <= 0 && $price > 0) {
                $rate = ((float) $r['unit_price_tax_incl'] / $price - 1) * 100;
            }
            // IVA y recargo por separado: 21 % + 5,2 % RE
            $re = (float) $r['detail_re_rate'];
            if ($re <= 0 && $reIds) {
                // pedidos antiguos con IVA y recargo sumados en un solo impuesto
                foreach (['21' => 5.2, '10' => 1.4, '4' => 0.5] as $iva => $reRate) {
                    if (abs($rate - ((float) $iva + $reRate)) < 0.001) {
                        $re = $reRate;
                        break;
                    }
                }
            }
            $taxText = $re > 0
                ? $num($rate - $re, 2) . ' % + ' . $num($re, 2) . ' % ' . $this->l('RE')
                : $num($rate, 2) . ' %';
            $before = (float) $r['original_product_price'];
            $discount = '';
            // se compara redondeado a céntimos: PrestaShop redondea el precio al editar la línea y no es un descuento
            if ($before > 0 && round($price * (1 + $rate / 100), 2) < round($before * (1 + $rate / 100), 2)) {
                $pct = (1 - $price / $before) * 100;
                $discount = '-' . $num($pct, 2) . ' % (' . $this->l('antes') . ' ' . $money($withTax ? $before * (1 + $rate / 100) : $before) . ')';
            }
            $margin = '';
            if ($cost > 0) {
                $m = ($price - $cost) * $qty;
                $margin = $money($m) . ($price > 0 ? ' (' . $num(($price - $cost) / $price * 100, 1) . ' %)' : '');
            }
            $gift = '';
            $key = (int) $r['product_id'] . '-' . (int) $r['product_attribute_id'];
            if (isset($gifts[$key])) {
                // en la columna «Regalo» basta con la regla que lo dio; sin regla, «Sí»
                $gift = trim((string) $gifts[$key]['rule_name']) !== '' ? (string) $gifts[$key]['rule_name'] : $this->l('Sí');
            }
            $out[(int) $r['id_order_detail']] = [
                'jpl_ean13' => (string) $r['product_ean13'],
                'jpl_supplier_reference' => (string) $r['product_supplier_reference'],
                'jpl_supplier' => (string) $r['supplier_name'],
                'jpl_manufacturer' => (string) $r['manufacturer_name'],
                'jpl_weight' => (float) $r['product_weight'] > 0 ? $num((float) $r['product_weight'] * $qty, 3) . ' ' . $unit : '',
                'jpl_stock_order' => $inStock >= $qty ? $this->l('Sí') : ($inStock <= 0 ? $this->l('No') : sprintf($this->l('%1$d de %2$d'), $inStock, $qty)),
                'jpl_cost' => $cost > 0 ? $money($cost) . $costMark : '',
                'jpl_margin' => $margin,
                'jpl_price_excl' => $money($price),
                'jpl_tax_rate' => $taxText,
                'jpl_discount' => $discount,
                'jpl_gift' => $gift,
                // vista rápida del listado: precio por unidad como lo enseña PrestaShop, stock de ahora e imagen
                'jpl_unit_price' => $money($withTax ? $r['unit_price_tax_incl'] : $price),
                'jpl_stock_now' => (int) $r['product_id'] ? (string) (int) StockAvailable::getQuantityAvailableByProduct((int) $r['product_id'], (int) $r['product_attribute_id'], (int) $r['id_shop']) : '',
                'jpl_image' => $this->imageUrl($link, $imageType, $r, $idLang),
            ];
        }

        return $out;
    }

    /** miniatura de la combinación (o la portada del producto); vacío si no tiene */
    private function imageUrl($link, $type, array $r, $idLang)
    {
        $idProduct = (int) $r['product_id'];
        if (!$idProduct || (string) $r['link_rewrite'] === '') {
            return '';
        }
        $idImage = 0;
        if ((int) $r['product_attribute_id']) {
            $img = Image::getBestImageAttribute((int) $r['id_shop'], (int) $idLang, $idProduct, (int) $r['product_attribute_id']);
            $idImage = $img && !empty($img['id_image']) ? (int) $img['id_image'] : 0;
        }
        if (!$idImage) {
            $cover = Image::getCover($idProduct);
            $idImage = $cover && !empty($cover['id_image']) ? (int) $cover['id_image'] : 0;
        }

        return $idImage ? $link->getImageLink((string) $r['link_rewrite'], $idProduct . '-' . $idImage, $type) : '';
    }
}
