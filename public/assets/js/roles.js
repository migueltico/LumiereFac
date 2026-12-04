const ROLES_CAT_META = {
    admin: { icon: "bi-sliders", desc: "Configuración general, gastos, categorías, descuentos y ofertas." },
    facturacion: { icon: "bi-receipt", desc: "Facturación, cajas, apartados, reimpresión y reportes." },
    inventario: { icon: "bi-box-seam", desc: "Productos, stock, precios y etiquetas." },
    clientes: { icon: "bi-people", desc: "Consulta y administración de clientes." },
    usuarios: { icon: "bi-person-badge", desc: "Usuarios y asignación de roles." },
    permisos: { icon: "bi-shield-lock", desc: "Administración de permisos por rol." },
    notas: { icon: "bi-journal-text", desc: "Notas de crédito y débito." },
    hacienda: { icon: "bi-receipt-cutoff", desc: "Facturación electrónica, configuración, CABYS y consecutivos." },
    compras: { icon: "bi-cart-check", desc: "Compras y proveedores." },
    historial: { icon: "bi-clock-history", desc: "Historial de cambios del sistema." }
};

function rolSlug(texto) {
    return String(texto || "").toLowerCase()
        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
}

function rolMetaCategoria(titulo) {
    const t = String(titulo || "").toLowerCase();
    if (t.includes("hacienda")) return { slug: "hacienda", ...ROLES_CAT_META.hacienda, titulo: "Hacienda / Facturación electrónica" };
    if (t.includes("notas")) return { slug: "notas", ...ROLES_CAT_META.notas, titulo: "Notas de crédito y débito" };
    if (t.includes("compras")) return { slug: "compras", ...ROLES_CAT_META.compras, titulo: "Compras" };
    if (t.includes("factur")) return { slug: "facturacion", ...ROLES_CAT_META.facturacion, titulo: "Facturación" };
    if (t.includes("inventario")) return { slug: "inventario", ...ROLES_CAT_META.inventario, titulo: "Inventario" };
    if (t.includes("cliente")) return { slug: "clientes", ...ROLES_CAT_META.clientes, titulo: "Clientes" };
    if (t.includes("usuario")) return { slug: "usuarios", ...ROLES_CAT_META.usuarios, titulo: "Usuarios" };
    if (t.includes("permiso")) return { slug: "permisos", ...ROLES_CAT_META.permisos, titulo: "Permisos" };
    if (t.includes("historial")) return { slug: "historial", ...ROLES_CAT_META.historial, titulo: "Historial" };
    const slug = rolSlug(titulo) || "otros";
    return { slug: slug, icon: "bi-grid", desc: "", titulo: titulo || "Otros" };
}

function rolSeleccionado() {
    const cb = document.getElementById("cbSelectRol");
    if (!cb || cb.selectedIndex < 0) return null;
    return cb.options[cb.selectedIndex];
}

function hayRolSeleccionado() {
    const opt = rolSeleccionado();
    return !!(opt && opt.value && !opt.disabled);
}

function esRolAdministrador() {
    const opt = rolSeleccionado();
    if (!opt || opt.disabled) return false;
    return Number(opt.value) === 1 || opt.textContent.trim().toLowerCase() === "administrador";
}

function asegurarBannerAdmin() {
    const form = document.getElementById("permisosForm");
    if (!form || document.getElementById("rolesAdminBanner")) return;
    const banner = document.createElement("div");
    banner.id = "rolesAdminBanner";
    banner.className = "roles-admin-banner d-none";
    banner.innerHTML = '<i class="bi bi-shield-check"></i><div><strong>Administrador</strong><span>Este rol tiene todos los permisos del sistema, incluso los nuevos. No se puede restringir.</span></div>';
    form.insertAdjacentElement("beforebegin", banner);
}

function aplicarAdministrador() {
    const form = document.getElementById("permisosForm");
    if (!form) return;
    asegurarBannerAdmin();
    form.querySelectorAll('input[type="checkbox"]').forEach(function (check) {
        check.checked = true;
        check.disabled = true;
    });
    form.classList.add("roles-readonly");
    ["permisosSeleccionarTodo", "permisosLimpiar"].forEach(function (id) {
        const boton = document.getElementById(id);
        if (boton) boton.disabled = true;
    });
    const guardar = document.getElementById("btnSaveRols");
    if (guardar) guardar.disabled = true;
    document.getElementById("rolesAdminBanner")?.classList.remove("d-none");
    const preview = document.getElementById("rolesPreviewBanner");
    if (preview) preview.classList.add("d-none");
    actualizarContadores();
}

