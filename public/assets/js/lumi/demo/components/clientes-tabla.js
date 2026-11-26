/**
 * Componente de referencia para la migración: tabla de clientes.
 * Consume el endpoint real de la aplicación (solo lectura):
 *   POST /clientes/search/searchclient
 *
 * Es el punto de partida de MIGRATION.md. No se ha montado en la app.
 */

import {
  html,
  defineComponent,
  resource,
  effect,
  signal,
  when,
  repeat,
  classMap,
  pageWindow,
} from '../../index.js';

defineComponent('clientes-tabla', {
  script({ onCleanup }) {
    const [page, setPage] = signal(1);
    const [search, setSearch] = signal('');
    const [limit, setLimitValue] = signal(20);

    const lista = resource(async ({ page: currentPage, search: term, limit: size }) => {
      const body = new URLSearchParams({
        toSearch: term,
        initLimit: String(currentPage),
        limit: String(size),
      });

      const response = await fetch('/clientes/search/searchclient', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body,
        credentials: 'same-origin',
      });

      const type = response.headers.get('content-type') || '';
      if (!type.includes('application/json')) {
        throw new Error('Sin sesión. Entra a la aplicación y vuelve a esta página.');
      }

      const data = await response.json();
      if (data.error) throw new Error(data.msg || 'No se pudo cargar la lista');
      return data;
    }, { immediate: false });

    // Cada cambio de página, búsqueda o tamaño dispara una carga.
    const stop = effect(() => {
      lista.load({ page: page(), search: search(), limit: limit() });
    });
    onCleanup(stop);

    // La búsqueda espera a que el usuario deje de escribir.
    let timer = null;
    const onSearchInput = (event) => {
      const value = event.target.value;
      clearTimeout(timer);
      timer = setTimeout(() => {
        setSearch(value);
        setPage(1);
      }, 250);
    };
    onCleanup(() => clearTimeout(timer));

    const setLimit = (value) => {
      setLimitValue(value);
      setPage(1);
    };

    return { page, setPage, search, limit, lista, onSearchInput, setLimit };
  },

  html(bindings) {
    const { page, setPage, search, limit, lista, onSearchInput, setLimit } = bindings;

    const data = lista.data();
    const clientes = data ? data.data : [];
    const totalPaginas = data && data.paginacion ? data.paginacion.paginas : 1;
    const cargandoSinDatos = lista.loading() && !data;

    const irA = (target) => (event) => {
      if (event) event.preventDefault();
      setPage(Math.min(Math.max(1, target), totalPaginas));
    };

    return html`
      <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center" style="gap: 12px">
          <h4 class="mb-0">Clientes</h4>
          <span class="badge badge-info">${data ? data.cantidad : '…'} registros</span>
          <input
            class="form-control"
            style="max-width: 300px"
            placeholder="Buscar por nombre o cédula"
            .value=${search()}
            @input=${onSearchInput}
          />
          <select
            class="form-control"
            style="max-width: 110px"
            @change=${(event) => setLimit(Number(event.target.value))}
          >
            ${repeat(
              [20, 50, 100, 500],
              (size) => size,
              (size) => html`<option value=${size} ?selected=${size === limit()}>${size}</option>`
            )}
          </select>
        </div>

        <div class="card-body">
          ${when(
            cargandoSinDatos,
            () => html`<p class="text-muted mb-0">Cargando clientes…</p>`,
            () =>
              when(
                lista.error(),
                () => html`
                  <div class="alert alert-warning mb-0">
                    ${lista.error().message}
                    <button class="btn btn-sm btn-outline-secondary ml-2" @click=${() => lista.reload()}>
                      Reintentar
                    </button>
                  </div>`,
                () =>
                  when(
                    clientes.length,
                    () => html`
                      <div class="table-responsive">
                        <table class="table table-hover mb-0">
                          <thead>
                            <tr><th>#</th><th>Nombre</th><th>Cédula</th><th>Teléfono</th><th>Correo</th></tr>
                          </thead>
                          <tbody>
                            ${repeat(
                              clientes,
                              (cliente) => cliente.idcliente,
                              (cliente) => html`
                                <tr>
                                  <td>${cliente.idcliente}</td>
                                  <td>${cliente.nombre || '—'}</td>
                                  <td>${cliente.cedula || '—'}</td>
                                  <td>${cliente.telefono || '—'}</td>
                                  <td>${cliente.email || '—'}</td>
                                </tr>`
                            )}
                          </tbody>
                        </table>
                      </div>`,
                    () => html`<p class="text-muted mb-0">No hay clientes que coincidan con la búsqueda.</p>`
                  )
              )
          )}

          ${when(
            totalPaginas > 1,
            () => html`
              <nav class="mt-3">
                <ul class="pagination mb-0">
                  <li class=${classMap({ 'page-item': true, disabled: page() <= 1 })}>
                    <a class="page-link" href="#" @click=${irA(page() - 1)}>‹</a>
                  </li>
                  ${repeat(
                    pageWindow(page(), totalPaginas),
                    (item, index) => `${index}-${item}`,
                    (item) => html`
                      ${item === '…'
                        ? html`<li class="page-item disabled"><span class="page-link">…</span></li>`
                        : html`<li class=${classMap({ 'page-item': true, active: item === page() })}>
                            <a class="page-link" href="#" @click=${irA(item)}>${item}</a>
                          </li>`}`,
                  )}
                  <li class=${classMap({ 'page-item': true, disabled: page() >= totalPaginas })}>
                    <a class="page-link" href="#" @click=${irA(page() + 1)}>›</a>
                  </li>
                </ul>
              </nav>`
          )}
        </div>
      </div>
    `;
  },
});
