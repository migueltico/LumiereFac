/**
 * Pruebas del framework Lumi (se ejecutan en el navegador).
 * El resultado se escribe en <pre id="out"> y en data-status del body.
 */

import {
  signal, computed, effect, batch, reactive, untracked,
  html, render, renderEffect, defineComponent, when, repeat, classMap, styleMap,
  createRouter, createRouterView, createStore, linkTo, resource, createForm,
  mount as mountComponent, autoMount, propsFromElement, setErrorHandler,
  pageWindow, configure, persistedSignal, watch, createQuery,
  portal, defineAsyncComponent, inspect, renderTest, fireEvent, waitFor,
  mountApp,
} from '../index.js';

import { notify, dismiss } from '../ui/index.js';

const results = [];
const out = document.getElementById('out');
window.__lumiResults = results;

/* Si algo revienta fuera de un test, que se vea en el reporte en vez de
 * quedarse en "running" para siempre. */
function reportarFalloGlobal(mensaje) {
  document.body.dataset.status = 'fail';
  document.body.dataset.error = mensaje;
  if (out) out.textContent = `ERROR GLOBAL: ${mensaje}`;
  console.error('[pruebas]', mensaje);
}

window.addEventListener('error', (event) => {
  reportarFalloGlobal(String(event.message || event.error) + ' ' + String((event.error && event.error.stack) || ''));
});
window.addEventListener('unhandledrejection', (event) => {
  reportarFalloGlobal(`promesa rechazada: ${String(event.reason && event.reason.message ? event.reason.message : event.reason)}`);
});

function assert(name, condition, detail = '') {
  results.push({ name, ok: Boolean(condition), detail });
  if (!condition) console.error('FALLO:', name, detail);
}

function equal(name, actual, expected) {
  assert(name, Object.is(actual, expected), `esperado ${JSON.stringify(expected)}, recibido ${JSON.stringify(actual)}`);
}

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const mount = (template) => {
  const container = document.createElement('div');
  document.body.appendChild(container);
  const instance = render(container, template);
  return { container, instance };
};

const mountReactive = (templateFn) => {
  const container = document.createElement('div');
  document.body.appendChild(container);
  const stop = renderEffect(container, templateFn);
  return { container, stop };
};

/* ------------------------------------------------------------------ */
/* Reactividad                                                         */
/* ------------------------------------------------------------------ */

{
  const [count, setCount] = signal(0);
  let runs = 0;
  const stop = effect(() => { runs += 1; count(); });
  equal('signal: efecto inicial', runs, 1);
  setCount(1);
  equal('signal: efecto al cambiar', runs, 2);
  setCount(1);
  equal('signal: valor igual no reejecuta', runs, 2);
  stop();
  setCount(2);
  equal('signal: stop detiene el efecto', runs, 2);
}

{
  const [a, setA] = signal(2);
  const doble = computed(() => a() * 2);
  equal('computed: valor inicial', doble(), 4);
  setA(5);
  equal('computed: se recalcula', doble(), 10);
}

{
  const [x, setX] = signal(0);
  const [y, setY] = signal(0);
  let runs = 0;
  effect(() => { runs += 1; x(); y(); });
  runs = 0;
  batch(() => { setX(1); setY(2); });
  equal('batch: un solo efecto para dos señales', runs, 1);
}

{
  const [value] = signal(10);
  let seen = null;
  untracked(() => { seen = value(); });
  equal('untracked: lee sin registrar', seen, 10);
}

{
  const state = reactive({ nombre: 'Ana', edad: 30 });
  let runs = 0;
  effect(() => { runs += 1; state.nombre; });
  equal('reactive: lectura', state.nombre, 'Ana');
  state.nombre = 'Luis';
  equal('reactive: escribe y notifica', runs, 2);
  equal('reactive: valor nuevo', state.nombre, 'Luis');
}

/* ------------------------------------------------------------------ */
/* Plantillas                                                          */
/* ------------------------------------------------------------------ */

{
  const { container } = mount(html`<p class="saludo">Hola ${'mundo'}</p>`);
  equal('template: texto', container.textContent, 'Hola mundo');
  equal('template: atributo estático', container.querySelector('p').className, 'saludo');
}

{
  const [nombre, setNombre] = signal('Ana');
  const { container } = mountReactive(() => html`<h1>Hola ${nombre()}</h1>`);
  const h1 = container.querySelector('h1');
  setNombre('Luis');
  equal('template: actualiza texto', h1.textContent, 'Hola Luis');
  assert('template: reutiliza el nodo', container.querySelector('h1') === h1);
}

{
  const { container } = mount(html`<div class="caja ${'activa'}" data-x=${7}></div>`);
  const div = container.querySelector('div');
  equal('template: atributo compuesto', div.className, 'caja activa');
  equal('template: atributo dinámico', div.getAttribute('data-x'), '7');
}

{
  const [visible, setVisible] = signal(false);
  const { container } = mountReactive(() => html`<button ?disabled=${!visible()}>x</button>`);
  const button = container.querySelector('button');
  assert('template: atributo booleano', button.hasAttribute('disabled'));
  setVisible(true);
  assert('template: atributo booleano se quita', !button.hasAttribute('disabled'));
}

{
  let clicks = 0;
  const { container } = mount(html`<button @click=${() => { clicks += 1; }}>pulsa</button>`);
  container.querySelector('button').dispatchEvent(new Event('click'));
  equal('template: evento', clicks, 1);
}

