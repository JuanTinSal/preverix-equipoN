-- =============================================================
-- PREVERIX — Esquema MySQL (Día 2 · T-01)
-- Stack: PHP/MySQL sobre XAMPP
-- Nueve entidades; invariantes INV-1 a INV-8 aplicados.
-- =============================================================

CREATE DATABASE IF NOT EXISTS preverix
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE preverix;

-- ---------------------------------------------------------------
-- 1. ORGANIZACION
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS organizacion (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razon_social     VARCHAR(200) NOT NULL,
    nombre_comercial VARCHAR(200),
    alias_es         VARCHAR(100),
    alias_en         VARCHAR(100),
    dominio_oficial  VARCHAR(150)         -- INV-5: Confirmado por el cliente
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2. CARGO (separado de PERSONA — INV-3; INV-2: título original)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cargo (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id  INT UNSIGNED NOT NULL,
    sede             VARCHAR(100),
    area             VARCHAR(100),         -- INV-2: área obligatoria para deduplicar
    familia          ENUM('compras de bienes','contratos','materiales y almacenes'),
    nivel            ENUM('gerencia','jefatura','profesional'),
    titulo_original  VARCHAR(200) NOT NULL, -- INV-2: título tal como aparece en la fuente
    idioma           VARCHAR(30)  NOT NULL DEFAULT 'español',
    traduccion       VARCHAR(200),          -- INV-2: traducción al otro idioma
    FOREIGN KEY (organizacion_id) REFERENCES organizacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 3. PERSONA (INV-8: simulada exige DEMO- y nombre ficticio)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS persona (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identificador    VARCHAR(50)  NOT NULL UNIQUE, -- INV-8: único; DEMO-xxx si simulada
    nombre           VARCHAR(200) NOT NULL,
    simulada         TINYINT(1)   NOT NULL DEFAULT 0
    -- Sin campos de contacto personal (INV-8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 4. VINCULO (persona – cargo – organización; INV-3)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vinculo (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    persona_id       INT UNSIGNED NOT NULL,
    organizacion_id  INT UNSIGNED NOT NULL,
    cargo_id         INT UNSIGNED,          -- NULL permitido (INV-3)
    inicio           DATE,
    fin              DATE,
    FOREIGN KEY (persona_id)      REFERENCES persona(id),
    FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
    FOREIGN KEY (cargo_id)        REFERENCES cargo(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 5. FUENTE (INV-1: fuente requerida; INV-4: fecha_consulta NOT NULL)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fuente (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enlace_documento TEXT,
    autor            VARCHAR(200),
    seccion          VARCHAR(200),
    tipo             ENUM('oficial del cliente','externa','otra') NOT NULL DEFAULT 'externa', -- INV-5
    fecha_consulta   DATE NOT NULL,         -- INV-4
    fecha_dato       DATE                   -- INV-4: NULL implica vigencia Pendiente
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 6. EXPEDIENTE (único por organización — R-10)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS expediente (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizacion_id  INT UNSIGNED NOT NULL UNIQUE, -- R-10: un solo expediente
    oferta           VARCHAR(200),
    ruta             VARCHAR(100),
    objetivo         TEXT,
    idiomas          VARCHAR(100),
    profundidad      VARCHAR(100),
    modo             VARCHAR(100),
    formato          VARCHAR(100),
    FOREIGN KEY (organizacion_id) REFERENCES organizacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 7. AFIRMACION (INV-1: fuente_id NOT NULL; INV-6: versiones)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS afirmacion (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id        INT UNSIGNED NOT NULL,          -- INV-1: obligatoria
    expediente_id    INT UNSIGNED NOT NULL,
    sujeto_tipo      VARCHAR(50)  NOT NULL,           -- 'organizacion','cargo','persona'
    sujeto_id        INT UNSIGNED NOT NULL,
    atributo         VARCHAR(100) NOT NULL,
    valor            TEXT         NOT NULL,
    texto_literal    TEXT         NOT NULL,           -- cita obligatoria
    evidencia        ENUM(
                       'Confirmado por el cliente',
                       'Corroborado por fuentes independientes',
                       'Declarado por el profesional',
                       'Reportado por tercero',
                       'Sugerido por PREVERIX',
                       'Pendiente',
                       'En conflicto'
                     ) NOT NULL DEFAULT 'Pendiente',  -- INV-5
    vigencia         ENUM('Vigente','Pendiente','Histórica') NOT NULL DEFAULT 'Pendiente',
    version          INT UNSIGNED NOT NULL DEFAULT 1, -- INV-6
    anterior_id      INT UNSIGNED UNIQUE,              -- INV-6: UNIQUE; una sola cadena
    historico        TINYINT(1)   NOT NULL DEFAULT 0, -- INV-6
    FOREIGN KEY (fuente_id)      REFERENCES fuente(id),
    FOREIGN KEY (expediente_id)  REFERENCES expediente(id),
    FOREIGN KEY (anterior_id)    REFERENCES afirmacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 8. CELDA_MATRIZ (9 celdas: 3 familias × 3 niveles — R-14)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS celda_matriz (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expediente_id        INT UNSIGNED NOT NULL,
    familia              ENUM('compras de bienes','contratos','materiales y almacenes') NOT NULL,
    nivel                ENUM('gerencia','jefatura','profesional') NOT NULL,
    aplica               TINYINT(1)   NOT NULL DEFAULT 1,
    prioridad            ENUM('Alta','Media','Baja') NOT NULL DEFAULT 'Media',
    estado_investigacion ENUM('pendiente','en progreso','completo') NOT NULL DEFAULT 'pendiente',
    motivo               TEXT,
    UNIQUE KEY uk_expediente_familia_nivel (expediente_id, familia, nivel), -- una celda por combinación
    FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 9. ACCION (R-08, R-15: plan y estrategia)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS accion (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expediente_id    INT UNSIGNED NOT NULL,
    paso             TEXT         NOT NULL,
    responsable      VARCHAR(200),
    fecha            DATE,
    canal            VARCHAR(200),
    estado           ENUM('pendiente','en gestión','completado','bloqueado','no requerido') NOT NULL DEFAULT 'pendiente',
    cargo_id         INT UNSIGNED,          -- NULL para tareas sin hecho atribuido
    fuente_id        INT UNSIGNED,          -- NULL para tareas sin hecho atribuido
    pertinencia      ENUM('alta','media','baja'),
    confianza        ENUM('alta','media','baja'),
    FOREIGN KEY (expediente_id) REFERENCES expediente(id),
    FOREIGN KEY (cargo_id)      REFERENCES cargo(id),
    FOREIGN KEY (fuente_id)     REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
