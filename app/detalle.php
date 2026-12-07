<?php
/**
 * Acceso directo a P3 a traves del router compartido.
 */

$parametros = $_GET;
$parametros['p'] = 'detalle';

header('Location: public/index.php?' . http_build_query($parametros));
exit;
