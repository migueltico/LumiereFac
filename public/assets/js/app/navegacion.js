/**
 * Navegación de la aplicación con el router de Lumi.
 * ------------------------------------------------------------------
 * El shell PHP sigue renderizando el dashboard y los fragmentos de sección
 * se cargan por POST; lo que cambia es que ahora el router de Lumi maneja la
 * URL (#/clientes/lista): al refrescar se mantiene la sección y atrás/adelante
 * funcionan.
 *
 * Las rutas se construyen del propio menú (data-linkto), así que cualquier
 * sección nueva aparece sin tocar este archivo.
 */

import {
  createRouter,
  createRouterView,
  effect,
} from '/js/lumi/index.js';
import './vista-seccion.js';

const host = document.getElementById('bodyContent');
const menu = document.getElementById('main_menu');

if (host && menu) {
  const rutas = [];

  menu.querySelectorAll('li[data-linkto]').forEach((li) => {
    const url = li.dataset.linkto;
    if (!url || url === '/' || url === '/dashboard') return;

    rutas.push({
      path: url,
      component: 'vista-seccion',
      props: { endpoint: url },
      titulo: (li.textContent || '').trim(),
    });
  });

  const router = createRouter({
    mode: 'hash',
    routes: rutas,
    scrollToTop: false,
  });

  // Título de la pestaña con una capacidad del router.
  router.afterEach((to) => {
    if (to && to.route && to.route.titulo) {
      document.title = to.route.titulo + ' · Lumiere';
    }
  });

  const vista = createRouterView(router);

  effect(() => {
    const matched = router.current();

    // Sin hash no se toca nada: queda el dashboard que renderizó PHP.
    if (!matched) return;

    // Cubre la carga inicial (el hook afterEach se registra después del
    // primer sync del router) y marca la sección actual en el menú.
    if (matched.route.titulo) document.title = matched.route.titulo + ' · Lumiere';
    menu.querySelectorAll('li[data-linkto]').forEach((li) => {
      const url = li.dataset.linkto;
      li.classList.toggle('ruta-activa', Boolean(url) && router.isActive(url));
    });

    localStorage.removeItem('saldo');
    localStorage.removeItem('ofertas');

    const main = document.querySelector('.bodyMain');
    if (main) main.scrollTop = 0;

    host.replaceChildren(vista());
  });

  // Compatibilidad: el menú y los scripts viejos llaman a loadPage().
  const loadPageOriginal = window.loadPage;

  window.loadPage = function (evento, link) {
    let url = link || null;

    if (!url && evento) {
      const actual = evento.currentTarget;
      const li =
        actual && actual.dataset && actual.dataset.linkto
          ? actual
          : evento.target && evento.target.closest
            ? evento.target.closest('li[data-linkto]')
            : null;
      url = li ? li.dataset.linkto : null;
    }

    if (!url) {
      if (typeof loadPageOriginal === 'function') return loadPageOriginal(evento, link);
      return;
    }

    if (url === '/dashboard') {
      window.location.href = '/dashboard';
      return;
    }

    if (!rutas.some((ruta) => ruta.path === url)) {
      if (typeof loadPageOriginal === 'function') return loadPageOriginal(evento, link);
      return;
    }

    router.navigate(url);
  };
}
