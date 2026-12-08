-- =============================================================
-- PREVERIX — Datos semilla (Día 3)
-- Base: database/schema.sql (Día 2)
-- Fuentes reales verificadas por el usuario el 2026-12-07.
-- Datos simulados con código DEMO- (INV-8).
-- Sin operaciones destructivas; usar en base vacía o tras TRUNCATE manual.
-- =============================================================

USE preverix;

-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 1 — ORGANIZACIÓN REAL
-- ══════════════════════════════════════════════════════════════
-- Fuente: sitio institucional lasbambas.com + doc de envío 2022
INSERT INTO organizacion
    (id, razon_social,              nombre_comercial,  alias_es,           alias_en,            dominio_oficial)
VALUES
    (1,  'Minera Las Bambas S.A.',  'Las Bambas',      'Minera Las Bambas','Las Bambas Mine',   'lasbambas.com');
-- RUC 20538428524 (Fuente 2). dominio_oficial se usa para validar INV-5.


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 2 — FUENTES
-- Tres oficiales reales (tipo = 'oficial del cliente')
-- Tres simuladas       (tipo = 'otra', simulada = 1)
-- ══════════════════════════════════════════════════════════════
INSERT INTO fuente
    (id, enlace_documento, autor, seccion, tipo, fecha_consulta, fecha_dato, simulada)
VALUES
-- Fuente 1 — real
(1,
 'https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas',
 'Minera Las Bambas S.A.',
 'Conociendo Las Bambas',
 'oficial del cliente',
 '2026-12-07',
 NULL,              -- fecha del dato no publicada → vigencia Pendiente (INV-4)
 0),
-- Fuente 2 — real
(2,
 'https://www.lasbambas.com/userfiles/cms/pagina/documento/shipping-and-invoice-instructions-las-bambas-2022_1.pdf',
 'Minera Las Bambas S.A.',
 'Shipping and Invoice Instructions – Las Bambas',
 'oficial del cliente',
 '2026-12-07',
 NULL,              -- año de referencia 2022 no es fecha exacta del dato
 0),
-- Fuente 3 — real
(3,
 'https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores',
 'Minera Las Bambas S.A.',
 'Registro para Proveedores',
 'oficial del cliente',
 '2026-12-07',
 NULL,
 0),
-- Fuente 4 — simulada DEMO-F01
(4,
 'https://demo.interno/fuente-simulada-01',
 'DEMO-F01 Autor Ficticio',
 'Sección simulada A',
 'otra',
 '2026-12-07',
 '2026-01-15',
 1),
-- Fuente 5 — simulada DEMO-F02
(5,
 'https://demo.interno/fuente-simulada-02',
 'DEMO-F02 Autor Ficticio',
 'Sección simulada B',
 'otra',
 '2026-12-07',
 NULL,
 1),
-- Fuente 6 — simulada DEMO-F03
(6,
 'https://demo.interno/fuente-simulada-03',
 'DEMO-F03 Autor Ficticio',
 'Sección simulada C',
 'otra',
 '2026-12-07',
 '2025-06-30',
 1);


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 3 — EXPEDIENTE (único por organización — R-10)
-- Decisiones fijadas: profundidad estándar, desde cero, PDF.
-- ══════════════════════════════════════════════════════════════
INSERT INTO expediente
    (id, organizacion_id, oferta,
     ruta,  objetivo,
     idiomas,         profundidad,  modo,                        formato, pais)
VALUES
(1, 1,
 'Rejillas, plataformas y tuberías FRP/PRFV',
 'R01',
 'Identificar cargo o canal pertinente en Minera Las Bambas para preparar la primera solicitud de cotización oficial (RFQ) de productos FRP/PRFV',
 'español, inglés',
 'estándar',
 'desde cero',
 'PDF',
 'Perú');


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 4 — CARGOS
-- 10 cargos: 3 familias × 3 niveles + 1 sin familia asignada
-- IDs 1-2: título original en inglés con traducción al español
-- IDs 1,4: sin titular (cargo_id sin vínculo asociado)
-- simulado = 0 para todos los cargos reales del catálogo base
-- ══════════════════════════════════════════════════════════════
INSERT INTO cargo
    (id, organizacion_id, sede,         area,                    familia,
     nivel,          titulo_original,                             idioma,
     traduccion,                                                  simulado)
