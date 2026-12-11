# PREVERIX — Equipo N

**Integrante:** Tinco Salcedo Juan Pedro  
**Universidad:** Universidad Nacional de Cañete  
**Carrera:** Ingeniería de Sistemas · VI ciclo  
**Curso:** Inteligencia Artificial  
**Docente:** Dra. Amanda Durán Carhuamaca

---

## Descripción del proyecto

PREVERIX es una plataforma académica de inteligencia comercial que ayuda al encargado de ventas de un proveedor de rejillas, plataformas y tuberías FRP/PRFV a conocer Minera Las Bambas, organizar evidencias sobre cargos y personas, y preparar su primera solicitud de cotización oficial (RFQ). No está afiliada a Minera Las Bambas ni garantiza resultados comerciales.

---

## Problema que resuelve

El proveedor FRP/PRFV nunca ha vendido a este cliente. No conoce los cargos pertinentes, no sabe si existe una vía oficial de contacto ni qué evidencias respaldan esa información. PREVERIX organiza fuentes, cargos y afirmaciones con sus estados de evidencia y vigencia, detecta vacíos en la investigación y propone acciones hacia la primera RFQ, sin inventar datos ni contactos.

---

## Objetivo comercial

- **R00:** identificar un cargo o canal pertinente dentro de Minera Las Bambas.
- **R01:** avanzar hacia la primera solicitud de cotización oficial (RFQ), sin prometer una venta ni ejecutar contacto automático.

---

## Arquitectura

```
Navegador (HTML5/CSS3/JS puro)
        │
        ▼
app/public/index.php  ──►  app/views/*.php
        │                       │
        │                       ▼
        │               app/src/*.php  ──►  MySQL (preverix)
        │
        ├──►  app/api/auditoria.php  ◄──  n8n (orquestación)
        │             │                        │
        │             ▼                        ▼
        │         MySQL (solo lectura)   app/api/informe.php
        │
        ├──►  app/api/estratega.php  ──►  Gemini API (Function Calling)
        │                                      │
        │                              mcp/servidor.py  ──►  MySQL (preverix_mcp_ro, solo SELECT)
        │
        └──►  app/public/api/*.php  (puentes públicos autenticados con Bearer)
```

---

## Tecnologías utilizadas

| Capa | Tecnología | Versión requerida |
|---|---|---|
| Backend | PHP sin frameworks | 8.0 o superior |
| Base de datos | MySQL / MariaDB sobre XAMPP | MySQL 8 / MariaDB 10.4+ |
| Servidor local | XAMPP (Apache + MySQL) | Cualquier versión reciente |
| Frontend | HTML5, CSS3, JavaScript puro | — (sin frameworks) |
| IA — extractor | Gemini API (`generateContent` con `responseSchema`) | gemini-2.5-flash o compatible |
| IA — estratega | Gemini API (Function Calling) | gemini-2.5-flash o compatible |
| MCP | Python 3 con FastMCP (solo SELECT) | Python 3.9+ |
| Orquestación | n8n | Instancia local o en nube |
| Reporte PDF | `window.print()` del navegador (FPDF pendiente) | — |
| Pruebas PHP | PHPUnit 9.6 (PHAR local `tools/phpunit.phar`) | PHP 8.0+ |
| Versiones | Git + GitHub | — |

---

## Estructura del repositorio

