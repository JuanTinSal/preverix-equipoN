<?php
/**
 * Acceso directo a P4 a traves del router de la aplicacion.
 */

$parametros = $_GET;
$parametros['p'] = 'afirmacion';

header('Location: public/index.php?' . http_build_query($parametros));
exit;
