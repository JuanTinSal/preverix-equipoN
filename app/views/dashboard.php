<?php
require_once __DIR__ . '/../src/auditoria.php';
$auditoria_dashboard = preverix_auditar_vacios($pdo);
$contar = static function (string $sql) use ($pdo): int {
    return (int)$pdo->query($sql)->fetchColumn();
};
$expediente = $pdo->query(
    'SELECT id, organizacion_id FROM expediente ORDER BY id LIMIT 1'
)->fetch();
$organizacion_id = $expediente ? (int)$expediente['organizacion_id'] : 0;
$expediente_id = $expediente ? (int)$expediente['id'] : 0;
$contar_org = static function (string $sql) use ($pdo, $organizacion_id): int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$organizacion_id]);
    return (int)$stmt->fetchColumn();
};

$consulta_verificadas = $pdo->query(
    "SELECT a.evidencia, a.vigencia, a.historico, a.simulada,
            f.simulada AS fuente_simulada, f.tipo AS fuente_tipo,
            f.enlace_documento, o.dominio_oficial
     FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
     JOIN expediente e ON e.id = a.expediente_id
     JOIN organizacion o ON o.id = e.organizacion_id
     WHERE a.historico = 0 AND a.vigencia = 'Vigente'
       AND a.simulada = 0 AND f.simulada = 0
       AND a.evidencia IN ('Confirmado por el cliente','Corroborado por fuentes independientes')"
);
$afirmaciones_verificadas = 0;
foreach ($consulta_verificadas->fetchAll(PDO::FETCH_ASSOC) as $fila_verificada) {
    $corroborada = $fila_verificada['evidencia'] === 'Corroborado por fuentes independientes';
    $confirmacion_oficial = $fila_verificada['evidencia'] === 'Confirmado por el cliente'
        && $fila_verificada['fuente_tipo'] === 'oficial del cliente'
        && preverix_auditoria_dominio_oficial_coincide(
            $fila_verificada['enlace_documento'],
            $fila_verificada['dominio_oficial']
        );
    if ($corroborada || $confirmacion_oficial) {
        $afirmaciones_verificadas++;
    }
}
$celdas_con_evidencia = count(array_filter(
    $auditoria_dashboard['celdas'],
    static fn(array $celda): bool => in_array(
        $celda['estado'],
        ['Evidencia parcial', 'Con evidencia del cliente'],
        true
    )
));
$informes_registrados = null;
try {
    $informes_registrados = $contar('SELECT COUNT(*) FROM informe_auditoria');
} catch (PDOException $error) {
    error_log('[PREVERIX][Dashboard][Informes] ' . $error->getMessage());
}
$acciones_pendientes_stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM accion WHERE expediente_id = ? AND estado = 'pendiente'"
);
$acciones_pendientes_stmt->execute([$expediente_id]);
$metricas = [
    ['label' => 'Fuentes registradas', 'value' => $contar('SELECT COUNT(*) FROM fuente'), 'caption' => 'incluye fuentes simuladas, marcadas en el expediente', 'icon' => 'layers', 'tone' => ''],
    ['label' => 'Cargos identificados', 'value' => $contar_org('SELECT COUNT(*) FROM cargo WHERE organizacion_id = ?'), 'caption' => 'registros de la organización, incluidos los DEMO', 'icon' => 'briefcase', 'tone' => 'copper'],
    ['label' => 'Afirmaciones verificadas', 'value' => $afirmaciones_verificadas, 'caption' => 'vigentes, no simuladas y con respaldo admisible', 'icon' => 'checklist', 'tone' => ''],
    ['label' => 'Vacíos detectados', 'value' => count($auditoria_dashboard['vacios']), 'caption' => 'resultado del auditor determinista actual', 'icon' => 'chart', 'tone' => 'copper'],
    ['label' => 'Celdas con evidencia', 'value' => $celdas_con_evidencia, 'caption' => 'parcial o confirmada según el auditor', 'icon' => 'grid', 'tone' => 'blue'],
    ['label' => 'Acciones R01 pendientes', 'value' => (int)$acciones_pendientes_stmt->fetchColumn(), 'caption' => 'estado pendiente guardado en MySQL', 'icon' => 'target', 'tone' => ''],
    ['label' => 'Informes de auditoría', 'value' => $informes_registrados, 'caption' => $informes_registrados === null ? 'historial no disponible; aplica la migración Día 5' : 'resúmenes persistidos en MySQL', 'icon' => 'history', 'tone' => 'blue'],
];

