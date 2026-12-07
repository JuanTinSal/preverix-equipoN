<?php
/**
 * PREVERIX — Punto de entrada principal
 * Enruta a la pantalla solicitada (parámetro ?p=).
 * Pantallas: ficha · evidencias · directorio · extractor · auditor · estratega
 */

require_once __DIR__ . '/../config/db.php';

$pantallas_permitidas = ['ficha', 'evidencias', 'directorio', 'extractor', 'auditor', 'estratega'];
$pagina = $_GET['p'] ?? 'ficha';

if (!in_array($pagina, $pantallas_permitidas, true)) {
    $pagina = 'ficha';
}

$titulo = ucfirst($pagina) . ' — PREVERIX';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?></title>
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
    <nav class="nav-principal" aria-label="Navegación principal">
        <span class="nav-logo">PREVERIX</span>
        <ul role="list">
            <li><a href="?p=ficha"       <?= $pagina === 'ficha'       ? 'aria-current="page"' : '' ?>>Ficha</a></li>
            <li><a href="?p=evidencias"  <?= $pagina === 'evidencias'  ? 'aria-current="page"' : '' ?>>Evidencias</a></li>
            <li><a href="?p=directorio"  <?= $pagina === 'directorio'  ? 'aria-current="page"' : '' ?>>Directorio</a></li>
            <li><a href="?p=extractor"   <?= $pagina === 'extractor'   ? 'aria-current="page"' : '' ?>>Extractor</a></li>
            <li><a href="?p=auditor"     <?= $pagina === 'auditor'     ? 'aria-current="page"' : '' ?>>Auditor</a></li>
            <li><a href="?p=estratega"   <?= $pagina === 'estratega'   ? 'aria-current="page"' : '' ?>>Estratega</a></li>
        </ul>
    </nav>

    <main id="contenido-principal">
        <?php require_once __DIR__ . '/../views/' . $pagina . '.php'; ?>
    </main>

    <footer>
        <p>PREVERIX · PMV académico · Universidad Nacional de Cañete</p>
    </footer>
</body>
</html>
