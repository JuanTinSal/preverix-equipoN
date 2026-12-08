# PREVERIX — Equipo N

**Integrante:** Tinco Salcedo Juan Pedro  
**Universidad:** Universidad Nacional de Canete  
**Carrera:** Ingenieria de Sistemas · VI ciclo  
**Curso:** Inteligencia Artificial  
**Docente:** Dra. Amanda Duran Carhuamaca  

> PREVERIX ayuda al encargado de ventas del proveedor FRP/PRFV a conocer Minera Las Bambas,
> identificar un cargo o canal pertinente y avanzar hacia la primera RFQ oficial.

## Interfaz empresarial

La aplicación conserva el router PHP y MySQL existentes, con una interfaz
responsive en CSS/JavaScript nativo. El dashboard muestra conteos consultados en
MySQL y una ilustración SVG conceptual (no es una fotografía ni representa una
operación verificada). El directorio conserva filtros/evidencia e incorpora
tarjetas, tabla y búsqueda inmediata sobre los resultados cargados.

El menú agrupa la ficha del expediente, organización, directorio, fuentes,
historial, Extractor IA, verificador, descartes, estado MCP y demostraciones. El
modo claro/oscuro y el plegado del menú se guardan en el navegador. Los datos
DEMO siguen etiquetados como simulados. PREVERIX es una plataforma académica
independiente y no está afiliada a Minera Las Bambas.

Para abrir el dashboard del checkout existente con XAMPP:

```text
http://localhost/preverix-equipoN/app/public/index.php
```

El alias/vhost de XAMPP debe apuntar a `C:\preverix-equipoN\app\public`. En el
entorno de desarrollo se detectó una carpeta anterior en
`C:\xampp\htdocs\preverix-equipoN`; esa copia no sirve los cambios de este
checkout. No se sobrescribió ni sincronizó para evitar duplicar o perder cambios.

La pantalla **Estado del servidor MCP** solo puede indicar si existen archivos de
configuración en el checkout; un proceso MCP `stdio` y sus permisos no son
observables desde PHP en el navegador. La ejecución real de Gemini, las pruebas
E1–E5, `SHOW GRANTS` y la denegación de escritura requieren las credenciales
locales y deben registrarse como resultados reales en `docs/pruebas-dia4.md`.

---

## Estructura del repositorio