```
preverix-equipoN/
├── .kiro/
│   ├── specs/preverix-pmv/
│   │   ├── requirements.md   # 16 requisitos EARS (R-01 a R-16)
│   │   ├── design.md         # C4, ER 9 entidades, contratos IA, pantallas
│   │   └── tasks.md          # T-01 a T-16 con dependencias
│   └── steering/             # Reglas del proyecto (product, reglas, structure, tech)
├── app/
│   ├── api/
│   │   ├── auditoria.php     # Endpoint JSON auditoría (Bearer requerido)
│   │   ├── estratega.php     # Endpoint JSON estratega + Gemini
│   │   ├── informe.php       # Endpoint JSON informes n8n
│   │   └── demos.php         # API biblioteca DEMO
│   ├── config/
│   │   ├── config.example.php  # Plantilla de credenciales (copiar como config.php)
│   │   ├── db.php            # Conexión PDO legacy
│   │   └── gemini.php        # Cliente Gemini API
│   ├── mcp/
│   │   └── mcp.py            # MCP Python genérico (legacy)
│   ├── public/
│   │   ├── index.php         # Router principal
│   │   ├── api/              # Puentes públicos autenticados
│   │   └── assets/           # CSS y JS sin frameworks
│   ├── src/
│   │   ├── conexion.php      # PDO con guard de producción (rechaza root en APP_ENV=production)
│   │   ├── expediente.php    # Lógica P1 Ficha
│   │   ├── directorio.php    # Lógica P2 Directorio
│   │   ├── detalle.php       # Lógica P3 Detalle
│   │   ├── afirmacion.php    # Lógica P4 Afirmaciones con transacción
│   │   ├── auditoria.php     # Auditor determinista (clasificación sin IA)
│   │   ├── extractor.php     # Verificador VR-1..VR-8 y staging
│   │   ├── estratega.php     # Agente R01 con Gemini Function Calling
│   │   ├── informe.php       # Validación y persistencia de informes n8n
│   │   └── n8n_auth.php      # Autenticación Bearer para n8n
│   └── views/                # Vistas PHP (una por pantalla)
├── database/
│   ├── schema.sql            # 9 entidades, invariantes INV-1 a INV-8
│   ├── schema_dia3_patch.sql # Columnas adicionales (pais, simulada, simulado)
│   ├── seed.sql              # Las Bambas + 25 afirmaciones + matriz 3×3
│   ├── migrations/           # Migraciones aditivas D4 y D5
│   │   ├── 20261207_dia4_extractor.sql
│   │   ├── 20261207_dia4_propuestas_extractor.sql
│   │   ├── 20261208_dia4_usuario_mcp_solo_lectura.sql  # Solo ejecutar como admin MySQL
│   │   ├── 20261208_dia4_verificador_determinista.sql
│   │   └── 20261209_dia5_informes_auditoria.sql
│   ├── fixtures/
│   │   └── dia4_fuentes_extractor.sql  # Fuentes DEMO-F-A, DEMO-F-B, DEMO-F-C
│   ├── backups/              # Excluido de Git (.gitignore)
│   └── README.md
├── deployment/
│   └── preverix-infinityfree/
│       ├── htdocs/           # Paquete de despliegue (raíz pública mínima)
│       └── database-import/
│           └── preverix-demo-import.sql  # Solo para hosting; sin CREATE DATABASE
├── docs/
│   ├── D0.pdf                # Documento base del proyecto (Día 1)
│   ├── validacion.md         # 5 correcciones comprobadas; trazabilidad D0 → requisitos
│   ├── bitacora-dia3.md      # Seed, schema, decisiones de diseño
│   ├── bitacora-dia4.md      # Motor IA, servidor MCP, verificador VR-1..VR-8
│   ├── bitacora-dia5.md      # Auditor, mapa, agente estratega, n8n, biblioteca DEMO
│   ├── bitacora-dia6.md      # Diagnóstico integral, PHPUnit, seguridad, despliegue
│   ├── pruebas-dia4.md       # Resultados E1-E5 (bloqueados por falta de claves)
│   ├── pruebas-dia5.md       # Resultados A1-A5
│   ├── pruebas-dia6.md       # Matriz de cierre E01-E08 / INV-1-INV-8
│   ├── seguridad.md          # Auditoría S1-S6 con veredictos
│   ├── despliegue.md         # Evaluación InfinityFree + alternativa ngrok
│   ├── guia-pruebas-dia3.md  # Instrucciones clic-a-clic V1-V5
│   ├── guia-video-dia4.md    # Guion para video de 4 minutos
│   ├── guion-exposicion-dia5.md
│   └── adr/
│       ├── ADR-001-fuente-obligatoria.md
│       └── ADR-002-historial.md
├── mcp/
│   ├── servidor.py           # Servidor MCP Python (4 herramientas de negocio)
│   ├── auditoria_cli.php     # Puente PHP CLI para ver_vacios
│   ├── requirements.txt
│   └── README.md             # Instrucciones de instalación y cuenta MySQL
├── n8n/
│   ├── flujo_auditoria.json  # Template de 5 nodos (sin credenciales)
│   └── README.md
├── prompts/
│   └── extractor_v1.md       # Prompt del extractor (redactado por el estudiante)
├── tests/
│   ├── bootstrap.php         # Carga implementaciones sin conexión de producción
│   ├── VerificadorTest.php   # 8 pruebas VR-1..VR-8
│   ├── AuditorTest.php       # 7 pruebas del auditor determinista
│   ├── PlanR01Test.php       # 9 pruebas del validador R01
│   ├── LegacySuitesTest.php  # Ejecuta los 5 scripts legacy
│   ├── SeguridadAplicacionTest.php
│   ├── afirmacion_test.php   # Suite legacy P4 / INV-1 / INV-6
│   ├── auditoria_test.php    # Suite legacy auditor
│   ├── extractor_test.php    # Suite legacy VR-1..VR-8
│   ├── estratega_test.php    # Suite legacy estratega
│   ├── informe_test.php      # Suite legacy informes n8n
│   ├── test_mcp_servidor.py  # 14 pruebas unitarias MCP
│   └── ataques/
│       ├── PromptInjectionTest.php
│       └── ATQ-1.txt .. ATQ-5.txt  # PENDIENTE de contenido real
├── tools/
│   └── phpunit.phar          # PHPUnit 9.6.38 (SHA-256 en bitacora-dia6.md §PROMPT 29)
├── .vscode/
│   └── mcp.json              # Configura FastMCP por stdio para VS Code
├── .env.example              # Plantilla de variables (copiar como .env)
├── .gitignore
├── .htaccess                 # Deniega .env* si Apache sirve la raíz
├── phpunit.xml               # Configuración PHPUnit; suite "PREVERIX v1.0"
└── README.md                 # Este archivo
```

