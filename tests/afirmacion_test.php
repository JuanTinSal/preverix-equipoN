<?php

require_once __DIR__ . '/../app/src/afirmacion.php';

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function entrada_afirmacion(
    string $sujeto,
    string $fuente,
    string $valor,
    string $vigencia = 'Vigente'
): array {
    return [
        'modo' => 'nueva',
        'sujeto' => $sujeto,
        'atributo' => 'dato_prueba',
        'valor' => $valor,
        'texto_literal' => 'Cita de prueba de la fuente.',
        'fuente_id' => $fuente,
        'evidencia' => 'Declarado por el profesional',
        'vigencia' => $vigencia,
    ];
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("
    CREATE TABLE organizacion (
        id INTEGER PRIMARY KEY,
        razon_social TEXT NOT NULL,
        dominio_oficial TEXT
    );
    CREATE TABLE expediente (
        id INTEGER PRIMARY KEY,
        organizacion_id INTEGER NOT NULL
    );
    CREATE TABLE cargo (
        id INTEGER PRIMARY KEY,
        organizacion_id INTEGER NOT NULL,
        titulo_original TEXT NOT NULL,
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
        organizacion_id INTEGER NOT NULL
    );
    CREATE TABLE fuente (
        id INTEGER PRIMARY KEY,
        autor TEXT,
        tipo TEXT NOT NULL,
        enlace_documento TEXT,
        fecha_consulta TEXT NOT NULL,
        fecha_dato TEXT,
        simulada INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE afirmacion (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        fuente_id INTEGER NOT NULL,
        expediente_id INTEGER NOT NULL,
        sujeto_tipo TEXT NOT NULL,
        sujeto_id INTEGER NOT NULL,
        atributo TEXT NOT NULL,
        valor TEXT NOT NULL,
        texto_literal TEXT NOT NULL,
        evidencia TEXT NOT NULL,
        vigencia TEXT NOT NULL,
        version INTEGER NOT NULL,
        anterior_id INTEGER UNIQUE,
        historico INTEGER NOT NULL DEFAULT 0,
        codigo_demo TEXT,
        simulada INTEGER NOT NULL DEFAULT 0
    );
    INSERT INTO organizacion VALUES (1, 'Organizacion de prueba', 'cliente.example');
    INSERT INTO expediente VALUES (1, 1);
    INSERT INTO persona VALUES (7, 'DEMO-P07', 'Persona ficticia de prueba', 1);
    INSERT INTO fuente VALUES (1, 'External source', 'externa', 'https://externa.example/dato', '2026-12-07', NULL, 0);
    INSERT INTO fuente VALUES (2, 'Demo source without date', 'otra', 'https://demo.example/dato', '2026-12-07', NULL, 1);
    INSERT INTO fuente VALUES (3, 'Demo source dated', 'otra', 'https://demo.example/dato-vigente', '2026-12-07', '2026-12-01', 1);
    INSERT INTO fuente VALUES (4, 'DEMO-F-A', 'Fuente oficial del cliente (simulada)', NULL, '2026-12-07', '2026-08-12', 1);
");

try {
    guardar_afirmacion_p4($pdo, entrada_afirmacion('organizacion:1', '', 'sin fuente'));
    throw new RuntimeException('V1: se aceptó una afirmación sin fuente.');
} catch (InvalidArgumentException $e) {
    comprobar(str_contains($e->getMessage(), 'fuente es obligatoria'), 'V1: mensaje de fuente ausente incorrecto.');
}
comprobar(
    (int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn() === 0,
    'V1: una fuente ausente dejó una fila persistida.'
);
comprobar(!$pdo->inTransaction(), 'V1: la transacción no se revirtió.');

$opciones = listar_opciones_afirmacion($pdo);
comprobar(
    count($opciones['organizaciones']) === 1 && count($opciones['personas']) === 1,
    'P4 no consultó las opciones de sujeto desde la base de datos.'
);

$request_method = $_SERVER['REQUEST_METHOD'] ?? null;
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include __DIR__ . '/../app/views/afirmacion.php';
$html_p4 = ob_get_clean();
if ($request_method === null) {
    unset($_SERVER['REQUEST_METHOD']);
} else {
    $_SERVER['REQUEST_METHOD'] = $request_method;
}
comprobar(
    strpos($html_p4, 'Registrar afirmación') !== false
        && strpos($html_p4, 'Confirmado por el cliente') !== false
        && strpos($html_p4, 'Vigente') !== false
        && strpos($html_p4, 'Histórica') !== false,
    'La vista P4 no muestra formulario y opciones de dominio.'
);

$resultado_v4 = guardar_afirmacion_p4(
    $pdo,
    entrada_afirmacion('organizacion:1', '1', 'Dato con fecha desconocida')
);
$stmt = $pdo->prepare('SELECT vigencia FROM afirmacion WHERE id = ?');
$stmt->execute([$resultado_v4['id']]);
comprobar(
    $stmt->fetchColumn() === 'Pendiente' && $resultado_v4['vigencia_forzada'],
    'V4: sin fecha del dato no se forzó vigencia Pendiente.'
);

try {
    guardar_afirmacion_p4(
        $pdo,
        entrada_afirmacion('persona:7', '1', 'Fuente no simulada')
    );
    throw new RuntimeException('Se aceptó una fuente real para una persona ficticia.');
} catch (InvalidArgumentException $e) {
    comprobar(str_contains($e->getMessage(), 'fuente marcada como simulada'), 'Regla INV-8 incorrecta.');
}

$primera = guardar_afirmacion_p4(
    $pdo,
    entrada_afirmacion('persona:7', '3', 'Valor original')
);
$correccion = entrada_afirmacion('persona:7', '3', 'Valor corregido');
$correccion['modo'] = 'corregir';
$correccion['af_id'] = (string)$primera['id'];
$segunda = guardar_afirmacion_p4($pdo, $correccion);

$stmt = $pdo->prepare('SELECT valor, historico FROM afirmacion WHERE id = ?');
$stmt->execute([$primera['id']]);
$anterior = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt->execute([$segunda['id']]);
$actual = $stmt->fetch(PDO::FETCH_ASSOC);
comprobar(
    $anterior['valor'] === 'Valor original' && (int)$anterior['historico'] === 1,
    'La corrección reemplazó el valor original o no lo marcó histórico.'
);
comprobar(
    $actual['valor'] === 'Valor corregido'
        && (int)$actual['historico'] === 0
        && $segunda['version'] === 2
        && $segunda['vigencia'] === 'Vigente',
    'La nueva versión no quedó vigente o no encadenó la versión anterior.'
);
$stmt_demo = $pdo->prepare(
    'SELECT codigo_demo, simulada FROM afirmacion WHERE id = ?'
);
$stmt_demo->execute([$segunda['id']]);
$registro_demo = $stmt_demo->fetch(PDO::FETCH_ASSOC);
comprobar(
    $registro_demo['codigo_demo'] === 'DEMO-AF-' . $segunda['id']
        && (int)$registro_demo['simulada'] === 1,
    'Una afirmación derivada de una fuente simulada no recibió marca y código DEMO-.'
);

$confirmacion_simulada = entrada_afirmacion(
    'organizacion:1',
    '4',
    'No debe elevarse una fuente simulada',
    'Pendiente'
);
$confirmacion_simulada['evidencia'] = 'Confirmado por el cliente';
try {
    guardar_afirmacion_p4($pdo, $confirmacion_simulada);
    throw new RuntimeException('Una fuente simulada se aceptó como confirmación del cliente.');
} catch (InvalidArgumentException $e) {
    comprobar(
        str_contains($e->getMessage(), 'requiere una fuente oficial'),
        'La fuente oficial simulada no fue rechazada como Confirmado por el cliente.'
    );
}

$pdo->exec(
    'CREATE TRIGGER forzar_error_historico BEFORE UPDATE OF historico ON afirmacion
     WHEN OLD.id = ' . (int)$segunda['id'] . '
     BEGIN SELECT RAISE(ABORT, "fallo de prueba"); END'
);
$conteo_antes = (int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
$tercera = entrada_afirmacion('persona:7', '3', 'No debe persistir');
$tercera['modo'] = 'corregir';
$tercera['af_id'] = (string)$segunda['id'];
try {
    guardar_afirmacion_p4($pdo, $tercera);
    throw new RuntimeException('La falla simulada no detuvo la corrección.');
} catch (RuntimeException $e) {
    comprobar(!$pdo->inTransaction(), 'El error no revirtió la transacción.');
}
comprobar(
    (int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn() === $conteo_antes,
    'La inserción parcial sobrevivió al rollback.'
);
$stmt->execute([$segunda['id']]);
comprobar(
    (int)$stmt->fetch(PDO::FETCH_ASSOC)['historico'] === 0,
    'El rollback no restauró la versión anterior como vigente.'
);

echo "OK: V1 fuente obligatoria, V4 vigencia pendiente, INV-8, versionado y rollback\n";
