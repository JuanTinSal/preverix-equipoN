<?php
/**
 * Mapa interactivo sobre el resultado real del auditor de vacíos.
 */

require_once __DIR__ . '/../src/auditoria.php';

$auditoria_mapa = preverix_auditar_vacios($pdo);
$auditoria_json = json_encode(
    $auditoria_mapa,
    JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_THROW_ON_ERROR
);
$esc_mapa = static function ($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<header class="pantalla-header mapa-header">
    <div class="mapa-header__icon"><?= $icon('grid', 'icon') ?></div>
    <div>
        <h1>Mapa de investigación PREVERIX</h1>
        <p>Matriz D0 de familias y niveles, conectada al auditor determinista y a los registros MySQL del expediente.</p>
    </div>
</header>

<div class="alerta alerta--info mapa-nota" role="note">
    El mapa presenta el estado de las fuentes registradas; no estima la cobertura de toda la organización.
    Las marcas DEMO y Simulado se conservan y no acreditan hechos de Minera Las Bambas.
</div>

<div class="mapa-toolbar">
    <div>
        <strong>Expediente #<?= (int)$auditoria_mapa['expediente_id'] ?></strong>
        <span>Indicadores obtenidos de MySQL · lectura solamente</span>
    </div>
    <button class="btn btn--primario" id="mapa-ejecutar" type="button">
        <span aria-hidden="true">↻</span>
        Ejecutar auditoría
    </button>
</div>
<p id="mapa-estado-carga" class="mapa-estado-carga" role="status" aria-live="polite"></p>

<section class="mapa-resumen" id="mapa-resumen" aria-label="Resumen de investigación"></section>

<section aria-labelledby="mapa-matriz-titulo">
    <div class="mapa-section-heading">
        <div>
            <h2 id="mapa-matriz-titulo">Matriz familia × nivel</h2>
            <p>Selecciona una celda para revisar cargos, vínculos y evidencias asociadas.</p>
        </div>
        <div class="mapa-leyenda" aria-label="Estados de evidencia">
            <span class="mapa-leyenda__item"><i class="mapa-dot mapa-dot--no-aplica"></i>No aplica</span>
            <span class="mapa-leyenda__item"><i class="mapa-dot mapa-dot--sin-evidencia"></i>Sin evidencia</span>
            <span class="mapa-leyenda__item"><i class="mapa-dot mapa-dot--solo-sugerida"></i>Solo sugerida</span>
            <span class="mapa-leyenda__item"><i class="mapa-dot mapa-dot--parcial"></i>Evidencia parcial</span>
            <span class="mapa-leyenda__item"><i class="mapa-dot mapa-dot--cliente"></i>Con evidencia del cliente</span>
        </div>
    </div>
    <div class="mapa-grid" id="mapa-grid" role="group" aria-label="Nueve celdas de la matriz">
        <p>Preparando celdas de la matriz…</p>
    </div>
</section>

<section class="mapa-detalle tarjeta" id="mapa-detalle" tabindex="-1"
         aria-labelledby="mapa-detalle-titulo" aria-live="polite">
    <h2 id="mapa-detalle-titulo">Detalle de la celda</h2>
    <p>Selecciona una celda de la matriz para ver sus registros.</p>
</section>

<section class="mapa-investigacion" aria-labelledby="mapa-vacios-titulo">
    <div class="mapa-section-heading">
        <div>
            <h2 id="mapa-vacios-titulo">Vacíos y tareas pendientes de investigación</h2>
            <p>Las tareas son propuestas de verificación; no se guardan ni ejecutan automáticamente.</p>
        </div>
    </div>
    <div id="mapa-vacios"></div>
</section>

<script>
(function () {
  'use strict';

  var datos = <?= $auditoria_json ?>;
  var estadoMeta = {
    'No aplica': { clase: 'no-aplica', icono: '—' },
    'Sin evidencia': { clase: 'sin-evidencia', icono: '!' },
    'Solo sugerida': { clase: 'solo-sugerida', icono: '?' },
    'Evidencia parcial': { clase: 'parcial', icono: '◐' },
    'Con evidencia del cliente': { clase: 'cliente', icono: '✓' }
  };
  var grid = document.getElementById('mapa-grid');
  var detalle = document.getElementById('mapa-detalle');
  var resumen = document.getElementById('mapa-resumen');
  var vacios = document.getElementById('mapa-vacios');
  var estadoCarga = document.getElementById('mapa-estado-carga');
  var boton = document.getElementById('mapa-ejecutar');
  var seleccion = datos.celdas.length ? datos.celdas[0].codigo : null;

  function escapar(valor) {
    return String(valor === null || valor === undefined ? '' : valor)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function texto(valor, alternativo) {
    return valor === null || valor === undefined || valor === ''
      ? alternativo
      : String(valor);
  }

  function numero(valor) {
    var valorNumerico = Number(valor);
    return Number.isFinite(valorNumerico) ? valorNumerico : 0;
  }

  function claseEstado(estado) {
    return estadoMeta[estado] || estadoMeta['Sin evidencia'];
  }

  function urlFuente(url) {
    if (!url) return '';
    try {
      var analizada = new URL(String(url));
      if (analizada.protocol !== 'https:' && analizada.protocol !== 'http:') return '';
      return '<a href="' + escapar(analizada.href) + '" target="_blank" rel="noopener noreferrer">Abrir fuente</a>';
    } catch (error) {
      return '';
    }
  }

  function enlaceP3(tipo, id, titulo) {
    return '<a class="mapa-p3" href="?p=detalle&amp;tipo=' + encodeURIComponent(tipo)
      + '&amp;id=' + encodeURIComponent(String(numero(id))) + '">' + escapar(titulo) + '</a>';
  }

  function renderResumen(resultado) {
    var cantidadVacios = resultado.vacios.length;
    var cantidadTareas = resultado.vacios.filter(function (celda) {
      return Boolean(celda.tarea_correctiva);
    }).length;
    var afirmaciones = resultado.celdas.reduce(function (total, celda) {
      return total + numero(celda.numero_afirmaciones);
    }, 0);

    resumen.innerHTML = [
      '<article class="mapa-metrica"><span class="mapa-metrica__icon" aria-hidden="true">▦</span>',
      '<span class="mapa-metrica__valor">' + escapar(resultado.celdas.length) + '</span>',
      '<span class="mapa-metrica__etiqueta">celdas del D0 analizadas</span></article>',
      '<article class="mapa-metrica mapa-metrica--alerta"><span class="mapa-metrica__icon" aria-hidden="true">!</span>',
      '<span class="mapa-metrica__valor">' + escapar(cantidadVacios) + '</span>',
      '<span class="mapa-metrica__etiqueta">celdas con vacío</span></article>',
      '<article class="mapa-metrica"><span class="mapa-metrica__icon" aria-hidden="true">⌕</span>',
      '<span class="mapa-metrica__valor">' + escapar(cantidadTareas) + '</span>',
      '<span class="mapa-metrica__etiqueta">tareas pendientes propuestas</span></article>',
      '<article class="mapa-metrica"><span class="mapa-metrica__icon" aria-hidden="true">≋</span>',
      '<span class="mapa-metrica__valor">' + escapar(afirmaciones) + '</span>',
      '<span class="mapa-metrica__etiqueta">afirmaciones vigentes consideradas</span></article>'
    ].join('');
  }

  function renderGrid(resultado) {
    grid.innerHTML = resultado.celdas.map(function (celda) {
      var meta = claseEstado(celda.estado);
      var estadoDemo = numero(celda.numero_registros_simulados);
      return '<button type="button" class="mapa-celda mapa-celda--' + meta.clase
        + (seleccion === celda.codigo ? ' is-selected' : '')
        + '" data-codigo="' + escapar(celda.codigo) + '" aria-pressed="'
        + (seleccion === celda.codigo ? 'true' : 'false') + '" aria-label="'
        + escapar(celda.familia + ', ' + celda.nivel + ': ' + celda.estado) + '">'
        + '<span class="mapa-celda__top"><code>' + escapar(celda.codigo) + '</code>'
        + '<span class="mapa-estado"><span aria-hidden="true">' + meta.icono + '</span> '
        + escapar(celda.estado) + '</span></span>'
        + '<strong class="mapa-celda__familia">' + escapar(celda.familia) + '</strong>'
        + '<span class="mapa-celda__nivel">' + escapar(celda.nivel) + '</span>'
        + '<span class="mapa-celda__conteos">' + escapar(numero(celda.numero_cargos))
        + ' cargos · ' + escapar(numero(celda.numero_afirmaciones)) + ' afirmaciones</span>'
        + (estadoDemo > 0
          ? '<span class="mapa-demo-badge">DEMO · ' + escapar(estadoDemo)
              + ' registros simulados</span>'
          : '')
        + '</button>';
    }).join('');
  }

  function renderAfirmacion(afirmacion) {
    var fuente = afirmacion.fuente || {};
    var estados = '<div class="mapa-badges"><span class="badge">'
      + escapar(texto(afirmacion.evidencia, 'Estado de evidencia no registrado')) + '</span>'
      + '<span class="badge">' + escapar(texto(afirmacion.vigencia, 'Vigencia no registrada')) + '</span>'
      + (afirmacion.historica ? '<span class="badge badge--historica">Histórica · excluida del estado actual</span>' : '')
      + (afirmacion.simulada
        ? '<span class="badge badge--demo">DEMO · Simulado'
            + (afirmacion.codigo_demo ? ' · ' + escapar(afirmacion.codigo_demo) : '')
            + '</span>'
        : '')
      + '</div>';
    return '<article class="mapa-afirmacion"><header><strong>Afirmación #'
      + escapar(afirmacion.id) + ' · ' + escapar(texto(afirmacion.atributo, 'Atributo no registrado'))
      + '</strong>' + estados + '</header>'
      + '<p><strong>Valor:</strong> ' + escapar(texto(afirmacion.valor, 'Sin valor registrado')) + '</p>'
      + '<blockquote>' + escapar(texto(afirmacion.texto_literal, 'Sin cita literal registrada')) + '</blockquote>'
      + '<div class="mapa-fuente"><strong>Fuente:</strong> '
      + escapar(texto(fuente.codigo, '#' + texto(fuente.id, 'sin ID')))
      + ' · ' + escapar(texto(fuente.tipo, 'tipo no registrado'))
      + (fuente.simulada ? ' · DEMO · Simulado' : '')
      + '<br><span>Autor: ' + escapar(texto(fuente.autor, '—'))
      + ' · Sección: ' + escapar(texto(fuente.seccion, '—')) + '</span>'
      + '<br><span>Consulta: ' + escapar(texto(fuente.fecha_consulta, '—'))
      + ' · Dato: ' + escapar(texto(fuente.fecha_dato, '—')) + '</span>'
      + (urlFuente(fuente.enlace_documento) ? '<br>' + urlFuente(fuente.enlace_documento) : '')
      + '</div></article>';
  }

  function renderPersona(persona) {
    var vinculo = persona.vinculo || {};
    var afirmaciones = Array.isArray(persona.afirmaciones) ? persona.afirmaciones : [];
    return '<article class="mapa-persona"><div class="mapa-persona__cabecera">'
      + '<div><strong>' + escapar(texto(persona.nombre, 'Persona sin nombre registrado')) + '</strong>'
      + '<span>' + escapar(texto(persona.identificador, 'Identificador no registrado')) + '</span></div>'
      + enlaceP3('persona', persona.id, 'Abrir P3')
      + '</div><p class="mapa-vinculo">Vínculo '
      + (vinculo.activo ? 'activo' : 'histórico o futuro')
      + ' · Inicio: ' + escapar(texto(vinculo.inicio, '—'))
      + ' · Fin: ' + escapar(texto(vinculo.fin, '—')) + '</p>'
      + (persona.simulada ? '<span class="badge badge--demo">DEMO · Persona simulada</span>' : '')
      + (afirmaciones.length
        ? '<h5>Afirmaciones de la persona</h5>' + afirmaciones.map(renderAfirmacion).join('')
        : '<p class="mapa-vacio-detalle">Sin afirmaciones de persona registradas.</p>')
      + '</article>';
  }

  function renderCargo(cargo) {
    var afirmaciones = Array.isArray(cargo.afirmaciones) ? cargo.afirmaciones : [];
    var personas = Array.isArray(cargo.personas_vinculadas) ? cargo.personas_vinculadas : [];
    var traduccion = cargo.traduccion
      ? '<p><strong>Traducción:</strong> ' + escapar(cargo.traduccion) + '</p>'
      : '<p><strong>Traducción:</strong> Sin traducción registrada</p>';
    return '<article class="mapa-cargo"><header class="mapa-cargo__cabecera">'
      + '<div><code>' + escapar(cargo.codigo) + '</code><h4>'
      + enlaceP3('cargo', cargo.id, texto(cargo.titulo_original, 'Título no registrado'))
      + '</h4></div>'
      + (cargo.simulada ? '<span class="badge badge--demo">DEMO · Cargo simulado</span>' : '')
      + '</header><p><strong>Título original:</strong> '
      + escapar(texto(cargo.titulo_original, 'Sin título registrado'))
      + ' <span class="mapa-idioma">(' + escapar(texto(cargo.idioma, 'idioma no registrado')) + ')</span></p>'
      + traduccion
      + (afirmaciones.length
        ? '<h5>Afirmaciones del cargo</h5>' + afirmaciones.map(renderAfirmacion).join('')
        : '<p class="mapa-vacio-detalle">Sin afirmaciones registradas para este cargo.</p>')
      + '<h5>Personas vinculadas</h5>'
      + (personas.length ? personas.map(renderPersona).join('')
        : '<p class="mapa-vacio-detalle">Sin personas vinculadas registradas.</p>')
      + '</article>';
  }

  function renderDetalle(resultado) {
    var celda = resultado.celdas.find(function (item) { return item.codigo === seleccion; });
    if (!celda) {
      detalle.innerHTML = '<h2 id="mapa-detalle-titulo">Detalle de la celda</h2>'
        + '<p>No se encontró la celda seleccionada en la matriz recibida.</p>';
      return;
    }
    var meta = claseEstado(celda.estado);
    detalle.innerHTML = '<header class="mapa-detalle__cabecera"><div><span class="mapa-eyebrow">'
      + escapar(celda.codigo) + '</span><h2 id="mapa-detalle-titulo">'
      + escapar(celda.familia) + ' · ' + escapar(celda.nivel) + '</h2></div>'
      + '<span class="mapa-estado mapa-estado--' + meta.clase + '"><span aria-hidden="true">'
      + meta.icono + '</span> ' + escapar(celda.estado) + '</span></header>'
      + '<p class="mapa-motivo"><strong>Motivo del auditor:</strong> '
      + escapar(celda.motivo) + '</p>'
      + '<div class="mapa-detalle__conteos"><span><strong>' + escapar(numero(celda.numero_cargos))
      + '</strong> cargos</span><span><strong>' + escapar(numero(celda.numero_afirmaciones))
      + '</strong> afirmaciones vigentes</span><span><strong>'
      + escapar(numero(celda.numero_afirmaciones_historicas))
      + '</strong> históricas excluidas</span><span><strong>'
      + escapar(numero(celda.numero_registros_simulados))
      + '</strong> registros simulados</span></div>'
      + '<p class="mapa-simulado-desglose">DEMO/Simulado por tipo de registro: '
      + escapar(numero((celda.registros_simulados || {}).cargos)) + ' cargos · '
      + escapar(numero((celda.registros_simulados || {}).personas)) + ' personas · '
      + escapar(numero((celda.registros_simulados || {}).afirmaciones)) + ' afirmaciones · '
      + escapar(numero((celda.registros_simulados || {}).fuentes)) + ' fuentes.</p>'
      + (celda.cargos.length
        ? '<div class="mapa-cargos">' + celda.cargos.map(renderCargo).join('') + '</div>'
        : '<p class="mapa-vacio-detalle">No hay cargos registrados en esta celda.</p>');
  }

  function renderVacios(resultado) {
    if (resultado.mensaje) {
      vacios.innerHTML = '<p class="alerta alerta--ok mapa-mensaje-final" role="status">'
        + escapar(resultado.mensaje) + '</p>';
      return;
    }
    if (!resultado.vacios.length) {
      vacios.innerHTML = '<p class="mapa-vacio-detalle">La respuesta del auditor no incluyó celdas con vacío.</p>';
      return;
    }
    vacios.innerHTML = resultado.vacios.map(function (celda) {
      var consultas = Array.isArray(celda.consultas_previstas) ? celda.consultas_previstas : [];
      var meta = claseEstado(celda.estado);
      return '<article class="mapa-tarea"><header><div><code>' + escapar(celda.codigo)
        + '</code><h3>' + escapar(celda.familia) + ' · ' + escapar(celda.nivel)
        + '</h3></div><span class="mapa-estado mapa-estado--' + meta.clase + '">'
        + meta.icono + ' ' + escapar(celda.estado) + '</span></header>'
        + '<p><strong>Motivo:</strong> ' + escapar(celda.motivo) + '</p>'
        + '<p><strong>Tarea correctiva:</strong> ' + escapar(texto(celda.tarea_correctiva, 'Pendiente de definir')) + '</p>'
        + (consultas.length
          ? '<p><strong>Consultas previstas en D0:</strong></p><ul>'
              + consultas.map(function (consulta) {
                return '<li>' + escapar(String(consulta.idioma).toUpperCase())
                  + ': ' + escapar(consulta.consulta) + '</li>';
              }).join('') + '</ul>'
          : '<p><strong>Consultas previstas en D0:</strong> no hay una consulta específica para esta combinación.</p>')
        + '</article>';
    }).join('');
  }

  function render(resultado) {
    if (!resultado || !Array.isArray(resultado.celdas) || !Array.isArray(resultado.vacios)) {
      throw new Error('El endpoint devolvió un resultado de auditoría con formato inesperado.');
    }
    datos = resultado;
    if (!datos.celdas.some(function (celda) { return celda.codigo === seleccion; })) {
      seleccion = datos.celdas.length ? datos.celdas[0].codigo : null;
    }
    renderResumen(datos);
    renderGrid(datos);
    renderDetalle(datos);
    renderVacios(datos);
  }

  grid.addEventListener('click', function (event) {
    var botonCelda = event.target.closest('button[data-codigo]');
    if (!botonCelda) return;
    seleccion = botonCelda.getAttribute('data-codigo');
    render(datos);
    detalle.focus();
  });

  boton.addEventListener('click', function () {
    boton.disabled = true;
    estadoCarga.textContent = 'Volviendo a consultar MySQL para ejecutar nuevamente la auditoría…';
    window.location.reload();
  });

  try {
    render(datos);
  } catch (error) {
    estadoCarga.textContent = 'No se pudo mostrar el resultado de la auditoría: ' + error.message;
  }
})();
</script>
