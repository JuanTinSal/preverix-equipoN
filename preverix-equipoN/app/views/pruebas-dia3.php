<?php
/**
 * Datos e instrucciones para demostrar V1-V5 con registros reales de MySQL.
 */

$expediente = $pdo->query(
    'SELECT e.id, e.organizacion_id, o.razon_social
     FROM expediente e
     JOIN organizacion o ON o.id = e.organizacion_id
     ORDER BY e.id
     LIMIT 1'
)->fetch();
$expediente_id = $expediente ? (int)$expediente['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT id, titulo_original, idioma, traduccion
     FROM cargo
     WHERE idioma = ? AND traduccion IS NOT NULL AND traduccion <> ''
     ORDER BY id
     LIMIT 1"
);
$stmt->execute(['inglés']);
$cargo_bilingue = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT c.id, c.titulo_original
     FROM cargo c
     WHERE c.organizacion_id = ?
       AND NOT EXISTS (
           SELECT 1 FROM vinculo v
           WHERE v.cargo_id = c.id
             AND (v.fin IS NULL OR v.fin >= CURDATE())
       )
     ORDER BY c.id
     LIMIT 1'
);
$stmt->execute([$expediente ? (int)$expediente['organizacion_id'] : 0]);
$cargo_sin_titular = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT p.id, p.identificador, p.nombre
     FROM persona p
     WHERE NOT EXISTS (
         SELECT 1 FROM vinculo v
         WHERE v.persona_id = p.id
           AND v.cargo_id IS NOT NULL
     )
     ORDER BY p.id
     LIMIT 1'
);
$stmt->execute();
$persona_sin_cargo = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT a.id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor,
            a.version, a.evidencia, a.vigencia, f.simulada AS fuente_simulada
     FROM afirmacion a
     JOIN fuente f ON f.id = a.fuente_id
     WHERE a.sujeto_tipo = 'cargo'
       AND a.version = 1
       AND a.historico = 0
       AND a.atributo = 'responsabilidad'
       AND f.fecha_dato IS NOT NULL
       AND NOT EXISTS (
           SELECT 1 FROM afirmacion sucesora WHERE sucesora.anterior_id = a.id
       )
     ORDER BY a.id
     LIMIT 1"
);
$stmt->execute();
$afirmacion_v4 = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT a.id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor,
            a.evidencia, a.vigencia, a.version, f.autor AS fuente_autor,
            f.tipo AS fuente_tipo, f.simulada AS fuente_simulada,
            f.fecha_dato, c.simulado AS cargo_simulado,
            c.titulo_original AS cargo_titulo,
            p.identificador, p.nombre AS persona_nombre,
            p.simulada AS persona_simulada
     FROM afirmacion a
     JOIN fuente f ON f.id = a.fuente_id
     LEFT JOIN cargo c ON a.sujeto_tipo = 'cargo' AND c.id = a.sujeto_id
     LEFT JOIN persona p ON a.sujeto_tipo = 'persona' AND p.id = a.sujeto_id
     WHERE a.evidencia = 'Confirmado por el cliente'
       AND a.historico = 0
       AND f.tipo = 'oficial del cliente'
       AND f.simulada = 0
       AND a.sujeto_tipo IN ('cargo', 'persona')
     ORDER BY a.id DESC
     LIMIT 1"
);
$stmt->execute();
$afirmacion_confirmada = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT a.id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor,
            a.evidencia, a.vigencia, a.version, f.autor AS fuente_autor,
            f.simulada AS fuente_simulada, f.fecha_dato,
            p.identificador, p.nombre AS persona_nombre,
            p.simulada AS persona_simulada
     FROM afirmacion a
     JOIN fuente f ON f.id = a.fuente_id
     JOIN persona p ON a.sujeto_tipo = 'persona' AND p.id = a.sujeto_id
     WHERE a.evidencia = 'Sugerido por PREVERIX'
       AND a.historico = 0
       AND f.simulada = 1
       AND p.simulada = 1
     ORDER BY a.id
     LIMIT 1"
);
$stmt->execute();
$afirmacion_sugerida = $stmt->fetch();

$url_p4 = '?p=afirmacion';
$url_p2 = '?p=directorio';
$url_cargo_bilingue = $cargo_bilingue
    ? '?p=detalle&tipo=cargo&id=' . (int)$cargo_bilingue['id']
    : $url_p2;