---

## Requisitos de instalación

| Requisito | Versión mínima | Notas |
|---|---|---|
| PHP | 8.0 | Con extensiones: `pdo_mysql`, `curl`, `mbstring`, `json`, `session` |
| MySQL / MariaDB | MySQL 8 / MariaDB 10.4 | Incluido en XAMPP |
| XAMPP | Cualquier versión reciente | Solo para Windows local |
| Python | 3.9 | Para el servidor MCP |
| Git | 2.x | Para clonar y versionar |

---

## Importación de MySQL (instalación limpia)

Ejecutar en PowerShell, en este orden exacto, **solo sobre una base de datos vacía**:

```powershell
$mysql = "C:\xampp\mysql\bin\mysql.exe"
# 1. Crear el schema base
& $mysql --default-character-set=utf8mb4 -u root -e "CREATE DATABASE IF NOT EXISTS preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& $mysql --default-character-set=utf8mb4 -u root preverix < database\schema.sql

# 2. Aplicar patch del Día 3 (añade columnas pais, simulada, simulado)
& $mysql --default-character-set=utf8mb4 -u root preverix < database\schema_dia3_patch.sql

# 3. Cargar datos semilla
& $mysql --default-character-set=utf8mb4 -u root preverix < database\seed.sql

# 4. Migraciones del Día 4
& $mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_extractor.sql
& $mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_propuestas_extractor.sql
& $mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261208_dia4_verificador_determinista.sql

# 5. Migración del Día 5
& $mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261209_dia5_informes_auditoria.sql

# 6. Fixtures DEMO (opcional; para pruebas del extractor)
& $mysql --default-character-set=utf8mb4 -u root preverix < database\fixtures\dia4_fuentes_extractor.sql

# 7. Biblioteca DEMO (opcional; para pantalla de demostraciones)
& $mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261209_biblioteca_demo.sql
```

> **Advertencia:** no repitas `schema.sql` ni `seed.sql` sobre una base con datos porque el seed usa IDs explícitos. En bases existentes, aplica solo las migraciones que aún no hayas ejecutado.

