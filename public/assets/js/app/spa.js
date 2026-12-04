/**
 * Lumi · arranque de la SPA
 * ------------------------------------------------------------------
 * PHP entrega sesión/menú por API y un HTML mínimo; aquí se crea el router
 * de Lumi (histórico) y se monta el shell con la vista de cada ruta.
 */

import { createRouter, createRouterView, effect } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';
import '/js/app/componentes/app-shell.js';
import '/js/app/componentes/pagina-inicio.js';
import '/js/app/componentes/pagina-dashboard.js';
import '/js/app/componentes/pagina-clientes.js';
import '/js/app/componentes/pagina-usuarios.js';
import '/js/app/componentes/pagina-productos.js';
import '/js/app/componentes/pagina-admin-general.js';
import '/js/app/componentes/pagina-admin-gastos.js';
import '/js/app/componentes/pagina-admin-descuentos.js';
import '/js/app/componentes/pagina-admin-ofertas.js';
import '/js/app/componentes/pagina-admin-descuentos-lote.js';
import '/js/app/componentes/pagina-roles.js';
import '/js/app/componentes/pagina-facturacion-pendientes.js';
import '/js/app/componentes/pagina-facturacion-historial.js';
import '/js/app/componentes/pagina-facturacion-cajas.js';
import '/js/app/componentes/pagina-facturacion-reimpresion.js';
import '/js/app/componentes/pagina-reportes.js';
import '/js/app/componentes/pagina-historial-logs.js';
import '/js/app/componentes/pagina-inventario-etiquetas.js';
import '/js/app/componentes/pagina-inventario-stock.js';
import '/js/app/componentes/pagina-facturacion-pos.js';
import '/js/app/componentes/pagina-facturacion-apartados.js';
import '/js/app/componentes/pagina-admin-categorias-precios.js';
import '/js/app/componentes/pagina-admin-categorias-tallas.js';
import '/js/app/componentes/seccion-pendiente.js';

const raiz = document.getElementById('lumi-app');

const RUTAS = [
  { path: '/app', redirect: '/app/dashboard' },
  { path: '/app/inicio', component: 'pagina-inicio', titulo: 'Inicio' },
  { path: '/app/dashboard', component: 'pagina-dashboard', titulo: 'Dashboard' },
  { path: '/app/clientes', component: 'pagina-clientes', titulo: 'Clientes' },
  { path: '/app/usuarios', component: 'pagina-usuarios', titulo: 'Usuarios' },
  { path: '/app/productos', component: 'pagina-productos', titulo: 'Productos' },
  { path: '/app/admin/general', component: 'pagina-admin-general', titulo: 'Información general' },
  { path: '/app/admin/gastos', component: 'pagina-admin-gastos', titulo: 'Gastos' },
  { path: '/app/admin/descuentos', component: 'pagina-admin-descuentos', titulo: 'Descuentos' },
  { path: '/app/admin/ofertas', component: 'pagina-admin-ofertas', titulo: 'Ofertas' },
  { path: '/app/admin/descuentos-lote', component: 'pagina-admin-descuentos-lote', titulo: 'Descuentos por lote' },
  { path: '/app/roles', component: 'pagina-roles', titulo: 'Permisos por rol' },
  { path: '/app/facturacion/pendientes', component: 'pagina-facturacion-pendientes', titulo: 'Facturas pendientes' },
  { path: '/app/facturacion/historial', component: 'pagina-facturacion-historial', titulo: 'Historial de facturas' },
  { path: '/app/facturacion/cajas', component: 'pagina-facturacion-cajas', titulo: 'Cajas' },
  { path: '/app/facturacion/reprint', component: 'pagina-facturacion-reimpresion', titulo: 'Reimpresión de facturas' },
  { path: '/app/reportes', component: 'pagina-reportes', titulo: 'Reportes' },
  { path: '/app/historial', component: 'pagina-historial-logs', titulo: 'Historial de cambios' },
  { path: '/app/inventario/etiquetas', component: 'pagina-inventario-etiquetas', titulo: 'Impresión de etiquetas' },
  { path: '/app/inventario/stock', component: 'pagina-inventario-stock', titulo: 'Stock y precios' },
  { path: '/app/facturacion/facturar', component: 'pagina-facturacion-pos', titulo: 'Facturar' },
  { path: '/app/facturacion/apartados', component: 'pagina-facturacion-apartados', titulo: 'Apartados' },
  { path: '/app/admin/categorias-precios', component: 'pagina-admin-categorias-precios', titulo: 'Categorías de precios' },
  { path: '/app/admin/categorias-tallas', component: 'pagina-admin-categorias-tallas', titulo: 'Categorías y tallas' },
  { path: '*', component: 'seccion-pendiente', titulo: 'En migración' },
];

