<header class="pantalla-header"><div><h1>Configuración visual</h1><p>Elige una apariencia accesible para este navegador.</p></div></header>
<section class="card appearance-panel">
  <h2 class="card__titulo">Tema de la interfaz</h2>
  <p>La preferencia se guarda localmente en este navegador. No modifica datos del expediente.</p>
  <div class="appearance-options" role="group" aria-label="Seleccionar tema">
    <button class="btn btn--outline" type="button" data-set-theme="light">☼ Claro</button>
    <button class="btn btn--outline" type="button" data-set-theme="dark">◐ Oscuro</button>
  </div>
  <p id="theme-current" class="texto-sutil" aria-live="polite"></p>
</section>
<script>
(function () {
  'use strict';
  var status = document.getElementById('theme-current');
  var buttons = document.querySelectorAll('[data-set-theme]');
  function report() {
    status.textContent = 'Tema activo: ' + (document.documentElement.dataset.theme === 'dark' ? 'oscuro' : 'claro') + '.';
  }
  buttons.forEach(function (button) {
    button.addEventListener('click', function () {
      var selected = button.dataset.setTheme;
      document.documentElement.dataset.theme = selected;
      try { localStorage.setItem('preverix-theme', selected); } catch (error) {}
      var toggle = document.getElementById('theme-toggle');
      if (toggle) {
        toggle.setAttribute('aria-pressed', selected === 'dark' ? 'true' : 'false');
        toggle.setAttribute('aria-label', selected === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
      }
      report();
    });
  });
  report();
})();
</script>
