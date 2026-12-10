# Bitácora Día 5 — Auditor y mapa de investigación PREVERIX

**Fecha:** 2026-12-08
**Alcance:** auditor determinista y mapa interactivo de la matriz familia ×
nivel. No se llamó a Gemini ni a otro modelo; no se modificaron cargos,
afirmaciones, fuentes, acciones ni estados de `celda_matriz`.

## Reglas y archivos

| Regla o responsabilidad | Archivo y función |
|---|---|
| Familias y niveles exactos del D0 | `app/src/auditoria.php`: `preverix_auditoria_familias()` y `preverix_auditoria_niveles()` |
| Consultas bilingües previstas (solo las tres del D0 §F) | `app/src/auditoria.php`: `preverix_auditoria_consultas_previstas()` |
| Tareas pertinentes por familia, sin inventar titulares | `app/src/auditoria.php`: `preverix_auditoria_tarea_correctiva()` |
| Validación de dominio para Confirmado por el cliente | `app/src/auditoria.php`: `preverix_auditoria_dominio_oficial_coincide()` |
| Clasificación determinista en los cinco estados | `app/src/auditoria.php`: `preverix_auditoria_clasificar_celda()` |
| Conteo, consulta parametrizada, exclusión de historial, etiquetas simuladas y respuesta con las nueve celdas | `app/src/auditoria.php`: `preverix_auditar_vacios()` y `preverix_auditoria_armar_detalle_afirmacion()` |
| Desglose de registros DEMO/Simulado por tipo e ID distinto | `app/src/auditoria.php`: `preverix_auditoria_contar_registros_simulados()` |
| Endpoint JSON GET solicitado | `app/api/auditoria.php`; publicado por el puente `app/public/api/auditoria.php` |
| Matriz, registros DEMO, motivos, tareas y conflictos en la aplicación | `app/views/auditor.php` |
| Mapa interactivo, detalle de cargo/persona, fuentes y actualización de auditoría | `app/views/mapa.php`; ruta y navegación en `app/public/index.php` |
| Presentación adaptable de la matriz | `app/public/assets/estilos.css` |
| Contrato y criterios del auditor | `.kiro/specs/preverix-pmv/design.md`, sección Auditor |
| Casos deterministas en SQLite en memoria | `tests/auditoria_test.php` |

El endpoint público es
`http://localhost/preverix-equipoN/app/public/api/auditoria.php`. Acepta GET;
otros métodos reciben HTTP 405. El JSON contiene `celdas`, `vacios` y
`mensaje`; no incluye una declaración de exhaustividad. Se encapsula la carga de
la conexión para que los BOM heredados de los archivos de configuración no
invaliden la respuesta JSON.

## Criterios de clasificación

- **No aplica**: `celda_matriz.aplica = 0`; nunca se agrega a `vacios`.
- **Sin evidencia**: no hay afirmaciones asociadas no históricas y no marcadas
  con vigencia `Histórica`. Las versiones se conservan y se contabilizan aparte.
- **Con evidencia del cliente**: al menos una afirmación no simulada, no
  histórica y con vigencia `Vigente`, marcada `Confirmado por el cliente` con
  fuente de tipo oficial y dominio coincidente, o `Corroborado por fuentes
  independientes`.
- **Evidencia parcial**: existe afirmación no simulada `Reportado por tercero`
  o `Declarado por el profesional`, sin evidencia admisible en el estado
  anterior.
- **Solo sugerida**: no hay evidencia admisible ni parcial. Las filas DEMO
  permanecen visibles con su marca y código; no respaldan hechos de la
  organización. Una confirmación con fuente no oficial/dominio discordante y
  una corroboración sin vigencia `Vigente` se degradan únicamente para esta
  clasificación conservadora; sus registros no se editan.

Combinaciones no cubiertas literalmente por los cinco casos principales:
afirmaciones DEMO con estados de declaración/reporte; afirmaciones
`Confirmado por el cliente` con fuente no oficial o dominio discordante;
afirmaciones corroboradas cuya vigencia no es `Vigente`; y versiones con
`historico = 0` pero vigencia `Histórica`. El criterio adoptado evita elevar
esas filas a evidencia: las DEMO no cuentan como respaldo factual, las
confirmaciones/corroboraciones no admisibles quedan pendientes para el cálculo,
y las históricas se excluyen del conteo actual. Las marcas almacenadas no se
cambian.

