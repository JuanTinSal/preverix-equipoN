<?php
/**
 * Endpoint GET de solo lectura para la auditoría determinista PREVERIX.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

require_once __DIR__ . '/../src/n8n_auth.php';

if (preverix_n8n_token_configurado() === '' || strlen(preverix_n8n_token_configurado()) < 32) {
    preverix_n8n_responder(503, ['error' => 'El endpoint no está configurado.']);
}
if (!preverix_n8n_autorizar()) {
    preverix_n8n_responder(401, ['error' => 'No autorizado.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(
        ['error' => 'Método no permitido. Usa GET para consultar la auditoría.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

try {
    if (!defined('PREVERIX_API_JSON')) {
        define('PREVERIX_API_JSON', true);
    }
    ob_start();
    try {
        require_once __DIR__ . '/../src/conexion.php';
    } catch (RuntimeException $error) {
        ob_end_clean();
        throw $error;
    }
    $salida_inicializacion = ob_get_clean();
    if ($salida_inicializacion !== false
        && trim($salida_inicializacion, "\xEF\xBB\xBF \t\n\r\0\x0B") !== '') {
        error_log('[PREVERIX][Auditoría] La inicialización de la conexión produjo salida inesperada.');
        throw new RuntimeException('No se pudo inicializar la conexión para la auditoría.');
    }

    require_once __DIR__ . '/../src/auditoria.php';
    $resultado = preverix_auditar_vacios($pdo);
    echo json_encode(
        $resultado,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
} catch (PDOException $error) {
    error_log('[PREVERIX][Auditoría][DB] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => 'No se pudo consultar la matriz de auditoría. Revisa el registro del servidor.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (RuntimeException $error) {
    error_log('[PREVERIX][Auditoría] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => $error->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (JsonException $error) {
    error_log('[PREVERIX][Auditoría][JSON] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(
        ['error' => 'No se pudo serializar el resultado de auditoría.'],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
