<?php
/**
 * PREVERIX — views/ficha.php  (Día 3 · P1)
 * Pantalla: Ficha del expediente
 * Requisitos: R-09 (registro mínimo), R-10 (único por organización).
 * Usa src/expediente.php para toda la lógica de negocio y validación.
 * $pdo viene inyectado desde index.php → src/conexion.php.
 */

require_once __DIR__ . '/../src/expediente.php';

// ── Estado inicial ────────────────────────────────────────────
$resultado   = null;   // resultado de guardar_expediente()
$errores     = [];
$expediente  = obtener_expediente($pdo);    // null | array
$org         = obtener_organizacion($pdo);  // null | array

// ── Procesar POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['accion'])
    && $_POST['accion'] === 'guardar_ficha')
{
    // Token CSRF básico (R-09: seguridad de formulario)
    if (!isset($_POST['csrf_token'])
        || !isset($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))
    {
        $errores['formulario'] = 'La sesión del formulario venció. Vuelve a intentarlo.';
        session_regenerate_id(true);
    } else {
        $resultado  = guardar_expediente($pdo, $_POST);
        $errores    = $resultado['errores'];
        $expediente = obtener_expediente($pdo);  // recargar tras guardar
    }
}

// ── Generar token CSRF ────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$org_id_ficha = isset($org['id']) ? (int)$org['id'] : 0;
$expediente_id_ficha = isset($expediente['id']) ? (int)$expediente['id'] : 0;
$stmt_fuentes_ficha = $pdo->query('SELECT COUNT(*) FROM fuente WHERE simulada = 0');
$fuentes_ficha_count = (int)$stmt_fuentes_ficha->fetchColumn();
$cargos_ficha_count = 0;
if ($org_id_ficha > 0) {
    $stmt_cargos_ficha = $pdo->prepare('SELECT COUNT(*) FROM cargo WHERE organizacion_id = ? AND simulado = 0');
    $stmt_cargos_ficha->execute([$org_id_ficha]);
    $cargos_ficha_count = (int)$stmt_cargos_ficha->fetchColumn();
}
$acciones_ficha_count = 0;
if ($expediente_id_ficha > 0) {
    $stmt_acciones_ficha = $pdo->prepare(
        "SELECT COUNT(*) FROM accion WHERE expediente_id = ? AND estado = 'completado'"
    );
    $stmt_acciones_ficha->execute([$expediente_id_ficha]);
    $acciones_ficha_count = (int)$stmt_acciones_ficha->fetchColumn();
}
$hitos_ficha = [
    ['label' => 'Expediente creado', 'done' => $expediente !== null],
    ['label' => 'Fuentes reales documentadas', 'done' => $fuentes_ficha_count > 0],
    ['label' => 'Cargos reales registrados', 'done' => $cargos_ficha_count > 0],
    ['label' => 'Acción marcada completada', 'done' => $acciones_ficha_count > 0],
];
$hitos_ficha_completados = count(array_filter(
    $hitos_ficha,
    static fn(array $hito): bool => $hito['done']
));
$progreso_ficha = (int)round($hitos_ficha_completados / count($hitos_ficha) * 100);

// ── Valores a mostrar en el formulario ────────────────────────
// Prioridad: POST (si falla validación) > BD > defaults
$f = [
    'oferta'      => htmlspecialchars(trim($_POST['oferta']      ?? $expediente['oferta']      ?? 'Rejillas, plataformas y tuberías FRP/PRFV'), ENT_QUOTES),
    'pais'        => htmlspecialchars(trim($_POST['pais']        ?? $expediente['pais']        ?? 'Perú'), ENT_QUOTES),
    'ruta'        => htmlspecialchars(trim($_POST['ruta']        ?? $expediente['ruta']        ?? ''), ENT_QUOTES),
    'objetivo'    => htmlspecialchars(trim($_POST['objetivo']    ?? $expediente['objetivo']    ?? ''), ENT_QUOTES),
    'idiomas'     => htmlspecialchars(trim($_POST['idiomas']     ?? $expediente['idiomas']     ?? 'español, inglés'), ENT_QUOTES),
    'profundidad' => trim($_POST['profundidad'] ?? $expediente['profundidad'] ?? 'estándar'),
];

$modo_actual    = $expediente['modo']    ?? 'desde cero';
$formato_actual = $expediente['formato'] ?? 'PDF';
?>

<!-- ── Encabezado de pantalla ─────────────────────────────── -->
<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">📋</span>
  <div>
    <h1>Ficha del expediente</h1>
    <p>Define el cliente, la oferta y el objetivo comercial de la investigación. <strong>R-09 · R-10</strong></p>
  </div>
</div>

