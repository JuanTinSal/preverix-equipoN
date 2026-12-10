<?php
declare(strict_types=1);

$plan_stmt = $pdo->prepare(
    'SELECT a.id, a.paso, a.canal, a.estado, a.fecha, a.pertinencia, a.confianza,
            a.cargo_id, c.titulo_original, f.codigo AS fuente_codigo
     FROM accion a
     LEFT JOIN cargo c ON c.id = a.cargo_id
     LEFT JOIN fuente f ON f.id = a.fuente_id
     WHERE a.expediente_id = ? ORDER BY a.id ASC'
);
$plan_stmt->execute([1]);
$plan_acciones = $plan_stmt->fetchAll(PDO::FETCH_ASSOC);
$plan_escape = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$plan_etiquetas_estado = [
    'pendiente' => 'Pendiente', 'en gestión' => 'En gestión',
    'completado' => 'Completado', 'bloqueado' => 'Bloqueado',
    'no requerido' => 'No requerido',
];
$plan_clase_estado = [
    'pendiente' => 'pendiente', 'en gestión' => 'en-gestion',
    'completado' => 'completado', 'bloqueado' => 'bloqueado',
    'no requerido' => 'no-requerido',
];
?>
<header class="screen-heading">
  <div><span class="eyebrow">PLANIFICACIÓN COMERCIAL · EXPEDIENTE R01</span><h1>Plan R01</h1><p>Secuencia de acciones registradas en MySQL para el caso de estudio FRP/PRFV.</p></div>
  <a class="btn btn--primario" href="?p=estratega">Abrir Estratega R01</a>
</header>
<div class="alert-panel alert-panel--info"><strong>Lectura del plan:</strong> este historial presenta filas reales de <code>accion</code>. Su estado no implica que exista una aceptación formal del plan. Pertinencia y confianza describen dimensiones distintas.</div>
<?php if ($plan_acciones === []): ?>
  <section class="empty-panel" role="status"><span aria-hidden="true">◎</span><h2>Aún no hay acciones registradas</h2><p>Genera una propuesta en el Estratega R01. El agente propone; la aplicación no la interpreta como acción ejecutada.</p><a class="btn btn--primario" href="?p=estratega">Ir al estratega</a></section>
<?php else: ?>
  <ol class="plan-timeline" aria-label="Línea de tiempo de acciones R01">
    <?php foreach ($plan_acciones as $i => $accion): $estado = (string)$accion['estado']; ?>
      <li class="plan-timeline__item">
        <span class="plan-timeline__number" aria-hidden="true"><?= $i + 1 ?></span>
        <article class="plan-card">
          <header><div><span class="plan-card__eyebrow">ACCIÓN <?= $plan_escape(sprintf('ACCION-%04d', (int)$accion['id'])) ?></span><h2><?= $plan_escape($accion['paso']) ?></h2></div><span class="status-pill status-pill--<?= $plan_escape($plan_clase_estado[$estado] ?? 'pending') ?>"><?= $plan_escape($plan_etiquetas_estado[$estado] ?? $estado) ?></span></header>
          <div class="plan-card__details">
            <div><span>Cargo</span><strong><?= $plan_escape($accion['titulo_original'] ?: 'No asociado') ?></strong></div>
            <div><span>Canal</span><strong><?= $plan_escape($accion['canal'] ?: 'No registrado') ?></strong></div>
            <div><span>Pertinencia comercial</span><strong><?= $plan_escape($accion['pertinencia'] ?: 'No especificada') ?></strong></div>
            <div><span>Confianza de evidencia</span><strong><?= $plan_escape($accion['confianza'] ?: 'No especificada') ?></strong></div>
            <div><span>Fecha</span><strong><?= $plan_escape($accion['fecha'] ?: 'No registrada') ?></strong></div>
            <div><span>Cita de fuente</span><strong><?= $plan_escape($accion['fuente_codigo'] ?: 'No asociada') ?></strong></div>
            <div><span>Estado de verificación</span><strong>No almacenado en el esquema actual</strong></div>
          </div>
        </article>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
