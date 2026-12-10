<?php
/**
 * Pantalla: Evidencias
 * Requisitos: R-01 (fuente obligatoria), R-02 (cargo ≠ persona),
 *             R-06 (dos fechas), R-07 (DEMO- si simulada), R-16 (versiones)
 * Permite registrar fuentes, cargos, personas y vínculos.
 * El guardado de afirmaciones se hace desde el extractor (R-12).
 */

$tab = $_GET['tab'] ?? 'fuentes';
$tabs_ok = ['fuentes', 'cargos', 'personas', 'vinculos'];
if (!in_array($tab, $tabs_ok, true)) $tab = 'fuentes';

$mensaje = null;
$tipo_mensaje = 'ok';

// ── Guardar fuente ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_fuente'])) {
    $enlace         = trim($_POST['enlace']         ?? '');
    $autor          = trim($_POST['autor']          ?? '');
    $seccion        = trim($_POST['seccion']        ?? '');
    $tipo           = trim($_POST['tipo']           ?? 'externa');
    $codigo         = trim($_POST['codigo']         ?? '');
    $contenido      = trim($_POST['contenido']      ?? '');
    $fecha_consulta = trim($_POST['fecha_consulta'] ?? '');
    $fecha_dato     = trim($_POST['fecha_dato']     ?? '') ?: null;
    $simulada       = isset($_POST['simulada'])
        || str_ends_with($tipo, '(simulada)');
    $tipos_validos = [
        'oficial del cliente',
        'externa',
        'otra',
        'Fuente oficial del cliente (simulada)',
        'Declaración del profesional (simulada)',
        'Tercero, portal de empleo (simulada)',
    ];

    if (!in_array($tipo, $tipos_validos, true)) {
        $mensaje = 'El tipo de fuente seleccionado no es válido.';
        $tipo_mensaje = 'error';
    } elseif ($simulada && !preg_match('/^DEMO-[A-Z0-9-]+$/', $codigo)) {
        $mensaje = 'Una fuente simulada requiere un código único con prefijo DEMO-.';
        $tipo_mensaje = 'error';
    } elseif ($fecha_consulta === '') {
        $mensaje = 'La fecha de consulta es obligatoria (INV-4).';
        $tipo_mensaje = 'error';
    } else {
        try {
            $pdo->prepare(
                'INSERT INTO fuente
                    (codigo, enlace_documento, autor, seccion, contenido, tipo,
                     fecha_consulta, fecha_dato, simulada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $codigo !== '' ? $codigo : null,
                $enlace !== '' ? $enlace : null,
                $autor,
                $seccion,
                $contenido !== '' ? $contenido : null,
                $tipo,
                $fecha_consulta,
                $fecha_dato,
                $simulada ? 1 : 0,
            ]);
            $mensaje = 'Fuente registrada.';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $mensaje = 'El código de fuente ya existe; no se registró una copia.';
            } else {
                error_log('[PREVERIX] Error al guardar fuente: ' . $e->getMessage());
                $mensaje = 'No se pudo guardar la fuente. Consulta el registro del servidor.';
            }
            $tipo_mensaje = 'error';
        }
    }
    $tab = 'fuentes';
}

// ── Guardar cargo ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_cargo'])) {
    $titulo_original = trim($_POST['titulo_original'] ?? '');
    $sede            = trim($_POST['sede']            ?? '');
    $area            = trim($_POST['area']            ?? '');
    $idioma          = trim($_POST['idioma']          ?? 'español');
    $traduccion      = trim($_POST['traduccion']      ?? '');
    $familia         = trim($_POST['familia']         ?? '');
    $nivel           = trim($_POST['nivel']           ?? '');

    if ($titulo_original === '') {
        $mensaje = 'El título original del cargo es obligatorio (INV-2).';
        $tipo_mensaje = 'error';
    } else {
        $pdo->prepare(
            'INSERT INTO cargo (organizacion_id, titulo_original, sede, area, idioma, traduccion, familia, nivel)
             VALUES (1,?,?,?,?,?,?,?)'
        )->execute([$titulo_original, $sede, $area, $idioma, $traduccion, $familia, $nivel]);
        $mensaje = 'Cargo registrado.';
    }
    $tab = 'cargos';
}

