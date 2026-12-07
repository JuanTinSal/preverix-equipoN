<?php
/**
 * PREVERIX — src/expediente.php
 * Lógica de negocio para la Pantalla P1: Ficha del expediente.
 * Requisitos: R-09 (registro mínimo), R-10 (único por organización).
 * Invariantes: INV-1 (fuente no aplica aquí), INV-3 (org separada).
 *
 * Funciones exportadas:
 *   obtener_organizacion($pdo)   → array|false
 *   obtener_expediente($pdo)     → array|false
 *   guardar_expediente($pdo, $datos) → ['ok'=>bool, 'mensaje'=>string, 'errores'=>array]
 */

/**
 * Devuelve la organización base (id=1, Minera Las Bambas).
 * Usa sentencia preparada aunque sea búsqueda por PK fija, para consistencia.
 */
function obtener_organizacion(PDO $pdo): array|false
{
    $stmt = $pdo->prepare('SELECT id, razon_social, nombre_comercial, alias_es, pais, dominio_oficial
                           FROM organizacion WHERE id = ?');
    $stmt->execute([1]);                       // id=1 es la única org. del PMV (R-10)
    return $stmt->fetch();
}

/**
 * Devuelve el expediente activo de la organización id=1, o false si no existe.
 */
function obtener_expediente(PDO $pdo): array|false
{
    $stmt = $pdo->prepare(
        'SELECT id, organizacion_id, oferta, pais, ruta, objetivo,
                idiomas, profundidad, modo, formato
         FROM expediente
         WHERE organizacion_id = ?
         LIMIT 1'
    );
    $stmt->execute([1]);
    return $stmt->fetch();
}

/**
 * Valida y persiste el expediente (INSERT o UPDATE).
 *
 * Validación servidor — R-09:
 *   - cliente (organizacion_id), pais, oferta y objetivo son obligatorios.
 * Restricción R-10:
 *   - Solo se permite un expediente por organización (UNIQUE en BD).
 *   - En INSERT detecta la colisión; en UPDATE actualiza el existente.
 *
 * @param  PDO   $pdo
 * @param  array $datos  Campos del formulario ya saneados
 * @return array ['ok'=>bool, 'mensaje'=>string, 'errores'=>array<string,string>]
 */
function guardar_expediente(PDO $pdo, array $datos): array
{
    // ── Validación servidor (R-09) ────────────────────────────
    $errores = [];

    if (trim($datos['oferta'] ?? '') === '') {
        $errores['oferta'] = 'El campo Oferta es obligatorio.';
    }
    if (trim($datos['pais'] ?? '') === '') {
        $errores['pais'] = 'El campo País es obligatorio.';
    }
    if (trim($datos['objetivo'] ?? '') === '') {
        $errores['objetivo'] = 'El campo Objetivo comercial es obligatorio.';
    }
    // cliente siempre es 1 (Minera Las Bambas) en el PMV; se valida existencia
    $stmt_org = $pdo->prepare('SELECT id FROM organizacion WHERE id = ?');
    $stmt_org->execute([1]);
    if (!$stmt_org->fetch()) {
        $errores['cliente'] = 'La organización base no existe. Ejecuta el seed primero.';
    }

    if (!empty($errores)) {
        return ['ok' => false, 'mensaje' => 'Corrige los errores marcados.', 'errores' => $errores];
    }

    // ── Valores a persistir ───────────────────────────────────
    $oferta      = trim($datos['oferta']);
    $pais_val    = trim($datos['pais']);
    $ruta        = trim($datos['ruta']        ?? 'R01');
    $objetivo    = trim($datos['objetivo']);
    $idiomas     = trim($datos['idiomas']     ?? 'español, inglés');
    $profundidad = trim($datos['profundidad'] ?? 'estándar');
    $modo        = 'desde cero';    // R-10: fijo por decisión del reto
    $formato     = 'PDF';           // R-10: fijo por decisión del reto

    // ── Detectar si ya existe (R-10) ──────────────────────────
    $existente = obtener_expediente($pdo);

    try {
        if ($existente) {
            // UPDATE — no crea segundo expediente (R-10)
            $sql = 'UPDATE expediente
                    SET oferta=?, pais=?, ruta=?, objetivo=?, idiomas=?, profundidad=?, modo=?, formato=?
                    WHERE organizacion_id=?';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$oferta, $pais_val, $ruta, $objetivo, $idiomas, $profundidad, $modo, $formato, 1]);
            $mensaje = 'Ficha actualizada correctamente.';
        } else {
            // INSERT — primer expediente para esta organización
            $sql = 'INSERT INTO expediente
                        (organizacion_id, oferta, pais, ruta, objetivo, idiomas, profundidad, modo, formato)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([1, $oferta, $pais_val, $ruta, $objetivo, $idiomas, $profundidad, $modo, $formato]);
            $mensaje = 'Ficha creada correctamente.';
        }
    } catch (PDOException $e) {
        // Captura colisión UNIQUE (R-10) u otro error de BD
        error_log('[PREVERIX] guardar_expediente: ' . $e->getMessage());
        if ($e->getCode() === '23000') {
            return ['ok' => false,
                    'mensaje' => 'Ya existe un expediente para esta organización (R-10).',
                    'errores' => []];
        }
        return ['ok' => false, 'mensaje' => 'Error al guardar. Consulta el log.', 'errores' => []];
    }

    return ['ok' => true, 'mensaje' => $mensaje, 'errores' => []];
}