function asegurarBannerPermisos() {
    const form = document.getElementById("permisosForm");
    const content = document.querySelector(".roles-content-wrap");
    if (!form || document.getElementById("rolesPreviewBanner") || !content) return;
    const banner = document.createElement("div");
    banner.id = "rolesPreviewBanner";
    banner.className = "roles-preview-banner";
    banner.innerHTML = '<i class="bi bi-eye"></i><div><strong>Vista previa</strong><span>Elegí un rol arriba para marcar y guardar sus permisos.</span></div>';
    content.insertBefore(banner, content.firstChild);
}

function bloquearPermisos(bloquear) {
    const form = document.getElementById("permisosForm");
    if (!form) return;
    form.classList.toggle("roles-readonly", bloquear);
    form.querySelectorAll('input[type="checkbox"]').forEach(function (check) {
        check.disabled = bloquear;
        if (bloquear) check.checked = false;
    });
    ["permisosSeleccionarTodo", "permisosLimpiar"].forEach(function (id) {
        const boton = document.getElementById(id);
        if (boton) boton.disabled = bloquear;
    });
    const banner = document.getElementById("rolesPreviewBanner");
    if (banner) banner.classList.toggle("d-none", !bloquear);
    actualizarContadores();
}

function actualizarMetaRol() {
    const opt = rolSeleccionado();
    const nombre = document.getElementById("rolNombreActual");
    const desc = document.getElementById("rolDescripcionActual");
    const guardar = document.getElementById("btnSaveRols");
    if (!nombre || !desc) return;
    if (!opt || opt.disabled || !opt.value) {
        nombre.textContent = "Seleccioná un rol";
        desc.textContent = "Los permisos se muestran como vista previa, sin edición.";
        if (guardar) guardar.disabled = true;
        bloquearPermisos(true);
        return;
    }
    nombre.textContent = opt.textContent.trim();
    if (esRolAdministrador()) {
        desc.textContent = "Todos los permisos del sistema, incluidos los nuevos.";
        if (guardar) guardar.disabled = true;
        asegurarBannerAdmin();
        const preview = document.getElementById("rolesPreviewBanner");
        if (preview) preview.classList.add("d-none");
        return;
    }
    desc.textContent = opt.dataset.descripcion || "Sin descripción.";
    if (guardar) guardar.disabled = false;
    bloquearPermisos(false);
    document.getElementById("rolesAdminBanner")?.classList.add("d-none");
}

function getRoles() {
    if (!hayRolSeleccionado()) {
        bloquearPermisos(true);
        return;
    }
    const cb = document.getElementById("cbSelectRol");
    const formData = new FormData();
    formData.append("id", cb.value);
    const tablerols = document.getElementById("tablerols");
    if (tablerols) tablerols.innerHTML = '<div class="roles-empty"><i class="bi bi-hourglass-split"></i><strong>Cargando permisos...</strong></div>';
    fetch("/roles/getRoles", { method: "POST", body: formData })
        .then((resp) => resp.text())
        .then((resp) => {
            if (!tablerols) return;
            tablerols.innerHTML = resp;
            prepararPermisos();
            if (esRolAdministrador()) {
                aplicarAdministrador();
            } else {
                bloquearPermisos(false);
                setPermisos();
            }
        })
        .catch(() => {
            if (tablerols) tablerols.innerHTML = '<div class="roles-empty"><i class="bi bi-exclamation-triangle"></i><strong>No se pudieron cargar los permisos</strong></div>';
        });
}

