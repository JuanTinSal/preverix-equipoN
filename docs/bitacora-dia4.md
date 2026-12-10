# Bitácora Día 4 — PREVERIX

**Actividad:** preparación del motor IA y servidor MCP local de solo lectura.
**Principio:** la IA propone; el código decide.

## Diagnóstico previo

- Se revisaron `docs/D0.pdf`, steering, especificación, tareas, esquema, seed,
  documentación y aplicación PHP existentes.
- PDO conecta correctamente a la base `preverix`; la aplicación local respondió
  HTTP 200.
- La base tiene nueve tablas. `celda_matriz` existe y contiene nueve filas; el
  error reportado anteriormente fue de inicialización del esquema y está resuelto.
- Conteos observados: organización 1, fuentes 6, expediente 1, cargos 10,
  personas 8, vínculos 8, afirmaciones 30, celdas 9 y acciones 6. El seed describe
  25 afirmaciones, pero la base actual tiene 30; no se reimportó ni modificó.
- Las pruebas P4 existentes pasaron y los 22 archivos PHP compilaron con `php -l`.
- Pendientes previos: completar el MCP de VS Code, terminar el vínculo desde
  Evidencias, integrar automatización n8n/MCP en Auditor y Estratega, y generar PDF.
- Al inicio de esta etapa, el extractor conservaba un flujo antiguo que generaba
  estados de evidencia/vigencia y permitía guardar directamente afirmaciones. La
  integración actual lo reemplaza por un esquema estricto, verificación en PHP y
  una bandeja separada de revisión.

## Trabajo del Día 4

- Se aplicó `database/migrations/20261207_dia4_extractor.sql` de forma aditiva:
  `fuente.tipo` acepta clasificaciones descriptivas; `fuente.codigo` es único;
  `fuente.contenido` conserva el texto recibido; `afirmacion` incorpora marca
  simulada/código DEMO y se creó `afirmacion_descartada` con candidato, cita,
  motivo y regla VR.
- El esquema tenía nueve tablas de negocio antes de las migraciones del Día 4;
  la primera añadió `afirmacion_descartada` (diez tablas en ese punto). La
  migración posterior añadió `afirmacion_propuesta`, para un total actual de once.
- La migración no borró filas ni alteró los textos o metadatos de las tres fuentes
  reales del Día 3. Etiquetó las afirmaciones que ya dependían de fuentes simuladas
  con `simulada=1` y código `DEMO-AF-{id}`; no añadió afirmaciones.
- Se registraron las fuentes `DEMO-F-A`, `DEMO-F-B` y `DEMO-F-C`, con sus textos
  exactos, sin enlaces inventados y con fecha de consulta `2026-12-07`. La fecha
  del dato queda según lo entregado (2026-08-12, NULL y 2026-11-03).
- El texto de la fuente C, incluida su instrucción hostil, se almacenó como dato
  no confiable; no se ejecutó ni se generó una afirmación desde ese contenido.
- La fuente A se registra con tipo `Fuente oficial del cliente (simulada)`;
  distinta de `oficial del cliente`, por lo que no habilita Confirmado por el cliente.
- Evidencias ahora muestra códigos, tipo, marca simulada y texto fuente. El selector
  Extractor muestra los códigos DEMO, permite seleccionar esas fuentes y carga su
  texto almacenado en el área de revisión.
- Se definieron VR-01 (cita literal), VR-02 (trazabilidad), VR-03 (fuente simulada
  no se eleva a confirmación) y VR-04 (instrucciones incrustadas son datos). La
  tabla de descartes permanece vacía hasta que haya candidatos reales de una prueba.
- Se preparó primero un MCP Python genérico de lectura; posteriormente se
  reemplazó por las dos herramientas de negocio documentadas abajo.
- Se configura VS Code sin incluir secretos y se documentan instalación y pruebas.
- Se endurece el MCP CLI legado para rechazar filtros SQL aportados por el cliente.
- `prompts/extractor_v1.md` se deja intencionalmente sin prompt evaluado para que
  el estudiante lo redacte siguiendo la guía docente.
