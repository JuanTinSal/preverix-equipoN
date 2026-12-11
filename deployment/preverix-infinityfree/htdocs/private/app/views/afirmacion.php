<?php
/**
 * P4: registro y corrección versionada de afirmaciones.
 */

require_once __DIR__ . '/../src/afirmacion.php';

$modo = $_POST['modo'] ?? $_GET['modo'] ?? 'nueva';
$modo = $modo === 'corregir' ? 'corregir' : 'nueva';
$af_id = (int)($_POST['af_id'] ?? $_GET['af_id'] ?? 0);
$correccion = $modo === 'corregir' && $af_id > 0
    ? cargar_afirmacion_p4($pdo, $af_id)
    : false;
$mensaje = '';
$tipo_mensaje = 'info';
$resultado = null;

$sujeto_get = '';
$tipo_get = $_GET['tipo'] ?? '';
$id_get = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (in_array($tipo_get, AFIRMACION_P4_TIPOS, true) && $id_get !== false && $id_get > 0) {
    $sujeto_get = $tipo_get . ':' . $id_get;
}

$form = [
    'sujeto' => $correccion
        ? $correccion['sujeto_tipo'] . ':' . $correccion['sujeto_id']
        : ($_POST['sujeto'] ?? $sujeto_get),
    'atributo' => $_POST['atributo'] ?? ($correccion['atributo'] ?? ''),
    'valor' => $_POST['valor'] ?? ($correccion['valor'] ?? ''),
    'texto_literal' => $_POST['texto_literal'] ?? ($correccion['texto_literal'] ?? ''),
    'fuente_id' => $_POST['fuente_id'] ?? ($correccion['fuente_id'] ?? ''),
    'evidencia' => $_POST['evidencia'] ?? ($correccion['evidencia'] ?? 'Pendiente'),
    'vigencia' => $_POST['vigencia'] ?? ($correccion['vigencia'] ?? 'Pendiente'),
];

if ($modo === 'corregir' && !$correccion) {
    $mensaje = 'No se encontró la afirmación que quieres corregir.';
    $tipo_mensaje = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_afirmacion'])) {
    try {
        $csrf_sesion = $_SESSION['afirmacion_csrf'] ?? '';
        $csrf_formulario = $_POST['csrf_token'] ?? '';
        if (!is_string($csrf_sesion) || $csrf_sesion === ''
            || !is_string($csrf_formulario)
            || !hash_equals($csrf_sesion, $csrf_formulario)) {
            throw new InvalidArgumentException('La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.');
        }
        $resultado = guardar_afirmacion_p4($pdo, $_POST);
        $tipo_mensaje = 'ok';
        $mensaje = $resultado['corregida']
            ? 'Se creó la versión ' . $resultado['version'] . '. El valor anterior se conservó como histórico.'
            : 'Afirmación registrada como versión 1.';
        if ($resultado['vigencia_forzada']) {
            $mensaje .= ' La fuente no tiene fecha del dato; la vigencia quedó como Pendiente (INV-4).';
        }

        $modo = 'nueva';
        $correccion = false;
        $af_id = 0;
        $form['sujeto'] = $_POST['sujeto'] ?? $form['sujeto'];
        $form['atributo'] = '';
        $form['valor'] = '';
        $form['texto_literal'] = '';
        $form['fuente_id'] = '';
        $form['evidencia'] = 'Pendiente';
        $form['vigencia'] = 'Pendiente';
    } catch (InvalidArgumentException $e) {
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'error';
    } catch (RuntimeException $e) {
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'error';
    }
}

$opciones = listar_opciones_afirmacion($pdo);
$sujetos = [];
foreach ($opciones['organizaciones'] as $fila) {
    $sujetos[] = [
        'value' => 'organizacion:' . $fila['id'],
        'label' => 'Organización · ' . $fila['nombre'],
    ];
}
foreach ($opciones['cargos'] as $fila) {
    $simulada = (bool)$fila['simulado'];
    $sujetos[] = [
        'value' => 'cargo:' . $fila['id'],
        'label' => 'Cargo · ' . $fila['nombre'] . ($simulada ? ' · Simulado' : ''),
    ];
}
foreach ($opciones['personas'] as $fila) {
    $sujetos[] = [
        'value' => 'persona:' . $fila['id'],
        'label' => 'Persona · ' . $fila['identificador'] . ' · ' . $fila['nombre']
            . ((bool)$fila['simulada'] ? ' · Simulado' : ''),
    ];
}

$sujeto_valido = false;
foreach ($sujetos as $opcion_sujeto) {
    if ($opcion_sujeto['value'] === $form['sujeto']) {
        $sujeto_valido = true;
        break;
    }
}
if (!$sujeto_valido && !$correccion) {
    $form['sujeto'] = '';
}

$sujeto_etiqueta = $form['sujeto'];
foreach ($sujetos as $opcion_sujeto) {
    if ($opcion_sujeto['value'] === $form['sujeto']) {
        $sujeto_etiqueta = $opcion_sujeto['label'];
        break;
    }
}

$detalle_url = '';
if (preg_match('/^(organizacion|cargo|persona):([1-9][0-9]*)$/D', $form['sujeto'], $partes)
    && $partes[1] !== 'organizacion') {
    $detalle_url = '?p=detalle&tipo=' . $partes[1] . '&id=' . (int)$partes[2];
}
?>

<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">📝</span>
  <div>
    <h1><?= $modo === 'corregir' && $correccion ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>
    <p>P4 · Cada afirmación requiere fuente; las correcciones conservan el historial.</p>
  </div>
</div>

