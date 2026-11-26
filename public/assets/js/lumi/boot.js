/**
 * Lumi · arranque para fragmentos cargados por AJAX
 * ------------------------------------------------------------------
 * Script clásico (no module) para que jQuery lo ejecute cuando la vista se
 * inyecta con .html(). Carga auto.js y monta los [data-lumi] nuevos.
 *
 *   <script src="/js/lumi/boot.js"></script>
 */

(function () {
  import('/js/lumi/auto.js').catch(function (error) {
    console.error('[lumi] no se pudo cargar auto.js', error);
  });
})();
