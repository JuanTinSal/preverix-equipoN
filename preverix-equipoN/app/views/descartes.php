<?php
$descartes = $pdo->query(
    'SELECT d.id, d.codigo_demo, d.simulada, d.candidato, d.texto_literal,
            d.motivo, d.regla_vr, d.creado_en, f.codigo AS fuente_codigo
     FROM afirmacion_descartada d
     JOIN fuente f ON f.id = d.fuente_id
     ORDER BY d.creado_en DESC, d.id DESC'
)->fetchAll();
$esc_descarte = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<header class="pantalla-header"><div><h1>Registro de descartes</h1><p>Contenido rechazado, regla VR y motivo persistidos por el verificador.</p></div></header>
<div class="alerta alerta--info" role="note">Los textos de fuentes, incluidos los simulados, se muestran únicamente como datos no confiables. No se ejecutan instrucciones aquí.</div>
<?php if ($descartes === []): ?>
  <div class="card empty-state"><h2>Sin descartes registrados</h2><p>Cuando el verificador rechace una propuesta, quedará registrada aquí con fuente y motivo. Este estado no indica que las reglas hayan sido aprobadas.</p></div>
<?php else: ?>
  <div class="section-heading"><div><h2><?= count($descartes) ?> registros</h2><p>Ordenados por fecha de persistencia.</p></div></div>
  <?php foreach ($descartes as $descarte): ?>
    <?php
    $candidato = json_decode((string)$descarte['candidato'], true);
    $resumen = is_array($candidato)
        ? trim(implode(' · ', array_filter([
            $candidato['sujeto'] ?? null,
            $candidato['atributo'] ?? null,
            $candidato['valor'] ?? null,
        ], static fn($valor): bool => is_string($valor) && $valor !== '')))
        : '';
    ?>
    <article class="discard-card">
      <div class="discard-card__head">
        <span class="badge badge--error"><?= $esc_descarte($descarte['regla_vr']) ?></span>
        <?php if ((int)$descarte['simulada'] === 1): ?><span class="badge badge--demo"><?= $esc_descarte($descarte['codigo_demo'] ?: 'DEMO-') ?> · Simulado</span><?php endif; ?>
        <span class="texto-sutil"><?= $esc_descarte($descarte['fuente_codigo']) ?> · <?= $esc_descarte($descarte['creado_en']) ?></span>
      </div>
      <?php if ($resumen !== ''): ?><h2><?= $esc_descarte($resumen) ?></h2><?php endif; ?>
      <?php if (!empty($descarte['texto_literal'])): ?><blockquote><?= $esc_descarte($descarte['texto_literal']) ?></blockquote><?php endif; ?>
      <p><strong>Motivo:</strong> <?= $esc_descarte($descarte['motivo']) ?></p>
      <?php if ($resumen === '' && empty($descarte['texto_literal'])): ?>
        <details><summary>Ver candidato de origen</summary><pre><?= $esc_descarte($descarte['candidato']) ?></pre></details>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
