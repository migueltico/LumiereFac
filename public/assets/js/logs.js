/**
 * Historial de actividad: filtros, paginación y detalle legible.
 */
(function () {
    const estado = { page: 1, perPage: 20, total: 0, cargando: false };

    function fechaCR(date) {
        try {
            const partes = new Intl.DateTimeFormat("en-US", {
                timeZone: "America/Costa_Rica",
                year: "numeric",
                month: "2-digit",
                day: "2-digit",
            }).formatToParts(date || new Date());
            const v = {};
            partes.forEach((p) => { if (p.type !== "literal") v[p.type] = p.value; });
            return `${v.year}-${v.month}-${v.day}`;
        } catch (error) {
            const d = date || new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
        }
    }

    function valor(id) {
        return document.getElementById(id)?.value ?? "";
    }

    function filtros() {
        return {
            startDate: valor("historialInicio"),
            endDate: valor("historialFin"),
            modulo: valor("historialModulo"),
            accion: valor("historialAccion"),
            nivel: valor("historialNivel"),
            usuario: valor("historialUsuario"),
            buscar: valor("historialBuscar").trim(),
            ocultarRutina: document.getElementById("historialOcultarRutina")?.checked ? "1" : "0",
            incluirArchivo: document.getElementById("historialIncluirArchivo")?.checked ? "1" : "0",
            perPage: valor("historialPorPagina") || "20",
        };
    }

    function formulario(page) {
        const filtro = filtros();
        const formData = new FormData();
        formData.append("startDate", filtro.startDate);
        formData.append("endDate", filtro.endDate);
        formData.append("modulo", filtro.modulo);
        formData.append("accion", filtro.accion);
        formData.append("nivel", filtro.nivel);
        formData.append("usuario", filtro.usuario);
        formData.append("buscar", filtro.buscar);
        formData.append("ocultarRutina", filtro.ocultarRutina);
        formData.append("incluirArchivo", filtro.incluirArchivo);
        formData.append("currentPage", page);
        formData.append("perPage", filtro.perPage);
        return formData;
    }

    function validarFechas() {
        const filtro = filtros();
        if (!filtro.startDate || !filtro.endDate) {
            Swal.fire("Fechas incompletas", "Seleccioná la fecha inicial y la final.", "warning");
            return false;
        }
        if (filtro.startDate > filtro.endDate) {
            Swal.fire("Fechas inválidas", "La fecha inicial no puede ser mayor que la final.", "warning");
            return false;
        }
        return true;
    }

    function mostrarError(mensaje) {
        Swal.fire("No se pudo cargar el historial", mensaje || "Intentá nuevamente.", "error");
    }

    async function leerError(respuesta) {
        try {
            const json = await respuesta.json();
            return json.msg || "No se pudo cargar el historial.";
        } catch (error) {
            return "No se pudo cargar el historial.";
        }
    }

    function actualizarStats(data) {
        if (!data) return;
        const campos = {
            eventos: "historialStatEventos",
            usuarios: "historialStatUsuarios",
            modulos: "historialStatModulos",
            errores: "historialStatErrores",
            criticos: "historialStatCriticos",
            validaciones: "historialStatValidaciones",
        };
        Object.keys(campos).forEach((clave) => {
            const nodo = document.getElementById(campos[clave]);
            if (nodo) nodo.textContent = Number(data[clave] || 0).toLocaleString("es-CR");
        });
    }

    function sincronizarEstado() {
        const resultado = document.getElementById("historialResultado");
        if (!resultado) return;
        estado.total = Number(resultado.dataset.total || 0);
        estado.page = Number(resultado.dataset.page || 1);
        estado.perPage = Number(resultado.dataset.perPage || 20);
        try {
            actualizarStats(JSON.parse(resultado.dataset.stats || "{}"));
        } catch (error) { }
        actualizarPie();
    }

    function actualizarPie() {
        const items = document.querySelectorAll("#historialLista .historial-item").length;
        const mostrados = document.getElementById("historialMostrados");
        if (mostrados) mostrados.textContent = items.toLocaleString("es-CR");
        const boton = document.getElementById("historialCargarMas");
        if (boton) boton.classList.toggle("d-none", items >= estado.total);
    }

    async function buscar(page) {
        if (estado.cargando || !validarFechas()) return;
        estado.cargando = true;
        const boton = document.getElementById("historialBuscarBtn");
        const contenedor = document.querySelector(".historial-resultado-card");
        if (boton) boton.disabled = true;
        if (contenedor) {
            contenedor.innerHTML = '<div class="historial-cargando"><span class="spinner-border spinner-border-sm"></span> Consultando actividad…</div>';
        }
        try {
            const respuesta = await fetch("/historial/getLogs", { method: "POST", body: formulario(page || 1) });
            if (!respuesta.ok) throw new Error(await leerError(respuesta));
            const html = await respuesta.text();
            if (contenedor) contenedor.innerHTML = html;
            sincronizarEstado();
        } catch (error) {
            mostrarError(error.message);
            if (contenedor) {
                contenedor.innerHTML = '<div class="historial-vacio"><i class="bi bi-exclamation-triangle"></i><strong>No se pudo cargar</strong><span>Intentá nuevamente.</span></div>';
            }
        } finally {
            estado.cargando = false;
            if (boton) boton.disabled = false;
        }
    }

    async function cargarMas() {
        if (estado.cargando || estado.page * estado.perPage >= estado.total) return;
        estado.cargando = true;
        const boton = document.getElementById("historialCargarMas");
        if (boton) boton.disabled = true;
        try {
            const respuesta = await fetch("/historial/getLogsRows", { method: "POST", body: formulario(estado.page + 1) });
            if (!respuesta.ok) throw new Error(await leerError(respuesta));
            const html = await respuesta.text();
            const lista = document.getElementById("historialLista");
            if (lista && html.trim() !== "") {
                lista.insertAdjacentHTML("beforeend", html);
                estado.page++;
                actualizarPie();
            } else if (boton) {
                boton.classList.add("d-none");
            }
        } catch (error) {
            mostrarError(error.message);
        } finally {
            estado.cargando = false;
            if (boton) boton.disabled = false;
        }
    }

    async function abrirDetalle(idlog) {
        const cuerpo = document.getElementById("historialDetalleContenido");
        if (!cuerpo) return;
        cuerpo.innerHTML = '<div class="historial-detalle-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando detalle…</div>';
        $("#historialDetalleModal").modal("show");
        try {
            const formData = new FormData();
            formData.append("id", idlog);
            const respuesta = await fetch("/historial/getLogDetalle", { method: "POST", body: formData });
            if (!respuesta.ok) throw new Error(await leerError(respuesta));
            cuerpo.innerHTML = await respuesta.text();
        } catch (error) {
            cuerpo.innerHTML = '<div class="historial-sin-datos">No se pudo cargar el detalle del evento.</div>';
        }
    }

    function aplicarPreset(boton) {
        const hoy = fechaCR();
        const inicio = document.getElementById("historialInicio");
        const fin = document.getElementById("historialFin");
        if (!inicio || !fin) return;
        if (boton.dataset.mes === "1") {
            const [anio, mes] = hoy.split("-").map(Number);
            inicio.value = `${anio}-${String(mes).padStart(2, "0")}-01`;
            fin.value = `${anio}-${String(mes).padStart(2, "0")}-${new Date(anio, mes, 0).getDate()}`;
        } else {
            const dias = Number(boton.dataset.dias || 7);
            fin.value = hoy;
            const fecha = new Date(hoy + "T12:00:00");
            fecha.setDate(fecha.getDate() - dias);
            inicio.value = fechaCR(fecha);
        }
        buscar(1);
    }

    $(document).on("click", "#historialBuscarBtn", function () { buscar(1); });
    $(document).on("click", "#historialCargarMas", cargarMas);
    $(document).on("click", ".historial-preset", function () { aplicarPreset(this); });
    $(document).on("click", "#historialLimpiar", function () {
        const hoy = fechaCR();
        const fecha = new Date(hoy + "T12:00:00");
        fecha.setDate(fecha.getDate() - 7);
        document.getElementById("historialInicio").value = fechaCR(fecha);
        document.getElementById("historialFin").value = hoy;
        document.getElementById("historialModulo").value = "";
        document.getElementById("historialAccion").value = "";
        document.getElementById("historialUsuario").value = "";
        document.getElementById("historialBuscar").value = "";
        const ocultar = document.getElementById("historialOcultarRutina");
        if (ocultar) ocultar.checked = true;
        const archivo = document.getElementById("historialIncluirArchivo");
        if (archivo) archivo.checked = false;
        document.getElementById("historialPorPagina").value = "20";
        buscar(1);
    });
    $(document).on("keydown", "#historialBuscar", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            buscar(1);
        }
    });
    $(document).on("change", "#historialPorPagina", function () { buscar(1); });
    $(document).on("change", "#historialOcultarRutina", function () { buscar(1); });
    $(document).on("change", "#historialIncluirArchivo", function () { buscar(1); });
    $(document).on("click", ".historial-detalle-btn", function () {
        abrirDetalle(this.dataset.idlog);
    });

    sincronizarEstado();
    $(document).on("pagina:cargada", function () {
        if (document.getElementById("historialResultado")) sincronizarEstado();
    });
})();
