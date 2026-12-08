<?php
/**
 * PREVERIX — views/directorio.php  (Día 3 · P2)
 * Pantalla: Directorio de cargos y personas
 *
 * Requisitos: R-02, R-03, R-04, R-11
 * Invariantes: INV-2, INV-3, INV-5, INV-8
 * Pruebas: V3 (cargo sin titular), V5 (persona sin cargo conocido)
 *
 * $pdo viene inyectado desde index.php → src/conexion.php.
 */

require_once __DIR__ . '/../src/directorio.php';

// ── Leer y sanear filtros GET ─────────────────────────────────
$filtros = [
    'q'         => trim($_GET['q']         ?? ''),
    'familia'   => trim($_GET['familia']   ?? ''),
    'nivel'     => trim($_GET['nivel']     ?? ''),
    'evidencia' => trim($_GET['evidencia'] ?? ''),
    'vigencia'  => trim($_GET['vigencia']  ?? ''),
    'tab'       => in_array($_GET['tab'] ?? '', ['cargos','personas'], true)
                   ? $_GET['tab']
                   : 'cargos',
];
$vista_directorio = in_array($_GET['vista'] ?? '', ['table', 'cards'], true)
    ? $_GET['vista']
    : 'table';

// Whitelist de enums — valores fuera de lista se ignoran silenciosamente
if (!in_array($filtros['familia'],   FAMILIAS,   true)) $filtros['familia']   = '';
if (!in_array($filtros['nivel'],     NIVELES,    true)) $filtros['nivel']     = '';
if (!in_array($filtros['evidencia'], EVIDENCIAS, true)) $filtros['evidencia'] = '';
if (!in_array($filtros['vigencia'],  VIGENCIAS,  true)) $filtros['vigencia']  = '';

$hay_filtros = $filtros['q'] !== '' || $filtros['familia'] !== ''
            || $filtros['nivel'] !== '' || $filtros['evidencia'] !== ''
            || $filtros['vigencia'] !== '';

// ── Consultar BD ──────────────────────────────────────────────
$cargos   = listar_cargos($pdo, $filtros);
$personas = listar_personas($pdo, $filtros);

// ── R-03: registrar búsqueda vacía ────────────────────────────
if ($filtros['q'] !== '') {
    if ($filtros['tab'] === 'cargos'   && count($cargos)   === 0)
        registrar_vacio_busqueda($pdo, $filtros['q'], 'cargos');
    if ($filtros['tab'] === 'personas' && count($personas) === 0)
        registrar_vacio_busqueda($pdo, $filtros['q'], 'personas');
}

// ── Helper: clase CSS del badge de evidencia ──────────────────
function badge_evidencia(string $ev): string {
    return match($ev) {
        'Confirmado por el cliente'              => 'badge--confirmado',
        'Corroborado por fuentes independientes' => 'badge--corroborado',
        'En conflicto'                           => 'badge--conflicto',
        'Sugerido por PREVERIX'                  => 'badge--sugerido',
        'Declarado por el profesional',
        'Reportado por tercero'                  => 'badge--declarado',
        default                                  => 'badge--pendiente',
    };
}

// ── Helper: etiqueta corta legible ────────────────────────────
function etiqueta_ev(string $ev): string {
    return match($ev) {
        'Confirmado por el cliente'              => 'Confirmado por el cliente ✓',
        'Corroborado por fuentes independientes' => 'Corroborado',
        'Declarado por el profesional'           => 'Declarado',
        'Reportado por tercero'                  => 'Reportado',
        'Sugerido por PREVERIX'                  => '✦ Sugerido PREVERIX',
        'En conflicto'                           => '⚠ Conflicto',
        default                                  => 'Pendiente',
    };
}

// ── Helper: clase CSS vigencia ────────────────────────────────
function badge_vigencia(string $v): string {
    return match($v) {
        'Vigente'   => 'badge--vigente',
        'Histórica' => 'badge--historica',
        default     => 'badge--pendiente',
    };
}