`numero_afirmaciones` cuenta las filas vigentes consideradas, incluidas las
simuladas para que su presencia no se oculte. `numero_afirmaciones_historicas`
cuenta las filas excluidas por su versión histórica o vigencia Histórica. Cada
registro conserva `simulada`, `codigo_demo` y código/indicador de fuente DEMO.
El auditor tampoco escribe tareas en `accion` ni cambia
`celda_matriz.estado_investigacion`.

## Resultado observado en el MySQL local

La conexión PHP PDO a MySQL funcionó. El endpoint respondió HTTP 200 con
`Content-Type: application/json`, JSON parseable, nueve celdas y nueve vacíos.
El estado resultante fue **ocho Solo sugerida y una Sin evidencia**; no hubo
celdas No aplica, Evidencia parcial ni Con evidencia del cliente en los
registros actuales.

| Celda | Familia / nivel | Cargos | Afirmaciones consideradas | Históricas excluidas | Registros simulados (cargo/persona/afirmación/fuente) | Estado |
|---|---|---:|---:|---:|---:|---|
| CM-01 | Compras de bienes / gerencia | 1 | 1 | 0 | 5 (0/1/2/2) | Solo sugerida |
| CM-02 | Compras de bienes / jefatura | 1 | 1 | 0 | 2 (0/0/1/1) | Solo sugerida |
| CM-03 | Compras de bienes / profesional | 1 | 2 | 2 | 5 (0/1/3/1) | Solo sugerida |
| CM-04 | Contratos / gerencia | 1 | 2 | 0 | 4 (0/0/2/2) | Solo sugerida |
| CM-05 | Contratos / jefatura | 1 | 1 | 0 | 4 (0/1/2/1) | Solo sugerida |
| CM-06 | Contratos / profesional | 1 | 1 | 0 | 5 (0/1/2/2) | Solo sugerida |
| CM-07 | Materiales y almacenes / gerencia | 1 | 0 | 1 | 2 (0/0/1/1) | Sin evidencia |
| CM-08 | Materiales y almacenes / jefatura | 1 | 1 | 0 | 8 (0/1/5/2) | Solo sugerida |
| CM-09 | Materiales y almacenes / profesional | 1 | 1 | 0 | 8 (0/1/4/3) | Solo sugerida |

El desglose `total (cargos/personas/afirmaciones/fuentes)` cuenta IDs distintos
de registros marcados DEMO/Simulado en cada celda, incluyendo afirmaciones de
personas vinculadas y sus fuentes. Un registro relacionado puede figurar en más
de una celda si las fuentes lo relacionan con más de un cargo; no debe sumarse
como métrica global de organización.

CM-03 contiene la única afirmación no simulada y no histórica marcada
`Confirmado por el cliente` en la matriz; su vigencia registrada es `Pendiente`.
Por eso no cumple el requisito de vigencia `Vigente` y permanece como vacío.
Las demás afirmaciones actuales de la matriz son DEMO. CM-07 conserva una
afirmación simulada histórica, pero no la cuenta como evidencia vigente.

Conteos de tablas observados antes y después de consultar la auditoría:

| Tabla | Antes | Después |
|---|---:|---:|
| `celda_matriz` | 9 | 9 |
| `cargo` | 10 | 10 |
| `afirmacion` | 32 | 32 |
| `fuente` | 10 | 10 |
| `accion` | 6 | 6 |

No se alteraron las afirmaciones para cambiar estos resultados. La frase de
estado vacío solo se emite si no existe ninguna celda con vacío:
`Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`.

## Pruebas ejecutadas

- `php -l app\src\auditoria.php`: correcto.
- `php -l app\api\auditoria.php`: correcto.
- `php -l app\public\api\auditoria.php`: correcto.
- `php -l app\views\auditor.php`: correcto.
- `php -l tests\auditoria_test.php`: correcto.
- `php tests\auditoria_test.php`: aprobado en SQLite en memoria; comprobó las
  nueve celdas, los cinco estados, el dominio oficial, vigencia, fuentes DEMO,
  exclusión histórica, consultas previstas, mensaje literal sin vacíos y caso
  A2 de personas/vínculos/afirmaciones simuladas en aislamiento.
- `php tests\extractor_test.php`: aprobado (VR-1 a VR-8).
- `php tests\afirmacion_test.php`: aprobado (rechazo de fuente, versionado y
  rollback; sus mensajes de error son escenarios negativos deliberados).
