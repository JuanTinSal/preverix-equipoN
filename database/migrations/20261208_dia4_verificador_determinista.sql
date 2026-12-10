-- PREVERIX — Enmienda del verificador determinista (Día 4).
-- Aditiva: conserva propuestas, descartes e historial de afirmaciones.
-- Aplicar después de 20261207_dia4_extractor.sql y
-- 20261207_dia4_propuestas_extractor.sql.

USE preverix;

ALTER TABLE afirmacion_propuesta
    ADD COLUMN IF NOT EXISTS evidencia ENUM(
        'Confirmado por el cliente',
        'Corroborado por fuentes independientes',
        'Declarado por el profesional',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente',
        'En conflicto'
    ) NULL AFTER candidato,
    ADD COLUMN IF NOT EXISTS vigencia
        ENUM('Vigente', 'Pendiente', 'Histórica') NULL AFTER evidencia;

ALTER TABLE afirmacion_descartada
    ADD COLUMN IF NOT EXISTS contenido_fuente LONGTEXT NULL AFTER fuente_id;
