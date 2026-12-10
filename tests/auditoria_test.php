<?php

require_once __DIR__ . '/../app/src/auditoria.php';

function auditoria_test_assert(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function auditoria_test_crear_base(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec(
        'CREATE TABLE organizacion (
            id INTEGER PRIMARY KEY,
            dominio_oficial TEXT
        );
        CREATE TABLE expediente (
            id INTEGER PRIMARY KEY,
            organizacion_id INTEGER NOT NULL
        );
        CREATE TABLE celda_matriz (
            id INTEGER PRIMARY KEY,
            expediente_id INTEGER NOT NULL,
            familia TEXT NOT NULL,
            nivel TEXT NOT NULL,
            aplica INTEGER NOT NULL,
            prioridad TEXT NOT NULL,
            UNIQUE (expediente_id, familia, nivel)
        );
        CREATE TABLE cargo (
            id INTEGER PRIMARY KEY,
            organizacion_id INTEGER NOT NULL,
            familia TEXT NOT NULL,
            nivel TEXT NOT NULL,
            titulo_original TEXT NOT NULL,
            idioma TEXT NOT NULL DEFAULT \'español\',
            traduccion TEXT,
            simulado INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE persona (
            id INTEGER PRIMARY KEY,
            identificador TEXT NOT NULL,
            nombre TEXT NOT NULL,
            simulada INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE vinculo (
            id INTEGER PRIMARY KEY,
            persona_id INTEGER NOT NULL,
            organizacion_id INTEGER NOT NULL,
            cargo_id INTEGER,
            inicio TEXT,
            fin TEXT
        );
        CREATE TABLE fuente (
            id INTEGER PRIMARY KEY,
            codigo TEXT,
            tipo TEXT NOT NULL,
            simulada INTEGER NOT NULL DEFAULT 0,
            enlace_documento TEXT,
            autor TEXT,
            seccion TEXT,
            fecha_consulta TEXT,
            fecha_dato TEXT
        );
        CREATE TABLE afirmacion (
            id INTEGER PRIMARY KEY,
            sujeto_tipo TEXT NOT NULL,
            sujeto_id INTEGER NOT NULL,
            atributo TEXT NOT NULL DEFAULT \'\',
            fuente_id INTEGER NOT NULL,
            valor TEXT NOT NULL DEFAULT \'\',
            texto_literal TEXT NOT NULL DEFAULT \'\',
            evidencia TEXT NOT NULL,
            vigencia TEXT NOT NULL,
            version INTEGER NOT NULL DEFAULT 1,
            historico INTEGER NOT NULL DEFAULT 0,
            simulada INTEGER NOT NULL DEFAULT 0,
            codigo_demo TEXT
        );'
    );
    $pdo->exec(
        "INSERT INTO organizacion (id, dominio_oficial) VALUES (1, 'lasbambas.com');
         INSERT INTO expediente (id, organizacion_id) VALUES (1, 1);"
    );

    $insertar_celda = $pdo->prepare(
        'INSERT INTO celda_matriz (id, expediente_id, familia, nivel, aplica, prioridad)
         VALUES (?, 1, ?, ?, ?, ?)'
    );
    $id = 0;
    foreach (preverix_auditoria_familias() as $familia) {
        foreach (preverix_auditoria_niveles() as $nivel) {
            $id++;
            $aplica = !($familia === 'contratos' && $nivel === 'gerencia');
            $insertar_celda->execute([
                $id,
                $familia,
                $nivel,
                $aplica ? 1 : 0,
                'Media',
            ]);
        }
    }

    $insertar_cargo = $pdo->prepare(
        'INSERT INTO cargo (id, organizacion_id, familia, nivel, titulo_original, simulado)
         VALUES (?, 1, ?, ?, ?, ?)'
    );
    $cargos = [
        [10, 'compras de bienes', 'jefatura', 'Cargo DEMO', 1],
        [11, 'compras de bienes', 'profesional', 'Comprador', 0],
        [12, 'contratos', 'jefatura', 'Analista de contratos', 0],
        [13, 'contratos', 'profesional', 'Especialista de contratos', 0],
        [14, 'materiales y almacenes', 'gerencia', 'Gerente de almacenes', 0],
        [15, 'materiales y almacenes', 'jefatura', 'Jefatura de almacenes', 0],
        [16, 'materiales y almacenes', 'profesional', 'Analista de materiales', 0],
    ];
    foreach ($cargos as $cargo) {
        $insertar_cargo->execute($cargo);
    }

    $pdo->exec(
        "INSERT INTO fuente (id, codigo, tipo, simulada, enlace_documento) VALUES
            (1, 'DEMO-F-1', 'otra', 1, NULL),
            (2, 'FUENTE-OFICIAL', 'oficial del cliente', 0, 'https://www.lasbambas.com/dato'),
            (3, 'FUENTE-EXTERNA', 'externa', 0, 'https://example.org/dato'),
            (4, 'FUENTE-OTRA', 'otra', 0, 'https://example.org/otro'),
            (5, 'FUENTE-OFICIAL-SIN-FECHA', 'oficial del cliente', 0, 'https://lasbambas.com/dato')"
    );

    $pdo->exec(
        "INSERT INTO afirmacion
            (id, sujeto_tipo, sujeto_id, fuente_id, valor, texto_literal,
             evidencia, vigencia, historico, simulada, codigo_demo)
         VALUES
            (1, 'cargo', 10, 1, 'DEMO cargo afirmado', 'Cita DEMO del cargo',
                'Declarado por el profesional', 'Vigente', 0, 1, 'DEMO-AF-1'),
            (2, 'cargo', 11, 2, '', '', 'Confirmado por el cliente', 'Vigente', 0, 0, NULL),
            (3, 'cargo', 12, 3, '', '', 'Reportado por tercero', 'Pendiente', 0, 0, NULL),
            (4, 'cargo', 13, 4, '', '', 'Corroborado por fuentes independientes', 'Vigente', 0, 0, NULL),
            (5, 'cargo', 14, 3, '', '', 'Confirmado por el cliente', 'Vigente', 0, 0, NULL),
            (6, 'cargo', 15, 5, '', '', 'Confirmado por el cliente', 'Pendiente', 0, 0, NULL),
            (7, 'cargo', 16, 3, '', '', 'Corroborado por fuentes independientes', 'Histórica', 1, 0, NULL),
            (8, 'persona', 77, 1, 'DEMO relación contractual', 'Cita DEMO para persona',
                'Declarado por el profesional', 'Pendiente', 0, 1, 'DEMO-PERSONA-AF-1')"
    );
    $pdo->exec(
        "INSERT INTO persona (id, identificador, nombre, simulada)
         VALUES (77, 'DEMO-PER-77', 'Persona simulada de prueba', 1);
         INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, inicio, fin)
         VALUES (1, 77, 1, 10, NULL, NULL)"
    );

    return $pdo;
}

function auditoria_test_ejecutar(): void
{
    $pdo = auditoria_test_crear_base();
    $resultado = preverix_auditar_vacios($pdo);
    $por_clave = [];
    foreach ($resultado['celdas'] as $celda) {
        $por_clave[$celda['familia'] . '|' . $celda['nivel']] = $celda;
    }

    auditoria_test_assert(count($resultado['celdas']) === 9, 'Debe devolver las nueve celdas D0.');
    auditoria_test_assert(
        $por_clave['compras de bienes|gerencia']['estado'] === 'Sin evidencia',
        'Una celda sin cargos ni afirmaciones debe quedar Sin evidencia.'
    );
    auditoria_test_assert(
        $por_clave['compras de bienes|jefatura']['estado'] === 'Solo sugerida'
            && $por_clave['compras de bienes|jefatura']['afirmaciones'][0]['codigo_demo'] === 'DEMO-AF-1',
        'Los registros DEMO deben seguir visibles y no contar como evidencia factual.'
    );
    auditoria_test_assert(
        $por_clave['compras de bienes|jefatura']['cargos'][0]['idioma'] === 'español'
            && $por_clave['compras de bienes|jefatura']['cargos'][0]['afirmaciones'][0]['texto_literal']
                === 'Cita DEMO del cargo',
        'El mapa debe recibir título, traducción e información literal de la afirmación desde el auditor.'
    );
    auditoria_test_assert(
        $por_clave['compras de bienes|jefatura']['cargos'][0]['personas_vinculadas'][0]['identificador']
                === 'DEMO-PER-77'
            && $por_clave['compras de bienes|jefatura']['cargos'][0]['personas_vinculadas'][0]['afirmaciones'][0]['codigo_demo']
                === 'DEMO-PERSONA-AF-1'
            && $por_clave['compras de bienes|jefatura']['registros_simulados']
                === ['cargos' => 1, 'afirmaciones' => 2, 'personas' => 1, 'fuentes' => 1, 'total' => 5],
        'A2: los detalles y conteos DEMO deben incluir cargo, persona, afirmaciones y fuente sin salir de SQLite en memoria.'
    );
    auditoria_test_assert(
        $por_clave['compras de bienes|profesional']['estado'] === 'Con evidencia del cliente',
        'La fuente oficial con dominio coincidente y vigencia actual debe calificar.'
    );
    auditoria_test_assert(
        $por_clave['contratos|gerencia']['estado'] === 'No aplica'
            && !$por_clave['contratos|gerencia']['vacio'],
        'Una celda no aplicable no debe generar vacío.'
    );
    auditoria_test_assert(
        $por_clave['contratos|jefatura']['estado'] === 'Evidencia parcial',
        'La evidencia reportada, sin corroboración vigente, debe ser parcial.'
    );
    auditoria_test_assert(
        $por_clave['contratos|profesional']['estado'] === 'Con evidencia del cliente',
        'La corroboración no simulada con vigencia actual debe calificar.'
    );
    auditoria_test_assert(
        $por_clave['materiales y almacenes|gerencia']['estado'] === 'Solo sugerida',
        'Una afirmación Confirmada con fuente no oficial no debe calificar como confirmada.'
    );
    auditoria_test_assert(
        $por_clave['materiales y almacenes|jefatura']['estado'] === 'Solo sugerida',
        'Una confirmación sin vigencia actual debe degradarse conservadoramente.'
    );
    auditoria_test_assert(
        $por_clave['materiales y almacenes|profesional']['estado'] === 'Sin evidencia'
            && $por_clave['materiales y almacenes|profesional']['numero_afirmaciones'] === 0
            && $por_clave['materiales y almacenes|profesional']['numero_afirmaciones_historicas'] === 1,
        'Las afirmaciones históricas deben conservarse, excluirse del conteo actual e informar su número.'
    );
    auditoria_test_assert(
        $por_clave['compras de bienes|jefatura']['consultas_previstas'][0]['consulta']
            === 'Las Bambas jefe compras bienes',
        'Las consultas previstas deben conservar el texto del D0.'
    );
    auditoria_test_assert(
        count($resultado['vacios']) === 6 && $resultado['mensaje'] === null,
        'Solo las celdas con vacío deben aparecer en vacios.'
    );

    $sin_registros = auditoria_test_crear_base();
    $sin_registros->exec('DELETE FROM afirmacion; DELETE FROM cargo');
    $matriz_vacia = preverix_auditar_vacios($sin_registros);
    auditoria_test_assert(
        count($matriz_vacia['vacios']) === 8
            && count(array_filter(
                $matriz_vacia['celdas'],
                static fn(array $celda): bool => $celda['estado'] === 'Sin evidencia'
            )) === 8,
        'Una matriz sin cargos ni afirmaciones debe declarar vacías las ocho celdas aplicables y mantener la no aplicable.'
    );

    $pdo->exec('UPDATE celda_matriz SET aplica = 0');
    $sin_vacios = preverix_auditar_vacios($pdo);
    auditoria_test_assert(
        $sin_vacios['vacios'] === []
            && $sin_vacios['mensaje']
                === 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
        'La respuesta sin vacíos debe usar el mensaje prescrito exactamente.'
    );

    echo "A2 OK: detalles vinculados y registros DEMO comprobados en SQLite en memoria; sin escrituras MySQL\n";
    echo "OK: nueve celdas, cinco estados, evidencia vigente, fuentes oficiales, DEMO, históricos y mensaje sin vacíos\n";
}

auditoria_test_ejecutar();
