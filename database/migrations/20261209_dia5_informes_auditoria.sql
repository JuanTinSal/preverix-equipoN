-- Almacena resúmenes producidos por la automatización Día 5.
-- DDL aditivo e idempotente: conserva las tablas y los registros anteriores.
CREATE TABLE IF NOT EXISTS informe_auditoria (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    resumen          VARCHAR(1000) NOT NULL,
    auditoria_json   LONGTEXT NOT NULL,
    fecha_ejecucion  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_informe_auditoria_fecha (fecha_ejecucion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
