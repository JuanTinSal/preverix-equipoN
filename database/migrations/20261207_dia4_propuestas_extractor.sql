-- PREVERIX — Propuestas verificadas del extractor (Día 4).
-- Aplicar una sola vez después de 20261207_dia4_extractor.sql.
-- No crea afirmaciones definitivas ni altera datos existentes.

USE preverix;

CREATE TABLE IF NOT EXISTS afirmacion_propuesta (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id       INT UNSIGNED NOT NULL,
    expediente_id   INT UNSIGNED NOT NULL,
    codigo_demo     VARCHAR(50) NULL,
    simulada        TINYINT(1) NOT NULL DEFAULT 0,
    huella          CHAR(64) NOT NULL,
    candidato       LONGTEXT NOT NULL,
    estado_revision ENUM('pendiente', 'confirmada', 'descartada')
                    NOT NULL DEFAULT 'pendiente',
    creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_propuesta_fuente_huella (fuente_id, huella),
    INDEX ix_propuesta_revision (estado_revision),
    CONSTRAINT fk_propuesta_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente(id),
    CONSTRAINT fk_propuesta_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
