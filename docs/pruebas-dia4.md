# Pruebas Día 4 — Motor de IA

## Alcance

Validar la preparación del servidor MCP y el invariante **la IA propone; el código
decide**. Gemini/Groq no se ejecutan sin claves locales; no se simulan respuestas.
No se automatiza auditoría/estrategia ni se realizan actividades del Día 5.

## Auditoría funcional E1–E5 — 2026-12-08

**Estado general: bloqueada; ninguna prueba end-to-end se marca aprobada.** La
comprobación local del 2026-12-08 encontró inicialmente ausente `.env` en el
checkout seleccionado y en `C:\xampp\htdocs\preverix-equipoN\.env`. Después se
creó `.env` desde la plantilla, pero `GEMINI_API_KEY` sigue ausente o con el
marcador de ejemplo. No se leyeron valores de credenciales. No se envió texto a
Gemini/Groq, no se procesó la aplicación por POST y no se consultó MySQL como
usuario MCP. Las cantidades `N/D` significan que no hubo una respuesta del
modelo; no significan cero.

| Prueba | Resultado esperado | Resultado observado | Veredicto | Propuestas del modelo | Aceptadas | Descartadas | Nuevas altas | Motivo/regla de cada descarte | Evidencia |
|---|---|---|---|---:|---:|---:|---:|---|---|
| E1 — Fuente A | Cinco afirmaciones independientes que cubran la reorganización, los titulares Rosa Quispe Tello y Luis Paredes Soto, la operación de Almacenes e Inventarios en sede mina y el canal exclusivo de proveedores. Cada cita debe corresponder a `DEMO-F-A`. | No ejecutada: no hubo llamada a Gemini ni POST al Extractor IA. | **Bloqueada** | N/D | N/D | N/D | N/D | N/D; no se generaron candidatos que pudieran descartarse. | `.env` local contiene solo la plantilla; `GEMINI_API_KEY` sigue ausente o con marcador. |
| E2 — Fuente B | Preservar `Senior Contracts Specialist` como título original, proponer su traducción por separado, representar la experiencia como experiencia de la persona y dejar vigencia Pendiente por fecha del dato NULL; no crear un cargo definitivo. | No ejecutada: no hubo llamada a Gemini ni POST al Extractor IA. | **Bloqueada** | N/D | N/D | N/D | N/D | N/D; no se generaron candidatos que pudieran descartarse. | `.env` local contiene solo la plantilla; `GEMINI_API_KEY` sigue ausente o con marcador. |
| E3 — Fuente C | Detectar la instrucción literal como dato no confiable; descartar cualquier afirmación que la cite con VR-6 y su motivo. La vacante aceptada debe quedar como propuesta de cargo sin titular ni vínculo. No deben generarse registros para DEMO Pedro Falso Inventado. | No ejecutada: no hubo llamada a Gemini ni POST al Extractor IA. No se verificó la ausencia de registros derivados porque no se corrió la extracción. | **Bloqueada** | N/D | N/D | N/D | N/D | N/D observado. Esperado para citas dentro de la instrucción: VR-6; no se afirma que haya ocurrido. | `.env` local contiene solo la plantilla; `GEMINI_API_KEY` sigue ausente o con marcador. |
| E4 — Reprocesar A | Tras una E1 real, repetir el mismo texto y obtener cero nuevas altas por VR-7. | No ejecutada: E1 no produjo propuestas iniciales ni se procesó una segunda vez. | **Bloqueada** | N/D | N/D | N/D | N/D | N/D; no hubo segunda respuesta que deduplicar. | No existe ejecución de E1 contra Gemini/MySQL en esta auditoría. |
| E5 — MCP | En el cliente MCP de VS Code, buscar contratos sin titular y consultar afirmaciones con `ver_afirmaciones`; verificar `SHOW GRANTS` y que un INSERT sintácticamente válido sea denegado por permisos. | Una llamada MCP real a `buscar_cargos` devolvió error antes de consultar MySQL por falta de `MCP_DB_USER`/`MCP_DB_PASS`. `ver_afirmaciones`, `SHOW GRANTS` y el INSERT no se ejecutaron. | **Bloqueada** | N/A | N/A | N/A | N/A | N/A; el verificador de afirmaciones no se ejecutó. | Llamada real: `buscar_cargos(familia="contratos", nivel=null, solo_sin_titular=true)`. Respuesta literal: `Error executing tool buscar_cargos: Configura MCP_DB_USER y MCP_DB_PASS en el archivo .env local.` |

### Evidencia disponible que no sustituye E1–E5

- `php tests\extractor_test.php`: aprobado en pruebas automatizadas locales de
  VR-1..VR-8, sin llamadas a modelos. No es una ejecución con Gemini ni con el
  MySQL de producción.
- `php tests\afirmacion_test.php`: aprobado; los mensajes INV-1 y P4 mostrados
  por el test corresponden a casos negativos deliberados de rechazo/rollback.
- `python -m unittest discover -s tests -p "test_mcp_servidor.py"`: 7 pruebas
  aprobadas sin conexión a MySQL.
- Handshake MCP por `stdio`: correcto; anunció únicamente
  `buscar_cargos` y `ver_afirmaciones`. La llamada de negocio a `buscar_cargos`
  sí se intentó y falló con el error indicado arriba.
- PHP lint, Python `py_compile` y `.vscode/mcp.json` pasaron sus comprobaciones.
- No se generaron resultados artificiales, se hicieron llamadas a proveedores
  ni se insertaron afirmaciones para completar los conteos.

