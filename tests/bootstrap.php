<?php
declare(strict_types=1);

// Load deterministic production logic only. Do not load conexion.php, read
// production credentials, call Gemini, start MCP, or contact external services.
require_once __DIR__ . '/../app/src/auditoria.php';
require_once __DIR__ . '/../app/src/extractor.php';
require_once __DIR__ . '/../app/src/estratega.php';
