<?php
$organizacion = $pdo->query(
    'SELECT id, razon_social, nombre_comercial, alias_es, dominio_oficial
     FROM organizacion ORDER BY id LIMIT 1'
)->fetch();
$expediente_org = $pdo->query(
    'SELECT pais, oferta, ruta, objetivo, profundidad, modo, idiomas, formato
     FROM expediente ORDER BY id LIMIT 1'
)->fetch();
$fuentes_oficiales = [];
$cantidad_cargos = 0;
$cantidad_personas = 0;
if ($organizacion) {
    $stmt_fuentes = $pdo->prepare(
        "SELECT codigo, autor, seccion, enlace_documento, fecha_consulta
         FROM fuente
         WHERE tipo = 'oficial del cliente' AND simulada = 0
         ORDER BY fecha_consulta DESC, id DESC"
    );
    $stmt_fuentes->execute();
    $fuentes_oficiales = $stmt_fuentes->fetchAll();

    $stmt_cargos = $pdo->prepare('SELECT COUNT(*) FROM cargo WHERE organizacion_id = ?');
    $stmt_cargos->execute([(int)$organizacion['id']]);
    $cantidad_cargos = (int)$stmt_cargos->fetchColumn();
}
$cantidad_personas = (int)$pdo->query('SELECT COUNT(*) FROM persona')->fetchColumn();
$esc_org = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<header class="pantalla-header">
  <div><h1>Organización objetivo</h1><p>Ficha del caso y fuentes oficiales que están registradas en PREVERIX.</p></div>
</header>

<?php if (!$organizacion): ?>
  <div class="alerta alerta--aviso" role="status">No hay una organización registrada en la base conectada. No se muestran datos de ejemplo.</div>
<?php else: ?>
  <section class="org-hero">
    <div>
      <span class="eyebrow">Organización del caso · Perú</span>
      <h2><?= $esc_org($organizacion['razon_social']) ?></h2>
      <p>Investigación comercial independiente para un proveedor FRP/PRFV. Esta vista no representa un organigrama oficial ni una afiliación con la compañía.</p>
    </div>
    <span class="badge badge--aviso">Caso académico</span>
  </section>

  <div class="org-summary">
    <div class="org-summary__item"><span>País</span><strong><?= $esc_org($expediente_org['pais'] ?? 'No indicado en el expediente') ?></strong></div>
    <div class="org-summary__item"><span>Sector del caso</span><strong>Minería</strong></div>
    <div class="org-summary__item"><span>Nombre comercial</span><strong><?= $esc_org($organizacion['nombre_comercial'] ?: 'No registrado') ?></strong></div>
    <div class="org-summary__item"><span>Dominio oficial registrado</span>
      <strong>
        <?php if (!empty($organizacion['dominio_oficial'])): ?>
          <a href="https://<?= $esc_org($organizacion['dominio_oficial']) ?>" target="_blank" rel="noopener noreferrer"><?= $esc_org($organizacion['dominio_oficial']) ?> ↗</a>
        <?php else: ?>No registrado<?php endif; ?>
      </strong>
    </div>
  </div>

  <div class="section-heading"><div><h2>Oferta del proveedor</h2><p>Descripción comercial del expediente; no afirma especificaciones ni uso actual por el cliente.</p></div></div>
  <div class="product-grid">
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">▦</span><div><h3>Rejillas industriales FRP</h3><p>Oferta de rejillas en plástico reforzado con fibra de vidrio.</p></div></article>
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">▤</span><div><h3>Plataformas industriales FRP</h3><p>Oferta de plataformas FRP para evaluar en una futura oportunidad comercial.</p></div></article>
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">◉</span><div><h3>Tuberías industriales PRFV</h3><p>Oferta de tuberías de plástico reforzado con fibra de vidrio.</p></div></article>
  </div>

  <div class="section-heading"><div><h2>Rutas de investigación</h2><p>Objetivos del expediente registrado.</p></div></div>
  <section class="card">
    <div class="route-stepper">
      <div class="route-step is-done"><strong>R00 · Conocer</strong><span>Investigar la organización y localizar cargos o canales pertinentes.</span></div>
      <div class="route-step"><strong>R01 · Avanzar</strong><span>Buscar una primera solicitud de cotización (RFQ) mediante canales oficiales.</span></div>
      <div class="route-step"><strong>Estado registrado</strong><span><?= $esc_org($expediente_org['ruta'] ?? 'Sin ruta indicada') ?></span></div>
      <div class="route-step"><strong>Profundidad</strong><span><?= $esc_org($expediente_org['profundidad'] ?? 'No indicada') ?></span></div>
    </div>
    <div class="section-heading"><div><h3>Objetivo del expediente</h3></div></div>
    <p><?= $esc_org($expediente_org['objetivo'] ?? 'No hay objetivo registrado.') ?></p>
    <p class="texto-sutil" style="margin-top:.7rem">Modo: <?= $esc_org($expediente_org['modo'] ?? '—') ?> · Idiomas: <?= $esc_org($expediente_org['idiomas'] ?? '—') ?> · Reporte: <?= $esc_org($expediente_org['formato'] ?? '—') ?></p>
  </section>

  <div class="section-heading"><div><h2>Áreas a investigar</h2><p>Temas de búsqueda del caso; no constituyen un organigrama confirmado.</p></div></div>
  <section class="card">
    <div class="area-tags">
      <?php foreach (['Compras de bienes', 'Abastecimiento', 'Cadena de suministro', 'Contratos', 'Logística', 'Almacenes e inventarios'] as $area): ?>
        <span class="badge badge--familia"><?= $esc_org($area) ?></span>
      <?php endforeach; ?>
    </div>
    <p class="texto-sutil" style="margin-top:.75rem"><?= $cantidad_cargos ?> cargos y <?= $cantidad_personas ?> personas registrados actualmente en la base conectada. La presencia o ausencia de registros no acredita la estructura real de la compañía.</p>
  </section>

  <div class="section-heading"><div><h2>Canales oficiales documentados</h2><p>Solo fuentes reales marcadas como oficiales en la base, no las fuentes DEMO.</p></div></div>
  <?php if ($fuentes_oficiales === []): ?>
    <div class="alerta alerta--aviso" role="status">No hay fuentes reales oficiales registradas para mostrar.</div>
  <?php else: ?>
    <div class="official-source-list">
      <?php foreach ($fuentes_oficiales as $fuente): ?>
        <?php
        $url = trim((string)($fuente['enlace_documento'] ?? ''));
        $scheme = $url !== '' ? strtolower((string)parse_url($url, PHP_URL_SCHEME)) : '';
        $safe_url = $scheme === 'https' ? $url : '';
        ?>
        <article class="official-source">
          <span class="official-source__mark" aria-hidden="true">↗</span>
          <div><h3><?= $esc_org($fuente['seccion'] ?: ($fuente['codigo'] ?: 'Fuente oficial')) ?></h3>
            <p><?= $esc_org($fuente['autor'] ?: 'Autor no indicado') ?> · Consultada <?= $esc_org($fuente['fecha_consulta']) ?></p>
          </div>
          <?php if ($safe_url !== ''): ?>
            <a href="<?= $esc_org($safe_url) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir fuente oficial en nueva pestaña">Abrir fuente</a>
          <?php else: ?><span class="texto-sutil">Sin enlace HTTPS registrado</span><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
