/**
 * Lumi · Rutas
 * ------------------------------------------------------------------
 * Router con dos modos:
 *   - hash    (por defecto): #/productos/12  → sobrevive a recargar la página
 *                            sin tocar el servidor.
 *   - history: /productos/12 → URLs limpias; el servidor debe devolver la
 *                              misma página para esas rutas (fallback).
 *
 *   const router = createRouter({
 *     routes: [
 *       { path: '/', component: 'app-inicio' },
 *       { path: '/productos', component: 'app-productos' },
 *       { path: '/productos/:id', component: 'app-producto' },
 *       { path: '*', component: 'app-no-encontrado' },
 *     ],
 *   });
 */

import { signal } from './reactivity.js';
import { html } from './template.js';
import { warnOnce } from './config.js';

function normalize(path) {
  if (!path) return '/';
  let clean = path.startsWith('/') ? path : `/${path}`;
  clean = clean.replace(/\/{2,}/g, '/');
  if (clean.length > 1) clean = clean.replace(/\/+$/, '');
  return clean || '/';
}

function splitPath(raw) {
  const index = raw.indexOf('?');
  if (index === -1) return { pathname: raw, search: '' };
  return { pathname: raw.slice(0, index), search: raw.slice(index + 1) };
}

function parseQuery(search) {
  const query = {};
  new URLSearchParams(search || '').forEach((value, key) => {
    query[key] = value;
  });
  return query;
}

function compile(pattern) {
  const keys = [];
  let source = '';

  const path = normalize(pattern);
  const segments = path.split('/').filter(Boolean);

  for (const segment of segments) {
    if (segment === '*') {
      source += '(?:/.*)?';
      continue;
    }
    if (segment.startsWith(':')) {
      keys.push(segment.slice(1));
      source += '/([^/]+)';
      continue;
    }
    source += `/${segment.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}`;
  }

  const regex = new RegExp(`^${source || '/'}/?$`);

  return (candidate) => {
    const match = regex.exec(normalize(candidate));
    if (!match) return null;
    const params = {};
    keys.forEach((key, index) => {
      params[key] = decodeURIComponent(match[index + 1] || '');
    });
    return params;
  };
}

let routersActivos = 0;
let routersHash = 0;