$distribucion_evidencia = $pdo->query(
    'SELECT evidencia AS etiqueta, COUNT(*) AS cantidad
     FROM afirmacion
     WHERE historico = 0
     GROUP BY evidencia
     ORDER BY cantidad DESC, evidencia'
)->fetchAll();

$familias = ['compras de bienes' => 0, 'contratos' => 0, 'materiales y almacenes' => 0];
$stmt_familias = $pdo->prepare(
     'SELECT familia, COUNT(*) AS cantidad
      FROM cargo
      WHERE organizacion_id = ?
      GROUP BY familia'
);
$stmt_familias->execute([$organizacion_id]);
foreach ($stmt_familias->fetchAll() as $fila) {
    if (isset($familias[$fila['familia']])) {
        $familias[$fila['familia']] = (int)$fila['cantidad'];
    }
}

$vigencias = ['Vigente' => 0, 'Pendiente' => 0, 'Histórica' => 0];
foreach ($pdo->query(
    'SELECT vigencia, COUNT(*) AS cantidad
     FROM afirmacion
     WHERE historico = 0
     GROUP BY vigencia'
)->fetchAll() as $fila) {
    if (isset($vigencias[$fila['vigencia']])) {
        $vigencias[$fila['vigencia']] = (int)$fila['cantidad'];
    }
}

$stmt_acciones = $pdo->prepare(
    "SELECT COUNT(*) FROM accion WHERE expediente_id = ? AND estado = 'completado'"
);
$stmt_acciones->execute([$expediente_id]);
$acciones_completadas = (int)$stmt_acciones->fetchColumn();
$fuentes_reales = $contar('SELECT COUNT(*) FROM fuente WHERE simulada = 0');
$cargos_reales = $contar_org('SELECT COUNT(*) FROM cargo WHERE organizacion_id = ? AND simulado = 0');
$hitos = [
    ['label' => 'Expediente creado', 'done' => $contar('SELECT COUNT(*) FROM expediente') > 0],
    ['label' => 'Fuentes reales documentadas', 'done' => $fuentes_reales > 0],
    ['label' => 'Cargos reales registrados', 'done' => $cargos_reales > 0],
    ['label' => 'Acción comercial completada', 'done' => $acciones_completadas > 0],
];
$hitos_completados = count(array_filter($hitos, static fn(array $hito): bool => $hito['done']));
$progreso = (int)round($hitos_completados / count($hitos) * 100);

$dibujar_barras = static function (array $filas, string $tono = ''): void {
    if ($filas === []) {
        echo '<p class="empty-state__text">Sin registros para representar en esta distribución.</p>';
        return;
    }
    $maximo = max(array_merge([0], array_map(
        static fn($fila): int => is_array($fila) ? (int)$fila['cantidad'] : (int)$fila,
        $filas
    )));
    ?>
    <div class="bar-list">
      <?php foreach ($filas as $nombre => $fila):
          $etiqueta = is_array($fila) ? (string)$fila['etiqueta'] : (string)$nombre;
          $cantidad = is_array($fila) ? (int)$fila['cantidad'] : (int)$fila;
          $ancho = $maximo > 0 ? (int)round($cantidad / $maximo * 100) : 0;
      ?>
        <div class="bar-row">
          <span><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="bar-track" aria-hidden="true">
            <span class="bar-fill<?= $tono !== '' ? ' bar-fill--' . htmlspecialchars($tono, ENT_QUOTES, 'UTF-8') : '' ?>"
                  style="width:<?= $ancho ?>%"></span>
          </span>
          <span class="bar-row__value"><?= $cantidad ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
};
?>