VALUES
-- ── Compras de bienes ─────────────────────────────────────────
-- Jefatura (prioridad Alta-1): título EN con traducción ES
(1,  1, 'Operaciones', 'Compras',
 'compras de bienes', 'jefatura',
 'Head of Procurement – Goods',                   'inglés',
 'Jefe de Compras de Bienes',                      0),
-- Profesional (prioridad Alta-2): título EN con traducción ES
(2,  1, 'Operaciones', 'Compras',
 'compras de bienes', 'profesional',
 'FRP/PRFV Materials Buyer',                       'inglés',
 'Comprador de Materiales FRP/PRFV',               0),
-- Gerencia (prioridad Media)
(3,  1, 'Corporativo', 'Compras',
 'compras de bienes', 'gerencia',
 'Gerente de Compras de Bienes',                   'español',
 'Procurement Manager – Goods',                    0),
-- ── Contratos ─────────────────────────────────────────────────
-- Jefatura (prioridad Media)
(4,  1, 'Operaciones', 'Contratos',
 'contratos',         'jefatura',
 'Jefe de Contratos',                              'español',
 'Head of Contracts',                              0),
-- Profesional (prioridad Media)
(5,  1, 'Operaciones', 'Contratos',
 'contratos',         'profesional',
 'Analista de Contratos',                          'español',
 'Contracts Analyst',                              0),
-- Gerencia (prioridad Media)
(6,  1, 'Corporativo', 'Contratos',
 'contratos',         'gerencia',
 'Gerente de Contratos',                           'español',
 'Contracts Manager',                              0),
-- ── Materiales y almacenes ────────────────────────────────────
-- Jefatura (prioridad Alta-3)
(7,  1, 'Operaciones', 'Almacenes',
 'materiales y almacenes', 'jefatura',
 'Superintendente de Materiales y Almacenes',      'español',
 'Superintendent of Materials and Warehouses',     0),
-- Profesional (prioridad Media)
(8,  1, 'Operaciones', 'Almacenes',
 'materiales y almacenes', 'profesional',
 'Analista de Materiales',                         'español',
 'Materials Analyst',                              0),
-- Gerencia (prioridad Baja)
(9,  1, 'Corporativo', 'Almacenes',
 'materiales y almacenes', 'gerencia',
 'Gerente de Almacenes',                           'español',
 'Warehouse Manager',                              0),
-- Cargo simulado DEMO- sin familia definida (caso de prueba R-02)
(10, 1, 'DEMO-Sede',   'DEMO-Área',
 NULL,                'profesional',
 'DEMO-Cargo Ficticio de Prueba',                  'español',
 'DEMO-Fictional Test Position',                   1);


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 5 — PERSONAS (ocho, completamente ficticias, DEMO-)
-- Sin campos de correo ni teléfono (INV-8)
-- ══════════════════════════════════════════════════════════════
INSERT INTO persona
    (id, identificador,  nombre,                            simulada)
VALUES
(1,  'DEMO-P01',  'Alejandra Quispe Vidal',                 1),
(2,  'DEMO-P02',  'Roberto Condori Flores',                 1),
(3,  'DEMO-P03',  'Carmen Huanca Mamani',                   1),
(4,  'DEMO-P04',  'Miguel Ccari Torres',                    1),
(5,  'DEMO-P05',  'Lucía Apaza Ramos',                      1),
(6,  'DEMO-P06',  'Jorge Villanueva Soto',                  1),
(7,  'DEMO-P07',  'Silvia Chávez Pérez',                    1),
(8,  'DEMO-P08',  'Eduardo Mamani Cruz',                    1);


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 6 — VÍNCULOS
-- Ocho vínculos: seis con cargo_id, dos con cargo_id NULL (INV-3)
-- ══════════════════════════════════════════════════════════════
INSERT INTO vinculo
    (id, persona_id, organizacion_id, cargo_id, inicio,       fin)