function prepararPermisos() {
    const oldForm = document.getElementById("permisosForm");
    const tablerols = document.getElementById("tablerols");
    const nav = document.getElementById("rolesNav");
    if (!oldForm || !tablerols || !nav) return;

    const idRol = oldForm.querySelector('input[name="id"]')?.value || "0";
    const categorias = [];
    oldForm.querySelectorAll(":scope > div > .card").forEach(function (card) {
        const header = card.querySelector(".card-header");
        const body = card.querySelector(".card-body");
        if (!header || !body) return;
        const meta = rolMetaCategoria(header.innerText.replace(/\s+/g, " ").trim());
        const grupos = [];
        body.querySelectorAll(":scope > label").forEach(function (grupo) {
            const nombreGrupo = (grupo.querySelector(":scope > strong")?.textContent || "General").trim();
            const items = [];
            grupo.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
                items.push({
                    name: input.name,
                    id: input.id,
                    texto: (input.parentElement?.textContent || input.name).replace(/\s+/g, " ").trim()
                });
            });
            if (items.length) grupos.push({ nombre: nombreGrupo, items: items });
        });
        if (grupos.length) categorias.push({ meta: meta, grupos: grupos });
    });

    const form = document.createElement("form");
    form.id = "permisosForm";
    const hidden = document.createElement("input");
    hidden.type = "hidden";
    hidden.name = "id";
    hidden.value = idRol;
    form.appendChild(hidden);

    const panels = document.createElement("div");
    panels.className = "perm-panels";

    categorias.forEach(function (categoria) {
        const panel = document.createElement("section");
        panel.className = "perm-panel";
        panel.dataset.cat = categoria.meta.slug;

        const head = document.createElement("div");
        head.className = "perm-panel-head";
        const titleWrap = document.createElement("div");
        const icon = document.createElement("span");
        icon.className = "perm-panel-icon";
        icon.innerHTML = '<i class="bi ' + categoria.meta.icon + '"></i>';
        const title = document.createElement("div");
        const h = document.createElement("h4");
        h.textContent = categoria.meta.titulo;
        const p = document.createElement("p");
        p.textContent = categoria.meta.desc;
        title.appendChild(h);
        title.appendChild(p);
        titleWrap.appendChild(icon);
        titleWrap.appendChild(title);
        const count = document.createElement("span");
        count.className = "perm-panel-count";
        head.appendChild(titleWrap);
        head.appendChild(count);

        const bodyPanel = document.createElement("div");
        bodyPanel.className = "perm-panel-body";
        categoria.grupos.forEach(function (grupo) {
            const group = document.createElement("div");
            group.className = "perm-group";
            const hg = document.createElement("h5");
            hg.textContent = grupo.nombre;
            const list = document.createElement("div");
            list.className = "perm-list";
            grupo.items.forEach(function (item) {
                const row = document.createElement("label");
                row.className = "perm-row";
                const text = document.createElement("span");
                text.className = "perm-row-text";
                text.textContent = item.texto;
                const toggle = document.createElement("span");
                toggle.className = "perm-switch";
                const input = document.createElement("input");
                input.type = "checkbox";
                input.name = item.name;
                input.id = item.id;
                const track = document.createElement("span");
                track.className = "perm-track";
                toggle.appendChild(input);
                toggle.appendChild(track);
                row.appendChild(text);
                row.appendChild(toggle);
                list.appendChild(row);
            });
            group.appendChild(hg);
            group.appendChild(list);
            bodyPanel.appendChild(group);
        });

        panel.appendChild(head);
        panel.appendChild(bodyPanel);
        panels.appendChild(panel);
    });

    form.appendChild(panels);
    const empty = document.createElement("div");
    empty.className = "roles-no-results";
    empty.textContent = "No hay permisos que coincidan con la búsqueda.";
    form.appendChild(empty);
    tablerols.innerHTML = "";
    tablerols.appendChild(form);

    nav.innerHTML = "";
    const todos = document.createElement("button");
    todos.type = "button";
    todos.className = "roles-nav-item active";
    todos.dataset.cat = "all";
    todos.innerHTML = '<span class="roles-nav-icon"><i class="bi bi-grid-3x3-gap"></i></span><span class="roles-nav-label">Todos</span><span class="roles-nav-count" data-count-for="all">0</span>';
    nav.appendChild(todos);
    categorias.forEach(function (categoria) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "roles-nav-item";
        button.dataset.cat = categoria.meta.slug;
        const total = categoria.grupos.reduce(function (acc, g) { return acc + g.items.length; }, 0);
        button.innerHTML = '<span class="roles-nav-icon"><i class="bi ' + categoria.meta.icon + '"></i></span><span class="roles-nav-label"></span><span class="roles-nav-count" data-count-for="' + categoria.meta.slug + '">0/' + total + '</span>';
        const etiquetasCortas = { hacienda: "Hacienda", notas: "Notas", facturacion: "Facturación" };
        button.querySelector(".roles-nav-label").textContent = etiquetasCortas[categoria.meta.slug] || categoria.meta.titulo;
        nav.appendChild(button);
    });

    form.addEventListener("change", function (e) {
        if (e.target && e.target.type === "checkbox") actualizarContadores();
    });
    mostrarCategoriaPermisos("all");
    asegurarBannerPermisos();
    actualizarContadores();
    filtrarPermisos(document.getElementById("permisoBuscar")?.value || "");
}

