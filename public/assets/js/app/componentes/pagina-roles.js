/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-roles.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, effect } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-roles", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisosSesion = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeAdministrar = permisosSesion.includes('rol_modulo') || Number(sesion.idrol) === 1;

const [roles, setRoles] = signal([]);
const [catalogo, setCatalogo] = signal([]);
const [rolId, setRolId] = signal('');
const [permisos, setPermisos] = signal([]);
const [cargando, setCargando] = signal(true);
const [guardando, setGuardando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');
const [modalNuevo, setModalNuevo] = signal(false);

const formNuevo = createForm(
  { rol: '', descripcion: '' },
  { rol: (valor) => (valor && valor.trim() ? '' : 'El nombre del rol es obligatorio') }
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
    const respuesta = await fetch('/roles/catalogos.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setRoles(Array.isArray(datos.roles) ? datos.roles : []);
    setCatalogo(Array.isArray(datos.catalogo) ? datos.catalogo : []);

    if (!rolId() && datos.roles && datos.roles.length > 0) {
      const primero = datos.roles[0].idrol;
      setRolId(String(primero));
      await cargarPermisos(String(primero));
    }
  } catch (error) {
    mostrarAviso('No se pudieron cargar los roles y permisos');
  } finally {
    setCargando(false);
  }
};

cargar();

const cargarPermisos = async (id) => {  if (!id) {
    setPermisos([]);
    return;
  }

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', id);
    const respuesta = await fetch('/roles/getRolesPermisos', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    setPermisos(datos && typeof datos === 'object' ? Object.keys(datos) : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los permisos del rol');
    setPermisos([]);
  }
};

const cambiarRol = async (evento) => {
  const id = evento.target.value;
  setRolId(id);
  await cargarPermisos(id);
};

const tiene = (clave) => permisos().includes(clave);

const alternarPermiso = (clave, activo) => {
  if (activo) {
    if (!permisos().includes(clave)) setPermisos([...permisos(), clave]);
  } else {
    setPermisos(permisos().filter((item) => item !== clave));
  }
};

// El runtime reutiliza los nodos del {#each}; sincronizamos la propiedad checked
// con el estado real para que casillas y contador no se desincronicen.
onCleanup(effect(() => {
  const claves = new Set(permisos());
  queueMicrotask(() => {
    document.querySelectorAll('.app-permiso input[data-clave]').forEach((input) => {
      const activo = claves.has(input.dataset.clave);
      if (input.checked !== activo) input.checked = activo;
    });
  });
}));

const clavesDeGrupo = (grupo) => {
  const claves = [];
  for (const subgrupo of grupo.grupos || []) {
    for (const permiso of subgrupo.permisos || []) claves.push(permiso.clave);
  }
  return claves;
};

const marcarGrupo = (grupo, marcar) => {
  const claves = clavesDeGrupo(grupo);

  if (marcar) {
    const unicas = new Set([...permisos(), ...claves]);
    setPermisos([...unicas]);
  } else {
    setPermisos(permisos().filter((clave) => !claves.includes(clave)));
  }
};

const guardar = async () => {
  if (!rolId()) {
    setErrorGuardar('Selecciona un rol');
    return;
  }

  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', rolId());
    for (const clave of permisos()) cuerpo.append(clave, '1');

    const respuesta = await fetch('/roles/saveRoles', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso(`Permisos guardados para el rol (${permisos().length} permisos)`);
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudieron guardar los permisos');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  } finally {
    setGuardando(false);
  }
};

const abrirNuevo = () => {
  formNuevo.reset();
  setErrorGuardar('');
  setModalNuevo(true);
};

const cerrarNuevo = () => setModalNuevo(false);

const crearRol = async () => {
  if (!formNuevo.validate()) return;

  const valores = { ...formNuevo.values };
  try {
    const cuerpo = new FormData();
    cuerpo.append('rol', valores.rol);
    cuerpo.append('descripcion', valores.descripcion);

    const respuesta = await fetch('/roles/newRol', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      setModalNuevo(false);
      mostrarAviso('Rol creado');
      setRolId('');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo crear el rol');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al crear el rol');
  }
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Permisos por rol</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeAdministrar, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo rol</button>
        <button type="button" @click=${guardar} ?disabled=${guardando() || !rolId()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Guardando…' : 'Guardar permisos'}
        </button>
      `)}
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div style="margin-bottom: 14px" class="app-campos">
    <label class="app-campo">
      <span>Rol</span>
      <select .value=${rolId()} @change=${cambiarRol} ?disabled=${cargando()} class="form-control">
        <option value="">Seleccione un rol…</option>
        ${__repeat(roles(), (rol, __indice) => rol.idrol, (rol, __indice) => __html`
          <option .value=${String(rol.idrol)}>${rol.rol}</option>
        `)}
      </select>
    </label>
    <div class="app-campo">
      <span>Permisos seleccionados</span>
      <strong class="app-contador">${permisos().length} de ${catalogo().reduce((suma, grupo) => suma + clavesDeGrupo(grupo).length, 0)}</strong>
    </div>
  </div>

  ${__when(!rolId(), () => __html`
    <p class="app-nota">Selecciona un rol para ver y editar sus permisos.</p>
  `)}

  ${__when(rolId(), () => __html`
    ${__repeat(catalogo(), (grupo, __indice) => grupo.titulo, (grupo, __indice) => __html`
      <section class="app-permisos-grupo">
        <header class="app-permisos-cabecera">
          <h2>${grupo.titulo}</h2>
          <div class="app-permisos-acciones">
            <button type="button" @click=${() => marcarGrupo(grupo, true)} class="btn btn-outline-secondary btn-sm">Todos</button>
            <button type="button" @click=${() => marcarGrupo(grupo, false)} class="btn btn-outline-secondary btn-sm">Ninguno</button>
          </div>
        </header>

        <div class="app-permisos-subgrupos">
          ${__repeat(grupo.grupos, (subgrupo, __indice) => subgrupo.titulo, (subgrupo, __indice) => __html`
            <div class="app-permisos-subgrupo">
              <h3>${subgrupo.titulo}</h3>
              ${__repeat(subgrupo.permisos, (permiso, __indice) => permiso.clave, (permiso, __indice) => __html`
                <label class=${[`app-permiso`, (tiene(permiso.clave)) ? 'app-permiso-activo' : ''].filter(Boolean).join(" ")}>
                  <input type="checkbox" ?checked=${tiene(permiso.clave)} data-clave=${permiso.clave} @change=${(evento) => alternarPermiso(permiso.clave, evento.target.checked)} />
                  <span>${permiso.texto}</span>
                </label>
              `)}
            </div>
          `)}
        </div>
      </section>
    `)}
  `)}

  ${__when(errorGuardar(), () => __html`
    <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
  `)}
</section>

${__when(modalNuevo(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrarNuevo(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Nuevo rol" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Nuevo rol</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarNuevo} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Nombre del rol *</span>
            <input .value=${formNuevo.values.rol} @input=${formNuevo.input('rol')} @blur=${formNuevo.blur('rol')} class="form-control" />
            ${__when(formNuevo.errors.rol, () => __html`<small class="app-error">${formNuevo.errors.rol}</small>`)}
          </label>

          <label class="app-campo ancho">
            <span>Descripción</span>
            <input .value=${formNuevo.values.descripcion} @input=${formNuevo.input('descripcion')} class="form-control" />
          </label>
        </div>
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrarNuevo} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${crearRol} class="btn btn-primary btn-sm">Crear rol</button>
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
