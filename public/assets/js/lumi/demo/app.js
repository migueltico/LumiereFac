/**
 * Demo de Lumi: tienda pequeña con rutas, store, listas con clave,
 * formularios y estado local por componente.
 */

import {
  html,
  defineComponent,
  createRouter,
  createRouterView,
  createStore,
  repeat,
  when,
  computed,
  batch,
  resource,
  createForm,
  nextTick,
} from '../index.js';

/* ------------------------------------------------------------------ */
/* Datos                                                               */
/* ------------------------------------------------------------------ */

const store = createStore({
  productos: [
    { id: 1, nombre: 'Camiseta básica', categoria: 'Ropa', precio: 8500, stock: 24 },
    { id: 2, nombre: 'Jean recto', categoria: 'Ropa', precio: 18900, stock: 5 },
    { id: 3, nombre: 'Tenis urbanos', categoria: 'Calzado', precio: 32500, stock: 12 },
    { id: 4, nombre: 'Gorra plana', categoria: 'Accesorios', precio: 6200, stock: 0 },
    { id: 5, nombre: 'Chaqueta impermeable', categoria: 'Ropa', precio: 42000, stock: 3 },
    { id: 6, nombre: 'Mochila urbana', categoria: 'Accesorios', precio: 27500, stock: 9 },
    { id: 7, nombre: 'Zapatillas running', categoria: 'Calzado', precio: 38000, stock: 7 },
    { id: 8, nombre: 'Bufanda de lana', categoria: 'Accesorios', precio: 9800, stock: 15 },
  ],
});

const totalProductos = computed(() => store.state.productos.length);
const stockTotal = computed(() => store.state.productos.reduce((sum, p) => sum + p.stock, 0));
const valorInventario = computed(() => store.state.productos.reduce((sum, p) => sum + p.stock * p.precio, 0));

const money = (value) => `₡${Number(value).toLocaleString('es-CR')}`;

function toast(message, isError = false) {
  const element = document.createElement('div');
  element.className = 'toast';
  element.textContent = message;
  if (isError) element.style.background = '#b91c1c';
  document.body.appendChild(element);
  setTimeout(() => element.remove(), 2200);
}

function eliminarProducto(id) {
  batch(() => {
    store.state.productos = store.state.productos.filter((producto) => producto.id !== id);
  });
  toast('Producto eliminado');
}

/* ------------------------------------------------------------------ */
/* Rutas                                                               */
/* ------------------------------------------------------------------ */

const router = createRouter({
  routes: [
    { path: '/', component: 'app-inicio' },
    { path: '/productos', component: 'app-productos' },
    { path: '/productos/:id', component: 'app-producto' },
    { path: '/nuevo', component: 'app-nuevo' },
    { path: '/contacto', component: 'app-contacto' },
    { path: '/acerca', component: 'app-acerca' },
    { path: '*', component: 'app-404' },
  ],
});

const view = createRouterView(router);

/* ------------------------------------------------------------------ */
/* Componentes                                                         */
/* ------------------------------------------------------------------ */

defineComponent('demo-app', {
  template() {
    const current = router.current();
    const activo = (path) => Boolean(current) && (path === '/' ? current.path === '/' : current.path.startsWith(path));

    return html`
      <header class="topbar">
        <a class="brand" href=${router.href('/')}><span class="dot">L</span> Lumi Store</a>
        <nav class="nav">
          <a class=${activo('/') ? 'active' : ''} href=${router.href('/')}>Inicio</a>
          <a class=${activo('/productos') ? 'active' : ''} href=${router.href('/productos')}>Productos</a>
          <a class=${activo('/nuevo') ? 'active' : ''} href=${router.href('/nuevo')}>Nuevo</a>
          <a class=${activo('/contacto') ? 'active' : ''} href=${router.href('/contacto')}>Contacto</a>
          <a class=${activo('/acerca') ? 'active' : ''} href=${router.href('/acerca')}>Acerca</a>
        </nav>
      </header>
      <main class="layout">${view()}</main>
    `;
  },
});

