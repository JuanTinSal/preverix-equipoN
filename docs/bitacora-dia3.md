# Bitácora Día 3 — PREVERIX

**Fecha:** 2026-12-07  
**Actividad:** Base de evidencias y datos semilla (database/seed.sql)

---

## A. Objetivos del Día 3

Generar `database/seed.sql` con los datos semilla mínimos exigidos para validar el PMV PREVERIX y los ocho invariantes del sistema, sin ejecutar operaciones destructivas sobre una base existente.

---

## B. Revisión de archivos previos

Archivos leídos antes de generar el seed:

| Archivo | Propósito |
|---|---|
| `database/schema.sql` | Esquema MySQL con 9 entidades e invariantes INV-1 a INV-8 |
| `.kiro/specs/preverix-pmv/design.md` | ER, restricciones por invariante, contratos IA, pantallas |
| `.kiro/specs/preverix-pmv/requirements.md` | 16 requisitos EARS (R-01 a R-16) |
| `.kiro/specs/preverix-pmv/tasks.md` | T-01 a T-16 con dependencias |
| `.kiro/steering/reglas-preverix.md` | Invariantes INV-1 a INV-8, estados de evidencia y vigencia |

---

## C. Diagnóstico y esquema aplicado

Se conectó a `preverix` mediante la configuración local de la aplicación y se ejecutó
`SHOW TABLES`: la base existía, pero estaba vacía (cero tablas); no había una tabla con
nombre alternativo. `database/schema.sql` ya define `celda_matriz` y las nueve entidades.
Por tanto, el error de Auditor se debía a que el esquema del Día 2 no se había cargado,
no a una consulta con nombre incorrecto.

Se aplicaron, sin DROP/TRUNCATE ni sustitución de registros:

1. `database/schema.sql` (CREATE DATABASE/TABLE IF NOT EXISTS).
2. `database/schema_dia3_patch.sql` (campos `expediente.pais`, `fuente.simulada` y
   `cargo.simulado`, con ADD COLUMN IF NOT EXISTS).
3. `database/seed.sql` solo después de comprobar que las tablas estaban vacías.

El parche ya existía en el repositorio y era idempotente. Se eliminaron los BOM UTF-8
iniciales de `schema_dia3_patch.sql` y `seed.sql`, que impedían ejecutarlos mediante PDO
sin preprocesamiento; el contenido SQL no cambió por esa normalización.

---

## D. Fuentes reales utilizadas

Verificadas por el usuario el 2026-12-07. No se inventó ningún dato.

| ID | URL | Título | Autor | Fecha consulta | Fecha dato | Dato verificado |
|---|---|---|---|---|---|---|
| 1 | https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas | Conociendo Las Bambas | Minera Las Bambas S.A. | 2026-12-07 | NULL | Ubicación: región Apurímac, Perú |
| 2 | https://www.lasbambas.com/userfiles/cms/pagina/documento/shipping-and-invoice-instructions-las-bambas-2022_1.pdf | Shipping and Invoice Instructions – Las Bambas | Minera Las Bambas S.A. | 2026-12-07 | NULL | Razón social: Minera Las Bambas S.A.; RUC: 20538428524 |
| 3 | https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores | Registro para Proveedores | Minera Las Bambas S.A. | 2026-12-07 | NULL | Formulario institucional de registro y homologación de proveedores |

**Nota de vigencia:** las tres fuentes tienen `fecha_dato = NULL` porque los documentos no publican fecha exacta del dato. Por INV-4, todas las afirmaciones respaldadas por estas fuentes tienen `vigencia = 'Pendiente'` como valor inicial.

---

## E. Estructura del seed generado

| Sección | Tabla | Filas | Notas |
|---|---|---|---|
| 1 | `organizacion` | 1 | Minera Las Bambas S.A.; RUC 20538428524 |
| 2 | `fuente` | 6 | 3 oficiales reales (IDs 1-3), 3 simuladas DEMO- (IDs 4-6) |
| 3 | `expediente` | 1 | FRP/PRFV, profundidad estándar, desde cero, PDF, Perú |
| 4 | `cargo` | 10 | 3 familias × 3 niveles + 1 DEMO-; 2 con título EN; 2 sin titular |
| 5 | `persona` | 8 | Todas DEMO-, nombres ficticios, sin contacto personal |
| 6 | `vinculo` | 8 | 6 con cargo, 2 con cargo_id NULL |
| 7 | `afirmacion` | 25 | 7 estados de evidencia + 3 vigencias cubiertos; par de versiones INV-6 |
| 8 | `celda_matriz` | 9 | Prioridades exactas del D0 §F |
| 9 | `accion` | 6 | 6 pasos R01: registro, categoría, interlocutor, presentación, evaluación, RFQ |

El seed contiene 25 afirmaciones. En la base de demostración se añadieron las versiones
26 y 27 mediante el flujo transaccional P4 para corregir dos vigencias incompatibles con
fuentes sin fecha del dato. El total local resultante es 27 y no se reemplazaron los valores
anteriores.

---

## F. Cobertura de invariantes en el seed

