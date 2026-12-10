<?php
/**
 * Persistencia de afirmaciones P4.
 */

const AFIRMACION_P4_TIPOS = ['organizacion', 'cargo', 'persona'];
const AFIRMACION_P4_EVIDENCIAS = [
    'Confirmado por el cliente',
    'Corroborado por fuentes independientes',
    'Declarado por el profesional',
    'Reportado por tercero',
    'Sugerido por PREVERIX',
    'Pendiente',
    'En conflicto',
];
const AFIRMACION_P4_VIGENCIAS = ['Vigente', 'Pendiente', 'Histórica'];

function listar_opciones_afirmacion(PDO $pdo): array
{
    $stmt_expediente = $pdo->prepare(
        'SELECT organizacion_id FROM expediente ORDER BY id LIMIT 1'
    );
    $stmt_expediente->execute();
    $organizacion_id = $stmt_expediente->fetchColumn();
    if ($organizacion_id === false) {
        return [
            'organizaciones' => [],
            'cargos' => [],
            'personas' => [],
            'fuentes' => [],
        ];
    }

    $consultas = [
        'organizaciones' => [
            'SELECT id, razon_social AS nombre FROM organizacion WHERE id = ? ORDER BY razon_social',
            [(int)$organizacion_id],
        ],
        'cargos' => [
            'SELECT id, titulo_original AS nombre, simulado FROM cargo
             WHERE organizacion_id = ? ORDER BY titulo_original',
            [(int)$organizacion_id],
        ],
        'personas' => [
            'SELECT p.id, p.identificador, p.nombre, p.simulada
             FROM persona p
             WHERE EXISTS (
                 SELECT 1 FROM vinculo v
                 WHERE v.persona_id = p.id AND v.organizacion_id = ?
             ) OR NOT EXISTS (
                 SELECT 1 FROM vinculo v2 WHERE v2.persona_id = p.id
             )
             ORDER BY p.nombre',
            [(int)$organizacion_id],
        ],
        'fuentes' => [
            'SELECT id, autor, tipo, fecha_consulta, fecha_dato, simulada, enlace_documento
             FROM fuente ORDER BY id DESC',
            [],
        ],
    ];

    $opciones = [];
    foreach ($consultas as $nombre => $consulta) {
        $stmt = $pdo->prepare($consulta[0]);
        $stmt->execute($consulta[1]);
        $opciones[$nombre] = $stmt->fetchAll();
    }

    return $opciones;
}

function cargar_afirmacion_p4(PDO $pdo, int $id): array|false
{
    $stmt = $pdo->prepare(
        'SELECT a.id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor,
                a.texto_literal, a.evidencia, a.vigencia, a.version,
                a.historico, a.fuente_id, f.autor AS fuente_autor
         FROM afirmacion a
         JOIN fuente f ON f.id = a.fuente_id
         WHERE a.id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);

    return $stmt->fetch();
}

/**
 * Crea una afirmación o una nueva versión de la afirmación vigente.
 * La actualización de la versión anterior solo cambia historico y se
 * ejecuta en la misma transacción que la inserción de su sucesora.
 */