defineComponent('app-inicio', {
  state: () => ({ contador: 0 }),
  template() {
    return html`
      <div class="page-head">
        <div>
          <h1>Inicio</h1>
          <p>Web components reactivos, sin compilación y sin árbol virtual.</p>
        </div>
        <span class="pill">Lumi 0.1</span>
      </div>

      <div class="grid cols-3">
        <div class="card stat">
          <div class="label">Productos</div>
          <div class="value">${totalProductos()}</div>
          <div class="hint">en el store</div>
        </div>
        <div class="card stat">
          <div class="label">Stock total</div>
          <div class="value">${stockTotal()}</div>
          <div class="hint">unidades</div>
        </div>
        <div class="card stat">
          <div class="label">Valor inventario</div>
          <div class="value">${money(valorInventario())}</div>
          <div class="hint">precio × stock</div>
        </div>
      </div>

      <div class="grid cols-2" style="margin-top:16px">
        <div class="card">
          <h3 style="margin:0 0 4px">Estado local</h3>
          <p class="muted" style="margin:0 0 16px">Cada componente maneja su propio estado.</p>
          <div class="counter">
            <button class="btn" @click=${() => { this.state.contador -= 1; }}>−</button>
            <div class="value">${this.state.contador}</div>
            <button class="btn primary" @click=${() => { this.state.contador += 1; }}>+</button>
          </div>
        </div>

        <div class="card">
          <h3 style="margin:0 0 4px">Rutas</h3>
          <p class="muted" style="margin:0 0 16px">
            Entra a <code>#/productos/3</code> y recarga la página: la ruta se mantiene.
          </p>
          <div style="display:flex; gap:10px; flex-wrap:wrap">
            <a class="btn" href=${router.href('/productos')}>Ver productos</a>
            <a class="btn ghost" href=${router.href('/productos/3')}>Producto #3</a>
          </div>
        </div>
      </div>
    `;
  },
});

defineComponent('app-productos', {
  state: () => ({ filtro: '', pagina: 1, porPagina: 5 }),
  template() {
    const filtro = this.state.filtro.trim().toLowerCase();
    const todos = store.state.productos;
    const filtrados = filtro
      ? todos.filter(
          (producto) =>
            producto.nombre.toLowerCase().includes(filtro) ||
            producto.categoria.toLowerCase().includes(filtro)
        )
      : todos;

    const porPagina = this.state.porPagina;
    const totalPaginas = Math.max(1, Math.ceil(filtrados.length / porPagina));
    const pagina = Math.min(this.state.pagina, totalPaginas);
    const inicio = (pagina - 1) * porPagina;
    const visibles = filtrados.slice(inicio, inicio + porPagina);

    return html`
      <div class="page-head">
        <div>
          <h1>Productos</h1>
          <p>${filtrados.length} resultado${filtrados.length === 1 ? '' : 's'} · lista con clave estable</p>
        </div>
        <a class="btn primary" href=${router.href('/nuevo')}>+ Nuevo producto</a>
      </div>

      <div class="card">
        <div class="toolbar">
          <input
            class="search"
            placeholder="Buscar por nombre o categoría…"
            .value=${this.state.filtro}
            @input=${(event) => {
              this.state.filtro = event.target.value;
              this.state.pagina = 1;
            }}
          />
          <span class="pill">${filtrados.length} de ${todos.length}</span>
        </div>

        ${when(
          visibles.length,
          () => html`
            <table>
              <thead>
                <tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th></th></tr>
              </thead>
              <tbody>
                ${repeat(
                  visibles,
                  (producto) => producto.id,
                  (producto) => html`
                    <tr>
                      <td><a href=${router.href(`/productos/${producto.id}`)}>${producto.nombre}</a></td>
                      <td class="muted">${producto.categoria}</td>
                      <td class="num">${money(producto.precio)}</td>
                      <td>
                        <span class=${producto.stock === 0 ? 'badge out' : producto.stock < 6 ? 'badge low' : 'badge'}>
                          ${producto.stock}
                        </span>
                      </td>
                      <td style="text-align:right">
                        <button class="btn small danger" @click=${() => eliminarProducto(producto.id)}>Eliminar</button>
                      </td>
                    </tr>`
                )}
              </tbody>
            </table>`,
          () => html`<div class="empty">No hay productos que coincidan con la búsqueda.</div>`
        )}

        <div class="pager">
          <button ?disabled=${pagina <= 1} @click=${() => { this.state.pagina = pagina - 1; }}>‹</button>
          ${repeat(
            Array.from({ length: totalPaginas }, (_, index) => index + 1),
            (numero) => numero,
            (numero) => html`
              <button class=${numero === pagina ? 'active' : ''} @click=${() => { this.state.pagina = numero; }}>
                ${numero}
              </button>`
          )}
          <button ?disabled=${pagina >= totalPaginas} @click=${() => { this.state.pagina = pagina + 1; }}>›</button>
          <span class="info">Página ${pagina} de ${totalPaginas}</span>
        </div>
      </div>
    `;
  },
});

