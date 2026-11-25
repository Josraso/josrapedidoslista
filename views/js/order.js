/**
 * Ficha del pedido: columnas añadidas en la tabla de productos.
 *
 * PrestaShop no tiene hook para esa tabla. El módulo deja los datos en #jpl-order-data y aquí se
 * meten las celdas detrás de la columna de PrestaShop que diga la configuración, en la cabecera, en
 * cada producto y en las filas de añadir y editar producto. Cuando PrestaShop repinta la tabla
 * (producto añadido, cambiado o borrado) se vuelven a poner y se piden los datos al momento.
 *
 * @author    josra
 * @copyright josra
 * @license   Comercial
 */
(function () {
  'use strict';

  // posición de cada columna de PrestaShop en la tabla (contando la imagen como 0)
  var ANCHOR = { name: 1, price: 2, qty: 3, location: 4, refunded: 5, available: 6, total: 7, invoice: 8 };

  function ready(fn) {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }

  ready(function () {
    var dataEl = document.getElementById('jpl-order-data');
    var table = document.getElementById('orderProductsTable');
    if (!dataEl || !table) {
      return;
    }
    var cfg;
    try {
      cfg = JSON.parse(dataEl.textContent);
    } catch (e) {
      return;
    }
    if (cfg.showLocation) {
      table.classList.add('jpl-show-location');
    }
    var cols = cfg.columns || [];
    var hide = cfg.hide || [];
    if (!cols.length && !hide.length) {
      return;
    }
    var lines = cfg.lines || {};
    var tbody = table.tBodies[0];
    var head = table.tHead ? table.tHead.rows[0] : null;
    var loading = false;
    var again = false;

    function anchorIndex(key) {
      if (key === 'invoice' && !cfg.hasInvoice) {
        return ANCHOR.total;
      }
      return ANCHOR[key] !== undefined ? ANCHOR[key] : ANCHOR.total;
    }

    function nativeCells(tr) {
      return Array.prototype.filter.call(tr.children, function (c) {
        return !c.classList.contains('jpl-cell');
      });
    }

    /** celda de PrestaShop que ocupa la posición lógica idx (teniendo en cuenta colspan) */
    function cellAt(cells, idx) {
      var pos = 0;
      for (var i = 0; i < cells.length; i++) {
        var span = parseInt(cells[i].getAttribute('colspan') || '1', 10) || 1;
        if (idx >= pos && idx < pos + span) {
          return cells[i];
        }
        pos += span;
      }
      return cells.length ? cells[cells.length - 1] : null;
    }

    /** como cellAt, pero solo si la posición existe de verdad (para ocultar no vale «la última») */
    function exactCellAt(cells, idx) {
      var pos = 0;
      for (var i = 0; i < cells.length; i++) {
        var span = parseInt(cells[i].getAttribute('colspan') || '1', 10) || 1;
        if (idx >= pos && idx < pos + span) {
          return span === 1 ? cells[i] : null;
        }
        pos += span;
      }
      return null;
    }

    /** columnas de PrestaShop que solo enseñan datos (Disponible, Reembolsado) y se han ocultado */
    function hideNatives(cells) {
      hide.forEach(function (key) {
        var c = exactCellAt(cells, ANCHOR[key]);
        if (c) {
          c.classList.add('jpl-hide');
        }
      });
    }

    function orderDetailId(tr) {
      var m = /^orderProduct_(\d+)$/.exec(tr.id || '');
      return m ? m[1] : null;
    }

    function value(id, col) {
      return id && lines[id] && lines[id][col] ? String(lines[id][col]) : '';
    }

    /** pone las celdas en una fila: kind = head | product | empty */
    function build(tr, kind) {
      Array.prototype.forEach.call(tr.querySelectorAll(':scope > .jpl-cell'), function (c) {
        c.parentNode.removeChild(c);
      });
      var cells = nativeCells(tr);
      if (!cells.length) {
        return;
      }
      hideNatives(cells);
      var id = kind === 'product' ? orderDetailId(tr) : null;
      var last = {};
      cols.forEach(function (col) {
        var a = anchorIndex(col.after);
        var ref = last[a] || cellAt(cells, a);
        if (!ref) {
          return;
        }
        var cell = document.createElement(kind === 'head' ? 'th' : 'td');
        cell.className = 'jpl-cell jpl-' + col.id;
        if (kind === 'head') {
          var p = document.createElement('p');
          p.textContent = col.label;
          cell.appendChild(p);
        } else if (kind === 'product') {
          var v = value(id, col.id);
          if (col.id === 'jpl_gift' && v) {
            var b = document.createElement('span');
            b.className = 'badge badge-success';
            b.textContent = v;
            cell.appendChild(b);
          } else {
            cell.textContent = v;
          }
        }
        ref.parentNode.insertBefore(cell, ref.nextSibling);
        last[a] = cell;
      });
      if (kind === 'product') {
        mobile(tr, id);
      }
      tr.setAttribute('data-jpl', '1');
    }

    /** en el móvil las columnas añadidas se ven debajo del nombre */
    function mobile(tr, id) {
      var name = tr.querySelector('.cellProductName');
      if (!name) {
        return;
      }
      var box = name.querySelector('.jpl-mobile');
      if (box) {
        box.parentNode.removeChild(box);
      }
      box = document.createElement('div');
      box.className = 'jpl-mobile';
      cols.forEach(function (col) {
        var v = value(id, col.id);
        if (!v) {
          return;
        }
        var line = document.createElement('small');
        var strong = document.createElement('strong');
        strong.textContent = col.label + ': ';
        line.appendChild(strong);
        line.appendChild(document.createTextNode(v));
        box.appendChild(line);
      });
      if (box.childNodes.length) {
        name.appendChild(box);
      }
    }

    /** personalizaciones: la celda ancha tiene que abarcar también las columnas añadidas */
    function widen(tr) {
      var wide = null;
      Array.prototype.forEach.call(tr.children, function (c) {
        if (c.hasAttribute('colspan')) {
          wide = c;
        }
      });
      if (!wide) {
        return;
      }
      if (!wide.hasAttribute('data-jpl-colspan')) {
        wide.setAttribute('data-jpl-colspan', wide.getAttribute('colspan'));
      }
      // las ocultas (Disponible, Reembolsado) se restan: siempre caen dentro de la celda ancha
      wide.setAttribute('colspan', String(Math.max(1, (parseInt(wide.getAttribute('data-jpl-colspan'), 10) || 1) + cols.length - hide.length)));
      tr.setAttribute('data-jpl', '1');
    }

    function processRow(tr, force) {
      if (!force && tr.getAttribute('data-jpl') === '1') {
        return false;
      }
      if (tr.classList.contains('cellProduct')) {
        build(tr, 'product');
        return orderDetailId(tr) && !lines[orderDetailId(tr)];
      }
      if (tr.classList.contains('order-product-customization')) {
        widen(tr);
      } else if (tr.id === 'editProductTableRowTemplate' || tr.classList.contains('editProductRow') || tr.id === 'addProductTableRow') {
        build(tr, 'empty');
      }
      return false;
    }

    function productRows() {
      return Array.prototype.slice.call(tbody.querySelectorAll(':scope > tr.cellProduct'));
    }

    function reload() {
      if (!cfg.ajax || !window.fetch) {
        return;
      }
      if (loading) {
        again = true;
        return;
      }
      loading = true;
      window.fetch(cfg.ajax, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) {
          return r.json();
        })
        .then(function (res) {
          if (res && res.ok && res.lines) {
            lines = res.lines;
            productRows().forEach(function (tr) {
              build(tr, 'product');
            });
          }
        })
        .catch(function () {
          // sin datos nuevos se quedan los que había: la tabla de PrestaShop sigue funcionando igual
        })
        .then(function () {
          loading = false;
          if (again) {
            again = false;
            reload();
          }
        });
    }

    if (head) {
      build(head, 'head');
    }
    Array.prototype.forEach.call(tbody.children, function (tr) {
      processRow(tr, false);
    });

    // PrestaShop repinta las filas al añadir, cambiar o borrar productos: se rehacen y se piden los datos al momento
    var timer = null;
    if (window.MutationObserver) {
      new window.MutationObserver(function (list) {
        var changed = false;
        list.forEach(function (m) {
          Array.prototype.forEach.call(m.addedNodes, function (n) {
            if (n.nodeType === 1 && n.tagName === 'TR') {
              processRow(n, false);
              if (n.classList.contains('cellProduct')) {
                changed = true;
              }
            }
          });
        });
        if (changed) {
          window.clearTimeout(timer);
          timer = window.setTimeout(reload, 200);
        }
      }).observe(tbody, { childList: true });
    }
  });
})();