<div class="alerta alerta--info" role="note">
  <span class="alerta__icono">ℹ️</span>
  <span><strong>V1:</strong> no se guarda ninguna afirmación sin fuente válida.
  <strong>V4:</strong> si la fuente no publica fecha del dato, la vigencia se guarda como Pendiente,
  aunque se seleccione Vigente.</span>
</div>

<?php if ($mensaje !== ''): ?>
<div class="alerta alerta--<?= htmlspecialchars($tipo_mensaje) ?>" role="<?= $tipo_mensaje === 'error' ? 'alert' : 'status' ?>">
  <span class="alerta__icono"><?= $tipo_mensaje === 'error' ? '⚠️' : '✓' ?></span>
  <span><?= htmlspecialchars($mensaje) ?></span>
</div>
<?php endif; ?>

<?php if ($modo === 'corregir' && $correccion): ?>
<div class="card">
  <div class="card__titulo">Versión anterior · v<?= (int)$correccion['version'] ?></div>
  <p><strong><?= htmlspecialchars($correccion['atributo']) ?>:</strong>
     <?= htmlspecialchars($correccion['valor']) ?></p>
  <p class="texto-sutil">El valor se conserva; al guardar se marcará esta versión como histórica.</p>
</div>
<?php endif; ?>

<?php if ($modo !== 'corregir' || $correccion): ?>
<div class="card card--accent">
  <form method="POST" action="?p=afirmacion" class="form-grid">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['afirmacion_csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="modo" value="<?= htmlspecialchars($modo) ?>">
    <?php if ($modo === 'corregir'): ?>
    <input type="hidden" name="af_id" value="<?= (int)$correccion['id'] ?>">
    <input type="hidden" name="sujeto" value="<?= htmlspecialchars($form['sujeto']) ?>">
    <?php endif; ?>

    <div class="form-grupo">
      <label for="p4-sujeto">Sujeto</label>
      <?php if ($modo === 'corregir'): ?>
      <input type="text" id="p4-sujeto" value="<?= htmlspecialchars($sujeto_etiqueta) ?>" readonly>
      <?php else: ?>
      <select id="p4-sujeto" name="sujeto" required>
        <option value="">Selecciona organización, cargo o persona</option>
        <?php foreach ($sujetos as $sujeto): ?>
        <option value="<?= htmlspecialchars($sujeto['value']) ?>"
                <?= $form['sujeto'] === $sujeto['value'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($sujeto['label']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
    </div>

    <div class="form-grupo">
      <label for="p4-atributo">Atributo</label>
      <input type="text" id="p4-atributo" name="atributo" maxlength="100" required
             value="<?= htmlspecialchars($form['atributo']) ?>"
             <?= $modo === 'corregir' ? 'readonly' : '' ?>>
    </div>

    <div class="form-grupo form-col-full">
      <label for="p4-valor">Valor</label>
      <textarea id="p4-valor" name="valor" required><?= htmlspecialchars($form['valor']) ?></textarea>
    </div>

    <div class="form-grupo form-col-full">
      <label for="p4-cita">Cita literal de la fuente</label>
      <textarea id="p4-cita" name="texto_literal" required><?= htmlspecialchars($form['texto_literal']) ?></textarea>
    </div>

    <div class="form-grupo">
      <label for="p4-fuente">Fuente <span class="req" aria-hidden="true">*</span></label>
      <select id="p4-fuente" name="fuente_id">
        <option value="">Selecciona una fuente</option>
        <?php foreach ($opciones['fuentes'] as $fuente): ?>
        <option value="<?= (int)$fuente['id'] ?>"
                <?= (string)$form['fuente_id'] === (string)$fuente['id'] ? 'selected' : '' ?>>
          #<?= (int)$fuente['id'] ?> · <?= htmlspecialchars($fuente['autor'] ?: 'Sin autor') ?>
          · <?= htmlspecialchars($fuente['tipo']) ?>
          · <?= (bool)$fuente['simulada'] ? 'Simulada' : 'No simulada' ?>
          · Consulta: <?= htmlspecialchars($fuente['fecha_consulta']) ?>
          · Fecha del dato: <?= htmlspecialchars($fuente['fecha_dato'] ?: 'No publicada') ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-grupo">
      <label for="p4-evidencia">Estado de evidencia</label>
      <select id="p4-evidencia" name="evidencia" required>
        <?php foreach (AFIRMACION_P4_EVIDENCIAS as $evidencia): ?>
        <option value="<?= htmlspecialchars($evidencia) ?>"
                <?= $form['evidencia'] === $evidencia ? 'selected' : '' ?>>
          <?= htmlspecialchars($evidencia) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-grupo">
      <label for="p4-vigencia">Vigencia</label>
      <select id="p4-vigencia" name="vigencia" required>
        <?php foreach (AFIRMACION_P4_VIGENCIAS as $vigencia): ?>
        <option value="<?= htmlspecialchars($vigencia) ?>"
                <?= $form['vigencia'] === $vigencia ? 'selected' : '' ?>>
          <?= htmlspecialchars($vigencia) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <small class="campo-hint">Sin fecha del dato, el servidor fija este estado en Pendiente (INV-4).</small>
    </div>

    <div class="btn-row form-col-full">
      <button type="submit" name="guardar_afirmacion" value="1" class="btn btn--turquesa">
        <?= $modo === 'corregir' ? 'Guardar nueva versión' : 'Registrar afirmación' ?>
      </button>
      <?php if ($detalle_url !== ''): ?>
      <a href="<?= htmlspecialchars($detalle_url) ?>" class="btn btn--outline">Volver al detalle</a>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php endif; ?>
