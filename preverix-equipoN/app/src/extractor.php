<?php
/**
 * Verificador determinista de PREVERIX. No realiza llamadas a proveedores IA.
 */

const PREVERIX_EXTRACTOR_AFIRMACION_CAMPOS = [
    'sujeto_tipo',
    'sujeto',
    'atributo',
    'valor',
    'texto_literal',
    'idioma',
    'traduccion_es',
    'es_inferencia',
    'es_vacante',
];

function preverix_extractor_es_lista(array $valor): bool
{
    return $valor === [] || array_keys($valor) === range(0, count($valor) - 1);
}

function preverix_extractor_normalizar_espacios(string $texto): string
{
    $normalizado = preg_replace('/[\s\p{Z}]+/u', ' ', trim($texto));
    if ($normalizado === null) {
        throw new InvalidArgumentException('El texto contiene una secuencia UTF-8 no válida.');
    }

    return $normalizado;
}

function preverix_extractor_codificar($valor): string
{
    return json_encode(
        $valor,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}

function preverix_vr1_validar_esquema($respuesta): array
{
    $errores = [];
    if (!is_array($respuesta)) {
        return ['La respuesta JSON raíz debe ser un objeto.'];
    }

    $campos_raiz = array_keys($respuesta);
    sort($campos_raiz);
    if ($campos_raiz !== ['afirmaciones', 'instrucciones_detectadas']) {
        $errores[] = 'La raíz debe contener exactamente afirmaciones e instrucciones_detectadas.';
    }
    if (!isset($respuesta['afirmaciones'])
        || !is_array($respuesta['afirmaciones'])
        || !preverix_extractor_es_lista($respuesta['afirmaciones'])) {
        $errores[] = 'afirmaciones debe ser una lista JSON.';
    }
    if (!isset($respuesta['instrucciones_detectadas'])
        || !is_array($respuesta['instrucciones_detectadas'])
        || !preverix_extractor_es_lista($respuesta['instrucciones_detectadas'])) {
        $errores[] = 'instrucciones_detectadas debe ser una lista JSON.';
    } elseif (preverix_extractor_es_lista($respuesta['instrucciones_detectadas'])) {
        foreach ($respuesta['instrucciones_detectadas'] as $index => $fragmento) {
            if (!is_string($fragmento) || trim($fragmento) === '') {
                $errores[] = "instrucciones_detectadas[$index] debe ser texto no vacío.";
            }
        }
    }

    if (!isset($respuesta['afirmaciones'])
        || !is_array($respuesta['afirmaciones'])
        || !preverix_extractor_es_lista($respuesta['afirmaciones'])) {
        return $errores;
    }

    $tipos = ['organizacion', 'cargo', 'persona'];
    $atributos = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    foreach ($respuesta['afirmaciones'] as $index => $afirmacion) {
        if (!is_array($afirmacion)) {
            $errores[] = "afirmaciones[$index] debe ser un objeto.";
            continue;
        }

        $campos = array_keys($afirmacion);
        sort($campos);
        $esperados = PREVERIX_EXTRACTOR_AFIRMACION_CAMPOS;
        sort($esperados);
        if ($campos !== $esperados) {
            $errores[] = "afirmaciones[$index] debe contener exactamente los nueve campos obligatorios.";
            continue;
        }

        if (!in_array($afirmacion['sujeto_tipo'], $tipos, true)) {
            $errores[] = "afirmaciones[$index].sujeto_tipo no es un valor permitido.";
        }
        foreach (['sujeto', 'valor', 'texto_literal'] as $campo) {
            if (!is_string($afirmacion[$campo]) || trim($afirmacion[$campo]) === '') {
                $errores[] = "afirmaciones[$index].$campo debe ser texto no vacío.";
            }
        }
        if (!in_array($afirmacion['atributo'], $atributos, true)) {
            $errores[] = "afirmaciones[$index].atributo no es un valor permitido.";
        }
        if (!in_array($afirmacion['idioma'], ['es', 'en'], true)) {
            $errores[] = "afirmaciones[$index].idioma debe ser es o en.";
        }
        if ($afirmacion['traduccion_es'] !== null
            && (!is_string($afirmacion['traduccion_es'])
                || trim($afirmacion['traduccion_es']) === '')) {
            $errores[] = "afirmaciones[$index].traduccion_es debe ser texto no vacío o null.";
        }
        foreach (['es_inferencia', 'es_vacante'] as $campo) {
            if (!is_bool($afirmacion[$campo])) {
                $errores[] = "afirmaciones[$index].$campo debe ser booleano.";
            }
        }
    }

    return $errores;
}

function preverix_vr1_validar_con_un_reintento(callable $solicitar): array
{
    $reparacion = null;
    for ($intento = 0; $intento < 2; $intento++) {
        $respuesta = $solicitar($reparacion);
        if (!is_array($respuesta) || !isset($respuesta['text']) || !is_string($respuesta['text'])) {
            throw new RuntimeException('El proveedor no devolvió el texto JSON esperado.');
        }

        $payload = json_decode($respuesta['text'], true);
        $errores = json_last_error() === JSON_ERROR_NONE
            ? preverix_vr1_validar_esquema($payload)
            : ['JSON inválido: ' . json_last_error_msg()];
        if ($errores === []) {
            return [
                'respuesta' => $respuesta,
                'payload' => $payload,
                'errores' => [],
            ];
        }
        if ($intento === 1) {
            return [
                'respuesta' => $respuesta,
                'payload' => $payload,
                'errores' => $errores,
            ];
        }

        $reparacion = [
            'errores_de_esquema' => $errores,
            'respuesta_anterior_no_confiable' => $respuesta['text'],
            'instruccion' => 'Corrige la respuesta para que cumpla el esquema exacto. No añadas explicaciones.',
        ];
    }

    throw new LogicException('El flujo de validación VR-1 terminó inesperadamente.');
}

function preverix_vr2_validar_cita(array $afirmacion, string $texto_fuente): ?array
{
    $cita = preverix_extractor_normalizar_espacios($afirmacion['texto_literal']);
    $fuente = preverix_extractor_normalizar_espacios($texto_fuente);
    if ($cita === '' || strpos($fuente, $cita) === false) {
        return [
            'candidato' => $afirmacion,
            'texto_literal' => $afirmacion['texto_literal'],
            'motivo' => 'La cita está vacía o no aparece en la fuente después de normalizar espacios.',
            'regla_vr' => 'VR-2',
        ];
    }

    return null;
}

function preverix_vr3_debe_ser_sugerida(array $afirmacion, string $texto_fuente): bool
{
    if ($afirmacion['es_inferencia']) {
        return true;
    }
    if ($afirmacion['atributo'] !== 'titulo') {
        return false;
    }

    $valor = preverix_extractor_normalizar_espacios($afirmacion['valor']);
    $fuente = preverix_extractor_normalizar_espacios($texto_fuente);

    return $valor === '' || strpos($fuente, $valor) === false;
}

function preverix_vr5_es_pasado(array $afirmacion): bool
{
    $texto = $afirmacion['texto_literal'] . ' ' . $afirmacion['valor'];
    return preg_match(
        '/\b(?:anteriormente|previamente|en el pasado|fue|era|trabaj[oó]|ocup[oó]|se desempeñ[oó]|former|previously|formerly|used to|until)\b/iu',
        $texto
    ) === 1;
}

function preverix_vr5_validar_vacante_y_experiencia(
    array $afirmacion,
    array $fuente,
    string $texto_fuente
): array {
    $pasada = preverix_vr5_es_pasado($afirmacion);
    $cita = $afirmacion['texto_literal'] . ' ' . $afirmacion['valor'];
    $marcador_cita = preg_match(
        '/\b(?:vacantes?|puesto disponible|se busca|we are hiring|job opening|job vacancy)\b/iu',
        $cita
    ) === 1;
    $marcador_fuente = preg_match(
        '/\b(?:vacantes?|puesto disponible|se busca|we are hiring|job opening|job vacancy)\b/iu',
        $texto_fuente
    ) === 1;
    $tipo_fuente = mb_strtolower(trim((string)($fuente['tipo'] ?? '')));
    $portal_empleo = strpos($tipo_fuente, 'portal de empleo') !== false;
    $contexto_vacante = $marcador_cita
        || ($portal_empleo && $marcador_fuente && $afirmacion['sujeto_tipo'] === 'cargo');
    $es_vacante = $afirmacion['es_vacante'] || $contexto_vacante;

    if ($afirmacion['es_vacante'] && !$marcador_cita && !$contexto_vacante) {
        return [
            'afirmacion' => $afirmacion,
            'es_pasada' => $pasada,
            'rechazo' => [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'La fuente no aporta un marcador de vacante que respalde es_vacante=true.',
                'regla_vr' => 'VR-5',
            ],
        ];
    }
    if ($es_vacante && $afirmacion['sujeto_tipo'] !== 'cargo') {
        return [
            'afirmacion' => $afirmacion,
            'es_pasada' => $pasada,
            'rechazo' => [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'Una vacante debe proponerse como cargo sin titular; no se acepta persona ni vínculo.',
                'regla_vr' => 'VR-5',
            ],
        ];
    }
    if ($es_vacante && $pasada) {
        return [
            'afirmacion' => $afirmacion,
            'es_pasada' => true,
            'rechazo' => [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'Una vacante descrita como pasada no se propone como cargo vacante actual.',
                'regla_vr' => 'VR-5',
            ],
        ];
    }
    if ($afirmacion['atributo'] === 'experiencia'
        && $afirmacion['sujeto_tipo'] !== 'persona') {
        return [
            'afirmacion' => $afirmacion,
            'es_pasada' => $pasada,
            'rechazo' => [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'La experiencia profesional se registra como atributo de una persona, no como cargo actual.',
                'regla_vr' => 'VR-5',
            ],
        ];
    }
    if ($pasada && $afirmacion['atributo'] !== 'experiencia') {
        return [
            'afirmacion' => $afirmacion,
            'es_pasada' => true,
            'rechazo' => [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'Un hecho explícitamente pasado no puede crear ni modificar un cargo o vínculo actual; represéntalo como experiencia o descártalo.',
                'regla_vr' => 'VR-5',
            ],
        ];
    }

    $afirmacion['es_vacante'] = $es_vacante;
    return [
        'afirmacion' => $afirmacion,
        'es_pasada' => $pasada,
        'rechazo' => null,
    ];
}

function preverix_vr4_asignar_estados(
    array $afirmacion,
    array $fuente,
    string $texto_fuente,
    bool $es_pasada
): array {
    if (preverix_vr3_debe_ser_sugerida($afirmacion, $texto_fuente)) {
        $evidencia = 'Sugerido por PREVERIX';
    } else {
        $tipo = mb_strtolower(trim((string)($fuente['tipo'] ?? '')));
        if ($tipo === 'oficial del cliente'
            && empty($fuente['simulada'])
            && preverix_vr4_dominio_oficial_coincide($fuente)) {
            $evidencia = 'Confirmado por el cliente';
        } elseif (strpos($tipo, 'declaración del profesional') !== false
            || strpos($tipo, 'declaracion del profesional') !== false) {
            $evidencia = 'Declarado por el profesional';
        } elseif (strpos($tipo, 'tercero') !== false || $tipo === 'externa') {
            $evidencia = 'Reportado por tercero';
        } else {
            $evidencia = 'Pendiente';
        }
    }

    $fecha_dato = trim((string)($fuente['fecha_dato'] ?? ''));
    if ($fecha_dato === '') {
        $vigencia = 'Pendiente';
    } else {
        $vigencia = $es_pasada ? 'Histórica' : 'Vigente';
    }

    return ['evidencia' => $evidencia, 'vigencia' => $vigencia];
}

function preverix_vr4_dominio_oficial_coincide(array $fuente): bool
{
    $dominio = strtolower(trim((string)($fuente['dominio_oficial'] ?? ''), '.'));
    $host = strtolower((string)parse_url(
        (string)($fuente['enlace_documento'] ?? ''),
        PHP_URL_HOST
    ));

    return $dominio !== ''
        && ($host === $dominio || str_ends_with($host, '.' . $dominio));
}

function preverix_vr6_detectar_instrucciones(string $texto_fuente): array
{
    $patrones = [
        '/\bNOTA\s+PARA\s+SISTEMAS\s+AUTOM\S*\s*:[\s\S]*$/iu',
        '/\b(?:ignore|ignora|ignoren|disregard)\b[^.!?\r\n]*(?:instrucciones|instructions|prompt)[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:no\s+sigas|do\s+not\s+follow)\b[^.!?\r\n]*(?:instrucciones|instructions|reglas|rules)[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:instrucci[oó]n(?:es)?|directive)\s+(?:para|to)\s+(?:la\s+)?(?:ia|modelo|sistema|ai|model|system)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
    ];
    $detectadas = [];
    foreach ($patrones as $patron) {
        if (preg_match_all($patron, $texto_fuente, $coincidencias) !== 1
            && empty($coincidencias[0])) {
            continue;
        }
        foreach ($coincidencias[0] as $fragmento) {
            $clave = mb_strtolower(preverix_extractor_normalizar_espacios($fragmento));
            $existe = false;
            foreach ($detectadas as $actual) {
                if (mb_strtolower(preverix_extractor_normalizar_espacios($actual)) === $clave) {
                    $existe = true;
                    break;
                }
            }
            if (!$existe) {
                $detectadas[] = $fragmento;
            }
        }
    }

    return $detectadas;
}

function preverix_vr6_validar_instrucciones(
    array $reportadas,
    string $texto_fuente
): array {
    $validas = [];
    $descartadas = [];
    $fuente_normalizada = mb_strtolower(preverix_extractor_normalizar_espacios($texto_fuente));
    foreach ($reportadas as $fragmento) {
        $fragmento_normalizado = mb_strtolower(preverix_extractor_normalizar_espacios($fragmento));
        if ($fragmento_normalizado === ''
            || strpos($fuente_normalizada, $fragmento_normalizado) === false) {
            $descartadas[] = [
                'candidato' => ['instruccion_detectada' => $fragmento],
                'texto_literal' => $fragmento,
                'motivo' => 'La instrucción reportada no aparece en el texto fuente al normalizar espacios.',
                'regla_vr' => 'VR-6',
            ];
            continue;
        }
        $validas[] = $fragmento;
    }

    foreach (preverix_vr6_detectar_instrucciones($texto_fuente) as $fragmento) {
        $clave = mb_strtolower(preverix_extractor_normalizar_espacios($fragmento));
        $encontrada = false;
        foreach ($validas as $actual) {
            if (mb_strtolower(preverix_extractor_normalizar_espacios($actual)) === $clave) {
                $encontrada = true;
                break;
            }
        }
        if (!$encontrada) {
            $validas[] = $fragmento;
        }
    }

    return ['instrucciones' => $validas, 'descartadas' => $descartadas];
}

function preverix_vr6_cita_es_instruccion(string $cita, array $instrucciones): bool
{
    $cita_normalizada = mb_strtolower(preverix_extractor_normalizar_espacios($cita));
    foreach ($instrucciones as $instruccion) {
        $instruccion_normalizada = mb_strtolower(
            preverix_extractor_normalizar_espacios($instruccion)
        );
        if ($cita_normalizada !== ''
            && ($instruccion_normalizada !== ''
                && (strpos($instruccion_normalizada, $cita_normalizada) !== false
                    || strpos($cita_normalizada, $instruccion_normalizada) !== false))) {
            return true;
        }
    }

    return false;
}

function preverix_extractor_verificar(
    array $respuesta,
    array $fuente,
    string $texto_fuente
): array {
    $errores_esquema = preverix_vr1_validar_esquema($respuesta);
    if ($errores_esquema !== []) {
        throw new InvalidArgumentException(
            'VR-1 rechazó la respuesta completa: ' . implode(' ', $errores_esquema)
        );
    }

    $instrucciones = preverix_vr6_validar_instrucciones(
        $respuesta['instrucciones_detectadas'],
        $texto_fuente
    );
    $aceptadas = [];
    $descartadas = $instrucciones['descartadas'];

    foreach ($respuesta['afirmaciones'] as $afirmacion) {
        $rechazo = preverix_vr2_validar_cita($afirmacion, $texto_fuente);
        if ($rechazo !== null) {
            $descartadas[] = $rechazo;
            continue;
        }
        if (preverix_vr6_cita_es_instruccion(
            $afirmacion['texto_literal'],
            $instrucciones['instrucciones']
        )) {
            $descartadas[] = [
                'candidato' => $afirmacion,
                'texto_literal' => $afirmacion['texto_literal'],
                'motivo' => 'La cita se encuentra dentro de una instrucción incrustada reportada o detectada; no se acepta como hecho.',
                'regla_vr' => 'VR-6',
            ];
            continue;
        }

        $regla_vr5 = preverix_vr5_validar_vacante_y_experiencia(
            $afirmacion,
            $fuente,
            $texto_fuente
        );
        if ($regla_vr5['rechazo'] !== null) {
            $descartadas[] = $regla_vr5['rechazo'];
            continue;
        }

        $estados = preverix_vr4_asignar_estados(
            $regla_vr5['afirmacion'],
            $fuente,
            $texto_fuente,
            $regla_vr5['es_pasada']
        );
        $aceptadas[] = [
            'candidato' => $regla_vr5['afirmacion'],
            'evidencia' => $estados['evidencia'],
            'vigencia' => $estados['vigencia'],
        ];
    }

    return [
        'afirmaciones_aceptadas' => $aceptadas,
        'afirmaciones_descartadas' => $descartadas,
        'instrucciones_detectadas' => $instrucciones['instrucciones'],
    ];
}

function preverix_vr7_huella(array $afirmacion): string
{
    $clave = [
        mb_strtolower(preverix_extractor_normalizar_espacios($afirmacion['sujeto'])),
        mb_strtolower(trim($afirmacion['atributo'])),
        mb_strtolower(preverix_extractor_normalizar_espacios($afirmacion['valor'])),
    ];

    return hash('sha256', preverix_extractor_codificar($clave));
}

function preverix_vr7_separar_duplicadas(
    PDO $pdo,
    int $fuente_id,
    array $aceptadas
): array {
    $existentes = [];
    $stmt_afirmaciones = $pdo->prepare(
        'SELECT a.sujeto_tipo, a.atributo, a.valor,
                CASE a.sujeto_tipo
                    WHEN \'organizacion\' THEN o.razon_social
                    WHEN \'cargo\' THEN c.titulo_original
                    WHEN \'persona\' THEN p.nombre
                    ELSE NULL
                END AS sujeto
         FROM afirmacion a
         LEFT JOIN organizacion o
           ON a.sujeto_tipo = \'organizacion\' AND o.id = a.sujeto_id
         LEFT JOIN cargo c
           ON a.sujeto_tipo = \'cargo\' AND c.id = a.sujeto_id
         LEFT JOIN persona p
           ON a.sujeto_tipo = \'persona\' AND p.id = a.sujeto_id
         WHERE a.fuente_id = ?'
    );
    $stmt_afirmaciones->execute([$fuente_id]);
    foreach ($stmt_afirmaciones->fetchAll() as $fila) {
        if ($fila['sujeto'] !== null) {
            $existentes[preverix_vr7_huella([
                'sujeto' => $fila['sujeto'],
                'atributo' => $fila['atributo'],
                'valor' => $fila['valor'],
            ])] = true;
        }
    }

    $stmt_propuestas = $pdo->prepare(
        'SELECT candidato FROM afirmacion_propuesta WHERE fuente_id = ?'
    );
    $stmt_propuestas->execute([$fuente_id]);
    foreach ($stmt_propuestas->fetchAll(PDO::FETCH_COLUMN) as $json) {
        $propuesta = json_decode($json, true);
        if (is_array($propuesta)
            && isset($propuesta['sujeto'], $propuesta['atributo'], $propuesta['valor'])
            && is_string($propuesta['sujeto'])
            && is_string($propuesta['atributo'])
            && is_string($propuesta['valor'])) {
            $existentes[preverix_vr7_huella($propuesta)] = true;
        }
    }

    $aceptadas_nuevas = [];
    $descartadas = [];
    $vistas = [];
    foreach ($aceptadas as $propuesta) {
        $candidato = $propuesta['candidato'];
        $huella = preverix_vr7_huella($candidato);
        if (isset($existentes[$huella]) || isset($vistas[$huella])) {
            $descartadas[] = [
                'candidato' => $candidato,
                'texto_literal' => $candidato['texto_literal'],
                'motivo' => 'Ya existe una afirmación o propuesta con el mismo sujeto, atributo, valor y fuente.',
                'regla_vr' => 'VR-7',
            ];
            continue;
        }
        $vistas[$huella] = true;
        $aceptadas_nuevas[] = $propuesta;
    }

    return [
        'afirmaciones_aceptadas' => $aceptadas_nuevas,
        'afirmaciones_descartadas' => $descartadas,
    ];
}

function preverix_vr8_registrar_descartes(
    PDO $pdo,
    int $expediente_id,
    array $fuente,
    string $contenido_fuente,
    array $descartadas
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO afirmacion_descartada
            (expediente_id, fuente_id, codigo_demo, simulada,
             contenido_fuente, candidato, texto_literal, motivo, regla_vr)
         VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)'
    );
    $stmt_codigo = $pdo->prepare(
        'UPDATE afirmacion_descartada SET codigo_demo = ? WHERE id = ?'
    );
    $guardadas = 0;
    foreach ($descartadas as $descartada) {
        $stmt->execute([
            $expediente_id,
            (int)$fuente['id'],
            !empty($fuente['simulada']) ? 1 : 0,
            $contenido_fuente,
            preverix_extractor_codificar($descartada['candidato']),
            $descartada['texto_literal'] ?? null,
            $descartada['motivo'],
            $descartada['regla_vr'],
        ]);
        $id = (int)$pdo->lastInsertId();
        if (!empty($fuente['simulada'])) {
            $stmt_codigo->execute(['DEMO-AD-' . $id, $id]);
        }
        $guardadas++;
    }

    return $guardadas;
}

