<?php
/**
 * PREVERIX — shell de navegación y punto de entrada.
 */

require_once __DIR__ . '/../src/conexion.php';

$rutas = [
    'dashboard' => ['label' => 'Panel de control', 'grupo' => 'Inicio', 'desc' => 'Resumen del expediente y de los registros reales.'],
    'ficha' => ['label' => 'Ficha del expediente', 'grupo' => 'Inteligencia comercial', 'desc' => ''],
    'organizacion' => ['label' => 'Organización objetivo', 'grupo' => 'Inteligencia comercial', 'desc' => ''],
    'directorio' => ['label' => 'Directorio', 'grupo' => 'Inteligencia comercial', 'desc' => ''],
    'detalle' => ['label' => 'Detalle con evidencia', 'grupo' => 'Inteligencia comercial', 'desc' => ''],
    'evidencias' => ['label' => 'Fuentes', 'grupo' => 'Gestión de evidencias', 'desc' => ''],
    'afirmacion' => ['label' => 'Registrar afirmaciones', 'grupo' => 'Gestión de evidencias', 'desc' => ''],
    'historial' => ['label' => 'Historial de versiones', 'grupo' => 'Gestión de evidencias', 'desc' => ''],
    'extractor' => ['label' => 'Extractor IA', 'grupo' => 'Inteligencia artificial', 'desc' => ''],
    'verificador' => ['label' => 'Verificador', 'grupo' => 'Inteligencia artificial', 'desc' => ''],
    'descartes' => ['label' => 'Registro de descartes', 'grupo' => 'Inteligencia artificial', 'desc' => ''],
    'mcp' => ['label' => 'Servidor MCP', 'grupo' => 'Inteligencia artificial', 'desc' => ''],
    'auditor' => ['label' => 'Auditor', 'grupo' => 'Planificación comercial', 'desc' => ''],
    'mapa' => ['label' => 'Mapa de investigación', 'grupo' => 'Planificación comercial', 'desc' => ''],
    'estratega' => ['label' => 'Estratega R01', 'grupo' => 'Planificación comercial', 'desc' => ''],
    'reporte-r01' => ['label' => 'Reporte R01', 'grupo' => 'Planificación comercial', 'desc' => 'Reporte imprimible del expediente.'],
    'informes-auditoria' => ['label' => 'Informes de auditoría', 'grupo' => 'Planificación comercial', 'desc' => 'Historial de resúmenes automatizados.'],
    'plan-r01' => ['label' => 'Plan R01', 'grupo' => 'Planificación comercial', 'desc' => 'Acciones y estados registrados.'],
    'automatizacion' => ['label' => 'Estado de automatización n8n', 'grupo' => 'Automatización', 'desc' => 'Disponibilidad actual y configuración.'],
    'pruebas-dia3' => ['label' => 'Pruebas Día 3', 'grupo' => 'Centro de demostraciones', 'desc' => ''],
    'pruebas-dia4' => ['label' => 'Pruebas Día 4', 'grupo' => 'Centro de demostraciones', 'desc' => ''],
    'pruebas-dia5' => ['label' => 'Pruebas Día 5', 'grupo' => 'Centro de demostraciones', 'desc' => ''],
    'biblioteca-demo' => ['label' => 'Biblioteca de ejemplos', 'grupo' => 'Centro de demostraciones', 'desc' => 'Ejemplos persistentes y ejecuciones observadas.'],
    'ejercicios-guardados' => ['label' => 'Ejercicios guardados', 'grupo' => 'Centro de demostraciones', 'desc' => 'Definiciones aún no ejecutadas.'],
    'historial-ejecuciones' => ['label' => 'Historial de ejecuciones', 'grupo' => 'Centro de demostraciones', 'desc' => 'Ejecuciones conservadas.'],
    'crear-ejemplo' => ['label' => 'Crear nuevo ejemplo', 'grupo' => 'Centro de demostraciones', 'desc' => 'Registrar un ejemplo DEMO.'],
    'ayuda' => ['label' => 'Ayuda', 'grupo' => 'Sistema', 'desc' => ''],
    'apariencia' => ['label' => 'Configuración visual', 'grupo' => 'Sistema', 'desc' => ''],
];