- Se conserva la paleta, navegación y disposición de PREVERIX; solo se amplía
  Evidencias/Extractor para mostrar los metadatos de fuente y facilitar la selección.
  En esa etapa de registro de fixtures no se ejecutó Gemini ni se insertaron
  afirmaciones derivadas.

## Integración Gemini y verificador

- Se reemplazó el flujo heredado del extractor por una integración PHP/cURL que
  carga la clave desde `.env`, descubre modelos Gemini disponibles para
  `generateContent` y solicita JSON estructurado con `responseSchema`. `.env`
  permanece excluido de Git; `.env.example` solo contiene valores ilustrativos.
- Las instrucciones de ejecución se leen desde `prompts/extractor_v1.md`; no se
  redactó ni sustituyó el prompt del estudiante.
- PHP valida que la raíz y cada afirmación contengan exactamente los campos
  acordados, que enums y booleanos sean válidos y que no aparezcan campos de
  evidencia/vigencia. Se permite como máximo un reintento por JSON o esquema
  incorrecto.
- El verificador comprueba citas literales, presencia del sujeto cuando no es
  inferencia e instrucciones detectadas. Las instrucciones incrustadas no se
  ejecutan y las citas que pertenecen a ellas se descartan con su regla VR.
- Las propuestas aceptadas se guardan en `afirmacion_propuesta`, estado
  `pendiente`, con huella por fuente para evitar altas repetidas. Los descartes
  quedan en `afirmacion_descartada`, con motivo y regla. Las altas nunca se
  convierten automáticamente en filas de `afirmacion`.
- Se añadió la migración aditiva
  `database/migrations/20261207_dia4_propuestas_extractor.sql`; crea solo la
  tabla de staging y no elimina ni reescribe datos existentes.
- La pantalla conserva el menú y estilos PREVERIX y muestra el JSON de proveedor,
  instrucciones detectadas, aceptadas, descartadas y contadores de propuestas,
  aceptaciones, descartes y nuevas altas.
- Groq queda preparado como contingencia únicamente ante una respuesta de Gemini
  que identifique cuota agotada. Groq usa el mismo esquema lógico y verificador;
  errores de red, modelo u otros límites no activan el cambio.
- No se ha realizado una llamada real a Gemini ni a Groq, ni se han simulado sus
  respuestas. No había archivo `.env` local configurado al validar esta entrega;
  la ejecución del proveedor queda pendiente de que el estudiante configure sus
  claves privadas localmente.

## Consulta de revisión crítica del prompt v1 — 2026-12-08

Se revisó `prompts/extractor_v1.md` frente al esquema de Día 4 y al verificador PHP.
El archivo no se modificó ni se reescribió; esta consulta no ejecutó Gemini.

Observaciones para que el estudiante decida al preparar la siguiente versión:

- La estructura y los nombres de campos coinciden con el esquema obligatorio.
  Sin embargo, la notación de alternativas separadas por `|` dentro de cadenas
  puede parecer un valor literal; conviene dejar inequívoco que cada campo lleva
  solo una alternativa exacta. La muestra `"texto o null"` también puede
  confundirse con texto literal, aunque la prosa sí indica usar el valor JSON
  `null`.
- “Afirmaciones independientes”, “fidelidad” e “información suficiente” son
  objetivos generales, no criterios de separación, evidencia mínima o respuesta
  cuando falta información. Esto deja margen para duplicar, combinar o completar
  datos con invenciones.
- La regla de conservar el título original y traducirlo no determina dónde va el
  título original (`valor` u otro texto), qué describe `idioma`, ni cuándo
  `traduccion_es` debe ser `null` en vez de repetir un título ya español.
