/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/app-shell.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, effect } from '/js/lumi/index.js';

__defineComponent("app-shell", {
  props: { sesion: { default: {} }, menu: { default: [] }, ruta: { type: String, default: '' } },
  script(__contexto) {
    const { onCleanup } = __contexto || {};

let sesion = this.props.sesion;
let menu = this.props.menu;
let ruta = this.props.ruta;

const [menuAbierto, setMenuAbierto] = signal(false);
const [abiertos, setAbiertos] = signal(new Set(['inicio', 'clientes', 'admin']));

/* ============================ perfil de usuario ============================ */

const [modalPerfil, setModalPerfil] = signal(false);
const [perfil, setPerfil] = signal({ nombre: '', correo: '', telefono: '', direccion: '', usuario: '' });
const [passCampos, setPassCampos] = signal({ actual: '', nueva: '', confirmar: '' });
const [avisoPerfil, setAvisoPerfil] = signal('');
const [errorPerfil, setErrorPerfil] = signal('');
const [errorPass, setErrorPass] = signal('');
const [guardandoPerfil, setGuardandoPerfil] = signal(false);
const [guardandoPass, setGuardandoPass] = signal(false);

const abrirPerfil = async () => {
  setAvisoPerfil('');
  setErrorPerfil('');
  setErrorPass('');
  setPassCampos({ actual: '', nueva: '', confirmar: '' });
  setModalPerfil(true);

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', String(sesion.id || ''));
    const respuesta = await fetch('/usuarios/getUserById', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const encontrado = datos.data || {};
    setPerfil({
      nombre: encontrado.nombre || '',
      correo: encontrado.email || '',
      telefono: encontrado.telefono || '',
      direccion: encontrado.direccion || '',
      usuario: encontrado.usuario || sesion.usuario || '',
    });
  } catch (error) {
    setErrorPerfil('No se pudieron cargar los datos del perfil');
  }
};

const actualizarPerfil = (campo, valor) => setPerfil({ ...perfil(), [campo]: valor });

const guardarPerfil = async () => {
  if (!String(perfil().nombre).trim()) {
    setErrorPerfil('El nombre es obligatorio');
    return;
  }
  setGuardandoPerfil(true);
  setErrorPerfil('');
  setAvisoPerfil('');
  try {
    const cuerpo = new FormData();
    cuerpo.append('id', String(sesion.id || ''));
    cuerpo.append('nombre', perfil().nombre);
    cuerpo.append('correo', perfil().correo);
    cuerpo.append('telefono', perfil().telefono);
    cuerpo.append('direccion', perfil().direccion);
    cuerpo.append('usuario', perfil().usuario);
    const respuesta = await fetch('/usuarios/editUserPerfil', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.error === '00000') {
      setAvisoPerfil('Perfil actualizado. Si cambiaste el usuario, recarga la página para verlo.');
      window.dispatchEvent(new CustomEvent('perfil:actualizado'));
    } else {
      setErrorPerfil((datos && (datos.msg || datos.errorMsg)) || 'No se pudo actualizar el perfil');
    }
  } catch (error) {
    setErrorPerfil('Error de conexión al actualizar el perfil');
  } finally {
    setGuardandoPerfil(false);
  }
};

const actualizarPass = (campo, valor) => setPassCampos({ ...passCampos(), [campo]: valor });

const cambiarPassPerfil = async () => {
  const campos = passCampos();
  if (!campos.nueva.trim() || campos.nueva.trim() !== campos.confirmar.trim()) {
    setErrorPass('La nueva contraseña y su confirmación deben coincidir y no estar vacías');
    return;
  }
  setGuardandoPass(true);
  setErrorPass('');
  setAvisoPerfil('');
  try {
    const revision = new FormData();
    revision.append('id', String(sesion.id || ''));
    revision.append('passnow', campos.actual);
    const confirmacion = await fetch('/usuarios/confirmPassNow', { method: 'POST', body: revision });
    const resultado = await confirmacion.json();

    if (!resultado || !resultado.data || resultado.data.ok !== true) {
      setErrorPass('La contraseña actual es incorrecta');
      return;
    }

    const cuerpo = new FormData();
    cuerpo.append('id', String(sesion.id || ''));
    cuerpo.append('passnow', campos.actual);
    cuerpo.append('newpass', campos.nueva);
    const respuesta = await fetch('/usuarios/updatePass', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.error === '00000') {
      setAvisoPerfil('Contraseña actualizada');
      setPassCampos({ actual: '', nueva: '', confirmar: '' });
    } else {
      setErrorPass((datos && (datos.msg || datos.errorMsg)) || 'No se pudo cambiar la contraseña');
    }
  } catch (error) {
    setErrorPass('Error de conexión al cambiar la contraseña');
  } finally {
    setGuardandoPass(false);
  }
};

const estaAbierto = (id) => abiertos().has(id);

const alternarGrupo = (id) => {
  const siguiente = new Set(abiertos());
  if (siguiente.has(id)) siguiente.delete(id);
  else siguiente.add(id);
  setAbiertos(siguiente);
};

const alternarMenu = () => setMenuAbierto(!menuAbierto());

const navegar = (destino) => {
  setMenuAbierto(false);
  this.emit('navegar', destino);
};

// Al cambiar de ruta, abre el grupo del menú que la contiene.
onCleanup(effect(() => {
  const actual = this.props.ruta;
  if (!actual) return;
  const grupos = this.props.menu || [];
  const grupo = grupos.find((candidato) =>
    (candidato.items || []).some((item) => item.ruta === actual)
  );
  if (grupo && !abiertos().has(grupo.id)) {
    setAbiertos(new Set([...abiertos(), grupo.id]));
  }
}));

    const __plantilla = () => __html`<header class="app-topbar">
  <button type="button" aria-label="Abrir menú" @click=${alternarMenu} class="app-hamburguesa">☰</button>
  <div class="app-marca">Lumiere</div>
  <div class="app-topbar-derecha">
    <div>
      <strong>${sesion.nombre || sesion.usuario}</strong>
      <small>${sesion.rolname} · ${sesion.db}</small>
    </div>
    <button type="button" @click=${abrirPerfil} class="app-editar-perfil">Editar perfil</button>
    <a href="/logout" class="app-salir">Cerrar sesión</a>
  </div>
</header>

<aside class=${[`app-lateral`, (menuAbierto()) ? 'abierto' : ''].filter(Boolean).join(" ")}>
  <div class="app-sucursal">${sesion.db || 'Sucursal'}</div>

  ${__repeat(menu, (grupo, __indice) => grupo.id, (grupo, __indice) => __html`
    <div class="app-grupo">
      <button type="button" @click=${() => alternarGrupo(grupo.id)} class="app-grupo-titulo">
        ${__unsafeHTML(grupo.icono)}
        <span>${grupo.titulo}</span>
      </button>

      ${__when(estaAbierto(grupo.id), () => __html`
        <ul>
          ${__repeat(grupo.items, (item, __indice) => item.ruta, (item, __indice) => __html`
            <li>
              ${__when(item.disponible, () => __html`
                <button type="button" @click=${() => navegar(item.ruta)} class=${[`app-item`, (item.ruta === ruta) ? 'activo' : ''].filter(Boolean).join(" ")}>${item.titulo}</button>
              `, __when(item.legacy, () => __html`
                <a href=${item.legacy} title="Se abre en la aplicación anterior" class="app-item pendiente-legacy">
                  ${item.titulo}<small>legacy ↗</small>
                </a>
              `, () => __html`
                <span class="app-item pendiente">${item.titulo}<small>en migración</small></span>
              `))}
            </li>
          `)}
        </ul>
      `)}
    </div>
  `)}

  <div class="app-lateral-pie">
    <a href="/logout" class="app-salir-lateral">Cerrar sesión</a>
  </div>
</aside>

<main class="app-contenido">
  <div id="vista"></div>
</main>

${__when(modalPerfil(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) setModalPerfil(false); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Perfil" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Perfil</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalPerfil(false)} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        ${__when(avisoPerfil(), () => __html`<div class="app-aviso">${avisoPerfil()}</div>`)}
        ${__when(errorPerfil(), () => __html`<div class="app-error">${errorPerfil()}</div>`)}

        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Nombre y apellidos</span></div>
          <input type="text" .value=${perfil().nombre} @input=${(evento) => actualizarPerfil('nombre', evento.target.value)} class="form-control" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Correo</span></div>
          <input type="text" .value=${perfil().correo} @input=${(evento) => actualizarPerfil('correo', evento.target.value)} class="form-control" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Teléfono</span></div>
          <input type="text" .value=${perfil().telefono} @input=${(evento) => actualizarPerfil('telefono', evento.target.value)} class="form-control" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Dirección</span></div>
          <input type="text" .value=${perfil().direccion} @input=${(evento) => actualizarPerfil('direccion', evento.target.value)} class="form-control" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Usuario</span></div>
          <input type="text" .value=${perfil().usuario} @input=${(evento) => actualizarPerfil('usuario', evento.target.value)} class="form-control" />
        </div>

        <div class="card border-success mt-3">
          <div class="card-header">Cambiar Contraseña</div>
          <div class="card-body">
            ${__when(errorPass(), () => __html`<div class="app-error mb-2">${errorPass()}</div>`)}
            <div class="input-group mb-2">
              <div class="input-group-prepend"><span class="input-group-text">Contraseña actual</span></div>
              <input type="password" .value=${passCampos().actual} @input=${(evento) => actualizarPass('actual', evento.target.value)} class="form-control" />
            </div>
            <div class="input-group mb-2">
              <div class="input-group-prepend"><span class="input-group-text">Nueva Contraseña</span></div>
              <input type="password" .value=${passCampos().nueva} @input=${(evento) => actualizarPass('nueva', evento.target.value)} class="form-control" />
            </div>
            <div class="input-group mb-2">
              <div class="input-group-prepend"><span class="input-group-text">Confirmar Contraseña</span></div>
              <input type="password" .value=${passCampos().confirmar} @input=${(evento) => actualizarPass('confirmar', evento.target.value)} class="form-control" />
            </div>
            <button type="button" @click=${cambiarPassPerfil} ?disabled=${guardandoPass()} class="btn btn-success btn-sm">
              ${guardandoPass() ? 'Cambiando…' : 'Cambiar'}
            </button>
          </div>
        </div>
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalPerfil(false)} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardarPerfil} ?disabled=${guardandoPerfil()} class="btn btn-primary btn-sm">
          ${guardandoPerfil() ? 'Guardando…' : 'Guardar Cambios'}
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