function mostrarCategoriaPermisos(cat) {
    const nav = document.getElementById("rolesNav");
    if (!nav) return;
    nav.querySelectorAll(".roles-nav-item").forEach(function (boton) {
        boton.classList.toggle("active", boton.dataset.cat === cat);
    });
    document.querySelectorAll("#tablerols .perm-panel").forEach(function (panel) {
        panel.classList.toggle("perm-panel-hidden", cat !== "all" && panel.dataset.cat !== cat);
    });
}

function actualizarContadores() {
    const form = document.getElementById("permisosForm");
    if (!form) return;
    const porCategoria = {};
    let total = 0;
    let activos = 0;
    form.querySelectorAll('.perm-row input[type="checkbox"]').forEach(function (check) {
        total++;
        if (check.checked) activos++;
        const panel = check.closest(".perm-panel");
        const cat = panel?.dataset.cat;
        if (cat) {
            if (!porCategoria[cat]) porCategoria[cat] = { total: 0, activos: 0 };
            porCategoria[cat].total++;
            if (check.checked) porCategoria[cat].activos++;
        }
    });
    const contador = document.getElementById("permisosContador");
    if (contador) contador.textContent = activos;
    const navAll = document.querySelector('#rolesNav [data-count-for="all"]');
    if (navAll) navAll.textContent = activos + "/" + total;
    Object.keys(porCategoria).forEach(function (cat) {
        const badge = document.querySelector('#rolesNav [data-count-for="' + cat + '"]');
        if (badge) badge.textContent = porCategoria[cat].activos + "/" + porCategoria[cat].total;
    });
    document.querySelectorAll("#tablerols .perm-panel").forEach(function (panel) {
        const badge = panel.querySelector(".perm-panel-count");
        const datos = porCategoria[panel.dataset.cat] || { activos: 0, total: 0 };
        if (badge) badge.textContent = datos.activos + "/" + datos.total;
    });
}

function filtrarPermisos(texto) {
    const form = document.getElementById("permisosForm");
    if (!form) return;
    const q = String(texto || "").toLowerCase().trim();
    const navCat = document.querySelector("#rolesNav .roles-nav-item.active")?.dataset.cat || "all";
    let visiblesTotales = 0;

    form.querySelectorAll(".perm-panel").forEach(function (panel) {
        const titulo = (panel.querySelector("h4")?.innerText || "").toLowerCase();
        const coincidePanel = q === "" || titulo.indexOf(q) >= 0;
        let visiblesPanel = 0;
        panel.querySelectorAll(".perm-group").forEach(function (grupo) {
            const tituloGrupo = (grupo.querySelector("h5")?.innerText || "").toLowerCase();
            const coincideGrupo = coincidePanel || tituloGrupo.indexOf(q) >= 0;
            let visiblesGrupo = 0;
            grupo.querySelectorAll(".perm-row").forEach(function (row) {
                const coincide = coincideGrupo || row.innerText.toLowerCase().indexOf(q) >= 0;
                row.classList.toggle("permission-hidden", !coincide);
                if (coincide) visiblesGrupo++;
            });
            grupo.classList.toggle("permission-hidden", visiblesGrupo === 0);
            visiblesPanel += visiblesGrupo;
        });
        const mostrarPorCategoria = q === "" ? (navCat === "all" || navCat === panel.dataset.cat) : visiblesPanel > 0;
        panel.classList.toggle("perm-panel-hidden", !mostrarPorCategoria);
        visiblesTotales += visiblesPanel;
    });

    const empty = form.querySelector(".roles-no-results");
    if (empty) empty.style.display = q !== "" && visiblesTotales === 0 ? "block" : "none";
}

