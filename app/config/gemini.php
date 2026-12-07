<?php
/**
 * PREVERIX — Configuración Gemini API
 * La clave se lee desde variable de entorno; nunca en Git (INV-7).
 */

define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent');

/**
 * Envía un prompt a Gemini y devuelve el JSON estructurado.
 * Ante fallo: registra el error, devuelve null y deja al llamador
 * ofrecer reintento o registro manual (R-13, tech.md).
 *
 * @param  string $prompt
 * @return array|null
 */
function gemini_request(string $prompt): ?array
{
    if (GEMINI_API_KEY === '') {
        error_log('PREVERIX: GEMINI_API_KEY no configurada.');
        return null;
    }

    $payload = json_encode([
        'contents' => [['parts' => [['text' => $prompt]]]],
    ]);

    $ch = curl_init(GEMINI_API_URL . '?key=' . GEMINI_API_KEY);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200) {
        error_log("PREVERIX Gemini error HTTP {$httpCode}: {$curlErr}");
        return null;
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('PREVERIX Gemini respuesta no es JSON válido.');
        return null;
    }

    return $data;
}
