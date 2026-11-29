<?php
/**
 * Columnas de la vista rápida del listado de pedidos (la flecha que despliega el pedido sin entrar).
 *
 * PrestaShop no tiene hook para la tabla de productos de la vista rápida, pero debajo llama a
 * displayOrderPreview con el id del pedido. El módulo deja ahí los datos de cada línea (en el mismo orden
 * que PrestaShop pinta los productos) y el JS rehace la tabla con las columnas en el orden configurado.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Util\Sorter;

class JosrapedidoslistaPreview
{
    const CFG = 'JPL_PREVIEW_COLUMNS';

    /** @var Module */
    private $module;

    /** @var JosrapedidoslistaProducts */
    private $products;

    /** @var array|null */
    private $catalogCache;

    public function __construct($module, JosrapedidoslistaProducts $products)
    {
        $this->module = $module;
        $this->products = $products;
    }

    private function l($s)
    {
        return $this->module->l($s, 'josrapedidoslistapreview');
    }

    /**
     * native: columna de PrestaShop (anchor = cuál es en la tabla de PrestaShop)
     * switch: se puede ocultar (en «Ubicación», Sí = se ve siempre)
     * rename: se le puede cambiar el nombre
     */
    public function catalog()
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }
        $t = Context::getContext()->getTranslator();
        $c = [];
        $c['name'] = ['native' => 1, 'label' => $t->trans('Products', [], 'Admin.Global'), 'rename' => 0,
            'help' => $this->l('Nombre del producto con el número de productos del pedido. Siempre se ve.')];
        $c['reference'] = ['native' => 1, 'label' => $t->trans('Reference', [], 'Admin.Global'), 'switch' => 1];
        $c['location'] = ['native' => 1, 'label' => $t->trans('Stock location', [], 'Admin.Orderscustomers.Feature'), 'switch' => 1,
            'help' => $this->l('PrestaShop solo la enseña si algún producto del pedido tiene ubicación. Activada, sale siempre.')];
        $c['tax'] = ['native' => 1, 'label' => $t->trans('Tax', [], 'Admin.Global'), 'switch' => 1,
            'help' => $this->l('Importe del IVA de la línea. PrestaShop solo la pone en los pedidos de clientes que ven los precios sin IVA.')];
        $c['qty'] = ['native' => 1, 'label' => $t->trans('Quantity', [], 'Admin.Global')];
        $c['total'] = ['native' => 1, 'label' => $t->trans('Total', [], 'Admin.Global'),
            'help' => $this->l('Total de la línea, con o sin IVA según el pedido.')];

        $c['jpl_image'] = ['label' => $this->l('Imagen'), 'help' => $this->l('Miniatura de la combinación pedida o, si no tiene, la del producto.')];
        $c['jpl_unit_price'] = ['label' => $this->l('Precio unidad'), 'help' => $this->l('Precio por unidad, con o sin IVA igual que el total de la línea.')];
        $c['jpl_stock_now'] = ['label' => $this->l('Stock actual'), 'help' => $this->l('Unidades que quedan ahora del producto (o de la combinación).')];
        // las mismas que se pueden añadir en la ficha del pedido
        foreach ($this->products->catalog() as $id => $col) {
            if (!$col['native']) {
                $c[$id] = ['label' => $col['label'], 'help' => $col['help']];
            }
        }

        foreach ($c as $id => &$col) {
            $col['id'] = $id;
            $col['native'] = !empty($col['native']);
            $col['switch'] = !$col['native'] || !empty($col['switch']);
            $col['rename'] = !isset($col['rename']) || $col['rename'];
            $col['default'] = $col['native'] ? $id !== 'location' : false;
            $col['help'] = isset($col['help']) ? $col['help'] : '';
        }
        unset($col);

        return $this->catalogCache = $c;
    }

    /** Lista en el orden guardado; las columnas nuevas de versiones posteriores van al final */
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
                $rows[$r['id']] = ['id' => $r['id'], 'on' => !empty($r['on']), 'names' => $this->cleanNames(isset($r['names']) ? $r['names'] : [])];
            }
        }
        foreach ($cat as $id => $col) {
            if (!isset($rows[$id])) {
                $rows[$id] = ['id' => $id, 'on' => (bool) $col['default'], 'names' => []];
            }
        }
        foreach ($rows as $id => &$r) {
            if (!$cat[$id]['switch']) {
                $r['on'] = true;
            }
            if (!$cat[$id]['rename']) {
                $r['names'] = [];
            }
        }
        unset($r);

        return array_values($rows);
    }

    private function cleanNames($names)
    {
        $out = [];
        if (is_array($names)) {
            foreach ($names as $idLang => $txt) {
                $txt = trim(strip_tags((string) $txt));
                if ($txt !== '') {
                    $out[(int) $idLang] = Tools::substr($txt, 0, 64);
                }
            }
        }

        return $out;
    }

    /** @return int columnas añadidas visibles */
    public function save(array $order, array $on, array $names)
    {
        $cat = $this->catalog();
        $rows = [];
        foreach ($order as $id) {
            $id = (string) $id;
            if (!isset($cat[$id]) || isset($rows[$id])) {
                continue;
            }
            $rows[$id] = ['id' => $id, 'on' => !empty($on[$id]), 'names' => $this->cleanNames(isset($names[$id]) ? $names[$id] : [])];
        }
        // columnas que no llegaron en el envío: se conservan como estaban
        foreach ($this->getSettings() as $r) {
            if (!isset($rows[$r['id']])) {
                $rows[$r['id']] = $r;
            }
        }
        if (!Configuration::updateGlobalValue(self::CFG, json_encode(array_values($rows), JSON_UNESCAPED_UNICODE))) {
            return false;
        }
        $this->catalogCache = null;

        return count(array_filter($rows, function ($r) use ($cat) {
            return $r['on'] && !$cat[$r['id']]['native'];
        }));
    }

    /**
     * Lo que necesita el JS: todas las columnas en orden (las de PrestaShop también, para moverlas),
     * o null si la tabla se queda tal cual la pinta PrestaShop.
     */
    public function jsConfig($idLang)
    {
        $cat = $this->catalog();
        $cols = [];
        $changed = false;
        $showLocation = false;
        $defaultOrder = array_keys(array_filter($cat, function ($c) {
            return $c['native'];
        }));
        $nativeOrder = [];
        foreach ($this->getSettings() as $r) {
            $col = $cat[$r['id']];
            $name = isset($r['names'][$idLang]) ? $r['names'][$idLang] : '';
            if ($col['native']) {
                $nativeOrder[] = $r['id'];
                if ($name !== '') {
                    $changed = true;
                }
                if ($r['id'] === 'location') {
                    // «No» en ubicación = como PrestaShop (sale si algún producto la tiene)
                    $showLocation = $r['on'];
                    $changed = $changed || $r['on'];
                    $r['on'] = true;
                } elseif (!$r['on']) {
                    $changed = true;
                }
            } elseif ($r['on']) {
                $changed = true;
            } else {
                continue;
            }
            $cols[] = [
                'id' => $r['id'],
                'native' => $col['native'],
                'on' => $r['on'],
                'label' => $name !== '' ? $name : ($col['native'] ? '' : $col['label']),
            ];
        }
        if (!$changed && $nativeOrder === $defaultOrder) {
            return null;
        }

        return ['columns' => $cols, 'showLocation' => $showLocation];
    }

    /**
     * Datos de cada producto en el orden en que los pinta PrestaShop en la vista rápida
     * (mismo orden que GetOrderPreviewHandler: referencia y referencia de proveedor, de mayor a menor).
     */
    public function lines($idOrder, array $columns)
    {
        $order = new Order((int) $idOrder);
        if (!Validate::isLoadedObject($order)) {
            return [];
        }
        $wanted = [];
        foreach ($columns as $c) {
            if (!$c['native']) {
                $wanted[] = $c['id'];
            }
        }
        $data = $wanted ? $this->products->lines((int) $order->id) : [];
        $details = $order->getProductsDetail();
        if (class_exists(Sorter::class)) {
            $details = (new Sorter())->natural($details, Sorter::ORDER_DESC, 'product_reference', 'product_supplier_reference');
        }
        $out = [];
        foreach ($details as $d) {
            $idDetail = (int) $d['id_order_detail'];
            $values = [];
            foreach ($wanted as $id) {
                $values[$id] = isset($data[$idDetail][$id]) ? (string) $data[$idDetail][$id] : '';
            }
            $out[] = [
                'name' => (string) $d['product_name'],
                'ref' => (string) $d['product_reference'],
                'qty' => (int) $d['product_quantity'],
                'v' => $values,
            ];
        }

        return $out;
    }
}
