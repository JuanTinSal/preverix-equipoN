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

## C. Decisión: no se aplicaron enmiendas al schema sin confirmación

La sesión anterior propuso tres enmiendas de diseño (E1 `expediente.pais`, E2 `fuente.simulada`, E3 `cargo.simulado`) que no recibieron confirmación. Para no bloquear el seed, se adoptó la siguiente solución:

- El `seed.sql` asume que `expediente.pais`, `fuente.simulada` y `cargo.simulado` **ya existen** en el schema.
- Si el schema del Día 2 no incluye esos campos, el seed fallará en esas columnas. En ese caso aplicar primero `database/schema_dia3_patch.sql` (pendiente de generar tras confirmación).
- Alternativa: comentar las columnas `pais`, `simulada` y `simulado` en el INSERT y gestionarlas solo en PHP.

**Estado:** pendiente de confirmación del usuario para generar el patch.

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

---

## F. Cobertura de invariantes en el seed

| INV | Mecanismo en seed | IDs clave |
|---|---|---|
| INV-1 | Todas las afirmaciones tienen `fuente_id` NOT NULL | Afirmaciones 1-25 |
| INV-2 | 2 cargos con `idioma='inglés'` y `traduccion` en español; `titulo_original` en todos | Cargos 1, 2 |
| INV-3 | Cargos 1 y 9 sin vínculo asociado; vínculos 7-8 con `cargo_id=NULL` | Cargos 1,9; vínculos 7,8 |
| INV-4 | Fuentes 1-3,5: `fecha_dato=NULL` → `vigencia='Pendiente'` en afirmaciones asociadas | Fuentes 1,2,3,5 |
| INV-5 | Los 7 estados de evidencia presentes; `Confirmado por el cliente` solo con fuente `tipo='oficial del cliente'` | Afirmaciones 1-3, 24 |
| INV-6 | Par afirmaciones 23 (histórica, v1) y 24 (vigente, v2); `anterior_id=23` | Afirmaciones 23, 24 |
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

---

## H. Consultas de verificación incluidas en el seed

Todas en la Sección 10 de `database/seed.sql`. No modifican datos.

| Consulta | Resultado esperado |
|---|---|
| COUNT por las 9 tablas | 1,6,1,10,8,8,25,9,6 |
| INV-1: afirmaciones sin fuente_id | 0 |
| INV-2: cargos sin titulo_original | 0 |
| INV-2: cargos en inglés con traducción | ≥ 2 |
| INV-3: cargos sin vínculo | ≥ 2 |
| INV-4: vigencia incorrecta para fuentes sin fecha_dato | 0 |
| INV-5: Confirmado con fuente no oficial | 0 |
| INV-5: distribución de 7 estados | Todos presentes |
| INV-6: versión 2 sin anterior_id | 0 |
| INV-6: par histórico/vigente | Muestra IDs 23 y 24 |
| INV-8: simuladas sin DEMO- | 0 |
| Prioridades matriz D0 §F | Tabla completa 3×3 |
| R-10: expedientes duplicados por org | Resultado vacío |

---

## I. Pendientes tras el Día 3

| # | Pendiente | Bloquea |
|---|---|---|
| P1 | Confirmar enmiendas E1/E2/E3 y generar `schema_dia3_patch.sql` si se aprueban | Ejecución del seed si el schema actual no tiene `pais`, `simulada`, `simulado` |
| P2 | Implementar triggers INV-4, INV-5, INV-6, INV-8 en MySQL (propuestos en la sesión anterior) | T-01 completo |
| P3 | Implementar vistas PHP en `app/views/` (T-03 a T-10) | T-16 |
| P4 | Implementar MCP Python de solo lectura (T-11) | T-12, T-14 |

---

## J. Archivos creados o modificados en el Día 3

| Archivo | Acción | Notas |
|---|---|---|
| `database/seed.sql` | Creado / reemplazado | Seed completo; no destructivo |
| `docs/bitacora-dia3.md` | Creado | Este archivo |