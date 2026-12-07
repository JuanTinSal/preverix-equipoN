<?php
/**
 * PREVERIX — views/detalle.php  (Día 3 · P3)
 * Pantalla: Detalle con evidencia de un cargo o persona.
 *
 * Requisitos: R-02, R-04, R-11, R-16
 * Invariantes: INV-2, INV-3, INV-4, INV-5, INV-6, INV-8
 * Prueba V2: cargo con título EN + traducción ES en campos distintos.
 *
 * Parámetros GET:
 *   tipo  = 'cargo' | 'persona'
 *   id    = int (sujeto_id)
 *   af_id = int (opcional, resalta una afirmación específica y muestra su cadena)
 *
 * $pdo viene inyectado desde index.php → src/conexion.php.
 */

require_once __DIR__ . '/../src/detalle.php';

// ── Leer y validar parámetros ─────────────────────────────────
$tipo    = in_array($_GET['tipo'] ?? '', DETALLE_TIPOS, true) ? $_GET['tipo'] : '';
$id      = (int)($_GET['id'] ?? 0);
$af_id_resaltar = (int)($_GET['af_id'] ?? 0);

// ── Helpers de presentación ───────────────────────────────────

/** Clase CSS del badge de evidencia */
function badge_ev_cls(string $ev): string {
    return match($ev) {
        'Confirmado por el cliente'              => 'badge--confirmado',
        'Corroborado por fuentes independientes' => 'badge--corroborado',
        'Declarado por el profesional',
        'Reportado por tercero'                  => 'badge--declarado',
        'Sugerido por PREVERIX'                  => 'badge--sugerido',
        'En conflicto'                           => 'badge--conflicto',
        default                                  => 'badge--pendiente',
    };
}

/** Etiqueta corta legible */
function etiq_ev(string $ev): string {
    return match($ev) {
        'Confirmado por el cliente'              => 'Confirmado por el cliente ✓',
        'Corroborado por fuentes independientes' => 'Corroborado',
        'Declarado por el profesional'           => 'Declarado',
        'Reportado por tercero'                  => 'Reportado',
        'Sugerido por PREVERIX'                  => '✦ Sugerido',
        'En conflicto'                           => '⚠ Conflicto',
        default                                  => 'Pendiente',
    };
}

/** Clase CSS del badge de vigencia */
function badge_vig_cls(string $v): string {
    return match($v) {
        'Vigente'   => 'badge--vigente',
        'Histórica' => 'badge--historica',
        default     => 'badge--pendiente',
    };
}

// ── Manejar parámetros inválidos ──────────────────────────────
if ($tipo === '' || $id <= 0) {
?>
<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">🔎</span>
  <div><h1>Detalle con evidencia</h1>
  <p>Selecciona un cargo o persona desde el <a href="?p=directorio">Directorio</a>.</p></div>
</div>
<div class="card">
  <div class="alerta alerta--aviso">
    <span class="alerta__icono">⚠️</span>
    <span>Parámetros inválidos. <a href="?p=directorio" class="btn btn--outline btn--sm">← Ir al Directorio</a></span>
  </div>
</div>
<?php
    return;
}

// ── Cargar datos desde BD ─────────────────────────────────────
$cabecera     = ($tipo === 'cargo') ? cargar_cargo($pdo, $id)   : cargar_persona($pdo, $id);
$afirmaciones = cargar_afirmaciones($pdo, $tipo, $id);

if (!$cabecera) {
?>
<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">🔎</span>
  <div><h1>Detalle con evidencia</h1></div>
</div>
<div class="card">
  <div class="alerta alerta--error">
    <span class="alerta__icono">❌</span>
    <span>No se encontró el <?= htmlspecialchars($tipo) ?> con id <?= $id ?> en la base de datos.
    <a href="?p=directorio" class="btn btn--outline btn--sm">← Volver al Directorio</a></span>
  </div>
</div>
<?php
    return;
}