{
  const { container } = mount(html`<input .value=${'hola'} />`);
  equal('template: propiedad', container.querySelector('input').value, 'hola');
}

{
  let refNode = null;
  const { container } = mount(html`<span ref=${(el) => { refNode = el; }}>x</span>`);
  assert('template: ref', refNode === container.querySelector('span'));
}

{
  const { container } = mount(html`<div>${html`<b>${'dentro'}</b>`}</div>`);
  equal('template: plantilla anidada', container.textContent, 'dentro');
}

{
  const [open, setOpen] = signal(true);
  const { container } = mountReactive(() => html`${when(open, () => html`<p>abierto</p>`, () => html`<p>cerrado</p>`)}`);
  equal('when: verdadero', container.textContent, 'abierto');
  setOpen(false);
  equal('when: falso', container.textContent, 'cerrado');
}

{
  equal('classMap', classMap({ a: true, b: false, c: 1 }), 'a c');
  equal('styleMap', styleMap({ width: '10px', height: null }), 'width: 10px;');
}

/* ------------------------------------------------------------------ */
/* Listas con clave                                                    */
/* ------------------------------------------------------------------ */

{
  const [items, setItems] = signal([
    { id: 1, nombre: 'uno' },
    { id: 2, nombre: 'dos' },
    { id: 3, nombre: 'tres' },
  ]);
  const { container } = mountReactive(() => html`<ul>${repeat(items(), (item) => item.id, (item) => html`<li data-id=${item.id}>${item.nombre}</li>`)}</ul>`);
  const ul = container.querySelector('ul');
  const first = ul.querySelector('li[data-id="1"]');
  equal('repeat: elementos', ul.querySelectorAll('li').length, 3);

  setItems([
    { id: 3, nombre: 'tres' },
    { id: 1, nombre: 'uno' },
    { id: 2, nombre: 'dos' },
  ]);
  const order = [...ul.querySelectorAll('li')].map((li) => li.dataset.id).join(',');
  equal('repeat: reordena', order, '3,1,2');
  assert('repeat: reutiliza el nodo', ul.querySelector('li[data-id="1"]') === first);

  setItems([{ id: 1, nombre: 'uno editado' }, { id: 2, nombre: 'dos' }]);
  equal('repeat: quita elementos', ul.querySelectorAll('li').length, 2);
  equal('repeat: actualiza contenido', ul.querySelector('li[data-id="1"]').textContent, 'uno editado');
}

/* ------------------------------------------------------------------ */
/* Tablas (el parser no debe sacar los marcadores de la tabla)         */
/* ------------------------------------------------------------------ */

{
  const [filas, setFilas] = signal([
    { id: 1, nombre: 'uno' },
    { id: 2, nombre: 'dos' },
  ]);
  const { container } = mountReactive(() => html`
    <table>
      <thead><tr><th>Producto</th></tr></thead>
      <tbody>${repeat(filas(), (fila) => fila.id, (fila) => html`<tr><td>${fila.nombre}</td></tr>`)}</tbody>
    </table>`);
  equal('tabla: filas dentro del tbody', container.querySelectorAll('tbody tr').length, 2);
  setFilas([{ id: 1, nombre: 'uno' }]);
  equal('tabla: actualiza filas', container.querySelectorAll('tbody tr').length, 1);
}

/* ------------------------------------------------------------------ */
/* Componentes                                                         */
/* ------------------------------------------------------------------ */

{
  defineComponent('test-counter', {
    props: { titulo: 'Contador' },
    state: () => ({ total: 0 }),
    template() {
      return html`
        <div class="counter">
          <h4>${this.props.titulo}</h4>
          <button @click=${() => { this.state.total += 1; }}>+</button>
          <span class="total">${this.state.total}</span>
        </div>`;
    },
  });

  const element = document.createElement('test-counter');
  element.setAttribute('titulo', 'Mi contador');
  document.body.appendChild(element);
  await wait(0);

  equal('componente: props por atributo', element.querySelector('h4').textContent, 'Mi contador');
  equal('componente: estado inicial', element.querySelector('.total').textContent, '0');

  element.querySelector('button').dispatchEvent(new Event('click'));
  equal('componente: estado actualiza', element.querySelector('.total').textContent, '1');

  element.titulo = 'Otro título';
  equal('componente: prop por propiedad', element.querySelector('h4').textContent, 'Otro título');

  element.remove();
}

{
  defineComponent('test-shadow', {
    shadow: true,
    styles: ':host{display:block} h2{color:rgb(1, 2, 3)}',
    template() { return html`<h2>en shadow</h2>`; },
  });
  const element = document.createElement('test-shadow');
  document.body.appendChild(element);
  await wait(0);
  assert('componente: shadow dom', Boolean(element.shadowRoot));
  equal('componente: contenido shadow', element.shadowRoot.querySelector('h2').textContent, 'en shadow');
  element.remove();
}

/* ------------------------------------------------------------------ */
/* Store                                                               */
/* ------------------------------------------------------------------ */

{
  const store = createStore({ total: 0 });
  let visto = null;
  const stop = store.subscribe((values) => { visto = values.total; });
  store.state.total = 7;
  equal('store: notifica', visto, 7);
  store.reset();
  equal('store: reset', store.state.total, 0);
  stop();
}

