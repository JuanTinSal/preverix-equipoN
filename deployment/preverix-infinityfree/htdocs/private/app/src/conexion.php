<?php
/**
 * PREVERIX — conexion.php
 * Carga credenciales desde app/config/config.php (excluido de Git).
 * Si no existe config.php, cae a variables de entorno.
 * Devuelve $pdo listo para usar con sentencias preparadas (PDO).
 */

$config_path = __DIR__ . '/../config/config.php';
$app_env = strtolower(trim((string)(getenv('APP_ENV') ?: 'local')));

if (file_exists($config_path)) {
    $cfg = require $config_path;
    $host   = $cfg['db_host'] ?? 'localhost';
    $port   = $cfg['db_port'] ?? '3306';
    $dbname = $cfg['db_name'] ?? 'preverix';
    $user   = $cfg['db_user'] ?? 'root';
    $pass   = $cfg['db_pass'] ?? '';
} else {
    // Fallback: variables de entorno (producción / CI)
    $host   = getenv('DB_HOST') ?: 'localhost';
    $port   = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: 'preverix';
    $user   = getenv('DB_USER') ?: 'root';
    $pass   = getenv('DB_PASS') ?: '';
}

try {
    if (in_array($app_env, ['prod', 'production'], true)
        && (strcasecmp(trim((string)$user), 'root') === 0 || $pass === '')) {
        throw new RuntimeException(
            'Production requires a non-root MySQL account with a non-empty password.'
        );
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // sentencias preparadas reales
        ]
    );
} catch (Throwable $e) {
    error_log('[PREVERIX] DB error: ' . $e->getMessage());
    http_response_code(500);
    if (defined('PREVERIX_API_JSON')) {
        throw new RuntimeException('Error de conexión a la base de datos.');
    }
    // Mensaje genérico al navegador; detalle solo en el log
    die('<p style="font-family:sans-serif;color:#c0392b;padding:2rem">
         Error de conexión a la base de datos. Verifica la configuración privada del servidor.</p>');
}