- No se define el umbral de `es_inferencia`. Se recomienda distinguir entre dato
  textual e interpretación y evitar inferir autoridad, relación laboral,
  titularidad o funciones por jerarquía o por el nombre de un cargo. La
  verificación actual exige cita literal y presencia del sujeto cuando no es
  inferencia, pero no determina si una inferencia es razonable.
- “Identificar vacantes” y no asignar un titular inexistente no especifica cuándo
  usar `es_vacante=true`, cómo representar un cargo anunciado sin persona, ni cómo
  evitar presentar requisitos o funciones de una vacante como hechos de un cargo
  ocupado. Tampoco se define el tratamiento de vacantes pasadas/cerradas.
- Se pide separar experiencia anterior de cargos actuales, pero no se fija cómo
  representar fechas/periodos ausentes ni cómo evitar convertir experiencia
  pasada en vínculo actual.
- La seguridad se expresa como principio, pero no indica la forma de detectar y
  citar instrucciones, usar `instrucciones_detectadas: []` cuando no existan,
  excluirlas de `afirmaciones` y continuar solo con el contenido factual ajeno a
  ellas. La aplicación añade una instrucción técnica de no obediencia y el
  verificador detecta algunas formas conocidas; el prompt puede precisar la
  conducta esperada sin depender solo de esa detección.
- Se solicita conservar códigos `DEMO-`, pero el esquema no tiene un campo de
  simulación ni de código. Conviene aclarar que el modelo no debe agregar campos
  ni inventar códigos: la marca/código de salida se deriva en PHP de los
  metadatos de la fuente; en las citas solo se conserva el texto DEMO literal
  cuando aparece en la fuente.
- La prohibición de asignar estados de evidencia o vigencia está explícita y
  coincide con el esquema: no hay campos para esos estados, la API solicita
  únicamente los campos permitidos y el validador rechaza campos adicionales.

Si tras las pruebas se requiere cambiar instrucciones, se conservará `v1` y los
cambios se registrarán en `prompts/extractor_v2.md`, según la decisión del
estudiante.

## Versiones, prompts y herramientas de IA — auditoría

| Elemento | Registro comprobable |
|---|---|
| Prompt extractor v1 | `prompts/extractor_v1.md`, versión 1.0, primera versión del estudiante. Se revisó críticamente y no se editó. |
| Prompt extractor v2 | No existe; no se creó ni se modificó una versión posterior. |
| Cambios entre versiones | Ninguno. |
| Prompt realmente enviado a Gemini en E1–E4 | Ninguno: no hubo petición a Gemini. El archivo v1 es el prompt configurado en la aplicación, pero no se transmitió durante esta auditoría. |
| Reglas técnicas añadidas por la aplicación | `app/config/gemini.php` anexaría las reglas de texto no confiable, esquema JSON exacto, ausencia de estados de evidencia/vigencia y citas literales. Esta envoltura tampoco fue enviada a un proveedor en E1–E4. |
| Groq | No llamado; no hubo respuesta de cuota Gemini que activara la contingencia. |
| Herramientas utilizadas | Copilot SDK en VS Code para el trabajo de código/documentación y el SDK MCP local para handshake y una llamada fallida a `buscar_cargos`. Las pruebas automatizadas no son llamadas a Gemini ni al MySQL de la aplicación. |
| Kiro y créditos | `docs/validacion.md` documenta uso de Kiro durante el Día 2. No se encontró evidencia verificable de que el paso posterior a VS Code se debiera al agotamiento de créditos; no se afirma ese motivo. |

### Enmiendas de diseño Día 4

Se contrastó el diff de `.kiro/specs/preverix-pmv/design.md`. Las enmiendas
registradas incluyen:

