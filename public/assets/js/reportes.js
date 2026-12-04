/**
 * Centro de reportes: catálogo, filtros y vista previa.
 * Los endpoints siguen devolviendo HTML para conservar los reportes existentes.
 */
(function () {
    let seleccionado = null;

    const config = () => {
        const hub = document.querySelector(".reports-hub[data-config]");
        if (!hub) return [];
        try {
            const datos = JSON.parse(hub.dataset.config || "[]");
            return Array.isArray(datos) ? datos : [];
        } catch (error) {
            return [];
        }
    };
    const buscarReporte = (id) => config().find((r) => r.id === id) || null;

    function fechaCR(date) {
        try {
            const partes = new Intl.DateTimeFormat("en-US", {
                timeZone: "America/Costa_Rica",
                year: "numeric",
                month: "2-digit",
                day: "2-digit",
            }).formatToParts(date || new Date());
            const valores = {};
            partes.forEach((p) => { if (p.type !== "literal") valores[p.type] = p.value; });
            return `${valores.year}-${valores.month}-${valores.day}`;
        } catch (error) {
            const d = date || new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
        }
    }

    function aplicarPreset(preset) {
        const hoyIso = fechaCR();
        const [anio, mes] = hoyIso.split("-").map(Number);
        const inicio = document.getElementById("reportsDateInit");
        const fin = document.getElementById("reportsDateEnd");
        if (!inicio || !fin) return;

        if (preset === "hoy") {
            inicio.value = hoyIso;
            fin.value = hoyIso;
        } else if (preset === "mes") {
            inicio.value = `${anio}-${String(mes).padStart(2, "0")}-01`;
            fin.value = `${anio}-${String(mes).padStart(2, "0")}-${new Date(anio, mes, 0).getDate()}`;
        } else if (preset === "mes-anterior") {
            const fecha = new Date(anio, mes - 2, 1);
            const anioAnterior = fecha.getFullYear();
            const mesAnterior = fecha.getMonth() + 1;
            inicio.value = `${anioAnterior}-${String(mesAnterior).padStart(2, "0")}-01`;
            fin.value = `${anioAnterior}-${String(mesAnterior).padStart(2, "0")}-${new Date(anioAnterior, mesAnterior, 0).getDate()}`;
        }
    }

    function fechaLegible(iso) {
        const partes = String(iso || "").split("-");
        return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : "";
    }

    function limpiarPreview() {
        const preview = document.getElementById("reportsPreview");
        if (!preview) return;
        preview.innerHTML = `
            <div class="reports-preview-empty">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <strong>Elegí el período y generá el reporte</strong>
                <span>La vista previa va a aparecer acá.</span>
            </div>`;
    }

    function mostrarError(mensaje) {
        const preview = document.getElementById("reportsPreview");
        if (preview) {
            preview.innerHTML = `<div class="reports-preview-error"><i class="bi bi-exclamation-triangle"></i><strong>No se pudo generar el reporte</strong><span>${escapeHtml(mensaje || "Intentá nuevamente.")}</span></div>`;
        }
    }

    function escapeHtml(valor) {
        return String(valor == null ? "" : valor).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
    }

    function renderMetodo(activo) {
        const contenedor = document.getElementById("reportsExtraFilter");
        if (!contenedor) return;
        if (!activo) {
            contenedor.innerHTML = "";
            return;
        }
        contenedor.innerHTML = `
            <label class="reports-field">
                <span>Método de pago</span>
                <select class="custom-select custom-select-sm" id="reportsMetodo">
                    <option value="1">Efectivo</option>
                    <option value="2">Tarjeta</option>
                    <option value="3">Transferencia</option>
                    <option value="4">SINPE</option>
                </select>
            </label>`;
    }

    function actualizarFormulario(reporte) {
        const pdf = document.getElementById("reportsPdfButton");
        const excel = document.getElementById("reportsExcelButton");
        if (pdf) pdf.classList.toggle("d-none", !reporte.pdf);
        if (excel) {
            excel.classList.toggle("d-none", !reporte.excel);
            excel.dataset.endpoint = reporte.excel || "";
        }
        renderMetodo(!!reporte.filtroMetodo);
    }

    function seleccionarReporte(id) {
        const reporte = buscarReporte(id);
        if (!reporte) return;
        seleccionado = reporte;

        document.querySelectorAll(".reports-card").forEach((card) => {
            card.classList.toggle("is-active", card.dataset.report === id);
        });

        const workspace = document.getElementById("reportsWorkspace");
        const grupo = document.getElementById("reportsSelectedGroup");
        const titulo = document.getElementById("reportsSelectedTitle");
        const descripcion = document.getElementById("reportsSelectedDescription");
        if (grupo) grupo.textContent = reporte.grupo || "Reportes";
        if (titulo) titulo.textContent = reporte.titulo || "Reporte";
        if (descripcion) descripcion.textContent = reporte.descripcion || "";
        if (workspace) {
            workspace.classList.remove("d-none");
            workspace.scrollIntoView({ behavior: "smooth", block: "start" });
        }
        actualizarFormulario(reporte);
        limpiarPreview();
    }

    function validarFechas() {
        const inicio = document.getElementById("reportsDateInit")?.value || "";
        const fin = document.getElementById("reportsDateEnd")?.value || "";
        if (!inicio || !fin) {
            Swal.fire("Fechas incompletas", "Seleccioná la fecha inicial y la final.", "warning");
            return null;
        }
        if (inicio > fin) {
            Swal.fire("Fechas inválidas", "La fecha inicial no puede ser mayor que la final.", "warning");
            return null;
        }
        return { inicio, fin };
    }

    function construirFormData(fechas) {
        const formData = new FormData();
        formData.append("dateInit", fechas.inicio);
        formData.append("dateEnd", fechas.fin);
        if (seleccionado && seleccionado.filtroMetodo) {
            formData.append("metodo", document.getElementById("reportsMetodo")?.value || "1");
        }
        return formData;
    }

    async function generarHtml() {
        if (!seleccionado) return;
        const fechas = validarFechas();
        if (!fechas) return;
        const preview = document.getElementById("reportsPreview");
        const boton = document.querySelector('.reports-action[data-action="html"]');
        if (preview) {
            preview.innerHTML = '<div class="reports-loading"><span class="spinner-border spinner-border-sm"></span> Generando reporte…</div>';
        }
        if (boton) boton.disabled = true;
        try {
            const respuesta = await fetch(seleccionado.endpoint, { method: "POST", body: construirFormData(fechas) });
            const texto = await respuesta.text();
            if (!respuesta.ok) {
                let mensaje = "No se pudo generar el reporte.";
                try { const json = JSON.parse(texto); mensaje = json.msg || mensaje; } catch (error) { }
                throw new Error(mensaje);
            }
            if (preview) {
                const cabecera = seleccionado.nuevo ? "" : `
                    <div class="reports-result-head">
                        <strong>${escapeHtml(seleccionado.titulo)}</strong>
                        <span>${fechaLegible(fechas.inicio)} — ${fechaLegible(fechas.fin)}</span>
                    </div>`;
                preview.innerHTML = `${cabecera}<div class="reports-result-content">${texto}</div>`;
            }
        } catch (error) {
            mostrarError(error.message);
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    async function generarPdf() {
        if (!seleccionado) return;
        const fechas = validarFechas();
        if (!fechas) return;
        const endpoint = seleccionado.pdf || seleccionado.endpoint;
        const ventana = window.open("", "_blank");
        if (!ventana) {
            Swal.fire("Ventana bloqueada", "Permití las ventanas emergentes para imprimir el reporte.", "warning");
            return;
        }
        ventana.document.write("<p style='font-family:sans-serif;padding:24px'>Generando reporte…</p>");
        try {
            const respuesta = await fetch(endpoint, { method: "POST", body: construirFormData(fechas) });
            const html = await respuesta.text();
            if (!respuesta.ok) throw new Error("No se pudo preparar el PDF.");
            ventana.document.open();
            ventana.document.write(`<!doctype html><html lang="es"><head><meta charset="utf-8"><title>${escapeHtml(seleccionado.titulo)}</title>
                <link rel="stylesheet" href="/css/ui-system.css">
                <style>
                    @page { margin: 12mm; }
                    body { font-family: "Segoe UI", Arial, sans-serif; color: #173f5f; font-size: 12px; }
                    h1, h2, h3, h4 { margin: 0 0 8px; }
                    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                    th, td { padding: 5px 6px; border-bottom: 1px solid #dce7ef; text-align: left; }
                    th { background: #f1f7fb; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; }
                    tfoot td { font-weight: 700; border-top: 2px solid #cfdce7; }
                    tr:nth-child(even) td { background: #fbfdff; }
                </style></head><body>${html}</body></html>`);
            ventana.document.close();
            ventana.focus();
            setTimeout(() => ventana.print(), 400);
        } catch (error) {
            ventana.close();
            Swal.fire("PDF", error.message || "No se pudo preparar el reporte.", "error");
        }
    }

    function descargarExcel() {
        if (!seleccionado || !seleccionado.excel) return;
        const fechas = validarFechas();
        if (!fechas) return;
        const separador = seleccionado.excel.indexOf("?") === -1 ? "?" : "&";
        window.open(`${seleccionado.excel}${separador}dateInit=${encodeURIComponent(fechas.inicio)}&dateEnd=${encodeURIComponent(fechas.fin)}`, "_blank");
    }

    $(document).on("click", ".reports-card", function () {
        seleccionarReporte(this.dataset.report);
    });

    $(document).on("click", ".reports-action", function () {
        const accion = this.dataset.action;
        if (accion === "html") generarHtml();
        if (accion === "pdf") generarPdf();
        if (accion === "excel") descargarExcel();
    });

    $(document).on("click", ".reports-preset", function () {
        aplicarPreset(this.dataset.preset);
    });

    $(document).on("click", "#reportsChange", function () {
        document.querySelector(".reports-catalog")?.scrollIntoView({ behavior: "smooth", block: "start" });
    });
})();
