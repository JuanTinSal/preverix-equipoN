<?php
declare(strict_types=1);

function preverix_n8n_token_configurado(): string
{
    $token = (string)getenv('PREVERIX_N8N_API_TOKEN');
    if ($token !== '') {
        return $token;
    }
    $ruta = __DIR__ . '/../config/config.php';
    if (is_file($ruta)) {
        ob_start();
        $config = require $ruta;
        ob_end_clean();
        if (is_array($config)) {
            return (string)($config['n8n_api_token'] ?? '');
        }
    }
    return '';
}

function preverix_n8n_autorizar(): bool
{
    $esperado = preverix_n8n_token_configurado();
    $cabecera = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($cabecera === '' && function_exists('getallheaders')) {
        $cabeceras = getallheaders();
        $cabecera = (string)($cabeceras['Authorization'] ?? $cabeceras['authorization'] ?? '');
    }
    if ($esperado === '' || strlen($esperado) < 32
        || preg_match('/^Bearer\s+(.+)$/i', $cabecera, $coincidencia) !== 1) {
        return false;
    }
    return hash_equals($esperado, trim($coincidencia[1]));
}

function preverix_n8n_responder(int $estado, array $contenido): void
{
    http_response_code($estado);
    echo json_encode(
        $contenido,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}
