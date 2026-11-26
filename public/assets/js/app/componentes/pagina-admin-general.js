/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-general.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm } from '/js/lumi/index.js';

__defineComponent("pagina-admin-general", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeGuardar = permisos.includes('general_guardar');

const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');
const [guardando, setGuardando] = signal(false);

const form = createForm(
  {
    sucursal: '',
    razon: '',
    juridica: '',
    telefono: '',
    direccion: '',
    mail_info: '',
    mail_ventas: '',
    msj_footer: '',
    msj_info: '',
    logo: '',
    idclienteGenerico: '0',
  },
  {
    sucursal: (valor) => (valor && valor.trim() ? '' : 'El nombre de la sucursal es obligatorio'),
    idclienteGenerico: (valor) =>
      Number.isFinite(Number(valor)) && Number(valor) >= 0 ? '' : 'Id de cliente inválido',
  }
);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

const exito = (datos) => Boolean(datos) && (datos.error === '00000' || datos.error === 0 || datos.estado === true);

const cargar = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/admin/general.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    const info = datos.data || {};
    form.reset({
      sucursal: info.nombre_local || '',
      razon: info.razon_social || '',
      juridica: info.cedula_juridica || '',
      telefono: info.telefono || '',
      direccion: info.direccion || '',
      mail_info: info.correo_info || '',
      mail_ventas: info.correo_venta || '',
      msj_footer: info.mensaje_footer_fac || '',
      msj_info: info.mensaje_restricciones || '',
      logo: info.url_logo || '',
      idclienteGenerico: String(info.idclienteGenerico ?? '0'),
    });
  } catch (error) {
    mostrarAviso('No se pudo cargar la información general');
  } finally {
    setCargando(false);
  }
};
cargar();

const guardar = async () => {
  if (!form.validate()) return;

  const valores = { ...form.values };
  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append(':sucursal', valores.sucursal);
    cuerpo.append(':razon', valores.razon);
    cuerpo.append(':juridica', valores.juridica);
    cuerpo.append(':telefono', valores.telefono);
    cuerpo.append(':direccion', valores.direccion);
    cuerpo.append(':mail_info', valores.mail_info);
    cuerpo.append(':mail_ventas', valores.mail_ventas);
    cuerpo.append(':msj_footer', valores.msj_footer);
    cuerpo.append(':msj_info', valores.msj_info);
    cuerpo.append(':logo', valores.logo);
    cuerpo.append(':idclienteGenerico', valores.idclienteGenerico);

    const respuesta = await fetch('/admin/general/SaveGeneralInfo', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso('Información general guardada');
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo guardar la información');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  } finally {
    setGuardando(false);
  }
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Información general</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeGuardar, () => __html`
        <button type="button" @click=${guardar} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Guardando…' : 'Guardar cambios'}
        </button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Recargar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  ${__when(cargando(), () => __html`
    <p class="app-nota">Cargando información…</p>
  `, () => __html`
    <div class="app-campos">
      <label class="app-campo">
        <span>Nombre de sucursal *</span>
        <input .value=${form.values.sucursal} @input=${form.input('sucursal')} @blur=${form.blur('sucursal')} class="form-control" />
        ${__when(form.errors.sucursal, () => __html`<small class="app-error">${form.errors.sucursal}</small>`)}
      </label>

      <label class="app-campo">
        <span>Razón social</span>
        <input .value=${form.values.razon} @input=${form.input('razon')} class="form-control" />
      </label>

      <label class="app-campo">
        <span>Cédula jurídica</span>
        <input .value=${form.values.juridica} @input=${form.input('juridica')} class="form-control" />
      </label>

      <label class="app-campo">
        <span>Teléfono</span>
        <input .value=${form.values.telefono} @input=${form.input('telefono')} class="form-control" />
      </label>

      <label class="app-campo ancho">
        <span>Dirección</span>
        <input .value=${form.values.direccion} @input=${form.input('direccion')} class="form-control" />
      </label>

      <label class="app-campo">
        <span>Correo informativo</span>
        <input type="email" .value=${form.values.mail_info} @input=${form.input('mail_info')} class="form-control" />
      </label>

      <label class="app-campo">
        <span>Correo de ventas</span>
        <input type="email" .value=${form.values.mail_ventas} @input=${form.input('mail_ventas')} class="form-control" />
      </label>

      <label class="app-campo ancho">
        <span>Mensaje pie de página (tickets)</span>
        <input .value=${form.values.msj_footer} @input=${form.input('msj_footer')} class="form-control" />
      </label>

      <label class="app-campo ancho">
        <span>Mensaje informativo (tickets)</span>
        <input .value=${form.values.msj_info} @input=${form.input('msj_info')} class="form-control" />
      </label>

      <label class="app-campo ancho">
        <span>Logo (URL de la imagen)</span>
        <input .value=${form.values.logo} @input=${form.input('logo')} class="form-control" />
      </label>

      <label class="app-campo">
        <span>Id cliente genérico *</span>
        <input type="number" min="0" .value=${form.values.idclienteGenerico} @input=${form.input('idclienteGenerico')} @blur=${form.blur('idclienteGenerico')} class="form-control" />
        ${__when(form.errors.idclienteGenerico, () => __html`<small class="app-error">${form.errors.idclienteGenerico}</small>`)}
      </label>
    </div>

    ${__when(errorGuardar(), () => __html`
      <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
    `)}
  `)}
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
