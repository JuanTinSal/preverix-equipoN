<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/src/n8n_auth.php';
require_once __DIR__ . '/../app/src/informe.php';

function informe_test_assert(bool $ok, string $mensaje): void
{
    if (!$ok) {
        throw new RuntimeException($mensaje);
    }
}

$auditoria = ['celdas' => array_fill(0, 9, ['codigo' => 'CM-01']), 'vacios' => []];
$resumen_1000 = str_repeat('á', 992) . "\nB\nC\nD\nE";
$valida = preverix_informe_validar_entrada(['resumen' => $resumen_1000, 'auditoria' => $auditoria]);
informe_test_assert(preg_match_all('/./us', $valida['resumen'], $cuenta) === 1000, 'Debe aceptar exactamente 1000 caracteres UTF-8 en cinco líneas.');

try {
    preverix_informe_validar_entrada(['resumen' => str_repeat('a', 993) . "\nB\nC\nD\nE", 'auditoria' => $auditoria]);
    throw new RuntimeException('Se aceptó un resumen de 1001 caracteres.');
} catch (LengthException $esperado) {
}

try {
    preverix_informe_validar_entrada(['resumen' => "A\nB\nC\nD\nE", 'auditoria' => ['celdas' => [], 'vacios' => []]]);
    throw new RuntimeException('Se aceptó una auditoría incompleta.');
} catch (InvalidArgumentException $esperado) {
}

putenv('PREVERIX_N8N_API_TOKEN=12345678901234567890123456789012');
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer 12345678901234567890123456789012';
informe_test_assert(preverix_n8n_autorizar(), 'Debe aceptar el Bearer correcto.');
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer token-incorrecto';
informe_test_assert(!preverix_n8n_autorizar(), 'Debe rechazar un Bearer incorrecto.');
$_SERVER['HTTP_AUTHORIZATION'] = 'Basic abc';
informe_test_assert(!preverix_n8n_autorizar(), 'Debe rechazar autenticación distinta de Bearer.');
putenv('PREVERIX_N8N_API_TOKEN');

echo "Pruebas de entrada y autenticación de informes aprobadas.\n";
