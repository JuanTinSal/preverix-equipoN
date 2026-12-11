<?php
/**
 * Auditor determinista de la matriz PREVERIX. Solo consulta MySQL.
 */

function preverix_auditoria_familias(): array
{
    return ['compras de bienes', 'contratos', 'materiales y almacenes'];
}

function preverix_auditoria_niveles(): array
{
    return ['gerencia', 'jefatura', 'profesional'];
}

function preverix_auditoria_consultas_previstas(string $familia, string $nivel): array
{
    $consultas = [
        'compras de bienes|jefatura' => [
            ['idioma' => 'es', 'consulta' => 'Las Bambas jefe compras bienes'],
            ['idioma' => 'en', 'consulta' => 'Las Bambas procurement head goods'],
        ],
        'compras de bienes|profesional' => [
            ['idioma' => 'es', 'consulta' => 'Las Bambas comprador materiales FRP'],
            ['idioma' => 'en', 'consulta' => 'Las Bambas buyer FRP materials'],
        ],
        'materiales y almacenes|jefatura' => [
            ['idioma' => 'es', 'consulta' => 'Las Bambas superintendente materiales almacenes'],
            ['idioma' => 'en', 'consulta' => 'Las Bambas materials warehouse superintendent'],
        ],
    ];

    return $consultas[$familia . '|' . $nivel] ?? [];
}

function preverix_auditoria_tarea_correctiva(string $familia, string $nivel): string
{
    $tareas = [
        'compras de bienes' =>
            'Verificar en fuentes oficiales el canal de compras de bienes, los requisitos de homologación y el abastecimiento aplicable a FRP/PRFV para el nivel '
                . $nivel . '; conservar la fuente y no inferir un titular.',
        'contratos' =>
            'Revisar en fuentes oficiales el proceso y canal de contratos, y los requisitos de homologación pertinentes a una solicitud de cotización FRP/PRFV para el nivel '
                . $nivel . '; conservar la fuente y no inferir un titular.',
        'materiales y almacenes' =>
            'Verificar en fuentes oficiales las funciones de materiales y almacenes, y los procesos de abastecimiento y logística pertinentes a FRP/PRFV para el nivel '
                . $nivel . '; conservar la fuente y no inferir un titular.',
    ];

    return $tareas[$familia];
}

function preverix_auditoria_dominio_oficial_coincide(
    ?string $enlace,
    ?string $dominio_oficial
): bool {
    $dominio = strtolower(trim((string)$dominio_oficial, ". \t\n\r\0\x0B"));
    $host = strtolower((string)parse_url((string)$enlace, PHP_URL_HOST));

    return $dominio !== ''
        && $host !== ''
        && ($host === $dominio || str_ends_with($host, '.' . $dominio));
}

function preverix_auditoria_es_simulada(array $afirmacion): bool
{
    return !empty($afirmacion['cargo_simulada'])
        || !empty($afirmacion['afirmacion_simulada'])
        || !empty($afirmacion['fuente_simulada']);
}

