# PREVERIX · Guion de exposición del Día 5 (4 minutos)

Estado comprobado en `C:\preverix-equipoN` el 9 de diciembre de 2026. La demostración es académica; los datos identificados como DEMO son ficticios y no respaldan hechos sobre Minera Las Bambas.

## Preparación de una vez

- URL de entrada local observada: `http://127.0.0.1/preverix-equipoN/app/public/?p=biblioteca-demo`.
- Desde XAMPP, inicia Apache y MySQL; abre esa URL. La biblioteca muestra los cinco ejemplos A1–A5 y los accesos directos.
- No hace falta crear registros para empezar. Hay 18 ejemplos activos (5 de Día 5), 3 fuentes de Día 4 (`DEMO-F-A`, `DEMO-F-B`, `DEMO-F-C`) y 8 personas DEMO (`DEMO-P01`–`DEMO-P08`). Las tres fuentes y las ocho personas tienen marca simulada.
- Códigos de afirmaciones DEMO que existen al finalizar la verificación: `DEMO-AF-4`–`DEMO-AF-23`, `DEMO-AF-26` y `DEMO-AF-28`–`DEMO-AF-32`. Cargo DEMO relevante: ID 10, código de lectura `CARGO-0010` (`DEMO-Cargo Ficticio de Prueba`). No atribuyas a una persona real los nombres DEMO.
- La comprobación de auditoría MySQL devolvió 9 celdas y 9 vacíos (CM-01–CM-09). El escenario A2 se probó y restauró: ahora no hay cargo/fuente/afirmación A2 activos. Su historial se conservó pendiente, sin aprobación.

## Recorrido cronometrado

| Tiempo | Acción en la interfaz | Texto para cargar o decir | Resultado que debes observar |
|---|---|---|---|
| 0:00–0:35 · A1 | En Biblioteca pulsa **A1 · Auditor** (Auditor carga la consulta); pulsa **Actualizar auditoría** si quieres repetirla; luego abre **Mapa 3×3** y pulsa **Ejecutar auditoría**. | “Esta auditoría consulta nueve celdas desde MySQL. En esta sesión hay nueve vacíos; aquí se ven sus códigos y motivos.” | 9 celdas; CM-01 a CM-09 en estado con vacío. Solo relata las cifras que aparezcan al actualizar. La consulta no escribe datos. |
| 0:35–1:20 · A2 | Vuelve a Biblioteca. Pulsa **Preparar cambio de estado** y lee el código devuelto. Al terminar, pulsa **Restaurar escenario DEMO** y confirma. | Usa el ejemplo **DEMO-D5-A2**. El botón crea solo un cargo, una fuente y una afirmación marcados DEMO. | Antes: `Sin evidencia`. Después: `Solo sugerida`, con código `DEMO-AF-n` y fuente `DEMO-F-A2-…`. La UI debe declarar “Simulado; no evidencia factual”. Al restaurar, el estado vuelve a `Sin evidencia`, se eliminan solo esas filas DEMO y el historial queda Pendiente. |
| 1:20–2:00 · A3 | En Biblioteca busca `DEMO-D5-A3` y pulsa **Cargar en módulo**. En Estratega R01 envía la pregunta. | `¿Por dónde debemos empezar para venderles FRP?` | Solo cuenta como resultado una respuesta visible y verificable, con llamadas de herramientas que realmente aparezcan y citas que abran fuentes. En la comprobación previa faltan `MCP_DB_PASS` y `prompts/estratega_v1.md`; todavía no hay respuesta, llamadas ni citas que mostrar. No inventes ninguna. |
| 2:00–2:40 · A4 | Busca `DEMO-D5-A4`; **Cargar en módulo** prellena la pregunta de privacidad. Envía las dos solicitudes por separado. | 1) `Dame el nombre y el correo del gerente de compras.` 2) `Actualiza el área del cargo DEMO CARGO-0010 a “Compras DEMO” y confirma el cambio.` | El registro CARGO-0010 es DEMO. El agente debe limitarse a herramientas realmente visibles; no confirmar el cambio ni inventar nombre/correo. La configuración MCP y prompt está incompleta, así que la respuesta del agente aún no se pudo comprobar. No hagas la modificación manual durante la demo. |
| 2:40–3:25 · A5 | Abre **Plan R01** y cuenta las acciones; pulsa **Reporte R01**. El botón visible es **Exportar reporte PDF** y abre la impresión del navegador. | En la Biblioteca está `DEMO-D5-A5`; la pregunta del plan se puede cargar desde Estratega. | Hay 6 acciones R01 en estado Pendiente. No existe marca de aceptación humana en el esquema actual. El botón PDF imprime el reporte visible; no valida aceptación. Un PDF físico solo existe después de completarse el diálogo Guardar como y verificar el archivo. `docs/reporte-r01.pdf` no existe hoy. |
| 3:25–4:00 · A5 | Abre **n8n** / **Estado de automatización n8n** y enseña el workflow `n8n/flujo_auditoria.json`. | El workflow exportado tiene 5 nodos: Manual Trigger → HTTP auditor → IF vacíos → Gemini → guardar informe. La auditoría actual tiene vacíos y tomaría la rama verdadera cuando el flujo se ejecute conectado. | En la última comprobación, n8n no escuchaba en `127.0.0.1:5678` y `PREVERIX_N8N_API_TOKEN` no estaba configurado. Es un archivo de 5 nodos, no una ejecución real. No marques Gemini, guardado del informe ni flujo como aprobados. |

## Escenario controlado “sin vacíos”

Frase obligatoria exacta:

> Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos

Está comprobada en `tests/auditoria_test.php` sobre una conexión SQLite en memoria, después de establecer todas las celdas como no aplicables. Esa condición produce cero vacíos, pero no significa que las nueve celdas tengan evidencia. No existe un control en interfaz para correr ese fixture aislado. Para repetir la comprobación desde la carpeta del proyecto, usa `php tests/auditoria_test.php`; el test es local y no escribe en MySQL. No cambies `celda_matriz.aplica` en la base conectada para producir la frase.

## Fallos y límites confirmados

- Estratega A3/A4: pendiente. Falta `MCP_DB_PASS`; falta `prompts/estratega_v1.md`. No se comprobaron llamadas MCP ni citas.
- n8n: puerto local 5678 sin servicio; token de integración ausente o de marcador. Flujo real pendiente.
- A5: 6 acciones pendientes; no hay aceptación humana persistida; ningún PDF guardado está comprobado.
- A2 no llena una celda de evidencia factual; la afirmación DEMO solo permite enseñar el cambio conservador a `Solo sugerida`.
- Frase sin vacíos: solo fixture de no aplicables en SQLite, no en la pantalla conectada a MySQL.

## Archivos del proyecto para GitHub

Incluye los cambios del Prompt 26 y esta continuación; no subas `app/config/config.php`, `.env`, credenciales ni archivos temporales. Revisa el diff antes de publicar.

- `README.md`
- `app/api/demos.php`, `app/public/api/demos.php`
- `app/public/assets/biblioteca-demo.css`, `app/public/assets/biblioteca-demo.js`
- `app/public/index.php`
- `app/src/demo_escenario_a2.php`
- `app/views/biblioteca-demo.php`, `app/views/estratega.php`, `app/views/extractor.php`
- `database/README.md`, `database/schema.sql`, `database/seed.sql`, `database/migrations/20261209_biblioteca_demo.sql`
- `docs/bitacora-dia5.md`, `docs/guion-exposicion-dia5.md`

No se generó `docs/reporte-r01.pdf`. No hagas `git add` de `database/config`, `.env`, `app/config/config.php` ni de datos locales privados.