```
preverix-equipoN/
├── .kiro/
│   ├── specs/preverix-pmv/
│   │   ├── requirements.md   # 16 requisitos (R-01 a R-16)
│   │   ├── design.md         # C4, ER 9 entidades, contratos IA, pantallas
│   │   └── tasks.md          # T-01 a T-16 con dependencias
│   └── steering/
│       ├── product.md
│       ├── reglas-preverix.md
│       ├── structure.md
│       └── tech.md
├── app/
│   ├── directorio.php      # Acceso directo a P2 usando el router compartido
│   ├── detalle.php         # Acceso directo a P3 usando el router compartido
│   ├── afirmacion.php      # Acceso directo a P4 para registrar/corregir
│   ├── src/
│   │   ├── afirmacion.php  # Validación y transacciones de P4
│   │   └── detalle.php     # Consultas PDO y reglas INV-2 a INV-8 de P3
│   ├── config/
│   │   ├── db.php            # Conexion PDO a MySQL
│   │   └── gemini.php        # Cliente Gemini API
│   ├── mcp/
│   │   ├── mcp.py            # MCP Python solo lectura (INV-7, T-11)
│   │   ├── requirements.txt
│   │   └── README.md
│   ├── public/
│   │   ├── index.php         # Punto de entrada y router
│   │   └── assets/
│   │       └── estilos.css   # Estilos PREVERIX sin frameworks
│   └── views/
│       ├── ficha.php         # Crear/editar expediente (R-09, R-10)
│       ├── evidencias.php    # Fuentes, cargos, personas, vinculos
│       ├── directorio.php    # Tabla de cargos con busqueda (R-03, R-11)
│       ├── detalle.php       # Detalle de sujetos, evidencia y versiones (P3)
│       ├── afirmacion.php    # Registro/correccion transaccional (P4)
│       ├── pruebas-dia3.php  # Guía dinámica V1-V5 desde MySQL
│       ├── extractor.php     # Extraccion con Gemini + revision humana (R-12, R-13)
│       ├── auditor.php       # Matriz 3x3 y conflictos (R-05, R-14)
│       └── estratega.php     # Plan R01 y exportacion PDF (R-08, R-15)
├── database/
│   ├── schema.sql            # 9 entidades, invariantes INV-1 a INV-8 (T-01)
│   ├── schema_dia3_patch.sql # Columnas adicionales idempotentes del Día 3
│   ├── seed.sql              # Org. Las Bambas + matriz 3x3 con prioridades (T-02)
│   ├── migrations/           # Migraciones aditivas del Día 4
│   ├── fixtures/             # Fuentes de prueba DEMO, texto literal
│   └── README.md
├── docs/
│   ├── D0.pdf                # Documento base del proyecto (Dia 1)
│   ├── guia-pruebas-dia3.md  # Instrucciones V1-V5 para la demostracion
│   ├── bitacora-dia3.md      # Diagnostico y estado verificado
│   ├── pruebas-dia4.md       # Validaciones del MCP de solo lectura
│   ├── bitacora-dia4.md      # Diagnóstico y actividad del Día 4
│   ├── guia-video-dia4.md    # Guion cronometrado para el video de cuatro minutos
│   ├── validacion.md         # 5 correcciones comprobadas, trazabilidad
│   └── adr/
│       ├── ADR-001-fuente-obligatoria.md
│       └── ADR-002-historial.md
├── mcp/
│   ├── servidor.py           # Servidor MCP Python de solo lectura (Día 4)
│   ├── requirements.txt
│   └── README.md
├── prompts/
│   └── extractor_v1.md       # Reservado para el prompt evaluado del estudiante
├── .vscode/
│   └── mcp.json              # Configuración MCP de VS Code
├── .env.example              # Plantilla de variables de entorno
├── tests/
│   ├── afirmacion_test.php   # Pruebas P4/V1/V4 con SQLite en memoria
│   ├── extractor_test.php    # Pruebas deterministas VR-1..VR-8
│   └── test_mcp_servidor.py  # Pruebas del servidor MCP
├── .gitignore
└── README.md
```

---

## Inicio rápido en Windows (XAMPP)

### 1. Clonar y configurar entorno

```powershell
git clone https://github.com/JuanTinSal/preverix-equipoN.git
cd preverix-equipoN
if (!(Test-Path app\config\config.php)) { Copy-Item app\config\config.example.php app\config\config.php }
```

Completa `app\config\config.php` con la conexión local de PHP. No sobrescribas un
archivo privado existente.

### 2. Preparar MySQL

```powershell
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_extractor.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261207_dia4_propuestas_extractor.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\migrations\20261208_dia4_verificador_determinista.sql"
& $env:ComSpec /c "mysql --default-character-set=utf8mb4 -u root preverix < database\fixtures\dia4_fuentes_extractor.sql"
```

Las migraciones Día 4 se aplican una sola vez, en orden, sobre la base existente.
No vuelvas a importar `schema.sql` ni `seed.sql` en una base con datos: el seed
contiene IDs explícitos y no es idempotente. Para una instalación nueva vacía,
crea la base con `schema.sql`, aplica `schema_dia3_patch.sql`, importa el seed y
después aplica las migraciones y fixtures indicados en
[`docs/pruebas-dia4.md`](docs/pruebas-dia4.md).

### 3. Configurar Gemini localmente

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Configura `GEMINI_API_KEY` localmente y el modelo disponible en `GEMINI_MODEL`.
No compartas ni guardes `.env` en Git; `.gitignore` lo excluye. `GROQ_API_KEY` es
opcional y solo se usa como contingencia si Gemini devuelve agotamiento de cuota.
No actives la contingencia para fabricar respuestas de prueba.

### 4. Lanzar la app

