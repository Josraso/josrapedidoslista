{*
 * @author    josra
 * @copyright josra
 * @license   Comercial
 *}
<form id="jpl-form" method="post" action="{$jpl_action|escape:'html':'UTF-8'}">
  <div class="panel">
    <div class="panel-heading">
      <i class="icon-list"></i> {l s='Columnas del listado de pedidos' mod='josrapedidoslista'}
      <span class="badge" id="jpl-count">{$jpl_visible|intval} / {$jpl_total|intval}</span>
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
          <input type="text" id="jpl-search" class="form-control" placeholder="{l s='Buscar columna...' mod='josrapedidoslista'}">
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

    <table class="table" id="jpl-table">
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
      <button type="submit" name="submitJplReset" value="1" class="btn btn-default" id="jpl-reset"
              data-confirm="{l s='¿Volver a las columnas de PrestaShop? Se pierden el orden, los nombres y las columnas añadidas.' mod='josrapedidoslista'}">
        <i class="process-icon-refresh"></i> {l s='Restaurar columnas de PrestaShop' mod='josrapedidoslista'}
      </button>
    </div>
  </div>
</form>
