(async () => {
  const { html, defineComponent, resource, repeat, when } = await import('/js/lumi/index.js');

  defineComponent('lumi-inject', {
    setup() {
      const lista = resource(async () => {
        const body = new URLSearchParams({ toSearch: '', initLimit: '1', limit: '20' });
        const response = await fetch('/clientes/search/searchclient', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body,
          credentials: 'same-origin',
        });
        const data = await response.json();
        if (data.error) throw new Error(data.msg || 'No se pudo cargar');
        return data;
      });
      return { lista };
    },
    template() {
      const { lista } = this.setup;
      const data = lista.data();
      const clientes = data ? data.data.slice(0, 8) : [];

      return html`
        <div class="card shadow-sm mb-3" style="border: 2px solid #0192ec">
          <div class="card-header d-flex align-items-center" style="background: #e8f4fe; gap: 10px">
            <strong>Lumi</strong>
            <span>componente inyectado en la app real</span>
            ${data ? html`<span class="badge badge-info">${data.cantidad} clientes</span>` : ''}
          </div>
          <div class="card-body">
            ${when(
              lista.loading(),
              () => html`<p class="mb-0 text-muted">Cargando clientes…</p>`,
              () =>
                when(
                  lista.error(),
                  () => html`<p class="mb-0 text-danger">${lista.error().message}</p>`,
                  () => html`
                    <table class="table table-sm mb-0">
                      <thead><tr><th>#</th><th>Nombre</th><th>Teléfono</th></tr></thead>
                      <tbody>
                        ${repeat(
                          clientes,
                          (cliente) => cliente.idcliente,
                          (cliente) => html`
                            <tr>
                              <td>${cliente.idcliente}</td>
                              <td>${cliente.nombre || '—'}</td>
                              <td>${cliente.telefono || '—'}</td>
                            </tr>`
                        )}
                      </tbody>
                    </table>`
                )
            )}
          </div>
        </div>
      `;
    },
  });

  const host = document.createElement('div');
  host.setAttribute('data-lumi-injected', '');
  // El layout de la app deja el menú fijo a la izquierda; el contenido real
  // empieza ~200px adentro. Se alinea el bloque inyectado con ese margen.
  host.style.marginLeft = '200px';
  const target = document.querySelector('#bodyContent') || document.body;
  target.prepend(host);
  host.appendChild(document.createElement('lumi-inject'));

  return { mounted: true, target: target.id || 'body' };
})();