// ── Título dinámico de la pantalla ────────────────────────────
$es_cargo   = ($tipo === 'cargo');
$es_persona = !$es_cargo;
$icono_tipo = $es_cargo ? '🏷️' : '👤';

// URL de retorno al directorio preservando pestaña
$url_retorno = '?p=directorio&tab=' . ($es_cargo ? 'cargos' : 'personas');
// URL para P4 (registrar/corregir afirmación)
$url_p4 = '?p=afirmacion&tipo=' . $tipo . '&id=' . $id;
?>

<!-- ── Encabezado ─────────────────────────────────────────── -->
<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true"><?= $icono_tipo ?></span>
  <div>
    <h1>
      Detalle — <?= $es_cargo
        ? htmlspecialchars($cabecera['titulo_original'])
        : htmlspecialchars($cabecera['nombre']) ?>
    </h1>
    <p>
      Evidencia registrada con invariantes INV-2 · INV-3 · INV-4 · INV-5 · INV-6 · INV-8 ·
      <strong>Prueba V2</strong>
    </p>
  </div>
</div>

<!-- ── Migas de pan ───────────────────────────────────────── -->
<nav class="breadcrumb" aria-label="Ruta de navegación">
  <a href="?p=directorio">Directorio</a>
  <span aria-hidden="true"> › </span>
  <a href="<?= htmlspecialchars($url_retorno) ?>">
    <?= $es_cargo ? 'Cargos' : 'Personas' ?>
  </a>
  <span aria-hidden="true"> › </span>
  <span aria-current="page">
    <?= $es_cargo
      ? htmlspecialchars($cabecera['titulo_original'])
      : htmlspecialchars($cabecera['nombre']) ?>
  </span>
</nav>

<!-- ═══════════════════════════════════════════════════════════
     CABECERA: ficha del cargo o persona
     ═══════════════════════════════════════════════════════════ -->
<div class="card card--accent detalle-cabecera">

