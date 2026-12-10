# Servidor MCP de PREVERIX

Servidor MCP local para consultar cargos y afirmaciones desde Visual Studio Code.
FastMCP expone cuatro herramientas de lectura; no acepta SQL aportado por el
modelo ni implementa operaciones de escritura, edición o eliminación.

## Instalación en Windows

Desde la raíz del repositorio:

```powershell
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r mcp\requirements.txt
```

`.env` está excluido de Git. Crea o actualiza ese archivo localmente a partir de
`.env.example`, sin reemplazar valores privados que ya tengas:

```dotenv
DB_HOST=localhost
DB_PORT=3306
DB_NAME=preverix
MCP_DB_USER=preverix_mcp_ro
MCP_DB_PASS=TU_CLAVE_SEGURA_LOCAL
```

No escribas la clave en el código, en `.vscode/mcp.json`, ni la compartas por el
chat. El servidor no usa `DB_USER`/`DB_PASS` ni la cuenta `root`; conecta solo
con `MCP_DB_USER` y `MCP_DB_PASS`.
`MCP_DB_USER` debe ser exactamente `preverix_mcp_ro`. Para `ver_vacios`, PHP
CLI debe estar en `PATH`; si no, configura `PREVERIX_PHP_BIN` localmente en
`.env` con la ruta a `php.exe` de XAMPP.

## Cuenta MySQL de solo lectura

La cuenta está separada de la usada por PHP. El archivo
`database/migrations/20261208_dia4_usuario_mcp_solo_lectura.sql` es una plantilla:
no lo edites con la clave real. Como administrador de MySQL, copia sus dos
sentencias a una sesión local, reemplaza el marcador en esa sesión y ejecútalas
una sola vez. No guardes ni publiques una copia con la clave real. Si la cuenta
ya existe, no reutilices una cuenta con permisos desconocidos; crea una cuenta
MCP nueva y exclusiva. Esta obtiene únicamente `SELECT` sobre `preverix.*`; no
ejecutes el servidor MCP con `root`.

Después, configura la misma clave local en `.env`. Comprueba los privilegios
iniciando una conexión MySQL **como `preverix_mcp_ro`** y ejecutando:

```sql
SHOW GRANTS FOR CURRENT_USER();
```

El resultado debe mostrar solo `USAGE` global y `SELECT` sobre `preverix.*`.
Si aparece `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `ALTER`, `DROP`, `EXECUTE`,
`GRANT OPTION` u otro rol con escritura, detén la prueba y corrige la cuenta
antes de iniciar el servidor.

Con los privilegios confirmados, ejecuta una prueba de escritura de sintaxis
válida en esa misma sesión, sin `root`:

```sql
INSERT INTO persona (identificador, nombre, simulada)
VALUES ('MCP-RO-PROBE', 'Prueba de permisos MCP', 0);
```

La operación debe ser rechazada por MySQL con error de privilegios insuficientes
(por ejemplo, `INSERT command denied`), no por sintaxis o integridad referencial.
Como `persona` no tiene clave foránea, la prueba no depende de otras filas. Si
por error se ejecuta con éxito, detén el servidor y revoca/recrea los permisos
antes de continuar; no borres la fila desde MCP.

## Herramientas

### `buscar_cargos(familia, nivel, solo_sin_titular)`

- `familia`: `compras de bienes`, `contratos`, `materiales y almacenes` o `null`.
- `nivel`: `gerencia`, `jefatura`, `profesional` o `null`.
- `solo_sin_titular`: booleano; `true` filtra cargos sin vínculo activo.
- Devuelve código, título original, traducción, familia, nivel, condición de
  titularidad y evidencia más reciente no histórica.
- El esquema real no tiene columna de código en `cargo`; el servidor construye
  un identificador de consulta estable `CARGO-` + ID con cuatro dígitos, por
  ejemplo `CARGO-0002`. No escribe este código en la base.

### `ver_afirmaciones(codigo)`

- Para cargos, recibe el código `CARGO-0002`.
- Para personas, recibe `persona.identificador` (por ejemplo, `DEMO-P01`).
- Devuelve afirmaciones históricas y vigentes, evidencia/vigencia, fuente,
  fecha de consulta y fecha del dato. Aplica en la salida las reglas existentes:
  no eleva a **Confirmado por el cliente** si la fuente no es oficial y asigna
  vigencia **Pendiente** si falta la fecha del dato.

### `ver_vacios()`

- Ejecuta `mcp/auditoria_cli.php` por PHP CLI y reutiliza
  `preverix_auditar_vacios()` de `app/src/auditoria.php`; no mantiene una segunda
  implementación de las reglas.
- Devuelve las nueve celdas, sus estados, motivos, tareas, cargos, afirmaciones
  y el mensaje prescrito cuando no hay vacíos.
- El puente PHP conecta con `MCP_DB_USER`/`MCP_DB_PASS`, verifica
  `CURRENT_USER()` y `SHOW GRANTS`, y abre una transacción `READ ONLY`.

### `ver_expediente()`

- Consulta el expediente R01 de ID 1 y devuelve código `EXP-####` (derivado
  del ID porque `expediente` no tiene una columna de código), cliente, oferta,
  ruta y objetivo.
