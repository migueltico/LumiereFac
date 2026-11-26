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
const [abiertos, setAbiertos] = signal(new Set(['inicio', 'clientes']));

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
</aside>

<main class="app-contenido">
  <div id="vista"></div>
</main>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