/* ------------------------------------------------------------------ */
/* Router                                                              */
/* ------------------------------------------------------------------ */

{
  const router = createRouter({
    mode: 'hash',
    routes: [
      { path: '/', component: 'app-inicio' },
      { path: '/productos', component: 'app-productos' },
      { path: '/productos/:id', component: 'app-producto' },
      { path: '*', component: 'app-404' },
    ],
  });

  equal('router: ruta raíz', router.resolve('/').route.component, 'app-inicio');
  equal('router: ruta simple', router.resolve('/productos').route.component, 'app-productos');
  equal('router: parámetro', router.resolve('/productos/42').params.id, '42');
  equal('router: consulta', router.resolve('/productos?page=2').query.page, '2');
  equal('router: 404', router.resolve('/no-existe').route.component, 'app-404');
  equal('router: href hash', router.href('/productos'), '#/productos');

  router.navigate('/productos/9');
  await wait(60);
  equal('router: navega', router.current() && router.current().params.id, '9');

  router.navigate('/productos?page=3');
  await wait(60);
  equal('router: navega con consulta', router.current() && router.current().query.page, '3');
}

/* ------------------------------------------------------------------ */
/* Datos asíncronos                                                    */
/* ------------------------------------------------------------------ */

{
  let calls = 0;
  const res = resource(async () => {
    calls += 1;
    await wait(10);
    return { valor: 42 };
  }, { immediate: false });

  equal('resource: estado inicial', res.data(), null);
  const pending = res.load();
  equal('resource: cargando', res.loading(), true);
  await pending;
  equal('resource: datos', res.data().valor, 42);
  equal('resource: deja de cargar', res.loading(), false);
  equal('resource: llamadas', calls, 1);
}

{
  const res = resource(async () => {
    throw new Error('boom');
  }, { immediate: false });
  await res.load();
  equal('resource: error', res.error().message, 'boom');
  equal('resource: no cargando tras error', res.loading(), false);
}

{
  let resolveFirst = null;
  let call = 0;
  const res = resource(async () => {
    call += 1;
    if (call === 1) {
      return new Promise((resolve) => {
        resolveFirst = resolve;
      });
    }
    return 'segunda';
  }, { immediate: false });

  const first = res.load();
  const second = res.load();
  await second;
  resolveFirst('primera');
  await first;
  equal('resource: descarta respuesta vieja', res.data(), 'segunda');
}

/* ------------------------------------------------------------------ */
/* Formularios                                                         */
/* ------------------------------------------------------------------ */

{
  const form = createForm(
    { nombre: '', email: '', edad: '', clave: '', repetir: '' },
    {
      nombre: { required: true, min: 3 },
      email: { required: true, email: true },
      edad: { min: 18, max: 99 },
      clave: { required: true },
      repetir: { match: 'clave' },
    }
  );

  equal('form: inválido al inicio', form.valid(), false);
  form.validateField('nombre');
  equal('form: obligatorio', form.errors.nombre, 'Este campo es obligatorio');

  form.set('nombre', 'Al');
  form.validateField('nombre');
  equal('form: mínimo', form.errors.nombre, 'Debe tener al menos 3');

  form.set('nombre', 'Ana María');
  equal('form: campo válido', form.validateField('nombre'), true);

  form.set('email', 'ana@ejemplo.com');
  form.validateField('email');
  equal('form: email válido', form.errors.email, '');

  form.set('edad', 15);
  form.validateField('edad');
  equal('form: edad mínima', form.errors.edad, 'Debe tener al menos 18');

  form.set('clave', 'abc');
  form.set('repetir', 'abd');
  form.validateField('repetir');
  equal('form: coincidencia', form.errors.repetir, 'Los valores no coinciden');

  equal('form: validación global falsa', form.validate(), false);

  form.set('repetir', 'abc');
  form.set('edad', 20);
  equal('form: validación global verdadera', form.validate(), true);

  let recibido = null;
  const enviar = form.handleSubmit(async (values) => {
    recibido = { ...values };
  });
  await enviar({ preventDefault() {} });
  equal('form: envío recibe valores', recibido && recibido.nombre, 'Ana María');
  equal('form: submitting termina', form.submitting(), false);

  form.reset();
  equal('form: reset', form.values.nombre, '');
  equal('form: reset limpia errores', form.errors.nombre, '');
}

/* ------------------------------------------------------------------ */
/* Enlaces de ruta                                                     */
/* ------------------------------------------------------------------ */

{
  const router = createRouter({ routes: [{ path: '/', component: 'x-inicio' }] });
  router.navigate('/');
  await wait(60);
  const { container } = mountReactive(() => linkTo(router, '/', 'Inicio', { className: 'nav' }));
  const anchor = container.querySelector('a');
  equal('linkTo: href', anchor.getAttribute('href'), '#/');
  equal('linkTo: clase activa', anchor.className, 'nav active');
}

/* ------------------------------------------------------------------ */
/* Errores, estilos y composición                                      */
/* ------------------------------------------------------------------ */

{
  defineComponent('test-broken', {
    state: () => ({ fallar: true }),
    template() {
      if (this.state.fallar) throw new Error('fallo de prueba');
      return html`<p>recuperado</p>`;
    },
  });

  const element = document.createElement('test-broken');
  document.body.appendChild(element);
  await wait(0);
  assert('errores: muestra fallback', Boolean(element.querySelector('[data-lumi-error]')));
  assert('errores: no rompe la página', document.body.contains(element));

  element.state.fallar = false;
  equal('errores: se recupera', element.textContent, 'recuperado');
  element.remove();
}