<?php if ($es_cargo): ?>
  <!-- ── CARGO ──────────────────────────────────────────────── -->
  <div class="detalle-grid">
    <div class="detalle-campo">
      <span class="detalle-label">ID interno</span>
      <span class="detalle-valor"><?= (int)$cabecera['id'] ?></span>
    </div>
  </div>
  <div class="detalle-titulo-row">
    <div>
      <span class="detalle-label">Título original</span>
      <!-- INV-2 / V2: titulo_original en campo propio — siempre como aparece en la fuente -->
      <h2 class="detalle-valor-grande">
        <?= htmlspecialchars($cabecera['titulo_original']) ?>
        <?php if (strtolower($cabecera['idioma'] ?? '') === 'inglés'): ?>
        <span class="badge badge--idioma" title="Título en inglés">EN</span>
        <?php endif; ?>
        <?php if ((bool)($cabecera['simulado'] ?? 0)): ?>
        <span class="badge badge--demo" title="Cargo simulado">Simulado</span><!-- INV-8 -->
        <?php endif; ?>
      </h2>
    </div>
  </div>

  <div class="detalle-grid">

    <!-- INV-2 / V2: idioma en campo independiente -->
    <div class="detalle-campo">
      <span class="detalle-label">Idioma original</span>
      <span class="detalle-valor">
        <?= htmlspecialchars(ucfirst($cabecera['idioma'] ?? '—')) ?>
      </span>
    </div>

    <!-- INV-2 / V2: traducción en campo independiente (separado de titulo_original) -->
    <div class="detalle-campo <?= empty($cabecera['traduccion']) ? '' : 'detalle-campo--destacado' ?>">
      <span class="detalle-label">
        Traducción al <?= strtolower($cabecera['idioma'] ?? '') === 'inglés' ? 'español' : 'inglés' ?>
        <?php if (!empty($cabecera['traduccion'])): ?>
        <span class="badge badge--idioma" style="vertical-align:middle;font-size:.65rem;">
          <?= strtolower($cabecera['idioma'] ?? '') === 'inglés' ? 'ES' : 'EN' ?>
        </span>
        <?php endif; ?>
      </span>
      <span class="detalle-valor detalle-valor--traduccion">
        <?= !empty($cabecera['traduccion'])
            ? htmlspecialchars($cabecera['traduccion'])
            : '<span class="texto-vacio">Sin traducción registrada</span>' ?>
      </span>
    </div>

    <div class="detalle-campo">
      <span class="detalle-label">Familia</span>
      <span class="detalle-valor">
        <?= $cabecera['familia']
            ? '<span class="badge badge--familia">'.htmlspecialchars(ucfirst($cabecera['familia'])).'</span>'
            : '<span class="texto-vacio">—</span>' ?>
      </span>
    </div>

    <div class="detalle-campo">
      <span class="detalle-label">Nivel</span>
      <span class="detalle-valor">
        <?= $cabecera['nivel']
            ? '<span class="badge badge--nivel">'.htmlspecialchars(ucfirst($cabecera['nivel'])).'</span>'
            : '<span class="texto-vacio">—</span>' ?>
      </span>
    </div>

    <div class="detalle-campo">
      <span class="detalle-label">Sede</span>
      <span class="detalle-valor"><?= htmlspecialchars($cabecera['sede'] ?: '—') ?></span>
    </div>

    <div class="detalle-campo">
      <span class="detalle-label">Área</span>
      <span class="detalle-valor"><?= htmlspecialchars($cabecera['area'] ?: '—') ?></span>
    </div>

    <div class="detalle-campo">
      <span class="detalle-label">Organización</span>
      <span class="detalle-valor"><?= htmlspecialchars($cabecera['org_nombre'] ?? '—') ?></span>
    </div>

    <!-- Titular activo (LEFT JOIN — puede ser vacante — INV-3) -->
    <div class="detalle-campo detalle-campo--full">
      <span class="detalle-label">Titular actual</span>
      <?php if ($cabecera['titular_id']): ?>
        <span class="detalle-valor">
          <a href="?p=detalle&tipo=persona&id=<?= (int)$cabecera['titular_id'] ?>"
             class="detalle-enlace-sujeto">
            <?= htmlspecialchars($cabecera['titular_nombre']) ?>
          </a>
          <?php if ((bool)($cabecera['titular_simulada'] ?? 0)): ?>
          <!-- INV-8: identificador DEMO- visible -->
          <span class="badge badge--demo"
                title="Persona simulada (INV-8)"><?= htmlspecialchars($cabecera['titular_identificador']) ?></span>
          <?php endif; ?>
          <?php if ($cabecera['vinculo_inicio']): ?>
          <small class="texto-sutil"> · desde <?= htmlspecialchars($cabecera['vinculo_inicio']) ?></small>
          <?php endif; ?>
        </span>
      <?php else: ?>
        <!-- INV-3: cargo sin titular — no ocultar, mostrar como vacante -->
        <span class="detalle-valor">
          <span class="sin-titular-chip">Vacante — sin titular conocido</span>
          <small class="texto-sutil"> (esto no implica que el cargo no exista)</small>
        </span>
      <?php endif; ?>
    </div>

  </div><!-- /detalle-grid cargo -->