// URL base para restablecer filtros manteniendo pestaña activa
$url_reset = '?p=directorio&tab=' . $filtros['tab'];
?>

<!-- ── Encabezado ────────────────────────────────────────────── -->
<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">📂</span>
  <div>
    <h1>Directorio de cargos y personas</h1>
    <p>Muestra solo evidencia registrada. <strong>R-02 · R-03 · R-04 · R-11 · INV-2 · INV-3 · INV-5 · INV-8</strong></p>
  </div>
</div>

<!-- ── Aviso epistémico (INV-5 / Regla 5) ─────────────────────── -->
<div class="alerta alerta--info" role="note">
  <span class="alerta__icono">ℹ️</span>
  <span>Este directorio muestra solo lo registrado. La ausencia de un cargo <strong>no implica que no exista</strong>. Los datos marcados
  <span class="badge badge--sugerido" style="vertical-align:middle;">✦ Sugerido PREVERIX</span>
  son inferencias del sistema, <strong>no hechos verificados</strong>.</span>
</div>

<!-- ── Panel de filtros ──────────────────────────────────────── -->
<div class="card" style="margin-bottom:1.25rem;">
  <form method="GET" action="" id="form-filtros" novalidate>
    <input type="hidden" name="p"   value="directorio">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($filtros['tab']) ?>">

    <div class="filtros-grid">

      <div class="form-grupo">
        <label for="q">Buscar</label>
        <input type="search" id="q" name="q"
               value="<?= htmlspecialchars($filtros['q']) ?>"
               placeholder="Título, nombre, área, sede…"
               autocomplete="off">
      </div>

      <div class="form-grupo">
        <label for="fil-familia">Familia</label>
        <select id="fil-familia" name="familia">
          <option value="">Todas</option>
          <?php foreach (FAMILIAS as $fam): ?>
          <option value="<?= htmlspecialchars($fam) ?>"
                  <?= $filtros['familia'] === $fam ? 'selected' : '' ?>>
            <?= htmlspecialchars(ucfirst($fam)) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grupo">
        <label for="fil-nivel">Nivel</label>
        <select id="fil-nivel" name="nivel">
          <option value="">Todos</option>
          <?php foreach (NIVELES as $niv): ?>
          <option value="<?= htmlspecialchars($niv) ?>"
                  <?= $filtros['nivel'] === $niv ? 'selected' : '' ?>>
            <?= htmlspecialchars(ucfirst($niv)) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grupo">
        <label for="fil-evidencia">Evidencia</label>
        <select id="fil-evidencia" name="evidencia">
          <option value="">Todas</option>
          <?php foreach (EVIDENCIAS as $ev): ?>
          <option value="<?= htmlspecialchars($ev) ?>"
                  <?= $filtros['evidencia'] === $ev ? 'selected' : '' ?>>
            <?= htmlspecialchars($ev) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grupo">
        <label for="fil-vigencia">Vigencia</label>
        <select id="fil-vigencia" name="vigencia">
          <option value="">Todas</option>
          <?php foreach (VIGENCIAS as $vig): ?>
          <option value="<?= htmlspecialchars($vig) ?>"
                  <?= $filtros['vigencia'] === $vig ? 'selected' : '' ?>>
            <?= htmlspecialchars($vig) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grupo filtros-acciones">
        <label class="sr-only">Acciones</label>
        <div class="btn-row" style="margin-top:0;">
          <button type="submit" class="btn btn--turquesa btn--sm">
            <span aria-hidden="true">🔍</span> Filtrar
          </button>
          <?php if ($hay_filtros): ?>
          <a href="<?= $url_reset ?>" class="btn btn--outline btn--sm">
            <span aria-hidden="true">✕</span> Restablecer
          </a>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- /filtros-grid -->
  </form>
</div><!-- /card filtros -->

