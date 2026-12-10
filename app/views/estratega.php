<?php
/**
 * Pantalla: Estratega
 * Requisitos: R-08 (plan R01, acciones, vacios, exportar PDF),
 *             R-15 (pertinencia y confianza separadas)
 * La consulta del agente se limita a Gemini Function Calling y herramientas de lectura.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['estratega_csrf'])) {
    $_SESSION['estratega_csrf'] = bin2hex(random_bytes(32));
}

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
<header class="pantalla-header estratega-page-heading">
    <div>
        <h1>Estratega R01</h1>
        <p>Explora la oferta FRP/PRFV para Minera Las Bambas S.A., como caso de estudio independiente.</p>
    </div>
    <span class="provider-status">El proveedor se confirma al realizar una consulta</span>
</header>

<div class="alerta alerta-aviso">
    <strong>Control humano:</strong> el agente consulta y propone; la persona confirma; el código escribe.
    Este chat no modifica la base y no garantiza una venta ni una RFQ.
</div>

<section class="estratega-chat"
         id="estratega-chat"
         data-endpoint="api/estratega.php"
         data-csrf-token="<?= htmlspecialchars($_SESSION['estratega_csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="estratega-chat__heading">
        <div>
            <h2>Conversación comercial</h2>
            <p>Pertinencia comercial y confianza en la evidencia se muestran por separado. Las citas y herramientas consultadas quedan disponibles en cada respuesta.</p>
        </div>
        <span class="estratega-chat__readonly"><?= $icon('shield', 'icon') ?> Solo lectura</span>
    </div>

    <div class="estratega-chat__messages" id="estratega-mensajes"
         aria-live="polite" aria-relevant="additions text">
        <article class="estratega-message estratega-message--assistant">
            <div class="estratega-message__label">PREVERIX · Estratega R01</div>
            <p>Consulto únicamente la evidencia disponible. Si los datos no bastan, indicaré qué falta verificar.</p>
        </article>
    </div>

    <div class="estratega-chat__quick" role="group" aria-label="Preguntas rápidas">
        <button type="button" class="btn btn-secundario" data-estratega-prompt="¿Por dónde debemos empezar para venderles FRP?">¿Por dónde empezar?</button>
        <button type="button" class="btn btn-secundario" data-estratega-prompt="¿Qué cargos son pertinentes para nuestros productos?">Cargos pertinentes</button>
        <button type="button" class="btn btn-secundario" data-estratega-prompt="¿Qué información nos falta investigar?">Vacíos por investigar</button>
        <button type="button" class="btn btn-secundario" data-estratega-prompt="¿Cuál es el canal oficial de proveedores?">Canal oficial</button>
        <button type="button" class="btn btn-secundario" data-estratega-prompt="¿Qué cargos de contratos no tienen titular?">Contratos sin titular</button>
    </div>

    <form class="estratega-chat__form" id="estratega-form">
        <label for="estratega-pregunta">Pregunta para el agente</label>
        <textarea id="estratega-pregunta" name="mensaje" rows="3" maxlength="1500"
                  placeholder="Pregunta sobre cargos, evidencia o próximos pasos…" required><?= isset($_GET['demo_pregunta']) && is_string($_GET['demo_pregunta']) ? htmlspecialchars(substr($_GET['demo_pregunta'], 0, 1500), ENT_QUOTES, 'UTF-8') : '' ?></textarea>
        <div class="estratega-chat__form-footer">
            <span>Máximo 1500 caracteres. No incluyas datos personales sensibles.</span>
            <div>
                <button type="submit" class="btn btn-primario" id="estratega-enviar">Enviar pregunta</button>
                <button type="button" class="btn btn-acento" id="estratega-generar-plan">Generar plan R01</button>
            </div>
        </div>
    </form>
    <p class="estratega-chat__status" id="estratega-estado" role="status" aria-live="polite"></p>
</section>

<script src="assets/estratega.js?v=2" defer></script>

<!-- Acciones del plan -->
<h2 class="estratega-section-title">Acciones R01 registradas</h2>

<?php if (!$acciones): ?>
<div class="alerta alerta-aviso">
    No hay acciones R01 persistidas. Las propuestas del chat no se guardan automáticamente.
    Puedes registrar manualmente las acciones confirmadas por una persona:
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
    <p>La exportación del reporte PDF permanece pendiente; el chat no crea ni guarda archivos.</p>
    <button class="btn btn-primario" disabled title="Disponible en T-15">
        Exportar PDF (T-15)
    </button>
</div>