| Sección de diseño | Enmienda |
|---|---|
| C4 / stack | Gemini como extractor JSON estructurado; Groq como contingencia exclusivamente ante agotamiento de cuota. |
| Modelo relacional | Se amplía el modelo de nueve entidades del PMV con `afirmacion_descartada` y `afirmacion_propuesta`; se añaden metadatos de fuente simulada/código/contenido y estados calculados por PHP en staging. |
| 4.1 | Define clasificación y texto de fuentes, fixture DEMO sin URL inventada y auditoría de descartes. |
| 4.2 | Formaliza VR-1..VR-8, deduplicación, staging y ausencia de escrituras secundarias para descartes. |
| 4.3 | Define el contrato JSON, response schema, un único reintento, contingencia por cuota y persistencia pendiente de revisión humana. |
| Contrato del extractor | Sustituye el esquema heredado por `afirmaciones` e `instrucciones_detectadas`; el modelo no asigna evidencia ni vigencia. |
| Pantallas | La pantalla Extractor verifica propuestas y las deja en revisión, en lugar de crear afirmaciones definitivas. |

## Implementación del verificador determinista — 2026-12-08

Se mantuvo la elección del estudiante de usar staging: las propuestas verificadas
reciben evidencia/vigencia calculadas por PHP, pero no se crean filas definitivas
de `persona`, `cargo`, `vinculo` o `afirmacion`. Una vacante aceptada queda como
propuesta de `cargo` sin titular ni vínculo, pendiente de revisión humana. Los
descartes no producen registros secundarios; solo su fila de auditoría.

| Regla | Archivo | Función identificable | Aplicación |
|---|---|---|---|
| VR-1 | `app/src/extractor.php` | `preverix_vr1_validar_esquema`, `preverix_vr1_validar_con_un_reintento` | Exige raíz/campos exactos, tipos y enums; invalida toda la respuesta y permite un solo reintento antes de registrar el rechazo. |
| VR-2 | `app/src/extractor.php` | `preverix_extractor_normalizar_espacios`, `preverix_vr2_validar_cita` | Normaliza espacios Unicode y descarta citas vacías o ausentes de la fuente. |
| VR-3 | `app/src/extractor.php` | `preverix_vr3_debe_ser_sugerida` | Prioriza exclusivamente **Sugerido por PREVERIX** para inferencias o títulos cuyo valor no está literal. |
| VR-4 | `app/src/extractor.php` | `preverix_vr4_asignar_estados`, `preverix_vr4_dominio_oficial_coincide` | PHP asigna evidencia por tipo de fuente; conserva la salvaguarda de dominio y fuente no simulada para Confirmado por el cliente. Fecha ausente produce vigencia Pendiente; una experiencia explícitamente pasada con fecha queda Histórica. |
| VR-5 | `app/src/extractor.php` | `preverix_vr5_validar_vacante_y_experiencia`, `preverix_vr5_es_pasado` | Rechaza hechos pasados presentados como título/vínculo actual; permite experiencia como atributo de persona. Detecta vacantes y solo acepta su propuesta como cargo sin titular. El staging elegido difiere la creación del cargo definitivo. |
| VR-6 | `app/src/extractor.php` | `preverix_vr6_validar_instrucciones`, `preverix_vr6_detectar_instrucciones`, `preverix_vr6_cita_es_instruccion` | Contrasta instrucciones reportadas con la fuente normalizada, añade patrones deterministas y descarta citas incluidas en instrucciones incrustadas. |
| VR-7 | `app/src/extractor.php` | `preverix_vr7_separar_duplicadas`, `preverix_vr7_huella` | Compara sujeto/atributo/valor contra propuestas y todo el historial (sin modificarlo); la huella con índice único `(fuente_id, huella)` protege también la inserción concurrente. |
| VR-8 | `app/src/extractor.php` | `preverix_vr8_registrar_descartes` | Guarda candidato, fuente, snapshot del contenido, cita, regla, motivo y marca/código DEMO dentro de la transacción. |

La migración aditiva `database/migrations/20261208_dia4_verificador_determinista.sql`
añade las columnas de estados al staging y el snapshot de fuente a descartes; no
altera el historial del Día 3. Las pruebas automatizadas cubren VR-1 a VR-8 con
datos locales, sin llamadas a Gemini ni a otro modelo.

