<?php
$reglas_vr = [
    'VR-1' => ['Esquema JSON', 'Valida la estructura, los tipos y los valores permitidos antes de procesar una respuesta.'],
    'VR-2' => ['Literalidad', 'Normaliza espacios y comprueba que la cita no vacía exista en el texto fuente.'],
    'VR-3' => ['Inferencias', 'Asigna “Sugerido por PREVERIX” ante inferencia o título no literal; conserva prioridad sobre la fuente.'],
    'VR-4' => ['Evidencia y vigencia', 'PHP asigna evidencia según el tipo de fuente; sin fecha del dato, la vigencia queda Pendiente.'],
    'VR-5' => ['Experiencia y vacantes', 'Evita convertir experiencia pasada en cargo actual; una vacante no vincula una persona.'],
    'VR-6' => ['Instrucciones incrustadas', 'Contrasta instrucciones reportadas y comprobaciones de seguridad; descarta citas afectadas.'],
    'VR-7' => ['Idempotencia', 'Evita repetir propuestas con misma huella por fuente, también al reprocesar una fuente.'],
    'VR-8' => ['Registro de descartes', 'Guarda fuente, contenido, regla aplicada y motivo dentro de la transacción.'],
];
$conteos_reglas = [];
foreach ($pdo->query(
    'SELECT regla_vr, COUNT(*) AS cantidad
     FROM afirmacion_descartada
     GROUP BY regla_vr'
)->fetchAll() as $fila) {
    $conteos_reglas[$fila['regla_vr']] = (int)$fila['cantidad'];
}
?>
<header class="pantalla-header"><div><h1>Verificador determinista</h1><p>Las reglas se ejecutan en PHP; no se delegan al modelo.</p></div></header>
<div class="extractor-principle">
  <span class="extractor-principle__mark" aria-hidden="true">✓</span>
  <div><strong>La IA propone y el código decide.</strong><p>Los contadores muestran descartes registrados por regla. Un cero significa que no hay descartes de esa regla registrados; no significa que la regla haya sido probada o aprobada.</p></div>
</div>
<section class="rule-grid" aria-label="Ocho reglas VR">
  <?php foreach ($reglas_vr as $codigo => $regla): ?>
    <article class="rule-card">
      <div class="rule-card__head"><h3><?= htmlspecialchars($codigo . ' · ' . $regla[0], ENT_QUOTES, 'UTF-8') ?></h3><span class="rule-count"><?= (int)($conteos_reglas[$codigo] ?? 0) ?> descartes registrados</span></div>
      <p><?= htmlspecialchars($regla[1], ENT_QUOTES, 'UTF-8') ?></p>
    </article>
  <?php endforeach; ?>
</section>
<section class="card" style="margin-top:1rem">
  <h2 class="card__titulo">Alcance del verificador</h2>
  <p>No crea personas, cargos ni vínculos durante la extracción. Las propuestas validadas se conservan en revisión; los descartes quedan auditables. La ejecución de cada regla debe demostrarse con pruebas reales y no se marca automáticamente.</p>
  <a class="btn btn--outline btn--sm" href="?p=descartes">Consultar descartes registrados →</a>
</section>
