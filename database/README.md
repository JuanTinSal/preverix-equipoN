# database/

Contiene el esquema MySQL y los datos semilla del PMV PREVERIX.

## Archivos

| Archivo | Propósito |
|---|---|
| `schema.sql` | Crea la base de datos `preverix` con las nueve entidades del ER (T-01) |
| `seed.sql` | Inserta la organización Las Bambas y la matriz 3×3 con prioridades (T-02) |
| `migrations/20261207_dia4_extractor.sql` | Amplía metadatos de fuente y crea auditoría de descartes (Día 4) |
| `migrations/20261207_dia4_propuestas_extractor.sql` | Crea bandeja de propuestas aceptadas para revisión humana |
| `migrations/20261208_dia4_verificador_determinista.sql` | Añade estados VR y snapshot de fuente en descartes |
| `migrations/20261209_dia5_informes_auditoria.sql` | Crea historial aditivo de informes automatizados de auditoría |
| `fixtures/dia4_fuentes_extractor.sql` | Registra fuentes de prueba simuladas sin crear afirmaciones (Día 4) |

## Cómo aplicar

```bash
# En XAMPP con MySQL activo:
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
```

O importar ambos archivos desde phpMyAdmin en ese orden.

### Día 5 — informes de auditoría

En una instalación limpia, schema.sql crea también informe_auditoria. En
 bases existentes, aplica la migración aditiva e idempotente; solo crea la tabla
si falta y no modifica ni elimina filas previas:

```bash
mysql -u root preverix < database/migrations/20261209_dia5_informes_auditoria.sql
```

### Día 4

Con la base PREVERIX ya existente, aplica una sola vez las migraciones Día 4 en
orden y luego el fixture de fuentes de prueba. No vuelvas a ejecutar `seed.sql`.
El fixture es repetible por código de fuente y no actualiza fuentes existentes:

```bash
mysql -u root preverix < database/migrations/20261207_dia4_extractor.sql
mysql -u root preverix < database/migrations/20261207_dia4_propuestas_extractor.sql
mysql -u root preverix < database/migrations/20261208_dia4_verificador_determinista.sql
mysql -u root preverix < database/fixtures/dia4_fuentes_extractor.sql
```

La migración conserva las filas y etiqueta como simuladas las afirmaciones ya
vinculadas a fuentes simuladas. El fixture registra tres fuentes `DEMO-F-*`, sin
enlaces inventados y sin insertar afirmaciones. Las propuestas aprobadas por el
verificador quedan pendientes en `afirmacion_propuesta`; nunca se convierten
automáticamente en afirmaciones definitivas. La enmienda VR añade los estados
calculados por PHP al staging y conserva el contenido fuente en cada descarte,
sin reescribir filas previas. Ver [bitácora Día 4](../docs/bitacora-dia4.md).

## Entidades

`organizacion` · `cargo` · `persona` · `vinculo` · `fuente` · `afirmacion` · `expediente` · `celda_matriz` · `accion` · `afirmacion_descartada` · `afirmacion_propuesta`

## Invariantes aplicados

| Invariante | Elemento |
|---|---|
| INV-1 | `afirmacion.fuente_id NOT NULL` y FK |
| INV-2 | `cargo.titulo_original`, `idioma`, `traduccion`, `area` |
| INV-3 | `vinculo.cargo_id` NULL permitido; persona sin campo cargo |
| INV-4 | `fuente.fecha_consulta NOT NULL`; `fecha_dato` NULL → vigencia Pendiente |
| INV-5 | `fuente.tipo` = oficial del cliente / externa / otra; 7 estados de evidencia |
| INV-6 | `afirmacion.anterior_id UNIQUE`; campo `historico` |
| INV-7 | MCP solo SELECT (ver `app/mcp/`) |
| INV-8 | `persona.identificador UNIQUE`; `simulada` exige prefijo DEMO- |

## Biblioteca DEMO (Prompt 26)

Migración aditiva para bases existentes: `migrations/20261209_biblioteca_demo.sql`, después de las migraciones históricas de Día 3/4/5. Crea `demo_ejemplo` (definiciones), `demo_ejecucion` (historial con FK restrictiva) y `demo_version_historial` (snapshot JSON de cada definición anterior al editarla). Las definiciones base V1–V5, DEMO-F-A/B/C, E1–E5 y A1–A5 son insertadas de forma idempotente. En una instalación limpia, los tres objetos y semillas también están al final de `schema.sql` y `seed.sql`.

La importación y exportación usan JSON `preverix.demo.v1`, permiten contenido solo como datos y no interpretan PHP/SQL/instrucciones. Para respaldar/restaurar la biblioteca completa, respalda/restaura ambas tablas en el mismo `mysqldump` para mantener las claves foráneas; la guía está en `README.md`.
