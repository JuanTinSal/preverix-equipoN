<?php
/**
 * Pantalla: Auditor
 * Requisitos: R-05 (conservar contradicciones), R-14 (vacios en la matriz)
 * Muestra las 9 celdas de la matriz 3x3, vacios y conflictos.
 * La integracion con n8n/MCP se implementa en T-12 y T-13.
 */
require_once __DIR__ . '/../config/db.php';

$celdas = $pdo->query(
    'SELECT * FROM celda_matriz WHERE expediente_id = 1
     ORDER BY FIELD(familia,"compras de bienes","contratos","materiales y almacenes"),
              FIELD(nivel,"gerencia","jefatura","profesional")'
)->fetchAll();

$conflictos = $pdo->query(
    'SELECT a.id, a.atributo, a.valor, a.evidencia, f.autor, f.fecha_consulta
     FROM afirmacion a
     LEFT JOIN fuente f ON f.id = a.fuente_id
     WHERE a.evidencia = "En conflicto" AND a.historico = 0
     ORDER BY a.id DESC'
)->fetchAll();

$total_celdas     = count($celdas);
$celdas_completas = count(array_filter($celdas, fn($c) => $c['estado_investigacion'] === 'completo'));
$cobertura        = $total_celdas > 0 ? round($celdas_completas / $total_celdas * 100) : 0;

$color_prioridad = ['Alta' => '#c0392b', 'Media' => '#e67e22', 'Baja' => '#27ae60'];
$color_estado    = [
    'pendiente'   => 'badge-pendiente',
    'en progreso' => 'badge-sugerido',
    'completo'    => 'badge-confirmado',
];
?>
<h1>Auditor &mdash; Cobertura de la matriz</h1>

<div class="tarjeta" style="display:flex;gap:2rem;flex-wrap:wrap;align-items:center;">
    <div>
        <div style="font-size:2rem;font-weight:700;color:var(--color-primario);"><?= $cobertura ?>%</div>
        <div>Cobertura total</div>
    </div>
    <div>
        <div style="font-size:2rem;font-weight:700;color:var(--color-error);"><?= count($conflictos) ?></div>
        <div>Conflictos activos</div>
    </div>
    <div>
        <div style="font-size:2rem;font-weight:700;"><?= $total_celdas - $celdas_completas ?></div>
        <div>Vacios pendientes</div>
    </div>
</div>

<?php if (!$celdas): ?>
<div class="alerta alerta-aviso">No hay celdas. Ejecuta <code>database/seed.sql</code> primero.</div>
<?php else: ?>
<h2 style="margin-top:1.5rem;">Matriz de investigacion (3x3)</h2>
<table class="tabla-preverix">
    <thead><tr><th>Familia</th><th>Gerencia</th><th>Jefatura</th><th>Profesional</th></tr></thead>
    <tbody>
    <?php
    $familias = ['compras de bienes','contratos','materiales y almacenes'];
    $niveles  = ['gerencia','jefatura','profesional'];
    $idx = [];
    foreach ($celdas as $c) { $idx[$c['familia']][$c['nivel']] = $c; }
    foreach ($familias as $fam):
    ?>
    <tr>
        <td style="font-weight:600;"><?= ucfirst($fam) ?></td>
        <?php foreach ($niveles as $niv):
            $celda     = $idx[$fam][$niv] ?? null;
            $prioridad = $celda['prioridad'] ?? 'Media';
            $estado    = $celda['estado_investigacion'] ?? 'pendiente';
            $color     = $color_prioridad[$prioridad] ?? '#888';
            $badge     = $color_estado[$estado]  ?? 'badge-pendiente';
        ?>
        <td>
            <span style="font-weight:600;color:<?= $color ?>;"><?= $prioridad ?></span>
            <span class="badge <?= $badge ?>"><?= $estado ?></span>
            <?php if ($celda && $celda['motivo']): ?>
            <small style="display:block;color:#666;"><?= htmlspecialchars($celda['motivo']) ?></small>
            <?php endif; ?>
        </td>
        <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if ($conflictos): ?>
<h2 style="margin-top:1.5rem;">Afirmaciones en conflicto (R-05)</h2>
<div class="alerta alerta-aviso">
    Se conservan ambas afirmaciones contradictorias sin fusion automatica (R-05, INV-6).
    Resuelve desde <a href="?p=evidencias">Evidencias</a>.
</div>
<table class="tabla-preverix">
    <thead><tr><th>#</th><th>Atributo</th><th>Valor</th><th>Autor fuente</th><th>F. consulta</th></tr></thead>
    <tbody>
    <?php foreach ($conflictos as $con): ?>
    <tr>
        <td><?= $con['id'] ?></td>
        <td><?= htmlspecialchars($con['atributo']) ?></td>
        <td><?= htmlspecialchars($con['valor']) ?></td>
        <td><?= htmlspecialchars($con['autor'] ?: '&mdash;') ?></td>
        <td><?= htmlspecialchars($con['fecha_consulta'] ?? '&mdash;') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p style="margin-top:1rem;color:var(--color-ok);">Sin conflictos activos.</p>
<?php endif; ?>

<div class="alerta alerta-aviso" style="margin-top:1.5rem;">
    <strong>T-12 / T-13:</strong> Integracion n8n+MCP pendiente de implementacion.
</div>