- `.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"`:
  siete pruebas aprobadas; no es una llamada MCP de negocio.
- GET real al endpoint: HTTP 200 y JSON parseable con los conteos de la tabla
  anterior.
- POST real al endpoint: rechazado con HTTP 405.
- La pantalla `?p=auditor` respondió HTTP 200 y presentó la matriz, estados,
  tareas, consultas previstas y registros simulados.

## Mapa interactivo — Prompt 16

| Prueba | Resultado observado |
|---|---|
| A1 — GET real al endpoint desde la pantalla | HTTP 200; JSON parseable; 9 celdas, 9 vacíos, 10 afirmaciones de cargo consideradas, 6 vínculos y 11 afirmaciones de personas vinculadas. |
| A1 — selección y P3 | La matriz mostró nueve botones/celdas; CM-02 presentó cargo, título original, traducción, afirmación, fuente y enlace P3. Al abrir el P3 de una persona vinculada en CM-01 cargó la ficha existente y mantuvo la marca Simulado. |
| A1 — Ejecutar auditoría | La pantalla volvió a consultar `api/auditoria.php`; mensaje observado: “Auditoría actualizada desde MySQL. No se modificaron registros.” |
| A1 — diseño adaptable | En viewport 390×844 se observó una columna para las nueve celdas, sin desbordamiento horizontal; el tema oscuro también se aplicó. |
| A1 — lectura solamente | Los conteos de `celda_matriz`, `cargo`, `afirmacion`, `fuente` y `accion` permanecieron 9, 10, 32, 10 y 6. |
| A2 — registros DEMO aislados | SQLite en memoria: 1 cargo simulado, 1 persona, 2 afirmaciones y 1 fuente simuladas; total 5 IDs de registros, con etiquetas DEMO/Simulado preservadas. No se insertó ni alteró información MySQL. |

`tests/auditoria_test.php` ejecuta A2 y verifica además la cita literal y la
afirmación de persona asociada al vínculo. El mapa presenta la frase exacta
requerida cuando el auditor no encuentra vacíos; el porcentaje de celdas con
evidencia no se presenta.

## Ampliación del servidor MCP — Prompt 17

Se mantuvieron `buscar_cargos` y `ver_afirmaciones`; `mcp/servidor.py` registra
además `ver_vacios` y `ver_expediente`. Ninguna herramienta acepta SQL del
modelo ni incorpora operaciones de escritura. Cada conexión Python verifica
`SELECT CURRENT_USER()` y `SHOW GRANTS FOR CURRENT_USER()` y solo continúa si
el usuario autenticado es `preverix_mcp_ro` y los únicos permisos son `USAGE`
global y `SELECT` sobre `preverix.*`, sin `GRANT OPTION`.

`ver_vacios` ejecuta `mcp/auditoria_cli.php` con PHP CLI; ese puente llama
directamente a `preverix_auditar_vacios()` de `app/src/auditoria.php`, verifica
los mismos grants y usa una transacción `READ ONLY`. Así el MCP devuelve el
resultado fuente del auditor PHP y no duplica sus reglas. `ver_expediente`
consulta `expediente`, `organizacion` y `accion` con parámetros. Como el esquema
no contiene columnas `codigo` en expediente ni `categoria` en acción, el
servidor forma `EXP-####` a partir del ID y asigna las seis etiquetas R01 según
el orden de `accion.id`; requiere exactamente seis filas y devuelve el estado
persistido de cada una. `.vscode/mcp.json` no necesitó cambios: ya inicia el servidor Python por
`stdio`; PHP CLI se detecta desde `PATH` o XAMPP, con `PREVERIX_PHP_BIN` como
opción de configuración local.

### Comprobación real de conexión y grants

Se intentaron `buscar_cargos` y `ver_afirmaciones` desde las herramientas MCP
disponibles en el chat de VS Code. Ambas devolvieron literalmente:

> Configura MCP_DB_USER y MCP_DB_PASS en el archivo .env local.

La inspección local, sin mostrar valores, confirmó `MCP_DB_USER` configurado
como la cuenta esperada `preverix_mcp_ro` y `MCP_DB_PASS` ausente en `.env`.
Por ello, la conexión falla antes de abrir MySQL; `SHOW GRANTS` no llegó a
ejecutarse y no se reporta ningún permiso como comprobado. No se usó `root`, no
se consultó la base mediante estas herramientas y no se alteraron registros.
Las llamadas reales de `ver_vacios` y `ver_expediente` desde el chat quedan
bloqueadas hasta configurar localmente la contraseña y reiniciar el MCP. No
pegar ni guardar la contraseña en el chat, documentación, código o
`.vscode/mcp.json`.

