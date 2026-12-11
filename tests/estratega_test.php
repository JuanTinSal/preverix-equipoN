<?php
require_once __DIR__ . '/../app/config/gemini.php';
require_once __DIR__ . '/../app/src/estratega.php';

function estratega_assert(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function estratega_rechaza(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (InvalidArgumentException | RuntimeException $error) {
        return;
    }
    throw new RuntimeException($mensaje);
}

$nombres = array_column(preverix_estratega_declaraciones_herramientas(), 'name');
estratega_assert(
    $nombres === ['buscar_cargos', 'ver_afirmaciones', 'ver_vacios', 'ver_expediente'],
    'La lista de funciones de solo lectura no coincide.'
);

$expediente_fixture = new PDO('sqlite::memory:');
$expediente_fixture->exec('CREATE TABLE organizacion (id INTEGER PRIMARY KEY, razon_social TEXT)');
$expediente_fixture->exec('CREATE TABLE expediente (id INTEGER PRIMARY KEY, organizacion_id INTEGER, oferta TEXT, ruta TEXT, objetivo TEXT)');
$expediente_fixture->exec('CREATE TABLE accion (id INTEGER PRIMARY KEY, expediente_id INTEGER, paso TEXT, estado TEXT)');
$expediente_fixture->exec("INSERT INTO organizacion VALUES (1, 'Cliente de prueba')");
$expediente_fixture->exec("INSERT INTO expediente VALUES (1, 1, 'FRP', 'R01', 'Preparar RFQ')");
for ($id = 1; $id <= 7; $id++) {
    $expediente_fixture->exec("INSERT INTO accion VALUES ({$id}, 1, 'Paso {$id}', 'pendiente')");
}
$expediente_irregular = preverix_estratega_ver_expediente($expediente_fixture);
estratega_assert(
    count($expediente_irregular['acciones']) === 7
        && $expediente_irregular['acciones'][6]['id'] === 7
        && $expediente_irregular['acciones'][6]['categoria'] === 'No clasificada'
        && count($expediente_irregular['advertencias']) === 1,
    'El estratega debe conservar acciones fuera del conjunto estándar sin inferir su categoría.'
);

$argumentos = preverix_estratega_validar_argumentos(
    'buscar_cargos',
    ['familia' => 'contratos', 'nivel' => 'jefatura', 'solo_sin_titular' => true]
);
estratega_assert(
    $argumentos['familia'] === 'contratos'
        && $argumentos['nivel'] === 'jefatura'
        && $argumentos['solo_sin_titular'] === true,
    'No se conservaron los filtros permitidos.'
);

estratega_rechaza(
    static fn() => preverix_estratega_validar_argumentos(
        'buscar_cargos',
        ['familia' => 'inventada']
    ),
    'Se aceptó una familia ajena a la matriz.'
);
estratega_rechaza(
    static fn() => preverix_estratega_validar_argumentos(
        'buscar_cargos',
        ['familia' => 'contratos', 'sql' => 'DROP TABLE cargo']
    ),
    'Se aceptó un argumento que no es parte de la función.'
);
estratega_rechaza(
    static fn() => preverix_estratega_validar_argumentos('consulta_sql', []),
    'Se aceptó una herramienta no autorizada.'
);

$salida_sin_evidencia = [
    'respuesta' => 'Falta verificar el canal oficial antes de recomendar un contacto.',
    'rfq_recibida' => false,
    'plan' => [[
        'paso' => 'Verificar el canal oficial de proveedores',
        'cargo_codigo' => null,
        'canal' => 'pendiente de verificar',
        'pertinencia' => 'alta',
        'confianza' => 'baja',
        'afirmacion_ids' => [],
        'fuente_ids' => [],
    ]],
];
$validada = preverix_estratega_validar_plan($salida_sin_evidencia, []);
estratega_assert(
    $validada['rfq_recibida'] === false && count($validada['plan']) === 1,
    'No se aceptó una tarea de verificación sin atribución de hechos.'
);

$trazas = [[
    'herramienta' => 'ver_afirmaciones',
    'resultado' => [
        'codigo' => 'CARGO-0002',
        'sujeto_tipo' => 'cargo',
        'sujeto_id' => 2,
        'afirmaciones' => [[
            'id' => 7,
            'codigo' => 'AFIRMACION-0007',
            'sujeto_tipo' => 'cargo',
            'sujeto_id' => 2,
            'atributo' => 'canal',
            'valor' => 'portal oficial',
            'texto_literal' => 'Canal oficial de proveedores.',
            'evidencia' => 'Confirmado por el cliente',
            'vigencia' => 'Vigente',
            'historico' => false,
            'simulada' => false,
            'fuente' => [
                'id' => 3,
                'tipo' => 'oficial del cliente',
                'enlace_documento' => 'https://proveedores.example.test/',
                'dominio_oficial' => 'proveedores.example.test',
                'simulada' => false,
            ],
        ]],
    ],
]];
$salida_con_evidencia = [
    'respuesta' => 'El canal registrado aparece en CARGO-0002 y AFIRMACION-0007.',
    'rfq_recibida' => false,
    'plan' => [[
        'paso' => 'Revisar el canal oficial antes de iniciar el registro',
        'cargo_codigo' => 'CARGO-0002',
        'canal' => 'portal oficial',
        'pertinencia' => 'alta',
        'confianza' => 'alta',
        'afirmacion_ids' => [7],
        'fuente_ids' => [3],
    ]],
];
$validada = preverix_estratega_validar_plan($salida_con_evidencia, $trazas);
estratega_assert(
    $validada['plan'][0]['cargo_codigo'] === 'CARGO-0002'
        && isset($validada['registro']['afirmaciones'][7]),
    'No se reconoció la afirmación y el cargo consultados.'
);

$salida_confianza_sin_respaldo = [
    'respuesta' => 'La evidencia debe verificarse antes de actuar.',
    'rfq_recibida' => false,
    'plan' => [[
        'paso' => 'Revisar la evidencia registrada',
        'cargo_codigo' => null,
        'canal' => 'pendiente de verificar',
        'pertinencia' => 'media',
        'confianza' => 'alta',
        'afirmacion_ids' => [7],
        'fuente_ids' => [3],
    ]],
];
$traza_fuente_no_oficial = $trazas;
$traza_fuente_no_oficial[0]['resultado']['afirmaciones'][0]['fuente']['tipo']
    = 'reportada por tercero';
estratega_rechaza(
    static fn() => preverix_estratega_validar_plan(
        $salida_confianza_sin_respaldo,
        $traza_fuente_no_oficial
    ),
    'Se aceptó confianza alta para una confirmación sin fuente oficial del cliente.'
);

$traza_historica = $trazas;
$traza_historica[0]['resultado']['afirmaciones'][0]['historica'] = true;
estratega_rechaza(
    static fn() => preverix_estratega_validar_plan(
        $salida_confianza_sin_respaldo,
        $traza_historica
    ),
    'Se aceptó confianza alta para una afirmación histórica.'
);

$salida_inventada = $salida_con_evidencia;
$salida_inventada['plan'][0]['cargo_codigo'] = 'CARGO-9999';
estratega_rechaza(
    static fn() => preverix_estratega_validar_plan($salida_inventada, $trazas),
    'Se aceptó un cargo que no devolvieron las herramientas.'
);

$salida_rfq = $salida_sin_evidencia;
$salida_rfq['rfq_recibida'] = true;
estratega_rechaza(
    static fn() => preverix_estratega_validar_plan($salida_rfq, []),
    'Se aceptó una RFQ no comprobada.'
);

$salida_contacto = $salida_sin_evidencia;
$salida_contacto['respuesta'] = 'Escribe a compras@ejemplo.test.';
estratega_rechaza(
    static fn() => preverix_estratega_validar_plan($salida_contacto, []),
    'Se aceptó un correo no respaldado.'
);

echo "Pruebas del contrato del Estratega aprobadas.\n";
