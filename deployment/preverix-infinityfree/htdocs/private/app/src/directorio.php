<?php
/**
 * PREVERIX — src/directorio.php  (Día 3 · P2)
 * Lógica de negocio para la Pantalla P2: Directorio de cargos y personas.
 *
 * Requisitos cubiertos:
 *   R-02  Cargo, persona y vínculo son entidades separadas (INV-3)
 *   R-03  Búsqueda sin resultado → vacío declarado, no inexistencia
 *   R-04  Confirmado por el cliente solo con fuente oficial (INV-5)
 *   R-11  Título original + idioma + traducción separados (INV-2)
 *
 * Invariantes clave:
 *   INV-2  titulo_original / idioma / traduccion siempre presentes
 *   INV-3  LEFT JOIN garantiza cargos sin titular y personas sin cargo
 *   INV-5  degradación de evidencia si fuente no es oficial del cliente
 *   INV-8  identificador DEMO- y bandera simulada visibles en la vista
 */

// ── Constantes de dominio ────────────────────────────────────
const FAMILIAS   = ['compras de bienes', 'contratos', 'materiales y almacenes'];
const NIVELES    = ['gerencia', 'jefatura', 'profesional'];
const EVIDENCIAS = [
    'Confirmado por el cliente',
    'Corroborado por fuentes independientes',
    'Declarado por el profesional',
    'Reportado por tercero',
    'Sugerido por PREVERIX',
    'Pendiente',
    'En conflicto',
];
const VIGENCIAS  = ['Vigente', 'Pendiente', 'Histórica'];

/**
 * Aplica la regla INV-5 / R-04:
 * "Confirmado por el cliente" solo es válido si la fuente es de tipo
 * 'oficial del cliente'. En cualquier otro caso se degrada a 'Pendiente'.
 *
 * @param  string      $evidencia   valor almacenado en afirmacion.evidencia
 * @param  string|null $fuente_tipo valor de fuente.tipo
 * @return string evidencia validada
 */
function validar_evidencia_r04(string $evidencia, ?string $fuente_tipo): string
{
    if ($evidencia === 'Confirmado por el cliente'
        && $fuente_tipo !== 'oficial del cliente') {
        return 'Pendiente';   // INV-5 / R-04: degradación
    }
    return $evidencia;
}

/**
 * Aplica INV-4: sin fecha del dato no se puede afirmar que esté vigente.
 */
function validar_vigencia_inv4(?string $vigencia, ?string $fecha_dato): string
{
    if ($vigencia !== 'Histórica' && $fecha_dato === null) {
        return 'Pendiente';
    }

    return $vigencia ?? 'Pendiente';
}

/**
 * Construye la consulta de CARGOS con filtros dinámicos.
 * Usa LEFT JOIN en vínculos y afirmaciones para NO ocultar:
 *   - Cargos sin titular (INV-3)
 *   - Cargos sin afirmación aún
 * Solo muestra la afirmación vigente más reciente por cargo.
 *
 * @param  PDO   $pdo
 * @param  array $filtros  ['familia','nivel','evidencia','vigencia','q','historico']
 * @return array filas
 */
