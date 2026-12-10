<?php
$root = dirname(__DIR__, 2);
$mcp_config_disponible = is_file($root . '/.vscode/mcp.json');
$mcp_servidor_disponible = is_file($root . '/mcp/servidor.py');
$mcp_readme_disponible = is_file($root . '/mcp/README.md');
$conexion_php_disponible = (int)$pdo->query('SELECT 1')->fetchColumn() === 1;
?>
<header class="pantalla-header"><div><h1>Servidor MCP</h1><p>Estado informativo del servidor de consulta conectado por stdio en Visual Studio Code.</p></div></header>
<div class="alerta alerta--aviso" role="status">
  El proceso MCP usa transporte stdio y no puede inspeccionarse desde esta página web. No se afirma que esté ejecutándose ni que sus permisos estén verificados.
</div>
<section class="status-grid" aria-label="Comprobaciones observables">
  <article class="status-card"><span class="status-card__label">Proceso MCP</span><div class="status-card__value">No observable desde el navegador</div></article>
  <article class="status-card"><span class="status-card__label">Configuración VS Code</span><div class="status-card__value"><?= $mcp_config_disponible ? 'Archivo local encontrado' : 'No encontrado en este checkout' ?></div></article>
  <article class="status-card"><span class="status-card__label">Servidor Python</span><div class="status-card__value"><?= $mcp_servidor_disponible ? 'Archivo local encontrado' : 'No encontrado en este checkout' ?></div></article>
  <article class="status-card"><span class="status-card__label">MySQL desde PHP</span><div class="status-card__value"><?= $conexion_php_disponible ? 'Consulta de aplicación disponible' : 'Sin respuesta' ?></div></article>
  <article class="status-card"><span class="status-card__label">Usuario MCP y grants</span><div class="status-card__value">No comprobados desde esta interfaz</div></article>
  <article class="status-card"><span class="status-card__label">Credenciales</span><div class="status-card__value">No se muestran en la aplicación</div></article>
</section>
<section class="card">
  <h2 class="card__titulo">Herramientas de consulta documentadas</h2>
  <div class="tool-list" style="margin-top:.8rem">
    <div class="tool-row"><span aria-hidden="true">⌕</span><div><code>buscar_cargos</code><br><span>Filtra cargos por familia, nivel y ausencia de titular.</span></div></div>
    <div class="tool-row"><span aria-hidden="true">≡</span><div><code>ver_afirmaciones</code><br><span>Consulta afirmaciones, evidencia, vigencia y fechas de la fuente.</span></div></div>
  </div>
  <p class="texto-sutil" style="margin-top:.8rem">Las herramientas son de solo lectura por diseño. Esta página no sustituye la demostración real desde el chat MCP de VS Code ni la verificación de <code>SHOW GRANTS</code>.</p>
  <?php if ($mcp_readme_disponible): ?><a class="btn btn--outline btn--sm" href="../../mcp/README.md">Abrir guía MCP en el repositorio</a><?php endif; ?>
</section>
