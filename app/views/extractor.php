<?php
/**
 * Extractor IA: el modelo propone; el verificador decide qué pasa a revisión.
 */

require_once __DIR__ . '/../config/gemini.php';
require_once __DIR__ . '/../src/extractor.php';

$mensaje = null;
$tipo_mensaje = 'aviso';
$demo_codigo_cargado = isset($_GET['demo_codigo']) && is_string($_GET['demo_codigo'])
    ? substr($_GET['demo_codigo'], 0, 60) : '';
$demo_fuente = null;
if ($demo_codigo_cargado !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $cargar_demo = $pdo->prepare('SELECT id, contenido, simulada FROM fuente WHERE codigo = ? LIMIT 1');
    $cargar_demo->execute([$demo_codigo_cargado]);
    $demo_fuente = $cargar_demo->fetch();
    if ($demo_fuente && (int)$demo_fuente['simulada'] === 1) {
        $_GET['demo_cargado'] = '1';
    } else {
        $demo_fuente = null;
    }
}
$fuente_id = (int)($_POST['fuente_id'] ?? ($demo_fuente['id'] ?? 0));
$texto_fuente = (string)($_POST['texto'] ?? ($demo_fuente['contenido'] ?? ''));
$resultado = null;
$conteos = [
    'propuestas' => 0,
    'aceptadas' => 0,
    'descartadas' => 0,
    'nuevas_altas' => 0,
    'duplicados' => 0,
];
$aceptadas = [];
$descartadas = [];
$instrucciones_detectadas = [];
$fuente_seleccionada = null;

$fuentes = $pdo->query(
    'SELECT id, codigo, autor, enlace_documento, contenido, fecha_consulta,
            fecha_dato, tipo, simulada,
            (SELECT dominio_oficial FROM organizacion ORDER BY id LIMIT 1) AS dominio_oficial
     FROM fuente
     ORDER BY id DESC'
)->fetchAll();
foreach ($fuentes as $fuente_cargada) {
    if ((int)$fuente_cargada['id'] === $fuente_id) {
        $fuente_seleccionada = $fuente_cargada;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['extraer'])) {
    try {
        if ($fuente_id < 1) {
            throw new InvalidArgumentException('Selecciona una fuente registrada antes de extraer.');
        }

        if ($fuente_seleccionada === null) {
            throw new InvalidArgumentException('La fuente seleccionada no existe.');
        }
        if (trim($texto_fuente) === '') {
            throw new InvalidArgumentException('Pega el texto fuente que debe analizarse.');
        }
        if ($fuente_seleccionada['contenido'] !== null) {
            $contenido_normalizado = str_replace(
                ["\r\n", "\r"],
                "\n",
                $fuente_seleccionada['contenido']
            );
            $texto_normalizado = str_replace(["\r\n", "\r"], "\n", $texto_fuente);
            if ($texto_normalizado !== $contenido_normalizado) {
                throw new InvalidArgumentException(
                    'El texto no coincide con el contenido registrado para esta fuente; no se modificó ni se procesó.'
                );
            }
            $texto_fuente = $fuente_seleccionada['contenido'];
        }
        if (!is_file(dirname(__DIR__, 2) . '/prompts/extractor_v1.md')
            || !is_readable(dirname(__DIR__, 2) . '/prompts/extractor_v1.md')) {
            throw new RuntimeException('No se puede leer prompts/extractor_v1.md.');
        }
        $instrucciones_prompt = file_get_contents(
            dirname(__DIR__, 2) . '/prompts/extractor_v1.md'
        );
        if ($instrucciones_prompt === false || trim($instrucciones_prompt) === '') {
            throw new RuntimeException('prompts/extractor_v1.md está vacío o no se pudo leer.');
        }

        $resultado = preverix_extractor_generar(
            $instrucciones_prompt,
            $fuente_seleccionada,
            $texto_fuente
        );
        $conteos['propuestas'] = isset($resultado['payload']['afirmaciones'])
            && is_array($resultado['payload']['afirmaciones'])
            ? count($resultado['payload']['afirmaciones'])
            : 0;

        if ($resultado['errores_esquema'] !== []) {
            $motivo = 'La respuesta no cumplió el esquema exacto después del único reintento: '
                . implode(' ', $resultado['errores_esquema']);
            $descartadas[] = [
                'candidato' => ['respuesta_modelo' => $resultado['texto_json']],
                'texto_literal' => null,
                'motivo' => $motivo,
                'regla_vr' => 'VR-1',
            ];
            $persistencia = preverix_extractor_guardar_resultados(
                $pdo,
                $fuente_id,
                $texto_fuente,
                [],
                $descartadas
            );
            $conteos['descartadas'] = count($descartadas);
            $conteos['duplicados'] = count(array_filter(
                $descartadas,
                static fn(array $descarte): bool => ($descarte['regla_vr'] ?? '') === 'VR-7'
            ));
            $mensaje = 'El JSON siguió siendo inválido tras un único reintento; se registró el rechazo completo (VR-1).';
            $tipo_mensaje = 'error';
        } else {
            $persistencia = preverix_extractor_guardar_resultados(
                $pdo,
                $fuente_id,
                $texto_fuente,
                $resultado['verificacion']['afirmaciones_aceptadas'],
                $resultado['verificacion']['afirmaciones_descartadas']
            );
            $aceptadas = $persistencia['afirmaciones_aceptadas'];
            $descartadas = $persistencia['afirmaciones_descartadas'];
            $instrucciones_detectadas = $resultado['verificacion']['instrucciones_detectadas'];
            $conteos['aceptadas'] = count($aceptadas);
            $conteos['descartadas'] = count($descartadas);
            $conteos['duplicados'] = count(array_filter(
                $descartadas,
                static fn(array $descarte): bool => ($descarte['regla_vr'] ?? '') === 'VR-7'
            ));
            $mensaje = 'Respuesta de ' . $resultado['proveedor'] . ' (' . $resultado['modelo']
                . '). VR asignó evidencia y vigencia. Las propuestas aceptadas quedan pendientes de revisión; no se crearon personas, cargos, vínculos ni afirmaciones definitivas.';
            $tipo_mensaje = 'ok';
        }
        $conteos['nuevas_altas'] = $persistencia['nuevas_altas'];
    } catch (PreverixProviderException $e) {
        error_log('[PREVERIX][IA] ' . $e->getMessage());
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'error';
    } catch (InvalidArgumentException $e) {
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'error';
    } catch (PDOException $e) {
        error_log('[PREVERIX][Extractor][DB] ' . $e->getMessage());
        $mensaje = 'No se pudieron guardar los resultados. La transacción fue revertida; revisa el registro del servidor.';
        $tipo_mensaje = 'error';
    } catch (JsonException $e) {
        error_log('[PREVERIX][Extractor][JSON] ' . $e->getMessage());
        $mensaje = 'No se pudo procesar la respuesta JSON del proveedor.';
        $tipo_mensaje = 'error';
    } catch (RuntimeException $e) {
        error_log('[PREVERIX][Extractor] ' . $e->getMessage());
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'error';
    }
}

