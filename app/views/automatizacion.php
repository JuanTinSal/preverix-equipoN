<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/n8n_auth.php';
$socket_error = 0;
$socket_message = '';
$n8n_socket = @fsockopen('127.0.0.1', 5678, $socket_error, $socket_message, 0.35);
$n8n_disponible = is_resource($n8n_socket);
if ($n8n_disponible) {
    fclose($n8n_socket);
}
$token_automatizacion = preverix_n8n_token_configurado();
$token_listo = strlen($token_automatizacion) >= 32;
$tabla_informes_lista = false;
try {
    $tabla_stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $tabla_stmt->execute(['informe_auditoria']);
    $tabla_informes_lista = (int)$tabla_stmt->fetchColumn() === 1;
} catch (PDOException $error) {
    error_log('[PREVERIX][Automatización] No se pudo comprobar el esquema de informes.');
}
?>
<header class="screen-heading"><div><span class="eyebrow">AUTOMATIZACIÓN · ESTADO OBSERVADO</span><h1>Estado de automatización n8n</h1><p>Disponibilidad comprobada desde el servidor PHP en esta solicitud.</p></div><a class="btn btn--outline" href="?p=informes-auditoria">Ver historial</a></header>
<section class="service-grid" aria-label="Estado de dependencias">
  <article class="service-card"><span class="service-card__icon" aria-hidden="true">⌁</span><div><h2>MySQL de PREVERIX</h2><p>Conexión usada para renderizar esta pantalla.</p></div><span class="status-pill status-pill--ok">Conectado</span></article>
  <article class="service-card"><span class="service-card__icon" aria-hidden="true">⌘</span><div><h2>n8n local · puerto 5678</h2><p>Comprobación TCP a 127.0.0.1.</p></div><span class="status-pill <?= $n8n_disponible ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $n8n_disponible ? 'Disponible' : 'Sin conexión' ?></span></article>
  <article class="service-card"><span class="service-card__icon" aria-hidden="true">▣</span><div><h2>Token de integración</h2><p>Solo se muestra su estado; el valor permanece privado.</p></div><span class="status-pill <?= $token_listo ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $token_listo ? 'Configurado' : 'Pendiente' ?></span></article>
  <article class="service-card"><span class="service-card__icon" aria-hidden="true">▤</span><div><h2>Historial MySQL</h2><p>Tabla informe_auditoria.</p></div><span class="status-pill <?= $tabla_informes_lista ? 'status-pill--ok' : 'status-pill--pending' ?>"><?= $tabla_informes_lista ? 'Disponible' : 'Migración pendiente' ?></span></article>
</section>
<section class="setup-panel"><h2>Próximos pasos</h2><ol><li>Configura un Bearer privado de al menos 32 caracteres en <code>app/config/config.php</code>.</li><li>Asigna las credenciales privadas al workflow exportado; el JSON no contiene secretos.</li><li>Aplica la migración de informes si la tabla todavía no existe.</li><li>Ejecuta el workflow manualmente desde n8n y revisa la respuesta real antes de presentar resultados.</li></ol><p>Si n8n está en nube, <code>localhost</code> se refiere a ese servicio, no a XAMPP. Usa una conexión HTTPS autenticada y temporal solo tras evaluar el acceso; esta pantalla no crea túneles.</p></section>