$url_cargo_sin_titular = $cargo_sin_titular
    ? '?p=detalle&tipo=cargo&id=' . (int)$cargo_sin_titular['id']
    : $url_p2;
$url_persona_sin_cargo = $persona_sin_cargo
    ? '?p=detalle&tipo=persona&id=' . (int)$persona_sin_cargo['id']
    : $url_p2;
$url_v4 = $afirmacion_v4
    ? '?p=afirmacion&modo=corregir&af_id=' . (int)$afirmacion_v4['id']
        . '&tipo=cargo&id=' . (int)$afirmacion_v4['sujeto_id']
    : $url_p4;

$url_confirmada = $afirmacion_confirmada
    ? '?p=detalle&tipo=' . rawurlencode($afirmacion_confirmada['sujeto_tipo'])
        . '&id=' . (int)$afirmacion_confirmada['sujeto_id']
        . '&af_id=' . (int)$afirmacion_confirmada['id']
    : $url_p2;
$url_sugerida = $afirmacion_sugerida
    ? '?p=detalle&tipo=persona&id=' . (int)$afirmacion_sugerida['sujeto_id']
        . '&af_id=' . (int)$afirmacion_sugerida['id']
    : $url_p2;

$v1_sql = sprintf(
    "INSERT INTO afirmacion\n"
    . "    (fuente_id, expediente_id, sujeto_tipo, sujeto_id, atributo, valor,\n"
    . "     texto_literal, evidencia, vigencia, version, anterior_id, historico)\n"
    . "VALUES\n"
    . "    (NULL, %d, 'cargo', %d, 'prueba_v1_sin_fuente',\n"
    . "     'DEMO V1: intento sin fuente',\n"
    . "     'DEMO: cita de prueba; no es un dato factual',\n"
    . "     'Pendiente', 'Pendiente', 1, NULL, 0);",
    $expediente_id,
    $cargo_sin_titular ? (int)$cargo_sin_titular['id'] : 1
);
?>

<div class="pantalla-header">
  <span class="pantalla-header__icono" aria-hidden="true">🧪</span>
  <div>
    <h1>Pruebas Día 3</h1>
    <p>Guía dinámica V1–V5 · Ejemplos consultados en MySQL al cargar esta página.</p>
  </div>
</div>

<div class="alerta alerta--info" role="note">
  Estos enlaces no ejecutan ni aprueban pruebas automáticamente. Los valores visibles
  provienen de consultas a la base de datos. Las afirmaciones sugeridas y las fuentes
  DEMO están identificadas como simuladas, no como hechos.
</div>

<section class="card">
  <div class="card__titulo">V1 · Rechazo sin fuente</div>
  <p>En P4 selecciona un sujeto, completa atributo, valor y cita, deja Fuente sin seleccionar
     y pulsa <strong>Registrar afirmación</strong>. El servidor debe mostrar “La fuente es
     obligatoria” y no guardar una fila.</p>
  <p><a class="btn btn--turquesa" href="<?= htmlspecialchars($url_p4) ?>">Abrir P4</a></p>
  <details>
    <summary>INSERT exacto para probar el rechazo en phpMyAdmin</summary>
    <p>Ejecuta esta consulta en la base <code>preverix</code>. Se espera un error de
       restricción NOT NULL/FK para <code>fuente_id</code>; no debe insertar una fila.</p>
    <pre><code><?= htmlspecialchars($v1_sql) ?></code></pre>
  </details>
</section>

<section class="card">
  <div class="card__titulo">V2 · Título original y traducción separada</div>
  <?php if ($cargo_bilingue): ?>
  <p>Cargo #<?= (int)$cargo_bilingue['id'] ?>:
     título original <strong><?= htmlspecialchars($cargo_bilingue['titulo_original']) ?></strong>
     (<?= htmlspecialchars($cargo_bilingue['idioma']) ?>);
     traducción <strong><?= htmlspecialchars($cargo_bilingue['traduccion']) ?></strong>.</p>
  <a class="btn btn--outline" href="<?= htmlspecialchars($url_cargo_bilingue) ?>">Abrir detalle P3</a>
  <?php else: ?>
  <p>No hay un cargo bilingüe disponible en la base actual.</p>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card__titulo">V3 · Cargo sin titular y persona sin cargo conocido</div>
  <?php if ($cargo_sin_titular): ?>
  <p>Cargo #<?= (int)$cargo_sin_titular['id'] ?> ·
     <?= htmlspecialchars($cargo_sin_titular['titulo_original']) ?>: sin vínculo activo a titular.</p>
  <a class="btn btn--outline" href="<?= htmlspecialchars($url_cargo_sin_titular) ?>">Abrir cargo en P3</a>
  <?php else: ?>
  <p>No se encontró un cargo sin titular activo.</p>
  <?php endif; ?>
  <?php if ($persona_sin_cargo): ?>
  <p>Persona #<?= (int)$persona_sin_cargo['id'] ?> ·
     <?= htmlspecialchars($persona_sin_cargo['identificador']) ?> ·
     <?= htmlspecialchars($persona_sin_cargo['nombre']) ?>: sin cargo conocido.</p>
  <a class="btn btn--outline" href="<?= htmlspecialchars($url_persona_sin_cargo) ?>">Abrir persona en P3</a>
  <?php else: ?>
  <p>No se encontró una persona sin cargo conocido.</p>
  <?php endif; ?>
  <p><a href="<?= htmlspecialchars($url_p2) ?>">Ver ambos casos en P2</a></p>