VALUES
-- Seis con cargo asignado
(1,  1, 1,  2,    '2024-03-01', NULL),   -- DEMO-P01 → FRP Buyer
(2,  2, 1,  4,    '2023-07-15', NULL),   -- DEMO-P02 → Jefe Contratos
(3,  3, 1,  7,    '2022-01-10', NULL),   -- DEMO-P03 → Superintendente Materiales
(4,  4, 1,  5,    '2024-06-01', NULL),   -- DEMO-P04 → Analista Contratos
(5,  5, 1,  8,    '2023-11-20', NULL),   -- DEMO-P05 → Analista Materiales
(6,  6, 1,  3,    '2021-09-01', '2025-12-31'), -- DEMO-P06 → Gerente Compras (histórico)
-- Dos sin cargo (INV-3: persona sin cargo activo permitida)
(7,  7, 1,  NULL, '2026-01-01', NULL),   -- DEMO-P07 → en la organización, sin cargo
(8,  8, 1,  NULL, '2025-05-01', NULL);   -- DEMO-P08 → en la organización, sin cargo


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 7 — AFIRMACIONES
-- 25 afirmaciones; cubren los 7 estados de evidencia y 3 vigencias.
-- Afirmaciones reales (IDs 1-3): sobre la organización, fuentes 1-3.
-- Afirmación versión 2 (ID 25) + anterior histórica (ID 24): INV-6.
-- Afirmaciones sobre personas ficticias: solo fuentes simuladas (4-6).
-- ══════════════════════════════════════════════════════════════

-- ── Tres afirmaciones reales sobre la organización ────────────
-- (sujeto_tipo='organizacion', sujeto_id=1, fuente oficial)

INSERT INTO afirmacion
    (id, fuente_id, expediente_id,
     sujeto_tipo,     sujeto_id, atributo,
     valor,
     texto_literal,
     evidencia,                        vigencia,    version, anterior_id, historico)
VALUES

-- [1] Ubicación — Fuente 1 oficial; fecha_dato NULL → Pendiente (INV-4)
(1,  1, 1,
 'organizacion', 1, 'ubicacion_region',
 'Apurímac, Perú',
 'La unidad minera Las Bambas se encuentra ubicada en la región Apurímac, Perú.',
 'Confirmado por el cliente',           'Pendiente', 1, NULL, 0),

-- [2] Razón social y RUC — Fuente 2 oficial; fecha_dato NULL → Pendiente
(2,  2, 1,
 'organizacion', 1, 'razon_social_ruc',
 'Minera Las Bambas S.A. — RUC 20538428524',
 'La razón social es Minera Las Bambas S.A. y su RUC es 20538428524.',
 'Confirmado por el cliente',           'Pendiente', 1, NULL, 0),

-- [3] Proceso de homologación — Fuente 3 oficial; fecha_dato NULL → Pendiente
(3,  3, 1,
 'organizacion', 1, 'proceso_homologacion',
 'Cuenta con formulario institucional de registro de proveedores y procesos de homologación',
 'Minera Las Bambas cuenta con un formulario institucional de registro de proveedores y realiza procesos de homologación.',
 'Confirmado por el cliente',           'Pendiente', 1, NULL, 0),

-- ── Afirmaciones sobre cargos con distintos estados ───────────

-- [4] Cargo 1 (Head of Procurement – Goods) existe en la organización
--     Fuente simulada; Corroborado
(4,  4, 1,
 'cargo',        1, 'existencia',
 'Cargo identificado en la estructura de compras',
 'DEMO-F01: Se identificó el cargo Head of Procurement – Goods en el área de compras.',
 'Corroborado por fuentes independientes','Pendiente',1, NULL, 0),

-- [5] Cargo 2 (FRP Buyer) — declarado por el profesional
(5,  4, 1,
 'cargo',        2, 'responsabilidad',
 'Responsable de compras de materiales FRP/PRFV',
 'DEMO-F01: El FRP/PRFV Materials Buyer es responsable de las compras de materiales compuestos.',
 'Declarado por el profesional',        'Vigente',   1, NULL, 0),

-- [6] Cargo 4 (Jefe Contratos) — reportado por tercero
(6,  5, 1,
 'cargo',        4, 'existencia',
 'Cargo reportado en área de contratos',
 'DEMO-F02: El cargo de Jefe de Contratos fue reportado por un contacto externo.',
 'Reportado por tercero',               'Pendiente', 1, NULL, 0),

-- [7] Cargo 7 (Superintendente) — sugerido por PREVERIX
(7,  5, 1,
 'cargo',        7, 'pertinencia_frp',
 'Posible interlocutor para materiales de ingeniería FRP',
 'DEMO-F02: PREVERIX sugiere al Superintendente de Materiales y Almacenes como posible interlocutor para FRP.',
 'Sugerido por PREVERIX',               'Pendiente', 1, NULL, 0),

