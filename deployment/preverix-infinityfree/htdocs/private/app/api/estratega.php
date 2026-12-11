<?php
/**
 * Endpoint de chat R01. El agente solo consulta mediante la cuenta MCP de lectura.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

require_once __DIR__ . '/../config/gemini.php';
require_once __DIR__ . '/../src/estratega.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(
        ['error' => 'Método no permitido. Usa GET para el historial o POST para consultar.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($metodo === 'GET') {
    echo json_encode(
        ['historial' => $_SESSION['estratega_turnos'] ?? []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$token_sesion = $_SESSION['estratega_csrf'] ?? '';
$token_solicitud = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($token_sesion)
    || $token_sesion === ''
    || !is_string($token_solicitud)
    || !hash_equals($token_sesion, $token_solicitud)) {
    http_response_code(403);
    echo json_encode(
        ['error' => 'La sesión del chat expiró. Recarga la pantalla e inténtalo de nuevo.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$tipo_contenido = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (strpos($tipo_contenido, 'application/json') !== 0) {
    http_response_code(415);
    echo json_encode(
        ['error' => 'El chat acepta solicitudes JSON.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$cuerpo = file_get_contents('php://input');
if ($cuerpo === false || strlen($cuerpo) > 16000) {
    http_response_code(413);
    echo json_encode(
        ['error' => 'La solicitud del chat está vacía o excede el límite permitido.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

try {
    $solicitud = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    http_response_code(400);
    echo json_encode(
        ['error' => 'El cuerpo de la solicitud no es JSON válido.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$campos_solicitud = is_array($solicitud) ? array_keys($solicitud) : [];
if (array_diff($campos_solicitud, ['mensaje']) !== []) {
    http_response_code(400);
    echo json_encode(
        ['error' => 'La solicitud contiene campos no permitidos.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$mensaje = is_array($solicitud) ? ($solicitud['mensaje'] ?? null) : null;
$longitud = is_string($mensaje) ? preg_match_all('/./us', $mensaje, $caracteres) : false;
if (!is_string($mensaje) || $longitud === false || trim($mensaje) === '' || $longitud > 1500) {
    http_response_code(400);
    echo json_encode(
        ['error' => 'Escribe una pregunta de hasta 1500 caracteres.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$pdo = null;
if (function_exists('set_time_limit')) {
    @set_time_limit(55);
}
try {
    preverix_estratega_cargar_prompt();
    $api_key = trim((string)getenv('GEMINI_API_KEY'));
    if ($api_key === '' || strpos($api_key, 'TU_CLAVE_') === 0) {
        throw new RuntimeException('Configura GEMINI_API_KEY localmente para habilitar Gemini.');
    }
    $pdo = preverix_estratega_conectar_lectura();
    $historial = $_SESSION['estratega_contexto'] ?? [];
    if (!is_array($historial)) {
        $historial = [];
    }
    $resultado = preverix_estratega_conversar($pdo, trim($mensaje), $historial);

    $historial[] = ['role' => 'user', 'content' => trim($mensaje)];
    $historial[] = ['role' => 'model', 'content' => $resultado['respuesta_json']];
    $_SESSION['estratega_contexto'] = array_slice($historial, -12);

    $turnos = $_SESSION['estratega_turnos'] ?? [];
    if (!is_array($turnos)) {
        $turnos = [];
    }
    $turnos[] = [
        'pregunta' => trim($mensaje),
        'respuesta' => $resultado['respuesta'],
        'plan' => $resultado['plan'],
        'rfq_recibida' => $resultado['rfq_recibida'],
        'trazas' => $resultado['trazas'],
        'citas' => $resultado['citas'],
        'herramientas_consultadas' => $resultado['herramientas_consultadas'],
        'advertencias' => $resultado['advertencias'],
    ];
    $_SESSION['estratega_turnos'] = array_slice($turnos, -6);

    echo json_encode(
        ['turno' => end($_SESSION['estratega_turnos'])],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    echo json_encode(
        ['error' => $error->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (PreverixProviderException $error) {
    error_log('[PREVERIX][Estratega][Gemini] ' . $error->getMessage());
    http_response_code(502);
    echo json_encode(
        ['error' => $error->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (PDOException $error) {
    error_log('[PREVERIX][Estratega][DB] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => 'No se pudo consultar la base con la cuenta de solo lectura.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (JsonException $error) {
    error_log('[PREVERIX][Estratega][JSON] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => 'No se pudo serializar la respuesta del agente.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (RuntimeException $error) {
    error_log('[PREVERIX][Estratega] ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(
        ['error' => $error->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} finally {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