</section>

<section class="card">
  <div class="card__titulo">V4 · Corregir y conservar versiones</div>
  <?php if ($afirmacion_v4): ?>
  <p>Afirmación #<?= (int)$afirmacion_v4['id'] ?>, versión <?= (int)$afirmacion_v4['version'] ?>,
     cargo #<?= (int)$afirmacion_v4['sujeto_id'] ?> ·
     <?= htmlspecialchars($afirmacion_v4['atributo']) ?>:
     “<?= htmlspecialchars($afirmacion_v4['valor']) ?>”. La fuente tiene fecha del dato;
     puede guardarse una versión nueva sin forzar Pendiente por falta de fecha.</p>
  <p>En P4 modifica el valor y la cita de demostración identificándolos como DEMO, conserva
     la fuente simulada y elige evidencia Pendiente. Al guardar, verifica en P3 la v2 vigente
     y la v1 histórica; no uses la prueba para registrar hechos reales.</p>
  <a class="btn btn--turquesa" href="<?= htmlspecialchars($url_v4) ?>">Abrir corrección P4</a>
  <?php else: ?>
  <p>No hay una afirmación versión 1 disponible para corregir.</p>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card__titulo">V5 · Confirmado frente a sugerido</div>
  <?php if ($afirmacion_confirmada): ?>
  <?php
    $sujeto_confirmado = $afirmacion_confirmada['cargo_titulo']
        ?: trim(($afirmacion_confirmada['identificador'] ?? '') . ' '
            . ($afirmacion_confirmada['persona_nombre'] ?? ''));
  ?>
  <p><span class="badge badge--confirmado">Confirmado por el cliente</span>
     · Afirmación #<?= (int)$afirmacion_confirmada['id'] ?> ·
     <?= htmlspecialchars($sujeto_confirmado) ?> ·
     fuente oficial <?= htmlspecialchars($afirmacion_confirmada['fuente_autor']) ?>,
     no simulada. Vigencia: <?= htmlspecialchars($afirmacion_confirmada['vigencia']) ?>.</p>
  <a class="btn btn--outline" href="<?= htmlspecialchars($url_confirmada) ?>">Ver evidencia confirmada en P3</a>
  <?php else: ?>
  <p>No hay una afirmación confirmada por cliente con fuente oficial y no simulada.</p>
  <?php endif; ?>

  <?php if ($afirmacion_sugerida): ?>
  <p><span class="badge badge--sugerido">Sugerido por PREVERIX · no es un hecho</span>
     · Afirmación #<?= (int)$afirmacion_sugerida['id'] ?> ·
     <?= htmlspecialchars($afirmacion_sugerida['identificador']) ?> ·
     <?= htmlspecialchars($afirmacion_sugerida['persona_nombre']) ?> ·
     fuente <?= htmlspecialchars($afirmacion_sugerida['fuente_autor']) ?> marcada
     <span class="badge badge--demo">Simulado</span>.
     Vigencia: <?= htmlspecialchars($afirmacion_sugerida['vigencia']) ?>.</p>
  <a class="btn btn--outline" href="<?= htmlspecialchars($url_sugerida) ?>">Ver sugerencia y fuente en P3</a>
  <?php else: ?>
  <p>No hay una sugerencia sobre una persona simulada asociada a una fuente simulada.</p>
  <?php endif; ?>
  <p>La sugerencia es una hipótesis del sistema, no autoridad de compra ni contacto confirmado.</p>
</section>