$esc = static function ($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$gemini_key = trim((string)getenv('GEMINI_API_KEY'));
$groq_key = trim((string)getenv('GROQ_API_KEY'));
$gemini_configurado = $gemini_key !== '' && strpos($gemini_key, 'TU_CLAVE_') !== 0;
$groq_configurado = $groq_key !== '' && strpos($groq_key, 'TU_CLAVE_') !== 0;
unset($gemini_key, $groq_key);
$texto_caracteres = preg_match_all('/./us', $texto_fuente, $caracteres_texto);
if ($texto_caracteres === false) {
    $texto_caracteres = 0;
}
$clases_evidencia = [
    'Confirmado por el cliente' => 'badge--confirmado',
    'Corroborado por fuentes independientes' => 'badge--corroborado',
    'Declarado por el profesional' => 'badge--declarado',
    'Reportado por tercero' => 'badge--reportado',
    'Sugerido por PREVERIX' => 'badge--sugerido',
    'En conflicto' => 'badge--conflicto',
];
?>

<header class="pantalla-header extractor-page-heading">
    <div><h1>Extractor IA</h1><p>Analiza fuentes registradas y convierte texto en propuestas revisables.</p></div>
    <span class="provider-status<?= $gemini_configurado ? ' is-configured' : '' ?>">
        <span class="provider-status__dot" aria-hidden="true"></span>
        <?= $gemini_configurado ? 'Gemini configurado · no probado ahora' : ($groq_configurado ? 'Gemini sin configurar · Groq disponible' : 'Proveedor no configurado') ?>
    </span>
</header>

<div class="extractor-principle" role="note">
    <span class="extractor-principle__mark" aria-hidden="true">✦</span>
    <div><strong>La IA propone y el código decide.</strong>
    <p>El verificador determinista aplica VR-1..VR-8, asigna evidencia y vigencia. Las propuestas quedan para revisión humana; no crean personas, cargos, vínculos ni afirmaciones definitivas. Una vacante se conserva sin titular.</p></div>
</div>

<?php if ($mensaje !== null): ?>
    <div class="alerta alerta--<?= $esc($tipo_mensaje) ?>" role="alert"><?= $esc($mensaje) ?></div>
<?php endif; ?>

<section class="card card--accent" aria-labelledby="extractor-form-title">
    <div class="extractor-form-heading">
      <div><h2 class="card__titulo" id="extractor-form-title">Seleccionar texto fuente</h2><p class="texto-sutil">Los accesos rápidos solo cargan el texto registrado; no ejecutan el análisis.</p></div>
      <?php if ($gemini_configurado): ?><span class="provider-status is-configured"><span class="provider-status__dot" aria-hidden="true"></span>Gemini</span><?php else: ?><span class="provider-status"><span class="provider-status__dot" aria-hidden="true"></span><?= $groq_configurado ? 'Groq contingencia' : 'Sin proveedor' ?></span><?php endif; ?>
    </div>
    <form method="POST" action="?p=extractor" id="extractor-form">
        <div class="form-grupo">
            <label for="fuente_id">Fuente registrada</label>
            <select id="fuente_id" name="fuente_id" required>
                <option value="">— Selecciona una fuente —</option>
                <?php foreach ($fuentes as $fuente): ?>
                    <option
                        value="<?= (int)$fuente['id'] ?>"
                        data-texto="<?= $esc($fuente['contenido'] ?? '') ?>"
                        <?= $fuente_id === (int)$fuente['id'] ? 'selected' : '' ?>>
                        <?= $esc($fuente['codigo'] ?: ('#' . $fuente['id'])) ?>
                        · <?= $esc($fuente['tipo']) ?>
                        · <?= !empty($fuente['simulada']) ? 'Simulada' : 'Real' ?>
                        · <?= $esc($fuente['autor'] ?: 'Sin autor') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="extractor-quick" aria-label="Cargar fuente DEMO">
                <span class="extractor-quick__label">Accesos rápidos:</span>
                <?php foreach (['DEMO-F-A', 'DEMO-F-B', 'DEMO-F-C'] as $codigo_demo):
                    $fuente_demo = null;
                    foreach ($fuentes as $fuente_opcion) {
                        if ($fuente_opcion['codigo'] === $codigo_demo) { $fuente_demo = $fuente_opcion; break; }
                    }
                    if ($fuente_demo === null) continue;
                ?>
                    <button class="source-quick-button" type="button" data-source-id="<?= (int)$fuente_demo['id'] ?>"><?= $esc($codigo_demo) ?></button>
                <?php endforeach; ?>
            </div>
            <small>¿No ves la fuente? <a href="?p=evidencias&tab=fuentes">Registrar fuente</a></small>
        </div>
        <div class="form-grupo" style="margin-top:1rem">
            <label for="texto">Texto fuente</label>
            <textarea id="texto" name="texto" rows="9" required><?= $esc($texto_fuente) ?></textarea>
            <div class="textarea-meta"><span>El texto se trata como dato no confiable y se valida antes de persistir.</span><span><strong id="texto-count"><?= (int)$texto_caracteres ?></strong> caracteres</span></div>
        </div>
        <div class="extractor-submit-row">
            <button type="submit" name="extraer" value="1" class="btn btn--turquesa" id="extractor-submit">
                Analizar con IA
            </button>
            <span class="processing-state" id="processing-state" hidden><span class="spinner" aria-hidden="true"></span>Procesando con el proveedor configurado…</span>
        </div>
    </form>
</section>

<script>
(function () {
    'use strict';
    var select = document.getElementById('fuente_id');
    var textarea = document.getElementById('texto');
    var counter = document.getElementById('texto-count');
    var form = document.getElementById('extractor-form');
    var submit = document.getElementById('extractor-submit');
    var processing = document.getElementById('processing-state');
    if (!select || !textarea) return;

    function loadSelectedSource() {
        var option = select.options[select.selectedIndex];
        if (option && option.value !== '') {
            textarea.value = option.dataset.texto || '';
        }
        updateCount();
    }
    function updateCount() {
        if (counter) counter.textContent = String(Array.from(textarea.value).length);
    }
    select.addEventListener('change', loadSelectedSource);
    textarea.addEventListener('input', updateCount);
    document.querySelectorAll('[data-source-id]').forEach(function (button) {
        button.addEventListener('click', function () {
            select.value = button.dataset.sourceId;
            loadSelectedSource();
            textarea.focus();
        });
    });
    if (form) form.addEventListener('submit', function () {
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Analizando…';
        }
        if (processing) processing.hidden = false;
    });
})();
</script>