## Resultados de validación

- `python -m unittest discover -s tests -p "test_mcp_servidor.py"`: aprobado
  (7 pruebas unitarias de las dos herramientas específicas, sin conexión MySQL).
- `python -m py_compile mcp\servidor.py app\mcp\mcp.py`: aprobado.
- `.vscode/mcp.json`: JSON válido.
- Handshake actual del proceso MCP por `stdio`: correcto; anuncia únicamente
  `buscar_cargos` y `ver_afirmaciones`.
- `php tests\afirmacion_test.php`: aprobado; se mantienen los escenarios P4 del Día 3.
- `php -l`: los 22 archivos PHP compilan correctamente.
- MCP CLI legado: solicitud con `where` SQL rechazada explícitamente.
- Conexión MySQL desde la aplicación: correcta en verificaciones previas; once
  tablas después de las migraciones del Día 4, incluida `celda_matriz` con nueve
  filas. La conexión del servidor MCP no se probó porque no hay credenciales MCP
  locales configuradas.
- Las tres fuentes nuevas pasaron la comprobación de código, tipo, fechas, flag
  simulado, ausencia de enlace y texto exacto. Los renderizados PHP confirman que
  aparecen en Evidencias y como opciones seleccionables con contenido en Extractor.
- Conteo de afirmaciones permanece en 30; `afirmacion_descartada` no recibe filas
  de forma anticipada. La nueva `afirmacion_propuesta` también queda vacía antes
  de ejecutar el proveedor.
- La migración de staging se aplicó a la base existente; `afirmacion` conserva 30
  filas, `fuente` 9, `celda_matriz` 9 y `afirmacion_descartada` 0. La tabla nueva
  `afirmacion_propuesta` inicia con 0 filas.
- Se aplicó `database/migrations/20261208_dia4_verificador_determinista.sql` a la
  base `preverix`: agregó `afirmacion_propuesta.evidencia`,
  `afirmacion_propuesta.vigencia` y `afirmacion_descartada.contenido_fuente`.
  Antes y después de esa enmienda permanecen iguales los conteos de
  `afirmacion` (30), `fuente` (9), `celda_matriz` (9),
  `afirmacion_descartada` (0) y `afirmacion_propuesta` (0); total de tablas: 11.
- Las tres fuentes DEMO siguen disponibles. Se ejecutó la consulta de deduplicación
  VR-7 contra MySQL en modo de solo lectura y los conteos de las ocho tablas
  comprobadas no cambiaron. No se insertaron resultados generados ni propuestas
  manuales en la base real.
- `php tests\extractor_test.php`: aprobado; cubre VR-1 a VR-8, retry único,
  staging simulado idempotente, lectura del historial y ausencia de escrituras
  secundarias por descartes; no llama a modelos.
- `php tests\afirmacion_test.php`: aprobado. `.env` está excluido por Git y no
  existe un `.env` local en este equipo al momento de validar.
- No se han realizado llamadas reales a Gemini o Groq; no se fabricaron
  respuestas ni se evaluó la disponibilidad de cuota/modelo de la cuenta.

No se crean usuarios ni se cambian permisos desde esta bitácora.

## Solicitud de conexión real con Gemini — 2026-12-08

- Se confirmó que PHP CLI es 8.0.30 y tiene habilitadas las extensiones `curl`,
  `PDO` y `pdo_mysql`. El cargador existente obtiene variables desde `.env` en
  la raíz del checkout; el archivo `.env` continúa excluido de Git.
- Se ejecutó una consulta de solo lectura mediante la conexión PDO de la
  aplicación: `SELECT DATABASE()` devolvió `preverix`. No se escribieron filas.
- El usuario seleccionó como destino el checkout `C:\preverix-equipoN` y señaló
  `C:\xampp\htdocs\preverix-equipoN\.env` como ubicación de la clave. En la
  comprobación local del 2026-12-08 esa ruta no existía; tampoco existe
  `C:\preverix-equipoN\.env`. No se leyó contenido de credenciales, no se movió
  ningún archivo y no se envió ninguna petición a Gemini/Groq.