function listar_cargos(PDO $pdo, array $filtros): array
{
    $params = [1];   // organizacion_id = 1

    // Subconsulta: afirmación vigente más reciente por cargo
    // LEFT JOIN garantiza que cargos sin afirmación sigan apareciendo (INV-3)
    $sql = "
        SELECT
            c.id              AS cargo_id,
            c.titulo_original,
            c.idioma,
            c.traduccion,
            c.sede,
            c.area,
            c.familia,
            c.nivel,
            c.simulado,
            -- Titular: persona con vínculo activo (fin IS NULL o fin >= hoy)
            -- LEFT JOIN: cargo sin titular sigue apareciendo (INV-3 / R-02)
            p.id              AS persona_id,
            p.identificador   AS persona_identificador,
            p.nombre          AS persona_nombre,
            p.simulada        AS persona_simulada,
            v.inicio          AS vinculo_inicio,
            v.fin             AS vinculo_fin,
            -- Afirmación vigente más reciente (historico=0)
            a.id              AS af_id,
            a.evidencia       AS af_evidencia,
            a.vigencia        AS af_vigencia,
            a.atributo        AS af_atributo,
            a.valor           AS af_valor,
            a.version         AS af_version,
            f.tipo            AS fuente_tipo,
            f.fecha_dato      AS fuente_fecha_dato,
            f.id              AS fuente_id,
            f.enlace_documento AS fuente_enlace,
            f.autor           AS fuente_autor,
            f.fecha_consulta  AS fuente_fecha_consulta
        FROM cargo c
        -- Titular activo (cargo_id NOT NULL, fin IS NULL = vigente)
        LEFT JOIN vinculo v
            ON  v.cargo_id        = c.id
            AND v.organizacion_id = c.organizacion_id
            AND (v.fin IS NULL OR v.fin >= CURDATE())
        LEFT JOIN persona p  ON p.id = v.persona_id
        -- Afirmación más reciente sobre este cargo (historico=0)
        LEFT JOIN afirmacion a
            ON  a.sujeto_tipo = 'cargo'
            AND a.sujeto_id   = c.id
            AND a.historico   = 0
            AND a.id = (
                SELECT MAX(a2.id)
                FROM afirmacion a2
                WHERE a2.sujeto_tipo = 'cargo'
                  AND a2.sujeto_id   = c.id
                  AND a2.historico   = 0
            )
        LEFT JOIN fuente f ON f.id = a.fuente_id
        WHERE c.organizacion_id = ?
    ";

    // ── Filtros opcionales (todos con sentencias preparadas) ──

    // Búsqueda de texto
    if (!empty($filtros['q'])) {
        $sql .= ' AND (c.titulo_original LIKE ? OR c.traduccion LIKE ?
                       OR c.area LIKE ? OR c.sede LIKE ?)';
        $like = '%' . $filtros['q'] . '%';
        array_push($params, $like, $like, $like, $like);
    }

    // Familia (ENUM validado antes de llegar aquí)
    if (!empty($filtros['familia']) && in_array($filtros['familia'], FAMILIAS, true)) {
        $sql .= ' AND c.familia = ?';
        $params[] = $filtros['familia'];
    }

    // Nivel
    if (!empty($filtros['nivel']) && in_array($filtros['nivel'], NIVELES, true)) {
        $sql .= ' AND c.nivel = ?';
        $params[] = $filtros['nivel'];
    }

    // Evidencia (filtro post-query para Confirmado — ver nota abajo)
    // Se pasa a PHP para aplicar degradación INV-5 antes de filtrar.
    // La columna se filtra en PHP tras validar_evidencia_r04().

    $sql .= ' ORDER BY c.familia, c.nivel, c.id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    // ── Aplicar degradación INV-5 en PHP y filtro de evidencia ──
    $evidencia_filtro = $filtros['evidencia'] ?? '';
    $resultado = [];

    foreach ($filas as $fila) {
        $ev = validar_evidencia_r04(
            $fila['af_evidencia'] ?? 'Pendiente',
            $fila['fuente_tipo']
        );
        $fila['evidencia_validada'] = $ev;
        $vigencia = validar_vigencia_inv4(
            $fila['af_vigencia'] ?? null,
            $fila['fuente_fecha_dato']
        );
        $fila['vigencia_validada'] = $vigencia;

        // Aplicar filtro de evidencia post-degradación
        if ($evidencia_filtro !== ''
            && in_array($evidencia_filtro, EVIDENCIAS, true)
            && $ev !== $evidencia_filtro) {
            continue;
        }

        if (!empty($filtros['vigencia'])
            && in_array($filtros['vigencia'], VIGENCIAS, true)
            && $vigencia !== $filtros['vigencia']) {
            continue;
        }

        $resultado[] = $fila;
    }

    return $resultado;
}

/**
 * Lista personas con su vínculo actual (si existe) y su afirmación vigente.
 * LEFT JOIN en vínculo → personas sin cargo conocido visibles (INV-3 / R-02).
 *
 * @param  PDO   $pdo
 * @param  array $filtros  ['q','familia','nivel','evidencia','vigencia']
 * @return array filas
 */
