<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auditoria.php';

$reporte_escape = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$expediente_stmt = $pdo->prepare(
    'SELECT e.id, e.oferta, e.ruta, e.objetivo, o.razon_social, o.nombre_comercial
     FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id
     WHERE e.id = ? LIMIT 1'
);
$expediente_stmt->execute([1]);
$expediente_r01 = $expediente_stmt->fetch(PDO::FETCH_ASSOC) ?: null;
$auditoria_r01 = $expediente_r01 ? preverix_auditar_vacios($pdo) : null;
$acciones_registradas_r01 = [];
if ($expediente_r01) {
    $acciones_stmt = $pdo->prepare(
        'SELECT a.id, a.paso, a.canal, a.estado, a.fecha, a.pertinencia, a.confianza,
                c.titulo_original, f.codigo AS fuente_codigo
         FROM accion a
         LEFT JOIN cargo c ON c.id = a.cargo_id
         LEFT JOIN fuente f ON f.id = a.fuente_id
         WHERE a.expediente_id = ? ORDER BY a.id'
    );
    $acciones_stmt->execute([(int)$expediente_r01['id']]);
    $acciones_registradas_r01 = $acciones_stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
 * This installation has no persisted acceptance marker or accepted-plan table.
 * Pending/manual accion rows are not evidence that a user accepted a generated plan.
 */
$plan_aceptado_r01 = null;
$fecha_reporte_r01 = date('Y-m-d');
$familias_reporte = preverix_auditoria_familias();
$niveles_reporte = preverix_auditoria_niveles();
$mapa_reporte = [];
$simulados_reporte = [];
if (is_array($auditoria_r01)) {
    foreach ($auditoria_r01['celdas'] as $celda) {
        $mapa_reporte[$celda['familia']][$celda['nivel']] = $celda;
        foreach ($celda['cargos'] as $cargo) {
            if (!empty($cargo['simulada'])) {
                $simulados_reporte['cargo ' . $cargo['codigo']] = true;
            }
            foreach ($cargo['personas_vinculadas'] as $persona) {
                if (!empty($persona['simulada'])) {
                    $simulados_reporte['persona ' . $persona['identificador']] = true;
                }
            }
        }
        foreach ($celda['afirmaciones'] as $afirmacion) {
            if (!empty($afirmacion['afirmacion_simulada'])) {
                $codigo_demo = $afirmacion['codigo_demo'] ?: ('AFIRMACION-' . $afirmacion['id']);
                $simulados_reporte['afirmación ' . $codigo_demo] = true;
            }
            if (!empty($afirmacion['fuente']['simulada'])) {
                $simulados_reporte['fuente ' . ($afirmacion['fuente']['codigo'] ?: $afirmacion['fuente']['id'])] = true;
            }
        }
    }
}
?>
<div class="r01-toolbar" aria-label="Acciones del reporte">
  <a class="btn btn-secundario" href="?p=estratega">Volver al estratega</a>
  <button class="btn btn-primario" type="button" onclick="window.print()">Exportar reporte PDF</button>
</div>

<article class="r01-report" aria-labelledby="r01-title">
  <header class="r01-head">
    <div class="r01-brand"><span class="r01-brand__mark">P</span><span><strong>PREVERIX</strong><small>INTELIGENCIA COMERCIAL</small></span></div>
    <div class="r01-head__right"><span>REPORTE COMERCIAL</span><strong id="r01-title">EXPEDIENTE R01</strong></div>
  </header>

  <?php if (!$expediente_r01): ?>
    <p class="r01-empty">No existe un expediente R01 registrado en la aplicación. No se generó contenido de cliente.</p>
  <?php else: ?>
    <section class="r01-summary" aria-label="Resumen del expediente">
      <div><span>Código</span><strong><?= $reporte_escape(sprintf('EXP-%04d', (int)$expediente_r01['id'])) ?></strong></div>
      <div><span>Fecha del expediente</span><strong>No registrada · Reporte <?= $reporte_escape($fecha_reporte_r01) ?></strong></div>
      <div><span>Cliente</span><strong><?= $reporte_escape($expediente_r01['razon_social']) ?></strong></div>
      <div><span>Oferta comercial</span><strong><?= $reporte_escape($expediente_r01['oferta'] ?: 'No registrada') ?></strong></div>
      <div class="r01-summary__wide"><span>Objetivo R01</span><strong><?= $reporte_escape($expediente_r01['objetivo'] ?: 'No registrado') ?></strong></div>
      <div><span>Ruta / expediente</span><strong><?= $reporte_escape($expediente_r01['ruta'] ?: 'R01') ?></strong></div>
      <div><span>Ficha resumida</span><strong>Oferta FRP/PRFV · Minería · Solicitud de cotización oficial</strong></div>
    </section>

    <section class="r01-section">
      <div class="r01-section__title"><span>01</span><h2>Mapa familia × nivel</h2><small>Resultado actual del auditor</small></div>
      <?php if (is_array($auditoria_r01)): ?>
      <table class="r01-matrix"><thead><tr><th>Familia</th><?php foreach ($niveles_reporte as $nivel): ?><th><?= $reporte_escape(ucfirst($nivel)) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($familias_reporte as $familia): ?><tr><th><?= $reporte_escape(ucfirst($familia)) ?></th><?php foreach ($niveles_reporte as $nivel): $cell = $mapa_reporte[$familia][$nivel] ?? null; ?><td><?php if ($cell): ?><strong><?= $reporte_escape($cell['estado']) ?></strong><small><?= (int)$cell['numero_afirmaciones'] ?> afirm. · <?= (int)$cell['numero_registros_simulados'] ?> simulados</small><?php else: ?>Sin dato<?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?>
      </tbody></table>
      <?php else: ?><p class="r01-empty">El auditor no pudo devolver la matriz del expediente.</p><?php endif; ?>
    </section>

    <section class="r01-section r01-simulated">
      <div class="r01-section__title"><span>!</span><h2>Registros simulados</h2></div>
      <p><?= $simulados_reporte === [] ? 'El auditor no identificó registros simulados.' : $reporte_escape(implode(' · ', array_keys($simulados_reporte))) ?></p>
    </section>

    <div class="r01-columns">
      <section class="r01-section">
        <div class="r01-section__title"><span>02</span><h2>Vacíos y tareas correctivas</h2></div>
        <?php if (!is_array($auditoria_r01) || $auditoria_r01['vacios'] === []): ?>
          <p class="r01-copy"><?= $reporte_escape($auditoria_r01['mensaje'] ?? 'Auditoría no disponible.') ?></p>
        <?php else: ?><ul class="r01-list">
          <?php foreach ($auditoria_r01['vacios'] as $vacio): ?><li><strong><?= $reporte_escape($vacio['codigo'] . ' · ' . $vacio['familia'] . ' / ' . $vacio['nivel']) ?></strong><span><?= $reporte_escape($vacio['motivo'] ?: 'Sin evidencia registrada') ?></span><em>Tarea: <?= $reporte_escape($vacio['tarea_correctiva'] ?: 'Verificar fuentes oficiales') ?></em></li><?php endforeach; ?>
        </ul><?php endif; ?>
      </section>

      <section class="r01-section">
        <div class="r01-section__title"><span>03</span><h2>Acciones R01 registradas</h2><small>Propuestas persistidas; no implica aceptación</small></div>
        <?php if ($acciones_registradas_r01 === []): ?>
          <p class="r01-copy">No hay acciones R01 registradas en MySQL.</p>
        <?php else: ?>
          <ol class="r01-plan"><?php foreach ($acciones_registradas_r01 as $accion): ?><li>
            <strong><?= $reporte_escape(sprintf('ACCION-%04d', (int)$accion['id']) . ' · ' . $accion['paso']) ?></strong>
            <span>Cargo/canal: <?= $reporte_escape($accion['titulo_original'] ?: ($accion['canal'] ?: 'Pendiente de verificar')) ?> · Estado: <?= $reporte_escape($accion['estado']) ?></span>
            <small>Pertinencia: <?= $reporte_escape($accion['pertinencia'] ?: 'No especificada') ?> · Confianza: <?= $reporte_escape($accion['confianza'] ?: 'No especificada') ?> · Fuente: <?= $reporte_escape($accion['fuente_codigo'] ?: 'No asociada') ?> · Fecha: <?= $reporte_escape($accion['fecha'] ?: 'No registrada') ?></small>
          </li><?php endforeach; ?></ol>
        <?php endif; ?>
        <div class="r01-section__title"><span>04</span><h2>Aceptación humana</h2></div>
        <?php if ($plan_aceptado_r01 === null): ?>
          <p class="r01-empty">No hay un plan aceptado registrado. Primero debe generarse, validarse y aceptarse en el Estratega R01.</p>
        <?php else: ?>
          <ol class="r01-plan"><?php foreach ($plan_aceptado_r01 as $paso): ?><li><strong><?= $reporte_escape($paso['accion']) ?></strong><span><?= $reporte_escape($paso['cargo_o_canal']) ?></span><small>Pertinencia: <?= $reporte_escape($paso['pertinencia']) ?> · Confianza de evidencia: <?= $reporte_escape($paso['confianza']) ?></small></li><?php endforeach; ?></ol>
        <?php endif; ?>
      </section>
    </div>

    <section class="r01-section r01-citations">
      <div class="r01-section__title"><span>05</span><h2>Citas de afirmaciones utilizadas</h2><small>Texto literal recuperado de MySQL</small></div>
      <?php $citas_reporte = []; if ($plan_aceptado_r01 !== null && is_array($auditoria_r01)) { foreach ($auditoria_r01['celdas'] as $celda) { foreach ($celda['afirmaciones'] as $afirmacion) { $citas_reporte[$afirmacion['id']] = $afirmacion; } } } ?>
      <?php if ($citas_reporte === []): ?><p class="r01-copy">No hay afirmaciones actuales citadas por un plan aceptado.</p><?php else: ?><div class="r01-citation-grid">
        <?php foreach ($citas_reporte as $afirmacion): ?><blockquote><p>“<?= $reporte_escape($afirmacion['texto_literal']) ?>”</p><footer><?= $reporte_escape($afirmacion['codigo'] ?? ('AFIRMACION-' . $afirmacion['id'])) ?> · <?= $reporte_escape($afirmacion['fuente_codigo'] ?? ('FUENTE-' . $afirmacion['fuente_id'])) ?> · <?= $reporte_escape($afirmacion['evidencia']) ?><?= !empty($afirmacion['simulada']) ? ' · SIMULADO' : '' ?></footer></blockquote><?php endforeach; ?>
      </div><?php endif; ?>
    </section>

    <footer class="r01-warning"><strong>Advertencia</strong><span>El plan no garantiza una solicitud de cotización.</span><small>PREVERIX · Información registrada en la aplicación · Los datos simulados se identifican expresamente.</small></footer>
  <?php endif; ?>
</article>
