<?php
/**
 * Pantalla: Estratega
 * Requisitos: R-08 (plan R01, acciones, vacios, exportar PDF),
 *             R-15 (pertinencia y confianza separadas)
 * El PDF se genera con FPDF (T-15). La integracion n8n+MCP en T-14.
 */
require_once __DIR__ . '/../config/db.php';

$acciones = $pdo->query(
    'SELECT a.*, c.titulo_original, c.area, f.autor AS fuente_autor
     FROM accion a
     LEFT JOIN cargo  c ON c.id = a.cargo_id
     LEFT JOIN fuente f ON f.id = a.fuente_id
     WHERE a.expediente_id = 1
     ORDER BY a.id DESC'
)->fetchAll();

$vacios = $pdo->query(
    'SELECT * FROM celda_matriz
     WHERE expediente_id = 1 AND estado_investigacion = "pendiente"
     ORDER BY FIELD(prioridad,"Alta","Media","Baja")'
)->fetchAll();

$color_estado = [
    'pendiente'    => 'badge-pendiente',
    'en gestion'   => 'badge-sugerido',
    'completado'   => 'badge-confirmado',
    'bloqueado'    => 'badge-conflicto',
    'no requerido' => '',
];
?>
<h1>Estratega &mdash; Plan hacia la RFQ</h1>

<div class="alerta alerta-aviso">
    <strong>Aviso:</strong> Este plan es una guia de investigacion comercial.
    No garantiza venta ni RFQ asegurada. La pertinencia y la confianza son campos separados (R-15).
</div>

<!-- Acciones del plan -->
<h2 style="margin-top:1rem;">Acciones del plan R01</h2>

<?php if (!$acciones): ?>
<div class="alerta alerta-aviso">
    Sin acciones registradas. La generacion automatica del plan se implementa en T-14 (n8n + MCP).
    Puedes registrar acciones manualmente:
</div>
<?php else: ?>
<table class="tabla-preverix">
    <thead>
        <tr>
            <th>#</th><th>Paso</th><th>Cargo</th><th>Canal</th>
            <th>Pertinencia</th><th>Confianza</th><th>Estado</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($acciones as $ac):
        $badge = $color_estado[$ac['estado']] ?? 'badge-pendiente';
    ?>
    <tr>
        <td><?= $ac['id'] ?></td>
        <td><?= htmlspecialchars($ac['paso']) ?></td>
        <td><?= htmlspecialchars($ac['titulo_original'] ?: '&mdash;') ?></td>
        <td><?= htmlspecialchars($ac['canal'] ?: 'pendiente de verificar') ?></td>
        <td><?= htmlspecialchars($ac['pertinencia'] ?: '&mdash;') ?></td>
        <td><?= htmlspecialchars($ac['confianza']   ?: '&mdash;') ?></td>
        <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($ac['estado']) ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- Registrar accion manual -->
<div class="tarjeta" style="margin-top:1.5rem;">
    <h2>Registrar accion manual</h2>
    <?php
    $mensaje = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_accion'])) {
        $paso        = trim($_POST['paso']        ?? '');
        $canal       = trim($_POST['canal']       ?? '');
        $pertinencia = trim($_POST['pertinencia'] ?? '');
        $confianza   = trim($_POST['confianza']   ?? '');
        if ($paso === '') {
            $mensaje = ['tipo' => 'error', 'texto' => 'El campo Paso es obligatorio.'];
        } else {
            $pdo->prepare(
                'INSERT INTO accion (expediente_id, paso, canal, pertinencia, confianza, estado)
                 VALUES (1, ?, ?, ?, ?, "pendiente")'
            )->execute([$paso, $canal, $pertinencia, $confianza]);
            $mensaje = ['tipo' => 'ok', 'texto' => 'Accion registrada.'];
        }
    }
    if ($mensaje):
    ?>
    <div class="alerta alerta-<?= $mensaje['tipo'] === 'error' ? 'error' : 'ok' ?>">
        <?= htmlspecialchars($mensaje['texto']) ?>
    </div>
    <?php endif; ?>
    <form method="POST" action="?p=estratega">
        <div class="form-grupo">
            <label for="paso">Paso / accion <span aria-hidden="true">*</span></label>
            <input type="text" id="paso" name="paso" required maxlength="300">
        </div>
        <div class="form-grupo">
            <label for="canal">Canal</label>
            <input type="text" id="canal" name="canal" maxlength="200"
                   placeholder="pendiente de verificar si no hay respaldo">
        </div>
        <div class="form-grupo">
            <label for="pertinencia">Pertinencia comercial</label>
            <select id="pertinencia" name="pertinencia">
                <option value="">— Sin especificar —</option>
                <option value="alta">Alta</option>
                <option value="media">Media</option>
                <option value="baja">Baja</option>
            </select>
        </div>
        <div class="form-grupo">
            <label for="confianza">Confianza en la fuente</label>
            <select id="confianza" name="confianza">
                <option value="">— Sin especificar —</option>
                <option value="alta">Alta</option>
                <option value="media">Media</option>
                <option value="baja">Baja</option>
            </select>
        </div>
        <button type="submit" name="guardar_accion" class="btn btn-primario">Guardar accion</button>
    </form>
</div>

<!-- Vacios pendientes -->
<?php if ($vacios): ?>
<h2 style="margin-top:1.5rem;">Vacios de investigacion pendientes</h2>
<table class="tabla-preverix">
    <thead><tr><th>Familia</th><th>Nivel</th><th>Prioridad</th><th>Motivo</th></tr></thead>
    <tbody>
    <?php foreach ($vacios as $v): ?>
    <tr>
        <td><?= ucfirst(htmlspecialchars($v['familia'])) ?></td>
        <td><?= ucfirst(htmlspecialchars($v['nivel']))   ?></td>
        <td><?= htmlspecialchars($v['prioridad']) ?></td>
        <td><?= htmlspecialchars($v['motivo'] ?: 'Sin evidencia registrada') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- Exportar PDF -->
<div class="tarjeta" style="margin-top:1.5rem;">
    <h2>Exportar reporte R01 a PDF</h2>
    <p>La exportacion a PDF con FPDF se implementa en la tarea T-15.</p>
    <button class="btn btn-primario" disabled title="Disponible en T-15">
        Exportar PDF (T-15)
    </button>
</div>

<div class="alerta alerta-aviso" style="margin-top:1rem;">
    <strong>T-14 / T-15:</strong> Generacion automatica del plan via n8n+MCP y exportacion PDF
    pendientes de implementacion segun tasks.md.
</div>