function preverix_auditoria_clasificar_celda(array $celda): array
{
    if (!$celda['aplica']) {
        return [
            'estado' => 'No aplica',
            'vacio' => false,
            'motivo' => 'La celda está marcada como no aplicable en la matriz; no genera un vacío.',
        ];
    }

    $afirmaciones = array_values(array_filter(
        $celda['registros_afirmaciones'],
        static fn(array $afirmacion): bool => $afirmacion['considerada']
    ));

    if ($afirmaciones === []) {
        $historicas = $celda['numero_afirmaciones_historicas'];
        $motivo = 'No hay afirmaciones vigentes asociadas a cargos de esta familia y nivel.';
        if ($historicas > 0) {
            $motivo .= ' ' . $historicas
                . ' afirmación(es) histórica(s) se conservan, pero no se consideran evidencia vigente.';
        }

        return ['estado' => 'Sin evidencia', 'vacio' => true, 'motivo' => $motivo];
    }

    $tiene_evidencia_utilizable = false;
    $tiene_evidencia_parcial = false;

    foreach ($afirmaciones as $afirmacion) {
        if (preverix_auditoria_es_simulada($afirmacion)) {
            continue;
        }

        $vigente = $afirmacion['vigencia'] === 'Vigente';
        $fuente_oficial_valida = $afirmacion['fuente_tipo'] === 'oficial del cliente'
            && preverix_auditoria_dominio_oficial_coincide(
                $afirmacion['fuente_enlace'],
                $afirmacion['dominio_oficial']
            );

        if ($vigente
            && $afirmacion['evidencia'] === 'Confirmado por el cliente'
            && $fuente_oficial_valida) {
            $tiene_evidencia_utilizable = true;
            break;
        }

        if ($vigente
            && $afirmacion['evidencia'] === 'Corroborado por fuentes independientes') {
            $tiene_evidencia_utilizable = true;
            break;
        }

        if (in_array(
            $afirmacion['evidencia'],
            ['Reportado por tercero', 'Declarado por el profesional'],
            true
        )) {
            $tiene_evidencia_parcial = true;
        }
    }

    if ($tiene_evidencia_utilizable) {
        return [
            'estado' => 'Con evidencia del cliente',
            'vacio' => false,
            'motivo' => 'Hay al menos una afirmación vigente y no simulada con evidencia admisible. Esto no demuestra que existan otros cargos ni que la lista sea exhaustiva.',
        ];
    }

    if ($tiene_evidencia_parcial) {
        return [
            'estado' => 'Evidencia parcial',
            'vacio' => true,
            'motivo' => 'Hay afirmaciones no simuladas reportadas por terceros o declaradas por profesionales, pero ninguna cumple el criterio de evidencia vigente del cliente o corroborada vigente.',
        ];
    }

    return [
        'estado' => 'Solo sugerida',
        'vacio' => true,
        'motivo' => 'Las afirmaciones vigentes no acreditan evidencia utilizable: las sugerencias, pendientes, conflictos y registros simulados no se toman como confirmación. Las afirmaciones confirmadas con fuente no oficial o dominio discordante, y las corroboradas sin vigencia Vigente, se tratan conservadoramente como pendientes; no se modifican los registros.',
    ];
}

function preverix_auditoria_armar_detalle_afirmacion(array $fila): array
{
    $afirmacion_simulada = !empty($fila['afirmacion_simulada']);
    $fuente_simulada = !empty($fila['fuente_simulada']);
    $simulada = !empty($fila['cargo_simulada'])
        || $afirmacion_simulada
        || $fuente_simulada;
    $considerada = empty($fila['historico'])
        && $fila['vigencia'] !== 'Histórica';

    return [
        'id' => (int)$fila['afirmacion_id'],
        'sujeto_tipo' => $fila['sujeto_tipo'],
        'sujeto_id' => (int)$fila['sujeto_id'],
        'atributo' => $fila['atributo'],
        'cargo_codigo' => isset($fila['cargo_id'])
            ? sprintf('CARGO-%04d', (int)$fila['cargo_id'])
            : null,
        'valor' => $fila['valor'],
        'texto_literal' => $fila['texto_literal'],
        'evidencia' => $fila['evidencia'],
        'vigencia' => $fila['vigencia'],
        'version' => (int)$fila['version'],
        'historica' => !$considerada,
        'considerada' => $considerada,
        'simulada' => $simulada,
        'afirmacion_simulada' => $afirmacion_simulada,
        'codigo_demo' => $fila['afirmacion_codigo_demo'],
        'fuente' => [
            'id' => (int)$fila['fuente_id'],
            'codigo' => $fila['fuente_codigo'],
            'tipo' => $fila['fuente_tipo'],
            'simulada' => $fuente_simulada,
            'autor' => $fila['fuente_autor'],
            'seccion' => $fila['fuente_seccion'],
            'enlace_documento' => $fila['fuente_enlace'],
            'fecha_consulta' => $fila['fecha_consulta'],
            'fecha_dato' => $fila['fecha_dato'],
        ],
    ];
}

