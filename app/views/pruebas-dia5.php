<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auditoria.php';
require_once __DIR__ . '/../src/n8n_auth.php';
$auditoria_d5 = preverix_auditar_vacios($pdo);
$ruta_flujo_d5 = dirname(__DIR__, 2) . '/n8n/flujo_auditoria.json';
$flujo_d5 = is_readable($ruta_flujo_d5)
    ? json_decode((string)file_get_contents($ruta_flujo_d5), true)
    : null;
$auditoria_valida_d5 = count($auditoria_d5['celdas']) === 9
    && is_array($auditoria_d5['vacios']);
$token_valido_d5 = strlen(preverix_n8n_token_configurado()) >= 32;
$socket_d5 = @fsockopen('127.0.0.1', 5678, $errno_d5, $error_d5, 0.3);
$n8n_d5 = is_resource($socket_d5);
if ($n8n_d5) fclose($socket_d5);
$tabla_d5 = false;
$tabla_stmt_d5 = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
$tabla_stmt_d5->execute(['informe_auditoria']);
$tabla_d5 = (int)$tabla_stmt_d5->fetchColumn() === 1;
$estado_d5 = static function (bool $ok): string { return $ok ? 'Comprobado' : 'Pendiente'; };
?>
<header class="screen-heading"><div><span class="eyebrow">DEMOSTRACIONES · DÍA 5</span><h1>Auditoría y automatización</h1><p>Panel de preparación basado en comprobaciones reales del servidor. No representa una ejecución n8n.</p></div><a class="btn btn--outline" href="../../docs/bitacora-dia5.md">Abrir bitácora</a></header>
<div class="alert-panel alert-panel--warning"><strong>Estado de ejecución:</strong> esta aplicación no registra ejecuciones n8n. Presenta únicamente resultados que puedas reproducir en una ejecución real.</div>
<section class="checklist-grid" aria-label="Preparación y estado actual">
  <article class="check-card"><span class="check-card__number">01</span><h2>Auditor determinista</h2><p><?= count($auditoria_d5['celdas']) ?> celdas devueltas; <?= count($auditoria_d5['vacios']) ?> vacíos en la consulta actual.</p><span class="status-pill <?= $auditoria_valida_d5 ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $estado_d5($auditoria_valida_d5) ?></span></article>
  <article class="check-card"><span class="check-card__number">02</span><h2>Workflow exportado</h2><p><?= is_array($flujo_d5) ? count($flujo_d5['nodes'] ?? []) : 0 ?> nodos leídos desde n8n/flujo_auditoria.json.</p><span class="status-pill <?= is_array($flujo_d5) && count($flujo_d5['nodes'] ?? []) === 5 ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= is_array($flujo_d5) && count($flujo_d5['nodes'] ?? []) === 5 ? 'Archivo válido' : 'Revisar archivo' ?></span></article>
  <article class="check-card"><span class="check-card__number">03</span><h2>Servicio n8n local</h2><p>Puerto 5678 en el host PHP.</p><span class="status-pill <?= $n8n_d5 ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $n8n_d5 ? 'Disponible' : 'Sin conexión' ?></span></article>
  <article class="check-card"><span class="check-card__number">04</span><h2>Autenticación y persistencia</h2><p>Token privado <?= $token_valido_d5 ? 'configurado' : 'pendiente' ?> · tabla MySQL <?= $tabla_d5 ? 'disponible' : 'pendiente de migración' ?>.</p><span class="status-pill <?= $token_valido_d5 && $tabla_d5 ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $token_valido_d5 && $tabla_d5 ? 'Preparado' : 'Pendiente' ?></span></article>
  <article class="check-card"><span class="check-card__number">05</span><h2>Gemini y ejecución completa</h2><p>El acceso a Gemini desde una credencial n8n y el almacenamiento deben confirmarse ejecutando el flujo.</p><span class="status-pill status-pill--pending">No verificado</span></article>
</section>
<section class="video-route"><div><span class="eyebrow">GUION DE CUATRO MINUTOS</span><h2>Recorrido sugerido para grabar</h2></div><ol><li><time>0:00–0:35</time><a href="?p=dashboard">Dashboard y métricas conectadas a MySQL</a></li><li><time>0:35–1:20</time><a href="?p=mapa">Matriz, estados y detalle de evidencia</a></li><li><time>1:20–2:05</time><a href="?p=auditor">Motivos y tareas de verificación</a></li><li><time>2:05–3:00</time><a href="?p=estratega">Chat, citas y propuesta del agente</a></li><li><time>3:00–3:40</time><a href="?p=automatizacion">Workflow, IF y límites de conexión</a></li><li><time>3:40–4:00</time><a href="?p=informes-auditoria">Historial persistido o estado vacío real</a></li></ol><p>Graba las cifras y estados que aparezcan en la sesión; no narres como éxitos las comprobaciones pendientes.</p></section>
<section class="setup-panel" aria-labelledby="a2-sin-vacios"><h2 id="a2-sin-vacios">A2 · Mensaje de prueba aislada sin vacíos</h2><p><code>Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos</code></p><p>Este texto exacto está validado por <code>tests/auditoria_test.php</code> con SQLite en memoria y todas las celdas marcadas como no aplicables. Es un fixture de prueba, no un resultado de las nueve celdas de MySQL ni una afirmación de cobertura.</p><a class="btn btn--outline" href="guion-exposicion-dia5.md">Abrir guion completo Día 5</a></section>