> **Migración MCP opcional:** `database/migrations/20261208_dia4_usuario_mcp_solo_lectura.sql` crea la cuenta `preverix_mcp_ro`. Ejecútala solo como administrador MySQL; sustituye el marcador de contraseña en una copia local no versionada.

---

## Configuración privada

```powershell
# 1. Credenciales PHP (conexión PDO)
Copy-Item app\config\config.example.php app\config\config.php
notepad app\config\config.php   # Editar con tu usuario/contraseña MySQL

# 2. Variables de entorno (Gemini, MCP, n8n)
Copy-Item .env.example .env
notepad .env                    # Editar con tus valores reales
```

`app/config/config.php` y `.env` están excluidos de Git por `.gitignore`. **No los subas al repositorio.** Solo `.env.example` y `app/config/config.example.php` están versionados, con valores ilustrativos.

### Variables principales de `.env`

| Variable | Descripción | Obligatoria |
|---|---|---|
| `DB_HOST` | Host MySQL (default: localhost) | Sí |
| `DB_PORT` | Puerto MySQL (default: 3306) | Sí |
| `DB_NAME` | Nombre de la base (default: preverix) | Sí |
| `DB_USER` | Usuario MySQL de la aplicación | Sí |
| `DB_PASS` | Contraseña del usuario MySQL | Sí |
| `GEMINI_API_KEY` | Clave API de Google AI Studio | Para extractor y estratega |
| `GEMINI_MODEL` | Modelo Gemini (default: gemini-2.5-flash) | Recomendada |
| `MCP_DB_USER` | Usuario MySQL de solo lectura (`preverix_mcp_ro`) | Para MCP/Estratega |
| `MCP_DB_PASS` | Contraseña del usuario MCP | Para MCP/Estratega |
| `PREVERIX_N8N_API_TOKEN` | Token Bearer para autenticar endpoints n8n (mínimo 32 caracteres) | Para n8n |
| `APP_ENV` | `local` o `production` | Sí; `production` rechaza conexiones root |

---

## Configuración de Gemini

