<?php
/**
 * Pantalla: Ficha
 * Requisitos: R-09 (crear expediente), R-10 (único por organización)
 * El formulario crea o edita el expediente de la organización Las Bambas.
 * Si ya existe un expediente, bloquea la creación de un segundo (R-10).
 */

require_once __DIR__ . '/../config/db.php';

$mensaje = null;
$tipo_mensaje = 'ok';

// Cargar organización base (semilla: id=1 Las Bambas)
$stmt = $pdo->query('SELECT * FROM organizacion WHERE id = 1');
$org  = $stmt->fetch();

// Cargar expediente existente
$stmt_exp = $pdo->prepare('SELECT * FROM expediente WHERE organizacion_id = ?');
$stmt_exp->execute([1]);
$expediente = $stmt_exp->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oferta      = trim($_POST['oferta']      ?? '');
    $ruta        = trim($_POST['ruta']        ?? '');
    $objetivo    = trim($_POST['objetivo']    ?? '');
    $idiomas     = trim($_POST['idiomas']     ?? '');
    $profundidad = trim($_POST['profundidad'] ?? '');

    // Validar campos obligatorios (R-09)
    if ($oferta === '' || $objetivo === '') {
        $mensaje = 'Los campos Oferta y Objetivo son obligatorios.';
        $tipo_mensaje = 'error';
    } elseif ($expediente && empty($_POST['editar'])) {
        // R-10: bloquear segundo expediente
        $mensaje = 'Ya existe un expediente para esta organización. Solo se permite uno (R-10).';
        $tipo_mensaje = 'error';
    } else {
        if ($expediente) {
            // Actualizar
            $sql = 'UPDATE expediente SET oferta=?, ruta=?, objetivo=?, idiomas=?, profundidad=?
                    WHERE organizacion_id=1';
            $pdo->prepare($sql)->execute([$oferta, $ruta, $objetivo, $idiomas, $profundidad]);
            $mensaje = 'Expediente actualizado correctamente.';
        } else {
            // Crear
            $sql = 'INSERT INTO expediente (organizacion_id, oferta, ruta, objetivo, idiomas, profundidad, modo, formato)
                    VALUES (1, ?, ?, ?, ?, ?, \'manual con asistencia IA\', \'PDF\')';
            $pdo->prepare($sql)->execute([$oferta, $ruta, $objetivo, $idiomas, $profundidad]);
            $mensaje = 'Expediente creado correctamente.';
        }
        // Recargar
        $stmt_exp->execute([1]);
        $expediente = $stmt_exp->fetch();
    }
}
?>

<h1>Ficha del cliente</h1>

<?php if ($org): ?>
<div class="tarjeta">
    <strong>Organización:</strong> <?= htmlspecialchars($org['razon_social']) ?>
    &nbsp;·&nbsp;
    <em><?= htmlspecialchars($org['nombre_comercial']) ?></em>
    &nbsp;·&nbsp;
    Dominio oficial: <code><?= htmlspecialchars($org['dominio_oficial']) ?></code>
</div>
<?php endif; ?>

<?php if ($mensaje): ?>
<div class="alerta alerta-<?= $tipo_mensaje === 'error' ? 'error' : 'ok' ?>" role="alert">
    <?= htmlspecialchars($mensaje) ?>
</div>
<?php endif; ?>

<form method="POST" action="?p=ficha" novalidate>
    <?php if ($expediente): ?>
        <input type="hidden" name="editar" value="1">
    <?php endif; ?>

    <div class="form-grupo">
        <label for="oferta">Oferta / producto <span aria-hidden="true">*</span></label>
        <input type="text" id="oferta" name="oferta" required maxlength="200"
               value="<?= htmlspecialchars($expediente['oferta'] ?? '') ?>">
    </div>

    <div class="form-grupo">
        <label for="ruta">Ruta (ej. R01)</label>
        <input type="text" id="ruta" name="ruta" maxlength="100"
               value="<?= htmlspecialchars($expediente['ruta'] ?? 'R01') ?>">
    </div>

    <div class="form-grupo">
        <label for="objetivo">Objetivo de la investigación <span aria-hidden="true">*</span></label>
        <textarea id="objetivo" name="objetivo" rows="3" required><?= htmlspecialchars($expediente['objetivo'] ?? '') ?></textarea>
    </div>

    <div class="form-grupo">
        <label for="idiomas">Idiomas de búsqueda</label>
        <input type="text" id="idiomas" name="idiomas" maxlength="100"
               value="<?= htmlspecialchars($expediente['idiomas'] ?? 'español, inglés') ?>">
    </div>

    <div class="form-grupo">
        <label for="profundidad">Profundidad</label>
        <select id="profundidad" name="profundidad">
            <?php foreach (['completa','básica','exploratoria'] as $opcion): ?>
            <option value="<?= $opcion ?>" <?= ($expediente['profundidad'] ?? 'completa') === $opcion ? 'selected' : '' ?>>
                <?= ucfirst($opcion) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn btn-primario">
        <?= $expediente ? 'Actualizar ficha' : 'Crear ficha' ?>
    </button>
</form>