$navegacion = [
    'General' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
        ['page' => 'ficha', 'label' => 'Ficha del expediente', 'icon' => 'briefcase'],
    ],
    'Inteligencia comercial' => [
        ['page' => 'directorio', 'label' => 'Directorio', 'icon' => 'users'],
        ['page' => 'mapa', 'label' => 'Mapa de investigación', 'icon' => 'grid'],
        ['page' => 'auditor', 'label' => 'Auditor de vacíos', 'icon' => 'chart'],
        ['page' => 'organizacion', 'label' => 'Organización objetivo', 'icon' => 'building'],
        ['page' => 'detalle', 'label' => 'Detalle con evidencia', 'icon' => 'file'],
    ],
    'Gestión de evidencias' => [
        ['page' => 'evidencias', 'label' => 'Fuentes', 'icon' => 'layers', 'href' => '?p=evidencias&tab=fuentes'],
        ['page' => 'afirmacion', 'label' => 'Afirmaciones', 'icon' => 'checklist'],
        ['page' => 'historial', 'label' => 'Historial de versiones', 'icon' => 'history'],
    ],
    'Inteligencia artificial' => [
        ['page' => 'extractor', 'label' => 'Extractor IA', 'icon' => 'spark'],
        ['page' => 'verificador', 'label' => 'Verificador', 'icon' => 'shield'],
        ['page' => 'descartes', 'label' => 'Registro de descartes', 'icon' => 'archive'],
        ['page' => 'mcp', 'label' => 'Estado del servidor MCP', 'icon' => 'server'],
        ['page' => 'estratega', 'label' => 'Estratega R01', 'icon' => 'target'],
    ],
    'Planificación comercial' => [
        ['page' => 'plan-r01', 'label' => 'Plan R01', 'icon' => 'checklist'],
        ['page' => 'reporte-r01', 'label' => 'Reporte R01', 'icon' => 'file'],
    ],
    'Automatización' => [
        ['page' => 'informes-auditoria', 'label' => 'Informes de auditoría', 'icon' => 'history'],
        ['page' => 'automatizacion', 'label' => 'Estado de automatización n8n', 'icon' => 'pulse'],
    ],
    'Centro de demostraciones' => [
        ['page' => 'biblioteca-demo', 'label' => 'Biblioteca de ejemplos', 'icon' => 'archive'],
        ['page' => 'ejercicios-guardados', 'label' => 'Ejercicios guardados', 'icon' => 'checklist'],
        ['page' => 'historial-ejecuciones', 'label' => 'Historial de ejecuciones', 'icon' => 'history'],
        ['page' => 'crear-ejemplo', 'label' => 'Crear nuevo ejemplo', 'icon' => 'file'],
        ['page' => 'pruebas-dia3', 'label' => 'Pruebas Día 3', 'icon' => 'flask'],
        ['page' => 'pruebas-dia4', 'label' => 'Pruebas Día 4', 'icon' => 'pulse'],
        ['page' => 'pruebas-dia5', 'label' => 'Pruebas Día 5', 'icon' => 'flask'],
    ],
    'Sistema y soporte' => [
        ['page' => 'ayuda', 'label' => 'Ayuda', 'icon' => 'help'],
        ['page' => 'apariencia', 'label' => 'Configuración visual', 'icon' => 'settings'],
    ],
];

$paginas_locales = [
    'mcp', 'automatizacion', 'informes-auditoria', 'pruebas-dia3',
    'pruebas-dia4', 'pruebas-dia5', 'biblioteca-demo',
    'ejercicios-guardados', 'historial-ejecuciones', 'crear-ejemplo',
];
foreach ($paginas_locales as $pagina_local) {
    unset($rutas[$pagina_local]);
}
$navegacion = array_filter(array_map(
    static function (array $items) use ($paginas_locales): array {
        return array_values(array_filter(
            $items,
            static fn(array $item): bool => !in_array($item['page'] ?? '', $paginas_locales, true)
        ));
    },
    $navegacion
));

