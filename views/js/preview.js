/**
 * Listado de pedidos: columnas de la vista rápida (la flecha que despliega el pedido).
 *
 * PrestaShop pinta la vista rápida por AJAX y no tiene hook para su tabla de productos. Debajo llama a
 * displayOrderPreview, donde el módulo deja los datos en .jpl-preview-data. Aquí se rehace cada fila de
 * la tabla con las columnas en el orden configurado: las de PrestaShop se mueven u ocultan y las
 * añadidas se crean con los datos de cada producto.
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

  /** columnas de PrestaShop por posición: «Impuestos» solo está en los pedidos sin IVA */
  function nativeKeys(count) {
    return count >= 6
      ? ['name', 'reference', 'location', 'tax', 'qty', 'total']
      : ['name', 'reference', 'location', 'qty', 'total'];
  }

  function text(el) {
    return (el ? el.textContent : '').replace(/\s+/g, ' ').trim();
  }

  /** busca los datos de cada fila: por posición y, si no cuadra el nombre, por nombre, referencia y cantidad */
  function matchLines(rows, lines) {
    var used = {};
    return rows.map(function (tr, i) {
      var name = text(tr.cells[0]);
      var ref = text(tr.cells[1]);
      var qty = 0;
      var keys = nativeKeys(tr.cells.length);
      var qi = keys.indexOf('qty');
      if (qi !== -1 && tr.cells[qi]) {
        qty = parseInt(text(tr.cells[qi]), 10) || 0;
      }
      var same = function (l) {
        return l && name.indexOf(String(l.name).replace(/\s+/g, ' ').trim()) === 0;
      };
      if (!used[i] && same(lines[i])) {
        used[i] = true;
        return lines[i];
      }
      for (var j = 0; j < lines.length; j++) {
        if (!used[j] && same(lines[j]) && String(lines[j].ref) === ref && (!qty || lines[j].qty === qty)) {
          used[j] = true;
          return lines[j];
        }
      }
      return null;
    });
  }

  function newCell(tag, col, line) {
    var cell = document.createElement(tag);
    cell.className = 'jpl-cell jpl-' + col.id + (tag === 'td' ? ' p-1' : '');
    if (tag === 'th') {
      cell.textContent = col.label;
      return cell;
    }
    var v = line && line.v && line.v[col.id] ? String(line.v[col.id]) : '';
    if (!v) {
      return cell;
    }
    if (col.id === 'jpl_image') {
      var img = document.createElement('img');
      img.src = v;
      img.alt = '';
      img.loading = 'lazy';
      cell.appendChild(img);
    } else if (col.id === 'jpl_gift') {
      var b = document.createElement('span');
      b.className = 'badge badge-success';
      b.textContent = v;
      cell.appendChild(b);
    } else {
      cell.textContent = v;
    }
    return cell;
  }

  /** pone las celdas de una fila en el orden configurado */
  function rebuild(tr, cfg, tag, line) {
    var cells = Array.prototype.slice.call(tr.children);
    var keys = nativeKeys(cells.length);
    var byKey = {};
    keys.forEach(function (k, i) {
      byKey[k] = cells[i];
    });
    var order = [];
    cfg.columns.forEach(function (col) {
      if (col.native) {
        var c = byKey[col.id];
        if (!c) {
          return; // «Impuestos» en un pedido con IVA
        }
        delete byKey[col.id];
        c.classList.toggle('jpl-hide', !col.on);
        if (tag === 'th' && col.label) {
          c.textContent = col.label;
        }
        order.push(c);
      } else {
        order.push(newCell(tag, col, line));
      }
    });
    // lo que no esté en la configuración se queda al final, como estaba
    keys.forEach(function (k) {
      if (byKey[k]) {
        order.push(byKey[k]);
      }
    });
    order.forEach(function (c) {
      tr.appendChild(c);
    });
    return order.length;
  }

  function process(box) {
    if (box.getAttribute('data-jpl') === '1') {
      return;
    }
    box.setAttribute('data-jpl', '1');
    var dataEl = box.querySelector('script.jpl-preview-data');
    var table = box.querySelector('table[data-role="product-table"]');
    if (!dataEl || !table || !table.tHead || !table.tBodies[0]) {
      return;
    }
    var cfg;
    try {
      cfg = JSON.parse(dataEl.textContent);
    } catch (e) {
      return;
    }
    if (!cfg || !cfg.columns || !cfg.columns.length) {
      return;
    }
    if (cfg.showLocation) {
      table.classList.add('jpl-show-location');
    }
    var head = table.tHead.rows[0];
    var width = head.cells.length;
    var products = [];
    var wide = [];
    Array.prototype.forEach.call(table.tBodies[0].rows, function (tr) {
      if (tr.cells.length === width) {
        products.push(tr);
      } else if (tr.cells.length === 1) {
        wide.push(tr.cells[0]); // «(N más)»
      }
    });
    var lines = matchLines(products, cfg.lines || []);
    var total = rebuild(head, cfg, 'th', null);
    products.forEach(function (tr, i) {
      rebuild(tr, cfg, 'td', lines[i]);
    });
    wide.forEach(function (td) {
      td.setAttribute('colspan', String(total));
    });
    table.classList.add('jpl-preview');
  }

  ready(function () {
    var grid = document.getElementById('order_grid') || document.querySelector('.js-grid[data-grid-id="order"]');
    if (!grid || !window.MutationObserver) {
      return;
    }
    // la vista rápida se añade como una fila nueva (tr.preview-row) debajo del pedido
    new window.MutationObserver(function (list) {
      list.forEach(function (m) {
        Array.prototype.forEach.call(m.addedNodes, function (n) {
          if (n.nodeType !== 1) {
            return;
          }
          if (n.classList.contains('preview-row')) {
            process(n);
          } else if (n.querySelectorAll) {
            Array.prototype.forEach.call(n.querySelectorAll('tr.preview-row'), process);
          }
        });
      });
    }).observe(grid, { childList: true, subtree: true });
  });
})();