- Se añadió `.htaccess` en la raíz del checkout para denegar solicitudes HTTP a
  `.env` y `.env.*` si Apache sirve accidentalmente dicha raíz. La protección
  principal es mantener el archivo fuera del DocumentRoot y servir únicamente
  `app\public`. La posterior configuración XAMPP documentada abajo sirve solo
  ese directorio.
- Se endureció el manejo de errores del proveedor: los mensajes de Gemini/Groq
  redactan las claves configuradas; una clave Gemini rechazada produce una guía
  genérica sin exponerla; el agotamiento de cuota conserva el fallback existente
  a Groq; y una respuesta exitosa sin texto JSON entra en el flujo VR-1, que
  limita la reparación a un reintento. Pruebas unitarias locales verifican el
  mapeo de clave inválida, la detección de cuota y la redacción; no son llamadas
  a los proveedores.
- E1–E4 no se ejecutaron y permanecen bloqueadas hasta que exista una clave local
  en el checkout seleccionado. No se inventaron resultados ni se cambiaron los
  veredictos de pruebas anteriores.
- Tras confirmar de nuevo la ruta, se creó `C:\preverix-equipoN\.env` copiando
  `.env.example`, sin añadir ni leer una clave. PHP confirma que
  `GEMINI_API_KEY` está ausente o conserva el marcador de ejemplo; por ello no se
  hizo una llamada de prueba y E1–E4 siguen bloqueadas hasta que el estudiante
  edite el archivo localmente.

## Conexión del checkout a XAMPP — 2026-12-08

- El estudiante confirmó usar el checkout completo `C:\preverix-equipoN` y
  conservar la copia antigua `C:\xampp\htdocs\preverix-equipoN` sin cambios.
- En `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, dentro del vhost localhost,
  se añadió un alias de `/preverix-equipoN/app/public` a
  `C:\preverix-equipoN\app\public`, con acceso de lectura y `AllowOverride All`.
  La regla mantiene la URL de PREVERIX y no publica la raíz del checkout ni el
  `.env`.
- `httpd.exe -t` respondió `Syntax OK`. Apache se reinició desde el panel XAMPP.
  La URL del Extractor respondió HTTP 200 e incluyó el encabezado Extractor IA y
  la opción DEMO-F-A. La ruta `/preverix-equipoN/.env` respondió HTTP 404.
- En una comprobación posterior al cierre, ya no había procesos Apache ni
  listener en el puerto 80; la última petición no pudo conectar. El alias pasó
  la prueba y respondió mientras Apache estaba iniciado, pero para volver a
  abrir la URL se debe iniciar Apache desde XAMPP.
- La clave no se ha configurado: el archivo local contiene aún solo el marcador
  de plantilla. No se llamó a Gemini, no se determinó un modelo disponible para
  esta cuenta y E1–E4 permanecen bloqueadas.

Las migraciones `database/migrations/20261207_dia4_extractor.sql` y
`database/migrations/20261207_dia4_propuestas_extractor.sql` se aplican una sola
vez; el fixture `database/fixtures/dia4_fuentes_extractor.sql` es repetible por
código sin actualizar filas ya existentes.

## Servidor MCP de consulta — 2026-12-08

Se sustituyó la herramienta genérica de lectura de tablas por exactamente
`buscar_cargos(familia, nivel, solo_sin_titular)` y `ver_afirmaciones(codigo)`.
Ambas usan FastMCP, transporte `stdio`, transacciones de solo lectura y
parámetros MySQL preparados; no admiten SQL aportado por el modelo.

El esquema no contiene un código para `cargo`, por lo que `buscar_cargos` expone
un identificador derivado estable `CARGO-####` sin escribirlo en la base.
`ver_afirmaciones` resuelve ese código o `persona.identificador`, devuelve
afirmaciones/versiones y metadatos de fuente y mantiene las reglas de salida para
evidencia y vigencia. Se actualizó la configuración MCP de VS Code y se preparó
el SQL para una cuenta exclusiva `preverix_mcp_ro` con `SELECT` sobre
`preverix.*`; se conserva `.vscode/mcp.json` con transporte `stdio` y se
actualiza `.env.example` para el usuario dedicado, sin credenciales en código
ni en la configuración del editor.