defineComponent('app-producto', {
  props: { params: {} },
  template() {
    const id = Number(this.props.params && this.props.params.id);
    const producto = store.state.productos.find((item) => item.id === id);

    if (!producto) {
      return html`
        <a class="back" href=${router.href('/productos')}>← Volver a productos</a>
        <div class="card empty">No existe el producto #${id}.</div>
      `;
    }

    return html`
      <a class="back" href=${router.href('/productos')}>← Volver a productos</a>
      <div class="page-head">
        <div>
          <h1>${producto.nombre}</h1>
          <p>${producto.categoria} · producto #${producto.id}</p>
        </div>
        <span class=${producto.stock === 0 ? 'badge out' : producto.stock < 6 ? 'badge low' : 'badge'}>
          ${producto.stock} en stock
        </span>
      </div>

      <div class="grid cols-2">
        <div class="card">
          <h3 style="margin-top:0">Precio</h3>
          <div class="value" style="font-size:32px;font-weight:800">${money(producto.precio)}</div>
          <p class="muted">Impuesto incluido.</p>
        </div>
        <div class="card">
          <h3 style="margin-top:0">Acciones</h3>
          <p class="muted">Elimina el producto y la lista se actualiza sin recargar.</p>
          <button class="btn danger" @click=${() => { eliminarProducto(producto.id); router.navigate('/productos'); }}>
            Eliminar producto
          </button>
        </div>
      </div>
    `;
  },
});

defineComponent('app-nuevo', {
  state: () => ({ nombre: '', categoria: 'Ropa', precio: '', stock: '' }),
  methods: {
    guardar() {
      const nombre = this.state.nombre.trim();
      if (!nombre) {
        toast('El nombre es obligatorio', true);
        return;
      }

      const id = Math.max(0, ...store.state.productos.map((producto) => producto.id)) + 1;

      batch(() => {
        store.state.productos = [
          ...store.state.productos,
          {
            id,
            nombre,
            categoria: this.state.categoria,
            precio: Number(this.state.precio) || 0,
            stock: Number(this.state.stock) || 0,
          },
        ];
      });

      toast('Producto creado');
      router.navigate(`/productos/${id}`);
    },
  },
  template() {
    return html`
      <div class="page-head">
        <div>
          <h1>Nuevo producto</h1>
          <p>Formulario enlazado al estado del componente.</p>
        </div>
      </div>

      <div class="card" style="max-width:640px">
        <div class="field">
          <label>Nombre</label>
          <input .value=${this.state.nombre} @input=${(event) => { this.state.nombre = event.target.value; }} />
        </div>

        <div class="field">
          <label>Categoría</label>
          <select @change=${(event) => { this.state.categoria = event.target.value; }}>
            ${repeat(
              ['Ropa', 'Calzado', 'Accesorios'],
              (categoria) => categoria,
              (categoria) => html`<option value=${categoria} ?selected=${categoria === this.state.categoria}>${categoria}</option>`
            )}
          </select>
        </div>

        <div class="grid cols-2">
          <div class="field">
            <label>Precio (₡)</label>
            <input type="number" .value=${this.state.precio} @input=${(event) => { this.state.precio = event.target.value; }} />
          </div>
          <div class="field">
            <label>Stock</label>
            <input type="number" .value=${this.state.stock} @input=${(event) => { this.state.stock = event.target.value; }} />
          </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:8px">
          <button class="btn primary" @click=${() => this.guardar()}>Guardar producto</button>
          <a class="btn ghost" href=${router.href('/productos')}>Cancelar</a>
        </div>
      </div>
    `;
  },
});

defineComponent('demo-card', {
  props: { title: '', content: null },
  styles: `
    & .demo-card { border: 1px solid var(--line); border-radius: 16px; padding: 18px 20px; background: #fff; box-shadow: 0 8px 24px rgba(15,23,42,.04); }
    & .demo-card h3 { margin: 0 0 12px; font-size: 16px; }
  `,
  template() {
    return html`
      <section class="demo-card">
        <h3>${this.props.title}</h3>
        ${this.props.content}
      </section>`;
  },
});

