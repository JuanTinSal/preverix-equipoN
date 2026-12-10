# Guía de demostración PREVERIX — Día 3

Aplicación: `http://localhost/preverix-equipoN/app/public/index.php`
Base de datos: `preverix`
Datos: registros cargados desde `database/seed.sql`; afirmaciones 26 y 27 son nuevas versiones
para conservar las anteriores y corregir vigencias sin fecha de dato.

La sección **Pruebas Día 3** del menú consulta MySQL al abrirse. Solo muestra ejemplos y enlaces:
no ejecuta las pruebas, no escribe resultados y no los marca como aprobados.

## Preparación

1. Inicia Apache y MySQL desde XAMPP.
2. Abre la URL de la aplicación y pulsa **Pruebas Día 3** en el menú lateral.
3. La base local verificada contiene 1 organización, 3 fuentes oficiales, 3 fuentes simuladas,
   10 cargos, 8 personas ficticias `DEMO-`, 8 vínculos, 27 afirmaciones, 9 celdas, 1 expediente
   y 6 acciones R01.
4. No vuelvas a importar `database/seed.sql` sobre esta base: sus INSERT tienen IDs explícitos
   y no son idempotentes.

## V1 — Rechazo de afirmación sin fuente

### Desde P4

1. En el menú, abre **Afirmaciones**.
2. Sujeto: elige el cargo `Head of Procurement – Goods` (ID 1).
3. Atributo: `prueba_v1_sin_fuente`.
4. Valor: `DEMO V1: intento sin fuente`.
5. Cita literal: `DEMO: cita de prueba; no es un dato factual`.
6. Deja **Fuente** en “Selecciona una fuente”; elige **Pendiente** para evidencia y vigencia.
7. Pulsa **Registrar afirmación**.

Resultado esperado: P4 muestra el error “La fuente es obligatoria” y la tabla `afirmacion`
no recibe una fila. El servidor valida aunque el navegador permita enviar el selector vacío.

### Rechazo directo en phpMyAdmin

Selecciona la base `preverix` y ejecuta la sentencia deliberadamente inválida:

```sql
INSERT INTO afirmacion
    (fuente_id, expediente_id, sujeto_tipo, sujeto_id, atributo, valor,
     texto_literal, evidencia, vigencia, version, anterior_id, historico)
VALUES
    (NULL, 1, 'cargo', 1, 'prueba_v1_sin_fuente',
     'DEMO V1: intento sin fuente',
     'DEMO: cita de prueba; no es un dato factual',
     'Pendiente', 'Pendiente', 1, NULL, 0);
```

Resultado esperado: error de restricción porque `fuente_id` es `NOT NULL`; no debe insertarse
ninguna afirmación. Esta consulta solo demuestra el rechazo. No se debe cambiar la columna ni
desactivar las restricciones para hacerla pasar.

## V2 — Título original y traducción en campos distintos

1. Abre **Pruebas Día 3** y pulsa **Abrir detalle P3** en V2.
2. En el cargo ID 1 comprueba los campos separados:
   - Título original: `Head of Procurement – Goods`.
   - Idioma: `inglés`.
   - Traducción: `Jefe de Compras de Bienes`.

El cargo y la traducción provienen de `cargo`; no representan a una persona titular.

## V3 — Registros sin vínculo de cargo

1. Abre **Pruebas Día 3** y revisa los identificadores que aparecen en V3.
2. Pulsa el enlace del cargo ID 1, `Head of Procurement – Goods`: no tiene vínculo activo
   con titular.
3. Pulsa el enlace de la persona ID 7, `DEMO-P07` (`Silvia Chávez Pérez`): no tiene cargo
   conocido.
4. Regresa a **Directorio** para ver ambos casos en P2.

Las personas son ficticias y están marcadas `DEMO-`; no se muestran datos de contacto.

## V4 — Crear una versión nueva sin sobrescribir la anterior

La afirmación disponible al preparar la guía es la #5: cargo ID 2, atributo `responsabilidad`,
versión 1, no histórica. Su fuente simulada #4 tiene fecha del dato.

1. En **Pruebas Día 3**, pulsa **Abrir corrección P4** en V4.
2. Comprueba que el sujeto y el atributo están bloqueados para evitar cambiar la identidad
   de la afirmación.
3. Para que el cambio sea claramente una prueba ficticia, sustituye el valor por
   `DEMO V4: versión de prueba corregida; no es un hecho factual`.
4. Sustituye la cita por
   `DEMO-F01: corrección ficticia para demostrar el versionado.`
5. Mantén la fuente simulada #4, selecciona evidencia **Pendiente** y vigencia **Pendiente**.
6. Pulsa **Guardar nueva versión**.
7. Vuelve al detalle P3 del cargo ID 2. Comprueba que aparece la versión 2 como nueva y la
   versión 1 como histórica, conservando el valor anterior.

La prueba sí modifica la base al guardar; los textos de prueba se identifican como `DEMO` para
no presentarlos como hechos. La guía no ejecuta la corrección por su cuenta.

## V5 — Confirmado por el cliente frente a sugerencia

1. En **Pruebas Día 3**, abre el detalle P3 de la afirmación **Confirmado por el cliente**.
   El ejemplo activo es sobre el cargo ID 2 y usa la fuente oficial #3, no simulada. La fecha
   del dato no está publicada, así que la vigencia correcta se muestra como **Pendiente**.
2. Regresa a **Pruebas Día 3** y abre la sugerencia de PREVERIX sobre `DEMO-P04`.
   Comprueba que la etiqueta indica **Sugerido por PREVERIX**, no un hecho confirmado, y que
   tanto la persona como la fuente DEMO están identificadas como **Simulado**.
3. Compara los estados, fuentes, fechas y vigencias en P3. La sugerencia no establece autoridad
   de compra ni confirma un contacto.

## Estado comprobado y pendientes

- **Comprobado en MySQL local:** `SHOW TABLES`, `DESCRIBE`, conteos mínimos y consultas de
  cargo bilingüe, cargos sin titular, personas sin cargo, afirmaciones y versiones.
- **Comprobado en PHP:** rechazo V1, fecha ausente que fuerza vigencia pendiente, regla de
  fuente simulada, creación de versión, conservación del valor anterior y rollback en pruebas
  SQLite (`php tests\afirmacion_test.php`).
- **Pendiente de interacción manual para la grabación:** completar V1–V5 desde el navegador y
  capturar los resultados. La página auxiliar no los aprueba automáticamente.
- **Fuera del alcance funcional del Día 3:** edición de vínculos desde Evidencias, integración
  automática n8n/MCP, generación automática de Estratega y exportación PDF. Esas pantallas
  informan sus límites; no se presentan como completas.
- **Extractor IA:** requiere configurar `GEMINI_API_KEY`; sin clave ofrece el error controlado
  y no simula una respuesta de Gemini.