-- [8] Cargo 3 (Gerente Compras) — pendiente de verificación
(8,  5, 1,
 'cargo',        3, 'nivel_decision',
 'Nivel de decisión en compras de bienes a verificar',
 'DEMO-F02: No se pudo confirmar el nivel de decisión del Gerente de Compras de Bienes.',
 'Pendiente',                           'Pendiente', 1, NULL, 0),

-- [9] Cargo 6 (Gerente Contratos) — en conflicto
(9,  4, 1,
 'cargo',        6, 'sede',
 'Sede Lima según fuente DEMO-F01',
 'DEMO-F01: Se identificó al Gerente de Contratos con sede en Lima.',
 'En conflicto',                        'Pendiente', 1, NULL, 0),

-- [10] Segunda versión en conflicto del mismo atributo (cargo 6, sede)
(10, 5, 1,
 'cargo',        6, 'sede',
 'Sede Operaciones según fuente DEMO-F02',
 'DEMO-F02: El Gerente de Contratos opera desde la sede de Operaciones en Apurímac.',
 'En conflicto',                        'Pendiente', 1, NULL, 0),

-- [11] Cargo 5 (Analista Contratos) — corroborado, vigente
(11, 6, 1,
 'cargo',        5, 'area_responsabilidad',
 'Gestión de contratos de materiales',
 'DEMO-F03: El Analista de Contratos gestiona contratos de materiales según documento interno simulado.',
 'Corroborado por fuentes independientes','Vigente',  1, NULL, 0),

-- [12] Cargo 8 (Analista Materiales) — vigente
(12, 6, 1,
 'cargo',        8, 'existencia',
 'Rol activo en gestión de inventarios',
 'DEMO-F03: El Analista de Materiales gestiona el inventario de almacenes.',
 'Declarado por el profesional',        'Vigente',   1, NULL, 0),

-- [13] Cargo 9 (Gerente Almacenes) — histórico por cambio organizacional
(13, 6, 1,
 'cargo',        9, 'existencia',
 'Cargo con posible reestructuración',
 'DEMO-F03: El Gerente de Almacenes podría haber sido reestructurado en 2025.',
 'Sugerido por PREVERIX',               'Histórica', 1, NULL, 0),

-- ── Afirmaciones sobre personas ficticias (solo fuentes DEMO-) ─

-- [14] DEMO-P01 vinculada a cargo 2
(14, 4, 1,
 'persona',      1, 'cargo_actual',
 'FRP/PRFV Materials Buyer',
 'DEMO-F01: DEMO-P01 Alejandra Quispe Vidal ocupa el cargo de FRP/PRFV Materials Buyer.',
 'Declarado por el profesional',        'Vigente',   1, NULL, 0),

-- [15] DEMO-P02 vinculada a cargo 4
(15, 5, 1,
 'persona',      2, 'cargo_actual',
 'Jefe de Contratos',
 'DEMO-F02: DEMO-P02 Roberto Condori Flores ocupa el cargo de Jefe de Contratos.',
 'Reportado por tercero',               'Pendiente', 1, NULL, 0),

-- [16] DEMO-P03 vinculada a cargo 7
(16, 6, 1,
 'persona',      3, 'cargo_actual',
 'Superintendente de Materiales y Almacenes',
 'DEMO-F03: DEMO-P03 Carmen Huanca Mamani ocupa la superintendencia de Materiales.',
 'Corroborado por fuentes independientes','Vigente',  1, NULL, 0),

-- [17] DEMO-P04 — pertinencia para contacto
(17, 4, 1,
 'persona',      4, 'pertinencia_contacto',
 'Alta pertinencia para FRP',
 'DEMO-F01: DEMO-P04 Miguel Ccari Torres es analista de contratos con experiencia en materiales especiales.',
 'Sugerido por PREVERIX',               'Pendiente', 1, NULL, 0),

-- [18] DEMO-P05 — dato simulado sin fecha del dato publicada
(18, 5, 1,
 'persona',      5, 'area_actual',
 'Almacenes y logística',
 'DEMO-F02: DEMO-P05 Lucía Apaza Ramos trabaja en el área de almacenes y logística.',
 'Declarado por el profesional',        'Pendiente', 1, NULL, 0),