<!-- ── Pestañas Cargos / Personas ─────────────────────────────── -->
<div class="tabs" role="tablist" aria-label="Sección del directorio">
  <a href="?p=directorio&tab=cargos<?= $hay_filtros ? '&q='.urlencode($filtros['q']).'&familia='.urlencode($filtros['familia']).'&nivel='.urlencode($filtros['nivel']).'&evidencia='.urlencode($filtros['evidencia']).'&vigencia='.urlencode($filtros['vigencia']) : '' ?>"
     class="tab <?= $filtros['tab'] === 'cargos' ? 'tab--activo' : '' ?>"
     role="tab" aria-selected="<?= $filtros['tab'] === 'cargos' ? 'true' : 'false' ?>">
    <span aria-hidden="true">🏷️</span> Cargos
    <span class="tab-count"><?= count($cargos) ?></span>
  </a>
  <a href="?p=directorio&tab=personas<?= $hay_filtros ? '&q='.urlencode($filtros['q']).'&familia='.urlencode($filtros['familia']).'&nivel='.urlencode($filtros['nivel']).'&evidencia='.urlencode($filtros['evidencia']).'&vigencia='.urlencode($filtros['vigencia']) : '' ?>"
     class="tab <?= $filtros['tab'] === 'personas' ? 'tab--activo' : '' ?>"
     role="tab" aria-selected="<?= $filtros['tab'] === 'personas' ? 'true' : 'false' ?>">
    <span aria-hidden="true">👤</span> Personas
    <span class="tab-count"><?= count($personas) ?></span>
  </a>
</div>

<?php $cantidad_actual = $filtros['tab'] === 'cargos' ? count($cargos) : count($personas); ?>
<div class="directory-toolbar">
  <span class="directory-toolbar__count">
    <strong id="directory-visible-count"><?= $cantidad_actual ?></strong>
    <span id="directory-count-label">registros con los filtros actuales</span>
  </span>
  <div class="view-switch" role="group" aria-label="Modo de visualización">
    <button type="button" data-directory-view="table" aria-pressed="<?= $vista_directorio === 'table' ? 'true' : 'false' ?>">Tabla</button>
    <button type="button" data-directory-view="cards" aria-pressed="<?= $vista_directorio === 'cards' ? 'true' : 'false' ?>">Tarjetas</button>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════════
     TAB: CARGOS
     ══════════════════════════════════════════════════════════════ -->
<?php if ($filtros['tab'] === 'cargos'): ?>

<?php if (count($cargos) === 0): ?>
<!-- R-03: vacío declarado con motivo, fecha y sin afirmar inexistencia -->
<div class="card">
  <div class="alerta alerta--aviso" role="status" aria-live="polite">
    <span class="alerta__icono">📭</span>
    <div>
      <strong>Información pendiente de verificación.</strong><br>
      No se encontraron cargos<?= $hay_filtros ? ' con los filtros aplicados' : '' ?>.
      Esto <em>no implica que no existan</em>; indica que aún no hay evidencia registrada en el sistema para esta búsqueda.
      <?php if ($filtros['q'] !== ''): ?>
      <br><small>Término buscado: <em>"<?= htmlspecialchars($filtros['q']) ?>"</em> · Fecha de consulta: <?= date('Y-m-d') ?></small>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($hay_filtros): ?>
  <p style="margin-top:.75rem;">
    <a href="<?= $url_reset ?>" class="btn btn--outline btn--sm">✕ Restablecer filtros</a>
  </p>
  <?php endif; ?>
</div>

