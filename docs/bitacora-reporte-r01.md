# Bitácora — Reporte profesional R01

**Fecha:** 2026-12-09
**Alcance:** pantalla imprimible para consultar el expediente, auditoría y, cuando esté disponible, el plan R01 aceptado. No se generó un PDF de muestra ni se añadieron datos a MySQL.

## Implementación

- Ruta `?p=reporte-r01` y entrada de navegación en `app/public/index.php`.
- Consulta parametrizada del expediente ID 1 y carga del auditor mediante `preverix_auditar_vacios()` en `app/views/reporte-r01.php`.
- Hoja de impresión `app/public/assets/reporte-r01.css`, con `@page` A4 apaisado, ocultamiento de navegación y controles, conservación de bloques y acción `window.print()`.
- El esquema actual no tiene una tabla ni marca de aceptación para el plan. Por ello, el reporte indica que primero debe generarse, validarse y aceptarse; no trata acciones pendientes o manuales como plan aceptado. La fecha de creación del expediente tampoco está almacenada; el reporte la identifica como no registrada y muestra la fecha de emisión.
- Las citas se muestran como utilizadas solo cuando existe un plan aceptado; al no haber registro de aceptación no se atribuyen citas a un plan. La matriz sí muestra conteos de registros simulados e identifica sus códigos disponibles.

## Comprobaciones observadas

- `php -l app/views/reporte-r01.php`: sin errores de sintaxis.
- `php -l app/public/index.php`: sin errores de sintaxis.
- Se inició el servidor PHP local y se solicitó `/?p=reporte-r01`: respondió HTTP 500 porque MySQL rechazó la conexión local (servicio no disponible). No se pudo renderizar la página con datos.
- No se encontró Chrome, Edge ni Firefox ejecutable en PATH; no se pudo abrir la vista previa de impresión ni comprobar el número final de páginas. La regla de impresión configura A4 apaisado y evita recortes mediante flujo de páginas si el contenido excede una hoja.
- No se creó `docs/reporte-r01.pdf`: sin conexión a la base y sin plan aceptado, generar un PDF ahora no permitiría validar el reporte completo con datos reales.

## Guardar como PDF

Cuando MySQL esté iniciado y el reporte muestre los datos reales, abre `http://localhost/preverix-equipoN/app/public/?p=reporte-r01`, pulsa **Exportar reporte PDF**, elige **Guardar como PDF** en el diálogo de impresión y selecciona `C:\xampp\htdocs\preverix-equipoN\docs\reporte-r01.pdf` como destino. Comprueba la vista previa y que no haya contenido recortado antes de guardar.