Inicia Apache y MySQL en XAMPP y configura el virtual host/alias para que
`app\public\` apunte a **este checkout**. No copies el proyecto a una segunda
carpeta para ejecutar pruebas. Si el alias local está configurado, abre
`http://localhost/preverix-equipoN/app/public/index.php?p=extractor`.

Desde la raíz, las comprobaciones locales de PHP son:

```powershell
php -l app\config\gemini.php
php -l app\src\extractor.php
php -l app\views\extractor.php
php tests\extractor_test.php
php tests\afirmacion_test.php
```

La sección **Pruebas Día 3** del menú consulta ejemplos actuales de MySQL para V1-V5
y enlaza a P2, P3 y P4. Las instrucciones clic a clic y el SQL deliberadamente
rechazado de V1 están en [`docs/guia-pruebas-dia3.md`](docs/guia-pruebas-dia3.md).
La página auxiliar no ejecuta ni marca las pruebas como aprobadas.

### 5. Instalar el servidor MCP de Python

```powershell
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r mcp\requirements.txt
.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"
```

Como administrador MySQL, crea la cuenta exclusiva `preverix_mcp_ro` con el SQL
plantilla de [`mcp/README.md`](mcp/README.md). Sustituye el marcador de contraseña
solo en el cliente local, nunca en el archivo guardado. Configura esa cuenta y
clave en `MCP_DB_USER` y `MCP_DB_PASS` del `.env`. Comprueba como ese usuario
`SHOW GRANTS FOR CURRENT_USER()`; el servidor MCP no se ejecuta con `root`.

Abre este checkout en VS Code. [`.vscode/mcp.json`](.vscode/mcp.json) inicia
FastMCP por `stdio` y expone únicamente `buscar_cargos` y `ver_afirmaciones`.
Tras confirmar los permisos, prueba ambas herramientas y el INSERT de denegación
siguiendo `mcp/README.md`.

### 6. Reproducir la auditoría Día 4

Ejecuta E1–E4 desde **Extractor IA**, con cada fuente DEMO exacta y la clave
Gemini configurada. Ejecuta E5 desde el chat MCP de VS Code y verifica grants y
denegación de escritura. Registra JSON, cantidades, descartes, reglas y evidencia
en [`docs/pruebas-dia4.md`](docs/pruebas-dia4.md). No reemplaces una ejecución
bloqueada por salidas de pruebas unitarias. Consulta
[`docs/bitacora-dia4.md`](docs/bitacora-dia4.md) y la
[`guía del video de cuatro minutos`](docs/guia-video-dia4.md).

---

## Stack tecnologico

| Capa | Tecnologia |
|---|---|
| Backend | PHP 8+ sin frameworks |
| Base de datos | MySQL 8 sobre XAMPP |
| Frontend | HTML5 / CSS3 / JavaScript puro |
| IA | Gemini API con JSON estructurado |
| MCP | Python 3 (solo SELECT) |
| Orquestacion | n8n |
| Reportes PDF | FPDF (T-15) |
| Versiones | Git + GitHub |

---

## Plan de implementacion

Las tareas T-01 a T-16 estan definidas en [tasks.md](.kiro/specs/preverix-pmv/tasks.md).  
Las tareas T-03 a T-10 corresponden a las pantallas ya estructuradas en `app/views/`.  
Las tareas T-11 a T-15 completan MCP, n8n, auditoria, estrategia y PDF.