<?php else: ?>
  <!-- ── PERSONA ─────────────────────────────────────────────── -->
  <div class="detalle-titulo-row">
    <div>
      <!-- INV-8: identificador siempre visible; bandera Simulado cuando corresponde -->
      <span class="detalle-label">Identificador</span>
      <h2 class="detalle-valor-grande">
        <?= htmlspecialchars($cabecera['identificador']) ?>
        <?php if ((bool)$cabecera['simulada']): ?>
        <span class="badge badge--demo"
              title="Persona simulada (INV-8)">Simulado</span><!-- INV-8 -->
        <?php endif; ?>
      </h2>
    </div>
  </div>

  <div class="detalle-grid">

    <div class="detalle-campo">
      <span class="detalle-label">Nombre</span>
      <span class="detalle-valor detalle-valor-grande"><?= htmlspecialchars($cabecera['nombre']) ?></span>
    </div>

    <!-- Sin campos correo ni teléfono — INV-8 -->

    <!-- Cargo actual (LEFT JOIN — puede ser NULL — INV-3) -->
    <?php if ($cabecera['cargo_id']): ?>
    <div class="detalle-campo detalle-campo--full">
      <span class="detalle-label">Cargo actual</span>
      <div class="detalle-grid">
        <div class="detalle-campo">
          <span class="detalle-label">Título original</span>
          <span class="detalle-valor">
            <a href="?p=detalle&tipo=cargo&id=<?= (int)$cabecera['cargo_id'] ?>"
               class="detalle-enlace-sujeto">
              <?= htmlspecialchars($cabecera['cargo_titulo']) ?>
            </a>
          </span>
        </div>
        <div class="detalle-campo">
          <span class="detalle-label">Idioma original</span>
          <span class="detalle-valor"><?= htmlspecialchars($cabecera['cargo_idioma'] ?: '—') ?></span>
        </div>
        <div class="detalle-campo">
          <span class="detalle-label">Traducción al <?= strtolower($cabecera['cargo_idioma'] ?? '') === 'inglés' ? 'español' : 'inglés' ?></span>
          <span class="detalle-valor"><?= htmlspecialchars($cabecera['cargo_traduccion'] ?: 'Sin traducción registrada') ?></span>
        </div>
        <div class="detalle-campo">
          <span class="detalle-label">Familia / nivel</span>
          <span class="detalle-valor">
            <?php if ($cabecera['cargo_familia']): ?>
            <span class="badge badge--familia"><?= htmlspecialchars(ucfirst($cabecera['cargo_familia'])) ?></span>
            <?php endif; ?>
            <?php if ($cabecera['cargo_nivel']): ?>
            <span class="badge badge--nivel"><?= htmlspecialchars(ucfirst($cabecera['cargo_nivel'])) ?></span>
            <?php endif; ?>
          </span>
        </div>
        <?php if ($cabecera['vinculo_inicio']): ?>
        <div class="detalle-campo">
          <span class="detalle-label">Vínculo desde</span>
          <span class="detalle-valor"><?= htmlspecialchars($cabecera['vinculo_inicio']) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php else: ?>
    <!-- INV-3: persona sin cargo — no ocultar -->
    <div class="detalle-campo detalle-campo--full">
      <span class="detalle-label">Cargo actual</span>
      <span class="detalle-valor">
        <span class="sin-titular-chip">Cargo no conocido</span>
        <small class="texto-sutil"> — presencia registrada en la organización sin cargo asignado</small>
      </span>
    </div>
    <?php endif; ?>

  </div><!-- /detalle-grid persona -->

<?php endif; ?>

</div><!-- /card cabecera -->

<!-- ═══════════════════════════════════════════════════════════
     AFIRMACIONES (con historial de versiones — INV-6)
     ═══════════════════════════════════════════════════════════ -->
<div class="card">
  <div class="card__titulo">
    <span aria-hidden="true">📋</span>
    Afirmaciones registradas
    <span class="tab-count" style="margin-left:.5rem;"><?= count($afirmaciones) ?></span>
    <a href="<?= htmlspecialchars($url_p4) ?>"
       class="btn btn--turquesa btn--sm"
       style="margin-left:auto;">
      <span aria-hidden="true">➕</span> Nueva / corregir afirmación (P4)
    </a>
  </div>

<?php if (!$afirmaciones): ?>
  <div class="alerta alerta--aviso" role="status">
    <span class="alerta__icono">📭</span>
    <span>No hay afirmaciones registradas para este <?= $tipo ?>. 
    <a href="<?= htmlspecialchars($url_p4) ?>">Registrar la primera afirmación →</a></span>
  </div>