-- [19] DEMO-P06 — histórica (vínculo con fin=2025-12-31)
(19, 4, 1,
 'persona',      6, 'cargo_anterior',
 'Gerente de Compras de Bienes (hasta dic 2025)',
 'DEMO-F01: DEMO-P06 Jorge Villanueva Soto ocupó el cargo de Gerente de Compras hasta diciembre 2025.',
 'Declarado por el profesional',        'Histórica', 1, NULL, 0),

-- [20] DEMO-P07 — pendiente de verificación
(20, 5, 1,
 'persona',      7, 'cargo_actual',
 'Cargo sin confirmar',
 'DEMO-F02: DEMO-P07 Silvia Chávez Pérez fue identificada en la organización pero su cargo no pudo confirmarse.',
 'Pendiente',                           'Pendiente', 1, NULL, 0),

-- [21] DEMO-P08 — en conflicto
(21, 4, 1,
 'persona',      8, 'area_actual',
 'Área Contratos según DEMO-F01',
 'DEMO-F01: DEMO-P08 Eduardo Mamani Cruz fue identificado en Contratos.',
 'En conflicto',                        'Pendiente', 1, NULL, 0),

-- [22] Segunda versión en conflicto de DEMO-P08
(22, 5, 1,
 'persona',      8, 'area_actual',
 'Área Almacenes según DEMO-F02',
 'DEMO-F02: DEMO-P08 Eduardo Mamani Cruz fue identificado en Almacenes.',
 'En conflicto',                        'Pendiente', 1, NULL, 0),

-- ── Afirmación con dos versiones (INV-6) ──────────────────────
-- Versión 1 → histórica (anterior_id apuntará a esta desde la v2)
-- La versión 1 se inserta primero; la v2 la enlaza con anterior_id.

-- [23] Afirmación versión 1 de cargo 2 / atributo canal_contacto
--      Valor original que luego se corrigió
(23, 4, 1,
 'cargo',        2, 'canal_contacto',
 'Portal de proveedores (valor anterior — versión 1)',
 'DEMO-F01 (v1): El canal de contacto identificado inicialmente fue el portal de proveedores.',
 'Declarado por el profesional',        'Histórica', 1, NULL, 1),
-- historico=1: esta versión queda como histórica tras la corrección

-- [24] Afirmación versión 2 (corrección) — anterior_id=23
(24, 3, 1,
 'cargo',        2, 'canal_contacto',
 'Formulario institucional de registro de proveedores (versión 2 — corregida)',
 'El canal oficial confirmado es el formulario institucional en lasbambas.com/proveedores-registro-de-proveedores.',
 'Confirmado por el cliente',           'Pendiente', 2, 23,   0),
-- anterior_id=23 (INV-6: encadena con la versión histórica)
-- Fuente 3 (oficial) → permite estado 'Confirmado por el cliente' (INV-5)

-- [25] Afirmación sobre la organización — dato adicional, pendiente
(25, 1, 1,
 'organizacion', 1, 'sector',
 'Minería de cobre',
 'La unidad minera Las Bambas es una operación de minería de cobre a tajo abierto.',
 'Corroborado por fuentes independientes','Pendiente',1, NULL, 0);


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 8 — CELDAS DE MATRIZ (9 celdas, prioridades D0 §F)
-- ══════════════════════════════════════════════════════════════
INSERT INTO celda_matriz
    (id, expediente_id, familia,                    nivel,
     aplica, prioridad, estado_investigacion, motivo)
VALUES
-- Compras de bienes
(1,  1, 'compras de bienes',       'gerencia',    1,'Media', 'pendiente','Sin evidencia de cargo gerencial confirmada'),
(2,  1, 'compras de bienes',       'jefatura',    1,'Alta',  'pendiente','Sin evidencia de jefe de compras confirmada — celda 1'),
(3,  1, 'compras de bienes',       'profesional', 1,'Alta',  'pendiente','Sin evidencia de comprador FRP confirmada — celda 2'),
-- Contratos
(4,  1, 'contratos',               'gerencia',    1,'Media', 'pendiente','Sin evidencia de gerente de contratos confirmada'),
(5,  1, 'contratos',               'jefatura',    1,'Media', 'pendiente','Sin evidencia de jefe de contratos confirmada'),
(6,  1, 'contratos',               'profesional', 1,'Media', 'pendiente','Sin evidencia de analista de contratos confirmada'),
-- Materiales y almacenes
(7,  1, 'materiales y almacenes',  'gerencia',    1,'Baja',  'pendiente','Sin evidencia de gerente de almacenes confirmada'),
(8,  1, 'materiales y almacenes',  'jefatura',    1,'Alta',  'pendiente','Sin evidencia de superintendente confirmada — celda 3'),
(9,  1, 'materiales y almacenes',  'profesional', 1,'Media', 'pendiente','Sin evidencia de analista de materiales confirmada');


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 9 — ACCIONES R01 (seis, pendientes)
-- Categorías: registro, categoría, interlocutor,
--             presentación, evaluación, solicitud de cotización
-- ══════════════════════════════════════════════════════════════
INSERT INTO accion
    (id, expediente_id,
     paso,
     responsable,           fecha,         canal,
     estado,     cargo_id, fuente_id, pertinencia, confianza)