$pagina = $_GET['p'] ?? 'dashboard';
if (!is_string($pagina) || !array_key_exists($pagina, $rutas)) {
    $pagina = 'dashboard';
}
if (in_array($pagina, ['ficha', 'estratega', 'afirmacion', 'biblioteca-demo', 'ejercicios-guardados', 'historial-ejecuciones', 'crear-ejemplo'], true)
    && session_status() === PHP_SESSION_NONE) {
    session_start();
}
if ($pagina === 'afirmacion' && empty($_SESSION['afirmacion_csrf'])) {
    $_SESSION['afirmacion_csrf'] = bin2hex(random_bytes(32));
}
if (in_array($pagina, ['biblioteca-demo', 'ejercicios-guardados', 'historial-ejecuciones', 'crear-ejemplo'], true) && empty($_SESSION['demo_csrf'])) {
    $_SESSION['demo_csrf'] = bin2hex(random_bytes(32));
}
$meta = $rutas[$pagina];
$titulo_pagina = $meta['label'] . ' — PREVERIX';
$vista = in_array($pagina, ['ejercicios-guardados', 'historial-ejecuciones', 'crear-ejemplo'], true)
    ? __DIR__ . '/../views/biblioteca-demo.php'
    : __DIR__ . '/../views/' . $pagina . '.php';

$iconos = [
    'brand' => '<path d="M3 19 10.5 5l3.2 6 2-3.5L21 19H3Z"/><path d="m8 15 2-3 2 3m3-1 1-1 2 3"/>',
    'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18m-11 0v2h4v-2"/>',
    'building' => '<path d="M4 21V5l8-3 8 3v16M2 21h20M8 8h1m6 0h1M8 12h1m6 0h1M10 21v-5h4v5"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm6-7.5a4 4 0 0 1 0 7.7m2 3.8a4 4 0 0 1 3 3.9V21"/>',
    'file' => '<path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z"/><path d="M13 3v7h7M8 14h8m-8 4h8"/>',
    'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5m-18 5 9 5 9-5"/>',
    'checklist' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3 6 1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2"/>',
    'history' => '<path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5m4-1v5l3 2"/>',
    'spark' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Zm7 12 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z"/>',
    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
    'archive' => '<path d="M3 4h18v4H3zM5 8v12h14V8m-9 4h4"/>',
    'server' => '<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.01M7 17.5h.01M11 6.5h6M11 17.5h6"/>',
    'chart' => '<path d="M3 3v18h18M8 15l4-4 3 3 6-7"/><path d="M17 7h4v4"/>',
    'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    'flask' => '<path d="M9 3h6m-5 0v6l-5.5 9.2A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.8L14 9V3m-6 12h12"/>',
    'pulse' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
    'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.2 1.8c-1.1 1-1.8 1.2-1.8 2.7m0 3h.01"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2Z"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'moon' => '<path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'collapse' => '<path d="m14 6-6 6 6 6"/>',
    'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    'check' => '<path d="m5 12 4 4L19 6"/>',
];

$icon = static function (string $name, string $class = 'icon') use ($iconos): string {
    $symbol = $iconos[$name] ?? $iconos['file'];
    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8')
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $symbol . '</svg>';
};
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light dark">
  <title><?= htmlspecialchars($titulo_pagina, ENT_QUOTES, 'UTF-8') ?></title>
  <script>
    try {
      var themePreference = localStorage.getItem('preverix-theme');
      if (themePreference === 'dark' || themePreference === 'light') {
        document.documentElement.dataset.theme = themePreference;
      }
    } catch (error) {}
  </script>
  <link rel="stylesheet" href="assets/estilos.css?v=10">
  <?php if ($pagina === 'reporte-r01'): ?><link rel="stylesheet" href="assets/reporte-r01.css?v=1"><?php endif; ?>
</head>
<body>
<a class="skip-link" href="#contenido-principal">Saltar al contenido</a>

<svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <symbol id="icon-brand" viewBox="0 0 24 24"><?= $iconos['brand'] ?></symbol>
  <?php foreach (array_diff_key($iconos, ['brand' => true]) as $nombre_icono => $trazado): ?>
    <symbol id="icon-<?= htmlspecialchars($nombre_icono, ENT_QUOTES, 'UTF-8') ?>" viewBox="0 0 24 24">
      <?= $trazado ?>
    </symbol>
  <?php endforeach; ?>
</svg>

<header class="topbar" role="banner">
  <button class="icon-button topbar__hamburger" id="btn-menu" type="button"
          aria-label="Abrir navegación" aria-expanded="false" aria-controls="sidebar">
    <?= $icon('menu') ?>
  </button>
  <a class="brand" href="?p=dashboard" aria-label="PREVERIX, ir al dashboard">
    <span class="brand__mark"><?= $icon('brand') ?></span>
    <span class="brand__name">PREVERIX</span>
    <span class="brand__descriptor">INTELIGENCIA COMERCIAL</span>
  </a>
  <div class="topbar__case">
    <span class="topbar__eyebrow">CASO DE ESTUDIO · INDEPENDIENTE</span>
    <span class="topbar__case-name">Minera Las Bambas S.A.</span>
  </div>
  <form class="global-search" method="get" action="index.php" role="search">
    <input type="hidden" name="p" value="directorio">
    <label class="sr-only" for="global-search">Buscar en el directorio</label>
    <?= $icon('search') ?>
    <input id="global-search" name="q" type="search" placeholder="Buscar cargos o personas"
           value="<?= $pagina === 'directorio' ? htmlspecialchars((string)($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') : '' ?>">
    <kbd>/</kbd>
  </form>
  <span class="topbar__divider" aria-hidden="true"></span>
  <button class="icon-button theme-toggle" id="theme-toggle" type="button"
          aria-label="Cambiar a modo oscuro" aria-pressed="false" title="Cambiar tema">
    <span class="theme-toggle__light"><?= $icon('moon') ?></span>
    <span class="theme-toggle__dark"><?= $icon('sun') ?></span>
  </button>
  <span class="topbar__avatar" title="Espacio de trabajo PREVERIX">P</span>
</header>

