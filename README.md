# PREVERIX — Equipo N

**Integrante:** Tinco Salcedo Juan Pedro  
**Universidad:** Universidad Nacional de Canete  
**Carrera:** Ingenieria de Sistemas · VI ciclo  
**Curso:** Inteligencia Artificial  
**Docente:** Dra. Amanda Duran Carhuamaca  

> PREVERIX ayuda al encargado de ventas del proveedor FRP/PRFV a conocer Minera Las Bambas,
> identificar un cargo o canal pertinente y avanzar hacia la primera RFQ oficial.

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
│   │   └── css/
│   │       └── main.css      # Estilos base sin frameworks
│   └── views/
│       ├── ficha.php         # Crear/editar expediente (R-09, R-10)
│       ├── evidencias.php    # Fuentes, cargos, personas, vinculos
│       ├── directorio.php    # Tabla de cargos con busqueda (R-03, R-11)
│       ├── detalle.php       # Detalle de sujetos, evidencia y versiones (P3)
│       ├── afirmacion.php    # Registro/correccion transaccional (P4)
│       ├── extractor.php     # Extraccion con Gemini + revision humana (R-12, R-13)
│       ├── auditor.php       # Matriz 3x3 y conflictos (R-05, R-14)
│       └── estratega.php     # Plan R01 y exportacion PDF (R-08, R-15)
├── database/
│   ├── schema.sql            # 9 entidades, invariantes INV-1 a INV-8 (T-01)
│   ├── seed.sql              # Org. Las Bambas + matriz 3x3 con prioridades (T-02)
│   └── README.md
├── docs/
│   ├── D0.pdf                # Documento base del proyecto (Dia 1)
│   ├── validacion.md         # 5 correcciones comprobadas, trazabilidad
│   └── adr/
│       ├── ADR-001-fuente-obligatoria.md
│       └── ADR-002-historial.md
├── .env.example              # Plantilla de variables de entorno
├── .gitignore
└── README.md
```

---

## Inicio rapido (XAMPP)

### 1. Clonar y configurar entorno

```bash
git clone https://github.com/TU_USUARIO/preverix-equipoN.git
cd preverix-equipoN
cp .env.example .env
# Edita .env con tu clave Gemini y datos de MySQL
```

### 2. Crear la base de datos

```bash
mysql -u root < database/schema.sql
mysql -u root < database/schema_dia3_patch.sql
mysql -u root < database/seed.sql
```

### 3. Crear usuario MySQL restringido para el MCP

```sql
CREATE USER 'preverix_readonly'@'localhost' IDENTIFIED BY 'tu_clave';
GRANT SELECT ON preverix.* TO 'preverix_readonly'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Lanzar la app

Coloca la carpeta `app/public/` como raiz del virtual host de XAMPP  
o accede directamente a `http://localhost/preverix-equipoN/app/public/`.

P2 Directorio: abre `index.php?p=directorio` desde la app. Para demostrar
V3, verifica el cargo ID 1 (sin titular); para V5, abre la pestana Personas y
verifica DEMO-P07 o DEMO-P08 (sin cargo conocido). Tambien existe
`app/directorio.php` como acceso directo al mismo router.

P3 Detalle: selecciona un cargo o una persona desde P2. Para V2, abre el
cargo ID 1 o 2: el titulo original en ingles, el idioma y la traduccion al
espanol se muestran en campos independientes. El acceso directo es
`app/detalle.php?tipo=cargo&id=1`.

P4 Afirmaciones: desde P3 elige “Nueva afirmación” o “Corregir”, o abre
`app/afirmacion.php`. Para V1 intenta guardar sin fuente: se rechaza y no se
inserta ninguna fila. Para V4 usa una fuente sin fecha del dato (por ejemplo,
una fuente con fecha_dato NULL) y selecciona Vigente: se guarda como Pendiente.
Ejecuta `php tests/afirmacion_test.php` para probar V1, V4, simulación,
versionado y rollback.

### 5. MCP Python (opcional, para T-11)

```bash
cd app/mcp
pip install -r requirements.txt
echo '{"tabla":"celda_matriz"}' | python mcp.py
```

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
| T-03 | Pantalla Ficha (R-09, R-10) | Estructura base en `views/ficha.php` |
| T-04 | Registro de evidencias (R-02, R-06, R-07) | Estructura base en `views/evidencias.php` |
| T-05 | Guardado de afirmaciones (R-01) | Implementado en `views/extractor.php` |
| T-06 | Versiones de afirmaciones (R-16) | Pendiente |
| T-07 | Directorio (R-04, R-11) | Estructura base en `views/directorio.php` |
| T-08 | Busqueda con declaracion de vacio (R-03) | Estructura base en `views/directorio.php` |
| T-09 | Integracion Gemini extractor (R-12) | Estructura base en `views/extractor.php` |
| T-10 | Blindaje extractor (R-13) | Estructura base en `views/extractor.php` |
| T-11 | MCP Python solo lectura | Estructura base en `app/mcp/mcp.py` |
| T-12 | Auditor via n8n + MCP (R-14) | Estructura base en `views/auditor.php` |
| T-13 | Deteccion de contradicciones (R-05) | Estructura base en `views/auditor.php` |
| T-14 | Estratega via n8n + MCP (R-15) | Estructura base en `views/estratega.php` |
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

**Estado:** Especificacion Dia 2 completa y verificada. Estructura base del Dia 3 lista.  
Confirmar numero de equipo antes de publicacion final.