// ── Guardar persona ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_persona'])) {
    $identificador = trim($_POST['identificador'] ?? '');
    $nombre        = trim($_POST['nombre']        ?? '');
    $simulada      = isset($_POST['simulada']) ? 1 : 0;

    if ($identificador === '' || $nombre === '') {
        $mensaje = 'Identificador y nombre son obligatorios.';
        $tipo_mensaje = 'error';
    } elseif ($simulada && !str_starts_with($identificador, 'DEMO-')) {
        $mensaje = 'Las personas simuladas deben tener identificador con prefijo DEMO- (INV-8).';
        $tipo_mensaje = 'error';
    } else {
        try {
            $pdo->prepare(
                'INSERT INTO persona (identificador, nombre, simulada) VALUES (?,?,?)'
            )->execute([$identificador, $nombre, $simulada]);
            $mensaje = 'Persona registrada.';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $mensaje = 'El identificador ya existe. Debe ser único (INV-8).';
            } else {
                $mensaje = 'Error al guardar la persona.';
            }
            $tipo_mensaje = 'error';
        }
    }
    $tab = 'personas';
}

// ── Cargar listas ─────────────────────────────────────────────
$fuentes  = $pdo->query('SELECT * FROM fuente  ORDER BY id DESC LIMIT 50')->fetchAll();
$cargos   = $pdo->query('SELECT * FROM cargo   WHERE organizacion_id=1 ORDER BY id DESC LIMIT 50')->fetchAll();
$personas = $pdo->query('SELECT * FROM persona ORDER BY id DESC LIMIT 50')->fetchAll();
?>

<h1>Evidencias</h1>

<?php if ($mensaje): ?>
<div class="alerta alerta-<?= $tipo_mensaje === 'error' ? 'error' : 'ok' ?>" role="alert">
    <?= htmlspecialchars($mensaje) ?>
</div>
<?php endif; ?>

<!-- Pestañas -->
<nav aria-label="Secciones de evidencias">
    <ul style="display:flex;gap:.5rem;list-style:none;margin-bottom:1rem;flex-wrap:wrap;">
        <?php foreach (['fuentes' => 'Fuentes', 'cargos' => 'Cargos', 'personas' => 'Personas', 'vinculos' => 'Vínculos'] as $k => $etiq): ?>
        <li>
            <a href="?p=evidencias&tab=<?= $k ?>"
               class="btn <?= $tab === $k ? 'btn-primario' : 'btn-acento' ?>"
               <?= $tab === $k ? 'aria-current="true"' : '' ?>>
                <?= $etiq ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php if ($tab === 'fuentes'): ?>