<section class="dashboard-hero" aria-labelledby="dashboard-title">
  <div class="dashboard-hero__copy">
    <span class="eyebrow">Inteligencia comercial · minería e industria</span>
    <h1 id="dashboard-title">PREVERIX</h1>
    <p class="dashboard-hero__lead">Transformamos evidencias en oportunidades comerciales mediante inteligencia artificial.</p>
    <p class="dashboard-hero__sub">Un espacio de investigación para proveedores de rejillas, plataformas y tuberías FRP/PRFV. La IA propone; el código decide.</p>
    <div class="dashboard-hero__actions">
      <a class="btn btn--turquesa" href="?p=directorio">Explorar directorio <span aria-hidden="true">→</span></a>
      <a class="btn btn--outline" href="?p=extractor">Abrir Extractor IA</a>
    </div>
  </div>
  <svg class="hero-art" viewBox="0 0 620 310" role="img" aria-labelledby="hero-art-title hero-art-desc">
    <title id="hero-art-title">Ilustración conceptual de minería e infraestructura industrial</title>
    <desc id="hero-art-desc">Paisaje geométrico abstracto con niveles de una mina, maquinaria y tubería industrial.</desc>
    <defs>
      <linearGradient id="mine-sky" x1="0" x2="1" y1="0" y2="1">
        <stop offset="0" stop-color="#14b8a6" stop-opacity=".28"/>
        <stop offset="1" stop-color="#c88a4d" stop-opacity=".16"/>
      </linearGradient>
      <linearGradient id="pipe-line" x1="0" x2="1">
        <stop offset="0" stop-color="#2dd4bf"/>
        <stop offset="1" stop-color="#c88a4d"/>
      </linearGradient>
    </defs>
    <path d="M0 0h620v310H0z" fill="url(#mine-sky)"/>
    <path d="M0 200 95 150l74 28 87-76 86 55 94-90 86 66 98-44v221H0Z" fill="#10283c" opacity=".8"/>
    <path d="M0 235h154l45-28h110l42-30h120l40-25h109v158H0Z" fill="#1b4557"/>
    <path d="M0 255h188l35-17h115l34-16h91l35-15h122" fill="none" stroke="#c88a4d" stroke-width="4" opacity=".82"/>
    <path d="M24 276h184l22-12h111l24-12h122l20-11h92" fill="none" stroke="#8ca7b2" stroke-width="2" opacity=".5"/>
    <g fill="#c88a4d">
      <path d="M384 151h104v42H384z"/><path d="m368 151 16-21h66l22 21z"/>
      <circle cx="405" cy="197" r="13" fill="#0b192c" stroke="#c88a4d" stroke-width="5"/>
      <circle cx="472" cy="197" r="13" fill="#0b192c" stroke="#c88a4d" stroke-width="5"/>
      <path d="M422 130v-25h4v25m-2-26 22 17-2 3-20-15"/>
    </g>
    <g fill="none" stroke="url(#pipe-line)" stroke-width="7" stroke-linecap="round">
      <path d="M65 120h82a18 18 0 0 1 18 18v12"/>
      <path d="M165 150v-27a18 18 0 0 1 18-18h46"/>
    </g>
    <g stroke="#c5dae0" stroke-width="1" opacity=".55">
      <path d="M78 228v-25m0 7h32m-32 0h-24m15 19v-15m17 15v-15m-17 0h17"/>
      <path d="M126 227v-25m0 7h32m-32 0h-24m15 19v-15m17 15v-15m-17 0h17"/>
    </g>
    <g fill="#d9e8ed" opacity=".56">
      <circle cx="88" cy="57" r="2"/><circle cx="237" cy="38" r="2"/><circle cx="550" cy="85" r="2"/><circle cx="307" cy="68" r="1.5"/>
    </g>
  </svg>
  <span class="illustration-note">Ilustración conceptual · no representa una operación verificada</span>
</section>

<div class="disclaimer-strip">
  <span aria-hidden="true">ⓘ</span>
  <span><strong>Plataforma independiente.</strong> Minera Las Bambas S.A. es el caso de estudio; PREVERIX no es una plataforma oficial ni está afiliada a la compañía.</span>
</div>

<div class="section-heading">
  <div><h2>Panorama del expediente</h2><p>Indicadores calculados en tiempo real desde la base MySQL conectada.</p></div>
  <a class="btn btn--outline btn--sm" href="?p=organizacion">Ver organización <span aria-hidden="true">→</span></a>