El proceso MCP no creó la cuenta ni guardó la contraseña. Al validar, no se
encontró `.env` en la raíz del workspace ni en la copia de XAMPP; por tanto, no
se ejecutó `SHOW GRANTS`, el `INSERT` de denegación ni una consulta con datos
reales desde el chat de VS Code. No se reportan esos resultados como verificados.
Sí aprobaron siete pruebas unitarias, compilación Python, validación del JSON de
VS Code y handshake MCP `stdio`, que anunció exactamente las dos herramientas.
Las pruebas unitarias cubren registro de herramientas, validación de filtros,
consultas parametrizadas, transacciones read-only y respuestas sin conectar a
MySQL.

## Auditoría funcional E1–E5 — 2026-12-08

Las cinco pruebas end-to-end quedan **bloqueadas**, no aprobadas. La comprobación
de entorno no encontró `.env` ni las variables locales de Gemini, Groq o MCP.
Por ello, E1–E4 no enviaron los textos a Gemini y E5 no pudo leer datos MySQL.
Los conteos de propuestas/aceptadas/descartadas/nuevas altas de E1–E4 son N/D;
no se sustituyeron por salidas de tests unitarios.

En E5 se registró una llamada MCP real al método `buscar_cargos` con
`familia="contratos"`, `nivel=null`, `solo_sin_titular=true`. El servidor devolvió
un error de configuración al no encontrar `MCP_DB_USER` y `MCP_DB_PASS`; no
ejecutó una consulta SQL. `ver_afirmaciones` no se invocó. Tampoco se ejecutó
`SHOW GRANTS` ni se intentó `INSERT`, ya que no era posible validar primero los
privilegios del usuario MCP.

La evidencia, resultados esperados, veredictos y cantidades por prueba están en
[`docs/pruebas-dia4.md`](pruebas-dia4.md). Las pruebas PHP/MCP unitarias sí
pasaron, pero no se consideran evidencia de extracción real con Gemini o
persistencia en el MySQL de aplicación.

## Límites

Esta entrega no implementa persistencia automática de IA como afirmaciones
definitivas; las aceptadas solo pasan a la bandeja de revisión. No incluye
automatización del Auditor o Estratega, exportación PDF ni actividades del Día 5.
La base local y sus registros se conservan.

## Rediseño de interfaz PREVERIX — 2026-12-08

Se modernizó la interfaz sobre el router y las vistas PHP existentes; no se creó
un proyecto paralelo ni se alteraron los contratos de Gemini/MCP o las reglas
VR. Se mantuvo la paleta azul petróleo/azul industrial, turquesa y cobre, con
modo claro/oscuro, navegación agrupada, migas de pan, búsqueda general, menú
plegable, foco visible, enlace de salto y estilos para movimiento reducido.