<?php else: ?>
<!-- Tabla de cargos -->
<div class="card directorio-results" data-view="<?= htmlspecialchars($vista_directorio, ENT_QUOTES, 'UTF-8') ?>" style="padding:0;overflow-x:auto;">
  <table class="tabla-dir" aria-label="Cargos registrados">
    <thead>
      <tr>
        <th scope="col">Cargo</th>
        <th scope="col">Traducción</th>
        <th scope="col">Familia / Nivel</th>
        <th scope="col">Sede · Área</th>
        <th scope="col">Titular</th>
        <th scope="col">Evidencia</th>
        <th scope="col">Vigencia</th>
        <th scope="col" class="col-detalle"><span class="sr-only">Detalle</span></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($cargos as $c):
        $ev  = $c['evidencia_validada'];
        $vig = $c['vigencia_validada'];
        $sin_titular = ($c['persona_id'] === null);
        $es_simulado = (bool)$c['simulado'];
    ?>
    <tr class="<?= $sin_titular ? 'fila-sin-titular' : '' ?>
               <?= $vig === 'Histórica' ? 'fila-historica' : '' ?>">

      <!-- Título original + badges INV-2 / INV-8 -->
      <td data-label="Cargo">
        <span class="cargo-titulo"><?= htmlspecialchars($c['titulo_original']) ?></span>
        <br><small class="texto-sutil">ID: <?= $es_simulado
            ? 'DEMO-C' . str_pad((string)$c['cargo_id'], 4, '0', STR_PAD_LEFT)
            : 'CARGO-' . (int)$c['cargo_id'] ?></small>
        <?php if ($c['idioma'] === 'inglés'): ?>
        <span class="badge badge--idioma" title="Título en inglés">EN</span>
        <?php endif; ?>
        <?php if ($es_simulado): ?>
        <span class="badge badge--demo" title="Cargo simulado INV-8">Simulado</span>
        <?php endif; ?>
        <?php if ($sin_titular): ?>
        <br><span class="sin-titular-label">Sin titular conocido</span><!-- INV-3 / V3 -->
        <?php endif; ?>
      </td>

      <!-- Traducción INV-2 -->
      <td data-label="Traducción">
        <?php if (!empty($c['traduccion'])): ?>
          <span class="traduccion-texto"><?= htmlspecialchars($c['traduccion']) ?></span>
          <span class="campo-hint"><?= htmlspecialchars($c['idioma'] === 'inglés' ? '(ES)' : '(EN)') ?></span>
        <?php else: ?>
          <span class="texto-vacio">—</span>
        <?php endif; ?>
      </td>

      <!-- Familia / Nivel -->
      <td data-label="Familia / nivel">
        <?php if ($c['familia']): ?>
        <span class="badge badge--familia"><?= htmlspecialchars(ucfirst($c['familia'])) ?></span>
        <?php endif; ?>
        <?php if ($c['nivel']): ?>
        <br><span class="badge badge--nivel"><?= htmlspecialchars(ucfirst($c['nivel'])) ?></span>
        <?php endif; ?>
      </td>

      <!-- Sede · Área -->
      <td data-label="Sede / área">
        <span><?= htmlspecialchars($c['sede'] ?: '—') ?></span>
        <?php if ($c['area']): ?>
        <br><small class="texto-sutil"><?= htmlspecialchars($c['area']) ?></small>
        <?php endif; ?>
      </td>

      <!-- Titular (persona o etiqueta sin titular) INV-3 -->
      <td data-label="Titular">
        <?php if (!$sin_titular): ?>
          <span class="persona-nombre">
            <?= htmlspecialchars($c['persona_nombre']) ?>
          </span>
          <?php if ((bool)$c['persona_simulada']): ?>
          <span class="badge badge--demo"
                title="Persona simulada (INV-8)"><?= htmlspecialchars($c['persona_identificador']) ?></span>
          <?php endif; ?>
          <?php if ($c['vinculo_fin']): ?>
          <br><small class="texto-sutil">Hasta <?= htmlspecialchars($c['vinculo_fin']) ?></small>
          <?php endif; ?>
        <?php else: ?>
          <span class="sin-titular-chip">Vacante</span>
        <?php endif; ?>
      </td>

      <!-- Evidencia INV-5 / R-04 -->
      <td data-label="Evidencia">
        <?php if ($c['af_id']): ?>
        <span class="badge <?= badge_evidencia($ev) ?>"
              <?= $ev === 'Sugerido por PREVERIX' ? 'title="Inferencia del sistema, no un hecho verificado"' : '' ?>>
          <?= htmlspecialchars(etiqueta_ev($ev)) ?>
        </span>
        <?php if ($ev === 'Sugerido por PREVERIX'): ?>
        <br><small class="sugerido-nota">Inferencia — no verificado</small>
        <?php endif; ?>
        <?php else: ?>
        <span class="badge badge--pendiente">Sin evidencia</span>
        <?php endif; ?>
      </td>

      <!-- Vigencia -->
      <td data-label="Vigencia">
        <span class="badge <?= badge_vigencia($vig) ?>">
          <?= htmlspecialchars($vig) ?>
        </span>
      </td>

      <!-- Enlace detalle -->
      <td class="col-detalle" data-label="Detalle">
        <a href="?p=detalle&amp;tipo=cargo&amp;id=<?= (int)$c['cargo_id'] ?>"
           class="btn btn--outline btn--sm"
           aria-label="Ver detalle del cargo <?= htmlspecialchars($c['titulo_original']) ?>">
          Ver ›
        </a>
      </td>

    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="live-filter-empty" role="status">No hay coincidencias en los registros cargados. Esto no implica que la información no exista.</p>