</div>
<section class="metric-grid" aria-label="Indicadores del expediente">
  <?php foreach ($metricas as $metrica): ?>
    <article class="metric-card<?= $metrica['tone'] !== '' ? ' metric-card--' . htmlspecialchars($metrica['tone'], ENT_QUOTES, 'UTF-8') : '' ?>">
      <div class="metric-card__top">
        <span class="metric-card__label"><?= htmlspecialchars($metrica['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <span class="metric-card__icon"><?= $icon($metrica['icon']) ?></span>
      </div>
      <strong class="metric-card__value"><?= $metrica['value'] === null ? '—' : (int)$metrica['value'] ?></strong>
      <span class="metric-card__caption"><?= htmlspecialchars($metrica['caption'], ENT_QUOTES, 'UTF-8') ?></span>
    </article>
  <?php endforeach; ?>
</section>

<nav class="dashboard-shortcuts" aria-label="Accesos de trabajo R01">
  <a class="dashboard-shortcut" href="?p=mapa"><?= $icon('grid') ?><span>Abrir mapa de investigación</span></a>
  <a class="dashboard-shortcut" href="?p=auditor"><?= $icon('chart') ?><span>Revisar vacíos y tareas</span></a>
  <a class="dashboard-shortcut" href="?p=estratega"><?= $icon('target') ?><span>Consultar Estratega R01</span></a>
  <a class="dashboard-shortcut" href="?p=plan-r01"><?= $icon('checklist') ?><span>Ver acciones R01 registradas</span></a>
</nav>

<div class="section-heading">
  <div><h2>Evidencia y cobertura</h2><p>Conteos de registros activos; pueden incluir datos DEMO. Las sugerencias no se presentan como hechos.</p></div>
  <a class="btn btn--outline btn--sm" href="?p=evidencias&tab=fuentes">Gestionar evidencias <span aria-hidden="true">→</span></a>
</div>
<section class="dashboard-charts" aria-label="Distribución de registros">
  <article class="chart-card">
    <h3>Estados de evidencia</h3>
    <p class="chart-card__hint">Afirmaciones no históricas · valores del esquema</p>
    <?php $dibujar_barras($distribucion_evidencia, 'blue'); ?>
  </article>
  <article class="chart-card">
    <h3>Familias de cargos</h3>
    <p class="chart-card__hint">Cargos registrados para la organización objetivo</p>
    <?php $dibujar_barras($familias, 'copper'); ?>
  </article>
  <article class="chart-card">
    <h3>Vigencia</h3>
    <p class="chart-card__hint">Afirmaciones no históricas · fecha del dato importa</p>
    <?php $dibujar_barras($vigencias); ?>
  </article>
</section>

<div class="section-heading">
  <div><h2>Ruta comercial R00 → R01</h2><p>Hitos configurados con registros reales, no una predicción de RFQ o ventas.</p></div>
  <a class="btn btn--outline btn--sm" href="?p=estratega">Ver plan R01 <span aria-hidden="true">→</span></a>
</div>
<section class="route-progress" aria-label="Progreso por hitos registrados">
  <div class="route-progress__head">
    <h3>Hitos registrados</h3>
    <span><?= $hitos_completados ?>/<?= count($hitos) ?> · <?= $progreso ?>%</span>
  </div>
  <div class="route-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
       aria-valuenow="<?= $progreso ?>" aria-label="Hitos comerciales registrados">
    <span style="width:<?= $progreso ?>%"></span>
  </div>
  <div class="milestone-list">
    <?php foreach ($hitos as $hito): ?>
      <div class="milestone<?= $hito['done'] ? ' is-done' : '' ?>">
        <span class="milestone__mark" aria-hidden="true"><?= $hito['done'] ? '✓' : '·' ?></span>
        <span><?= htmlspecialchars($hito['label'], ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="chart-card__hint" style="margin:.8rem 0 0">Solo cuenta expediente, fuentes no simuladas, cargos no simulados y acciones marcadas completadas. Cada hito pesa igual; no significa que se haya obtenido una RFQ.</p>
</section>
