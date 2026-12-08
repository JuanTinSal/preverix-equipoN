<?php
$filas_historial = $pdo->query(
    "SELECT a.id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.evidencia,
            a.vigencia, a.version, a.historico, a.codigo_demo, a.simulada,
            a.anterior_id, f.id AS fuente_id, f.codigo AS fuente_codigo,
            f.fecha_consulta, f.fecha_dato
     FROM afirmacion a
     LEFT JOIN fuente f ON f.id = a.fuente_id
     ORDER BY a.sujeto_tipo, a.sujeto_id, a.version DESC, a.id DESC"
)->fetchAll();
$esc_historial = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<header class="pantalla-header"><div><h1>Historial de versiones</h1><p>Consulta las afirmaciones y su trazabilidad conservada en MySQL.</p></div></header>
<div class="alerta alerta--info" role="note">Las versiones históricas permanecen visibles para auditoría. Esta pantalla es de consulta y no modifica afirmaciones.</div>
<?php if ($filas_historial === []): ?>
  <div class="card empty-state"><h2>Aún no hay afirmaciones</h2><p>Al registrar una afirmación desde Evidencias, su versión y fuente aparecerán aquí.</p><a class="btn btn--turquesa" href="?p=afirmacion">Registrar afirmación</a></div>
<?php else: ?>
  <div class="card" style="padding:0;overflow:auto">
    <table class="tabla-preverix">
      <thead><tr><th>Sujeto</th><th>Atributo / valor</th><th>Versión</th><th>Evidencia</th><th>Vigencia</th><th>Fuente y fechas</th><th>Registro</th></tr></thead>
      <tbody>
      <?php foreach ($filas_historial as $fila): ?>
        <tr<?= (int)$fila['historico'] === 1 ? ' class="fila-historica"' : '' ?>>
          <td><?= $esc_historial(ucfirst($fila['sujeto_tipo'])) ?> #<?= (int)$fila['sujeto_id'] ?>
            <?php if ((int)$fila['simulada'] === 1): ?><br><span class="badge badge--demo"><?= $esc_historial($fila['codigo_demo'] ?: 'DEMO-') ?> · Simulado</span><?php endif; ?>
          </td>
          <td><strong><?= $esc_historial($fila['atributo']) ?></strong><br><?= $esc_historial($fila['valor']) ?></td>
          <td>v<?= (int)$fila['version'] ?><?= $fila['anterior_id'] ? '<br><small>Anterior #' . (int)$fila['anterior_id'] . '</small>' : '' ?></td>
          <td><?= $esc_historial($fila['evidencia']) ?></td>
          <td><?= $esc_historial($fila['vigencia']) ?></td>
          <td><?= $esc_historial($fila['fuente_codigo'] ?: 'Fuente #' . (int)($fila['fuente_id'] ?? 0)) ?><br><small>Consulta: <?= $esc_historial($fila['fecha_consulta'] ?? '—') ?> · Dato: <?= $esc_historial($fila['fecha_dato'] ?? 'Pendiente') ?></small></td>
          <td><?= (int)$fila['historico'] === 1 ? '<span class="badge badge--historica">Histórica</span>' : '<span class="badge badge--vigente">Actual</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