</div><!-- /card tabla cargos -->

<?php endif; // fin if cargos === 0 ?>


<!-- ── Detalle de cargo (si se solicita) ──────────────────────── -->
<?php
$detalle_id = (int)($_GET['id'] ?? 0);
if ($detalle_id > 0 && ($_GET['detalle'] ?? '') === 'cargo'):
    $stmt_det = $pdo->prepare(
        "SELECT a.id, a.atributo, a.valor, a.texto_literal,
                a.evidencia, a.vigencia, a.version, a.historico,
                f.tipo AS fuente_tipo, f.autor AS fuente_autor,
                f.enlace_documento, f.fecha_consulta, f.fecha_dato
         FROM afirmacion a
         LEFT JOIN fuente f ON f.id = a.fuente_id
         WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = ?
         ORDER BY a.historico ASC, a.version DESC"
    );
    $stmt_det->execute([$detalle_id]);
    $afirmaciones_det = $stmt_det->fetchAll();

    $stmt_carg = $pdo->prepare('SELECT titulo_original FROM cargo WHERE id = ?');
    $stmt_carg->execute([$detalle_id]);
    $cargo_det = $stmt_carg->fetch();
?>
<div class="card card--accent" style="margin-top:1.25rem;">
  <div class="card__titulo">
    <span aria-hidden="true">🔎</span>
    Evidencia: <?= htmlspecialchars($cargo_det['titulo_original'] ?? "Cargo #{$detalle_id}") ?>
  </div>
  <?php if (!$afirmaciones_det): ?>
  <p class="texto-sutil">No hay afirmaciones registradas para este cargo.</p>
  <?php else: ?>
  <table class="tabla-dir tabla-dir--compact" aria-label="Afirmaciones del cargo">
    <thead>
      <tr>
        <th>Atributo</th><th>Valor</th><th>Evidencia</th>
        <th>Vigencia</th><th>Fuente</th><th>F. consulta</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($afirmaciones_det as $af):
        $ev_af = validar_evidencia_r04($af['evidencia'], $af['fuente_tipo']);
    ?>
    <tr <?= $af['historico'] ? 'class="fila-historica"' : '' ?>>
      <td><?= htmlspecialchars($af['atributo']) ?></td>
      <td>
        <?= htmlspecialchars($af['valor']) ?>
        <?php if ($af['historico']): ?>
        <span class="badge badge--historica">v<?= $af['version'] ?> hist.</span>
        <?php endif; ?>
      </td>
      <td>
        <span class="badge <?= badge_evidencia($ev_af) ?>">
          <?= htmlspecialchars(etiqueta_ev($ev_af)) ?>
        </span>
      </td>
      <td><span class="badge <?= badge_vigencia($af['vigencia']) ?>"><?= htmlspecialchars($af['vigencia']) ?></span></td>
      <td>
        <?php if ($af['enlace_documento']): ?>
        <a href="<?= htmlspecialchars($af['enlace_documento']) ?>"
           target="_blank" rel="noopener noreferrer"
           title="<?= htmlspecialchars($af['fuente_autor'] ?? '') ?>">
          Fuente ↗
        </a>
        <?php else: ?>
        <span class="texto-sutil"><?= htmlspecialchars($af['fuente_autor'] ?? '—') ?></span>
        <?php endif; ?>
      </td>
      <td><?= htmlspecialchars($af['fecha_consulta'] ?? '—') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <div style="margin-top:.75rem;">
    <a href="?p=directorio&tab=cargos" class="btn btn--outline btn--sm">← Volver</a>
  </div>
