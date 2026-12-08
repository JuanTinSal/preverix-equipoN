-- PREVERIX — Migración Día 4: fuentes de prueba y descarte del extractor.
-- No elimina ni reemplaza datos. Aplicar una sola vez sobre preverix.
-- Compatible con MariaDB 10.4+ usado por XAMPP.

USE preverix;

ALTER TABLE fuente
    MODIFY COLUMN tipo VARCHAR(100) NOT NULL DEFAULT 'externa',
    ADD COLUMN IF NOT EXISTS codigo VARCHAR(30) NULL AFTER id,
    ADD COLUMN IF NOT EXISTS contenido LONGTEXT NULL AFTER seccion,
    ADD COLUMN IF NOT EXISTS simulada TINYINT(1) NOT NULL DEFAULT 0 AFTER fecha_dato,
    ADD UNIQUE KEY uq_fuente_codigo (codigo);

ALTER TABLE afirmacion
    ADD COLUMN IF NOT EXISTS codigo_demo VARCHAR(50) NULL,
    ADD COLUMN IF NOT EXISTS simulada TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS afirmacion_descartada (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expediente_id       INT UNSIGNED NOT NULL,
    fuente_id           INT UNSIGNED NOT NULL,
    codigo_demo         VARCHAR(50) NULL,
    simulada            TINYINT(1) NOT NULL DEFAULT 0,
    candidato           LONGTEXT NOT NULL,
    texto_literal       LONGTEXT,
    motivo              TEXT NOT NULL,
    regla_vr            VARCHAR(20) NOT NULL,
    creado_en           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX ix_descartada_fuente (fuente_id),
    INDEX ix_descartada_regla (regla_vr),
    CONSTRAINT fk_descartada_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente(id),
    CONSTRAINT fk_descartada_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Etiquetar, sin reescribir su contenido, las afirmaciones existentes que
-- proceden de fuentes ya marcadas como simuladas.
UPDATE afirmacion AS a
JOIN fuente AS f ON f.id = a.fuente_id
SET a.simulada = 1,
    a.codigo_demo = CONCAT('DEMO-AF-', a.id)
WHERE f.simulada = 1
  AND (a.simulada = 0 OR a.codigo_demo IS NULL);