function preverix_auditoria_contar_registros_simulados(
    array $cargos,
    array $afirmaciones
): array {
    $cargos_simulados = [];
    $afirmaciones_simuladas = [];
    $personas_simuladas = [];
    $fuentes_simuladas = [];

    foreach ($cargos as $cargo) {
        if ($cargo['simulada']) {
            $cargos_simulados[$cargo['id']] = true;
        }
        foreach ($cargo['afirmaciones'] as $afirmacion) {
            if ($afirmacion['afirmacion_simulada']) {
                $afirmaciones_simuladas[$afirmacion['id']] = true;
            }
            if ($afirmacion['fuente']['simulada']) {
                $fuentes_simuladas[$afirmacion['fuente']['id']] = true;
            }
        }
        foreach ($cargo['personas_vinculadas'] as $persona) {
            if ($persona['simulada']) {
                $personas_simuladas[$persona['id']] = true;
            }
            foreach ($persona['afirmaciones'] as $afirmacion) {
                if ($afirmacion['afirmacion_simulada']) {
                    $afirmaciones_simuladas[$afirmacion['id']] = true;
                }
                if ($afirmacion['fuente']['simulada']) {
                    $fuentes_simuladas[$afirmacion['fuente']['id']] = true;
                }
            }
        }
    }

    foreach ($afirmaciones as $afirmacion) {
        if ($afirmacion['afirmacion_simulada']) {
            $afirmaciones_simuladas[$afirmacion['id']] = true;
        }
        if ($afirmacion['fuente']['simulada']) {
            $fuentes_simuladas[$afirmacion['fuente']['id']] = true;
        }
    }

    $conteos = [
        'cargos' => count($cargos_simulados),
        'afirmaciones' => count($afirmaciones_simuladas),
        'personas' => count($personas_simuladas),
        'fuentes' => count($fuentes_simuladas),
    ];
    $conteos['total'] = array_sum($conteos);

    return $conteos;
}