{
  defineComponent('test-styled', {
    styles: '& .caja { color: rgb(1, 2, 3); }',
    template() {
      return html`<div class="caja">x</div>`;
    },
  });

  const style = document.querySelector('style[data-lumi-style="test-styled"]');
  assert('estilos: inyecta la hoja', Boolean(style));
  assert('estilos: acota al componente', style.textContent.includes('test-styled .caja'));
}

{
  defineComponent('test-card', {
    props: { content: null },
    template() {
      return html`<div class="card">${this.props.content}</div>`;
    },
  });

  const element = document.createElement('test-card');
  element.content = html`<b>contenido</b>`;
  document.body.appendChild(element);
  await wait(0);
  equal('composición: contenido por prop', element.querySelector('.card').textContent, 'contenido');
  element.remove();
}

{
  defineComponent('test-setup', {
    state: () => ({ base: 3 }),
    setup() {
      return { triple: computed(() => this.state.base * 3) };
    },
    template() {
      return html`<p>${this.setup.triple()}</p>`;
    },
  });

  const element = document.createElement('test-setup');
  document.body.appendChild(element);
  await wait(0);
  equal('setup: valor derivado', element.textContent, '9');
  element.state.base = 4;
  equal('setup: reacciona al estado', element.textContent, '12');
  element.remove();
}

/* ------------------------------------------------------------------ */
/* Montaje en HTML existente                                           */
/* ------------------------------------------------------------------ */

{
  defineComponent('test-mounted', {
    props: { texto: '' },
    template() {
      return html`<p>${this.props.texto}</p>`;
    },
  });

  const host = document.createElement('div');
  document.body.appendChild(host);
  const element = mountComponent('test-mounted', host, { texto: 'hola' });
  equal('mount: reemplaza el contenedor', document.body.contains(element), true);
  equal('mount: aplica props', element.textContent, 'hola');
  element.remove();
}

{
  const node = document.createElement('div');
  node.setAttribute('data-props', '{"sucursal":"Alajuela","limite":50}');
  node.setAttribute('data-solo-lectura', 'true');
  node.setAttribute('data-nombre', 'Ana');
  const props = propsFromElement(node);
  equal('props: desde JSON', props.sucursal, 'Alajuela');
  equal('props: número', props.limite, 50);
  equal('props: camelCase', props.soloLectura, true);
  equal('props: texto', props.nombre, 'Ana');
}

{
  defineComponent('test-auto', {
    props: { texto: '' },
    template() {
      return html`<span>${this.props.texto}</span>`;
    },
  });

  const host = document.createElement('div');
  host.innerHTML = `
    <div data-lumi="test-auto" data-texto="uno"></div>
    <div data-lumi="test-auto" data-props='{"texto":"dos"}'></div>
  `;
  document.body.appendChild(host);

  const mounted = await autoMount(host);
  equal('autoMount: monta todos', mounted.length, 2);
  equal('autoMount: primer texto', mounted[0].textContent, 'uno');
  equal('autoMount: segundo texto', mounted[1].textContent, 'dos');
  equal('autoMount: reemplaza marcadores', host.querySelectorAll('[data-lumi]').length, 0);
  host.remove();
}

/* ------------------------------------------------------------------ */
/* Errores y limpieza                                                  */
/* ------------------------------------------------------------------ */

{
  const capturados = [];
  setErrorHandler((error) => capturados.push(error.message));

  const [valor, setValor] = signal(0);
  const stop = effect(() => {
    if (valor() === 1) throw new Error('efecto roto');
  });

  let lanzo = false;
  try {
    setValor(1);
  } catch (error) {
    lanzo = true;
  }

  assert('errores: el efecto no rompe a quien escribe', !lanzo);
  equal('errores: el handler recibe el error', capturados[0], 'efecto roto');

  stop();
  setErrorHandler(null);
}

{
  const router = createRouter({
    routes: [
      { path: '/a', component: 'x-a' },
      { path: '/b', component: 'x-b' },
    ],
  });

  router.navigate('/a');
  await wait(60);
  const antes = router.path;
  router.destroy();

  window.location.hash = '#/b';
  await wait(60);
  equal('router: destroy deja de escuchar', router.path, antes);
}

/* ------------------------------------------------------------------ */
/* Endurecimiento: bucles y limpieza                                   */
/* ------------------------------------------------------------------ */

{
  const capturados = [];
  setErrorHandler((error) => capturados.push(error.message));

  const [n, setN] = signal(0);
  const stop = effect(() => {
    if (n() < 5000) setN(n() + 1);
  });

  assert('bucle: se detecta', capturados.some((mensaje) => mensaje.includes('bucle infinito')));
  assert('bucle: no se queda colgado', n() < 5000);

  stop();
  setErrorHandler(null);
}

{
  const registro = [];
  defineComponent('test-ref-cleanup', {
    template() {
      return html`<div
        ref=${() => {
          registro.push('monta');
          return () => registro.push('limpia');
        }}
      >x</div>`;
    },
  });

  const element = document.createElement('test-ref-cleanup');
  document.body.appendChild(element);
  await wait(0);
  equal('ref: se monta', registro[0], 'monta');

  element.remove();
  await wait(0);
  assert('ref: se limpia al desmontar', registro.includes('limpia'));
}