<section class="card">
  <div class="section-heading" style="margin-top:0">
    <div><h2>Oferta industrial FRP / PRFV</h2><p>Productos incluidos en la oferta comercial del expediente; no se afirma que la organización los utilice.</p></div>
  </div>
  <div class="product-grid">
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">▦</span><div><h3>Rejillas industriales FRP</h3><p>Producto incluido en la oferta del proveedor.</p></div></article>
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">▤</span><div><h3>Plataformas industriales FRP</h3><p>Producto incluido en la oferta del proveedor.</p></div></article>
    <article class="product-card"><span class="product-card__icon" aria-hidden="true">◉</span><div><h3>Tuberías industriales PRFV</h3><p>Producto incluido en la oferta del proveedor.</p></div></article>
  </div>
  <div class="route-progress">
    <div class="route-progress__head"><h3>Avance por hitos registrados</h3><span><?= $hitos_ficha_completados ?>/<?= count($hitos_ficha) ?> · <?= $progreso_ficha ?>%</span></div>
    <div class="route-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $progreso_ficha ?>" aria-label="Hitos comerciales registrados"><span style="width:<?= $progreso_ficha ?>%"></span></div>
    <div class="milestone-list">
      <?php foreach ($hitos_ficha as $hito): ?>
        <div class="milestone<?= $hito['done'] ? ' is-done' : '' ?>"><span class="milestone__mark" aria-hidden="true"><?= $hito['done'] ? '✓' : '·' ?></span><span><?= htmlspecialchars($hito['label'], ENT_QUOTES, 'UTF-8') ?></span></div>
      <?php endforeach; ?>
    </div>
    <p class="chart-card__hint" style="margin:.7rem 0 0">Cada hito tiene el mismo peso. El porcentaje no representa una RFQ obtenida ni una venta.</p>
  </div>
</section>

<!-- ── Alerta de resultado ────────────────────────────────── -->
<?php if ($resultado !== null): ?>
<div class="alerta alerta--<?= $resultado['ok'] ? 'ok' : 'error' ?>" role="alert" aria-live="polite">
  <span class="alerta__icono"><?= $resultado['ok'] ? '✅' : '❌' ?></span>
  <span><?= htmlspecialchars($resultado['mensaje']) ?></span>
</div>
<?php endif; ?>
<?php if (isset($errores['formulario'])): ?>
<div class="alerta alerta--error" role="alert">
  <?= htmlspecialchars($errores['formulario']) ?>
</div>
<?php endif; ?>

<!-- ── Tarjeta: información de la organización ─────────────── -->
<?php if ($org): ?>
<div class="card card--accent">
  <div class="card__titulo">
    <span aria-hidden="true">🏢</span> Cliente
    <span class="badge badge--turquesa" style="margin-left:.5rem;">Confirmado por el cliente</span>
  </div>
  <div class="info-org">
    <div class="info-org__item">
      <span class="info-org__label">Razón social</span>
      <span class="info-org__valor info-org__valor--turquesa">
        <?= htmlspecialchars($org['razon_social']) ?>
      </span>
    </div>
    <div class="info-org__item">
      <span class="info-org__label">Nombre comercial</span>
      <span class="info-org__valor"><?= htmlspecialchars($org['nombre_comercial'] ?? '—') ?></span>
    </div>
    <div class="info-org__item">
      <span class="info-org__label">País</span>
      <span class="info-org__valor"><?= htmlspecialchars($expediente['pais'] ?? '—') ?></span>
    </div>
    <div class="info-org__item">
      <span class="info-org__label">Dominio oficial</span>
      <span class="info-org__valor">
        <a href="https://<?= htmlspecialchars($org['dominio_oficial'] ?? '') ?>"
           target="_blank" rel="noopener noreferrer">
          <?= htmlspecialchars($org['dominio_oficial'] ?? '—') ?>
        </a>
      </span>
    </div>
  </div>
</div>
<?php else: ?>
<div class="alerta alerta--error" role="alert">
  <span class="alerta__icono">❌</span>
  <span>No se encontró la organización base. Ejecuta <code>database/seed.sql</code> primero.</span>
</div>
<?php endif; ?>