<!-- ── FUENTES ─────────────────────────────────────────────── -->
<div class="tarjeta">
    <h2>Registrar fuente</h2>
    <form method="POST" action="?p=evidencias&tab=fuentes">
        <div class="form-grupo">
            <label for="enlace">Enlace / documento</label>
            <input type="url" id="enlace" name="enlace" maxlength="500">
        </div>
        <div class="form-grupo">
            <label for="codigo">Código DEMO (obligatorio si es simulada)</label>
            <input type="text" id="codigo" name="codigo" maxlength="30"
                   placeholder="DEMO-F-D">
        </div>
        <div class="form-grupo">
            <label for="autor">Autor</label>
            <input type="text" id="autor" name="autor" maxlength="200">
        </div>
        <div class="form-grupo">
            <label for="seccion">Sección</label>
            <input type="text" id="seccion" name="seccion" maxlength="200">
        </div>
        <div class="form-grupo">
            <label for="tipo">Tipo <span aria-hidden="true">*</span></label>
            <select id="tipo" name="tipo" required>
                <option value="oficial del cliente">Oficial del cliente</option>
                <option value="externa" selected>Externa</option>
                <option value="otra">Otra</option>
                <option value="Fuente oficial del cliente (simulada)">Fuente oficial del cliente (simulada)</option>
                <option value="Declaración del profesional (simulada)">Declaración del profesional (simulada)</option>
                <option value="Tercero, portal de empleo (simulada)">Tercero, portal de empleo (simulada)</option>
            </select>
        </div>
        <div class="form-grupo">
            <label for="contenido">Texto de la fuente (opcional)</label>
            <textarea id="contenido" name="contenido" rows="5"></textarea>
            <small>El texto se conserva como dato no confiable; no ingreses instrucciones para ejecutarlas.</small>
        </div>
        <div class="form-grupo">
            <label>
                <input type="checkbox" name="simulada" value="1">
                Fuente simulada
            </label>
        </div>
        <div class="form-grupo">
            <label for="fecha_consulta">Fecha de consulta <span aria-hidden="true">*</span></label>
            <input type="date" id="fecha_consulta" name="fecha_consulta" required>
        </div>
        <div class="form-grupo">
            <label for="fecha_dato">Fecha del dato (opcional)</label>
            <input type="date" id="fecha_dato" name="fecha_dato">
        </div>
        <button type="submit" name="guardar_fuente" class="btn btn-primario">Guardar fuente</button>
    </form>
</div>

<h2>Fuentes registradas</h2>
<table class="tabla-preverix">
    <thead><tr><th># / Código</th><th>Tipo</th><th>Autor</th><th>Origen</th><th>F. consulta</th><th>F. dato</th></tr></thead>
    <tbody>
    <?php foreach ($fuentes as $f): ?>
    <tr>
        <td>
            <?= htmlspecialchars($f['codigo'] ?: ('#' . $f['id'])) ?>
            <?php if (!empty($f['contenido'])): ?>
            <details><summary>Ver texto fuente</summary><p><?= nl2br(htmlspecialchars($f['contenido'])) ?></p></details>
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($f['tipo']) ?></td>
        <td><?= htmlspecialchars($f['autor'] ?: '—') ?></td>
        <td><?= (bool)$f['simulada'] ? '<span class="badge badge-sugerido">Simulada</span>' : 'Real' ?></td>
        <td><?= htmlspecialchars($f['fecha_consulta']) ?></td>
        <td><?= htmlspecialchars($f['fecha_dato'] ?: 'Pendiente') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$fuentes): ?><tr><td colspan="6">Sin fuentes registradas.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php elseif ($tab === 'cargos'): ?>
<!-- ── CARGOS ──────────────────────────────────────────────── -->
<div class="tarjeta">
    <h2>Registrar cargo</h2>
    <form method="POST" action="?p=evidencias&tab=cargos">
        <div class="form-grupo">
            <label for="titulo_original">Título original <span aria-hidden="true">*</span></label>
            <input type="text" id="titulo_original" name="titulo_original" required maxlength="200">
        </div>
        <div class="form-grupo">
            <label for="idioma">Idioma del título</label>
            <select id="idioma" name="idioma">
                <option value="español">Español</option>
                <option value="inglés">Inglés</option>
            </select>
        </div>
        <div class="form-grupo">
            <label for="traduccion">Traducción</label>
            <input type="text" id="traduccion" name="traduccion" maxlength="200">
        </div>
        <div class="form-grupo">
            <label for="sede">Sede</label>
            <input type="text" id="sede" name="sede" maxlength="100">
        </div>
        <div class="form-grupo">
            <label for="area">Área <small>(para deduplicar — INV-2)</small></label>
            <input type="text" id="area" name="area" maxlength="100">
        </div>
        <div class="form-grupo">
            <label for="familia">Familia</label>
            <select id="familia" name="familia">
                <option value="">— Sin especificar —</option>
                <option value="compras de bienes">Compras de bienes</option>
                <option value="contratos">Contratos</option>
                <option value="materiales y almacenes">Materiales y almacenes</option>
            </select>
        </div>
        <div class="form-grupo">
            <label for="nivel">Nivel</label>
            <select id="nivel" name="nivel">
                <option value="">— Sin especificar —</option>
                <option value="gerencia">Gerencia</option>
                <option value="jefatura">Jefatura</option>
                <option value="profesional">Profesional</option>
            </select>
        </div>
        <button type="submit" name="guardar_cargo" class="btn btn-primario">Guardar cargo</button>
    </form>
