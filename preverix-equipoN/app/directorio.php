<?php
/**
 * Acceso directo a P2 con el mismo router, PDO y diseño de la aplicación.
 */

if (!isset($_GET['p'])) {
    $_GET['p'] = 'directorio';
}

require __DIR__ . '/public/index.php';