<div class="sidebar-overlay" id="overlay" aria-hidden="true"></div>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar__workspace">
      <span class="workspace-mark"><?= $icon('briefcase') ?></span>
      <span class="workspace-label">
        <strong>Inteligencia de cuenta</strong>
        <small>FRP / PRFV · Caso académico</small>
      </span>
      <button class="icon-button sidebar__collapse" id="sidebar-collapse" type="button"
              aria-label="Plegar menú" aria-pressed="false" title="Plegar menú">
        <?= $icon('collapse') ?>
      </button>
    </div>
    <nav class="sidebar__scroll" aria-label="Navegación principal">
      <?php foreach ($navegacion as $grupo => $enlaces): ?>
        <div class="nav-group">
          <h2 class="nav-group__title"><?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?></h2>
          <ul class="sidebar__nav" role="list">
            <?php foreach ($enlaces as $enlace):
                $activo = $pagina === $enlace['page'];
                $href = $enlace['href'] ?? ('?p=' . rawurlencode($enlace['page']));
            ?>
              <li>
                <a class="nav-link<?= $activo ? ' is-active' : '' ?>"
                   href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="<?= htmlspecialchars($enlace['label'], ENT_QUOTES, 'UTF-8') ?>"
                   <?= $activo ? 'aria-current="page"' : '' ?>
                   title="<?= htmlspecialchars($enlace['label'], ENT_QUOTES, 'UTF-8') ?>">
                  <?= $icon($enlace['icon'], 'icon nav-link__icon') ?>
                  <span class="nav-link__label"><?= htmlspecialchars($enlace['label'], ENT_QUOTES, 'UTF-8') ?></span>
                  <?php if ($enlace['page'] === 'extractor'): ?>
                    <span class="nav-link__tag">IA</span>
                  <?php endif; ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar__bottom">
      <span class="system-dot" aria-hidden="true"></span>
      <span class="sidebar__bottom-text">Aplicación conectada a MySQL</span>
      <small>No afiliada a la empresa objetivo</small>
    </div>
  </aside>

  <main class="contenido" id="contenido-principal">
    <div class="content-topline">
      <nav class="breadcrumb breadcrumb--shell" aria-label="Migas de pan">
        <a href="?p=dashboard">PREVERIX</a>
        <span aria-hidden="true">/</span>
        <span><?= htmlspecialchars($meta['grupo'], ENT_QUOTES, 'UTF-8') ?></span>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?></span>
      </nav>
      <span class="case-pill"><span aria-hidden="true"></span> CASO DE ESTUDIO</span>
    </div>
    <div class="contenido__inner">
      <?php if (in_array($pagina, ['dashboard', 'mapa', 'auditor', 'estratega', 'plan-r01', 'reporte-r01', 'informes-auditoria', 'automatizacion', 'pruebas-dia5'], true)): ?>
      <details class="context-help">
        <summary>Ayuda rápida: términos del expediente</summary>
        <dl>
          <div><dt>FRP / PRFV</dt><dd>Plástico reforzado con fibra; FRP es la sigla inglesa y PRFV la española.</dd></div>
          <div><dt>RFQ</dt><dd>Solicitud de cotización (Request for Quotation); objetivo de trabajo, no resultado confirmado.</dd></div>
          <div><dt>Evidencia</dt><dd>Estado y fuente que respaldan una afirmación; una sugerencia o dato DEMO no confirma un hecho.</dd></div>
          <div><dt>Pertinencia</dt><dd>Relación comercial estimada entre una acción y la oferta.</dd></div>
          <div><dt>Confianza</dt><dd>Grado de respaldo de la evidencia citada; se evalúa por separado de la pertinencia.</dd></div>
        </dl>
      </details>
      <?php endif; ?>
      <?php
      if (is_file($vista)) {
          require $vista;
      } else {
          http_response_code(404);
          echo '<div class="alerta alerta--aviso" role="status">Esta pantalla todavía no está disponible.</div>';
      }
      ?>
    </div>
    <footer class="app-footer">
      <span>PREVERIX · Universidad Nacional de Cañete · Ingeniería de Sistemas</span>
      <span>Plataforma independiente de inteligencia comercial · Las Bambas es un caso de estudio</span>
    </footer>
  </main>
</div>

<script>
(function () {
  'use strict';
  var root = document.documentElement;
  var body = document.body;
  var toggle = document.getElementById('theme-toggle');
  var sidebar = document.getElementById('sidebar');
  var menuButton = document.getElementById('btn-menu');
  var overlay = document.getElementById('overlay');
  var collapseButton = document.getElementById('sidebar-collapse');

  function setTheme(theme) {
    root.dataset.theme = theme;
    toggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
    toggle.setAttribute('aria-label', theme === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    try { localStorage.setItem('preverix-theme', theme); } catch (error) {}
  }

  function closeMobileMenu() {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', 'Abrir navegación');
    overlay.setAttribute('aria-hidden', 'true');
  }

  toggle.addEventListener('click', function () {
    setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
  });
  menuButton.addEventListener('click', function () {
    var open = sidebar.classList.toggle('open');
    overlay.classList.toggle('open', open);
    menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    menuButton.setAttribute('aria-label', open ? 'Cerrar navegación' : 'Abrir navegación');
    overlay.setAttribute('aria-hidden', open ? 'false' : 'true');
  });
  overlay.addEventListener('click', closeMobileMenu);
  sidebar.querySelectorAll('.nav-link').forEach(function (link) {
    link.addEventListener('click', closeMobileMenu);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeMobileMenu();
    if (event.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
      event.preventDefault();
      document.getElementById('global-search').focus();
    }
  });

  try {
    if (localStorage.getItem('preverix-sidebar') === 'collapsed') {
      body.classList.add('sidebar-collapsed');
      collapseButton.setAttribute('aria-pressed', 'true');
    }
  } catch (error) {}
  collapseButton.addEventListener('click', function () {
    var collapsed = body.classList.toggle('sidebar-collapsed');
    collapseButton.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
    collapseButton.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Plegar menú');
    try { localStorage.setItem('preverix-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (error) {}
  });
})();
</script>
</body>
</html>
