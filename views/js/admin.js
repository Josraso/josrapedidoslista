/**
 * Configuración: tres pestañas con la misma forma (listado de pedidos, vista rápida y productos del pedido).
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }

  function setup(form) {
    var table = form.querySelector('.jpl-table');
    if (!table) {
      return;
    }
    var tbody = table.querySelector('tbody');
    var counter = form.querySelector('.jpl-count');
    var search = form.querySelector('.jpl-search');
    var show = 'all';

    function rows() {
      return Array.prototype.slice.call(tbody.querySelectorAll('tr.jpl-row'));
    }

    function isOn(tr) {
      if (tr.querySelector('.jpl-always')) {
        return true;
      }
      var r = tr.querySelector('input[type=radio][value="1"]');
      return !!(r && r.checked);
    }

    function refresh() {
      var all = rows();
      var on = 0;
      all.forEach(function (tr) {
        var visible = isOn(tr);
        if (visible) {
          on++;
        }
        tr.classList.toggle('jpl-off', !visible);
        tr.querySelector('.jpl-pos').textContent = visible ? String(on) : '';
      });
      if (counter) {
        counter.textContent = on + ' / ' + all.length;
      }
      applyFilter();
    }

    function applyFilter() {
      var q = (search && search.value ? search.value : '').toLowerCase().trim();
      rows().forEach(function (tr) {
        var okText = !q || (tr.getAttribute('data-search') || '').indexOf(q) !== -1;
        var visible = isOn(tr);
        var okShow = show === 'all' || (show === 'on' && visible) || (show === 'off' && !visible);
        tr.style.display = okText && okShow ? '' : 'none';
      });
    }

    function move(tr, dir) {
      // salta las filas ocultas por la búsqueda para que la flecha haga lo que se ve
      var sib = dir < 0 ? tr.previousElementSibling : tr.nextElementSibling;
      while (sib && sib.style.display === 'none') {
        sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;
      }
      if (!sib) {
        return;
      }
      if (dir < 0) {
        tbody.insertBefore(tr, sib);
      } else {
        tbody.insertBefore(sib, tr);
      }
      refresh();
    }

    tbody.addEventListener('click', function (e) {
      var btn = e.target.closest('.jpl-up, .jpl-down');
      if (!btn) {
        return;
      }
      e.preventDefault();
      move(btn.closest('tr'), btn.classList.contains('jpl-up') ? -1 : 1);
    });

    tbody.addEventListener('change', function (e) {
      if (e.target && e.target.type === 'radio') {
        refresh();
      }
    });

    if (search) {
      search.addEventListener('input', applyFilter);
    }

    var showBtns = form.querySelectorAll('[data-jpl-show]');
    Array.prototype.forEach.call(showBtns, function (b) {
      b.addEventListener('click', function () {
        show = b.getAttribute('data-jpl-show');
        Array.prototype.forEach.call(showBtns, function (o) {
          o.classList.toggle('active', o === b);
        });
        applyFilter();
      });
    });

    var reset = form.querySelector('.jpl-reset');
    if (reset) {
      reset.addEventListener('click', function (e) {
        if (!window.confirm(reset.getAttribute('data-confirm'))) {
          e.preventDefault();
        }
      });
    }

    // arrastrar con jQuery UI si está cargado; si no, quedan las flechas.
    // Las columnas de PrestaShop (jpl-fixed) no tienen asa: no se mueven, pero se puede soltar entre ellas.
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.sortable) {
      window.jQuery(tbody).sortable({
        handle: '.jpl-handle',
        axis: 'y',
        placeholder: 'jpl-placeholder',
        helper: function (e, tr) {
          var cells = tr.children();
          var helper = tr.clone();
          // la copia que se arrastra no puede llevar los mismos name/id: los radios con el mismo name
          // son un solo grupo y la copia le quitaba la marca al original
          helper.find('input, label').removeAttr('name').removeAttr('id').removeAttr('for');
          helper.children().each(function (i) {
            window.jQuery(this).width(cells.eq(i).width());
          });
          return helper;
        },
        start: function (e, ui) {
          ui.placeholder.html('<td colspan="6"></td>');
        },
        update: refresh
      });
    } else {
      Array.prototype.forEach.call(tbody.querySelectorAll('.jpl-handle'), function (h) {
        h.style.cursor = 'default';
      });
    }

    refresh();
  }

  ready(function () {
    Array.prototype.forEach.call(document.querySelectorAll('form.jpl-form'), setup);
  });
})();
