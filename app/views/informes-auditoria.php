<?php
declare(strict_types=1);

$informes = [];
$error_informes = null;
try {
    $consulta_informes = $pdo->prepare(
        'SELECT id, resumen, fecha_ejecucion
         FROM informe_auditoria ORDER BY fecha_ejecucion DESC, id DESC LIMIT 100'
    );
    $consulta_informes->execute();
    $informes = $consulta_informes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log('[PREVERIX][Informes] ' . $error->getMessage());
    $error_informes = 'La tabla aún no está disponible. Aplica la migración Día 5 para consultar informes.';
}
$esc_informe = static fn($valor): string => htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<header class="screen-heading">
  <div><span class="eyebrow">AUTOMATIZACIÓN · HISTORIAL MYSQL</span><h1>Informes de auditoría</h1><p>Resúmenes almacenados por el flujo de automatización.</p></div>
  <a class="btn btn--outline" href="?p=auditor">Abrir auditor</a>
</header>
<div class="alert-panel alert-panel--info" role="note">Los resúmenes se almacenan como datos de auditoría. Las celdas y sus estados proceden del auditor determinista PHP.</div>
<?php if ($error_informes !== null): ?>
  <div class="alerta alerta--aviso" role="status"><?= $esc_informe($error_informes) ?></div>
<?php elseif ($informes === []): ?>
  <div class="empty-panel" role="status"><span aria-hidden="true">▤</span><h2>Aún no hay informes</h2><p>El historial aparecerá aquí después de que n8n ejecute el flujo y MySQL almacene el resumen.</p></div>
<?php else: ?>
  <p class="history-count"><?= count($informes) ?> informes recientes · MySQL</p>
  <section class="report-history" aria-label="Historial de informes">
    <?php foreach ($informes as $informe): ?>
      <article class="report-history__item">
        <div class="report-history__rail" aria-hidden="true"><span></span></div>
        <div class="report-history__card">
          <header><div><time datetime="<?= $esc_informe(date('c', strtotime($informe['fecha_ejecucion']))) ?>"><?= $esc_informe($informe['fecha_ejecucion']) ?></time><h2><?= $esc_informe(sprintf('INF-%06d', (int)$informe['id'])) ?></h2></div><span class="status-pill status-pill--ok">Almacenado en MySQL</span></header>
          <p><?= nl2br($esc_informe($informe['resumen'])) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