function guardar_afirmacion_p4(PDO $pdo, array $entrada): array
{
    try {
        $pdo->beginTransaction();

        $modo = $entrada['modo'] ?? 'nueva';
        if (!in_array($modo, ['nueva', 'corregir'], true)) {
            throw new InvalidArgumentException('El modo de registro no es válido.');
        }

        $corregir_id = filter_var(
            $entrada['af_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $corregir_id = $corregir_id === false ? 0 : (int)$corregir_id;
        if (($modo === 'corregir' && $corregir_id === 0)
            || ($modo === 'nueva' && $corregir_id > 0)) {
            throw new InvalidArgumentException('El identificador de corrección no coincide con el modo seleccionado.');
        }
        $anterior = null;

        if ($modo === 'corregir') {
            $bloqueo = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? ' FOR UPDATE'
                : '';
            $stmt_anterior = $pdo->prepare(
                'SELECT id, sujeto_tipo, sujeto_id, atributo, valor, version, historico
                 FROM afirmacion WHERE id = ?' . $bloqueo
            );
            $stmt_anterior->execute([$corregir_id]);
            $anterior = $stmt_anterior->fetch();

            if (!$anterior) {
                throw new InvalidArgumentException('La afirmación que intentas corregir no existe.');
            }
            if ((int)$anterior['historico'] === 1) {
                throw new InvalidArgumentException('Esta afirmación ya es histórica; corrige su versión vigente.');
            }

            $sujeto = $anterior['sujeto_tipo'] . ':' . $anterior['sujeto_id'];
            if (($entrada['sujeto'] ?? '') !== $sujeto) {
                throw new InvalidArgumentException('No se puede cambiar el sujeto al corregir una afirmación.');
            }
            if (trim((string)($entrada['atributo'] ?? '')) !== $anterior['atributo']) {
                throw new InvalidArgumentException('No se puede cambiar el atributo al crear una nueva versión.');
            }
        } else {
            $sujeto = trim((string)($entrada['sujeto'] ?? ''));
        }

        if (!preg_match('/^(organizacion|cargo|persona):([1-9][0-9]*)$/D', $sujeto, $partes)
            || !in_array($partes[1], AFIRMACION_P4_TIPOS, true)) {
            throw new InvalidArgumentException('Selecciona un sujeto válido.');
        }
        $sujeto_tipo = $partes[1];
        $sujeto_id = (int)$partes[2];
        $atributo = trim((string)($entrada['atributo'] ?? ''));
        $valor = trim((string)($entrada['valor'] ?? ''));
        $texto_literal = trim((string)($entrada['texto_literal'] ?? ''));
        $fuente_id = filter_var(
            $entrada['fuente_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $evidencia = trim((string)($entrada['evidencia'] ?? ''));
        $vigencia_solicitada = trim((string)($entrada['vigencia'] ?? ''));

        if ($fuente_id === false || $fuente_id === null) {
            error_log('[PREVERIX][INV-1] Afirmación rechazada: fuente obligatoria ausente.');
            throw new InvalidArgumentException('La fuente es obligatoria. No se guardó la afirmación (INV-1).');
        }
        if ($atributo === '' || mb_strlen($atributo) > 100 || $valor === '' || $texto_literal === '') {
            throw new InvalidArgumentException('Atributo (máx. 100 caracteres), valor y cita literal son obligatorios.');
        }
        if (!in_array($evidencia, AFIRMACION_P4_EVIDENCIAS, true)) {
            throw new InvalidArgumentException('El estado de evidencia no es válido.');
        }
        if (!in_array($vigencia_solicitada, AFIRMACION_P4_VIGENCIAS, true)) {
            throw new InvalidArgumentException('El estado de vigencia no es válido.');
        }

        $stmt_expediente = $pdo->prepare(
            'SELECT id, organizacion_id FROM expediente ORDER BY id LIMIT 1'
        );
        $stmt_expediente->execute();
        $expediente = $stmt_expediente->fetch();
        if (!$expediente) {
            throw new InvalidArgumentException('No hay un expediente activo para registrar la afirmación.');
        }
        $expediente_id = (int)$expediente['id'];
        $organizacion_id = (int)$expediente['organizacion_id'];

        $consulta_sujeto = match ($sujeto_tipo) {
            'organizacion' => ['SELECT id FROM organizacion WHERE id = ?', [$sujeto_id]],
            'cargo' => [
                'SELECT id FROM cargo WHERE id = ? AND organizacion_id = ?',
                [$sujeto_id, $organizacion_id],
            ],
            'persona' => [
                'SELECT p.id, p.simulada FROM persona p
                 WHERE p.id = ? AND (
                     EXISTS (
                         SELECT 1 FROM vinculo v
                         WHERE v.persona_id = p.id AND v.organizacion_id = ?
                     ) OR NOT EXISTS (
                         SELECT 1 FROM vinculo v2 WHERE v2.persona_id = p.id
                     )
                 )',
                [$sujeto_id, $organizacion_id],
            ],
        };
        $stmt_sujeto = $pdo->prepare($consulta_sujeto[0]);
        $stmt_sujeto->execute($consulta_sujeto[1]);
        $sujeto_fila = $stmt_sujeto->fetch();
        if (!$sujeto_fila
            || ($sujeto_tipo === 'organizacion' && $sujeto_id !== $organizacion_id)) {
            throw new InvalidArgumentException('El sujeto seleccionado no existe en el expediente activo.');
        }

        $stmt_fuente = $pdo->prepare(
            'SELECT id, tipo, enlace_documento, fecha_dato, simulada
             FROM fuente WHERE id = ?'
        );
        $stmt_fuente->execute([(int)$fuente_id]);
        $fuente = $stmt_fuente->fetch();
        if (!$fuente) {
            throw new InvalidArgumentException('La fuente seleccionada no existe; no se guardó la afirmación.');
        }

        if ($sujeto_tipo === 'persona'
            && (bool)$sujeto_fila['simulada']
            && !(bool)$fuente['simulada']) {
            throw new InvalidArgumentException(
                'Una persona simulada requiere una fuente marcada como simulada (INV-8).'
            );
        }

        if ($evidencia === 'Confirmado por el cliente') {
            $stmt_dominio = $pdo->prepare(
                'SELECT dominio_oficial FROM organizacion WHERE id = ?'
            );
            $stmt_dominio->execute([$organizacion_id]);
            $dominio_oficial = strtolower(trim((string)$stmt_dominio->fetchColumn(), '.'));
            $host_fuente = strtolower((string)parse_url(
                (string)$fuente['enlace_documento'],
                PHP_URL_HOST
            ));
            $dominio_coincide = $dominio_oficial !== ''
                && ($host_fuente === $dominio_oficial
                    || str_ends_with($host_fuente, '.' . $dominio_oficial));

            if ($fuente['tipo'] !== 'oficial del cliente' || !$dominio_coincide) {
                throw new InvalidArgumentException(
                    '“Confirmado por el cliente” requiere una fuente oficial cuyo dominio coincida con el del cliente (INV-5).'
                );
            }
        }

        $vigencia = $fuente['fecha_dato'] === null
            ? 'Pendiente'
            : $vigencia_solicitada;
        $vigencia_forzada = $vigencia !== $vigencia_solicitada;
        $version = $anterior ? (int)$anterior['version'] + 1 : 1;
        $anterior_id = $anterior ? (int)$anterior['id'] : null;
        $fuente_simulada = (bool)$fuente['simulada'];

        $stmt_insertar = $pdo->prepare(
            'INSERT INTO afirmacion
                (fuente_id, expediente_id, sujeto_tipo, sujeto_id, atributo,
                 valor, texto_literal, evidencia, vigencia, version, anterior_id,
                 historico, codigo_demo, simulada)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, ?)'
        );
        $stmt_insertar->execute([
            (int)$fuente_id,
            $expediente_id,
            $sujeto_tipo,
            $sujeto_id,
            $atributo,
            $valor,
            $texto_literal,
            $evidencia,
            $vigencia,
            $version,
            $anterior_id,
            $fuente_simulada ? 1 : 0,
        ]);
        $nueva_id = (int)$pdo->lastInsertId();

        if ($fuente_simulada) {
            $stmt_codigo = $pdo->prepare(
                'UPDATE afirmacion SET codigo_demo = ? WHERE id = ?'
            );
            $stmt_codigo->execute(['DEMO-AF-' . $nueva_id, $nueva_id]);
        }

        if ($anterior) {
            $stmt_historica = $pdo->prepare(
                'UPDATE afirmacion SET historico = 1
                 WHERE id = ? AND historico = 0'
            );
            $stmt_historica->execute([$anterior_id]);
            if ($stmt_historica->rowCount() !== 1) {
                throw new RuntimeException('No se pudo marcar la versión anterior como histórica.');
            }
        }

        $pdo->commit();

        return [
            'id' => $nueva_id,
            'version' => $version,
            'vigencia' => $vigencia,
            'vigencia_forzada' => $vigencia_forzada,
            'corregida' => $anterior !== null,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            try {
                $pdo->rollBack();
            } catch (Throwable $rollback_error) {
                error_log('[PREVERIX][P4] Error al revertir transacción: ' . $rollback_error->getMessage());
            }
        }

        if ($e instanceof InvalidArgumentException) {
            throw $e;
        }

        error_log('[PREVERIX][P4] Error transaccional: ' . $e->getMessage());
        throw new RuntimeException(
            'No se pudo guardar la afirmación. La operación fue revertida; revisa el registro del servidor.',
            0,
            $e
        );
    }
}
