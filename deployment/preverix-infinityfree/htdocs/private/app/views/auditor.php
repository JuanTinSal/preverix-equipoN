<?php
/**
 * Auditor determinista de vacíos y conflictos de la matriz PREVERIX.
 */

require_once __DIR__ . '/../src/auditoria.php';

$auditoria = preverix_auditar_vacios($pdo);
$conflictos = $pdo->query(
    'SELECT a.id, a.atributo, a.valor, a.evidencia, a.vigencia,
            a.simulada, a.codigo_demo, f.autor, f.fecha_consulta,
            f.codigo AS fuente_codigo, f.simulada AS fuente_simulada
     FROM afirmacion a
     LEFT JOIN fuente f ON f.id = a.fuente_id
     WHERE a.evidencia = "En conflicto" AND a.historico = 0
     ORDER BY a.id DESC'
)->fetchAll();

$familias = preverix_auditoria_familias();
$niveles = preverix_auditoria_niveles();
$celdas_por_clave = [];
foreach ($auditoria['celdas'] as $celda) {
    $celdas_por_clave[$celda['familia'] . '|' . $celda['nivel']] = $celda;
}

$esc = static function ($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$clases_estado = [
    'No aplica' => '',
    'Sin evidencia' => 'badge--pendiente',
    'Solo sugerida' => 'badge--sugerido',
    'Evidencia parcial' => 'badge--reportado',
    'Con evidencia del cliente' => 'badge--confirmado',
];
?>
<header class="pantalla-header">
    <div>
        <h1>Auditor de vacíos</h1>
        <p>Revisión determinista de evidencia vigente en las nueve celdas del expediente.</p>
    </div>
</header>

<div class="alerta alerta--info" role="note">
    El auditor usa PHP y MySQL; no llama a Gemini ni a otros modelos y no modifica registros.
    Las fuentes, cargos y afirmaciones simulados se identifican como DEMO y no acreditan evidencia factual.
</div>

<div class="tarjeta" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;margin:1rem 0;">
    <strong>Expediente #<?= (int)$auditoria['expediente_id'] ?></strong>
    <span><?= count($auditoria['celdas']) ?> celdas analizadas</span>
    <span><?= count($auditoria['vacios']) ?> celdas con vacío</span>
    <a class="btn btn-primario" href="?p=auditor">Actualizar auditoría</a>
    <span>El endpoint JSON requiere token Bearer privado para n8n.</span>
</div>

<h2>Matriz familia × nivel</h2>
<div class="auditor-matriz-scroll">
    <table class="tabla-preverix auditor-matriz">
        <thead>
            <tr>
                <th>Familia</th>
                <?php foreach ($niveles as $nivel): ?>
                    <th><?= $esc(ucfirst($nivel)) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($familias as $familia): ?>
                <tr>
                    <th scope="row"><?= $esc(ucfirst($familia)) ?></th>
                    <?php foreach ($niveles as $nivel):
                        $celda = $celdas_por_clave[$familia . '|' . $nivel];
                        $clase_estado = $clases_estado[$celda['estado']] ?? 'badge--pendiente';
                    ?>
                        <td>
                            <div class="auditor-celda">
                                <div class="auditor-celda__encabezado">
                                    <code><?= $esc($celda['codigo']) ?></code>
                                    <span class="badge <?= $esc($clase_estado) ?>">
                                        <?= $esc($celda['estado']) ?>
                                    </span>
                                </div>
                                <div class="auditor-celda__conteos">
                                    <?= (int)$celda['numero_cargos'] ?> cargos ·
                                    <?= (int)$celda['numero_afirmaciones'] ?> afirmaciones vigentes
                                    <?php if ($celda['numero_afirmaciones_historicas'] > 0): ?>
                                        · <?= (int)$celda['numero_afirmaciones_historicas'] ?> históricas excluidas
                                    <?php endif; ?>
                                </div>
                                <details>
                                    <summary>Ver registros y estados</summary>
                                    <?php if ($celda['cargos']): ?>
                                        <ul class="auditor-registros">
                                            <?php foreach ($celda['cargos'] as $cargo): ?>
                                                <li>
                                                    <?= $esc($cargo['codigo']) ?> —
                                                    <?= $esc($cargo['titulo_original']) ?>
                                                    <?php if ($cargo['simulada']): ?>
                                                        <span class="badge badge-sugerido">DEMO · cargo simulado</span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin cargos registrados para esta celda.</p>
                                    <?php endif; ?>

                                    <?php if ($celda['afirmaciones']): ?>
                                        <ul class="auditor-registros">
                                            <?php foreach ($celda['afirmaciones'] as $afirmacion): ?>
                                                <li>
                                                    Afirmación #<?= (int)$afirmacion['id'] ?>:
                                                    <?= $esc($afirmacion['evidencia']) ?> ·
                                                    <?= $esc($afirmacion['vigencia']) ?> ·
                                                    Fuente <?= $esc($afirmacion['fuente']['codigo'] ?: ('#' . $afirmacion['fuente']['id'])) ?>
                                                    <?php if ($afirmacion['codigo_demo'] !== null): ?>
                                                        · <?= $esc($afirmacion['codigo_demo']) ?>
                                                    <?php endif; ?>
                                                    <?php if ($afirmacion['simulada']): ?>
                                                        <span class="badge badge-sugerido">DEMO · simulada</span>
                                                    <?php endif; ?>
                                                    <?php if (!$afirmacion['considerada']): ?>
                                                        <span>Histórica; excluida del estado actual</span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin afirmaciones registradas para estos cargos.</p>
                                    <?php endif; ?>
                                </details>
                            </div>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<section aria-labelledby="auditor-vacios-titulo">
    <h2 id="auditor-vacios-titulo">Vacíos y tareas de verificación</h2>
    <?php if ($auditoria['mensaje'] !== null): ?>
        <p class="alerta alerta--ok" role="status"><?= $esc($auditoria['mensaje']) ?></p>
    <?php else: ?>
        <?php foreach ($auditoria['vacios'] as $vacio): ?>
            <article class="tarjeta auditor-vacio">
                <header class="auditor-vacio__encabezado">
                    <div>
                        <code><?= $esc($vacio['codigo']) ?></code>
                        <h3><?= $esc(ucfirst($vacio['familia'])) ?> · <?= $esc(ucfirst($vacio['nivel'])) ?></h3>
                    </div>
                    <span class="badge <?= $esc($clases_estado[$vacio['estado']] ?? 'badge--pendiente') ?>">
                        <?= $esc($vacio['estado']) ?>
                    </span>
                </header>
                <p><strong>Cargos:</strong> <?= (int)$vacio['numero_cargos'] ?></p>
                <p><strong>Afirmaciones vigentes consideradas:</strong> <?= (int)$vacio['numero_afirmaciones'] ?></p>
                <p><strong>Motivo:</strong> <?= $esc($vacio['motivo']) ?></p>
                <p><strong>Tarea correctiva:</strong> <?= $esc($vacio['tarea_correctiva']) ?></p>
                <p><strong>Consultas previstas en D0:</strong></p>
                <?php if ($vacio['consultas_previstas']): ?>
                    <ul>
                        <?php foreach ($vacio['consultas_previstas'] as $consulta): ?>
                            <li><?= $esc(strtoupper($consulta['idioma'])) ?>: <?= $esc($consulta['consulta']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>El D0 no define una consulta específica para esta combinación.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php if ($conflictos): ?>
    <section aria-labelledby="auditor-conflictos-titulo">
        <h2 id="auditor-conflictos-titulo">Afirmaciones en conflicto</h2>
        <div class="alerta alerta--aviso">
            Se conservan las afirmaciones contradictorias; el auditor no las resuelve ni edita.
        </div>
        <div class="auditor-matriz-scroll">
            <table class="tabla-preverix">
                <thead>
                    <tr>
                        <th>#</th><th>Atributo</th><th>Valor</th><th>Autor fuente</th>
                        <th>Fuente</th><th>F. consulta</th><th>Registro</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conflictos as $conflicto): ?>
                        <tr>
                            <td><?= (int)$conflicto['id'] ?></td>
                            <td><?= $esc($conflicto['atributo']) ?></td>
                            <td><?= $esc($conflicto['valor']) ?></td>
                            <td><?= $esc($conflicto['autor'] ?: '—') ?></td>
                            <td><?= $esc($conflicto['fuente_codigo'] ?: '—') ?></td>
                            <td><?= $esc($conflicto['fecha_consulta'] ?? '—') ?></td>
                            <td>
                                <?= $esc($conflicto['evidencia']) ?> · <?= $esc($conflicto['vigencia']) ?>
                                <?php if (!empty($conflicto['simulada']) || !empty($conflicto['fuente_simulada'])): ?>
                                    <span class="badge badge-sugerido">DEMO · simulada</span>
                                    <?php if ($conflicto['codigo_demo'] !== null): ?>
                                        <?= $esc($conflicto['codigo_demo']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <p>Sin afirmaciones actualmente marcadas En conflicto.</p>
<?php endif; ?>