VALUES
-- A1 Registro — completar el expediente con la info verificada
(1, 1,
 'Registrar la organización Minera Las Bambas con dominio oficial, RUC y ubicación verificados en el sistema PREVERIX',
 'Encargado de ventas', '2026-12-10',
 'Sistema PREVERIX interno',
 'pendiente', NULL, 1, 'alta',  'alta'),

-- A2 Categoría — confirmar familia y nivel prioritarios
(2, 1,
 'Confirmar que las familias prioritarias para FRP/PRFV son: compras de bienes (jefatura y profesional) y materiales y almacenes (jefatura) según la matriz del D0',
 'Encargado de ventas', '2026-12-11',
 'Revisión interna del plan comercial',
 'pendiente', NULL, NULL, 'alta',  'alta'),

-- A3 Interlocutor — identificar cargo y persona de contacto
(3, 1,
 'Verificar en fuentes oficiales de lasbambas.com el cargo actual de Jefe de Compras de Bienes o equivalente FRP, registrando título original, idioma y sede',
 'Encargado de ventas', '2026-12-14',
 'lasbambas.com — sección proveedores',
 'pendiente', 1, 3, 'alta',  'media'),

-- A4 Presentación — preparar propuesta
(4, 1,
 'Preparar presentación comercial de productos FRP/PRFV adaptada al sector minero, destacando resistencia química y reducción de mantenimiento, para enviar por el canal oficial identificado',
 'Encargado de ventas', '2026-12-21',
 'Canal oficial pendiente de verificar',
 'pendiente', 2, NULL, 'alta',  'baja'),

-- A5 Evaluación — revisar avance con auditor
(5, 1,
 'Ejecutar el Auditor PREVERIX para contrastar las nueve celdas de la matriz con los registros actuales e identificar vacíos prioritarios antes de la solicitud de cotización',
 'Encargado de ventas', '2026-12-28',
 'Sistema PREVERIX — pantalla Auditor',
 'pendiente', NULL, NULL, 'alta',  'alta'),

-- A6 Solicitud de cotización — RFQ
(6, 1,
 'Solicitar cotización oficial (RFQ) a través del formulario de registro de proveedores de Minera Las Bambas una vez identificado y verificado el interlocutor pertinente',
 'Encargado de ventas', '2027-01-10',
 'https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores',
 'pendiente', NULL, 3, 'alta',  'media');


-- ══════════════════════════════════════════════════════════════
-- SECCIÓN 10 — VERIFICACIÓN
-- Consultas SELECT COUNT(*) y comprobaciones de invariantes.
-- Ejecutar tras la carga; no modifican datos.
-- ══════════════════════════════════════════════════════════════

-- ── Conteos base ──────────────────────────────────────────────
SELECT 'organizacion'  AS tabla, COUNT(*) AS total FROM organizacion;   -- esperado: 1
SELECT 'fuente'        AS tabla, COUNT(*) AS total FROM fuente;         -- esperado: 6
SELECT 'expediente'    AS tabla, COUNT(*) AS total FROM expediente;     -- esperado: 1
SELECT 'cargo'         AS tabla, COUNT(*) AS total FROM cargo;          -- esperado: 10
SELECT 'persona'       AS tabla, COUNT(*) AS total FROM persona;        -- esperado: 8
SELECT 'vinculo'       AS tabla, COUNT(*) AS total FROM vinculo;        -- esperado: 8
SELECT 'afirmacion'    AS tabla, COUNT(*) AS total FROM afirmacion;     -- esperado: 25
SELECT 'celda_matriz'  AS tabla, COUNT(*) AS total FROM celda_matriz;   -- esperado: 9
SELECT 'accion'        AS tabla, COUNT(*) AS total FROM accion;         -- esperado: 6

