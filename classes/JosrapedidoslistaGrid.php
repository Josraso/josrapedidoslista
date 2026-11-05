<?php
/**
 * Cambia la definición y la consulta del listado de pedidos de PrestaShop 9.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
use Doctrine\DBAL\Query\QueryBuilder;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\BooleanColumn;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\DataColumn;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\DateTimeColumn;
use PrestaShop\PrestaShop\Core\Grid\Filter\Filter;
use PrestaShopBundle\Form\Admin\Type\DateRangeType;
use PrestaShopBundle\Form\Admin\Type\YesAndNoChoiceType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrapedidoslistaGrid
{
    /**
     * Tablas que añade el módulo: alias => [desde alias, tabla sin prefijo, condición, necesita :jpl_lang].
     * Los alias o, cu, cur, a, c, cl, os, osl y s los pone ya PrestaShop en sus dos consultas.
     */
    const JOINS = [
        'jpl_car' => ['o', 'carrier', 'jpl_car.id_carrier = o.id_carrier', false],
        'jpl_lng' => ['o', 'lang', 'jpl_lng.id_lang = o.id_lang', false],
        'jpl_cul' => ['o', 'currency_lang', 'jpl_cul.id_currency = o.id_currency AND jpl_cul.id_lang = :jpl_lang', true],
        'jpl_grl' => ['cu', 'group_lang', 'jpl_grl.id_group = cu.id_default_group AND jpl_grl.id_lang = :jpl_lang', true],
        'jpl_dst' => ['a', 'state', 'jpl_dst.id_state = a.id_state', false],
        'jpl_ia' => ['o', 'address', 'jpl_ia.id_address = o.id_address_invoice', false],
        'jpl_ist' => ['jpl_ia', 'state', 'jpl_ist.id_state = jpl_ia.id_state', false],
        'jpl_icl' => ['jpl_ia', 'country_lang', 'jpl_icl.id_country = jpl_ia.id_country AND jpl_icl.id_lang = :jpl_lang', true],
    ];

    /** orden de PrestaShop (OrderQueryBuilder::applySorting), para la consulta de ids que rehace el módulo */
    const NATIVE_SORT = [
        'id_order' => 'o.id_order',
        'country_name' => 'c.id_country',
        'total_paid_tax_incl' => 'o.total_paid_tax_incl',
        'reference' => 'o.`reference`',
        'company' => 'cu.`company`',
        'payment' => 'o.`payment`',
        'customer' => 'CONCAT(LEFT(cu.`firstname`, 1), \'. \', cu.`lastname`)',
        'osname' => 'osl.name',
        'date_add' => 'o.`date_add`',
    ];

    /** @var Module */
    private $module;
    /** @var array */
    private $catalog;
    /** @var array */
    private $settings;
    /** @var Context */
    private $context;
    /** @var int */
    private $paramN = 0;

    public function __construct($module, array $catalog, array $settings)
    {
        $this->module = $module;
        $this->catalog = $catalog;
        $this->settings = $settings;
        $this->context = Context::getContext();
    }

    /* ======================= definición (columnas y filtros) ======================= */

    public function modifyDefinition($definition)
    {
        $columns = $definition->getColumns();
        $filters = $definition->getFilters();
        $idLang = (int) $this->context->language->id;

        $present = [];
        foreach ($columns as $column) {
            $present[$column->getId()] = $column;
        }

        $visible = [];
        foreach ($this->settings as $row) {
            $col = $this->catalog[$row['id']];
            $id = $row['id'];
            $name = isset($row['names'][$idLang]) ? $row['names'][$idLang] : '';

            if (!$row['on']) {
                if (isset($present[$id])) {
                    $columns->remove($id);
                    $filters->remove($id);
                    unset($present[$id]);
                }
                continue;
            }

            if (isset($present[$id])) {
                if ($name !== '') {
                    $present[$id]->setName($name);
                }
            } else {
                $column = $this->buildColumn($col, $name !== '' ? $name : $col['label']);
                if (!$column) {
                    continue;
                }
                // se coloca antes de «Acciones»; el orden final se pone más abajo
                if (isset($present['actions'])) {
                    $columns->addBefore('actions', $column);
                } else {
                    $columns->add($column);
                }
                $present[$id] = $column;
            }

            if (!$filters->get($id)) {
                $filter = $this->buildFilter($col);
                if ($filter) {
                    $filters->add($filter);
                }
            }
            $visible[] = $id;
        }

        // orden: casillas de selección, columnas del módulo en su orden, columnas de otros módulos, «Acciones»
        $final = [];
        if (isset($present['orders_bulk'])) {
            $final[] = 'orders_bulk';
        }
        foreach ($visible as $id) {
            $final[] = $id;
        }
        foreach (array_keys($present) as $id) {
            if ($id !== 'orders_bulk' && $id !== 'actions' && !in_array($id, $final, true)) {
                $final[] = $id;
            }
        }
        if (isset($present['actions'])) {
            $final[] = 'actions';
        }
        foreach ($final as $pos => $id) {
            $columns->move($id, $pos);
        }
    }

    private function buildColumn(array $col, $name)
    {
        $id = $col['id'];
        switch ($col['type']) {
            case 'bool':
                return (new BooleanColumn($id))->setName($name)->setOptions([
                    'field' => $id,
                    'true_name' => $this->context->getTranslator()->trans('Yes', [], 'Admin.Global'),
                    'false_name' => $this->context->getTranslator()->trans('No', [], 'Admin.Global'),
                    'clickable' => true,
                ]);
            case 'date':
                return (new DateTimeColumn($id))->setName($name)->setOptions([
                    'field' => $id,
                    'format' => (string) $this->context->language->date_format_full,
                    'clickable' => true,
                ]);
            default:
                $options = [
                    'field' => $id,
                    'clickable' => true,
                    'sortable' => !isset($col['sortable']) || (bool) $col['sortable'],
                ];
                if (!empty($col['max'])) {
                    $options['max_displayed_characters'] = (int) $col['max'];
                }

                return (new DataColumn($id))->setName($name)->setOptions($options);
        }
    }

    private function buildFilter(array $col)
    {
        $id = $col['id'];
        $t = $this->context->getTranslator();
        switch ($col['type']) {
            case 'bool':
                return (new Filter($id, YesAndNoChoiceType::class))->setAssociatedColumn($id);
            case 'date':
                return (new Filter($id, DateRangeType::class))
                    ->setTypeOptions(['required' => false])
                    ->setAssociatedColumn($id);
            case 'choice':
                $choices = $this->choices(isset($col['choices']) ? $col['choices'] : '');
                if ($choices) {
                    return (new Filter($id, ChoiceType::class))
                        ->setTypeOptions([
                            'required' => false,
                            'choices' => $choices,
                            'translation_domain' => false,
                        ])
                        ->setAssociatedColumn($id);
                }
                // sin lista: se filtra escribiendo
                // no break
            default:
                $ph = in_array($col['type'], ['int', 'number', 'money'], true)
                    ? $this->module->l('Ej.: 50, >50, 10-20', 'josrapedidoslistagrid')
                    : $t->trans('Search', [], 'Admin.Actions');

                return (new Filter($id, TextType::class))
                    ->setTypeOptions([
                        'required' => false,
                        'attr' => ['placeholder' => $ph],
                    ])
                    ->setAssociatedColumn($id);
        }
    }

    /** listas de los desplegables de filtro: [texto => valor] */
    private function choices($type)
    {
        $db = Db::getInstance();
        $idLang = (int) $this->context->language->id;
        $out = [];
        switch ($type) {
            case 'countries':
                $sql = 'SELECT c.id_country AS v, cl.name AS n FROM ' . _DB_PREFIX_ . 'country c
                    INNER JOIN ' . _DB_PREFIX_ . 'country_lang cl ON cl.id_country = c.id_country AND cl.id_lang = ' . $idLang . '
                    ORDER BY cl.name';
                break;
            case 'carriers':
                // por nombre: al editar un transportista PrestaShop crea otro id con el mismo nombre
                $sql = 'SELECT DISTINCT ca.name AS v, ca.name AS n FROM ' . _DB_PREFIX_ . 'carrier ca
                    WHERE ca.deleted = 0 OR ca.id_carrier IN (SELECT DISTINCT o.id_carrier FROM ' . _DB_PREFIX_ . 'orders o)
                    ORDER BY ca.name';
                break;
            case 'currencies':
                $sql = 'SELECT id_currency AS v, iso_code AS n FROM ' . _DB_PREFIX_ . 'currency ORDER BY iso_code';
                break;
            case 'langs':
                $sql = 'SELECT id_lang AS v, name AS n FROM ' . _DB_PREFIX_ . 'lang ORDER BY name';
                break;
            case 'groups':
                $sql = 'SELECT id_group AS v, name AS n FROM ' . _DB_PREFIX_ . 'group_lang WHERE id_lang = ' . $idLang . ' ORDER BY name';
                break;
            case 'shops':
                $sql = 'SELECT id_shop AS v, name AS n FROM ' . _DB_PREFIX_ . 'shop ORDER BY name';
                break;
            default:
                return [];
        }
        foreach ($db->executeS($sql) ?: [] as $r) {
            $label = (string) $r['n'];
            if ($type === 'carriers' && $label === '0') {
                $label = (string) Configuration::get('PS_SHOP_NAME');
            }
            // nombres repetidos: se distinguen con el valor para no perder ninguno
            if (isset($out[$label])) {
                $label .= ' (' . $r['v'] . ')';
            }
            $out[$label] = (string) $r['v'];
        }

        return $out;
    }

    /* ======================= consulta ======================= */

    public function modifyQuery(QueryBuilder $search, QueryBuilder $count, $criteria)
    {
        $visible = [];
        foreach ($this->settings as $row) {
            if ($row['on']) {
                $visible[$row['id']] = $this->catalog[$row['id']];
            }
        }

        // columnas extra: lo que se muestra
        $selects = [];
        $showJoins = [];
        foreach ($visible as $id => $col) {
            if (!$col['native']) {
                $selects[] = $this->selectExpr($col) . ' AS `' . $id . '`';
                $showJoins = array_merge($showJoins, $col['joins']);
            }
        }

        // filtros que aplica el módulo
        $filterValues = $criteria->getFilters();
        $conds = [];
        $condJoins = [];
        foreach ($visible as $id => $col) {
            if (empty($col['own_filter']) || !isset($filterValues[$id])) {
                continue;
            }
            $cond = $this->condition($col, $filterValues[$id]);
            if ($cond) {
                $conds[] = $cond;
                $condJoins = array_merge($condJoins, isset($col['joins']) ? $col['joins'] : []);
            }
        }

        // orden por una columna extra
        $sortCol = null;
        $orderBy = (string) $criteria->getOrderBy();
        if ($orderBy !== '' && isset($visible[$orderBy]) && !$visible[$orderBy]['native']) {
            $sortCol = $visible[$orderBy];
            $condJoins = array_merge($condJoins, $sortCol['joins']);
        }
        $way = strtolower((string) $criteria->getOrderWay()) === 'asc' ? 'ASC' : 'DESC';

        if (!$selects && !$conds && !$sortCol) {
            return;
        }

        $derived = $this->isDerived($search);

        // PS 9.2 pagina primero los ids en una subconsulta («paginated»): si hay filtro u orden propio,
        // esa subconsulta se rehace con ellos, si no se filtraría solo la página ya cortada.
        if ($derived && ($conds || $sortCol)) {
            $ids = clone $count;
            $this->addJoins($ids, $condJoins);
            $this->addConds($ids, $conds);
            $ids->select('o.id_order');
            $ids->resetOrderBy();
            if ($sortCol) {
                $ids->orderBy($this->sortExpr($sortCol), $way);
            } elseif (isset(self::NATIVE_SORT[$orderBy])) {
                $ids->orderBy(self::NATIVE_SORT[$orderBy], $way);
            }
            if ($orderBy !== 'id_order') {
                $ids->addOrderBy('o.`id_order`', $way);
            }
            if (null !== $criteria->getLimit()) {
                $ids->setMaxResults((int) $criteria->getLimit());
            }
            if (null !== $criteria->getOffset()) {
                $ids->setFirstResult((int) $criteria->getOffset());
            }
            $this->replaceFrom($search, '(' . $ids->getSQL() . ')', 'paginated');
            $search->setParameters(
                array_merge($search->getParameters(), $ids->getParameters()),
                array_merge($search->getParameterTypes(), $ids->getParameterTypes())
            );
        }

        // recuento
        if ($conds) {
            $this->addJoins($count, $condJoins);
            $this->addConds($count, $conds);
        }

        // consulta de la página
        $searchJoins = $showJoins;
        if (!$derived) {
            $searchJoins = array_merge($searchJoins, $condJoins);
        }
        $this->addJoins($search, $searchJoins);
        foreach ($selects as $sel) {
            $search->addSelect($sel);
        }
        if (!$derived) {
            $this->addConds($search, $conds);
        }
        if ($sortCol) {
            $search->orderBy($this->sortExpr($sortCol), $way);
            if ($orderBy !== 'id_order') {
                $search->addOrderBy('o.`id_order`', $way);
            }
        }
    }

    private function isDerived(QueryBuilder $qb)
    {
        return (bool) preg_match('/\)\s+paginated\b/', $qb->getSQL());
    }

    /** cambia el FROM de la consulta (la subconsulta de ids) manteniendo el alias y sus JOIN */
    private function replaceFrom(QueryBuilder $qb, $from, $alias)
    {
        $done = false;
        if (property_exists($qb, 'sqlParts')) {
            $ref = new ReflectionProperty(QueryBuilder::class, 'sqlParts');
            $ref->setAccessible(true);
            $parts = $ref->getValue($qb);
            if (is_array($parts) && array_key_exists('from', $parts)) {
                $parts['from'] = [];
                $ref->setValue($qb, $parts);
                $done = true;
            }
        }
        if (!$done && method_exists($qb, 'resetQueryPart')) {
            $qb->resetQueryPart('from');
            $done = true;
        }
        if (!$done) {
            throw new RuntimeException('esta versión de Doctrine DBAL no deja cambiar la subconsulta de paginación del listado');
        }
        $qb->from($from, $alias);
    }

    private function addJoins(QueryBuilder $qb, array $aliases)
    {
        $needed = [];
        foreach (array_unique($aliases) as $alias) {
            // primero la tabla de la que depende
            $from = self::JOINS[$alias][0];
            if (isset(self::JOINS[$from])) {
                $needed[$from] = true;
            }
            $needed[$alias] = true;
        }
        $lang = false;
        foreach (array_keys(self::JOINS) as $alias) {
            if (empty($needed[$alias])) {
                continue;
            }
            list($from, $table, $on, $useLang) = self::JOINS[$alias];
            $qb->leftJoin($from, _DB_PREFIX_ . $table, $alias, $on);
            $lang = $lang || $useLang;
        }
        if ($lang) {
            $qb->setParameter('jpl_lang', (int) $this->context->language->id);
        }
    }

    private function addConds(QueryBuilder $qb, array $conds)
    {
        foreach ($conds as $cond) {
            $qb->andWhere($cond['sql']);
            foreach ($cond['params'] as $name => $value) {
                $qb->setParameter($name, $value);
            }
        }
    }

    private function sql($expr)
    {
        return str_replace('{p}', _DB_PREFIX_, $expr);
    }

    private function selectExpr(array $col)
    {
        if ($col['type'] === 'money') {
            return 'CONCAT(FORMAT(' . $this->sql($col['expr']) . ', 2, \'' . $this->dbLocale() . '\'), \' \', COALESCE(jpl_cul.symbol, cur.iso_code))';
        }

        return $this->sql($col['select']);
    }

    private function sortExpr(array $col)
    {
        return $this->sql($col['expr']);
    }

    private function dbLocale()
    {
        $locale = str_replace('-', '_', (string) $this->context->language->locale);

        return preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale) ? $locale : 'es_ES';
    }

    private function param()
    {
        return 'jpl_f' . (++$this->paramN);
    }

    /** condición SQL de un filtro: ['sql' => ..., 'params' => [...]] o null si el valor está vacío */
    private function condition(array $col, $value)
    {
        $expr = $this->sql($col['expr']);

        if ($col['type'] === 'date') {
            if (!is_array($value)) {
                return null;
            }
            $parts = [];
            $params = [];
            if (!empty($value['from'])) {
                $p = $this->param();
                $parts[] = "$expr >= :$p";
                $params[$p] = $value['from'] . ' 00:00:00';
            }
            if (!empty($value['to'])) {
                $p = $this->param();
                $parts[] = "$expr <= :$p";
                $params[$p] = $value['to'] . ' 23:59:59';
            }

            return $parts ? ['sql' => implode(' AND ', $parts), 'params' => $params] : null;
        }

        if (is_array($value)) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if ($col['type'] === 'bool' || $col['type'] === 'choice') {
            $p = $this->param();

            return ['sql' => "$expr = :$p", 'params' => [$p => $value]];
        }

        if (in_array($col['type'], ['int', 'number', 'money'], true)) {
            $num = $this->numberCondition($expr, $value, $col['type'] !== 'int');
            if ($num) {
                return $num;
            }
            // no es un número: se busca como texto
            $p = $this->param();

            return ['sql' => "CAST($expr AS CHAR) LIKE :$p", 'params' => [$p => '%' . $value . '%']];
        }

        // texto
        if (!empty($col['filter_tpl'])) {
            $sql = $this->sql($col['filter_tpl']);
            $params = [];
            foreach (['P1', 'P2'] as $ph) {
                if (strpos($sql, ':' . $ph) !== false) {
                    $p = $this->param();
                    $sql = str_replace(':' . $ph, ':' . $p, $sql);
                    $params[$p] = '%' . $value . '%';
                }
            }

            return ['sql' => $sql, 'params' => $params];
        }
        $p = $this->param();

        return ['sql' => "$expr LIKE :$p", 'params' => [$p => '%' . $value . '%']];
    }

    /** «50», «>50», «<=50», «10-20» o «10..20» (coma o punto decimal) */
    private function numberCondition($expr, $value, $decimals)
    {
        $v = str_replace([' ', '€', '$', '£'], '', $value);
        $v = str_replace(',', '.', $v);
        $num = '(-?\d+(?:\.\d+)?)';
        $cmp = $decimals ? "ROUND($expr, 2)" : $expr;

        if (preg_match('/^' . $num . '(?:-|\.\.)' . $num . '$/', $v, $m)) {
            $a = $this->param();
            $b = $this->param();
            $lo = min((float) $m[1], (float) $m[2]);
            $hi = max((float) $m[1], (float) $m[2]);

            return ['sql' => "$cmp BETWEEN :$a AND :$b", 'params' => [$a => $lo, $b => $hi]];
        }
        if (preg_match('/^(>=|<=|<>|!=|>|<|=)?' . $num . '$/', $v, $m)) {
            $op = $m[1] === '' ? '=' : ($m[1] === '!=' ? '<>' : $m[1]);
            $p = $this->param();

            return ['sql' => "$cmp $op :$p", 'params' => [$p => (float) $m[2]]];
        }

        return null;
    }
}