function setPermisos() {
    if (!hayRolSeleccionado()) return;
    if (esRolAdministrador()) {
        aplicarAdministrador();
        return;
    }
    const cb = document.getElementById("cbSelectRol");
    const formData = new FormData();
    formData.append("id", cb.value);
    fetch("/roles/getRolesPermisos", { method: "POST", body: formData })
        .then((resp) => resp.json())
        .then((resp) => {
            const form = document.getElementById("permisosForm");
            if (!form) return;
            form.querySelectorAll('input[type="checkbox"]').forEach(function (check) { check.checked = false; });
            if (resp !== "" && resp !== null) {
                Object.keys(resp).forEach(function (key) {
                    const elem = document.getElementById(key);
                    if (elem) elem.checked = true;
                });
            }
            actualizarContadores();
        });
}

function newRol() {
    const form = document.getElementById("rols_form_addrol");
    if (!form) return;
    fetch("/roles/newRol", { method: "POST", body: new FormData(form) })
        .then((resp) => resp.json())
        .then((resp) => {
            if (resp.error == "00000") {
                $("#rols_addrol").modal("toggle");
                loadPage(null, "/roles");
                Swal.fire({ position: "top", title: "Rol agregado correctamente", icon: "success", confirmButtonText: "OK", timer: 2500, timerProgressBar: true });
            }
        });
}

function saveRoles() {
    const form = document.getElementById("permisosForm");
    const cb = document.getElementById("cbSelectRol");
    if (!form || !cb || !cb.value) {
        Swal.fire({ position: "top", title: "Elegí un rol", text: "Primero seleccioná el rol que querés guardar.", icon: "info", confirmButtonText: "OK" });
        return;
    }
    if (esRolAdministrador()) {
        Swal.fire({ position: "top", title: "Rol Administrador", text: "Este rol siempre tiene todos los permisos y no se puede restringir.", icon: "info", confirmButtonText: "OK" });
        return;
    }
    const boton = document.getElementById("btnSaveRols");
    const rol = cb.options[cb.selectedIndex].textContent.trim();
    if (boton) { boton.disabled = true; boton.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando...'; }
    fetch("/roles/saveRoles", { method: "POST", body: new FormData(form) })
        .then((resp) => resp.json())
        .then((resp) => {
            if (resp.error == "00000") {
                Swal.fire({ position: "top", title: "Permisos guardados", html: "Se guardaron los permisos del rol <strong>" + rol + "</strong>.", icon: "success", confirmButtonText: "OK", timer: 2500, timerProgressBar: true });
            } else {
                Swal.fire({ position: "top", title: "No se pudo guardar", text: "Intentá de nuevo.", icon: "error", confirmButtonText: "OK" });
            }
        })
        .catch(() => Swal.fire({ position: "top", title: "No se pudo guardar", text: "Revisá la conexión e intentá de nuevo.", icon: "error", confirmButtonText: "OK" }))
        .finally(() => {
            if (boton) { boton.disabled = false; boton.innerHTML = '<i class="bi bi-check2-circle"></i> Guardar cambios'; }
        });
}

function inicializarPermisos() {
    prepararPermisos();
    actualizarMetaRol();
    if (!hayRolSeleccionado()) bloquearPermisos(true);
}

$("#bodyContent").on("change", "#cbSelectRol", function () {
    actualizarMetaRol();
    getRoles();
});
$("#bodyContent").on("click", "#btnCrearRol", function () { newRol(); });
$("#bodyContent").on("click", "#btnSaveRols", function () { saveRoles(); });
$("#bodyContent").on("input", "#permisoBuscar", function () { filtrarPermisos(this.value); });
$("#bodyContent").on("click", "#rolesNav .roles-nav-item", function () {
    mostrarCategoriaPermisos(this.dataset.cat);
    filtrarPermisos(document.getElementById("permisoBuscar")?.value || "");
});
$("#bodyContent").on("click", "#permisosSeleccionarTodo", function () {
    document.querySelectorAll('#permisosForm input[type="checkbox"]').forEach(function (c) { c.checked = true; });
    actualizarContadores();
});
$("#bodyContent").on("click", "#permisosLimpiar", function () {
    document.querySelectorAll('#permisosForm input[type="checkbox"]').forEach(function (c) { c.checked = false; });
    actualizarContadores();
});

$(document).on("pagina:cargada", function (e) {
    if (e.originalEvent?.detail?.url === "/roles") inicializarPermisos();
});
setTimeout(inicializarPermisos, 100);