function mostrarError(mensaje) {
  if (!raiz) return;
  raiz.innerHTML =
    '<div class="app-arranque"><p>No se pudo iniciar la aplicación.</p><p>' +
    String(mensaje || '') +
    '</p><p><a href="/dashboard">Abrir la aplicación anterior</a></p></div>';
}

async function arrancar() {
  const respuestaSesion = await fetch('/api/sesion', {
    cache: 'no-store',
    headers: { Accept: 'application/json' },
  });

  if (respuestaSesion.status === 401) {
    window.location.href = '/';
    return;
  }

  if (!respuestaSesion.ok) {
    throw new Error('El servidor no devolvió la sesión (HTTP ' + respuestaSesion.status + ').');
  }

  const sesion = await respuestaSesion.json();
  const cargarMenu = async () =>
    fetch('/api/menu?_=' + Date.now(), {
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    });

  let respuestaMenu = await cargarMenu();
  if (!respuestaMenu.ok) {
    throw new Error('El servidor no devolvió el menú (HTTP ' + respuestaMenu.status + ').');
  }

  let menu = await respuestaMenu.json();
  if (Number(sesion.idrol) === 1 && (!Array.isArray(menu) || !menu.some((grupo) => grupo && grupo.id === 'admin'))) {
    // Reintento único ante una sesión recién creada o una respuesta vieja.
    await new Promise((resolve) => setTimeout(resolve, 350));
    respuestaMenu = await cargarMenu();
    if (respuestaMenu.ok) menu = await respuestaMenu.json();
  }
  if (!Array.isArray(menu) || menu.length === 0) {
    throw new Error('El menú de la aplicación llegó vacío.');
  }
  window.__LUMI_SESION__ = sesion;

  const router = createRouter({
    mode: 'history',
    routes: RUTAS,
    scrollToTop: true,
  });

  const shell = document.createElement('app-shell');
  shell.sesion = sesion;
  shell.menu = menu;
  raiz.replaceChildren(shell);

  shell.addEventListener('navegar', (evento) => {
    if (evento.detail) router.navigate(evento.detail);
  });

  // Los enlaces internos usan el router (SPA), sin recargar.
  document.addEventListener('click', (evento) => {
    const enlace = evento.target && evento.target.closest ? evento.target.closest('a[href^="/app"]') : null;
    if (!enlace) return;
    if (enlace.target === '_blank' || evento.metaKey || evento.ctrlKey || evento.shiftKey) return;
    evento.preventDefault();
    router.navigate(enlace.getAttribute('href'));
  });

  const vista = createRouterView(router);

  effect(() => {
    const matched = router.current();
    if (!matched) return;

    shell.ruta = matched.route.path || matched.path;
    if (matched.route.titulo) document.title = matched.route.titulo + ' · Lumiere';

    const host = document.getElementById('vista');
    if (host) host.replaceChildren(vista());
    else document.querySelector('.app-contenido')?.replaceChildren(vista());
  });
}

arrancar().catch((error) => mostrarError(error && error.message ? error.message : error));
















