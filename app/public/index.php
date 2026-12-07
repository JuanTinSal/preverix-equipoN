<?php
/**
 * PREVERIX — index.php (Día 3)
 * Router principal con layout de menú lateral.
 * Pantallas: P1 Ficha · P2 Evidencias · P3 Directorio · P4 Extractor · P5 Auditor · P6 Estratega
 */

require_once __DIR__ . '/../src/conexion.php';

// ── Enrutamiento seguro ───────────────────────────────────────
$pantallas = [
    'ficha'      => ['label' => 'Ficha',      'icono' => '📋', 'desc' => 'Expediente del cliente'],
    'evidencias' => ['label' => 'Evidencias', 'icono' => '🔍', 'desc' => 'Fuentes, cargos y personas'],
    'directorio' => ['label' => 'Directorio', 'icono' => '📂', 'desc' => 'Mapa de cargos'],
    'detalle'    => ['label' => 'Detalle',    'icono' => '🔎', 'desc' => 'Evidencia de cargo o persona'],
    'afirmacion' => ['label' => 'Afirmaciones', 'icono' => '📝', 'desc' => 'Registrar o corregir una afirmación'],
    'extractor'  => ['label' => 'Extractor IA', 'icono' => '⚙️', 'desc' => 'Texto fuente a JSON'],
    'auditor'    => ['label' => 'Auditor',    'icono' => '✅', 'desc' => 'Matriz y vacíos'],
    'estratega'  => ['label' => 'Estratega',  'icono' => '🎯', 'desc' => 'Plan R01 y PDF'],
];

$pagina = $_GET['p'] ?? 'ficha';
if (!array_key_exists($pagina, $pantallas)) {
    $pagina = 'ficha';
}

$meta = $pantallas[$pagina];
$titulo_pagina = $meta['label'] . ' — PREVERIX';

// ── Detectar si hay expediente (para badge sidebar) ───────────
try {
    $stmt_badge = $pdo->query('SELECT COUNT(*) FROM expediente WHERE organizacion_id = 1');
    $tiene_expediente = (int)$stmt_badge->fetchColumn() > 0;
} catch (Exception $e) {
    $tiene_expediente = false;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titulo_pagina) ?></title>
  <link rel="stylesheet" href="assets/estilos.css">
</head>
<body>

<!-- ── Top bar ─────────────────────────────────────────────── -->
<header class="topbar" role="banner">
  <button class="topbar__hamburger" id="btn-menu"
          aria-label="Abrir menú" aria-expanded="false" aria-controls="sidebar">
    ☰
  </button>
  <span class="topbar__logo" aria-label="PREVERIX">PREVERIX</span>
  <span class="topbar__subtitulo">
    Minera Las Bambas · Proveedor FRP/PRFV · Ruta R01
  </span>
</header>

<!-- ── Overlay sidebar móvil ───────────────────────────────── -->
<div class="sidebar-overlay" id="overlay" aria-hidden="true"></div>

<!-- ── Layout ──────────────────────────────────────────────── -->
<div class="layout">

  <!-- ── Sidebar ───────────────────────────────────────────── -->
  <nav class="sidebar" id="sidebar" aria-label="Menú principal">
    <span class="sidebar__seccion-label">Pantallas</span>
    <ul class="sidebar__nav" role="list">
      <?php foreach ($pantallas as $slug => $info): ?>
      <li>
        <a href="?p=<?= $slug ?>"
           <?= $pagina === $slug ? 'aria-current="page"' : '' ?>>
          <span class="nav-icono" aria-hidden="true"><?= $info['icono'] ?></span>
          <span><?= $info['label'] ?></span>
          <?php if ($slug === 'ficha' && $tiene_expediente): ?>
            <span class="nav-badge" aria-label="Ficha activa">✓</span>
          <?php endif; ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="sidebar__pie">
      PREVERIX · PMV<br>
      Univ. Nac. de Cañete
    </div>
  </nav>

  <!-- ── Contenido ─────────────────────────────────────────── -->
  <main class="contenido" id="contenido-principal">
    <?php
    $vista = __DIR__ . '/../views/' . $pagina . '.php';
    if (file_exists($vista)) {
        require $vista;
    } else {
        echo '<div class="alerta alerta--aviso"><span class="alerta__icono">⚠️</span>
              Pantalla en construcción.</div>';
    }
    ?>
  </main>

</div><!-- /layout -->

<!-- ── Footer ──────────────────────────────────────────────── -->
<footer>
  PREVERIX · PMV académico · Universidad Nacional de Cañete · Ingeniería de Sistemas VI ciclo
</footer>

<script>
/* ── Toggle sidebar móvil ────────────────────────────────── */
(function () {
  'use strict';
  const btn     = document.getElementById('btn-menu');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('overlay');

  function abrir() {
    sidebar.classList.add('open');
    overlay.classList.add('open');
    btn.setAttribute('aria-expanded', 'true');
    btn.textContent = '✕';
    overlay.setAttribute('aria-hidden', 'false');
  }

  function cerrar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
    btn.setAttribute('aria-expanded', 'false');
    btn.textContent = '☰';
    overlay.setAttribute('aria-hidden', 'true');
  }

  btn.addEventListener('click', function () {
    sidebar.classList.contains('open') ? cerrar() : abrir();
  });

  overlay.addEventListener('click', cerrar);

  // Cerrar con Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) cerrar();
  });

  // Cerrar al navegar (por si el JS queda activo entre páginas)
  sidebar.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', cerrar);
  });
})();
</script>

</body>
</html>