1. Obtén una clave en [Google AI Studio](https://aistudio.google.com/app/apikey).
2. Escríbela en `GEMINI_API_KEY` de tu `.env` local.
3. No la incluyas en código, capturas ni conversaciones.
4. Si la clave está ausente o es un marcador, el extractor y el estratega fallan con un mensaje genérico sin revelar la clave. No se guardan datos inválidos.

---

## Ejecución de PHP (XAMPP)

1. Inicia Apache y MySQL desde el panel XAMPP.
2. Verifica que el alias `/preverix-equipoN/app/public` apunte a `C:\preverix-equipoN\app\public` en `httpd-vhosts.conf` (ver `docs/bitacora-dia4.md` §"Conexión del checkout a XAMPP").
3. Abre en el navegador:

```
http://localhost/preverix-equipoN/app/public/index.php
```

La pantalla de inicio es el Dashboard. El menú lateral da acceso a todas las pantallas.

---

## Configuración MCP

```powershell
# 1. Crear entorno virtual Python
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r mcp\requirements.txt

# 2. Crear usuario MySQL (solo ejecutar una vez como administrador):
#    Ver mcp/README.md para el SQL exacto de creación de cuenta.
#    Sustituir el marcador de contraseña en una copia local; no guardar con la clave real.

# 3. Configurar en .env:
#    MCP_DB_USER=preverix_mcp_ro
#    MCP_DB_PASS=tu_clave_local

# 4. Verificar que .vscode/mcp.json apunta al entorno virtual correcto.
#    El servidor se inicia automáticamente cuando VS Code activa el MCP.
```

Tras configurar, verifica las cuatro herramientas disponibles: `buscar_cargos`, `ver_afirmaciones`, `ver_vacios`, `ver_expediente`. Cada herramienta comprueba `SHOW GRANTS` antes de conectar; rechaza cuentas que no sean exactamente `preverix_mcp_ro` con `USAGE` global y `SELECT` sobre `preverix.*`.

---

## Importación de n8n

1. Abre tu instancia n8n (`http://localhost:5678` o en nube).
2. Ve a **Workflows → Import from file** e importa `n8n/flujo_auditoria.json`.
3. En n8n, configura las credenciales:
   - **HTTP Header Auth** con el mismo valor de `PREVERIX_N8N_API_TOKEN` de tu `.env`.
   - **Google Gemini API** con tu clave personal.
4. Actualiza las URLs de los nodos para que apunten a tu XAMPP o hosting (no uses `localhost` desde una instancia n8n en nube).
5. Aplica la migración `database/migrations/20261209_dia5_informes_auditoria.sql` antes de activar el flujo.

> **Nota:** el archivo `n8n/flujo_auditoria.json` es una plantilla de 5 nodos sin credenciales ni tokens. No subas al repositorio una exportación con valores reales.

---

## Ejecución de PHPUnit

```powershell
# Ejecutar todas las pruebas
& 'C:\xampp\php\php.exe' '.\tools\phpunit.phar' --configuration '.\phpunit.xml' --testdox

# Ejecutar solo las tres clases principales
& 'C:\xampp\php\php.exe' '.\tools\phpunit.phar' --filter 'VerificadorTest|AuditorTest|PlanR01Test' --testdox
```

**Resultado esperado (suite completa):** 29 pruebas, 149 aserciones, 0 errores, 0 fallos — OK.

> Las pruebas usan SQLite en memoria y fixtures fijos. No requieren MySQL real, Gemini ni n8n activos. No acreditan pruebas de integración end-to-end (E1-E5, A1-A5).

**Pruebas Python MCP:**

```powershell
.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"
# Resultado esperado: 14 pruebas, OK
```

---

## Ejemplos DEMO

La pantalla **Biblioteca DEMO** (`?p=biblioteca-demo`) reúne los escenarios V1-V5, E1-E5 y A1-A5 del reto académico.

**Requisito previo:** aplicar `database/migrations/20261209_biblioteca_demo.sql` una sola vez.

**Acceso:**
```
http://localhost/preverix-equipoN/app/public/index.php?p=biblioteca-demo
```

Los datos DEMO usan personas ficticias `DEMO-P01` a `DEMO-P08`, fuentes `DEMO-F-A`/`DEMO-F-B`/`DEMO-F-C` y el cargo simulado `DEMO-Cargo Ficticio de Prueba`. Ningún dato DEMO representa una persona, cargo ni fuente real de Minera Las Bambas.

---

## Dirección pública

**No existe actualmente.** No se completó ningún despliegue en hosting externo.

Ver `docs/despliegue.md` para la evaluación de InfinityFree gratuito (incompatible con grants MySQL read-only requeridos) y la alternativa temporal con ngrok.

---

## Seguridad y gobernanza

**Seguridad:**

- Las credenciales viven exclusivamente en `.env` y `app/config/config.php`, ambos excluidos de Git por `.gitignore`.
- `.htaccess` en la raíz deniega acceso HTTP a `.env*` si Apache sirve la raíz por error.
- `app/src/conexion.php` rechaza conexiones root cuando `APP_ENV=production`.
- P4 (afirmaciones) usa token CSRF de sesión validado con `hash_equals()`.
- El servidor MCP verifica `SHOW GRANTS` antes de cada conexión; rechaza permisos distintos a `USAGE` + `SELECT`.
- Ver auditoría completa en [`docs/seguridad.md`](docs/seguridad.md) (revisiones S1-S6).

**Revisiones de seguridad pendientes:** S4 (mínimo privilegio en conexión de aplicación), S5 (ataques ATQ-1..5), configuración de logs en producción.

**Gobernanza:**

`docs/gobernanza.md` es un documento personal del estudiante y no ha sido creado en este repositorio. Pendiente de elaboración por el estudiante.

---

## Enlace al acta de aceptación

[`docs/acta-aceptacion.md`](docs/acta-aceptacion.md) — **PENDIENTE** de elaboración por el estudiante.

No existe en el repositorio una aceptación humana persistida del plan R01. La vista del reporte muestra la sección de aceptación vacía de forma explícita.

---

## Documentos de especificación

| Documento | Ruta |
|---|---|
| Requisitos EARS (R-01 a R-16) | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño C4 / ER / contratos IA | [design.md](.kiro/specs/preverix-pmv/design.md) |
| Plan de tareas T-01 a T-16 | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| Reglas del producto | [product.md](.kiro/steering/product.md) |
| Reglas PREVERIX e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) |
| Tecnología obligatoria | [tech.md](.kiro/steering/tech.md) |
| Documento base Día 1 | [D0.pdf](docs/D0.pdf) |
| Trazabilidad D0 → requisitos | [validacion.md](docs/validacion.md) |
| ADR-001: fuente obligatoria | [ADR-001](docs/adr/ADR-001-fuente-obligatoria.md) |
| ADR-002: historial de versiones | [ADR-002](docs/adr/ADR-002-historial.md) |
| Guía pruebas V1-V5 | [guia-pruebas-dia3.md](docs/guia-pruebas-dia3.md) |
| Bitácora Día 3 | [bitacora-dia3.md](docs/bitacora-dia3.md) |
| Bitácora Día 4 | [bitacora-dia4.md](docs/bitacora-dia4.md) |
| Bitácora Día 5 | [bitacora-dia5.md](docs/bitacora-dia5.md) |
| Bitácora Día 6 | [bitacora-dia6.md](docs/bitacora-dia6.md) |
| Pruebas Día 4 (E1-E5) | [pruebas-dia4.md](docs/pruebas-dia4.md) |
| Pruebas Día 5 (A1-A5) | [pruebas-dia5.md](docs/pruebas-dia5.md) |
| Matriz de cierre Día 6 | [pruebas-dia6.md](docs/pruebas-dia6.md) |
| Auditoría de seguridad S1-S6 | [seguridad.md](docs/seguridad.md) |
| Preparación de despliegue | [despliegue.md](docs/despliegue.md) |
| Guion video Día 4 | [guia-video-dia4.md](docs/guia-video-dia4.md) |
| Guion exposición Día 5 | [guion-exposicion-dia5.md](docs/guion-exposicion-dia5.md) |