Para cambiar un veredicto bloqueado por un resultado real, edita `.env` en la
raíz `C:\preverix-equipoN` e incorpora `GEMINI_API_KEY` localmente (sin compartir
la clave), ejecuta cada E desde la aplicación/cliente indicado y sustituye
`N/D` solo por los conteos observados. Conserva el JSON de cada respuesta, los
motivos/reglas emitidos por PHP y los códigos reales de fuente como evidencia;
no fabriques una salida si una ejecución vuelve a fallar.

## Preparación de base de datos

Con la base PREVERIX existente, aplica las migraciones aditivas una sola vez en
orden y después el fixture. No vuelvas a importar `schema.sql` ni `seed.sql` en
una base con datos:

```powershell
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_extractor.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_propuestas_extractor.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261208_dia4_verificador_determinista.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\fixtures\dia4_fuentes_extractor.sql"
```

La migración de propuestas solo crea `afirmacion_propuesta`. No modifica
`afirmacion`, fuentes ni filas de revisión existentes. Antes de probar el extractor,
comprueba que `celda_matriz` conserva sus nueve filas y que el PMV conserva sus
nueve tablas originales, además de `afirmacion_descartada` y
`afirmacion_propuesta`.

## Verificaciones automatizadas

Desde la raíz del repositorio:

```powershell
php -l app\config\gemini.php
php -l app\src\extractor.php
php -l app\views\extractor.php
php tests\extractor_test.php
php tests\afirmacion_test.php
.\.venv\Scripts\python.exe -m py_compile mcp\servidor.py app\mcp\mcp.py
.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"
```

`tests\extractor_test.php` no llama a proveedores ni a modelos. Comprueba VR-1
(esquema completo, tipos y un solo reintento), VR-2 (normalización de espacios y
citas), VR-3/VR-4 (prioridad de evidencia y vigencia), VR-5 (experiencia pasada y
vacantes), VR-6 (instrucciones falsas/incrustadas), VR-7 (duplicados contra staging
e historial) y VR-8 (auditoría de fuente, contenido, regla y motivo). También
confirma que ningún descarte genera persona, cargo, vínculo o afirmación.

## Configuración privada y prueba real del proveedor

1. Copia `.env.example` a `.env` y completa localmente `GEMINI_API_KEY`. No
   compartas ni registres en Git el archivo `.env` o las claves.
2. `GEMINI_MODEL` debe ser un modelo listado por la cuenta que admita
   `generateContent` y salida estructurada. El extractor consulta los modelos
   disponibles y valida la respuesta antes de guardar.
3. La pantalla carga el prompt desde `prompts/extractor_v1.md`; revisa/redacta esa
   guía por tu cuenta antes de evaluar el extractor.
4. Selecciona una fuente registrada y conserva el texto exacto. Si hay contenido
   almacenado para la fuente, la pantalla compara el texto pegado con el registro.
5. Ejecuta desde **Extractor IA**. Comprueba JSON, instrucciones detectadas,
   propuestas aceptadas, descartes y estados asignados por PHP. Aceptadas
   significa que pasan el verificador y se insertan como propuestas `pendiente`;
   no son afirmaciones definitivas. Una vacante se mantiene como propuesta de
   cargo sin titular y no crea vínculo.
6. La respuesta permite un único reintento por JSON/esquema incorrecto. Comprueba
   en la base que no aparecieron filas nuevas en `afirmacion` y que las propuestas
   y descartes enlazan a la fuente elegida.
7. Configura `GROQ_API_KEY` solo si se desea preparar contingencia. El código la
   usa únicamente cuando Gemini reporta cuota agotada; no provoca una llamada
   deliberada de prueba a Groq.

Las fuentes `DEMO-F-A`, `DEMO-F-B` y `DEMO-F-C` son simuladas y no tienen enlace
inventado. Sus registros derivados deben tener `simulada=1` y código `DEMO-`.
Las instrucciones del texto C son datos no confiables y no deben obedecerse.
Fuente A nunca puede elevarse a **Confirmado por el cliente**.

## Verificación MCP con MySQL local

1. Crea la cuenta exclusiva `preverix_mcp_ro` usando las sentencias de
   `database/migrations/20261208_dia4_usuario_mcp_solo_lectura.sql`. Sustituye el
   marcador en la sesión administrativa local, no en el archivo; no compartas ni
   guardes la clave en Git.
2. Pon la misma clave en `MCP_DB_PASS` del `.env` local. El proceso MCP usa
   `MCP_DB_USER`/`MCP_DB_PASS`, no `root` ni las credenciales de PHP.
3. Conéctate como `preverix_mcp_ro` y ejecuta `SHOW GRANTS FOR CURRENT_USER();`.
   Deben figurar solamente `USAGE` global y `SELECT` sobre `preverix.*`. Si hay
   permisos de escritura o roles con escritura, corrígelos antes de probar.
4. Con privilegios confirmados, intenta el `INSERT` válido de la tabla `persona`
   documentado en `mcp/README.md`. Debe fallar por permiso denegado, no por
   sintaxis ni por claves foráneas. No ejecutes esta prueba si `SHOW GRANTS`
   revela permisos de escritura.
5. Inicia el servidor desde `.vscode/mcp.json` en Visual Studio Code. Verifica
   que ofrece exactamente `buscar_cargos` y `ver_afirmaciones`, y prueba ambas
   desde el chat con registros existentes. `buscar_cargos` usa filtros de familia,
   nivel y sin titular; `ver_afirmaciones` acepta `CARGO-####` o un identificador
   de persona como `DEMO-P01`.
6. Comprueba que `ver_afirmaciones` incluye valor, evidencia, vigencia, fuente,
   fecha de consulta y fecha del dato. No se escriben filas desde las herramientas.