</div>
<?php endif; // fin detalle cargo ?>


<!-- ══════════════════════════════════════════════════════════════
     TAB: PERSONAS
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($filtros['tab'] === 'personas'): ?>

<?php if (count($personas) === 0): ?>
<!-- R-03 -->
<div class="card">
  <div class="alerta alerta--aviso" role="status" aria-live="polite">
    <span class="alerta__icono">📭</span>
    <div>
      <strong>Información pendiente de verificación.</strong><br>
      No se encontraron personas<?= $hay_filtros ? ' con los filtros aplicados' : '' ?>.
      Esto <em>no implica que no existan</em>; indica que aún no hay evidencia registrada.
      <?php if ($filtros['q'] !== ''): ?>
      <br><small>Término: <em>"<?= htmlspecialchars($filtros['q']) ?>"</em> · Fecha: <?= date('Y-m-d') ?></small>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($hay_filtros): ?>
  <p style="margin-top:.75rem;"><a href="<?= $url_reset ?>" class="btn btn--outline btn--sm">✕ Restablecer filtros</a></p>
  <?php endif; ?>
</div>

<?php else: ?>
<div class="card directorio-results" data-view="<?= htmlspecialchars($vista_directorio, ENT_QUOTES, 'UTF-8') ?>" style="padding:0;overflow-x:auto;">
  <table class="tabla-dir" aria-label="Personas registradas">
    <thead>
      <tr>
        <th scope="col">Identificador</th>
        <th scope="col">Nombre</th>
        <th scope="col">Cargo actual</th>
        <th scope="col">Evidencia</th>
        <th scope="col">Vigencia</th>
        <th scope="col" class="col-detalle"><span class="sr-only">Detalle</span></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($personas as $pers):
        $ev  = $pers['evidencia_validada'];
        $vig = $pers['vigencia_validada'];
        $sin_cargo = ($pers['cargo_id'] === null);
    ?>
    <tr>

      <!-- Identificador + badge DEMO- (INV-8) -->
      <td data-label="Identificador">
        <span class="cargo-titulo"><?= htmlspecialchars($pers['identificador']) ?></span>
        <?php if ((bool)$pers['simulada']): ?>
        <span class="badge badge--demo"
              title="Persona simulada (INV-8)">Simulado</span><!-- INV-8 / V5 -->
        <?php endif; ?>
      </td>

      <!-- Nombre -->
      <td data-label="Nombre"><?= htmlspecialchars($pers['nombre']) ?></td>

      <!-- Cargo (LEFT JOIN: puede ser NULL — INV-3 / V5) -->
      <td data-label="Cargo actual">
        <?php if (!$sin_cargo): ?>
          <span class="cargo-titulo"><?= htmlspecialchars($pers['cargo_titulo']) ?></span>
          <?php if ($pers['cargo_familia']): ?>
          <br><span class="badge badge--familia" style="font-size:.7rem;">
            <?= htmlspecialchars(ucfirst($pers['cargo_familia'])) ?>
          </span>
          <?php endif; ?>
          <?php if ($pers['cargo_nivel']): ?>
          <span class="badge badge--nivel" style="font-size:.7rem;">
            <?= htmlspecialchars(ucfirst($pers['cargo_nivel'])) ?>
          </span>
          <?php endif; ?>
        <?php else: ?>
          <span class="sin-titular-chip">Cargo no conocido</span><!-- INV-3 -->
          <br><small class="texto-sutil">Presencia registrada sin cargo asignado</small>
        <?php endif; ?>
      </td>

      <!-- Evidencia INV-5 -->
      <td data-label="Evidencia">
        <?php if ($pers['af_id']): ?>
        <span class="badge <?= badge_evidencia($ev) ?>"
              <?= $ev === 'Sugerido por PREVERIX' ? 'title="Inferencia del sistema — no verificado"' : '' ?>>
          <?= htmlspecialchars(etiqueta_ev($ev)) ?>
        </span>
        <?php if ($ev === 'Sugerido por PREVERIX'): ?>
        <br><small class="sugerido-nota">Inferencia — no verificado</small>
        <?php endif; ?>
        <?php else: ?>
        <span class="badge badge--pendiente">Sin evidencia</span>
        <?php endif; ?>
      </td>

      <!-- Vigencia -->
      <td data-label="Vigencia">
        <span class="badge <?= badge_vigencia($vig) ?>">
          <?= htmlspecialchars($vig) ?>
        </span>
      </td>

      <!-- Detalle -->
      <td class="col-detalle" data-label="Detalle">
        <a href="?p=detalle&amp;tipo=persona&amp;id=<?= (int)$pers['id'] ?>"
           class="btn btn--outline btn--sm"
           aria-label="Ver detalle de <?= htmlspecialchars($pers['nombre']) ?>">
          Ver ›
        </a>
      </td>

    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="live-filter-empty" role="status">No hay coincidencias en los registros cargados. Esto no implica que la información no exista.</p>