{
  const registro = [];
  const [visible, setVisible] = signal(true);
  const host = document.createElement('div');
  document.body.appendChild(host);

  const stop = renderEffect(host, () => html`${when(visible(), () => html`<i
    ref=${() => {
      registro.push('monta');
      return () => registro.push('limpia');
    }}
  >x</i>`)}`);

  assert('ref anidado: se monta', registro.includes('monta'));
  setVisible(false);
  assert('ref anidado: se limpia al quitar', registro.includes('limpia'));

  stop();
  host.remove();
}

{
  let resolver = null;
  const res = resource(
    () =>
      new Promise((resolve) => {
        resolver = resolve;
      }),
    { immediate: false }
  );

  const host = document.createElement('div');
  document.body.appendChild(host);
  const stop = renderEffect(host, () => html`<p>${res.loading() ? 'cargando' : String(res.data())}</p>`);

  const pendiente = res.load();
  stop();
  resolver('listo');

  let fallo = false;
  try {
    await pendiente;
  } catch (error) {
    fallo = true;
  }

  assert('async: respuesta tras desmontar no rompe', !fallo);
  host.remove();
}

{
  defineComponent('test-churn', {
    state: () => ({ n: 0 }),
    template() {
      return html`<p>${this.state.n}</p>`;
    },
  });

  const host = document.createElement('div');
  document.body.appendChild(host);

  for (let i = 0; i < 50; i += 1) {
    const element = document.createElement('test-churn');
    host.appendChild(element);
    element.state.n = i;
    element.remove();
  }

  equal('churn: 50 montajes y desmontajes sin residuos', host.children.length, 0);
  host.remove();
}

{
  let limpiado = false;
  defineComponent('test-setup-cleanup', {
    setup({ onCleanup }) {
      onCleanup(() => {
        limpiado = true;
      });
      return {};
    },
    template() {
      return html`<p>x</p>`;
    },
  });

  const element = document.createElement('test-setup-cleanup');
  document.body.appendChild(element);
  await wait(0);
  element.remove();
  assert('setup: onCleanup al desmontar', limpiado);
}

{
  equal('pageWindow: primera', JSON.stringify(pageWindow(1, 10)), JSON.stringify([1, 2, 3, '…', 10]));
  equal('pageWindow: medio', JSON.stringify(pageWindow(5, 10)), JSON.stringify([1, '…', 3, 4, 5, 6, 7, '…', 10]));
  equal('pageWindow: última', JSON.stringify(pageWindow(10, 10)), JSON.stringify([1, '…', 8, 9, 10]));
  equal('pageWindow: una sola', JSON.stringify(pageWindow(1, 1)), JSON.stringify([1]));
}

{
  const estado = reactive({ accion: null });
  let llamadas = 0;
  const fn = () => {
    llamadas += 1;
  };
  estado.accion = fn;
  equal('reactive: guarda funciones sin ejecutarlas', llamadas, 0);
  assert('reactive: devuelve la misma función', estado.accion === fn);
}

{
  defineComponent('test-callback', {
    props: { onAccion: null },
    template() {
      return html`<button
        @click=${() => {
          if (typeof this.props.onAccion === 'function') this.props.onAccion('hola');
        }}
      >x</button>`;
    },
  });

  let recibido = null;
  const element = document.createElement('test-callback');
  element.onAccion = (valor) => {
    recibido = valor;
  };
  document.body.appendChild(element);
  await wait(0);
  element.querySelector('button').dispatchEvent(new Event('click'));
  equal('props: función como callback', recibido, 'hola');
  element.remove();
}

{
  const [n, setN] = signal(0);
  const registro = [];
  const stop = effect(() => {
    const valor = n();
    registro.push(`run ${valor}`);
    return () => registro.push(`limpia ${valor}`);
  });
  setN(1);
  stop();
  equal('effect: limpia entre corridas y al parar', registro.join(' | '), 'run 0 | limpia 0 | run 1 | limpia 1');
}

{
  const [fn, setFn] = signal(null);
  const original = () => 42;
  setFn.asValue(original);
  assert('signal: asValue guarda funciones', fn() === original);
}

{
  configure({ autoBatch: true });
  try {
    const [n, setN] = signal(0);
    const host = document.createElement('div');
    document.body.appendChild(host);
    const stop = renderEffect(host, () => html`<p>${n()}</p>`);
    setN(1);
    equal('autoBatch: no actualiza en el acto', host.textContent.trim(), '0');
    await wait(0);
    equal('autoBatch: actualiza en el microtask', host.textContent.trim(), '1');
    stop();
    host.remove();
  } finally {
    configure({ autoBatch: false });
  }
}

{
  localStorage.removeItem('lumi:test:valor');
  const [valor, setValor] = persistedSignal('lumi:test:valor', 1);
  equal('storage: valor inicial', valor(), 1);
  setValor(2);
  equal('storage: guarda', JSON.parse(localStorage.getItem('lumi:test:valor')).d, 2);
  const [releido] = persistedSignal('lumi:test:valor', 99);
  equal('storage: hidrata', releido(), 2);
  localStorage.removeItem('lumi:test:valor');
}