function preverix_auditar_vacios(PDO $pdo): array
{
    $expediente = $pdo->query(
        'SELECT id, organizacion_id FROM expediente ORDER BY id ASC LIMIT 1'
    )->fetch();
    if (!$expediente) {
        throw new RuntimeException('No existe un expediente para auditar la matriz.');
    }

    $familias = preverix_auditoria_familias();
    $niveles = preverix_auditoria_niveles();
    $marcadores_familia = implode(', ', array_fill(0, count($familias), '?'));
    $marcadores_nivel = implode(', ', array_fill(0, count($niveles), '?'));
    $consulta = $pdo->prepare(
        'SELECT
            cm.id AS celda_id,
            cm.familia,
            cm.nivel,
            cm.aplica,
            cm.prioridad,
            c.id AS cargo_id,
            c.titulo_original AS cargo_titulo_original,
            c.idioma AS cargo_idioma,
            c.traduccion AS cargo_traduccion,
            c.simulado AS cargo_simulada,
            a.id AS afirmacion_id,
            a.sujeto_tipo,
            a.sujeto_id,
            a.atributo,
            a.valor,
            a.texto_literal,
            a.evidencia,
            a.vigencia,
            a.version,
            a.historico,
            a.simulada AS afirmacion_simulada,
            a.codigo_demo AS afirmacion_codigo_demo,
            f.id AS fuente_id,
            f.codigo AS fuente_codigo,
            f.tipo AS fuente_tipo,
            f.simulada AS fuente_simulada,
            f.enlace_documento AS fuente_enlace,
            f.autor AS fuente_autor,
            f.seccion AS fuente_seccion,
            f.fecha_consulta,
            f.fecha_dato,
            o.dominio_oficial
         FROM celda_matriz cm
         JOIN expediente e ON e.id = cm.expediente_id
         LEFT JOIN organizacion o ON o.id = e.organizacion_id
         LEFT JOIN cargo c
           ON c.organizacion_id = e.organizacion_id
          AND c.familia = cm.familia
          AND c.nivel = cm.nivel
         LEFT JOIN afirmacion a
           ON a.sujeto_tipo = \'cargo\'
          AND a.sujeto_id = c.id
         LEFT JOIN fuente f ON f.id = a.fuente_id
         WHERE cm.expediente_id = ?
           AND cm.familia IN (' . $marcadores_familia . ')
           AND cm.nivel IN (' . $marcadores_nivel . ')
         ORDER BY cm.id, c.id, a.id'
    );
    $consulta->execute(array_merge(
        [(int)$expediente['id']],
        $familias,
        $niveles
    ));

    $celdas_por_clave = [];
    foreach ($consulta->fetchAll() as $fila) {
        $clave = $fila['familia'] . '|' . $fila['nivel'];
        if (!isset($celdas_por_clave[$clave])) {
            $celdas_por_clave[$clave] = [
                'id' => (int)$fila['celda_id'],
                'familia' => $fila['familia'],
                'nivel' => $fila['nivel'],
                'aplica' => (bool)$fila['aplica'],
                'prioridad' => $fila['prioridad'],
                'cargos' => [],
                'registros_afirmaciones' => [],
                'numero_afirmaciones_historicas' => 0,
            ];
        }

        if ($fila['cargo_id'] === null) {
            continue;
        }

        $cargo_id = (int)$fila['cargo_id'];
        if (!isset($celdas_por_clave[$clave]['cargos'][$cargo_id])) {
            $celdas_por_clave[$clave]['cargos'][$cargo_id] = [
                'id' => $cargo_id,
                'codigo' => sprintf('CARGO-%04d', $cargo_id),
                'titulo_original' => $fila['cargo_titulo_original'],
                'idioma' => $fila['cargo_idioma'],
                'traduccion' => $fila['cargo_traduccion'],
                'simulada' => (bool)$fila['cargo_simulada'],
                'personas_vinculadas' => [],
                'afirmaciones' => [],
            ];
        }

        if ($fila['afirmacion_id'] === null) {
            continue;
        }

        $afirmacion = preverix_auditoria_armar_detalle_afirmacion($fila);
        $afirmacion['cargo_simulada'] = (bool)$fila['cargo_simulada'];
        $afirmacion['afirmacion_simulada'] = (bool)$fila['afirmacion_simulada'];
        $afirmacion['fuente_simulada'] = (bool)$fila['fuente_simulada'];
        $afirmacion['fuente_tipo'] = $fila['fuente_tipo'];
        $afirmacion['fuente_enlace'] = $fila['fuente_enlace'];
        $afirmacion['dominio_oficial'] = $fila['dominio_oficial'];
        $celdas_por_clave[$clave]['registros_afirmaciones'][(int)$fila['afirmacion_id']]
            = $afirmacion;
        $celdas_por_clave[$clave]['cargos'][$cargo_id]['afirmaciones'][] = $afirmacion;
        if (!$afirmacion['considerada']) {
            $celdas_por_clave[$clave]['numero_afirmaciones_historicas']++;
        }
    }

    $cargo_location = [];
    $cargo_ids = [];
    foreach ($celdas_por_clave as $clave => $datos) {
        foreach ($datos['cargos'] as $cargo_id => $cargo) {
            $cargo_ids[] = (int)$cargo_id;
            $cargo_location[(int)$cargo_id] = $clave;
        }
    }
    $cargo_ids = array_values(array_unique($cargo_ids));

    if ($cargo_ids !== []) {
        $marcadores_cargo = implode(', ', array_fill(0, count($cargo_ids), '?'));
        $vinculos = $pdo->prepare(
            'SELECT
                v.id AS vinculo_id,
                v.cargo_id,
                v.persona_id,
                v.inicio,
                v.fin,
                p.identificador,
                p.nombre,
                p.simulada AS persona_simulada
             FROM vinculo v
             JOIN cargo c ON c.id = v.cargo_id
              AND c.organizacion_id = v.organizacion_id
             JOIN persona p ON p.id = v.persona_id
             WHERE v.organizacion_id = ?
               AND v.cargo_id IN (' . $marcadores_cargo . ')
             ORDER BY v.cargo_id, v.id'
        );
        $vinculos->execute(array_merge(
            [(int)$expediente['organizacion_id']],
            $cargo_ids
        ));

        $enlaces_por_cargo = [];
        $persona_ids = [];
        $fecha_actual = date('Y-m-d');
        foreach ($vinculos->fetchAll() as $vinculo) {
            $cargo_id = (int)$vinculo['cargo_id'];
            if (!isset($cargo_location[$cargo_id])) {
                continue;
            }

            $persona_id = (int)$vinculo['persona_id'];
            $persona_ids[$persona_id] = true;
            $activo = ($vinculo['inicio'] === null || $vinculo['inicio'] <= $fecha_actual)
                && ($vinculo['fin'] === null || $vinculo['fin'] >= $fecha_actual);
            $enlaces_por_cargo[$cargo_id][] = [
                'id' => $persona_id,
                'identificador' => $vinculo['identificador'],
                'nombre' => $vinculo['nombre'],
                'simulada' => (bool)$vinculo['persona_simulada'],
                'vinculo' => [
                    'id' => (int)$vinculo['vinculo_id'],
                    'inicio' => $vinculo['inicio'],
                    'fin' => $vinculo['fin'],
                    'activo' => $activo,
                ],
                'afirmaciones' => [],
            ];
        }

        $personas_por_id = [];
        if ($persona_ids !== []) {
            $ids_persona = array_keys($persona_ids);
            $marcadores_persona = implode(', ', array_fill(0, count($ids_persona), '?'));
            $afirmaciones_persona = $pdo->prepare(
                'SELECT
                    a.id AS afirmacion_id,
                    a.sujeto_tipo,
                    a.sujeto_id,
                    a.atributo,
                    a.valor,
                    a.texto_literal,
                    a.evidencia,
                    a.vigencia,
                    a.version,
                    a.historico,
                    a.simulada AS afirmacion_simulada,
                    a.codigo_demo AS afirmacion_codigo_demo,
                    f.id AS fuente_id,
                    f.codigo AS fuente_codigo,
                    f.tipo AS fuente_tipo,
                    f.simulada AS fuente_simulada,
                    f.enlace_documento AS fuente_enlace,
                    f.autor AS fuente_autor,
                    f.seccion AS fuente_seccion,
                    f.fecha_consulta,
                    f.fecha_dato,
                    0 AS cargo_simulada
                 FROM afirmacion a
                 JOIN fuente f ON f.id = a.fuente_id
                 WHERE a.sujeto_tipo = \'persona\'
                   AND a.sujeto_id IN (' . $marcadores_persona . ')
                 ORDER BY a.sujeto_id, a.historico, a.version DESC, a.id DESC'
            );
            $afirmaciones_persona->execute($ids_persona);
            foreach ($afirmaciones_persona->fetchAll() as $fila_persona) {
                $persona_id = (int)$fila_persona['sujeto_id'];
                $personas_por_id[$persona_id][] =
                    preverix_auditoria_armar_detalle_afirmacion($fila_persona);
            }
        }

        foreach ($enlaces_por_cargo as $cargo_id => $personas) {
            $clave = $cargo_location[$cargo_id];
            foreach ($personas as $persona) {
                $persona['afirmaciones'] = $personas_por_id[$persona['id']] ?? [];
                $celdas_por_clave[$clave]['cargos'][$cargo_id]['personas_vinculadas'][] = $persona;
            }
        }
    }

    $celdas = [];
    $vacios = [];
    $numero = 0;
    foreach ($familias as $familia) {
        foreach ($niveles as $nivel) {
            $clave = $familia . '|' . $nivel;
            if (!isset($celdas_por_clave[$clave])) {
                throw new RuntimeException(
                    'La matriz del expediente no contiene las nueve celdas del D0; no se generaron celdas implícitas.'
                );
            }

            $datos = $celdas_por_clave[$clave];
            $numero++;
            $cargos = array_values($datos['cargos']);
            $afirmaciones = array_values($datos['registros_afirmaciones']);
            $afirmaciones_consideradas = count(array_filter(
                $afirmaciones,
                static fn(array $afirmacion): bool => $afirmacion['considerada']
            ));
            $clasificacion = preverix_auditoria_clasificar_celda($datos);
            $conteos_simulados = preverix_auditoria_contar_registros_simulados(
                $cargos,
                $afirmaciones
            );
            $celda = [
                'celda' => $datos['id'],
                'codigo' => sprintf('CM-%02d', $numero),
                'familia' => $familia,
                'nivel' => $nivel,
                'aplica' => $datos['aplica'],
                'prioridad' => $datos['prioridad'],
                'estado' => $clasificacion['estado'],
                'vacio' => $clasificacion['vacio'],
                'numero_cargos' => count($cargos),
                'numero_afirmaciones' => $afirmaciones_consideradas,
                'numero_afirmaciones_historicas' => $datos['numero_afirmaciones_historicas'],
                'numero_registros_simulados' => $conteos_simulados['total'],
                'registros_simulados' => $conteos_simulados,
                'motivo' => $clasificacion['motivo'],
                'tarea_correctiva' => $clasificacion['vacio']
                    ? preverix_auditoria_tarea_correctiva($familia, $nivel)
                    : null,
                'consultas_previstas' => preverix_auditoria_consultas_previstas(
                    $familia,
                    $nivel
                ),
                'cargos' => $cargos,
                'afirmaciones' => $afirmaciones,
            ];
            $celdas[] = $celda;
            if ($celda['vacio']) {
                $vacios[] = $celda;
            }
        }
    }

    $mensaje = $vacios === []
        ? 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos'
        : null;

    return [
        'expediente_id' => (int)$expediente['id'],
        'celdas' => $celdas,
        'vacios' => $vacios,
        'mensaje' => $mensaje,
    ];
}
