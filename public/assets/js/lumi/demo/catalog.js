/**
 * Catálogo vivo: cada sección usa una herramienta distinta del framework.
 */

import {
  html,
  defineComponent,
  signal,
  createForm,
  createQuery,
  persistedSignal,
  when,
} from '../index.js';
import { notify } from '../ui/index.js';

const filas = [
  { id: 1, nombre: 'Mariana Viquez', telefono: '8444-7760', saldo: 32500 },
  { id: 2, nombre: 'John Vargas', telefono: '8326-9647', saldo: 0 },
  { id: 3, nombre: 'Ariany Vega', telefono: '8505-3222', saldo: 12000 },
];

const columnas = [
  { key: 'nombre', label: 'Cliente' },
  { key: 'telefono', label: 'Teléfono' },
  {
    key: 'saldo',
    label: 'Saldo',
    align: 'right',
    render: (fila) => `₡${fila.saldo.toLocaleString('es-CR')}`,
  },
];

const pestañas = [
  { id: 'resumen', label: 'Resumen', content: html`<p>Vista general del catálogo.</p>` },
  { id: 'detalle', label: 'Detalle', content: html`<p>Contenido de la pestaña de detalle.</p>` },
];

defineComponent('catalog-page', {
  script({ onCleanup }) {
    const [pagina, setPagina] = signal(3);
    const [filasPorPagina, setFilasPorPagina] = signal(20);
    const [modalAbierto, setModalAbierto] = signal(false);
    const [activa, setActiva] = signal('resumen');
    const [nombrePersistido, setNombrePersistido] = persistedSignal('catalogo:nombre', '');

    const form = createForm(
      { nombre: '', email: '' },
      { nombre: { required: true, min: 3 }, email: { required: true, email: true } }
    );

    const enviar = form.handleSubmit(async (valores) => {
      notify(`Guardado: ${valores.nombre}`, { tipo: 'exito' });
    });

    const consulta = createQuery(
      async ({ page }) => {
        await new Promise((resolve) => setTimeout(resolve, 350));
        return { page, total: 42 };
      },
      { params: () => ({ page: pagina() }), onCleanup }
    );

    return {
      pagina,
      setPagina,
      filasPorPagina,
      setFilasPorPagina,
      modalAbierto,
      setModalAbierto,
      activa,
      setActiva,
      nombrePersistido,
      setNombrePersistido,
      form,
      enviar,
      consulta,
    };
  },

  html(bindings) {
    const {
      pagina,
      setPagina,
      filasPorPagina,
      setFilasPorPagina,
      modalAbierto,
      setModalAbierto,
      activa,
      setActiva,
      nombrePersistido,
      setNombrePersistido,
      form,
      enviar,
      consulta,
    } = bindings;

    return html`
      <section class="tarjeta">
        <h2>Persistencia</h2>
        <p class="nota">
          <code>persistedSignal('catalogo:nombre', '')</code>: escribe y recarga la página;
          el valor sigue ahí.
        </p>
        <div class="campo">
          <label>Nombre recordado</label>
          <input
            .value=${nombrePersistido()}
            placeholder="Escribe algo y recarga"
            @input=${(event) => setNombrePersistido(event.target.value)}
          />
        </div>
      </section>

      <section class="tarjeta">
        <h2>Consulta con parámetros reactivos</h2>
        <p class="nota">
          <code>createQuery</code> recarga sola cuando cambia la página; muestra el estado
          de carga y descarta respuestas viejas.
        </p>
        <div class="fila">
          <button class="btn secundario" @click=${() => setPagina(Math.max(1, pagina() - 1))}>
            Página ${pagina()} −
          </button>
          <span style="color:#64748b">
            ${consulta.loading()
              ? 'cargando…'
              : consulta.error()
                ? 'error'
                : `datos de la página ${consulta.data() ? consulta.data().page : '—'} de ${consulta.data() ? consulta.data().total : '—'}`}
          </span>
          <button class="btn secundario" @click=${() => setPagina(pagina() + 1)}>+</button>
        </div>
      </section>

      <section class="tarjeta">
        <h2>Paginación</h2>
        <p class="nota">
          <code>&lt;lumi-pagination&gt;</code> emite <code>cambio</code> y <code>limite</code>.
        </p>
        <lumi-pagination
          .page=${pagina()}
          .total=${12}
          .limit=${filasPorPagina()}
          @cambio=${(event) => setPagina(event.detail.page)}
          @limite=${(event) => setFilasPorPagina(event.detail.limit)}
        ></lumi-pagination>
      </section>

      <section class="tarjeta">
        <h2>Tabla</h2>
        <p class="nota">
          <code>&lt;lumi-table&gt;</code> con columnas declarativas y clic de fila.
        </p>
        <lumi-table
          .columns=${columnas}
          .rows=${filas}
          row-key="id"
          @fila=${(event) => notify(`Fila: ${event.detail.fila.nombre}`, { tipo: 'info' })}
        ></lumi-table>
      </section>

      <section class="tarjeta">
        <h2>Modal y avisos</h2>
        <p class="nota">
          El modal se dibuja en un portal con Escape y foco; los avisos usan
          <code>notify()</code>.
        </p>
        <div class="fila">
          <button class="btn" @click=${() => setModalAbierto(true)}>Abrir modal</button>
          <button class="btn secundario" @click=${() => notify('Aviso de ejemplo')}>Aviso</button>
          <button class="btn peligro" @click=${() => notify('Algo salió mal', { tipo: 'error' })}>
            Error
          </button>
        </div>

        <lumi-modal
          .open=${modalAbierto()}
          titulo="Editar cliente"
          .content=${html`<p>Este contenido vive en un portal, fuera de la tarjeta.</p>`}
          .footer=${html`
            <button class="btn secundario" @click=${() => setModalAbierto(false)}>Cancelar</button>
            <button
              class="btn"
              @click=${() => {
                setModalAbierto(false);
                notify('Cambios guardados', { tipo: 'exito' });
              }}
            >Guardar</button>
          `}
          @cerrar=${() => setModalAbierto(false)}
        ></lumi-modal>
      </section>

      <section class="tarjeta">
        <h2>Pestañas</h2>
        <p class="nota"><code>&lt;lumi-tabs&gt;</code> controladas con la prop <code>active</code>.</p>
        <lumi-tabs
          .tabs=${pestañas}
          .active=${activa()}
          @cambio=${(event) => setActiva(event.detail.id)}
        ></lumi-tabs>
      </section>

      <section class="tarjeta">
        <h2>Formulario</h2>
        <p class="nota">
          <code>createForm</code> + <code>&lt;lumi-field&gt;</code>: validación, errores y envío.
        </p>
        <form @submit=${enviar}>
          <lumi-field .form=${form} name="nombre" label="Nombre" required></lumi-field>
          <lumi-field .form=${form} name="email" label="Correo" type="email" required></lumi-field>
          <button class="btn" ?disabled=${form.submitting()}>
            ${form.submitting() ? 'Guardando…' : 'Enviar'}
          </button>
          ${when(form.valid(), () => html`<span style="color:#166534;margin-left:10px">formulario válido</span>`)}
        </form>
      </section>
    `;
  },
});