{
  localStorage.setItem('lumi:test:version', JSON.stringify({ v: 1, t: Date.now(), d: 'viejo' }));
  const [version] = persistedSignal('lumi:test:version', 'nuevo', { version: 2 });
  equal('storage: versión distinta usa inicial', version(), 'nuevo');
  localStorage.removeItem('lumi:test:version');
}

{
  localStorage.setItem('lumi:test:ttl', JSON.stringify({ v: 1, t: Date.now() - 5000, d: 'viejo' }));
  const [ttl] = persistedSignal('lumi:test:ttl', 'inicial', { ttl: 1000 });
  equal('storage: ttl vencido', ttl(), 'inicial');
  localStorage.removeItem('lumi:test:ttl');
}

{
  localStorage.removeItem('lumi:test:store');
  const prefs = createStore({ filas: 20 }, { persist: 'lumi:test:store', debounce: 0 });
  prefs.state.filas = 50;
  equal('storage: store guarda', JSON.parse(localStorage.getItem('lumi:test:store')).d.filas, 50);
  const copia = createStore({ filas: 20 }, { persist: 'lumi:test:store', debounce: 0 });
  equal('storage: store hidrata', copia.state.filas, 50);
  prefs.destroy();
  copia.destroy();
  localStorage.removeItem('lumi:test:store');
}

{
  defineComponent('test-provider', {
    setup() {
      this.provide('color', 'azul');
      return {};
    },
    template() {
      return html`<p>provider</p>`;
    },
  });

  defineComponent('test-consumer', {
    setup() {
      this.color = this.inject('color', 'gris');
      return {};
    },
    template() {
      return html`<span>${this.color}</span>`;
    },
  });

  const host = document.createElement('div');
  document.body.appendChild(host);

  const provider = document.createElement('test-provider');
  host.appendChild(provider);

  const consumer = document.createElement('test-consumer');
  provider.appendChild(consumer);

  await wait(0);
  equal('contexto: inject encuentra el valor', consumer.textContent.trim(), 'azul');

  const huerfano = document.createElement('test-consumer');
  host.appendChild(huerfano);
  await wait(0);
  equal('contexto: fallback sin proveedor', huerfano.textContent.trim(), 'gris');

  host.remove();
}

{
  const [n, setN] = signal(0);
  const cambios = [];
  const stop = watch(n, (nuevo, viejo) => cambios.push(`${viejo}->${nuevo}`));
  setN(1);
  setN(2);
  equal('watch: recibe nuevo y anterior', cambios.join(','), '0->1,1->2');
  stop();
}

{
  let intentos = 0;
  const res = resource(
    async () => {
      intentos += 1;
      if (intentos < 3) throw new Error('fallo');
      return 'ok';
    },
    { retry: { attempts: 3, delay: 1 } }
  );
  await wait(40);
  equal('resource: reintenta hasta lograrlo', res.data(), 'ok');
  equal('resource: número de intentos', intentos, 3);
}

{
  let abortado = false;
  const res = resource(
    (args, ctx) =>
      new Promise((resolve, reject) => {
        ctx.signal.addEventListener('abort', () => {
          abortado = true;
          reject(new DOMException('Aborted', 'AbortError'));
        });
      }),
    { immediate: false }
  );
  res.load({});
  res.cancel();
  await wait(10);
  assert('resource: aborta la petición anterior', abortado);
}

{
  const [page, setPage] = signal(1);
  const llamadas = [];
  const q = createQuery(
    async ({ page: current }) => {
      llamadas.push(current);
      return { page: current };
    },
    { params: () => ({ page: page() }) }
  );

  await wait(15);
  equal('query: carga inicial', q.data().page, 1);

  setPage(2);
  await wait(15);
  equal('query: recarga al cambiar params', q.data().page, 2);
  equal('query: llamadas', llamadas.join(','), '1,2');

  q.stop();
}

{
  const destino = document.createElement('div');
  destino.id = 'test-portal-destino';
  document.body.appendChild(destino);

  const host = document.createElement('div');
  document.body.appendChild(host);

  const stop = renderEffect(
    host,
    () => html`<p>padre</p>${portal(html`<strong>fuera</strong>`, '#test-portal-destino')}`
  );
  await wait(0);

  assert('portal: monta fuera del padre', destino.textContent.includes('fuera'));
  assert('portal: no queda dentro del padre', !host.textContent.includes('fuera'));

  host.remove();
  await wait(0);
  assert('portal: limpia al desmontar', !destino.textContent.includes('fuera'));

  stop();
  destino.remove();
}

{
  defineComponent('test-async-inner', {
    template() {
      return html`<span>cargado</span>`;
    },
  });

  defineAsyncComponent('test-async-host', async () => ({ tag: 'test-async-inner' }));

  const element = document.createElement('test-async-host');
  document.body.appendChild(element);

  await wait(30);
  equal('async: monta el componente cargado', element.textContent.trim(), 'cargado');
  element.remove();
}

{
  defineComponent('test-util', {
    state: () => ({ veces: 0 }),
    template() {
      return html`<button
        @click=${() => {
          this.state.veces += 1;
        }}
      >${this.state.veces}</button>`;
    },
  });

  const { element, cleanup } = await renderTest('test-util');
  fireEvent.click(element.querySelector('button'));
  equal('testing: click actualiza', element.textContent.trim(), '1');
  await waitFor(() => element.textContent.trim() === '1');
  cleanup();
}