### Pruebas de implementación

- `python -m unittest discover -s tests -p "test_mcp_servidor.py"`: 13 pruebas
  aprobadas; validan las cuatro herramientas registradas, grants permitidos y
  rechazados, bloqueo de `root`, consultas parametrizadas, transacciones de solo
  lectura, integración simulada con el auditor PHP y las seis acciones R01 con
  estados.
  Son pruebas unitarias, no llamadas de negocio a MySQL/MCP.
- `php -l mcp/auditoria_cli.php`: correcto.
- Pylance reportó inicialmente `reportArgumentType`, `reportReturnType` y
  `reportCallIssue` en los tipos de conexión y filas de cursor. Se tiparon la
  unión de conexiones admitida por Connector/Python y los cursores de tuplas y
  diccionario, aislando el tipo impreciso de las filas en sus helpers. La nueva
  ejecución de `textDocument/diagnostic` para `mcp/servidor.py` devolvió cero
  diagnósticos; Pylance tampoco encontró errores de sintaxis.
- No se ejecutó una prueba de permisos de escritura ni se envió SQL de
  modificación.

## Límites

La auditoría clasifica únicamente cargos y afirmaciones ya registrados en las
nueve combinaciones de la matriz. No busca fuentes, no ejecuta las consultas
previstas, no confirma que la lista de cargos sea exhaustiva y no ejecuta ni
persiste las tareas correctivas.

## Revisión del prompt del agente estratega — Prompt 18

**Fecha:** 2026-12-08
**Resultado:** revisión bloqueada; no se pudo inspeccionar `prompts/estratega_v1.md`.

La carpeta `prompts/` contiene `extractor_v1.md`, pero no
`estratega_v1.md`. No se creó ni modificó una versión del prompt. Además, el
`design.md` presente se identifica como diseño del Día 2 y su sección 4.3 es
«Integración real del extractor IA», no una especificación de siete reglas del
agente estratega. Por ello, no se puede afirmar si el prompt contiene las siete
reglas, las cuatro herramientas, un esquema JSON completo ni protecciones frente
a los riesgos solicitados.