export function createRouter(options = {}) {
  const {
    routes = [],
    mode = 'hash',
    base = '',
    scrollToTop = true,
    restoreScroll = true,
  } = options;

  const compiled = routes.map((route) => ({ ...route, matcher: compile(route.path) }));
  const notFoundRoute = compiled.find((route) => route.path === '*') || null;
  const [current, setCurrent] = signal(null);

  const beforeGuards = [];
  const afterHooks = [];
  const scrollPositions = new Map();

  let lastHref = null;
  let ultimoPath = null;
  let restaurarScroll = false;

  routersActivos += 1;
  if (mode === 'hash') {
    routersHash += 1;
    if (routersHash > 1) {
      warnOnce(
        'router:hash',
        '[lumi] hay más de un router en modo hash; competirán por el mismo #. Destruye el anterior con router.destroy().'
      );
    }
  }

  function rawLocation() {
    if (mode === 'hash') {
      const hash = window.location.hash.slice(1);
      return hash || '/';
    }
    let pathname = window.location.pathname;
    if (base && pathname.startsWith(base)) pathname = pathname.slice(base.length) || '/';
    return `${pathname}${window.location.search}`;
  }

  function resolve(rawPath) {
    const { pathname, search } = splitPath(rawPath);
    const path = normalize(pathname);

    for (const route of compiled) {
      if (route.path === '*') continue;
      const params = route.matcher(path);
      if (params) {
        return { route, params, query: parseQuery(search), path, href: rawPath };
      }
    }

    if (notFoundRoute) {
      return { route: notFoundRoute, params: {}, query: parseQuery(search), path, href: rawPath, notFound: true };
    }
    return null;
  }

  function href(path) {
    const target = path.startsWith('/') ? path : `/${path}`;
    return mode === 'hash' ? `#${target}` : `${base}${target}`;
  }

  function guardarScroll() {
    const matched = current();
    if (matched) scrollPositions.set(matched.path, window.scrollY || 0);
  }

  function sync() {
    const raw = rawLocation();
    const matched = resolve(raw);
    const anterior = current();

    for (const guard of [...beforeGuards]) {
      const result = guard(matched, anterior);
      if (result === false) return;
      if (typeof result === 'string') {
        navigate(result, { replace: true });
        return;
      }
    }

    if (matched && typeof matched.route.redirect === 'string') {
      navigate(matched.route.redirect, { replace: true });
      return;
    }

    if (matched && typeof matched.route.guard === 'function') {
      const allowed = matched.route.guard(matched, anterior);
      if (allowed === false) return;
      if (typeof allowed === 'string') {
        navigate(allowed, { replace: true });
        return;
      }
    }

    lastHref = matched ? matched.href : null;
    setCurrent(matched);

    const nueva = matched ? matched.path : null;
    const previa = anterior ? anterior.path : ultimoPath;

    if (previa !== nueva) {
      if (restaurarScroll && restoreScroll && scrollPositions.has(nueva)) {
        window.scrollTo({ top: scrollPositions.get(nueva) || 0 });
      } else if (scrollToTop) {
        window.scrollTo({ top: 0 });
      }
      restaurarScroll = false;
    }

    ultimoPath = nueva;

    for (const hook of [...afterHooks]) {
      try {
        hook(matched, anterior);
      } catch (error) {
        console.error('[lumi] error en afterEach', error);
      }
    }
  }

  function navigate(path, navigateOptions = {}) {
    const target = path.startsWith('/') ? path : `/${path}`;
    const replace = Boolean(navigateOptions.replace);

    guardarScroll();

    if (mode === 'hash') {
      const nextHash = `#${target}`;
      if (window.location.hash === nextHash) {
        sync();
        return;
      }
      if (replace) {
        window.history.replaceState(null, '', nextHash);
        sync();
      } else {
        window.location.hash = target;
      }
      return;
    }

    const url = `${base}${target}`;
    if (replace) window.history.replaceState(null, '', url);
    else window.history.pushState(null, '', url);
    sync();
  }

  function back() {
    guardarScroll();
    restaurarScroll = true;
    window.history.back();
  }

  function isActive(path, isActiveOptions = {}) {
    const matched = current();
    if (!matched) return false;
    const target = normalize(path);
    if (isActiveOptions.exact === false) {
      return matched.path === target || matched.path.startsWith(`${target}/`);
    }
    return matched.path === target;
  }

  function setQuery(patch = {}, navigateOptions = {}) {
    const matched = current();
    const path = matched ? matched.path : '/';
    const query = { ...(matched ? matched.query : {}), ...patch };

    for (const key of Object.keys(query)) {
      if (query[key] === undefined || query[key] === null || query[key] === '') delete query[key];
    }

    const search = new URLSearchParams(query).toString();
    navigate(search ? `${path}?${search}` : path, navigateOptions);
  }

  function beforeEach(fn) {
    if (typeof fn !== 'function') return () => {};
    beforeGuards.push(fn);
    return () => {
      const index = beforeGuards.indexOf(fn);
      if (index >= 0) beforeGuards.splice(index, 1);
    };
  }

  function afterEach(fn) {
    if (typeof fn !== 'function') return () => {};
    afterHooks.push(fn);
    return () => {
      const index = afterHooks.indexOf(fn);
      if (index >= 0) afterHooks.splice(index, 1);
    };
  }

  const onPop = () => {
    restaurarScroll = true;
    sync();
  };

  const listeners = [];
  if (mode === 'hash') {
    window.addEventListener('hashchange', sync);
    window.addEventListener('popstate', onPop);
    listeners.push(['hashchange', sync], ['popstate', onPop]);
  } else {
    window.addEventListener('popstate', onPop);
    listeners.push(['popstate', onPop]);
  }

  function destroy() {
    routersActivos = Math.max(0, routersActivos - 1);
    if (mode === 'hash') routersHash = Math.max(0, routersHash - 1);
    for (const [name, listener] of listeners) window.removeEventListener(name, listener);
    listeners.length = 0;
  }

  sync();

  return {
    mode,
    base,
    current,
    navigate,
    href,
    resolve,
    back,
    isActive,
    setQuery,
    beforeEach,
    afterEach,
    refresh: sync,
    destroy,
    get path() {
      const matched = current();
      return matched ? matched.path : '/';
    },
    get route() {
      const matched = current();
      return matched ? matched.route : null;
    },
    get params() {
      const matched = current();
      return matched ? matched.params : {};
    },
    get query() {
      const matched = current();
      return matched ? matched.query : {};
    },
  };
}

/**
 * Devuelve una función que crea el elemento del componente de la ruta actual.
 * Se usa dentro de una plantilla: ${view()}
 */
export function createRouterView(router) {
  return function view() {
    const matched = router.current();
    if (!matched) return null;

    const route = matched.route;
    const element = document.createElement(route.component);

    if (route.props) {
      const props = typeof route.props === 'function' ? route.props(matched) : route.props;
      Object.assign(element, props);
    }

    element.params = matched.params;
    element.query = matched.query;
    element.route = route;
    element.path = matched.path;

    return element;
  };
}

/**
 * Enlace con clase activa automática.
 *   ${routerLink(router, '/productos', 'Productos')}
 */
export function routerLink(router, path, label, options = {}) {
  const active = router.isActive(path, { exact: options.exact });
  return {
    href: router.href(path),
    label,
    active,
    className: active ? options.activeClass || 'active' : '',
  };
}

/**
 * Enlace listo para una plantilla, con clase activa automática.
 *   ${linkTo(router, '/productos', 'Productos', { className: 'nav-link' })}
 */
export function linkTo(router, path, content, options = {}) {
  const active = router.isActive(path, { exact: options.exact });
  const className = [options.className || '', active ? options.activeClass || 'active' : '']
    .filter(Boolean)
    .join(' ');

  return html`<a
    href=${router.href(path)}
    class=${className}
    @click=${options.onClick}
  >${content}</a>`;
}
