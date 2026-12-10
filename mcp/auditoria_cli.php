<?php
/**
 * Puente CLI que reutiliza exactamente el auditor PHP con la cuenta MCP de solo lectura.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este puente solo se puede ejecutar por PHP CLI.\n");
    exit(1);
}

$usuario = getenv('MCP_DB_USER') ?: '';
$contrasena = getenv('MCP_DB_PASS') ?: '';
$host = getenv('DB_HOST') ?: 'localhost';
$puerto = getenv('DB_PORT') ?: '3306';
$base_datos = getenv('DB_NAME') ?: 'preverix';

if ($usuario !== 'preverix_mcp_ro' || $contrasena === '') {
    fwrite(STDERR, "Configura MCP_DB_USER y MCP_DB_PASS para la cuenta exclusiva de solo lectura.\n");
    exit(1);
}
if ($base_datos !== 'preverix') {
    fwrite(STDERR, "El puente del auditor solo admite la base de datos preverix.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$puerto};dbname={$base_datos};charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

    $actual = (string)$pdo->query('SELECT CURRENT_USER()')->fetchColumn();
    $usuario_actual = trim(explode('@', $actual, 2)[0], "'` ");
    if ($usuario_actual !== $usuario) {
        throw new RuntimeException(
            'La identidad MySQL autenticada no coincide con MCP_DB_USER.'
        );
    }

    $grants = $pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN);
    $grants_normalizados = array_map(
        static function (string $grant): string {
            $grant = str_replace(['`', "'", '"'], '', $grant);
            return strtoupper((string)preg_replace('/\s+/', ' ', trim($grant)));
        },
        $grants
    );
    $uso_global = array_filter(
        $grants_normalizados,
        static fn(string $grant): bool => str_starts_with($grant, 'GRANT USAGE ON *.* TO ')
    );
    $lectura_bd = array_filter(
        $grants_normalizados,
        static fn(string $grant): bool => str_starts_with($grant, 'GRANT SELECT ON PREVERIX.* TO ')
    );
    $grantable = array_filter(
        $grants_normalizados,
        static fn(string $grant): bool => str_contains($grant, 'WITH GRANT OPTION')
    );
    if (count($grants_normalizados) !== 2
        || count($uso_global) !== 1
        || count($lectura_bd) !== 1
        || count($grantable) !== 0) {
        throw new RuntimeException(
            'SHOW GRANTS no confirma permisos exclusivos de USAGE y SELECT sobre preverix.*.'
        );
    }

    require_once __DIR__ . '/../app/src/auditoria.php';
    $pdo->exec('SET TRANSACTION READ ONLY');
    $pdo->beginTransaction();
    $resultado = preverix_auditar_vacios($pdo);
    $pdo->commit();

    echo json_encode(
        $resultado,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error MySQL PDO (' . $error->getCode() . '): ' . $error->getMessage() . "\n");
    exit(1);
} catch (RuntimeException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} catch (JsonException $error) {
    fwrite(STDERR, 'No se pudo serializar el resultado del auditor: ' . $error->getMessage() . "\n");
    exit(1);
}