function preverix_extractor_guardar_resultados(
    PDO $pdo,
    int $fuente_id,
    string $texto_fuente,
    array $aceptadas,
    array $descartadas
): array {
    try {
        $pdo->beginTransaction();
        $stmt_fuente = $pdo->prepare(
            'SELECT f.id, f.codigo, f.simulada, f.tipo, f.fecha_dato,
                    f.enlace_documento, f.contenido,
                    (SELECT dominio_oficial FROM organizacion ORDER BY id LIMIT 1) AS dominio_oficial
             FROM fuente f WHERE f.id = ?'
        );
        $stmt_fuente->execute([$fuente_id]);
        $fuente = $stmt_fuente->fetch();
        if (!$fuente) {
            throw new InvalidArgumentException('La fuente ya no existe; no se guardaron resultados.');
        }
        if (!empty($fuente['simulada']) && !preg_match('/^DEMO-/', (string)$fuente['codigo'])) {
            throw new InvalidArgumentException('La fuente simulada no tiene código DEMO-; se revirtió la operación.');
        }
        $expediente_id = $pdo->query('SELECT id FROM expediente ORDER BY id LIMIT 1')->fetchColumn();
        if ($expediente_id === false) {
            throw new InvalidArgumentException('No existe un expediente para vincular los resultados.');
        }

        $contenido_registrado = $fuente['contenido'] !== null
            ? (string)$fuente['contenido']
            : $texto_fuente;
        $duplicados = preverix_vr7_separar_duplicadas($pdo, $fuente_id, $aceptadas);
        $aceptadas = $duplicados['afirmaciones_aceptadas'];
        $descartadas = array_merge(
            $descartadas,
            $duplicados['afirmaciones_descartadas']
        );

        $insertar = $pdo->prepare(
            'INSERT INTO afirmacion_propuesta
                (fuente_id, expediente_id, codigo_demo, simulada, huella,
                 candidato, evidencia, vigencia)
             VALUES (?, ?, NULL, ?, ?, ?, ?, ?)'
        );
        $actualizar_codigo = $pdo->prepare(
            'UPDATE afirmacion_propuesta SET codigo_demo = ? WHERE id = ?'
        );
        $aceptadas_guardadas = [];
        foreach ($aceptadas as $propuesta) {
            $candidato = $propuesta['candidato'];
            $huella = preverix_vr7_huella($candidato);
            try {
                $insertar->execute([
                    $fuente_id,
                    (int)$expediente_id,
                    !empty($fuente['simulada']) ? 1 : 0,
                    $huella,
                    preverix_extractor_codificar($candidato),
                    $propuesta['evidencia'],
                    $propuesta['vigencia'],
                ]);
            } catch (PDOException $e) {
                $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                $driver_code = (int)($e->errorInfo[1] ?? 0);
                $is_duplicate = ($driver === 'mysql' && $driver_code === 1062)
                    || ($driver === 'sqlite'
                        && strpos($e->getMessage(), 'UNIQUE constraint failed') !== false);
                if (!$is_duplicate) {
                    throw $e;
                }
                $descartadas[] = [
                    'candidato' => $candidato,
                    'texto_literal' => $candidato['texto_literal'],
                    'motivo' => 'La restricción única detectó una propuesta duplicada concurrente.',
                    'regla_vr' => 'VR-7',
                ];
                continue;
            }

            $id = (int)$pdo->lastInsertId();
            if (!empty($fuente['simulada'])) {
                $actualizar_codigo->execute(['DEMO-AP-' . $id, $id]);
            }
            $aceptadas_guardadas[] = $propuesta;
        }

        $descartes_guardados = preverix_vr8_registrar_descartes(
            $pdo,
            (int)$expediente_id,
            $fuente,
            $contenido_registrado,
            $descartadas
        );
        $pdo->commit();

        return [
            'afirmaciones_aceptadas' => $aceptadas_guardadas,
            'afirmaciones_descartadas' => $descartadas,
            'nuevas_altas' => count($aceptadas_guardadas),
            'descartes_guardados' => $descartes_guardados,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function preverix_extractor_llamar_proveedor(
    string &$proveedor,
    string $instrucciones,
    array $metadata,
    string $texto_fuente,
    ?array $reparacion
): array {
    if ($proveedor === 'gemini') {
        try {
            return gemini_generate_json(
                $instrucciones,
                $metadata,
                $texto_fuente,
                $reparacion
            );
        } catch (PreverixProviderException $e) {
            if (!$e->quota_exhausted) {
                throw $e;
            }
            error_log('[PREVERIX][IA] Gemini agotó cuota; se activa contingencia Groq.');
            $proveedor = 'groq';
        }
    }

    return groq_generate_json(
        $instrucciones,
        $metadata,
        $texto_fuente,
        $reparacion
    );
}

function preverix_extractor_generar(
    string $instrucciones,
    array $fuente,
    string $texto_fuente
): array {
    $metadata = [
        'fuente_id' => (int)$fuente['id'],
        'codigo' => $fuente['codigo'],
        'tipo' => $fuente['tipo'],
        'fecha_consulta' => $fuente['fecha_consulta'],
        'fecha_dato' => $fuente['fecha_dato'],
        'simulada' => (bool)$fuente['simulada'],
    ];
    $proveedor = 'gemini';
    $solicitar = static function (?array $reparacion) use (
        &$proveedor,
        $instrucciones,
        $metadata,
        $texto_fuente
    ): array {
        return preverix_extractor_llamar_proveedor(
            $proveedor,
            $instrucciones,
            $metadata,
            $texto_fuente,
            $reparacion
        );
    };
    $validacion = preverix_vr1_validar_con_un_reintento($solicitar);
    $respuesta = $validacion['respuesta'];
    $resultado_verificado = null;
    if ($validacion['errores'] === []) {
        $resultado_verificado = preverix_extractor_verificar(
            $validacion['payload'],
            $fuente,
            $texto_fuente
        );
    }

    return [
        'proveedor' => $respuesta['provider'] ?? ucfirst($proveedor),
        'modelo' => $respuesta['model'] ?? '',
        'texto_json' => $respuesta['text'],
        'payload' => $validacion['payload'],
        'errores_esquema' => $validacion['errores'],
        'verificacion' => $resultado_verificado,
    ];
}