| INV | Mecanismo en seed | IDs clave |
|---|---|---|
| INV-1 | Todas las afirmaciones tienen `fuente_id` NOT NULL | Afirmaciones 1-25 |
| INV-2 | 2 cargos con `idioma='inglés'` y `traduccion` en español; `titulo_original` en todos | Cargos 1, 2 |
| INV-3 | Cargos 1 y 9 sin vínculo asociado; vínculos 7-8 con `cargo_id=NULL` | Cargos 1,9; vínculos 7,8 |
| INV-4 | Si la fuente no tiene fecha del dato, la nueva versión queda `Pendiente`; corregido también en los valores del seed | Afirmaciones 1-3, 18, 24 y sucesoras |
| INV-5 | Los 7 estados de evidencia presentes; `Confirmado por el cliente` solo con fuente oficial | Afirmaciones 1-3 y 27 |
| INV-6 | Cadena conservada: v1 #23 → v2 #24 → v3 #27; #23 y #24 históricas | Afirmaciones 23, 24, 27 |
| INV-7 | Arquitectónico (PHP/Python); no aplica a BD | — |
| INV-8 | 8 personas con prefijo DEMO-; 3 fuentes con prefijo DEMO-; 1 cargo simulado; sin campos correo/teléfono | Personas 1-8 |

---

## G. Afirmaciones sobre personas ficticias — regla verificada

Todas las afirmaciones cuyo `sujeto_tipo='persona'` usan exclusivamente fuentes simuladas (IDs 4, 5 o 6). Ninguna afirmación de persona ficticia usa una fuente oficial real.

| Afirmación ID | Persona | Fuente usada | Tipo fuente |
|---|---|---|---|
| 14 | DEMO-P01 | 4 (DEMO-F01) | otra (simulada) |
| 15 | DEMO-P02 | 5 (DEMO-F02) | otra (simulada) |
| 16 | DEMO-P03 | 6 (DEMO-F03) | otra (simulada) |
| 17 | DEMO-P04 | 4 (DEMO-F01) | otra (simulada) |
| 18 | DEMO-P05 | 5 (DEMO-F02) | otra (simulada) |
| 19 | DEMO-P06 | 4 (DEMO-F01) | otra (simulada) |
| 20 | DEMO-P07 | 5 (DEMO-F02) | otra (simulada) |
| 21 | DEMO-P08 | 4 (DEMO-F01) | otra (simulada) |
| 22 | DEMO-P08 | 5 (DEMO-F02) | otra (simulada) |

La afirmación #18 tenía vigencia `Vigente` a pesar de que la fuente #5 carece de fecha
del dato. P4 creó la versión #26 (`Pendiente`) y conservó #18 como histórica.

---

## H. Consultas de verificación incluidas en el seed

Todas en la Sección 10 de `database/seed.sql`. No modifican datos.

| Consulta | Resultado esperado |
|---|---|
| COUNT por las 9 tablas del seed | 1,6,1,10,8,8,25,9,6 |
| INV-1: afirmaciones sin fuente_id | 0 |
| INV-2: cargos sin titulo_original | 0 |
| INV-2: cargos en inglés con traducción | ≥ 2 |
| INV-3: cargos sin vínculo | ≥ 2 |
| INV-4: vigencia incorrecta para fuentes sin fecha_dato | 0 tras las correcciones |
| INV-5: Confirmado con fuente no oficial | 0 |
| INV-5: distribución de 7 estados | Todos presentes |
| INV-6: versión 2 sin anterior_id | 0 |
| INV-6: par/cadena histórico-vigente | IDs 23 → 24 → 27 |
| INV-8: simuladas sin DEMO- | 0 |
| Prioridades matriz D0 §F | Tabla completa 3×3 |
| R-10: expedientes duplicados por org | Resultado vacío |

---

## I. Pendientes posteriores al Día 3

| # | Pendiente | Bloquea |
|---|---|---|
| P1 | Edición de vínculos desde la pestaña correspondiente de Evidencias | No bloquea V1-V5 |
| P2 | Integración n8n/MCP en Auditor y Estratega | Automatización posterior |
| P3 | Exportación PDF (T-15) | No bloquea V1-V5 |
| P4 | Ejecutar V1-V5 manualmente y grabar la demostración | Pendiente de la sesión de demostración |

---

## J. Archivos creados o modificados en el Día 3

| Archivo | Acción | Notas |
|---|---|---|
| `database/seed.sql` | Creado / reemplazado | Seed completo; no destructivo |
| `database/schema_dia3_patch.sql` | Aplicado | Añade columnas Día 3 sin borrar datos |
| `app/views/pruebas-dia3.php` | Añadido | Guía auxiliar dinámica desde consultas PDO |
| `docs/guia-pruebas-dia3.md` | Añadido | Pasos V1-V5 y SQL de rechazo |
| `docs/bitacora-dia3.md` | Actualizado | Diagnóstico, correcciones y límites |

---

## K. Correcciones de ejecución y límites comprobados

- P1: `obtener_organizacion()` consultaba `organizacion.pais`, columna inexistente. Se
  retiró de la consulta; el país de la ficha se lee de `expediente.pais`. El inicio de
  sesión ahora ocurre antes de validar el CSRF.
- Las vistas Auditor, Estratega, Evidencias y Extractor reutilizan el PDO ya creado por el
  router, en vez de abrir una segunda conexión con otra configuración.
- V1 permite enviar el formulario con la fuente vacía para que el servidor rechace y
  explique la regla; la restricción `NOT NULL` sigue vigente en MySQL.
- Las afirmaciones #18 y #24 tenían `Vigente` con fuente sin fecha del dato. Se creó #26
  para #18 y #27 para #24 con `Pendiente`, marcando la anterior como histórica dentro de
  cada transacción P4. Las cadenas previas se conservaron.
- En el seed se corrigieron esas dos vigencias para que una carga nueva cumpla INV-4.
- La vista Evidencias aún no registra vínculos; Extractor IA necesita `GEMINI_API_KEY`;
  n8n/MCP, automatización de Estratega y PDF siguen pendientes. No se simulan respuestas.
- Entorno comprobado: PHP 8.0.30 y MariaDB 10.4.32 en XAMPP. La URL local devolvió HTTP 200
  para las pantallas revisadas después de sincronizar los archivos de la aplicación.