<!-- ── Resumen del expediente (si ya existe) ──────────────── -->
<?php if ($expediente && ($resultado === null || $resultado['ok'])): ?>
<div class="card">
  <div class="card__titulo">
    <span aria-hidden="true">📄</span> Expediente activo
    <span class="badge badge--ok" style="margin-left:.5rem;">Guardado</span>
  </div>
  <div class="resumen-exp">
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">Oferta</span>
      <span class="resumen-exp__valor resumen-exp__valor--destaque">
        <?= htmlspecialchars($expediente['oferta']) ?>
      </span>
    </div>
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">País</span>
      <span class="resumen-exp__valor"><?= htmlspecialchars($expediente['pais'] ?? '—') ?></span>
    </div>
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">Ruta</span>
      <span class="resumen-exp__valor">
        <span class="badge badge--azul"><?= htmlspecialchars($expediente['ruta'] ?? '—') ?></span>
      </span>
    </div>
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">Profundidad</span>
      <span class="resumen-exp__valor"><?= htmlspecialchars($expediente['profundidad'] ?? '—') ?></span>
    </div>
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">Modo</span>
      <span class="resumen-exp__valor"><?= htmlspecialchars($expediente['modo'] ?? '—') ?></span>
    </div>
    <div class="resumen-exp__item">
      <span class="resumen-exp__label">Formato</span>
      <span class="resumen-exp__valor"><?= htmlspecialchars($expediente['formato'] ?? '—') ?></span>
    </div>
    <div class="resumen-exp__item" style="grid-column: 1 / -1;">
      <span class="resumen-exp__label">Objetivo</span>
      <span class="resumen-exp__valor"><?= htmlspecialchars($expediente['objetivo'] ?? '—') ?></span>
    </div>
  </div>
</div>
<hr class="divider">
<?php endif; ?>

<!-- ── Formulario principal ───────────────────────────────── -->
<div class="card">
  <div class="card__titulo">
    <span aria-hidden="true"><?= $expediente ? '✏️' : '➕' ?></span>
    <?= $expediente ? 'Editar ficha' : 'Crear ficha' ?>
  </div>

  <!-- Aviso R-10 -->
  <?php if (!$expediente): ?>
  <div class="alerta alerta--info" style="margin-bottom:1.25rem;" role="note">
    <span class="alerta__icono">ℹ️</span>
    <span>Solo se permite un expediente por organización (R-10). Los campos modo y formato son fijos por las decisiones del reto.</span>
  </div>
  <?php endif; ?>

  <form id="form-ficha" method="POST" action="?p=ficha" novalidate>
    <input type="hidden" name="accion"     value="guardar_ficha">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

    <div class="form-grid">

      <!-- CLIENTE (solo lectura — siempre Minera Las Bambas) -->
      <div class="form-grupo">
        <label for="campo-cliente">
          Cliente <span class="req" aria-hidden="true">*</span>
        </label>
        <div class="campo-lock" id="campo-cliente" aria-readonly="true">
          <span class="campo-lock__icono" aria-hidden="true">🔒</span>
          <?= htmlspecialchars($org['razon_social'] ?? 'Minera Las Bambas S.A.') ?>
        </div>
        <span class="campo-hint">Fijo para este PMV (organización id=1)</span>
      </div>

      <!-- PAÍS -->
      <div class="form-grupo">
        <label for="pais">
          País <span class="req" aria-hidden="true">*</span>
        </label>
        <input type="text" id="pais" name="pais"
               value="<?= $f['pais'] ?>"
               maxlength="100"
               class="<?= isset($errores['pais']) ? 'input-error' : '' ?>"
               aria-describedby="pais-error"
               autocomplete="off">
        <span id="pais-error" class="error-msg<?= isset($errores['pais']) ? ' visible' : '' ?>">
          <?= htmlspecialchars($errores['pais'] ?? 'Escribe el país.') ?>
        </span>
      </div>

      <!-- OFERTA -->
      <div class="form-grupo form-col-full">
        <label for="oferta">
          Oferta / producto <span class="req" aria-hidden="true">*</span>
        </label>
        <input type="text" id="oferta" name="oferta"
               value="<?= $f['oferta'] ?>"
               maxlength="200"
               placeholder="Ej. Rejillas, plataformas y tuberías FRP/PRFV"
               class="<?= isset($errores['oferta']) ? 'input-error' : '' ?>"
               aria-describedby="oferta-error">
        <span id="oferta-error" class="error-msg<?= isset($errores['oferta']) ? ' visible' : '' ?>">
          <?= htmlspecialchars($errores['oferta'] ?? 'La oferta es obligatoria.') ?>
        </span>
      </div>

      <!-- OBJETIVO -->
      <div class="form-grupo form-col-full">
        <label for="objetivo">
          Objetivo comercial <span class="req" aria-hidden="true">*</span>
        </label>
        <textarea id="objetivo" name="objetivo"
                  rows="3"
                  maxlength="1000"
                  placeholder="Describe el objetivo de la investigación comercial…"
                  class="<?= isset($errores['objetivo']) ? 'input-error' : '' ?>"
                  aria-describedby="objetivo-error"><?= $f['objetivo'] ?></textarea>
        <span id="objetivo-error" class="error-msg<?= isset($errores['objetivo']) ? ' visible' : '' ?>">
          <?= htmlspecialchars($errores['objetivo'] ?? 'El objetivo es obligatorio.') ?>
        </span>
      </div>

      <!-- RUTA (chips R00 / R01) -->
      <div class="form-grupo">
        <label>Ruta de investigación</label>
        <div class="chip-group" role="radiogroup" aria-label="Ruta">
          <?php foreach (['R00', 'R01', 'R00 → R01'] as $op): ?>
          <input type="radio" name="ruta" id="ruta-<?= str_replace([' ', '→'], ['-','a'], $op) ?>"
                 value="<?= $op ?>"
                 <?= ($f['ruta'] === $op || ($f['ruta'] === '' && $op === 'R01')) ? 'checked' : '' ?>>
          <label for="ruta-<?= str_replace([' ', '→'], ['-','a'], $op) ?>"><?= $op ?></label>
          <?php endforeach; ?>
        </div>
        <span class="campo-hint">R00 = identificar cargo; R01 = avanzar hacia RFQ</span>
      </div>

      <!-- PROFUNDIDAD (chips) -->
      <div class="form-grupo">
        <label>Profundidad de investigación</label>
        <div class="chip-group" role="radiogroup" aria-label="Profundidad">
          <?php foreach (['estándar', 'básica', 'exploratoria'] as $op): ?>
          <input type="radio" name="profundidad"
                 id="prof-<?= $op ?>"
                 value="<?= $op ?>"
                 <?= $f['profundidad'] === $op ? 'checked' : '' ?>>
          <label for="prof-<?= $op ?>"><?= ucfirst($op) ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- IDIOMAS -->
      <div class="form-grupo">
        <label for="idiomas">Idiomas de búsqueda</label>
        <input type="text" id="idiomas" name="idiomas"
               value="<?= $f['idiomas'] ?>"
               maxlength="100"
               placeholder="español, inglés">
        <span class="campo-hint">Las consultas bilingües están previstas pero no ejecutadas aún.</span>
      </div>

      <!-- MODO (solo lectura — R-10) -->
      <div class="form-grupo">
        <label>Modo</label>
        <div class="campo-lock" aria-readonly="true">
          <span class="campo-lock__icono" aria-hidden="true">🔒</span>
          <?= htmlspecialchars($modo_actual) ?>
        </div>
        <span class="campo-hint">Fijo: "desde cero" por decisión del reto (R-10)</span>
      </div>

      <!-- REPORTE (solo lectura — R-10) -->
      <div class="form-grupo">
        <label>Reporte</label>
        <div class="campo-lock" aria-readonly="true">
          <span class="campo-lock__icono" aria-hidden="true">🔒</span>
          <?= htmlspecialchars($formato_actual) ?>
        </div>
        <span class="campo-hint">Fijo: PDF por decisión del reto (R-10)</span>
      </div>

    </div><!-- /form-grid -->

    <hr class="divider">

    <div class="btn-row">
      <button type="submit" class="btn btn--turquesa" id="btn-guardar">
        <span aria-hidden="true"><?= $expediente ? '💾' : '➕' ?></span>
        <?= $expediente ? 'Guardar cambios' : 'Crear expediente' ?>
      </button>
      <?php if ($expediente): ?>
      <a href="?p=evidencias" class="btn btn--outline btn--sm">
        <span aria-hidden="true">➡️</span> Ir a Evidencias
      </a>
      <?php endif; ?>
      <span class="campo-hint" style="margin-left:auto;">
        <span style="color:var(--turquesa-d);">*</span> Campo obligatorio
      </span>
    </div>

  </form>