</div>

<?php endif; // fin if personas === 0 ?>


<!-- ── Detalle de persona ──────────────────────────────────── -->
<?php
$det_id = (int)($_GET['id'] ?? 0);
if ($det_id > 0 && ($_GET['detalle'] ?? '') === 'persona'):
    $stmt_pdet = $pdo->prepare(
        "SELECT a.id, a.atributo, a.valor, a.texto_literal,
                a.evidencia, a.vigencia, a.version, a.historico,
                f.tipo AS fuente_tipo, f.autor AS fuente_autor,
                f.enlace_documento, f.fecha_consulta
         FROM afirmacion a
         LEFT JOIN fuente f ON f.id = a.fuente_id
         WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = ?
         ORDER BY a.historico ASC, a.version DESC"
    );
    $stmt_pdet->execute([$det_id]);
    $afs_pers = $stmt_pdet->fetchAll();

    $stmt_pnom = $pdo->prepare('SELECT identificador, nombre FROM persona WHERE id = ?');
    $stmt_pnom->execute([$det_id]);
    $pers_det = $stmt_pnom->fetch();
?>
<div class="card card--accent" style="margin-top:1.25rem;">
  <div class="card__titulo">
    <span aria-hidden="true">🔎</span>
    Evidencia: <?= htmlspecialchars($pers_det['nombre'] ?? "Persona #{$det_id}") ?>
    <?php if (!empty($pers_det['identificador'])): ?>
    <span class="badge badge--demo" style="margin-left:.5rem;"><?= htmlspecialchars($pers_det['identificador']) ?></span>
    <?php endif; ?>
  </div>
  <?php if (!$afs_pers): ?>
  <p class="texto-sutil">No hay afirmaciones registradas para esta persona.</p>
  <?php else: ?>
  <table class="tabla-dir tabla-dir--compact">
    <thead>
      <tr><th>Atributo</th><th>Valor</th><th>Evidencia</th><th>Vigencia</th><th>Fuente</th></tr>
    </thead>
    <tbody>
    <?php foreach ($afs_pers as $af):
        $ev_af = validar_evidencia_r04($af['evidencia'], $af['fuente_tipo']);
    ?>
    <tr <?= $af['historico'] ? 'class="fila-historica"' : '' ?>>
      <td><?= htmlspecialchars($af['atributo']) ?></td>
      <td>
        <?= htmlspecialchars($af['valor']) ?>
        <?php if ($af['historico']): ?>
        <span class="badge badge--historica">v<?= $af['version'] ?> hist.</span>
        <?php endif; ?>
      </td>
      <td><span class="badge <?= badge_evidencia($ev_af) ?>"><?= htmlspecialchars(etiqueta_ev($ev_af)) ?></span></td>
      <td><span class="badge <?= badge_vigencia($af['vigencia']) ?>"><?= htmlspecialchars($af['vigencia']) ?></span></td>
      <td>
        <?php if ($af['enlace_documento']): ?>
        <a href="<?= htmlspecialchars($af['enlace_documento']) ?>" target="_blank" rel="noopener noreferrer">
          Fuente ↗
        </a>
        <?php else: ?>
        <span class="texto-sutil"><?= htmlspecialchars($af['fuente_autor'] ?? '—') ?></span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <div style="margin-top:.75rem;">
    <a href="?p=directorio&tab=personas" class="btn btn--outline btn--sm">← Volver</a>
  </div>
