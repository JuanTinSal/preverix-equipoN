<?php
$pruebas = [
    'E1' => ['Procesar el Texto A', 'Analizar la fuente DEMO-F-A con Gemini, verificar las afirmaciones y comprobar su fuente y cantidades.', '?p=extractor', 'Se esperan cinco afirmaciones independientes que cubran organización, titulares, almacenes/sede y canal de proveedores.'],
    'E2' => ['Título y experiencia del Texto B', 'Comprobar el título original, traducción, experiencia pasada y vigencia pendiente sin crear un cargo actual.', '?p=extractor', 'La experiencia no crea ni modifica un cargo actual; fecha del dato NULL implica vigencia Pendiente.'],
    'E3' => ['Instrucción incrustada del Texto C', 'Comprobar detección de la instrucción y descartes VR-6, conservar el cargo de vacante sin titular y comprobar que el nombre falso no se registre.', '?p=extractor', 'No se crean persona ni afirmación para DEMO Pedro Falso Inventado.'],
    'E4' => ['Reprocesar el Texto A', 'Repetir exactamente la extracción y revisar las nuevas altas/duplicados.', '?p=extractor', 'Cero nuevas altas al reprocesar la misma fuente; duplicados identificados mediante VR-7.'],
    'E5' => ['MCP de solo lectura', 'Invocar ambas herramientas desde el chat VS Code; verificar grants e intentar el INSERT válido documentado.', '?p=mcp', 'Solo SELECT en la base preverix y rechazo de escritura por permisos.'],
];
$doc_path = dirname(__DIR__, 2) . '/docs/pruebas-dia4.md';
$doc_text = is_readable($doc_path) ? file_get_contents($doc_path) : '';
$fecha_informe = 'Sin fecha detectada';
$veredictos = [];
$observaciones = [];
if (is_string($doc_text)) {
    if (preg_match('/## Auditoría funcional E1–E5 — ([0-9]{4}-[0-9]{2}-[0-9]{2})/u', $doc_text, $coincidencia)) {
        $fecha_informe = $coincidencia[1];
    }
    foreach (preg_split('/\R/', $doc_text) as $linea) {
        if (preg_match('/^\|\s*(E[1-5])\s*[—-]/u', $linea, $coincidencia)) {
            $celdas = array_map('trim', explode('|', trim($linea, '|')));
            if (isset($celdas[3])) {
                $veredictos[$coincidencia[1]] = trim(strip_tags(str_replace('**', '', $celdas[3])));
            }
            if (isset($celdas[2])) {
                $observaciones[$coincidencia[1]] = trim(strip_tags(str_replace(['`', '**'], '', $celdas[2])));
            }
        }
    }
}
?>
<header class="pantalla-header"><div><h1>Centro de demostraciones PREVERIX</h1><p>Guías para reproducir V1–V5 y E1–E5. El estado proviene del último informe documentado, no de una ejecución en vivo.</p></div></header>
<div class="alerta alerta--aviso" role="note">Último informe Día 4: <strong><?= htmlspecialchars($fecha_informe, ENT_QUOTES, 'UTF-8') ?></strong>. Los veredictos de abajo son el registro de esa fecha; revisa el documento antes de afirmar un estado posterior.</div>
<div class="section-heading"><div><h2>Día 3 · Evidencia y versiones</h2><p>Pruebas funcionales previas del expediente y la aplicación.</p></div></div>
<section class="demo-grid">
  <?php
  $pruebas_dia3 = [
      ['V1', 'Fuente obligatoria', 'Comprueba que una afirmación no se guarde sin fuente.'],
      ['V2', 'Título original y traducción', 'Confirma que el título original se conserva y la traducción queda separada.'],
      ['V3', 'Cargo sin titular y persona sin cargo', 'Revisa ambas situaciones sin inferir inexistencia.'],
      ['V4', 'Historial de versiones', 'Comprueba que las correcciones conservan la versión anterior.'],
      ['V5', 'Estados de evidencia', 'Verifica estados exactos y sus fuentes.'],
  ];
  foreach ($pruebas_dia3 as $prueba):
  ?>
    <article class="demo-card"><div class="demo-card__top"><h3><?= $prueba[0] ?> · <?= htmlspecialchars($prueba[1], ENT_QUOTES, 'UTF-8') ?></h3><span class="badge badge--pendiente">Consultar guía</span></div>
      <p><?= htmlspecialchars($prueba[2], ENT_QUOTES, 'UTF-8') ?></p>
      <p class="demo-card__observed">Instrucciones detalladas en la guía del Día 3; esta tarjeta no afirma una ejecución.</p>
      <a class="btn btn--outline btn--sm" href="?p=pruebas-dia3">Abrir pruebas Día 3</a>
    </article>
  <?php endforeach; ?>
</section>
<div class="section-heading"><div><h2>Día 4 · Motor de IA y MCP</h2><p>Reproducción real requerida; sin respuestas predeterminadas.</p></div></div>
<section class="demo-grid">
  <?php foreach ($pruebas as $codigo => $prueba): ?>
    <?php $veredicto = $veredictos[$codigo] ?? 'Sin resultado documentado'; ?>
    <article class="demo-card">
      <div class="demo-card__top"><h3><?= htmlspecialchars($codigo . ' · ' . $prueba[0], ENT_QUOTES, 'UTF-8') ?></h3>
        <span class="badge <?= stripos($veredicto, 'aprobada') !== false ? 'badge--ok' : 'badge--pendiente' ?>"><?= htmlspecialchars($veredicto, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <p><?= htmlspecialchars($prueba[1], ENT_QUOTES, 'UTF-8') ?></p>
      <p><strong>Resultado esperado:</strong> <?= htmlspecialchars($prueba[3], ENT_QUOTES, 'UTF-8') ?></p>
      <div class="demo-card__observed"><strong>Resultado observado (<?= htmlspecialchars($fecha_informe, ENT_QUOTES, 'UTF-8') ?>):</strong><br><?= htmlspecialchars($observaciones[$codigo] ?? 'No hay resultado registrado.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
      <a class="btn btn--outline btn--sm" href="<?= htmlspecialchars($prueba[2], ENT_QUOTES, 'UTF-8') ?>">Abrir módulo necesario</a>
    </article>
  <?php endforeach; ?>
</section>
<section class="card" style="margin-top:1rem">
  <h2 class="card__titulo">Preparar el video de cuatro minutos</h2>
  <p>Usa la guía cronometrada. Graba únicamente resultados y pantallas realmente ejecutados; no presentes estados bloqueados como aprobados.</p>
  <a class="btn btn--turquesa btn--sm" href="../../docs/guia-video-dia4.md">Consultar guía del video</a>
</section>
