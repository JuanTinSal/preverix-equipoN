<?php
/**
 * Pantalla: Directorio
 * Requisitos: R-03 (declarar vacío sin afirmar inexistencia),
 *             R-04 (Confirmado por el cliente solo con fuente oficial),
 *             R-11 (título original + idioma + traducción)
 * INV-2: deduplicar por cargo, sede y área; sin fusión automática.
 */

require_once __DIR__ . '/../config/db.php';

$busqueda = trim($_GET['q'] ?? '');
$fecha_consulta_vacio = date('Y-m-d');

// Consulta de cargos con su estado de evidencia más reciente
$sql = '
    SELECT
        c.id,
        c.titulo_original,
        c.idioma,
        c.traduccion,
        c.sede,
        c.area,
        c.familia,
        c.nivel,
        a.evidencia,
        a.vigencia,
        a.atributo,
        f.tipo AS fuente_tipo
    FROM cargo c
    LEFT JOIN afirmacion a ON a.sujeto_tipo = \'cargo\' AND a.sujeto_id = c.id
                           AND a.historico = 0
    LEFT JOIN fuente f ON f.id = a.fuente_id
    WHERE c.organizacion_id = 1
';

$params = [];
if ($busqueda !== '') {
    $sql .= ' AND (c.titulo_original LIKE ? OR c.traduccion LIKE ? OR c.area LIKE ?)';
    $like = '%' . $busqueda . '%';
    $params = [$like, $like, $like];
}

$sql .= ' ORDER BY c.familia, c.nivel, c.id';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$filas = $stmt->fetchAll();

$hay_resultados = count($filas) > 0;
?>

<h1>Directorio de cargos</h1>

<form method="GET" action="?p=directorio" style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;">
    <input type="hidden" name="p" value="directorio">
    <div class="form-grupo" style="flex:1;min-width:200px;margin:0;">
        <label for="q" class="sr-only">Buscar cargo</label>
        <input type="search" id="q" name="q"
               placeholder="Buscar por título, traducción o área…"
               value="<?= htmlspecialchars($busqueda) ?>">
    </div>
    <button type="submit" class="btn btn-primario">Buscar</button>
    <?php if ($busqueda): ?>
        <a href="?p=directorio" class="btn btn-acento">Limpiar</a>
    <?php endif; ?>
</form>

<?php if ($busqueda && !$hay_resultados): ?>
<!-- R-03: vacío declarado; no se afirma inexistencia -->
<div class="alerta alerta-aviso" role="status">
    <strong>Información pendiente de verificación.</strong>
    No se encontraron cargos para <em><?= htmlspecialchars($busqueda) ?></em>.
    Esto no significa que no existan; indica que aún no hay evidencia registrada en el sistema.
    Registrado el <?= $fecha_consulta_vacio ?>.
</div>
<?php elseif (!$hay_resultados): ?>
<div class="alerta alerta-aviso" role="status">
    No hay cargos registrados todavía. <a href="?p=evidencias&tab=cargos">Registrar cargos</a>.
</div>
<?php else: ?>
<table class="tabla-preverix">
    <thead>
        <tr>
            <th>#</th>
            <th>Título original</th>
            <th>Idioma</th>
            <th>Traducción</th>
            <th>Sede</th>
            <th>Área</th>
            <th>Familia / Nivel</th>
            <th>Evidencia</th>
            <th>Vigencia</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($filas as $f): ?>
    <?php
        $evidencia = $f['evidencia'] ?? 'Pendiente';
        // R-04: Confirmado por el cliente solo con fuente oficial del cliente
        if ($evidencia === 'Confirmado por el cliente' && $f['fuente_tipo'] !== 'oficial del cliente') {
            $evidencia = 'Pendiente'; // degradar si la fuente no es oficial
        }
        $badge_clase = match($evidencia) {
            'Confirmado por el cliente',
            'Corroborado por fuentes independientes' => 'badge-confirmado',
            'En conflicto'                           => 'badge-conflicto',
            'Sugerido por PREVERIX'                  => 'badge-sugerido',
            default                                  => 'badge-pendiente',
        };
    ?>
    <tr>
        <td><?= $f['id'] ?></td>
        <td><?= htmlspecialchars($f['titulo_original']) ?></td>
        <td><?= htmlspecialchars($f['idioma']) ?></td>
        <td><?= htmlspecialchars($f['traduccion'] ?: '—') ?></td>
        <td><?= htmlspecialchars($f['sede'] ?: '—') ?></td>
        <td><?= htmlspecialchars($f['area'] ?: '—') ?></td>
        <td><?= htmlspecialchars(($f['familia'] ?: '—') . ' / ' . ($f['nivel'] ?: '—')) ?></td>
        <td><span class="badge <?= $badge_clase ?>"><?= htmlspecialchars($evidencia) ?></span></td>
        <td><?= htmlspecialchars($f['vigencia'] ?? 'Pendiente') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
