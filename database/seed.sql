-- =============================================================
-- PREVERIX — Datos semilla (Día 2 · T-02)
-- Organización: Minera Las Bambas
-- Matriz 3×3 con prioridades del D0 §F; estado inicial: pendiente
-- NOTA: datos de dominio público usados únicamente como semilla
--       de demostración para el PMV académico.
-- =============================================================

USE preverix;

-- ---------------------------------------------------------------
-- Organización base: Minera Las Bambas
-- ---------------------------------------------------------------
INSERT INTO organizacion (razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial)
VALUES (
    'MMG Las Bambas S.A.',
    'Las Bambas',
    'Minera Las Bambas',
    'Las Bambas Mine',
    'lasbambas.com.pe'
);
-- id = 1

-- ---------------------------------------------------------------
-- Expediente único para la organización (R-10)
-- ---------------------------------------------------------------
INSERT INTO expediente (organizacion_id, oferta, ruta, objetivo, idiomas, profundidad, modo, formato)
VALUES (
    1,
    'Productos FRP/PRFV para tuberías y tanques industriales',
    'R01',
    'Identificar cargo o canal pertinente para RFQ oficial',
    'español, inglés',
    'completa',
    'manual con asistencia IA',
    'PDF'
);
-- id = 1

-- ---------------------------------------------------------------
-- Matriz 3×3 — prioridades del D0 §F (tabla del diseño)
-- Familia × Nivel → Prioridad
--   Compras de bienes: Gerencia=Media, Jefatura=Alta, Profesional=Alta
--   Contratos:         Gerencia=Media, Jefatura=Media, Profesional=Media
--   Materiales y almacenes: Gerencia=Baja, Jefatura=Alta, Profesional=Media
-- ---------------------------------------------------------------
INSERT INTO celda_matriz (expediente_id, familia, nivel, aplica, prioridad, estado_investigacion, motivo)
VALUES
-- Compras de bienes
(1, 'compras de bienes', 'gerencia',    1, 'Media', 'pendiente', 'Sin evidencia registrada'),
(1, 'compras de bienes', 'jefatura',    1, 'Alta',  'pendiente', 'Sin evidencia registrada'),
(1, 'compras de bienes', 'profesional', 1, 'Alta',  'pendiente', 'Sin evidencia registrada'),
-- Contratos
(1, 'contratos',         'gerencia',    1, 'Media', 'pendiente', 'Sin evidencia registrada'),
(1, 'contratos',         'jefatura',    1, 'Media', 'pendiente', 'Sin evidencia registrada'),
(1, 'contratos',         'profesional', 1, 'Media', 'pendiente', 'Sin evidencia registrada'),
-- Materiales y almacenes
(1, 'materiales y almacenes', 'gerencia',    1, 'Baja',  'pendiente', 'Sin evidencia registrada'),
(1, 'materiales y almacenes', 'jefatura',    1, 'Alta',  'pendiente', 'Sin evidencia registrada'),
(1, 'materiales y almacenes', 'profesional', 1, 'Media', 'pendiente', 'Sin evidencia registrada');