</div><!-- /card -->

<script>
/* ── Validación cliente (JavaScript) ─────────────────────── */
(function () {
  'use strict';

  // Campos a validar: [id-input, id-span-error, mensaje]
  var reglas = [
    ['oferta',   'oferta-error',   'La oferta es obligatoria.'],
    ['pais',     'pais-error',     'El país es obligatorio.'],
    ['objetivo', 'objetivo-error', 'El objetivo es obligatorio.'],
  ];

  var form = document.getElementById('form-ficha');
  if (!form) return;

  /* Validar un campo individual */
  function validarCampo(id, errorId, mensaje) {
    var input = document.getElementById(id);
    var span  = document.getElementById(errorId);
    if (!input || !span) return true;

    var vacio = input.value.trim() === '';
    input.classList.toggle('input-error', vacio);
    span.classList.toggle('visible', vacio);
    if (vacio) span.textContent = mensaje;
    return !vacio;
  }

  /* Limpiar error al escribir */
  reglas.forEach(function (r) {
    var input = document.getElementById(r[0]);
    if (!input) return;
    input.addEventListener('input', function () {
      validarCampo(r[0], r[1], r[2]);
    });
  });

  /* Validar antes de enviar */
  form.addEventListener('submit', function (e) {
    var valido = true;
    reglas.forEach(function (r) {
      if (!validarCampo(r[0], r[1], r[2])) valido = false;
    });
    if (!valido) {
      e.preventDefault();
      /* Foco al primer campo con error */
      var primero = form.querySelector('.input-error');
      if (primero) primero.focus();
    }
  });

})();
</script>