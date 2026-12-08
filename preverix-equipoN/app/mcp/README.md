# app/mcp/

MCP (Model Context Protocol) en Python de **solo lectura** para PREVERIX (INV-7, T-11).

## Uso

```bash
pip install -r requirements.txt
echo '{"tabla":"celda_matriz"}' | python mcp.py
```

## Variables de entorno requeridas

| Variable       | Descripcion                              |
|----------------|------------------------------------------|
| DB_HOST        | Host MySQL (default: localhost)          |
| DB_NAME        | Nombre de BD (default: preverix)         |
| MCP_DB_USER    | Usuario MySQL restringido (solo SELECT)  |
| MCP_DB_PASS    | Contrasena del usuario restringido       |

## Crear usuario MySQL restringido

```sql
CREATE USER 'preverix_readonly'@'localhost' IDENTIFIED BY 'cambiar_esta_clave';
GRANT SELECT ON preverix.* TO 'preverix_readonly'@'localhost';
FLUSH PRIVILEGES;
```

## Tablas disponibles

organizacion, cargo, persona, vinculo, fuente, afirmacion, expediente, celda_matriz, accion