<?php else: ?>

  <!-- Aviso sobre Sugerido por PREVERIX (INV-5) -->
  <?php $hay_sugerido = array_filter($afirmaciones, fn($a) => $a['evidencia_mostrar'] === 'Sugerido por PREVERIX'); ?>
  <?php if ($hay_sugerido): ?>
  <div class="alerta alerta--info" style="margin-bottom:1rem;" role="note">
    <span class="alerta__icono">ℹ️</span>
    <span>Las afirmaciones marcadas <span class="badge badge--sugerido">✦ Sugerido</span>
    son <strong>inferencias del sistema</strong>, no hechos verificados (INV-5).</span>
  </div>
  <?php endif; ?>

  <!-- Tabla de afirmaciones -->
  <?php
  // Separar vigentes de históricas para agruparlas visualmente
  $vigentes   = array_filter($afirmaciones, fn($a) => !$a['historico']);
  $historicas = array_filter($afirmaciones, fn($a) =>  $a['historico']);
  ?>

  <?php if ($vigentes): ?>
  <h3 class="seccion-label" style="margin-bottom:.75rem;">Vigentes</h3>
  <div class="afirmaciones-lista">
  <?php foreach ($vigentes as $af):
      $resaltar = ($af_id_resaltar > 0 && (int)$af['id'] === $af_id_resaltar);
  ?>
    <div class="af-card <?= $resaltar ? 'af-card--resaltada' : '' ?>"
         id="af-<?= (int)$af['id'] ?>">

      <!-- Fila superior: atributo + valor + badges -->
      <div class="af-header">
        <span class="af-atributo"><?= htmlspecialchars($af['atributo']) ?></span>
        <!-- Evidencia INV-5 / R-04 -->
        <span class="badge <?= badge_ev_cls($af['evidencia_mostrar']) ?>"
              <?= $af['evidencia_mostrar'] === 'Sugerido por PREVERIX'
                  ? 'title="Inferencia del sistema — no es un hecho verificado"' : '' ?>>
          <?= htmlspecialchars(etiq_ev($af['evidencia_mostrar'])) ?>
        </span>
        <?php if ($af['evidencia_degradada']): ?>
        <span class="badge badge--aviso"
              title="Estado original: Confirmado por el cliente. Degradado porque la fuente no es oficial del cliente (INV-5 / R-04).">
          ⬇ Degradado
        </span>
        <?php endif; ?>
        <!-- Vigencia INV-4 -->
        <span class="badge <?= badge_vig_cls($af['vigencia_mostrar']) ?>">
          <?= htmlspecialchars($af['vigencia_mostrar']) ?>
          <?php if ($af['vigencia_forzada']): ?>
          <span title="Vigencia Pendiente porque la fecha del dato no está disponible (INV-4)">⚠</span>
          <?php endif; ?>
        </span>
        <!-- Versión INV-6 -->
        <span class="af-version">v<?= (int)$af['version'] ?></span>
      </div>

      <!-- Valor -->
      <div class="af-valor"><?= htmlspecialchars($af['valor']) ?></div>

      <!-- Cita literal -->
      <?php if ($af['texto_literal']): ?>
      <blockquote class="af-cita">
        <span class="af-cita-icono" aria-hidden="true">❝</span>
        <?= htmlspecialchars($af['texto_literal']) ?>
      </blockquote>
      <?php endif; ?>

      <!-- Fuente (INV-1: siempre existe) -->
      <div class="af-fuente">
        <span class="detalle-label">Fuente</span>
        <span>
          <?php if ($af['fuente_enlace']): ?>
          <a href="<?= htmlspecialchars($af['fuente_enlace']) ?>"
             target="_blank" rel="noopener noreferrer"
             class="fuente-enlace">
            <?= htmlspecialchars($af['fuente_autor'] ?: 'Ver fuente') ?> ↗
          </a>
          <?php else: ?>
          <?= htmlspecialchars($af['fuente_autor'] ?: '—') ?>
          <?php endif; ?>
          <span class="badge badge--azul"><?= htmlspecialchars($af['fuente_tipo']) ?></span>
          <?php if ($af['fuente_seccion']): ?>
          <span class="texto-sutil"> · <?= htmlspecialchars($af['fuente_seccion']) ?></span>
          <?php endif; ?>
          <?php if ((bool)($af['fuente_simulada'] ?? 0)): ?>
          <span class="badge badge--demo" title="Fuente simulada (INV-8)">Simulado</span>
          <?php endif; ?>
        </span>

        <!-- Fechas INV-4 -->
        <div class="af-fechas">
          <span>
            <span class="detalle-label">F. consulta</span>
            <?= htmlspecialchars($af['fecha_consulta']) ?>
            <!-- INV-4: fecha_consulta NOT NULL en BD, siempre disponible -->
          </span>
          <span>
            <span class="detalle-label">F. dato</span>
            <?php if ($af['fecha_dato']): ?>
              <?= htmlspecialchars($af['fecha_dato']) ?>
            <?php else: ?>
              <span class="texto-vacio">No publicada</span>
              <span class="badge badge--aviso" style="font-size:.65rem;"
                    title="Sin fecha del dato → vigencia Pendiente (INV-4)">→ Pendiente</span>
            <?php endif; ?>
          </span>
        </div>
      </div>

      <!-- Cadena de versiones (INV-6) si esta af tiene anterior_id o hay versiones posteriores -->
      <?php if ($af['version'] > 1 || $af['anterior_id'] !== null): ?>
      <details class="af-historial">
        <summary>
          <span aria-hidden="true">🕒</span>
          Historial de versiones (INV-6)
        </summary>
        <?php
        $cadena = cadena_versiones($pdo, (int)$af['id']);
        if ($cadena):
        ?>
        <ol class="historial-lista">
          <?php foreach ($cadena as $ver): ?>
          <li class="<?= $ver['historico'] ? 'historial-item--old' : 'historial-item--actual' ?>">
            <span class="af-version">v<?= (int)$ver['version'] ?></span>
            <span><?= htmlspecialchars($ver['valor']) ?></span>
            <small class="texto-sutil"> · <?= htmlspecialchars($ver['fecha_consulta']) ?></small>
            <?php if ($ver['historico']): ?>
            <span class="badge badge--historica">Histórica v<?= (int)$ver['version'] ?></span>
            <?php else: ?>
            <span class="badge badge--vigente">Actual</span>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php else: ?>
        <p class="texto-sutil">No se pudo recuperar la cadena completa.</p>
        <?php endif; ?>
      </details>
      <?php endif; ?>

      <!-- Acciones de la afirmación -->
      <div class="af-acciones">
        <a href="?p=afirmacion&modo=corregir&af_id=<?= (int)$af['id'] ?>&tipo=<?= $tipo ?>&id=<?= $id ?>"
           class="btn btn--outline btn--sm">
          ✏️ Corregir (P4)
        </a>
        <a href="#af-<?= (int)$af['id'] ?>"
           class="btn btn--outline btn--sm"
           aria-label="Enlace directo a esta afirmación">
          🔗 Enlace
        </a>
      </div>

    </div><!-- /af-card -->
  <?php endforeach; ?>
  </div><!-- /afirmaciones-lista vigentes -->
  <?php endif; ?>

  <!-- ── Afirmaciones históricas (INV-6) ──────────────────── -->
  <?php if ($historicas): ?>
  <details class="historicas-bloque" <?= $af_id_resaltar && in_array($af_id_resaltar, array_column(iterator_to_array((function() use($historicas){ foreach($historicas as $h) yield $h; })()), 'id')) ? 'open' : '' ?>>
    <summary class="historicas-summary">
      <span aria-hidden="true">🕒</span>
      Afirmaciones históricas — versiones anteriores (INV-6)
      <span class="tab-count"><?= count($historicas) ?></span>
    </summary>
    <div class="alerta alerta--info" style="margin:.75rem 0 1rem;" role="note">
      <span class="alerta__icono">ℹ️</span>
      <span>Estas afirmaciones fueron <strong>superadas por una versión posterior</strong>
      y se conservan como históricas sin modificación (INV-6 / R-16).
      No son editables.</span>
    </div>
    <div class="afirmaciones-lista">
    <?php foreach ($historicas as $af): ?>
      <div class="af-card af-card--historica" id="af-<?= (int)$af['id'] ?>">
        <div class="af-header">
          <span class="af-atributo"><?= htmlspecialchars($af['atributo']) ?></span>
          <span class="badge <?= badge_ev_cls($af['evidencia_mostrar']) ?>">
            <?= htmlspecialchars(etiq_ev($af['evidencia_mostrar'])) ?>
          </span>
          <span class="badge badge--historica">
            🕒 Histórica v<?= (int)$af['version'] ?>
          </span>
        </div>
        <div class="af-valor"><?= htmlspecialchars($af['valor']) ?></div>
        <?php if ($af['texto_literal']): ?>
        <blockquote class="af-cita">
          <span class="af-cita-icono" aria-hidden="true">❝</span>
          <?= htmlspecialchars($af['texto_literal']) ?>
        </blockquote>
        <?php endif; ?>
        <div class="af-fuente">
          <span class="detalle-label">Fuente</span>
          <span>
            <?php if ($af['fuente_enlace']): ?>
            <a href="<?= htmlspecialchars($af['fuente_enlace']) ?>"
               target="_blank" rel="noopener noreferrer" class="fuente-enlace">
              <?= htmlspecialchars($af['fuente_autor'] ?: 'Ver fuente') ?> ↗
            </a>
            <?php else: ?>
            <?= htmlspecialchars($af['fuente_autor'] ?: '—') ?>
            <?php endif; ?>
            <span class="badge badge--azul"><?= htmlspecialchars($af['fuente_tipo']) ?></span>
            <?php if ($af['fuente_seccion']): ?>
            <span class="texto-sutil"> · <?= htmlspecialchars($af['fuente_seccion']) ?></span>
            <?php endif; ?>
            <?php if ((bool)($af['fuente_simulada'] ?? 0)): ?>
            <span class="badge badge--demo" title="Fuente simulada (INV-8)">Simulado</span>
            <?php endif; ?>
          </span>
          <div class="af-fechas">
            <span>
              <span class="detalle-label">Vigencia</span>
              <span class="badge <?= badge_vig_cls($af['vigencia_mostrar']) ?>">
                <?= htmlspecialchars($af['vigencia_mostrar']) ?>
              </span>
            </span>
            <span>
              <span class="detalle-label">F. consulta</span>
              <?= htmlspecialchars($af['fecha_consulta']) ?>
            </span>
            <span>
              <span class="detalle-label">F. dato</span>
              <?php if ($af['fecha_dato']): ?>
                <?= htmlspecialchars($af['fecha_dato']) ?>
              <?php else: ?>
                <span class="texto-vacio">No publicada</span>
                <span class="badge badge--aviso" style="font-size:.65rem;"
                      title="Fecha del dato no disponible">Vigencia pendiente</span>
              <?php endif; ?>
            </span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </details>
  <?php endif; ?>

<?php endif; // fin if afirmaciones ?>

</div><!-- /card afirmaciones -->

<!-- ── Navegación inferior ────────────────────────────────── -->
<div class="btn-row" style="margin-top:.5rem;">
  <a href="<?= htmlspecialchars($url_retorno) ?>" class="btn btn--outline">
    <span aria-hidden="true">←</span> Volver al Directorio
  </a>
  <a href="<?= htmlspecialchars($url_p4) ?>" class="btn btn--turquesa">
    <span aria-hidden="true">➕</span> Nueva afirmación (P4)
  </a>
</div>