---

## Invariantes del sistema

| Invariante | Descripción | Elemento de BD / código |
|---|---|---|
| INV-1 | Afirmación sin fuente rechazada | `afirmacion.fuente_id NOT NULL` + FK; `app/src/afirmacion.php` |
| INV-2 | Título original, idioma y traducción en campos separados | `cargo.titulo_original`, `cargo.idioma`, `cargo.traduccion` |
| INV-3 | Cargo, persona y vínculo son entidades distintas; cargo sin titular permitido | `vinculo.cargo_id` NULL permitido; LEFT JOIN en directorio/detalle |
| INV-4 | Fecha de consulta obligatoria; fecha del dato opcional | `fuente.fecha_consulta NOT NULL`; ausencia → vigencia Pendiente |
| INV-5 | 7 estados de evidencia; Confirmado solo con fuente oficial del cliente | `afirmacion.evidencia ENUM`; `fuente.tipo`; dominio coincidente |
| INV-6 | Historial sin sobrescritura; versión anterior marcada histórica | `afirmacion.anterior_id UNIQUE`; transacción en P4 |
| INV-7 | MCP solo SELECT; texto externo tratado como dato no confiable | `mcp/servidor.py`; VR-6 en extractor |
| INV-8 | Persona simulada con prefijo DEMO-; sin campos de contacto personal | `persona.identificador UNIQUE`; prefijo verificado en PHP y BD |

---

## Estado de tareas

