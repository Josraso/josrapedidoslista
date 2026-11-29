# Changelog

## 1.2.0 — 2026-11-29
- Nueva pestaña «Vista rápida del listado» en la configuración: columnas de la tabla de productos que sale al desplegar un pedido con la flecha del listado, sin entrar en él.
- Se pueden añadir imagen, precio por unidad, stock actual, EAN13, referencia y nombre del proveedor, marca, peso, si había stock al pedir, coste, margen, precio sin IVA, % de IVA (con el recargo separado), descuento y regalo.
- Todas las columnas se ordenan arrastrando o con las flechas, también las de PrestaShop. «Referencia» e «Impuestos» se pueden ocultar, la «Ubicación» se puede dejar siempre visible y los nombres se cambian por idioma.

## 1.1.1 — 2026-11-25
- Con recargo de equivalencia, la columna «% IVA» enseña el IVA y el recargo por separado (21 % + 5,2 % RE) en vez de sumados.
- «Stock al pedir» pasa a llamarse «Había stock» y dice lo que PrestaShop guarda de verdad: si había stock para servir la línea («Sí», «No» o «2 de 3»). Antes enseñaba ese número como si fuera el stock total.
- Las columnas «Disponible» y «Reembolsado» de PrestaShop se pueden ocultar. Las demás de PrestaShop no, porque al editar un producto del pedido sus campos van en ellas.

## 1.1.0 — 2026-11-25
- Nueva pestaña «Productos del pedido» en la configuración: añade columnas a la tabla de productos de la ficha de cada pedido. EAN13, referencia y nombre del proveedor, marca, peso de la línea, stock que había al pedir, coste, margen (en euros y %), precio sin IVA, % de IVA, descuento aplicado y, si está activo el módulo Producto regalo, qué líneas son regalo.
- Cada columna se activa, se renombra por idioma y se coloca donde se quiera entre las de PrestaShop, arrastrando o con las flechas.
- La columna «Ubicación» de PrestaShop se puede dejar siempre visible.
- Las columnas se mantienen al añadir, cambiar o borrar productos del pedido; en el móvil se ven debajo del nombre del producto.
- El módulo avisa de versiones nuevas y se actualiza desde su configuración o desde el gestor de módulos.

## 1.0.1 — 2026-11-05
- Al arrastrar una columna ya no se desmarca «Visible».

## 1.0.0 — 2026-11-05
- Primera versión: elegir, ordenar y renombrar las columnas del listado de pedidos y añadir otras con datos del pedido (transportista, factura, importes, cliente, direcciones...). Todas se pueden filtrar y ordenar.