{
  const info = inspect();
  assert('devtools: registra componentes', info.components.some((item) => item.componente === 'test-async-inner'));
  assert('devtools: cuenta renders', info.totalRenders > 0);
}

{
  const form = createForm({ nombre: 'Ana' }, { nombre: { required: true, min: 3 } });
  equal('form: isDirty inicial', form.isDirty(), false);
  form.set('nombre', 'Ana María');
  equal('form: isDirty tras cambio', form.isDirty(), true);
  form.setErrors({ nombre: 'Ya existe' });
  equal('form: setErrors', form.errors.nombre, 'Ya existe');
  form.clearErrors();
  equal('form: clearErrors', form.errors.nombre, '');
}

{
  let llamadas = 0;
  const form = createForm(
    { email: '' },
    {
      email: {
        required: true,
        email: true,
        validateAsync: async (valor) => {
          llamadas += 1;
          return valor === 'ocupado@x.com' ? 'Ese correo ya está registrado' : '';
        },
      },
    }
  );

  form.set('email', 'libre@x.com');
  equal('form: validación asíncrona válida', await form.validateAsync(), true);
  equal('form: llamó al validador', llamadas, 1);

  form.set('email', 'ocupado@x.com');
  equal('form: validación asíncrona inválida', await form.validateAsync(), false);
  equal('form: error asíncrono', form.errors.email, 'Ese correo ya está registrado');
}

{
  const el = document.createElement('lumi-pagination');
  el.page = 1;
  el.total = 10;
  document.body.appendChild(el);
  await wait(0);

  const cambios = [];
  el.addEventListener('cambio', (event) => cambios.push(event.detail.page));

  const dos = [...el.querySelectorAll('.page-link')].find((boton) => boton.textContent.trim() === '2');
  dos.dispatchEvent(new MouseEvent('click', { bubbles: true }));
  equal('pagination: emite cambio', cambios[0], 2);
  el.remove();
}

{
  const el = document.createElement('lumi-table');
  el.columns = [
    { key: 'nombre', label: 'Nombre' },
    { key: 'total', label: 'Total', render: (fila) => `₡${fila.total}` },
  ];
  el.rows = [
    { id: 1, nombre: 'Ana', total: 100 },
    { id: 2, nombre: 'Luis', total: 200 },
  ];
  el.rowKey = 'id';
  document.body.appendChild(el);
  await wait(0);

  assert('table: pinta filas', el.querySelectorAll('tbody tr').length === 2);
  assert('table: usa render de columna', el.textContent.includes('₡100'));

  const eventos = [];
  el.addEventListener('fila', (event) => eventos.push(event.detail.fila.nombre));
  el.querySelector('tbody tr').dispatchEvent(new MouseEvent('click', { bubbles: true }));
  equal('table: emite fila', eventos[0], 'Ana');
  el.remove();
}

{
  const el = document.createElement('lumi-modal');
  el.title = 'Editar';
  el.content = html`<p>cuerpo del modal</p>`;
  document.body.appendChild(el);
  await wait(0);

  assert('modal: cerrado no dibuja', !document.querySelector('.lumi-modal-fondo'));

  el.open = true;
  await wait(0);
  const fondo = document.querySelector('.lumi-modal-fondo');
  assert('modal: abierto dibuja', Boolean(fondo));
  assert('modal: muestra contenido', document.body.textContent.includes('cuerpo del modal'));

  let cerrados = 0;
  el.addEventListener('cerrar', () => {
    cerrados += 1;
  });
  fondo.querySelector('.lumi-modal-cerrar').dispatchEvent(new MouseEvent('click', { bubbles: true }));
  equal('modal: emite cerrar', cerrados, 1);

  el.open = false;
  await wait(0);
  assert('modal: desaparece al cerrar', !document.querySelector('.lumi-modal-fondo'));
  el.remove();
}

{
  const el = document.createElement('lumi-tabs');
  el.tabs = [
    { id: 'a', label: 'Uno', content: html`<p>contenido A</p>` },
    { id: 'b', label: 'Dos', content: html`<p>contenido B</p>` },
  ];
  el.active = 'a';
  document.body.appendChild(el);
  await wait(0);

  assert('tabs: contenido activo', el.textContent.includes('contenido A'));

  const cambios = [];
  el.addEventListener('cambio', (event) => cambios.push(event.detail.id));
  [...el.querySelectorAll('.lumi-tab')]
    .find((boton) => boton.textContent.trim() === 'Dos')
    .dispatchEvent(new MouseEvent('click', { bubbles: true }));
  equal('tabs: emite cambio', cambios[0], 'b');

  el.active = 'b';
  await wait(0);
  assert('tabs: cambia contenido', el.textContent.includes('contenido B'));
  el.remove();
}

{
  const form = createForm({ nombre: '' }, { nombre: { required: true, min: 3 } });
  const el = document.createElement('lumi-field');
  el.form = form;
  el.name = 'nombre';
  el.label = 'Nombre';
  document.body.appendChild(el);
  await wait(0);

  const input = el.querySelector('input');
  fireEvent.input(input, 'Ana');
  equal('field: actualiza el formulario', form.values.nombre, 'Ana');

  fireEvent.input(input, 'Al');
  input.dispatchEvent(new Event('blur', { bubbles: true }));
  assert('field: muestra el error', el.textContent.includes('al menos 3'));
  el.remove();
}