| Tarea | Descripcion | Estado |
|---|---|---|
| T-01 | Esquema MySQL (9 entidades) | Listo en `database/schema.sql` |
| T-02 | Datos semilla Las Bambas + matriz | Listo en `database/seed.sql` |
| T-03 | Pantalla Ficha (R-09, R-10) | Implementada; usa el esquema real |
| T-04 | Registro de evidencias (R-02, R-06, R-07) | Fuentes/cargos/personas disponibles; edición de vínculos pendiente |
| T-05 | Guardado de afirmaciones (R-01) | Implementado en P4 con fuente requerida |
| T-06 | Versiones de afirmaciones (R-16) | Implementado en P4 con transacción |
| T-07 | Directorio (R-04, R-11) | Implementado en P2 |
| T-08 | Busqueda con declaracion de vacio (R-03) | Implementado en P2 |
| T-09 | Integración Gemini extractor (R-12) | Implementada; E1-E4 end-to-end pendientes por falta de claves locales |
| T-10 | Blindaje extractor (R-13) | Verificador VR-1..VR-8 implementado; pruebas automatizadas aprobadas, auditoría E1-E4 bloqueada |
| T-11 | MCP Python solo lectura | Dos herramientas y configuración VS Code implementadas; grants y prueba MySQL pendientes de cuenta local |
| T-12 | Auditor via n8n + MCP (R-14) | Vista SQL disponible; integración n8n/MCP pendiente |
| T-13 | Deteccion de contradicciones (R-05) | Vista SQL disponible; automatización pendiente |
| T-14 | Estratega via n8n + MCP (R-15) | Registro manual disponible; integración automática pendiente |
| T-15 | Exportar PDF con FPDF (R-08) | Pendiente |
| T-16 | Pruebas de los 16 requisitos y 8 invariantes | Pendiente |

---

## Documentos de especificacion

- [requirements.md](.kiro/specs/preverix-pmv/requirements.md) — 16 requisitos EARS
- [design.md](.kiro/specs/preverix-pmv/design.md) — C4, ER, contratos IA, pantallas
- [tasks.md](.kiro/specs/preverix-pmv/tasks.md) — Plan de implementacion T-01 a T-16
- [product.md](.kiro/steering/product.md)
- [reglas-preverix.md](.kiro/steering/reglas-preverix.md)
- [structure.md](.kiro/steering/structure.md)
- [tech.md](.kiro/steering/tech.md)
- [D0.pdf](docs/D0.pdf) — Documento base Dia 1
- [ADR-001-fuente-obligatoria.md](docs/adr/ADR-001-fuente-obligatoria.md)
- [ADR-002-historial.md](docs/adr/ADR-002-historial.md)
- [validacion.md](docs/validacion.md) — 5 correcciones comprobadas
- [guia-pruebas-dia3.md](docs/guia-pruebas-dia3.md) — guía funcional V1-V5
- [bitacora-dia3.md](docs/bitacora-dia3.md) — diagnóstico MySQL y cambios Día 3
- [pruebas-dia4.md](docs/pruebas-dia4.md) — validaciones del MCP de solo lectura
- [bitacora-dia4.md](docs/bitacora-dia4.md) — diagnóstico y trabajo Día 4
- [guia-video-dia4.md](docs/guia-video-dia4.md) — grabación exacta del video Día 4

---

## Invariantes del sistema

| Invariante | Descripcion | Elemento |
|---|---|---|
| INV-1 | Afirmacion sin fuente rechazada | `afirmacion.fuente_id NOT NULL` |
| INV-2 | Cargo separado de persona; titulo original + area | `cargo.titulo_original`, `area` |
| INV-3 | Cargo no es persona; vinculo opcional | `vinculo.cargo_id` NULL permitido |
| INV-4 | Dos fechas: consulta y dato | `fuente.fecha_consulta NOT NULL` |
| INV-5 | 7 estados de evidencia; Confirmado solo con fuente oficial | `fuente.tipo` = oficial del cliente |
| INV-6 | Historial sin sobrescritura; anterior_id UNIQUE | `afirmacion.anterior_id UNIQUE` |
| INV-7 | MCP solo SELECT; texto como dato no confiable | `app/mcp/mcp.py` |
| INV-8 | Simulada exige DEMO- y nombre ficticio | `persona.identificador UNIQUE` |

---

**Estado:** P1-P4 y la guía V1-V5 están implementadas. Las automatizaciones n8n/MCP,
el vínculo persona-cargo y la exportación PDF permanecen pendientes. Ver
[`docs/bitacora-dia3.md`](docs/bitacora-dia3.md) para el alcance validado y límites.