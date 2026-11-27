/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-inventario-stock.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("pagina-inventario-stock", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const verPrecios = permisos.includes('stock_ver_precios');
const cambiarPrecios = permisos.includes('stock_cambiar_precios') || permisos.includes('modificar_precio');
const puedeAgregarStock = permisos.includes('stock_agregar');

const [busqueda, setBusqueda] = signal('');
const [inactivos, setInactivos] = signal(false);
const [filas, setFilas] = signal([]);
const [total, setTotal] = signal(0);
const [pagina, setPagina] = signal(1);
const [paginas, setPaginas] = signal(1);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [guardandoId, setGuardandoId] = signal(null);

const POR_PAGINA = 20;

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const exito = (datos) => Boolean(datos) && (datos.error === '00000' || datos.error === 0 || datos.estado === true);

const cargar = async (numeroPagina = 1) => {
  setCargando(true);
  try {
    const params = new URLSearchParams({
      page: String(numeroPagina),
      limit: String(POR_PAGINA),
      estado: inactivos() ? '0' : '1',
      search: busqueda().trim(),
    });
    const respuesta = await fetch(`/inventario/productos.json?${params.toString()}`, {
      headers: { Accept: 'application/json' },
    });
    const datos = await respuesta.json();
    const items = Array.isArray(datos.items) ? datos.items : [];

    setFilas(
      items.map((producto) => ({
        ...producto,
        precio_venta_input: String(producto.precio_venta ?? '0'),
        precio_costo_input: String(producto.precio_costo ?? '0'),
        precio_unitario_input: String(producto.precio_unitario ?? '0'),
        precio_sugerido_input: String(producto.precio_sugerido ?? '0'),
        min_stock_input: String(producto.min_stock ?? '0'),
        stock_input: String(producto.stock ?? '0'),
      }))
    );
    setTotal(Number(datos.total || 0));
    setHistorialPaginas(Number(datos.pages || 1), numeroPagina);
  } catch (error) {
    mostrarAviso('No se pudo cargar el stock');
  } finally {
    setCargando(false);
  }
};

const setHistorialPaginas = (paginasTotales, actual) => {
  setPaginas(Math.max(1, paginasTotales));
  setPagina(actual);
};

cargar();

const [modalStockRapido, setModalStockRapido] = signal(null);
const [guardandoRapido, setGuardandoRapido] = signal(false);

/** Actualización rápida de stock/mínimo con modal propio (misma acción que los + del legacy). */
const abrirStockRapido = (id, tipo) => {
  const fila = filaPorId(id);
  if (!fila) return;
  setModalStockRapido({
    id,
    tipo,
    valor: tipo === 'stock' ? fila.stock_input : fila.min_stock_input,
    descripcion: fila.descripcion,
  });
};

const guardarStockRapido = async () => {
  const datos = modalStockRapido();
  if (!datos) return;
  setGuardandoRapido(true);
  try {
    const cuerpo = new FormData();
    cuerpo.append('id', datos.id);
    cuerpo.append(datos.tipo === 'stock' ? 'stock' : 'MinStock', String(datos.valor || '0'));
    const respuesta = await fetch(datos.tipo === 'stock' ? '/inventario/updateStock' : '/inventario/updateMinStock', {
      method: 'POST',
      body: cuerpo,
    });
    const resultado = await respuesta.json();
    if (exito(resultado)) {
      actualizarFila(datos.id, datos.tipo === 'stock' ? 'stock_input' : 'min_stock_input', String(datos.valor || '0'));
      setModalStockRapido(null);
      mostrarAviso(datos.tipo === 'stock' ? 'Stock actualizado' : 'Mínimo de stock actualizado');
    } else {
      mostrarAviso('No se pudo actualizar el stock');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al actualizar stock');
  } finally {
    setGuardandoRapido(false);
  }
};
const actualizarFila = (id, campo, valor) => {
  setFilas(filas().map((fila) => (String(fila.idproducto) === String(id) ? { ...fila, [campo]: valor } : fila)));
};

const filaPorId = (id) => filas().find((fila) => String(fila.idproducto) === String(id));

const buscar = () => cargar(1);

const irPagina = (destino) => {
  const siguiente = Math.min(paginas(), Math.max(1, destino));
  if (siguiente !== pagina()) cargar(siguiente);
};

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const calcularSugerido = async (id) => {
  const fila = filaPorId(id);
  if (!fila) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', id);
    cuerpo.append('costo', fila.precio_costo_input || '0');
    cuerpo.append('unitario', fila.precio_unitario_input || '0');

    const respuesta = await fetch('/inventario/calcular/sugerido', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const sugerido = Number(datos.precio_sugerido ?? 0);

    actualizarFila(id, 'precio_sugerido_input', String(sugerido));
    if (!Number(fila.precio_venta_input || 0)) actualizarFila(id, 'precio_venta_input', String(sugerido));
  } catch (error) {
    mostrarAviso('No se pudo calcular el precio sugerido');
  }
};

const guardarPrecios = async (id) => {
  const fila = filaPorId(id);
  if (!fila) return;

  setGuardandoId(id);
  try {
    const cuerpo = new FormData();
    cuerpo.append('id', id);
    cuerpo.append('venta', fila.precio_venta_input || '0');
    cuerpo.append('costo', fila.precio_costo_input || '0');
    cuerpo.append('unitario', fila.precio_unitario_input || '0');
    cuerpo.append('sugerido', fila.precio_sugerido_input || '0');

    const respuesta = await fetch('/inventario/saveProductPrice', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso(`Precios guardados (${fila.descripcion.slice(0, 40)})`);
    } else {
      mostrarAviso(datos.msg || 'No se pudieron guardar los precios');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al guardar precios');
  } finally {
    setGuardandoId(null);
  }
};

const guardarStock = async (id) => {
  const fila = filaPorId(id);
  if (!fila) return;

  setGuardandoId(id);
  try {
    const cuerpoStock = new FormData();
    cuerpoStock.append('id', id);
    cuerpoStock.append('stock', fila.stock_input || '0');
    const respuestaStock = await fetch('/inventario/updateStock', { method: 'POST', body: cuerpoStock });
    const datosStock = await respuestaStock.json();

    const cuerpoMin = new FormData();
    cuerpoMin.append('id', id);
    cuerpoMin.append('MinStock', fila.min_stock_input || '0');
    const respuestaMin = await fetch('/inventario/updateMinStock', { method: 'POST', body: cuerpoMin });
    const datosMin = await respuestaMin.json();

    if (exito(datosStock) && exito(datosMin)) {
      mostrarAviso(`Stock guardado (${fila.descripcion.slice(0, 40)})`);
    } else {
      mostrarAviso('No se pudo guardar el stock');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al guardar stock');
  } finally {
    setGuardandoId(null);
  }
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Stock y precios</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${buscar} ?disabled=${cargando()} class="btn btn-primary btn-sm">Buscar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-filtros-fecha">
    <label style="min-width: 320px" class="app-campo">
      <span>Buscar producto</span>
      <input placeholder="Descripción, marca, estilo o código" .value=${busqueda()} @input=${(evento) => setBusqueda(evento.target.value)} @keydown=${(evento) => { if (evento.key === 'Enter') buscar(); }} class="form-control" />
    </label>
    <label class="app-campo app-campo-check">
      <span>Inactivos</span>
      <input type="checkbox" ?checked=${inactivos()} @change=${(evento) => { setInactivos(evento.target.checked); cargar(1); }} />
    </label>
    <div class="app-resumen-inline">
      <span>${total()} producto(s) · página ${pagina()} de ${paginas()}</span>
    </div>
  </div>

  ${__when(cargando(), () => __html`
    <p class="app-nota">Cargando productos…</p>
  `, __when(filas().length === 0, () => __html`
    <p class="app-nota">No hay productos con esos filtros.</p>
  `, () => __html`
    <div class="app-tabla-scroll">
      <table class="table table-sm app-tabla-stock">
        <thead>
          <tr>
            <th>ID</th>
            <th>Producto</th>
            <th>Estilo</th>
            <th>Talla</th>
            ${__when(verPrecios, () => __html`
              <th class="text-right">P. Unitario</th>
              <th class="text-right">P. Costo</th>
              <th class="text-right">P. Sugerido</th>
            `)}
            <th class="text-right">P. Venta</th>
            <th class="text-center">Min. Stock</th>
            <th class="text-center">Stock</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          ${__repeat(filas(), (fila, __indice) => fila.idproducto, (fila, __indice) => __html`
            <tr>
              <td>${fila.idproducto}</td>
              <td class="app-tabla-stock-producto">
                ${fila.descripcion}
                ${__when(Number(fila.isNew) === 1, () => __html`<span class="badge badge-danger">Nuevo</span>`)}
              </td>
              <td><strong>${fila.estilo}</strong></td>
              <td>${fila.talla}</td>

              ${__when(verPrecios, () => __html`
                <td>
                  <input type="number" step="0.01" .value=${fila.precio_unitario_input} @input=${(evento) => actualizarFila(fila.idproducto, 'precio_unitario_input', evento.target.value)} class="form-control app-input-precio" />
                </td>
                <td>
                  <input type="number" step="0.01" .value=${fila.precio_costo_input} @input=${(evento) => actualizarFila(fila.idproducto, 'precio_costo_input', evento.target.value)} class="form-control app-input-precio" />
                </td>
                <td class="text-right">
                  <span class="app-precio-sugerido">${formatoMoneda(fila.precio_sugerido_input)}</span>
                  <button type="button" @click=${() => calcularSugerido(fila.idproducto)} class="btn btn-outline-secondary btn-sm">Calcular</button>
                </td>
              `)}

              <td>
                <input type="number" step="0.01" .value=${fila.precio_venta_input} @input=${(evento) => actualizarFila(fila.idproducto, 'precio_venta_input', evento.target.value)} class="form-control app-input-precio" />
              </td>
              <td class="text-center">
                <input type="number" min="0" .value=${fila.min_stock_input} @input=${(evento) => actualizarFila(fila.idproducto, 'min_stock_input', evento.target.value)} class="form-control app-input-stock" />
              </td>
              <td class="text-center">
                <input type="number" min="0" .value=${fila.stock_input} @input=${(evento) => actualizarFila(fila.idproducto, 'stock_input', evento.target.value)} class="form-control app-input-stock" />
              </td>
              <td class="app-tabla-stock-acciones">
                ${__when(puedeAgregarStock, () => __html`
                  <button type="button" @click=${() => abrirStockRapido(fila.idproducto, 'stock')} ?disabled=${guardandoId() === fila.idproducto} class="btn btn-outline-primary btn-sm">+ Stock</button>
                  <button type="button" @click=${() => abrirStockRapido(fila.idproducto, 'min')} ?disabled=${guardandoId() === fila.idproducto} class="btn btn-outline-primary btn-sm">+ Min. Stock</button>
                `)}
                <button type="button" @click=${() => guardarStock(fila.idproducto)} ?disabled=${guardandoId() === fila.idproducto} class="btn btn-outline-secondary btn-sm">Stock</button>
                ${__when(cambiarPrecios, () => __html`
                  <button type="button" @click=${() => guardarPrecios(fila.idproducto)} ?disabled=${guardandoId() === fila.idproducto} class="btn btn-primary btn-sm">Precios</button>
                `)}
              </td>
            </tr>
          `)}
        </tbody>
      </table>
    </div>

    <div class="app-paginacion">
      <button type="button" @click=${() => irPagina(pagina() - 1)} ?disabled=${pagina() <= 1} class="btn btn-outline-secondary btn-sm">Anterior</button>
      <span>Página ${pagina()} de ${paginas()}</span>
      <button type="button" @click=${() => irPagina(pagina() + 1)} ?disabled=${pagina() >= paginas()} class="btn btn-outline-secondary btn-sm">Siguiente</button>
    </div>
  `))}
</section>
${__when(modalStockRapido(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Actualizar stock" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modalStockRapido().tipo === 'stock' ? 'Agregar stock' : 'Cantidad mínima de stock'}</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalStockRapido(null)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <p class="app-nota">${modalStockRapido().descripcion}</p>
        <label class="app-campo ancho">
          <span>${modalStockRapido().tipo === 'stock' ? 'Cantidad para agregar al stock actual' : 'Cantidad mínima de stock'}</span>
          <input type="number" min="0" .value=${modalStockRapido().valor} @input=${(evento) => setModalStockRapido({ ...modalStockRapido(), valor: evento.target.value })} class="form-control" />
        </label>
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalStockRapido(null)} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardarStockRapido} ?disabled=${guardandoRapido()} class="btn btn-primary btn-sm">
          ${guardandoRapido() ? 'Guardando…' : 'Guardar'}
        </button>
      </footer>
    </div>
  </div>
`)}`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