{
  const id = notify('Guardado', { tipo: 'exito', duracion: 0 });
  await wait(0);
  assert('toast: aparece', document.body.textContent.includes('Guardado'));
  dismiss(id);
  await wait(0);
  assert('toast: se cierra', !document.body.textContent.includes('Guardado'));
}

{
  const router = createRouter({
    routes: [
      { path: '/', component: 'test-r-inicio' },
      { path: '/a', component: 'test-r-a' },
      { path: '/b', component: 'test-r-b' },
    ],
  });

  router.navigate('/a');
  await wait(30);
  assert('router: isActive', router.isActive('/a'));
  assert('router: isActive negativo', !router.isActive('/'));

  router.setQuery({ page: '2', filtro: 'ana' });
  await wait(30);
  equal('router: setQuery', router.query.page, '2');
  equal('router: setQuery conserva la ruta', router.path, '/a');

  const visitas = [];
  const quitar = router.beforeEach((to) => {
    visitas.push(to ? to.path : null);
  });
  router.navigate('/b');
  await wait(30);
  assert('router: beforeEach', visitas.includes('/b'));
  quitar();

  router.destroy();
}

{
  defineComponent('test-mount-app', {
    template() {
      return html`<span>montado</span>`;
    },
  });

  const contenedor = document.createElement('div');
  document.body.appendChild(contenedor);

  const { element, dispose } = mountApp('test-mount-app', contenedor);
  equal('mountApp: monta', element.textContent.trim(), 'montado');
  dispose();
  assert('mountApp: dispose lo quita', !element.isConnected);
}

{
  defineComponent('test-secciones', {
    props: { etiqueta: 'Pulsos' },
    css: '& .contador { font-weight: 700 }',
    script() {
      const [total, setTotal] = signal(0);
      const sumar = () => setTotal(total() + 1);
      return { total, sumar };
    },
    html({ total, sumar }) {
      return html`<button class="contador" @click=${sumar}>
        ${this.props.etiqueta}: ${total()}
      </button>`;
    },
  });

  const element = document.createElement('test-secciones');
  document.body.appendChild(element);
  await wait(0);

  equal('secciones: html recibe los bindings', element.textContent.trim(), 'Pulsos: 0');
  element.querySelector('button').dispatchEvent(new MouseEvent('click', { bubbles: true }));
  equal('secciones: el estado actualiza', element.textContent.trim(), 'Pulsos: 1');

  const estilo = document.querySelector('style[data-lumi-style="test-secciones"]');
  assert('secciones: css se inyecta acotado', Boolean(estilo) && estilo.textContent.includes('test-secciones .contador'));

  element.remove();
}

{
  const el = document.createElement('lumi-table');
  el.columns = [
    { key: 'nombre', label: 'Nombre' },
    { key: 'total', label: 'Total', type: 'number' },
  ];
  el.rows = [
    { id: 3, nombre: 'C', total: 30 },
    { id: 1, nombre: 'A', total: 10 },
    { id: 2, nombre: 'B', total: 20 },
  ];
  el.rowKey = 'id';
  el.sortable = true;
  document.body.appendChild(el);
  await wait(0);

  const encabezados = el.querySelectorAll('thead th');
  encabezados[1].dispatchEvent(new MouseEvent('click', { bubbles: true }));
  await wait(0);
  equal('table: ordena ascendente', el.querySelector('tbody tr').children[1].textContent.trim(), '10');

  encabezados[1].dispatchEvent(new MouseEvent('click', { bubbles: true }));
  await wait(0);
  equal('table: ordena descendente', el.querySelector('tbody tr').children[1].textContent.trim(), '30');

  el.remove();
}

/* ------------------------------------------------------------------ */
/* Props entre componentes anidados                                    */
/* ------------------------------------------------------------------ */

{
  defineComponent('test-hijo-prop', {
    props: { valor: { type: Number, default: 0 } },
    script() {
      const valor = this.props.valor;
      return { valor };
    },
    html({ valor }) {
      return html`<span class="valor">${valor}</span>`;
    },
  });

  defineComponent('test-padre-prop', {
    html() {
      return html`<test-hijo-prop .valor=${7}></test-hijo-prop>`;
    },
  });

  const padre = document.createElement('test-padre-prop');
  document.body.appendChild(padre);
  const hijo = padre.querySelector('test-hijo-prop');
  equal('props anidadas: el hijo recibe el valor', hijo.textContent.trim(), '7');
  equal('props anidadas: sin bucle de render', Boolean(hijo.isConnected), true);
  padre.remove();
}

/* ------------------------------------------------------------------ */
/* Resultados                                                          */
/* ------------------------------------------------------------------ */

const failed = results.filter((r) => !r.ok);
const passed = results.length - failed.length;

out.textContent = [
  ...results.map((r) => `${r.ok ? 'PASS' : 'FAIL'}  ${r.name}${r.ok ? '' : `  → ${r.detail}`}`),
  '',
  `${passed}/${results.length} pruebas correctas`,
].join('\n');

document.body.dataset.status = failed.length === 0 ? 'ok' : 'fail';
document.body.dataset.summary = `${passed}/${results.length}`;
document.title = failed.length === 0 ? 'Lumi tests OK' : `Lumi tests FAIL (${failed.length})`;

