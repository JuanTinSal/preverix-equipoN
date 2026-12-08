-- PREVERIX — Usuario exclusivo para el servidor MCP.
-- Ejecutar como administrador solo para crear la cuenta y otorgar permisos.
-- Reemplazar la contraseña de ejemplo localmente antes de ejecutar.
-- No guardar ni publicar una copia con la contraseña real.

CREATE USER 'preverix_mcp_ro'@'localhost'
    IDENTIFIED BY 'REEMPLAZAR_LOCALMENTE_POR_UNA_CLAVE_SEGURA';

GRANT SELECT ON preverix.* TO 'preverix_mcp_ro'@'localhost';