<?php if ($resultado !== null): ?>
    <section class="card" aria-labelledby="extractor-summary-title">
        <h2 class="card__titulo" id="extractor-summary-title">Resumen de ejecución</h2>
        <div class="metric-row" aria-label="Conteos de la ejecución">
            <div class="metric-chip"><span>Propuestas del modelo</span><strong><?= $conteos['propuestas'] ?></strong></div>
            <div class="metric-chip"><span>Aceptadas por VR</span><strong><?= $conteos['aceptadas'] ?></strong></div>
            <div class="metric-chip"><span>Descartadas por VR</span><strong><?= $conteos['descartadas'] ?></strong></div>
            <div class="metric-chip"><span>Nuevas altas en revisión</span><strong><?= $conteos['nuevas_altas'] ?></strong></div>
            <div class="metric-chip"><span>Duplicados (VR-7)</span><strong><?= $conteos['duplicados'] ?></strong></div>
        </div>
        <p style="margin-top:1rem">
            <strong>Proveedor:</strong> <?= $esc($resultado['proveedor']) ?>
            · <strong>Modelo:</strong> <?= $esc($resultado['modelo']) ?>
        </p>
        <details class="json-viewer"><summary>Ver respuesta JSON generada</summary><pre><?= $esc($resultado['texto_json']) ?></pre></details>
    </section>

    <section class="card" aria-labelledby="extractor-instructions-title">
        <h2 class="card__titulo" id="extractor-instructions-title">Instrucciones incrustadas detectadas</h2>
        <?php if ($instrucciones_detectadas === []): ?><p>No se detectaron instrucciones incrustadas en la respuesta recibida.</p>
        <?php else: ?><ul class="instruction-list"><?php foreach ($instrucciones_detectadas as $fragmento): ?><li><blockquote><?= $esc($fragmento) ?></blockquote></li><?php endforeach; ?></ul><?php endif; ?>
    </section>

    <div class="results-grid">
      <section class="result-card" aria-labelledby="extractor-accepted-title">
        <h2 id="extractor-accepted-title">Afirmaciones aceptadas por el verificador</h2>
        <?php if ($aceptadas === []): ?><p class="empty-state__text">No hay propuestas aceptadas en esta ejecución.</p>
        <?php else: foreach ($aceptadas as $indice => $afirmacion): $candidato = $afirmacion['candidato']; ?>
          <article class="result-item">
            <h3><?= $esc($candidato['sujeto_tipo']) ?> · <?= $esc($candidato['sujeto']) ?></h3>
            <p><strong><?= $esc($candidato['atributo']) ?>:</strong> <?= $esc($candidato['valor']) ?></p>
            <blockquote><?= $esc($candidato['texto_literal']) ?></blockquote>
            <small>Fuente: <?= $esc($fuente_seleccionada['codigo'] ?? 'Fuente seleccionada') ?>
              · <?= !empty($fuente_seleccionada['simulada']) ? 'Simulado' : 'Real' ?>
              · Fecha de consulta: <?= $esc($fuente_seleccionada['fecha_consulta'] ?? '—') ?>
              · Fecha del dato: <?= $esc($fuente_seleccionada['fecha_dato'] ?? 'Pendiente') ?></small>
            <p><span class="badge <?= $esc($clases_evidencia[$afirmacion['evidencia']] ?? 'badge--pendiente') ?>"><?= $esc($afirmacion['evidencia']) ?></span>
              <span class="badge <?= $afirmacion['vigencia'] === 'Vigente' ? 'badge--vigente' : 'badge--pendiente' ?>"><?= $esc($afirmacion['vigencia']) ?></span></p>
            <small>Idioma <?= $esc($candidato['idioma']) ?> · Inferencia <?= $candidato['es_inferencia'] ? 'sí' : 'no' ?> · Vacante <?= $candidato['es_vacante'] ? 'sí' : 'no' ?></small>
          </article>
        <?php endforeach; endif; ?>
      </section>

      <section class="result-card" aria-labelledby="extractor-rejected-title">
        <h2 id="extractor-rejected-title">Afirmaciones descartadas</h2>
        <?php if ($descartadas === []): ?><p class="empty-state__text">No hay descartes en esta ejecución.</p>
        <?php else: foreach ($descartadas as $indice => $descartada): ?>
          <article class="result-item">
            <h3><span class="badge badge--error"><?= $esc($descartada['regla_vr']) ?></span> · Descarte <?= $indice + 1 ?></h3>
            <?php if (!empty($descartada['texto_literal'])): ?><blockquote><?= $esc($descartada['texto_literal']) ?></blockquote>
            <?php elseif (isset($descartada['candidato']['respuesta_modelo'])): ?><p>Respuesta JSON completa no conforme al esquema.</p><?php endif; ?>
            <p><strong>Motivo:</strong> <?= $esc($descartada['motivo']) ?></p>
          </article>
        <?php endforeach; endif; ?>
      </section>
    </div>
<?php endif; ?>