| Tarea | Descripción | Estado |
|---|---|---|
| T-01 | Esquema MySQL (9 entidades) | ✓ Listo — `database/schema.sql` |
| T-02 | Datos semilla Las Bambas + matriz 3×3 | ✓ Listo — `database/seed.sql` |
| T-03 | Pantalla P1 Ficha (R-09, R-10) | ✓ Implementada |
| T-04 | Registro de evidencias (R-02, R-06, R-07) | ✓ Fuentes/cargos/personas disponibles; edición de vínculos pendiente |
| T-05 | Guardado de afirmaciones (R-01) | ✓ Implementado en P4 |
| T-06 | Versiones de afirmaciones (R-16) | ✓ Implementado con transacción en P4 |
| T-07 | Directorio (R-04, R-11) | ✓ Implementado en P2 |
| T-08 | Búsqueda con declaración de vacío (R-03) | ✓ Implementado en P2 |
| T-09 | Integración Gemini extractor (R-12) | ✓ Código implementado; E1-E4 bloqueadas por falta de clave local |
| T-10 | Blindaje extractor (R-13) | ✓ VR-1..VR-8 implementados y con pruebas; ATQ-1..5 pendientes |
| T-11 | MCP Python solo lectura | ✓ 4 herramientas implementadas; conexión real bloqueada por MCP_DB_PASS |
| T-12 | Auditor de vacíos (R-14) | ✓ Auditor determinista PHP/MySQL; endpoint JSON; n8n pendiente |
| T-13 | Detección de contradicciones (R-05) | Parcial — vista SQL disponible; automatización pendiente |
| T-14 | Estratega PHP + Gemini Function Calling (R-15) | ✓ Código implementado; prompts/estratega_v1.md y clave locales pendientes |
| T-15 | Exportar PDF con FPDF (R-08) | Pendiente — solo window.print() disponible |
| T-16 | Pruebas de los 16 requisitos y 8 invariantes | Parcial — suites PHPUnit pasan; pruebas end-to-end E1-E5/A1-A5 pendientes |

---

## Documentos pendientes de completar manualmente

Los siguientes documentos **no deben ser creados por el agente** porque requieren elaboración personal del estudiante o resultados de ejecución real:

| Documento | Motivo |
|---|---|
| `docs/gobernanza.md` | Reflexión personal del estudiante; no crear ni reemplazar con contenido generado |
| `docs/acta-aceptacion.md` | Requiere aceptación humana real del plan R01 |
| `prompts/estratega_v1.md` | El estudiante debe redactar el prompt del agente estratega |
| `tests/ataques/ATQ-1.txt` a `ATQ-5.txt` | Requieren textos de ataque reales (ATQ-1/2 de la docente; ATQ-3/4/5 del estudiante) |
| F1-F5 | Pruebas académicas específicas del reto; pendientes de definición y ejecución |
| `docs/reporte-r01.pdf` | Requiere un plan R01 aceptado y la integración real de FPDF o impresión PDF verificada |

---

## Acerca de la interfaz

La aplicación usa el router PHP en `app/public/index.php` con un menú lateral responsive. Las pantallas principales son:

| Pantalla | Ruta | Función |
|---|---|---|
| Dashboard | `?p=dashboard` | Conteos desde MySQL; estado del proyecto |
| Ficha | `?p=ficha` | Crear/editar el expediente único |
| Directorio | `?p=directorio` | Cargos y personas con filtros y evidencia |
| Evidencias | `?p=evidencias` | Registrar fuentes, cargos, personas, vínculos |
| Extractor | `?p=extractor` | Extracción con Gemini + revisión humana |
| Verificador | `?p=verificador` | Estado de las reglas VR-1..VR-8 |
| Auditor | `?p=auditor` | Matriz 3×3 con estados de vacíos |
| Mapa | `?p=mapa` | Mapa interactivo de la matriz |
| Estratega | `?p=estratega` | Chat R01 con Gemini + Function Calling |
| Plan R01 | `?p=plan-r01` | Vista del plan generado |
| Reporte | `?p=reporte-r01` | Reporte HTML (window.print() para PDF) |
| Automatización | `?p=automatizacion` | Historial de informes n8n |
| Biblioteca DEMO | `?p=biblioteca-demo` | Escenarios V1-V5, E1-E5, A1-A5 |

PREVERIX es una plataforma académica independiente. No está afiliada a Minera Las Bambas S.A.

---

**Estado:** documentación de los Días 1-6 completa. Ver `docs/bitacora-dia6.md` §PROMPT 40 para el inventario final de pendientes.