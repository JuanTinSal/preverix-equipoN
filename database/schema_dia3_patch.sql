-- =============================================================
-- PREVERIX — Patch schema Día 3
-- Aplica SOLO si el schema del Día 2 no tiene estos campos.
-- Idempotente: usa IF NOT EXISTS en cada ALTER.
-- Compatible con MySQL 8+ y MariaDB 10.4+ (XAMPP).
-- =============================================================

USE preverix;

-- ── E1: expediente.pais ───────────────────────────────────────
-- El D0 §B identifica Las Bambas en Perú; útil si escala a otro cliente.
ALTER TABLE expediente
    ADD COLUMN IF NOT EXISTS pais VARCHAR(100) NOT NULL DEFAULT 'Perú'
    AFTER formato;

-- ── E2: fuente.simulada ───────────────────────────────────────
-- Fuentes de prueba distinguibles de fuentes reales (INV-8 por analogía).
ALTER TABLE fuente
    ADD COLUMN IF NOT EXISTS simulada TINYINT(1) NOT NULL DEFAULT 0
    AFTER fecha_dato;

-- ── E3: cargo.simulado ────────────────────────────────────────
-- Cargos DEMO marcados para no contaminar reportes reales.
ALTER TABLE cargo
    ADD COLUMN IF NOT EXISTS simulado TINYINT(1) NOT NULL DEFAULT 0
    AFTER traduccion;

-- Verificar resultado
SELECT
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA='preverix' AND TABLE_NAME='expediente' AND COLUMN_NAME='pais')
     AS expediente_pais_ok,
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA='preverix' AND TABLE_NAME='fuente'     AND COLUMN_NAME='simulada')
     AS fuente_simulada_ok,
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA='preverix' AND TABLE_NAME='cargo'      AND COLUMN_NAME='simulado')
     AS cargo_simulado_ok;
-- Resultado esperado: 1 | 1 | 1