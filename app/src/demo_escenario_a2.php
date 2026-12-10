<?php
declare(strict_types=1);

require_once __DIR__ . '/auditoria.php';
require_once __DIR__ . '/afirmacion.php';

function preverix_demo_a2_estado(PDO $pdo, string $familia, string $nivel): string
{
    $auditoria = preverix_auditar_vacios($pdo);
    foreach ($auditoria['celdas'] as $celda) {
        if ($celda['familia'] === $familia && $celda['nivel'] === $nivel) {
            return (string)$celda['estado'];
        }
    }
    throw new RuntimeException('No se encontró la celda del escenario A2.');
}

function preverix_demo_a2_registrar_ejecucion(
    PDO $pdo,
    string $codigo,
    array $entrada,
    string $resultado,
    string $reglas
): void {
    $ejemplo = $pdo->prepare('SELECT id FROM demo_ejemplo WHERE codigo = ? LIMIT 1');
    $ejemplo->execute(['DEMO-D5-A2']);
    $ejemploId = (int)$ejemplo->fetchColumn();
    if ($ejemploId < 1) {
        throw new RuntimeException('Falta la definición DEMO-D5-A2 en la biblioteca.');
    }
    $pdo->prepare(
        "INSERT INTO demo_ejecucion
            (ejemplo_id,codigo_ejecucion,estado,datos_entrada,resultado_esperado,
             resultado_observado,reglas_aplicadas,veredicto)
         VALUES (?,?,'Pendiente',?,?,?,?, 'Pendiente')"
    )->execute([
        $ejemploId,
        $codigo,
        json_encode($entrada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'El estado cambia dentro del escenario DEMO; Simulado no acredita un hecho.',
        $resultado,
        $reglas,
    ]);
    $pdo->prepare(
        "UPDATE demo_ejemplo SET ejecuciones=ejecuciones+1,ultima_ejecucion=NOW(),
            estado='Pendiente',resultado_obtenido=? WHERE id=?"
    )->execute([$resultado, $ejemploId]);
}

function preverix_demo_a2_preparar(PDO $pdo): array
{
    $activo = $pdo->query(
        "SELECT * FROM demo_a2_escenario WHERE estado='activo' ORDER BY id DESC LIMIT 1"
    )->fetch();
    if ($activo) {
        return [
            'codigo' => $activo['codigo'],
            'familia' => $activo['familia'],
            'nivel' => $activo['nivel'],
            'estado_antes' => $activo['estado_anterior'],
            'estado_despues' => preverix_demo_a2_estado(
                $pdo,
                (string)$activo['familia'],
                (string)$activo['nivel']
            ),
            'cargo_codigo' => 'DEMO-CARGO-' . (int)$activo['cargo_id'],
            'fuente_codigo' => 'DEMO-F-A2-' . substr((string)$activo['codigo'], -8),
            'codigo_afirmacion' => $activo['codigo_afirmacion'],
            'reutilizado' => true,
        ];
    }

    $antes = preverix_auditar_vacios($pdo);
    $objetivo = null;
    foreach ($antes['celdas'] as $celda) {
        if ($celda['aplica'] && $celda['estado'] === 'Sin evidencia') {
            $objetivo = $celda;
            break;
        }
    }
    if (!$objetivo) {
        throw new RuntimeException(
            'A2 requiere una celda aplicable en estado Sin evidencia; no se cambió ningún registro.'
        );
    }
    $expediente = $pdo->query(
        'SELECT id, organizacion_id FROM expediente ORDER BY id LIMIT 1'
    )->fetch();
    if (!$expediente) throw new RuntimeException('No hay expediente activo para A2.');

    $codigo = 'DEMO-A2-' . strtoupper(bin2hex(random_bytes(4)));
    $fuenteCodigo = 'DEMO-F-A2-' . substr($codigo, -8);
    $cargoId = 0;
    $fuenteId = 0;
    $afirmacionId = 0;
    $codigoAfirmacion = '';
    try {
        $pdo->beginTransaction();
        $crearCargo = $pdo->prepare(
            'INSERT INTO cargo
                (organizacion_id,sede,area,familia,nivel,titulo_original,idioma,
                 traduccion,simulado)
             VALUES (?,?,?,?,?,?,?,?,1)'
        );
        $crearCargo->execute([
            (int)$expediente['organizacion_id'],
            'DEMO-A2',
            'DEMO-A2',
            $objetivo['familia'],
            $objetivo['nivel'],
            'DEMO-Cargo de escenario A2 ' . substr($codigo, -8),
            'español',
            null,
        ]);
        $cargoId = (int)$pdo->lastInsertId();
        $crearFuente = $pdo->prepare(
            'INSERT INTO fuente
                (codigo,enlace_documento,autor,seccion,contenido,tipo,
                 fecha_consulta,fecha_dato,simulada)
             VALUES (?,NULL,?,?,?,?,CURRENT_DATE,CURRENT_DATE,1)'
        );
        $crearFuente->execute([
            $fuenteCodigo,
            'PREVERIX — escenario académico DEMO',
            'A2 aislado; no es una fuente factual',
            'DEMO: afirmación de prueba para observar el estado de una celda. No describe a Minera Las Bambas.',
            'otra',
        ]);
        $fuenteId = (int)$pdo->lastInsertId();
        $pdo->commit();

        $guardada = guardar_afirmacion_p4($pdo, [
            'modo' => 'nueva',
            'sujeto' => 'cargo:' . $cargoId,
            'atributo' => 'demo_a2_evidencia',
            'valor' => 'DEMO: registro de prueba sin valor factual.',
            'texto_literal' => 'DEMO: afirmación registrada para el escenario aislado A2.',
            'fuente_id' => $fuenteId,
            'evidencia' => 'Declarado por el profesional',
            'vigencia' => 'Vigente',
        ]);
        $afirmacionId = (int)$guardada['id'];
        $codigoAfirmacion = 'DEMO-AF-' . $afirmacionId;

        $despues = preverix_demo_a2_estado(
            $pdo,
            (string)$objetivo['familia'],
            (string)$objetivo['nivel']
        );
        if ($despues !== 'Solo sugerida') {
            throw new RuntimeException(
                'La afirmación DEMO no produjo el estado esperado; se restaurarán solo las filas A2.'
            );
        }
        $pdo->prepare(
            'INSERT INTO demo_a2_escenario
                (codigo,familia,nivel,cargo_id,fuente_id,afirmacion_id,
                 codigo_afirmacion,estado_anterior,estado_despues)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            $codigo,
            $objetivo['familia'],
            $objetivo['nivel'],
            $cargoId,
            $fuenteId,
            $afirmacionId,
            $codigoAfirmacion,
            $objetivo['estado'],
            $despues,
        ]);
        $resultado = $objetivo['codigo'] . ': ' . $objetivo['estado']
            . ' → ' . $despues . '. La afirmación permanece Simulada.';
        preverix_demo_a2_registrar_ejecucion(
            $pdo,
            'RUN-' . gmdate('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3))),
            ['codigo' => $codigo, 'codigo_afirmacion' => $codigoAfirmacion],
            $resultado,
            'P4/INV-1 validó cita y fuente; INV-8 marcó la afirmación Simulada; el auditor excluye registros Simulados como evidencia factual.'
        );
        return [
            'codigo' => $codigo,
            'familia' => $objetivo['familia'],
            'nivel' => $objetivo['nivel'],
            'celda' => $objetivo['codigo'],
            'estado_antes' => $objetivo['estado'],
            'estado_despues' => $despues,
            'cargo_codigo' => 'DEMO-CARGO-' . $cargoId,
            'fuente_codigo' => $fuenteCodigo,
            'codigo_afirmacion' => $codigoAfirmacion,
            'simulado' => true,
            'reutilizado' => false,
            'nota' => 'El cambio de estado no convierte datos DEMO en evidencia factual.',
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($afirmacionId > 0) {
            $pdo->prepare(
                'DELETE FROM afirmacion WHERE id=? AND codigo_demo=? AND simulada=1'
            )->execute([$afirmacionId, $codigoAfirmacion]);
        }
        if ($fuenteId > 0) {
            $pdo->prepare(
                'DELETE FROM fuente WHERE id=? AND codigo=? AND simulada=1'
            )->execute([$fuenteId, $fuenteCodigo]);
        }
        if ($cargoId > 0) {
            $pdo->prepare(
                'DELETE FROM cargo WHERE id=? AND simulado=1 AND titulo_original LIKE ?'
            )->execute([$cargoId, 'DEMO-Cargo de escenario A2 %']);
        }
        throw $error;
    }
}

function preverix_demo_a2_restaurar(PDO $pdo): array
{
    $pdo->beginTransaction();
    try {
        $escenario = $pdo->query(
            "SELECT * FROM demo_a2_escenario WHERE estado='activo' ORDER BY id DESC LIMIT 1 FOR UPDATE"
        )->fetch();
        if (!$escenario) {
            $pdo->rollBack();
            throw new RuntimeException('No hay un escenario A2 activo para restaurar.');
        }
        $q = $pdo->prepare(
            'SELECT id,codigo_demo,simulada FROM afirmacion
             WHERE id=? AND sujeto_tipo=\'cargo\' AND sujeto_id=?'
        );
        $q->execute([(int)$escenario['afirmacion_id'], (int)$escenario['cargo_id']]);
        $af = $q->fetch();
        $q = $pdo->prepare('SELECT id,codigo,simulada FROM fuente WHERE id=?');
        $q->execute([(int)$escenario['fuente_id']]);
        $fuente = $q->fetch();
        $q = $pdo->prepare('SELECT id,titulo_original,simulado FROM cargo WHERE id=?');
        $q->execute([(int)$escenario['cargo_id']]);
        $cargo = $q->fetch();
        if (!$af || !$fuente || !$cargo
            || (int)$af['simulada'] !== 1
            || $af['codigo_demo'] !== $escenario['codigo_afirmacion']
            || (int)$fuente['simulada'] !== 1
            || $fuente['codigo'] !== 'DEMO-F-A2-' . substr((string)$escenario['codigo'], -8)
            || (int)$cargo['simulado'] !== 1
            || strpos((string)$cargo['titulo_original'], 'DEMO-Cargo de escenario A2 ') !== 0) {
            throw new RuntimeException('La verificación de filas DEMO A2 falló; no se eliminó ningún registro.');
        }
        $q = $pdo->prepare(
            "SELECT COUNT(*) FROM afirmacion WHERE sujeto_tipo='cargo' AND sujeto_id=?"
        );
        $q->execute([(int)$escenario['cargo_id']]);
        if ((int)$q->fetchColumn() !== 1) {
            throw new RuntimeException('El cargo DEMO tiene datos relacionados adicionales; no se restauró.');
        }
        $q = $pdo->prepare('SELECT COUNT(*) FROM vinculo WHERE cargo_id=?');
        $q->execute([(int)$escenario['cargo_id']]);
        if ((int)$q->fetchColumn() !== 0) {
            throw new RuntimeException('El cargo DEMO tiene vínculos; no se restauró.');
        }
        $q = $pdo->prepare('SELECT COUNT(*) FROM afirmacion WHERE fuente_id=?');
        $q->execute([(int)$escenario['fuente_id']]);
        if ((int)$q->fetchColumn() !== 1) {
            throw new RuntimeException('La fuente DEMO tiene afirmaciones adicionales; no se restauró.');
        }

        $pdo->prepare('DELETE FROM afirmacion WHERE id=? AND codigo_demo=? AND simulada=1')
            ->execute([(int)$escenario['afirmacion_id'], $escenario['codigo_afirmacion']]);
        $pdo->prepare('DELETE FROM fuente WHERE id=? AND codigo=? AND simulada=1')
            ->execute([(int)$escenario['fuente_id'], $fuente['codigo']]);
        $pdo->prepare('DELETE FROM cargo WHERE id=? AND simulado=1')
            ->execute([(int)$escenario['cargo_id']]);
        $pdo->prepare(
            "UPDATE demo_a2_escenario SET estado='restaurado',restaurado_en=NOW() WHERE id=?"
        )->execute([(int)$escenario['id']]);
        $pdo->commit();

        $estadoFinal = preverix_demo_a2_estado(
            $pdo,
            (string)$escenario['familia'],
            (string)$escenario['nivel']
        );
        $resultado = $escenario['codigo'] . ' restaurado. Estado después: ' . $estadoFinal
            . '. El historial de ejecución DEMO se conservó.';
        preverix_demo_a2_registrar_ejecucion(
            $pdo,
            'RUN-' . gmdate('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3))),
            ['codigo' => $escenario['codigo'], 'restaurado' => true],
            $resultado,
            'Restauración confirmada por persona; solo filas con los IDs y marcas Simulado registrados en demo_a2_escenario.'
        );
        return [
            'codigo' => $escenario['codigo'],
            'estado_despues' => $estadoFinal,
            'restaurado' => true,
            'historial_conservado' => true,
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
