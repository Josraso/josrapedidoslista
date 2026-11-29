{*
 * @author    josra
 * @copyright josra
 * @license   Comercial
 *}
<ul class="nav nav-tabs jpl-tabs" role="tablist">
  <li class="{if $jpl_tab == 'list'}active{/if}">
    <a href="#jpl-tab-list" data-toggle="tab" role="tab"><i class="icon-list"></i> {l s='Listado de pedidos' mod='josrapedidoslista'}</a>
  </li>
  <li class="{if $jpl_tab == 'preview'}active{/if}">
    <a href="#jpl-tab-preview" data-toggle="tab" role="tab"><i class="icon-eye"></i> {l s='Vista rápida del listado' mod='josrapedidoslista'}</a>
  </li>
  <li class="{if $jpl_tab == 'products'}active{/if}">
    <a href="#jpl-tab-products" data-toggle="tab" role="tab"><i class="icon-shopping-cart"></i> {l s='Productos del pedido' mod='josrapedidoslista'}</a>
  </li>
</ul>

<div class="tab-content">
<div class="tab-pane{if $jpl_tab == 'list'} active{/if}" id="jpl-tab-list" role="tabpanel">
<form class="jpl-form" method="post" action="{$jpl_action|escape:'html':'UTF-8'}">
  <input type="hidden" name="jpl_tab" value="list">
  <div class="panel">
    <div class="panel-heading">
      <i class="icon-list"></i> {l s='Columnas del listado de pedidos' mod='josrapedidoslista'}
      <span class="badge jpl-count">{$jpl_visible|intval} / {$jpl_total|intval}</span>
    </div>

    <div class="alert alert-info">
      <p>{l s='Marque las columnas que quiere ver en Pedidos > Pedidos, arrástrelas (o use las flechas) para ponerlas en orden y, si quiere, cámbieles el nombre. Si deja el nombre vacío se usa el de siempre.' mod='josrapedidoslista'}</p>
      <p>{l s='Todas las columnas visibles se pueden filtrar y ordenar desde el propio listado. En los importes y números puede escribir 50, >50, <50 o 10-20.' mod='josrapedidoslista'}</p>
      <p>{l s='La configuración es la misma para todos los empleados. Al guardar se quitan los filtros que hubiera puestos en el listado, para que no quede ninguno activo en una columna que se oculte.' mod='josrapedidoslista'}</p>
      <p>{l s='Las casillas de selección y la columna «Acciones» van siempre al principio y al final. Las columnas que añadan otros módulos se quedan delante de «Acciones». El botón «Exportar» de PrestaShop exporta los pedidos filtrados, pero con sus columnas de siempre.' mod='josrapedidoslista'}</p>
    </div>

    <div class="row jpl-toolbar">
      <div class="col-sm-5">
        <div class="input-group">
          <span class="input-group-addon"><i class="icon-search"></i></span>
          <input type="text" class="form-control jpl-search" placeholder="{l s='Buscar columna...' mod='josrapedidoslista'}">
        </div>
      </div>
      <div class="col-sm-7 text-right">
        <div class="btn-group" role="group">
          <button type="button" class="btn btn-default active" data-jpl-show="all">{l s='Todas' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="on">{l s='Solo visibles' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="off">{l s='Solo ocultas' mod='josrapedidoslista'}</button>
        </div>
        <a class="btn btn-default" href="{$jpl_orders_url|escape:'html':'UTF-8'}" target="_blank">
          <i class="icon-external-link"></i> {l s='Abrir el listado de pedidos' mod='josrapedidoslista'}
        </a>
      </div>
    </div>

    <table class="table jpl-table" id="jpl-table">
      <thead>
        <tr>
          <th class="fixed-width-xs"></th>
          <th class="fixed-width-xs text-center">{l s='Pos.' mod='josrapedidoslista'}</th>
          <th class="fixed-width-lg">{l s='Visible' mod='josrapedidoslista'}</th>
          <th>{l s='Columna' mod='josrapedidoslista'}</th>
          <th>{l s='Nombre en el listado' mod='josrapedidoslista'}</th>
          <th class="fixed-width-sm text-right">{l s='Mover' mod='josrapedidoslista'}</th>
        </tr>
      </thead>
      <tbody>
      {foreach from=$jpl_rows item=r}
        <tr class="jpl-row{if !$r.on} jpl-off{/if}" data-id="{$r.id|escape:'html':'UTF-8'}" data-search="{$r.search|escape:'html':'UTF-8'}">
          <td class="jpl-handle" title="{l s='Arrastrar para mover' mod='josrapedidoslista'}"><i class="icon-arrows"></i>
            <input type="hidden" name="jpl_order[]" value="{$r.id|escape:'html':'UTF-8'}">
          </td>
          <td class="text-center jpl-pos"></td>
          <td>
            <span class="switch prestashop-switch fixed-width-lg">
              <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jpl_on_{$r.id|escape:'html':'UTF-8'}" value="1"{if $r.on} checked="checked"{/if}>
              <label for="jpl_on_{$r.id|escape:'html':'UTF-8'}">{l s='Sí' mod='josrapedidoslista'}</label>
              <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jpl_off_{$r.id|escape:'html':'UTF-8'}" value="0"{if !$r.on} checked="checked"{/if}>
              <label for="jpl_off_{$r.id|escape:'html':'UTF-8'}">{l s='No' mod='josrapedidoslista'}</label>
              <a class="slide-button btn"></a>
            </span>
          </td>
          <td>
            <strong>{$r.label|escape:'html':'UTF-8'}</strong>
            <br><span class="label {if $r.native}label-primary{else}label-default{/if}">{$r.group|escape:'html':'UTF-8'}</span>
            <span class="text-muted">{$r.type|escape:'html':'UTF-8'}</span>
            {if $r.help}<p class="help-block">{$r.help|escape:'html':'UTF-8'}</p>{/if}
          </td>
          <td>
            {foreach from=$jpl_langs item=lang}
              {if count($jpl_langs) > 1}<div class="input-group jpl-name">
                <span class="input-group-addon">{$lang.iso_code|upper|escape:'html':'UTF-8'}</span>{/if}
                <input type="text" class="form-control" maxlength="64"
                       name="jpl_name[{$r.id|escape:'html':'UTF-8'}][{$lang.id_lang|intval}]"
                       value="{if isset($r.names[$lang.id_lang])}{$r.names[$lang.id_lang]|escape:'html':'UTF-8'}{/if}"
                       placeholder="{$r.label|escape:'html':'UTF-8'}">
              {if count($jpl_langs) > 1}</div>{/if}
            {/foreach}
          </td>
          <td class="text-right">
            <div class="btn-group">
              <button type="button" class="btn btn-default btn-sm jpl-up" title="{l s='Subir' mod='josrapedidoslista'}"><i class="icon-chevron-up"></i></button>
              <button type="button" class="btn btn-default btn-sm jpl-down" title="{l s='Bajar' mod='josrapedidoslista'}"><i class="icon-chevron-down"></i></button>
            </div>
          </td>
        </tr>
      {/foreach}
      </tbody>
    </table>

    <div class="panel-footer">
      <button type="submit" name="submitJplSave" value="1" class="btn btn-default pull-right">
        <i class="process-icon-save"></i> {l s='Guardar' mod='josrapedidoslista'}
      </button>
      <button type="submit" name="submitJplReset" value="1" class="btn btn-default jpl-reset"
              data-confirm="{l s='¿Volver a las columnas de PrestaShop? Se pierden el orden, los nombres y las columnas añadidas.' mod='josrapedidoslista'}">
        <i class="process-icon-refresh"></i> {l s='Restaurar columnas de PrestaShop' mod='josrapedidoslista'}
      </button>
    </div>
  </div>
</form>
</div>

<div class="tab-pane{if $jpl_tab == 'preview'} active{/if}" id="jpl-tab-preview" role="tabpanel">
<form class="jpl-form" method="post" action="{$jpl_action|escape:'html':'UTF-8'}">
  <input type="hidden" name="jpl_tab" value="preview">
  <div class="panel">
    <div class="panel-heading">
      <i class="icon-eye"></i> {l s='Columnas de la vista rápida del listado de pedidos' mod='josrapedidoslista'}
      <span class="badge jpl-count">{$jpl_vvisible|intval} / {count($jpl_vrows)|intval}</span>
    </div>

    <div class="alert alert-info">
      <p>{l s='Es la tabla de productos que sale al desplegar un pedido con la flecha del listado, sin entrar en él. Active las columnas que quiera y póngalas en el orden que quiera arrastrándolas (o con las flechas); aquí también se mueven las de PrestaShop. Si deja el nombre vacío se usa el de siempre.' mod='josrapedidoslista'}</p>
      <p>{l s='El nombre del producto, la cantidad y el total se ven siempre. La columna «Impuestos» solo la pone PrestaShop en los pedidos de clientes que ven los precios sin IVA.' mod='josrapedidoslista'}</p>
      {if !$jpl_gift_active}
        <p>{if $jpl_gift_installed}{l s='La columna «Regalo» aparece cuando el módulo Producto regalo esté activo.' mod='josrapedidoslista'}{else}{l s='Con el módulo Producto regalo instalado y activo aparece también la columna «Regalo».' mod='josrapedidoslista'}{/if}</p>
      {/if}
    </div>

    <div class="row jpl-toolbar">
      <div class="col-sm-5">
        <div class="input-group">
          <span class="input-group-addon"><i class="icon-search"></i></span>
          <input type="text" class="form-control jpl-search" placeholder="{l s='Buscar columna...' mod='josrapedidoslista'}">
        </div>
      </div>
      <div class="col-sm-7 text-right">
        <div class="btn-group" role="group">
          <button type="button" class="btn btn-default active" data-jpl-show="all">{l s='Todas' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="on">{l s='Solo visibles' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="off">{l s='Solo ocultas' mod='josrapedidoslista'}</button>
        </div>
        <a class="btn btn-default" href="{$jpl_orders_url|escape:'html':'UTF-8'}" target="_blank">
          <i class="icon-external-link"></i> {l s='Abrir el listado de pedidos' mod='josrapedidoslista'}
        </a>
      </div>
    </div>

    <table class="table jpl-table">
      <thead>
        <tr>
          <th class="fixed-width-xs"></th>
          <th class="fixed-width-xs text-center">{l s='Pos.' mod='josrapedidoslista'}</th>
          <th class="fixed-width-lg">{l s='Visible' mod='josrapedidoslista'}</th>
          <th>{l s='Columna' mod='josrapedidoslista'}</th>
          <th>{l s='Nombre en la tabla' mod='josrapedidoslista'}</th>
          <th class="fixed-width-sm text-right">{l s='Mover' mod='josrapedidoslista'}</th>
        </tr>
      </thead>
      <tbody>
      {foreach from=$jpl_vrows item=r}
        <tr class="jpl-row{if !$r.on} jpl-off{/if}" data-id="{$r.id|escape:'html':'UTF-8'}" data-search="{$r.search|escape:'html':'UTF-8'}">
          <td class="jpl-handle" title="{l s='Arrastrar para mover' mod='josrapedidoslista'}"><i class="icon-arrows"></i>
            <input type="hidden" name="jpl_order[]" value="{$r.id|escape:'html':'UTF-8'}">
          </td>
          <td class="text-center jpl-pos"></td>
          <td>
            {if $r.switch}
              <span class="switch prestashop-switch fixed-width-lg">
                <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jplv_on_{$r.id|escape:'html':'UTF-8'}" value="1"{if $r.on} checked="checked"{/if}>
                <label for="jplv_on_{$r.id|escape:'html':'UTF-8'}">{l s='Sí' mod='josrapedidoslista'}</label>
                <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jplv_off_{$r.id|escape:'html':'UTF-8'}" value="0"{if !$r.on} checked="checked"{/if}>
                <label for="jplv_off_{$r.id|escape:'html':'UTF-8'}">{l s='No' mod='josrapedidoslista'}</label>
                <a class="slide-button btn"></a>
              </span>
            {else}
              <input type="hidden" class="jpl-always" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" value="1">
              <span class="text-muted">{l s='Siempre' mod='josrapedidoslista'}</span>
            {/if}
          </td>
          <td>
            <strong>{$r.label|escape:'html':'UTF-8'}</strong>
            <br><span class="label {if $r.native}label-primary{else}label-default{/if}">{if $r.native}{l s='Columna de PrestaShop' mod='josrapedidoslista'}{else}{l s='Columna añadida' mod='josrapedidoslista'}{/if}</span>
            {if $r.id == 'location'}<span class="text-muted">{l s='Sí = se ve siempre' mod='josrapedidoslista'}</span>{/if}
            {if $r.help}<p class="help-block">{$r.help|escape:'html':'UTF-8'}</p>{/if}
          </td>
          <td>
            {if $r.rename}
              {foreach from=$jpl_langs item=lang}
                {if count($jpl_langs) > 1}<div class="input-group jpl-name">
                  <span class="input-group-addon">{$lang.iso_code|upper|escape:'html':'UTF-8'}</span>{/if}
                  <input type="text" class="form-control" maxlength="64"
                         name="jpl_name[{$r.id|escape:'html':'UTF-8'}][{$lang.id_lang|intval}]"
                         value="{if isset($r.names[$lang.id_lang])}{$r.names[$lang.id_lang]|escape:'html':'UTF-8'}{/if}"
                         placeholder="{$r.label|escape:'html':'UTF-8'}">
                {if count($jpl_langs) > 1}</div>{/if}
              {/foreach}
            {else}
              <span class="text-muted">{l s='El de PrestaShop' mod='josrapedidoslista'}</span>
            {/if}
          </td>
          <td class="text-right">
            <div class="btn-group">
              <button type="button" class="btn btn-default btn-sm jpl-up" title="{l s='Subir' mod='josrapedidoslista'}"><i class="icon-chevron-up"></i></button>
              <button type="button" class="btn btn-default btn-sm jpl-down" title="{l s='Bajar' mod='josrapedidoslista'}"><i class="icon-chevron-down"></i></button>
            </div>
          </td>
        </tr>
      {/foreach}
      </tbody>
    </table>

    <div class="panel-footer">
      <button type="submit" name="submitJplPreviewSave" value="1" class="btn btn-default pull-right">
        <i class="process-icon-save"></i> {l s='Guardar' mod='josrapedidoslista'}
      </button>
      <button type="submit" name="submitJplPreviewReset" value="1" class="btn btn-default jpl-reset"
              data-confirm="{l s='¿Dejar la vista rápida como la de PrestaShop? Se quitan las columnas añadidas, el orden y los nombres.' mod='josrapedidoslista'}">
        <i class="process-icon-refresh"></i> {l s='Restaurar vista rápida de PrestaShop' mod='josrapedidoslista'}
      </button>
    </div>
  </div>
</form>
</div>

<div class="tab-pane{if $jpl_tab == 'products'} active{/if}" id="jpl-tab-products" role="tabpanel">
<form class="jpl-form" method="post" action="{$jpl_action|escape:'html':'UTF-8'}">
  <input type="hidden" name="jpl_tab" value="products">
  <div class="panel">
    <div class="panel-heading">
      <i class="icon-shopping-cart"></i> {l s='Columnas de la tabla de productos del pedido' mod='josrapedidoslista'}
      <span class="badge jpl-count">{$jpl_pvisible|intval} / {count($jpl_prows)|intval}</span>
    </div>

    <div class="alert alert-info">
      <p>{l s='Son las columnas de la tabla «Productos» de la ficha de cada pedido. Active las que quiera añadir y póngalas donde quiera: arrástrelas (o use las flechas) entre las de PrestaShop, que llevan candado y no cambian de orden. La imagen, el nombre del producto y los botones van siempre en su sitio. De las de PrestaShop se pueden ocultar «Disponible» y «Reembolsado», que solo enseñan datos; las demás no, porque al editar un producto del pedido sus campos van en esas columnas.' mod='josrapedidoslista'}</p>
      <p>{l s='Los datos salen de lo que se guardó en el pedido (precio, coste, peso, EAN13...), así que no cambian si después se modifica la ficha del producto. En el móvil, las columnas añadidas se ven debajo del nombre del producto.' mod='josrapedidoslista'}</p>
      {if !$jpl_gift_active}
        <p>{if $jpl_gift_installed}{l s='La columna «Regalo» aparece cuando el módulo Producto regalo esté activo.' mod='josrapedidoslista'}{else}{l s='Con el módulo Producto regalo instalado y activo aparece también la columna «Regalo».' mod='josrapedidoslista'}{/if}</p>
      {/if}
    </div>

    <div class="row jpl-toolbar">
      <div class="col-sm-5">
        <div class="input-group">
          <span class="input-group-addon"><i class="icon-search"></i></span>
          <input type="text" class="form-control jpl-search" placeholder="{l s='Buscar columna...' mod='josrapedidoslista'}">
        </div>
      </div>
      <div class="col-sm-7 text-right">
        <div class="btn-group" role="group">
          <button type="button" class="btn btn-default active" data-jpl-show="all">{l s='Todas' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="on">{l s='Solo visibles' mod='josrapedidoslista'}</button>
          <button type="button" class="btn btn-default" data-jpl-show="off">{l s='Solo ocultas' mod='josrapedidoslista'}</button>
        </div>
        {if $jpl_last_order_url}
          <a class="btn btn-default" href="{$jpl_last_order_url|escape:'html':'UTF-8'}" target="_blank">
            <i class="icon-external-link"></i> {l s='Abrir el último pedido' mod='josrapedidoslista'}
          </a>
        {/if}
      </div>
    </div>

    <table class="table jpl-table">
      <thead>
        <tr>
          <th class="fixed-width-xs"></th>
          <th class="fixed-width-xs text-center">{l s='Pos.' mod='josrapedidoslista'}</th>
          <th class="fixed-width-lg">{l s='Visible' mod='josrapedidoslista'}</th>
          <th>{l s='Columna' mod='josrapedidoslista'}</th>
          <th>{l s='Nombre en la tabla' mod='josrapedidoslista'}</th>
          <th class="fixed-width-sm text-right">{l s='Mover' mod='josrapedidoslista'}</th>
        </tr>
      </thead>
      <tbody>
      {foreach from=$jpl_prows item=r}
        <tr class="jpl-row{if !$r.on} jpl-off{/if}{if $r.native} jpl-fixed{/if}" data-id="{$r.id|escape:'html':'UTF-8'}" data-search="{$r.search|escape:'html':'UTF-8'}">
          <td{if !$r.native} class="jpl-handle" title="{l s='Arrastrar para mover' mod='josrapedidoslista'}"{/if}>
            {if !$r.native}<i class="icon-arrows"></i>{else}<i class="icon-lock text-muted" title="{l s='Columna de PrestaShop: no cambia de orden' mod='josrapedidoslista'}"></i>{/if}
            <input type="hidden" name="jpl_order[]" value="{$r.id|escape:'html':'UTF-8'}">
          </td>
          <td class="text-center jpl-pos"></td>
          <td>
            {if $r.switch}
              <span class="switch prestashop-switch fixed-width-lg">
                <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jplp_on_{$r.id|escape:'html':'UTF-8'}" value="1"{if $r.on} checked="checked"{/if}>
                <label for="jplp_on_{$r.id|escape:'html':'UTF-8'}">{l s='Sí' mod='josrapedidoslista'}</label>
                <input type="radio" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" id="jplp_off_{$r.id|escape:'html':'UTF-8'}" value="0"{if !$r.on} checked="checked"{/if}>
                <label for="jplp_off_{$r.id|escape:'html':'UTF-8'}">{l s='No' mod='josrapedidoslista'}</label>
                <a class="slide-button btn"></a>
              </span>
            {else}
              <input type="hidden" class="jpl-always" name="jpl_on[{$r.id|escape:'html':'UTF-8'}]" value="1">
              <span class="text-muted">{l s='Como en PrestaShop' mod='josrapedidoslista'}</span>
            {/if}
          </td>
          <td>
            <strong>{$r.label|escape:'html':'UTF-8'}</strong>
            <br><span class="label {if $r.native}label-primary{else}label-default{/if}">{if $r.native}{l s='Columna de PrestaShop' mod='josrapedidoslista'}{else}{l s='Columna añadida' mod='josrapedidoslista'}{/if}</span>
            {if $r.id == 'location'}<span class="text-muted">{l s='Sí = se ve siempre' mod='josrapedidoslista'}</span>{/if}
            {if $r.help}<p class="help-block">{$r.help|escape:'html':'UTF-8'}</p>{/if}
          </td>
          <td>
            {if !$r.native}
              {foreach from=$jpl_langs item=lang}
                {if count($jpl_langs) > 1}<div class="input-group jpl-name">
                  <span class="input-group-addon">{$lang.iso_code|upper|escape:'html':'UTF-8'}</span>{/if}
                  <input type="text" class="form-control" maxlength="64"
                         name="jpl_name[{$r.id|escape:'html':'UTF-8'}][{$lang.id_lang|intval}]"
                         value="{if isset($r.names[$lang.id_lang])}{$r.names[$lang.id_lang]|escape:'html':'UTF-8'}{/if}"
                         placeholder="{$r.label|escape:'html':'UTF-8'}">
                {if count($jpl_langs) > 1}</div>{/if}
              {/foreach}
            {else}
              <span class="text-muted">{l s='El de PrestaShop' mod='josrapedidoslista'}</span>
            {/if}
          </td>
          <td class="text-right">
            {if !$r.native}
              <div class="btn-group">
                <button type="button" class="btn btn-default btn-sm jpl-up" title="{l s='Subir' mod='josrapedidoslista'}"><i class="icon-chevron-up"></i></button>
                <button type="button" class="btn btn-default btn-sm jpl-down" title="{l s='Bajar' mod='josrapedidoslista'}"><i class="icon-chevron-down"></i></button>
              </div>
            {/if}
          </td>
        </tr>
      {/foreach}
      </tbody>
    </table>

    <div class="panel-footer">
      <button type="submit" name="submitJplProductsSave" value="1" class="btn btn-default pull-right">
        <i class="process-icon-save"></i> {l s='Guardar' mod='josrapedidoslista'}
      </button>
      <button type="submit" name="submitJplProductsReset" value="1" class="btn btn-default jpl-reset"
              data-confirm="{l s='¿Dejar la tabla de productos como la de PrestaShop? Se quitan las columnas añadidas y sus nombres.' mod='josrapedidoslista'}">
        <i class="process-icon-refresh"></i> {l s='Restaurar tabla de PrestaShop' mod='josrapedidoslista'}
      </button>
    </div>
  </div>
</form>
</div>
</div>