function listar_personas(PDO $pdo, array $filtros): array
{
    $params = [1, 1];   // vínculo activo y alcance de personas de la organización

    $sql = "
        SELECT
            p.id,
            p.identificador,
            p.nombre,
            p.simulada,
            -- Cargo actual (LEFT JOIN: persona sin cargo sigue apareciendo — INV-3)
            c.id              AS cargo_id,
            c.titulo_original AS cargo_titulo,
            c.familia         AS cargo_familia,
            c.nivel           AS cargo_nivel,
            v.inicio          AS vinculo_inicio,
            v.fin             AS vinculo_fin,
            -- Afirmación vigente más reciente sobre esta persona
            a.id              AS af_id,
            a.evidencia       AS af_evidencia,
            a.vigencia        AS af_vigencia,
            a.atributo        AS af_atributo,
            a.valor           AS af_valor,
            f.tipo            AS fuente_tipo,
            f.fecha_dato      AS fuente_fecha_dato,
            f.id              AS fuente_id,
            f.enlace_documento AS fuente_enlace,
            f.autor           AS fuente_autor,
            f.fecha_consulta  AS fuente_fecha_consulta
        FROM persona p
        -- Vínculo activo (LEFT JOIN: persona sin vínculo sigue apareciendo — INV-3)
        LEFT JOIN vinculo v
            ON  v.persona_id      = p.id
            AND v.organizacion_id = ?
            AND (v.fin IS NULL OR v.fin >= CURDATE())
        LEFT JOIN cargo c
            ON  c.id = v.cargo_id
            AND c.organizacion_id = v.organizacion_id
        -- Afirmación más reciente sobre esta persona
        LEFT JOIN afirmacion a
            ON  a.sujeto_tipo = 'persona'
            AND a.sujeto_id   = p.id
            AND a.historico   = 0
            AND a.id = (
                SELECT MAX(a2.id)
                FROM afirmacion a2
                WHERE a2.sujeto_tipo = 'persona'
                  AND a2.sujeto_id   = p.id
                  AND a2.historico   = 0
            )
        LEFT JOIN fuente f ON f.id = a.fuente_id
        WHERE (
            EXISTS (
                SELECT 1 FROM vinculo v2
                WHERE v2.persona_id = p.id AND v2.organizacion_id = ?
            ) OR NOT EXISTS (
                SELECT 1 FROM vinculo v3 WHERE v3.persona_id = p.id
            )
        )
    ";

    // Texto libre
    if (!empty($filtros['q'])) {
        $sql .= ' AND (p.nombre LIKE ? OR p.identificador LIKE ?)';
        $like = '%' . $filtros['q'] . '%';
        array_push($params, $like, $like);
    }

    if (!empty($filtros['familia']) && in_array($filtros['familia'], FAMILIAS, true)) {
        $sql .= ' AND c.familia = ?';
        $params[] = $filtros['familia'];
    }

    if (!empty($filtros['nivel']) && in_array($filtros['nivel'], NIVELES, true)) {
        $sql .= ' AND c.nivel = ?';
        $params[] = $filtros['nivel'];
    }

    $sql .= ' ORDER BY p.simulada ASC, p.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    // Aplicar degradación INV-5 y filtro de evidencia
    $evidencia_filtro = $filtros['evidencia'] ?? '';
    $resultado = [];

    foreach ($filas as $fila) {
        $ev = validar_evidencia_r04(
            $fila['af_evidencia'] ?? 'Pendiente',
            $fila['fuente_tipo']
        );
        $fila['evidencia_validada'] = $ev;
        $vigencia = validar_vigencia_inv4(
            $fila['af_vigencia'] ?? null,
            $fila['fuente_fecha_dato']
        );
        $fila['vigencia_validada'] = $vigencia;

        if ($evidencia_filtro !== ''
            && in_array($evidencia_filtro, EVIDENCIAS, true)
            && $ev !== $evidencia_filtro) {
            continue;
        }

        if (!empty($filtros['vigencia'])
            && in_array($filtros['vigencia'], VIGENCIAS, true)
            && $vigencia !== $filtros['vigencia']) {
            continue;
        }

        $resultado[] = $fila;
    }

    return $resultado;
}

/**
 * Registra en la tabla accion el intento de búsqueda vacío (R-03).
 * Permite auditar qué se buscó y cuándo, sin afirmar inexistencia.
 *
 * @param PDO    $pdo
 * @param string $termino   texto buscado
 * @param string $seccion   'cargos' | 'personas'
 */
function registrar_vacio_busqueda(PDO $pdo, string $termino, string $seccion): void
{
    // Solo registrar si existe el expediente (id=1)
    $check = $pdo->prepare('SELECT id FROM expediente WHERE organizacion_id = 1 LIMIT 1');
    $check->execute();
    if (!$check->fetch()) return;

    $paso = sprintf(
        'Búsqueda sin resultado en %s: "%s" — sin evidencia registrada (no implica inexistencia)',
        $seccion,
        mb_substr($termino, 0, 100)   // limitar longitud
    );

    $stmt = $pdo->prepare(
        "INSERT INTO accion (expediente_id, paso, fecha, estado)
         VALUES (1, ?, CURDATE(), 'pendiente')"
    );
    $stmt->execute([$paso]);
}