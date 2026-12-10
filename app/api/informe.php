<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

require_once __DIR__ . '/../src/n8n_auth.php';
require_once __DIR__ . '/../src/informe.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    preverix_n8n_responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}
if (preverix_n8n_token_configurado() === '' || strlen(preverix_n8n_token_configurado()) < 32) {
    preverix_n8n_responder(503, ['ok' => false, 'error' => 'El endpoint no está configurado.']);
}
if (!preverix_n8n_autorizar()) {
    preverix_n8n_responder(401, ['ok' => false, 'error' => 'No autorizado.']);
}
$tipo = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (strpos($tipo, 'application/json') !== 0) {
    preverix_n8n_responder(415, ['ok' => false, 'error' => 'Se requiere contenido JSON.']);
}
$cuerpo = file_get_contents('php://input');
if (!is_string($cuerpo) || $cuerpo === '' || strlen($cuerpo) > 1200000) {
    preverix_n8n_responder(413, ['ok' => false, 'error' => 'Solicitud vacía o demasiado grande.']);
}
try {
    $entrada = json_decode($cuerpo, true, 64, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    preverix_n8n_responder(400, ['ok' => false, 'error' => 'El cuerpo no es JSON válido.']);
}
try {
    $validada = preverix_informe_validar_entrada($entrada);
} catch (LengthException $error) {
    preverix_n8n_responder(422, ['ok' => false, 'error' => $error->getMessage()]);
} catch (InvalidArgumentException $error) {
    preverix_n8n_responder(400, ['ok' => false, 'error' => $error->getMessage()]);
}
$entrada = $validada;
$auditoria = $entrada['auditoria'];

try {
    if (!defined('PREVERIX_API_JSON')) {
        define('PREVERIX_API_JSON', true);
    }
    require_once __DIR__ . '/../src/conexion.php';
    $json_auditoria = json_encode(
        $auditoria,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    $guardar = $pdo->prepare(
        'INSERT INTO informe_auditoria (resumen, auditoria_json, fecha_ejecucion)
         VALUES (?, ?, CURRENT_TIMESTAMP)'
    );
    $guardar->execute([trim($entrada['resumen']), $json_auditoria]);
    preverix_n8n_responder(201, [
        'ok' => true,
        'id' => (int)$pdo->lastInsertId(),
        'estado' => 'almacenado',
    ]);
} catch (Throwable $error) {
    error_log('[PREVERIX][Informe] ' . $error->getMessage());
    preverix_n8n_responder(500, ['ok' => false, 'error' => 'No se pudo almacenar el informe.']);
}
