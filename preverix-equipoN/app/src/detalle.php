<?php
/**
 * PREVERIX — src/detalle.php  (Día 3 · P3)
 * Lógica de negocio para la Pantalla P3: Detalle con evidencia.
 *
 * Requisitos cubiertos:
 *   R-02   Cargo, persona y vínculo son entidades separadas (INV-3)
 *   R-04   Confirmado por el cliente solo con fuente oficial  (INV-5)
 *   R-11   Título original + idioma + traducción separados    (INV-2)
 *   R-16   Historial de versiones: versión anterior marcada histórica (INV-6)
 *
 * Invariantes:
 *   INV-2  Tres campos distintos: titulo_original / idioma / traduccion
 *   INV-3  LEFT JOIN: vínculo y titular opcionales; cargo ≠ persona
 *   INV-4  fecha_dato NULL → vigencia forzada a Pendiente
 *   INV-5  degradación de evidencia si fuente ≠ oficial del cliente
 *   INV-6  anterior_id UNIQUE; historico=1 en versiones previas
 *   INV-8  identificador DEMO- y bandera simulada visibles
 */

// ── Tipos válidos que esta pantalla acepta ───────────────────
const DETALLE_TIPOS = ['cargo', 'persona'];

/**
 * Carga la cabecera de un CARGO:
 * datos propios + titular activo (LEFT JOIN, puede ser NULL — INV-3).
 *
 * @param  PDO $pdo
 * @param  int $id
 * @return array|false
 */
function cargar_cargo(PDO $pdo, int $id): array|false
{
    // INV-2: titulo_original, idioma y traduccion siempre en columnas separadas
    $sql = "
        SELECT
            c.id,
            c.titulo_original,     -- INV-2: texto tal como aparece en la fuente
            c.idioma,              -- INV-2: idioma del título original
            c.traduccion,          -- INV-2: traducción al otro idioma (campo separado)
            c.sede,
            c.area,
            c.familia,
            c.nivel,
            c.simulado,
            o.razon_social         AS org_nombre,
            o.dominio_oficial      AS org_dominio,
            -- Titular activo (LEFT JOIN — cargo sin titular sigue cargando — INV-3)
            p.id                   AS titular_id,
            p.identificador        AS titular_identificador,
            p.nombre               AS titular_nombre,
            p.simulada             AS titular_simulada,
            v.id                   AS vinculo_id,
            v.inicio               AS vinculo_inicio,
            v.fin                  AS vinculo_fin
        FROM cargo c
        JOIN organizacion o ON o.id = c.organizacion_id
        -- Vínculo activo más reciente (LEFT JOIN — INV-3)
        LEFT JOIN vinculo v
            ON  v.cargo_id        = c.id
            AND v.organizacion_id = c.organizacion_id
            AND (v.fin IS NULL OR v.fin >= CURDATE())
        LEFT JOIN persona p ON p.id = v.persona_id
        WHERE c.id = ?
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Carga la cabecera de una PERSONA:
 * datos propios + cargo actual (LEFT JOIN, puede ser NULL — INV-3).
 *
 * @param  PDO $pdo
 * @param  int $id
 * @return array|false
 */
function cargar_persona(PDO $pdo, int $id): array|false
{
    // Sin campos de correo ni teléfono — INV-8
    $sql = "
        SELECT
            p.id,
            p.identificador,       -- INV-8: prefijo DEMO- si simulada
            p.nombre,
            p.simulada,            -- INV-8: bandera de simulación
            -- Cargo actual (LEFT JOIN — persona sin cargo sigue cargando — INV-3)
            c.id                   AS cargo_id,
            c.titulo_original      AS cargo_titulo,    -- INV-2
            c.idioma               AS cargo_idioma,    -- INV-2
            c.traduccion           AS cargo_traduccion, -- INV-2
            c.familia              AS cargo_familia,
            c.nivel                AS cargo_nivel,
            c.sede                 AS cargo_sede,
            c.area                 AS cargo_area,
            v.id                   AS vinculo_id,
            v.inicio               AS vinculo_inicio,
            v.fin                  AS vinculo_fin,
            o.razon_social         AS org_nombre
        FROM persona p
        LEFT JOIN vinculo v
            ON  v.persona_id      = p.id
            AND (v.fin IS NULL OR v.fin >= CURDATE())
        LEFT JOIN cargo c
            ON  c.id = v.cargo_id
            AND c.organizacion_id = v.organizacion_id
        LEFT JOIN organizacion o ON o.id = c.organizacion_id
        WHERE p.id = ?
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Carga TODAS las afirmaciones de un sujeto, vigentes e históricas.
 * Ordena: primero vigentes (historico=0) por versión desc,
 *         luego históricas (historico=1) por versión desc.
 * Incluye datos completos de fuente para mostrar INV-4 (fecha_dato).
 *
 * @param  PDO    $pdo
 * @param  string $tipo  'cargo' | 'persona' | 'organizacion'
 * @param  int    $id    sujeto_id
 * @return array
 */
function cargar_afirmaciones(PDO $pdo, string $tipo, int $id): array
{
    // INV-1: fuente_id NOT NULL (garantizado por schema; aquí solo leemos)
    // INV-4: traemos fecha_dato para mostrar vigencia Pendiente cuando es NULL
    // INV-6: anterior_id y version para mostrar historial de versiones
    $sql = "
        SELECT
            a.id,
            a.atributo,
            a.valor,
            a.texto_literal,          -- cita literal obligatoria
            a.evidencia,
            a.vigencia,
            a.version,                -- INV-6
            a.anterior_id,            -- INV-6: encadenamiento de versiones
            a.historico,              -- INV-6: 1 = versión superada
            -- Fuente completa (INV-1: siempre existe; INV-4: fecha_dato puede ser NULL)
            f.id                AS fuente_id,
            f.tipo              AS fuente_tipo,
            f.autor             AS fuente_autor,
            f.seccion           AS fuente_seccion,
            f.enlace_documento  AS fuente_enlace,
            f.fecha_consulta,         -- INV-4: obligatoria (NOT NULL en BD)
            f.fecha_dato,             -- INV-4: NULL → vigencia debe ser Pendiente
            f.simulada          AS fuente_simulada
        FROM afirmacion a
        JOIN fuente f ON f.id = a.fuente_id   -- JOIN (no LEFT): fuente_id NOT NULL — INV-1
        WHERE a.sujeto_tipo = ?
          AND a.sujeto_id   = ?
        ORDER BY
            a.historico ASC,     -- vigentes primero
            a.version   DESC,    -- más recientes arriba
            a.id        DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tipo, $id]);
    $filas = $stmt->fetchAll();

    // INV-4 / INV-5: aplicar reglas de vigencia y evidencia en PHP
    foreach ($filas as &$f) {
        // INV-4: si fecha_dato es NULL, forzar vigencia Pendiente
        if ($f['fecha_dato'] === null) {
            $f['vigencia_mostrar'] = 'Pendiente';
            $f['vigencia_forzada'] = true;   // bandera para explicar en la vista
        } else {
            $f['vigencia_mostrar'] = $f['vigencia'];
            $f['vigencia_forzada'] = false;
        }

        // INV-5 / R-04: degradar Confirmado si fuente no es oficial
        if ($f['evidencia'] === 'Confirmado por el cliente'
            && $f['fuente_tipo'] !== 'oficial del cliente') {
            $f['evidencia_mostrar'] = 'Pendiente';
            $f['evidencia_degradada'] = true;
        } else {
            $f['evidencia_mostrar'] = $f['evidencia'];
            $f['evidencia_degradada'] = false;
        }
    }
    unset($f);

    return $filas;
}