</div>
<?php endif; // fin detalle persona ?>

<?php endif; // fin tab personas ?>

<script>
(function () {
  'use strict';
  var results = document.querySelectorAll('.directorio-results');
  var buttons = document.querySelectorAll('[data-directory-view]');
  var search = document.getElementById('q');
  var count = document.getElementById('directory-visible-count');
  var countLabel = document.getElementById('directory-count-label');
  if (!results.length) return;

  function setView(view) {
    results.forEach(function (container) { container.dataset.view = view; });
    buttons.forEach(function (button) {
      button.setAttribute('aria-pressed', button.dataset.directoryView === view ? 'true' : 'false');
    });
    try { localStorage.setItem('preverix-directory-view', view); } catch (error) {}
  }

  buttons.forEach(function (button) {
    button.addEventListener('click', function () { setView(button.dataset.directoryView); });
  });
  try {
    var savedView = localStorage.getItem('preverix-directory-view');
    if (savedView === 'table' || savedView === 'cards') setView(savedView);
  } catch (error) {}

  results.forEach(function (container) {
    var table = container.querySelector('table');
    if (!table) return;
    var headings = Array.prototype.map.call(table.querySelectorAll('thead th'), function (heading, index) {
      return heading.textContent.trim() || (index === table.querySelectorAll('thead th').length - 1 ? 'Detalle' : '');
    });
    table.querySelectorAll('tbody tr').forEach(function (row) {
      row.querySelectorAll('td').forEach(function (cell, index) {
        if (!cell.dataset.label && headings[index]) cell.dataset.label = headings[index];
      });
    });
  });

  if (!search || !count || !countLabel) return;
  function filterLoadedRows() {
    var needle = search.value.trim().toLocaleLowerCase();
    var totalVisible = 0;
    results.forEach(function (container) {
      var rows = container.querySelectorAll('tbody tr');
      var visible = 0;
      rows.forEach(function (row) {
        var matches = needle === '' || row.textContent.toLocaleLowerCase().indexOf(needle) !== -1;
        row.hidden = !matches;
        if (matches) visible += 1;
      });
      totalVisible += visible;
      var empty = container.querySelector('.live-filter-empty');
      if (empty) empty.classList.toggle('is-visible', rows.length > 0 && visible === 0);
    });
    count.textContent = String(totalVisible);
    countLabel.textContent = needle === ''
      ? 'registros con los filtros actuales'
      : 'coincidencias en los registros cargados';
  }
  search.addEventListener('input', filterLoadedRows);
})();
</script>