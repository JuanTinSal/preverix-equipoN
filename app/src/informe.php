<?php
declare(strict_types=1);

function preverix_informe_validar_entrada($entrada): array
{
    if (!is_array($entrada)
        || array_diff(array_keys($entrada), ['resumen', 'auditoria']) !== []
        || !isset($entrada['resumen'], $entrada['auditoria'])
        || !is_string($entrada['resumen'])
        || !is_array($entrada['auditoria'])) {
        throw new InvalidArgumentException('Se requieren resumen y auditoría válidos.');
    }
    $longitud = preg_match_all('/./us', $entrada['resumen'], $caracteres);
    $resumen = trim($entrada['resumen']);
    $lineas = preg_split('/\r\n|\n|\r/', $resumen);
    if ($longitud === false || $resumen === '' || $longitud > 1000
        || !is_array($lineas) || count($lineas) !== 5
        || array_filter($lineas, static fn(string $linea): bool => trim($linea) === '') !== []) {
        throw new LengthException('El resumen debe contener exactamente cinco líneas no vacías y hasta 1000 caracteres.');
    }
    $auditoria = $entrada['auditoria'];
    if (!isset($auditoria['celdas'], $auditoria['vacios'])
        || !is_array($auditoria['celdas']) || count($auditoria['celdas']) !== 9
        || !is_array($auditoria['vacios']) || count($auditoria['vacios']) > 9
        || isset($auditoria['error'])) {
        throw new InvalidArgumentException('La auditoría debe contener las nueve celdas y sus vacíos.');
    }
    return ['resumen' => $resumen, 'auditoria' => $auditoria];
}
