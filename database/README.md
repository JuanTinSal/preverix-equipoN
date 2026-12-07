# database/

Contiene el esquema MySQL y los datos semilla del PMV PREVERIX.

## Archivos

| Archivo | Propósito |
|---|---|
| `schema.sql` | Crea la base de datos `preverix` con las nueve entidades del ER (T-01) |
| `seed.sql` | Inserta la organización Las Bambas y la matriz 3×3 con prioridades (T-02) |

## Cómo aplicar

```bash
# En XAMPP con MySQL activo:
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
```

O importar ambos archivos desde phpMyAdmin en ese orden.

## Entidades

`organizacion` · `cargo` · `persona` · `vinculo` · `fuente` · `afirmacion` · `expediente` · `celda_matriz` · `accion`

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