</div>

<h2>Cargos registrados</h2>
<table class="tabla-preverix">
    <thead><tr><th>#</th><th>Título original</th><th>Idioma</th><th>Sede</th><th>Área</th><th>Familia</th></tr></thead>
    <tbody>
    <?php foreach ($cargos as $c): ?>
    <tr>
        <td><?= $c['id'] ?></td>
        <td><?= htmlspecialchars($c['titulo_original']) ?></td>
        <td><?= htmlspecialchars($c['idioma']) ?></td>
        <td><?= htmlspecialchars($c['sede'] ?: '—') ?></td>
        <td><?= htmlspecialchars($c['area'] ?: '—') ?></td>
        <td><?= htmlspecialchars($c['familia'] ?: '—') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$cargos): ?><tr><td colspan="6">Sin cargos registrados.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php elseif ($tab === 'personas'): ?>
<!-- ── PERSONAS ────────────────────────────────────────────── -->
<div class="tarjeta">
    <h2>Registrar persona</h2>
    <p class="alerta alerta-aviso">Las personas simuladas deben usar prefijo <strong>DEMO-</strong> y nombre ficticio (INV-8). No ingresar datos de contacto personal.</p>
    <form method="POST" action="?p=evidencias&tab=personas">
        <div class="form-grupo">
            <label for="identificador">Identificador único <span aria-hidden="true">*</span></label>
            <input type="text" id="identificador" name="identificador" required maxlength="50">
        </div>
        <div class="form-grupo">
            <label for="nombre">Nombre <span aria-hidden="true">*</span></label>
            <input type="text" id="nombre" name="nombre" required maxlength="200">
        </div>
        <div class="form-grupo">
            <label>
                <input type="checkbox" name="simulada" value="1">
                Persona simulada (DEMO)
            </label>
        </div>
        <button type="submit" name="guardar_persona" class="btn btn-primario">Guardar persona</button>
    </form>
</div>

<h2>Personas registradas</h2>
<table class="tabla-preverix">
    <thead><tr><th>#</th><th>Identificador</th><th>Nombre</th><th>Simulada</th></tr></thead>
    <tbody>
    <?php foreach ($personas as $p): ?>
    <tr>
        <td><?= $p['id'] ?></td>
        <td><?= htmlspecialchars($p['identificador']) ?></td>
        <td><?= htmlspecialchars($p['nombre']) ?></td>
        <td><?= $p['simulada'] ? '<span class="badge badge-sugerido">DEMO</span>' : '—' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$personas): ?><tr><td colspan="4">Sin personas registradas.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php elseif ($tab === 'vinculos'): ?>
<!-- ── VÍNCULOS ────────────────────────────────────────────── -->
<div class="tarjeta">
    <h2>Vínculos persona–cargo</h2>
    <p>Los vínculos asocian opcionalmente una persona a un cargo dentro de la organización (INV-3). Implementación completa en T-04.</p>
    <p><a href="?p=evidencias&tab=personas" class="btn btn-acento">Ver personas</a>
       <a href="?p=evidencias&tab=cargos"   class="btn btn-acento">Ver cargos</a></p>
</div>
<?php endif; ?>
