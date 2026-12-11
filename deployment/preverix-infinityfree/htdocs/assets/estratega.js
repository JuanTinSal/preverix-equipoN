(function () {
  'use strict';

  var chat = document.getElementById('estratega-chat');
  if (!chat) return;

  var endpoint = chat.dataset.endpoint;
  var csrf = chat.dataset.csrfToken;
  var messages = document.getElementById('estratega-mensajes');
  var form = document.getElementById('estratega-form');
  var input = document.getElementById('estratega-pregunta');
  var sendButton = document.getElementById('estratega-enviar');
  var planButton = document.getElementById('estratega-generar-plan');
  var status = document.getElementById('estratega-estado');
  var activeRequest = false;

  function element(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function appendMessage(role, text) {
    var article = element('article', 'estratega-message estratega-message--' + role);
    article.appendChild(element(
      'div',
      'estratega-message__label',
      role === 'user' ? 'Tú' : 'PREVERIX · Estratega R01'
    ));
    article.appendChild(element('p', '', text));
    messages.appendChild(article);
    return article;
  }

  function appendList(container, title, values) {
    if (!values || !Object.keys(values).length) return;
    var section = element('section', 'estratega-evidence');
    section.appendChild(element('h4', '', title));
    Object.keys(values).forEach(function (key) {
      var value = values[key];
      var card = element('article', 'estratega-evidence__card');
      card.appendChild(element('strong', '', value.codigo || value.id || key));
      if (value.simulada === true || value.fuente_simulada === true) {
        card.appendChild(element('span', 'estratega-simulated', 'DEMO · Simulado'));
      }
      if (value.titulo_original) {
        card.appendChild(element('p', '', value.titulo_original));
      }
      if (value.familia || value.nivel) {
        card.appendChild(element('p', '', [value.familia, value.nivel].filter(Boolean).join(' · ')));
      }
      if (value.texto_literal) {
        var quote = element('blockquote', '', '“' + value.texto_literal + '”');
        card.appendChild(quote);
        card.appendChild(element(
          'p',
          'estratega-evidence__meta',
          'Evidencia: ' + (value.evidencia || 'N/D')
            + ' · Vigencia: ' + (value.vigencia || 'N/D')
        ));
      }
      if (value.fuente && typeof value.fuente === 'object') {
        var source = value.fuente;
        card.appendChild(element(
          'p',
          'estratega-evidence__meta',
          'Fuente ' + (source.codigo || source.id || 'N/D')
            + ' · ' + (source.tipo || 'tipo no registrado')
            + ' · Consulta: ' + (source.fecha_consulta || 'N/D')
        ));
        if (source.simulada === true) {
          card.appendChild(element('span', 'estratega-simulated', 'Fuente simulada'));
        }
        if (source.enlace_documento) {
          try {
            var url = new URL(source.enlace_documento, window.location.href);
            if (url.protocol === 'https:' || url.protocol === 'http:') {
              var link = element('a', '', 'Abrir fuente');
              link.href = url.href;
              link.target = '_blank';
              link.rel = 'noopener noreferrer';
              card.appendChild(link);
            }
          } catch (error) {
            card.appendChild(element('p', 'estratega-evidence__meta', 'Enlace de fuente no válido.'));
          }
        }
      }
      section.appendChild(card);
    });
    container.appendChild(section);
  }

  function appendPlan(container, plan) {
    if (!Array.isArray(plan) || plan.length === 0) return;
    var section = element('section', 'estratega-plan');
    section.appendChild(element('h4', '', 'Propuesta R01 · pendiente de decisión humana'));
    var list = element('ol', 'estratega-plan__list');
    plan.forEach(function (action, index) {
      var item = element('li', 'estratega-plan__item');
      item.appendChild(element('span', 'estratega-plan__step', 'Paso ' + (index + 1)));
      item.appendChild(element('strong', '', action.paso));
      item.appendChild(element(
        'p',
        '',
        'Cargo: ' + (action.cargo_codigo || 'sin cargo identificado')
          + ' · Canal: ' + action.canal
      ));
      var ratings = element('div', 'estratega-plan__ratings');
      ratings.appendChild(element('span', 'estratega-rating estratega-rating--pertinencia', 'Pertinencia · ' + action.pertinencia));
      ratings.appendChild(element('span', 'estratega-rating estratega-rating--confianza', 'Confianza de evidencia · ' + action.confianza));
      item.appendChild(ratings);
      var requiresCheck = action.canal === 'pendiente de verificar';
      item.appendChild(element(
        'span',
        'estratega-verification ' + (requiresCheck ? 'is-pending' : 'is-backed'),
        requiresCheck ? 'Verificación pendiente' : 'Canal respaldado por evidencia citada'
      ));
      if (action.afirmacion_ids && action.afirmacion_ids.length) {
        item.appendChild(element(
          'p',
          'estratega-evidence__meta',
          'Afirmaciones: ' + action.afirmacion_ids.map(function (id) {
            return 'AFIRMACION-' + String(id).padStart(4, '0');
          }).join(', ')
        ));
      }
      if (action.fuente_ids && action.fuente_ids.length) {
        item.appendChild(element(
          'p',
          'estratega-evidence__meta',
          'Fuentes: ' + action.fuente_ids.map(function (id) {
            return 'FUENTE-' + String(id).padStart(4, '0');
          }).join(', ')
        ));
      }
      list.appendChild(item);
    });
    section.appendChild(list);
    container.appendChild(section);
  }

  function appendAssistantTurn(turn) {
    var article = appendMessage('assistant', turn.respuesta || 'No se recibió una respuesta válida.');
    appendPlan(article, turn.plan);
    if (Array.isArray(turn.advertencias) && turn.advertencias.length) {
      var warnings = element('ul', 'estratega-warnings');
      turn.advertencias.forEach(function (warning) {
        warnings.appendChild(element('li', '', warning));
      });
      article.appendChild(warnings);
    }

    if (turn.citas) {
      appendList(article, 'Cargos consultados', turn.citas.cargos);
      appendList(article, 'Afirmaciones y citas', turn.citas.afirmaciones);
      appendList(article, 'Celdas de la matriz', turn.citas.celdas);
      appendList(article, 'Expediente y acciones', turn.citas.expedientes);
    }
    if (Array.isArray(turn.trazas) && turn.trazas.length) {
      var details = element('details', 'estratega-tools');
      details.appendChild(element('summary', '', 'Herramientas consultadas: '
        + (turn.herramientas_consultadas || []).join(', ')));
      turn.trazas.forEach(function (trace) {
        var block = element('section', 'estratega-tools__call');
        block.appendChild(element('h4', '', trace.herramienta));
        var args = element('pre', 'estratega-tools__json');
        args.textContent = 'Argumentos\n' + JSON.stringify(trace.argumentos, null, 2);
        block.appendChild(args);
        var result = element('pre', 'estratega-tools__json');
        result.textContent = 'Resultado real\n' + JSON.stringify(trace.resultado, null, 2);
        block.appendChild(result);
        details.appendChild(block);
      });
      article.appendChild(details);
    }
    if (turn.rfq_recibida === false) {
      article.appendChild(element(
        'p',
        'estratega-evidence__meta',
        'No se ha confirmado una solicitud de cotización recibida.'
      ));
    }
    messages.appendChild(article);
  }

  function setBusy(busy, message) {
    activeRequest = busy;
    sendButton.disabled = busy;
    planButton.disabled = busy;
    input.disabled = busy;
    status.textContent = message || '';
    chat.classList.toggle('is-processing', busy);
  }

  function showError(message) {
    var article = appendMessage('error', message);
    article.setAttribute('role', 'alert');
  }

  function loadHistory() {
    fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) {
        if (!response.ok) throw new Error('No se pudo recuperar el historial del chat.');
        return response.json();
      })
      .then(function (data) {
        if (!Array.isArray(data.historial) || data.historial.length === 0) return;
        messages.textContent = '';
        data.historial.forEach(function (turn) {
          appendMessage('user', turn.pregunta);
          appendAssistantTurn(turn);
        });
      })
      .catch(function () {
        status.textContent = 'No se pudo recuperar el historial anterior.';
      });
  }

  function sendMessage(message) {
    if (activeRequest || !message.trim()) return;
    var question = message.trim();
    input.value = '';
    setBusy(true, 'Consultando herramientas de solo lectura y validando evidencias…');
    fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': csrf
      },
      body: JSON.stringify({ mensaje: question })
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok) throw new Error(data.error || 'La consulta no se pudo completar.');
          return data;
        });
      })
      .then(function (data) {
        appendMessage('user', question);
        if (!data.turno) throw new Error('El servidor no devolvió un turno válido.');
        appendAssistantTurn(data.turno);
        messages.scrollTop = messages.scrollHeight;
      })
      .catch(function (error) {
        appendMessage('user', question);
        showError(error.message);
      })
      .finally(function () {
        setBusy(false, '');
        input.focus();
      });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    sendMessage(input.value);
  });
  input.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      form.requestSubmit();
    }
  });
  document.querySelectorAll('[data-estratega-prompt]').forEach(function (button) {
    button.addEventListener('click', function () {
      sendMessage(button.dataset.estrategaPrompt || '');
    });
  });
  planButton.addEventListener('click', function () {
    sendMessage('Genera un plan comercial R01.');
  });

  loadHistory();
})();