- Devuelve las seis acciones de `accion` ordenadas por ID, con categoría,
  `paso` y `estado`. El esquema no tiene columna de categoría; se asignan las
  etiquetas R01 Registro, Categoría, Interlocutor, Presentación, Evaluación y
  Solicitud de cotización en el orden de las seis filas.
- Si no hay exactamente seis acciones, devuelve un error explícito en lugar de
  asignar categorías incorrectamente.

Las cuatro herramientas comprueban `SELECT CURRENT_USER()` y
`SHOW GRANTS FOR CURRENT_USER()` antes de consultar; solo aceptan dos permisos:
`USAGE` global y `SELECT` sobre `preverix.*`, sin `GRANT OPTION`. Las consultas
usan parámetros y abren transacciones de solo lectura. Los nombres de tabla y
expresiones SQL son constantes del servidor; no hay herramienta de consulta
SQL genérica. Los errores de MySQL se registran en `stderr` y se devuelven como
error explícito con credenciales redactadas.

## Visual Studio Code

`.vscode/mcp.json` configura el proceso local con transporte `stdio` y el Python
del entorno virtual. Abre la raíz del repositorio en VS Code, instala las
dependencias, configura `.env`, y reinicia/activa el servidor MCP `preverix`.
No se pasan secretos por la configuración del editor.

Prueba desde el chat de VS Code, permitiendo explícitamente las cuatro
herramientas:

1. Invoca `buscar_cargos` con `familia="compras de bienes"`, `nivel=null` y
   `solo_sin_titular=true`; verifica que los códigos sean `CARGO-####` y que la
   respuesta refleje cargos sin vínculo activo.
2. Invoca `ver_afirmaciones` con un código devuelto, por ejemplo `CARGO-0002`,
   o con un `identificador` de persona existente. Comprueba los valores y ambos
   datos de fecha de cada fuente.
3. Si no existen registros para un cargo/persona, usa uno que aparezca en la
   respuesta de `buscar_cargos` o un identificador de persona de la base; no
   inventes resultados.
4. Invoca `ver_vacios()` y contrasta sus nueve estados con la pantalla Auditor.
5. Invoca `ver_expediente()` y revisa las seis categorías y estados R01.
6. Si una herramienta informa que falta `MCP_DB_PASS`, detente: configúrala
   localmente y reinicia el servidor MCP. No cambies al usuario `root` ni
   pegues la contraseña en el chat.

Se pueden ejecutar pruebas del protocolo y las herramientas localmente sin el
chat de VS Code:

```powershell
.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"
.\.venv\Scripts\python.exe .\mcp\servidor.py
```

El segundo comando inicia el transporte `stdio` y espera mensajes MCP; no es una
consola interactiva.

## Seguridad y alcance

- Solo se registran `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y
  `ver_expediente`.
- El servidor solo acepta `preverix_mcp_ro` cuando `SHOW GRANTS` confirma
  exactamente `USAGE` global y `SELECT` sobre `preverix.*`; los permisos no
  sustituyen las consultas parametrizadas.
- `.env` contiene credenciales locales y no debe subirse a Git.
- El agente Estratega de la aplicación está implementado en PHP y usa Gemini
  Function Calling con herramientas de consulta. El servidor MCP Python no
  ejecuta ese agente ni expone herramientas de escritura.