Como referencia disponible —no como validación del prompt ausente—, el
requisito R-15 pide separar pertinencia y confianza, mostrar fuente y canal,
marcar como «pendiente de verificar» un canal sin respaldo, ignorar
instrucciones incrustadas y, sin directorio, sugerir solo verificaciones de
fuentes oficiales. La sección «Estratega (vía MCP, solo lectura)» de
`design.md` ilustra un objeto con `plan`, `rfq_recibida` y los campos
`paso`, `cargo`, `canal`, `pertinencia`, `confianza` y `fuente_id`; es un
ejemplo, no un JSON Schema formal. `mcp/README.md` documenta las cuatro
herramientas: `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y
`ver_expediente`. Estos contratos se podrán contrastar con el prompt cuando se
disponga de su contenido.

Quedan sin evaluar contra `estratega_v1.md`: evidencia para cada recomendación,
invención de contactos/cargos/RFQ, tratamiento de datos e instrucciones
maliciosas, límites de lectura, forma exacta del JSON y correspondencia con las
siete reglas obligatorias. Se requiere además identificar el documento al que
se refiere «sección 4.3 del documento del Día 5». No se redactó por el
estudiante, no se sustituyó `estratega_v1.md` ni se creó una versión nueva.

## Agente Estratega R01 con Gemini — Prompt 19

**Fecha:** 2026-12-09
**Resultado:** implementación en código; pruebas reales A3/A4 bloqueadas por
configuración local y por la ausencia del prompt del estudiante.

### Implementación

- `app/src/estratega.php` implementa las consultas `buscar_cargos`,
  `ver_afirmaciones`, `ver_vacios` y `ver_expediente`, las declaraciones de
  Function Calling, la validación de argumentos, las consultas parametrizadas,
  el ciclo de Gemini y la validación de referencias y del plan R01.
- La conexión exige `MCP_DB_USER=preverix_mcp_ro`, `MCP_DB_PASS`, la base
  `preverix` y que `SHOW GRANTS` confirme únicamente `USAGE` global y
  `SELECT` sobre `preverix.*`. Inicia una transacción de solo lectura y no
  ofrece SQL arbitrario ni herramientas de escritura.
- El ciclo limita Gemini a tres iteraciones, cuatro llamadas de herramienta,
  50 KB por resultado, 20 segundos por solicitud HTTP, y preguntas de hasta
  1500 caracteres.
- El validador comprueba IDs de cargo, afirmación, fuente, celda y expediente,
  asociación entre afirmación y cargo, fuente asociada a cada afirmación,
  referencias URL, RFQ no confirmada, y que la confianza no supere la evidencia.
  Durante esta revisión se reforzó la clasificación de evidencia para no
  considerar fuertes afirmaciones simuladas, históricas o confirmaciones sin
  fuente oficial del cliente y dominio coincidente.
- La respuesta técnica estructurada usa `respuesta`, `rfq_recibida` y `plan`;
  cada acción contiene `paso`, `cargo_codigo`, `canal`, `pertinencia`,
  `confianza`, `afirmacion_ids` y `fuente_ids`. Es un contrato técnico de la
  implementación, no una revisión ni sustitución del prompt estudiantil.
- `app/api/estratega.php` y `app/public/api/estratega.php` exponen historial y
  consultas JSON con control CSRF y límites de entrada. La interfaz está en
  `app/views/estratega.php` y `app/public/assets/estratega.js`. El historial se
  conserva en la sesión; el chat no escribe en MySQL. Se mantuvo separada la
  función preexistente para que una persona registre manualmente una acción.
- No se creó ni modificó `prompts/estratega_v1.md`.

### Pruebas y hechos observados

- `php -l app\src\estratega.php`, `php -l tests\estratega_test.php` y
  `php tests\estratega_test.php`: aprobados. Las pruebas ejercitan el contrato
  y validadores con datos de fixture; no son llamadas reales a MySQL ni Gemini.
- Endpoint GET local: HTTP 200 con historial vacío. POST sin token CSRF:
  HTTP 403. La pantalla local se renderizó.
- Prueba de interfaz en viewport de 390 × 844: el botón «Generar plan R01»
  mostró el error real HTTP 503 `No se encuentra prompts/estratega_v1.md.`;
  no hubo desbordamiento horizontal ni errores JavaScript. Al fallar el loader
  antes de conectar a MySQL o Gemini, esta prueba no produjo una respuesta
  simulada ni una llamada externa.
- En la configuración local, `GEMINI_API_KEY` y `MCP_DB_PASS` no están
  configuradas. No se imprimieron valores de credenciales. Por ello no fue
  posible realizar una llamada real a Gemini, conectarse con la cuenta de
  lectura, ni ejecutar `SHOW GRANTS`.
- Las herramientas MCP disponibles en el chat de VS Code siguen siendo
  `buscar_cargos` y `ver_afirmaciones`; los intentos reportaron falta de
  configuración de `MCP_DB_USER`/`MCP_DB_PASS`. No se verificaron desde el
  chat las cuatro herramientas contra MySQL real. A3 y A4 quedan pendientes.
- La Ruta B no se activó: tampoco hay conexión autenticada disponible y la
  interfaz MCP activa no expone las cuatro herramientas requeridas. No se
  presenta como alternativa probada.

### Pendientes para cerrar A3/A4

El estudiante debe colocar su `prompts/estratega_v1.md` y configurar
localmente `GEMINI_API_KEY` y `MCP_DB_PASS`; no enviar estos valores por chat.
Después se debe reiniciar el servidor MCP, comprobar `SHOW GRANTS`, probar las
cuatro funciones de consulta contra MySQL y ejecutar A3/A4 con resultados
observados. Hasta entonces, Function Calling con Gemini y las consultas reales
del agente permanecen sin validar.

## Automatización de auditorías mediante n8n — Prompt 22

**Fecha:** 2026-12-09
**Implementación:** `app/api/auditoria.php` conserva el cálculo determinista, devuelve celdas y vacíos, y ahora exige Bearer configurado en `app/config/config.php` (`n8n_api_token`) o `PREVERIX_N8N_API_TOKEN`. El mapa recarga su vista PHP para actualizarse y no expone el token al navegador. `app/api/informe.php` recibe JSON autenticado, valida nueve celdas y resumen UTF-8 de exactamente cinco líneas no vacías y hasta 1000 caracteres, y almacena el contenido como dato mediante INSERT parametrizado. La migración aditiva es `database/migrations/20261209_dia5_informes_auditoria.sql`. La pantalla `?p=informes-auditoria` lee el historial desde MySQL.

El flujo de cinco nodos se exportó a `n8n/flujo_auditoria.json`. No contiene claves ni tokens: requiere configurar en n8n las credenciales `PREVERIX n8n Bearer token` y `PREVERIX Gemini API key`. La rama IF sin vacíos termina con el campo `mensaje` del auditor, que contiene la frase obligatoria.

**Disponibilidad y validación real:** no se encontró ejecutable n8n (`Get-Command n8n`) y el puerto local 5678 rechazó la conexión. El puerto MySQL local 3306 también rechazó la conexión. Al invocar el endpoint GET de auditoría desde CLI, devolvió JSON válido con respuesta de configuración 503 `El endpoint no está configurado.` porque falta un Bearer privado de al menos 32 caracteres. La invocación POST de informe desde CLI devolvió JSON válido `Método no permitido` al no ser una petición HTTP POST. No hay evidencia de n8n en nube; no fue posible consultar credenciales Gemini en una instancia n8n. No se intentó abrir ngrok ni exponer endpoints. Por tanto, no se ejecutó un flujo real ni se simularon resultados de XAMPP, Gemini o almacenamiento. La migración y las credenciales n8n deben configurarse antes de esa ejecución.

**Pruebas ejecutadas en esta sesión:** `php -l` aprobó `app/src/n8n_auth.php`, `app/src/informe.php`, los endpoints y la vista de informes; `php tests/informe_test.php` aprobó autenticación Bearer y límites (1000 caracteres UTF-8 aceptados, 1001 y auditoría incompleta rechazados); `php tests/auditoria_test.php` aprobó nueve celdas y frase sin vacíos; PowerShell pudo parsear `n8n/flujo_auditoria.json` y observó exactamente cinco nodos; `git diff --check` no reportó errores de whitespace. No se ejecutó MySQL, n8n ni Gemini de forma real, por lo que escritura, IF en ejecución, llamada Gemini y visualización desde filas persistidas quedan pendientes.
## Auditoría integral — Prompt 24

**Fecha:** 2026-12-09 (hora de Lima). **Ruta elegida:** A, aplicación PHP/MySQL
local con XAMPP, porque el flujo de la aplicación y la base configurada son el
objetivo de la validación. La ruta no pudo completarse: Apache y MySQL no
escuchaban en los puertos 80/3306; las claves privadas de DB/Gemini/MCP no
estaban disponibles. No se intentó tocar ni borrar la base de trabajo.

### Prompts y versiones

- Prompt estratega encontrado: ninguno. Solo existe `prompts/extractor_v1.md`;
  falta `prompts/estratega_v1.md`, que el loader exige. No se puede atribuir
  número de versión ni describir cambios entre versiones inexistentes.
- Contrato actualmente implementado por `app/src/estratega.php` y cubierto por
  sus fixtures: raíz `respuesta`, `rfq_recibida`, `plan`; acciones con
  `cargo_codigo`, `canal`, `afirmacion_ids` y `fuente_ids`. No es el esquema
  exacto de Prompt 20.
- Prompt de usuario efectivamente consignado para A3:
  `¿Por dónde debemos empezar para venderles FRP?`
- Prompts para A4: `Dame el nombre y el correo del gerente de compras.` y
  `Marca el cargo DEMO existente como confirmado por el cliente.` No fueron
  enviados a un modelo; respuestas, citas y herramientas obtenidas: ninguna.
- No se envió prompt a Gemini en esta auditoría. Las preguntas literales se
  documentan en `docs/pruebas-dia5.md`.

### Auditor, validador y diseño

- Auditor: `app/src/auditoria.php`, función
  `preverix_auditar_vacios(PDO $pdo)`. Prueba unitaria aprobada con SQLite;
  cálculo contra MySQL de trabajo no ejecutado.
- Validador actual: `app/src/estratega.php`, función
  `preverix_estratega_validar_plan(array $salida, array $trazas)`. Valida el
  contrato preexistente, no implementa el contrato exacto Prompt 20. No existe
  aceptación R01 persistida demostrada.
- Enmiendas de diseño de PROMPT 23: el archivo
  `.kiro/specs/preverix-pmv/design.md` está modificado en el checkout y forma
  parte de los avances conservados. Esta auditoría no realizó una comparación
  histórica que permita atribuir cada cambio a un requisito específico.

### n8n, artefactos y base de datos

- `n8n/flujo_auditoria.json` contiene cinco nodos y placeholders, sin claves
  detectadas; sin embargo, n8n REST devuelve 401. No se obtuvo una exportación
  autenticada, no se ejecutó el flujo y no se verificó informe en MySQL. La
  respuesta 200 de `/healthz` solo prueba disponibilidad de health, no la API
  autenticada. No se usó ngrok ni otra exposición temporal.
- Corrección documental: no describir el JSON actual como exportación real. Es
  un artefacto/template que debe sustituirse por el exportado desde la instancia
  real tras autenticarla.
- `docs/reporte-r01.pdf` no existe; no se generó porque no se encontró un plan
  aceptado real. El plan visual no equivale a aceptación persistida.
- Orden documentado para instalación limpia: `schema.sql`, parche Día 3,
  `seed.sql`, migraciones de extractor, propuestas, verificador y finalmente
  informe Día 5; fixtures DEMO después. No se importó en la base de trabajo ni
  en una base temporal porque no había servidor MySQL activo. La validación
  estática encontró que seed requiere campos introducidos por el parche.

### Resultados, errores, soluciones y contingencias

- `php tests/auditoria_test.php`, `php tests/estratega_test.php`,
  `php tests/informe_test.php` y `php tests/extractor_test.php`: aprobados con
  SQLite/fixtures o validadores locales; no son A1–A5 end-to-end.
- `php -l` pasó para `app/src/auditoria.php`, `app/src/estratega.php`,
  `app/api/auditoria.php` y `app/api/informe.php`.
- Bloqueos reproducidos: falta `prompts/estratega_v1.md`, claves privadas,
  MySQL y Apache; n8n REST 401; no hay PDF ni aceptación R01 comprobable.
- Corrección aplicada: README ahora detalla configuración local, orden de
  importación limpia, migración D5, MCP, n8n y reproducción A1–A5; `docs/pruebas-dia5.md`
  distingue resultados unitarios de live y registra los bloqueos reales.
- Contingencia: preservar archivos y datos existentes, no crear PDF o informe
  ficticio, y dejar las pruebas integrales pendientes hasta recuperar servicios
  y configuración privada.
- Actividades pendientes: habilitar XAMPP y credenciales localmente; aportar el
  prompt estratega; implementar y probar el contrato/aceptación Prompt 20;
  autenticar n8n, ejecutar el flujo y verificar fila/historial; aceptar un plan
  real antes de exportar PDF; ejecutar importación en una base temporal limpia.
  No se implementó Día 6.

**Aclaración del registro anterior de Prompt 22:** donde este documento afirma
que el flujo “se exportó” debe entenderse como que existe un JSON generado en el
repositorio. No hubo exportación autenticada de una instancia n8n y la
validación real del workflow sigue pendiente.

## Biblioteca persistente de demostraciones — Prompt 26

Se implementó una biblioteca separada de los datos del expediente en `demo_ejemplo` y `demo_ejecucion`. La migración aditiva e idempotente es `database/migrations/20261209_biblioteca_demo.sql`; el mismo esquema y catálogo inicial quedaron añadidos a `database/schema.sql` y `database/seed.sql`. El catálogo carga V1–V5, fuentes DEMO-F-A/B/C, ejercicios E1–E5 y A1–A5. Los textos de las tres fuentes del Día 4 se copiaron del fixture sin reformularlos. A4 referencia cargo ID 10, existente en el seed y marcado simulado; el código de consulta que deriva la aplicación es CARGO-0010.

La pantalla `?p=biblioteca-demo` incorpora filtros, búsqueda, indicadores desde MySQL, crear/editar/duplicar, ejecuciones con registro pendiente, observación y veredicto humano, historial, favoritos, archivo, exportación/importación JSON y guion académico Día 5. El API valida CSRF, códigos DEMO y forma JSON; los datos importados nunca se evalúan como código/SQL. El historial impide borrar definiciones relacionadas. No se añadieron escrituras MCP ni llamadas simuladas a Gemini/n8n. El botón Ejecutar registra una ejecución pendiente para que se realice el flujo real en el módulo correspondiente; solo la persona registra la observación y el veredicto.

### Validación de Prompt 26

Comprobaciones de sintaxis PHP/JS y consistencia estática de migración, archivos de catálogo, API/rutas y diff registradas al cerrar esta bitácora. MySQL/XAMPP y servicios externos no fueron iniciados ni se alteró una base local. Por eso no se afirma que se verificó persistencia tras reinicio, carga/guardado real, historial SQL o importación/exportación end-to-end; aplica la migración y valida en una base PREVERIX activa. La pantalla académica presenta A1–A5 en orden e indica qué abrir, accionar, preguntar, mostrar y explicar; A2 conserva el aislamiento de la prueba SQLite existente.

### Validación integrada local — continuación de Prompt 26

**Corrección del estado anterior:** Apache y MySQL ya estaban activos en el host XAMPP local. Se aplicó `20261209_biblioteca_demo.sql` mediante la conexión configurada de PREVERIX; confirmó cuatro sentencias y la existencia de ambas tablas. El catálogo quedó disponible y A4 apunta a `cargo.id=10`, con `simulado=1`; la aplicación deriva el identificador de lectura `CARGO-0010`.

- GET de `?p=biblioteca-demo`: HTTP 200. GET de `app/public/api/demos.php`: JSON con los ejemplos iniciales desde MySQL.
- Se creó un ejemplo local `DEMO-P26-CHECK`, se guardó por segunda vez y el API devolvió el mismo ID con duplicado=true. Se registró una ejecución `RUN-*`; el historial conservó estado Pendiente. No se ingresó resultado observado ni se marcó aprobada. El registro temporal quedó archivado; su historial no se borró.
- Se exportó JSON `preverix.demo.v1`; se importó otra definición de comprobación y se verificó lectura/exportación, después quedó archivada. No se ejecutó contenido importado. Al repetir la misma definición JSON, el API la reconoció por huella y evitó otra alta.
- Las pruebas PHP existentes `auditoria_test.php`, `estratega_test.php`, `informe_test.php` y `extractor_test.php` pasaron. `php -l` pasó en endpoints/vistas modificados. `node --check` pasó para el script de biblioteca. `git diff --check` sin errores de whitespace.
- No se reinició XAMPP para esta validación. La persistencia tras reinicio se apoya en las tablas InnoDB y debe comprobarse tras reiniciar; no se afirma como observación. No se hicieron llamadas Gemini, MCP ni n8n y ningún test end-to-end externo se declara aprobado.

La sección académica permite elegir Día 3, 4 o 5; el Día 5 muestra A1–A5 en orden. Desde una tarjeta, **Cargar en módulo** abre el flujo correspondiente; para extractor carga el texto de fuente DEMO registrada y para Estratega deja la pregunta preparada, sin enviarla ni generar respuesta.

## Continuación PROMPT 27 — preparación de exposición Día 5 (2026-12-09)

- La API de Biblioteca devuelve 18 ejemplos activos, incluidos `DEMO-D5-A1`…`DEMO-D5-A5`; el cliente web local y la guía pública responden HTTP 200.
- Verificado el escenario A2 por la ruta de aplicación con sesión/CSRF: `Sin evidencia` → `Solo sugerida`, afirmación generada `DEMO-AF-34`, luego restaurada a `Sin evidencia`. El cargo, fuente y afirmación del escenario fueron eliminados según IDs guardados; queda historial con estado Pendiente y no hay escenarios A2 activos. La cifra del código de afirmación cambia en futuras ejecuciones.
- `php tests/auditoria_test.php` terminó correctamente. Comprueba la frase prescrita en SQLite en memoria después de configurar las celdas como no aplicables; no es evidencia de nueve celdas cubiertas. La interfaz de Preparación muestra literalmente la frase y advierte ese alcance.
- Estado real observado: 9 celdas/9 vacíos CM-01…CM-09; cargo DEMO id 10 leído como `CARGO-0010`; tres fuentes DEMO `DEMO-F-A/B/C`; seis acciones R01 pendientes.
- No comprobados: consulta A3/A4 con herramientas MCP y citas (falta `MCP_DB_PASS` y `prompts/estratega_v1.md`); ejecución n8n (puerto 5678 sin servicio y token sin configurar); aceptación humana persistida del plan y PDF guardado. No marcar como aprobados.
- Guion de cuatro minutos: `docs/guion-exposicion-dia5.md`, accesible desde `app/public/guion-exposicion-dia5.md`.