defineComponent('app-contacto', {
  state: () => ({ enviado: false }),
  setup() {
    const form = createForm(
      { nombre: '', email: '', mensaje: '' },
      {
        nombre: { required: true, min: 3 },
        email: { required: true, email: true },
        mensaje: { required: true, min: 10 },
      }
    );

    const sucursales = resource(async () => {
      await nextTick(700);
      return [
        { id: 1, nombre: 'Alajuela', telefono: '2440-1122' },
        { id: 2, nombre: 'Heredia', telefono: '2260-3344' },
        { id: 3, nombre: 'San José', telefono: '2222-5566' },
      ];
    });

    const enviar = form.handleSubmit(async () => {
      await nextTick(500);
      this.state.enviado = true;
      form.reset();
      toast('Mensaje enviado');
    });

    return { form, sucursales, enviar };
  },
  template() {
    const { form, sucursales, enviar } = this.setup;

    return html`
      <div class="page-head">
        <div>
          <h1>Contacto</h1>
          <p>Formulario validado y datos asíncronos, sin librerías.</p>
        </div>
      </div>

      <div class="grid cols-2">
        <form class="card" @submit=${enviar} novalidate>
          <h3 style="margin:0 0 14px">Escríbenos</h3>

          <div class="field">
            <label>Nombre</label>
            <input
              class=${form.errors.nombre ? 'invalid' : ''}
              .value=${form.values.nombre}
              @input=${form.input('nombre')}
              @blur=${form.blur('nombre')}
            />
            ${when(form.errors.nombre, () => html`<small class="error">${form.errors.nombre}</small>`)}
          </div>

          <div class="field">
            <label>Correo</label>
            <input
              type="email"
              class=${form.errors.email ? 'invalid' : ''}
              .value=${form.values.email}
              @input=${form.input('email')}
              @blur=${form.blur('email')}
            />
            ${when(form.errors.email, () => html`<small class="error">${form.errors.email}</small>`)}
          </div>

          <div class="field">
            <label>Mensaje</label>
            <input
              class=${form.errors.mensaje ? 'invalid' : ''}
              .value=${form.values.mensaje}
              @input=${form.input('mensaje')}
              @blur=${form.blur('mensaje')}
            />
            ${when(form.errors.mensaje, () => html`<small class="error">${form.errors.mensaje}</small>`)}
          </div>

          <button class="btn primary" ?disabled=${form.submitting()}>
            ${form.submitting() ? 'Enviando…' : 'Enviar mensaje'}
          </button>
        </form>

        <demo-card
          title="Sucursales"
          .content=${html`
            ${when(
              sucursales.loading(),
              () => html`<p class="muted">Cargando sucursales…</p>`,
              () =>
                when(
                  sucursales.error(),
                  () => html`<p class="error">No se pudieron cargar</p>`,
                  () => html`
                    <ul style="margin:0; padding-left:18px; line-height:2">
                      ${repeat(
                        sucursales.data() || [],
                        (sucursal) => sucursal.id,
                        (sucursal) => html`<li><b>${sucursal.nombre}</b> · ${sucursal.telefono}</li>`
                      )}
                    </ul>`
                )
            )}
            <button class="btn small" style="margin-top:12px" @click=${() => sucursales.reload()}>
              Recargar
            </button>
          `}
        ></demo-card>
      </div>
    `;
  },
});

defineComponent('app-acerca', {
  template() {
    return html`
      <div class="page-head">
        <div>
          <h1>Acerca de Lumi</h1>
          <p>Un framework pequeño para construir interfaces con web components.</p>
        </div>
      </div>

      <div class="grid cols-2">
        <div class="card">
          <h3 style="margin-top:0">Qué incluye</h3>
          <ul class="muted" style="margin:0; padding-left:18px; line-height:1.9">
            <li>Señales, efectos y <code>computed</code></li>
            <li>Plantillas con <code>html</code> y actualización fina</li>
            <li>Componentes con props, estado y <code>setup()</code></li>
            <li>Listas con clave, condicionales y refs</li>
            <li>Router con parámetros y consulta</li>
            <li>Store compartido</li>
            <li>Formularios con validación</li>
            <li>Datos asíncronos con <code>resource</code></li>
          </ul>
        </div>
        <div class="card">
          <h3 style="margin-top:0">Sin React</h3>
          <p class="muted">
            No hay árbol virtual ni reglas de hooks: se lee una señal y se escribe.
            El DOM se actualiza en el lugar, conservando el foco y el estado de los inputs.
          </p>
          <p class="muted">Todo el framework pesa alrededor de 82 KB sin minificar (más 19 KB opcionales de componentes de interfaz).</p>
        </div>
      </div>
    `;
  },
});

defineComponent('app-404', {
  template() {
    return html`
      <div class="card empty" style="margin-top:40px">
        <h2 style="margin:0 0 8px">Ruta no encontrada</h2>
        <p class="muted">La ruta <code>${router.path}</code> no existe.</p>
        <a class="btn primary" href=${router.href('/')}>Ir al inicio</a>
      </div>
    `;
  },
});

/* ------------------------------------------------------------------ */
/* Arranque                                                            */
/* ------------------------------------------------------------------ */

document.getElementById('app').appendChild(document.createElement('demo-app'));