/**
 * Carga la cadena de versiones de una afirmación específica (INV-6).
 * Recorre anterior_id hacia atrás para obtener el historial completo.
 *
 * @param  PDO $pdo
 * @param  int $af_id  ID de la afirmación vigente
 * @return array  versiones ordenadas de más antigua a más reciente
 */
function cadena_versiones(PDO $pdo, int $af_id): array
{
    $stmt = $pdo->prepare("
        SELECT a.id, a.version, a.valor, a.historico, a.anterior_id,
               a.atributo, a.sujeto_tipo, a.sujeto_id, f.fecha_consulta
        FROM afirmacion a
        JOIN fuente f ON f.id = a.fuente_id
        WHERE a.id = ?
    ");
    $stmt->execute([$af_id]);
    $actual = $stmt->fetch();
    if (!$actual) {
        return [];
    }

    $buscar_padre = $pdo->prepare("
        SELECT a.id, a.version, a.valor, a.historico, a.anterior_id,
               a.atributo, a.sujeto_tipo, a.sujeto_id, f.fecha_consulta
        FROM afirmacion a
        JOIN fuente f ON f.id = a.fuente_id
        WHERE a.id = ?
          AND a.sujeto_tipo = ?
          AND a.sujeto_id = ?
          AND a.atributo = ?
    ");
    $visitados = [];
    $pasos = 0;

    while ($actual['anterior_id'] !== null && $pasos < 20) {
        $visitados[] = (string)$actual['id'];
        $buscar_padre->execute([
            $actual['anterior_id'],
            $actual['sujeto_tipo'],
            $actual['sujeto_id'],
            $actual['atributo'],
        ]);
        $padre = $buscar_padre->fetch();
        if (!$padre || in_array((string)$padre['id'], $visitados, true)) {
            break;
        }
        $actual = $padre;
        $pasos++;
    }

    $cadena = [$actual];
    $visitados = [(string)$actual['id']];
    $buscar_hijo = $pdo->prepare("
        SELECT a.id, a.version, a.valor, a.historico, a.anterior_id,
               a.atributo, a.sujeto_tipo, a.sujeto_id,
               f.fecha_consulta, f.autor AS fuente_autor
        FROM afirmacion a
        JOIN fuente f ON f.id = a.fuente_id
        WHERE a.anterior_id = ?
          AND a.sujeto_tipo = ?
          AND a.sujeto_id = ?
          AND a.atributo = ?
        LIMIT 1
    ");

    while ($pasos < 20) {
        $buscar_hijo->execute([
            $actual['id'],
            $actual['sujeto_tipo'],
            $actual['sujeto_id'],
            $actual['atributo'],
        ]);
        $hijo = $buscar_hijo->fetch();
        if (!$hijo || in_array((string)$hijo['id'], $visitados, true)) {
            break;
        }
        $cadena[] = $hijo;
        $visitados[] = (string)$hijo['id'];
        $actual = $hijo;
        $pasos++;
    }

    return $cadena;
}