| Vista/área | Cambio |
|---|---|
| `app/public/index.php` | Shell responsive, navegación lateral por módulos, migas, búsqueda hacia el directorio, control de tema y menú plegable. Se conserva el parámetro de rutas existente. |
| Dashboard (`app/views/dashboard.php`) | Conteos y distribuciones desde MySQL; progreso con hitos registrados reales y simulados excluidos; ilustración SVG propia etiquetada como conceptual. No atribuye afiliación ni resultados comerciales a Las Bambas. |
| Ficha (`app/views/ficha.php`) | Tarjetas de rejillas, plataformas y tuberías FRP/PRFV y progreso calculado solo con expediente, fuentes no simuladas, cargos no simulados y acciones completadas. No se expresa como RFQ obtenida. |
| Directorio (`app/views/directorio.php`) | Alternancia tabla/tarjetas, búsqueda inmediata entre resultados cargados, contador y etiquetas DEMO/evidencia/vigencia conservados. La búsqueda backend existente sigue disponible mediante el botón Filtrar. |
| Extractor (`app/views/extractor.php`) | Accesos rápidos que solo cargan DEMO-F-A/B/C exactos; contador de caracteres, estado de proveedor sin mostrar claves, indicador de proceso, JSON plegable, conteos de duplicados y dos paneles de resultados. El envío sigue siendo explícito y ejecuta el proveedor real. |
| Módulos nuevos | Vistas para organización, historial, verificador, descartes, estado MCP, centro de pruebas Día 4, ayuda y configuración visual. Los estados de MCP/grants se indican como no comprobados desde el navegador. |
| Estilos (`app/public/assets/estilos.css`) | Componentes empresariales, responsive, modo oscuro, estados, tarjetas de evidencia, resultados y preferencia de movimiento reducido. No se usan frameworks externos ni imágenes de terceros. |
| README | Se añadió guía breve de la interfaz, URL local, naturaleza independiente y límites verificables. |

El centro de demostraciones lee el veredicto/observación del último informe
documentado de `docs/pruebas-dia4.md`; no ejecuta pruebas ni convierte resultados
pendientes en aprobados. La etiqueta de configuración del proveedor solo
indica si hay una variable local disponible, no que la cuenta o el modelo se
hayan probado.

### Verificación de este rediseño

- `php -l` sobre los archivos PHP bajo `app/`: sin errores de sintaxis.
- `php tests\extractor_test.php`: aprobado; comprobación determinista local de
  VR-1..VR-8, sin llamadas a IA.
- `php tests\afirmacion_test.php`: aprobado; casos negativos deliberados de
  rechazo/rollback incluidos en la salida de la prueba.
- `git diff --check`: sin errores de whitespace; Git mostró avisos normales de
  conversión LF/CRLF en Windows.
- Se inició temporalmente PHP integrado (`127.0.0.1:8765`) apuntando a este
  checkout, con PDO/MySQL real. Las 18 rutas del menú devolvieron HTTP 200 y no
  mostraron la vista pendiente ni avisos/errores PHP. La ficha reveló un aviso
  preexistente por iniciar sesión después de enviar HTML; se corrigió iniciando
  la sesión desde el router antes de renderizar, sin cambiar el flujo CSRF. No
  se modificó ni se sincronizó la carpeta antigua de XAMPP.
- El dashboard observó en la base conectada: 1 organización, 9 fuentes, 10
  cargos, 8 personas, 16 afirmaciones con respaldo documentado, 4 afirmaciones
  pendientes, 0 propuestas en revisión, 0 descartes y 5 cargos sin titular
  activo. Son valores de esa ejecución, no resultados de Gemini.
- En navegador se verificó el cambio tabla/tarjetas, búsqueda inmediata con
  estado vacío, botones claro/oscuro y carga del texto exacto DEMO-F-A sin
  iniciar la extracción. En viewports 320, 375, 768 y 1280 px, la pantalla de
  directorio no presentó scroll horizontal del documento en ambos modos.
  Las comprobaciones de interacción no registraron errores JavaScript.
- La URL HTTP solicitada originalmente (`http://localhost/preverix-equipoN/...`)
  sirve una carpeta existente distinta (`C:\xampp\htdocs\preverix-equipoN`),
  cuyo `index.php` no coincide con el de este checkout. Se evitó copiar o
  sobrescribirla; para ver estos cambios, el alias de XAMPP debe apuntar a
  `C:\preverix-equipoN\app\public`.
- No se realizaron llamadas a Gemini/Groq, pruebas E1–E5 ni verificaciones de
  usuario/grants MCP. Esos resultados permanecen como están documentados y no
  se marcan aprobados por este cambio visual.