-- ── INV-1: ninguna afirmación sin fuente ──────────────────────
SELECT 'INV-1 afirmaciones sin fuente_id' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM afirmacion WHERE fuente_id IS NULL;

-- ── INV-2: todos los cargos tienen título original ────────────
SELECT 'INV-2 cargos sin titulo_original' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM cargo WHERE titulo_original IS NULL OR titulo_original = '';

-- Cargos con título en inglés y traducción al español
SELECT 'INV-2 cargos en inglés con traducción' AS comprobacion,
       COUNT(*) AS debe_ser_2_o_mas
FROM cargo WHERE idioma = 'inglés' AND traduccion IS NOT NULL AND traduccion != '';

-- ── INV-3: cargos sin titular (sin vínculo asociado) ─────────
SELECT 'INV-3 cargos sin vínculo' AS comprobacion,
       COUNT(*) AS cargos_sin_titular
FROM cargo c
WHERE NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id);
-- Esperado: al menos 2 (cargos 1 y 9 no tienen vínculo en este seed)

-- ── INV-4: fuentes con fecha_dato NULL (vigencia debe ser Pendiente) ─
SELECT 'INV-4 fuentes sin fecha_dato' AS comprobacion,
       COUNT(*) AS fuentes_sin_fecha_dato
FROM fuente WHERE fecha_dato IS NULL;  -- esperado: 4

-- Afirmaciones de fuentes sin fecha_dato que NO sean Pendiente
SELECT 'INV-4 vigencia incorrecta' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM afirmacion a
JOIN fuente f ON f.id = a.fuente_id
WHERE f.fecha_dato IS NULL AND a.vigencia != 'Pendiente' AND a.historico = 0;
-- Excepción controlada: afirmaciones id=5,11,12,16,18 usan fuentes con fecha_dato.
-- Las afirmaciones con fecha_dato no-NULL SÍ pueden tener vigencia Vigente.

-- ── INV-5: exactamente 7 estados de evidencia presentes ───────
SELECT evidencia, COUNT(*) AS n FROM afirmacion GROUP BY evidencia ORDER BY evidencia;
-- Los 7 estados deben aparecer al menos una vez.

SELECT 'INV-5 Confirmado solo con fuente oficial' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM afirmacion a
JOIN fuente f ON f.id = a.fuente_id
WHERE a.evidencia = 'Confirmado por el cliente'
  AND f.tipo != 'oficial del cliente';

-- ── INV-6: versión histórica enlazada correctamente ───────────
SELECT 'INV-6 versión histórica sin anterior_id en v2' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM afirmacion
WHERE historico = 0 AND version > 1 AND anterior_id IS NULL;

SELECT 'INV-6 par de versiones' AS comprobacion,
       v1.id AS id_historico, v2.id AS id_vigente,
       v1.version AS version_v1, v2.version AS version_v2
FROM afirmacion v1
JOIN afirmacion v2 ON v2.anterior_id = v1.id
WHERE v1.historico = 1;

-- ── INV-8: personas simuladas con prefijo DEMO- ──────────────
SELECT 'INV-8 simuladas sin DEMO-' AS comprobacion,
       COUNT(*) AS debe_ser_0
FROM persona
WHERE simulada = 1 AND identificador NOT LIKE 'DEMO-%';

-- Sin campos correo ni teléfono (estructural; verificar con DESCRIBE)
-- DESCRIBE persona;

-- ── Distribución de evidencia y vigencia ─────────────────────
SELECT vigencia, COUNT(*) AS n FROM afirmacion WHERE historico = 0 GROUP BY vigencia;
-- Esperado: Vigente ≥1, Pendiente ≥1, Histórica ≥1

-- ── Prioridades de la matriz (D0 §F) ─────────────────────────
SELECT familia, nivel, prioridad
FROM celda_matriz
WHERE expediente_id = 1
ORDER BY FIELD(familia,'compras de bienes','contratos','materiales y almacenes'),
         FIELD(nivel,'gerencia','jefatura','profesional');

-- ── Expediente único por organización (R-10) ─────────────────
SELECT 'R-10 expedientes por organización' AS comprobacion,
       organizacion_id, COUNT(*) AS total
FROM expediente
GROUP BY organizacion_id
HAVING COUNT(*) > 1;
-- Resultado vacío = correcto