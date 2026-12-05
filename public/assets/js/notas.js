/**
 * Notas de crédito y débito.
 * No modifica los flujos existentes: solo registra y consulta documentos.
 */
(function () {
    let facturaActual = null;
    let cargando = false;
    let paginaActual = 1;
    let totalNotas = 0;
    let porPagina = 25;

    const motivos = {
        credito: ["Devolución", "Descuento posterior", "Corrección de precio", "Anulación parcial", "Otro"],
        debito: ["Cobro adicional", "Corrección de precio", "Flete o envío", "Otro"],
    };

    function esc(valor) {
        return String(valor == null ? "" : valor).replace(/[&<>"']/g, function (c) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
        });
    }

    function money(valor) {
        return "₡" + Number(valor || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fechaCR(date) {
        try {
            const partes = new Intl.DateTimeFormat("en-US", {
                timeZone: "America/Costa_Rica",
                year: "numeric",
                month: "2-digit",
                day: "2-digit",
            }).formatToParts(date || new Date());
            const v = {};
            partes.forEach(function (p) { if (p.type !== "literal") v[p.type] = p.value; });
            return v.year + "-" + v.month + "-" + v.day;
        } catch (error) {
            const d = date || new Date();
            return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
        }
    }

    function leerEstado() {
        const resultado = document.getElementById("notasResultado");
        if (!resultado) return;
        totalNotas = Number(resultado.dataset.total || 0);
        paginaActual = Number(resultado.dataset.page || 1);
        porPagina = Number(resultado.dataset.perPage || 25);
        actualizarResumen(resultado.dataset.resumen);
        actualizarPie();
    }

    function actualizarResumen(resumenJson) {
        try {
            const resumen = JSON.parse(resumenJson || "{}");
            const cantidad = document.getElementById("notaStatCantidad");
            const creditos = document.getElementById("notaStatCreditos");
            const debitos = document.getElementById("notaStatDebitos");
            if (cantidad) cantidad.textContent = Number(resumen.cantidad || 0).toLocaleString("es-CR");
            if (creditos) creditos.textContent = money(resumen.creditos || 0);
            if (debitos) debitos.textContent = money(resumen.debitos || 0);
        } catch (error) { }
    }

    function actualizarPie() {
        const filas = document.querySelectorAll("#notasTablaBody tr[data-idnota]").length;
        const mostrados = document.getElementById("notaMostrados");
        if (mostrados) mostrados.textContent = filas.toLocaleString("es-CR");
        const boton = document.getElementById("btnCargarMasNotas");
        if (boton) boton.classList.toggle("d-none", filas >= totalNotas);
    }

    function parametros(pagina) {
        const formData = new FormData();
        formData.append("fechaInicio", document.getElementById("notaFechaInicio")?.value || "");
        formData.append("fechaFin", document.getElementById("notaFechaFin")?.value || "");
        formData.append("tipo", document.getElementById("notaTipoFiltro")?.value || "");
        formData.append("estado", document.getElementById("notaEstadoFiltro")?.value || "");
        formData.append("buscar", document.getElementById("notaBuscar")?.value || "");
        formData.append("pagina", pagina || 1);
        formData.append("porPagina", document.getElementById("notaPorPagina")?.value || "25");
        return formData;
    }

    function validarRango() {
        const inicio = document.getElementById("notaFechaInicio")?.value || "";
        const fin = document.getElementById("notaFechaFin")?.value || "";
        if (!inicio || !fin) {
            Swal.fire("Fechas incompletas", "Seleccioná el rango completo.", "warning");
            return false;
        }
        if (inicio > fin) {
            Swal.fire("Fechas inválidas", "La fecha inicial no puede ser mayor que la final.", "warning");
            return false;
        }
        return true;
    }

    async function cargarNotas(pagina, reemplazar) {
        if (cargando || !validarRango()) return;
        cargando = true;
        const contenedor = document.getElementById("notasResultadoCard");
        const boton = document.querySelector("#notasResultado .notas-pie button");
        if (reemplazar && contenedor) {
            if (window.LumiereUI && window.LumiereUI.showTableSkeleton) {
                window.LumiereUI.showTableSkeleton(contenedor, 7, 5);
            } else {
                contenedor.innerHTML = '<div class="notas-cargando"><span class="spinner-border spinner-border-sm"></span> Consultando notas…</div>';
            }
        }
        try {
            const respuesta = await fetch("/notas/getNotas", { method: "POST", body: parametros(pagina) });
            if (!respuesta.ok) throw new Error("No se pudo cargar la lista.");
            const html = await respuesta.text();
            if (reemplazar && contenedor) {
                contenedor.innerHTML = html;
                leerEstado();
            } else {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const nuevas = doc.querySelectorAll("#notasTablaBody tr[data-idnota]");
                const cuerpo = document.getElementById("notasTablaBody");
                if (cuerpo && nuevas.length) {
                    nuevas.forEach(function (fila) { cuerpo.appendChild(fila); });
                    paginaActual++;
                    actualizarPie();
                } else if (boton) {
                    boton.classList.add("d-none");
                }
            }
        } catch (error) {
            if (contenedor && reemplazar) {
                contenedor.innerHTML = '<div class="notas-vacio"><i class="bi bi-exclamation-triangle"></i><strong>No se pudo cargar</strong><span>Intentá nuevamente.</span></div>';
            }
            Swal.fire("Notas", "No se pudo cargar el listado.", "error");
        } finally {
            cargando = false;
        }
    }

    function renderMotivos() {
        const tipo = document.getElementById("notaTipo")?.value || "credito";
        const select = document.getElementById("notaMotivo");
        if (!select) return;
        select.innerHTML = '<option value="">Seleccione</option>' + motivos[tipo].map(function (m) {
            return '<option value="' + esc(m) + '">' + esc(m) + '</option>';
        }).join("");
    }

    function limpiarFormulario() {
        facturaActual = null;
        ["notaFactura", "notaMonto", "notaDetalle"].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = "";
        });
        const info = document.getElementById("notaFacturaInfo");
        if (info) {
            info.classList.add("d-none");
            info.innerHTML = "";
        }
        renderLineasFactura();
        const iva = document.getElementById("notaConIva");
        if (iva) iva.checked = true;
        renderMotivos();
        actualizarDesglose();
    }

    function renderLineasFactura() {
        const wrap = document.getElementById("notaLineasWrap");
        const body = document.getElementById("notaLineasBody");
        if (!wrap || !body) return;
        const detalle = Array.isArray(facturaActual?.detalle) ? facturaActual.detalle : [];
        if (!facturaActual || !detalle.length) {
            wrap.classList.add("d-none");
            body.innerHTML = "";
            return;
        }
        body.innerHTML = detalle.map(function (d, index) {
            const cantidad = Number(d.cantidad || 0);
            const precio = Number(d.precio || 0);
            const iva = Number(d.iva || 0);
            const total = precio * cantidad * (1 + (iva / 100));
            return `<tr data-index="${index}">
                <td><input type="checkbox" class="nota-linea-check" data-index="${index}"></td>
                <td>${esc(d.descripcion_short || d.codigo || "Producto")}<br><small class="text-muted">${esc(d.codigo || "")}</small></td>
                <td class="text-center">${cantidad}</td>
                <td class="text-center"><input type="number" class="form-control form-control-sm nota-linea-cantidad" data-index="${index}" min="1" max="${cantidad}" step="1" value="${cantidad}"></td>
                <td class="text-right">${money(total)}</td>
            </tr>`;
        }).join("");
        wrap.classList.remove("d-none");
    }

    function itemsSeleccionadosNota() {
        const items = [];
        document.querySelectorAll("#notaLineasBody tr").forEach(function (fila) {
            const check = fila.querySelector(".nota-linea-check");
            if (!check || !check.checked) return;
            const index = Number(fila.dataset.index);
            const d = facturaActual?.detalle?.[index];
            if (!d) return;
            const max = Number(d.cantidad || 0);
            const input = fila.querySelector(".nota-linea-cantidad");
            const cantidad = Math.max(1, Math.min(max, Number(input?.value || max)));
            const precio = Number(d.precio || 0);
            const iva = Number(d.iva || 0);
            items.push({
                idproducto: Number(d.idproducto || 0),
                concepto: d.descripcion_short || d.codigo || "Producto",
                codigo: d.codigo || "",
                cabys: d.cabys || "",
                cantidad: cantidad,
                precio_unitario: precio,
                iva: iva,
                total: Math.round(precio * cantidad * 100) / 100,
            });
        });
        return items;
    }

    function actualizarMontoDesdeLineas() {
        const items = itemsSeleccionadosNota();
        if (!items.length) return;
        const total = items.reduce(function (suma, item) {
            return suma + (item.precio_unitario * item.cantidad * (1 + (item.iva / 100)));
        }, 0);
        const monto = document.getElementById("notaMonto");
        if (monto) monto.value = total.toFixed(2);
        actualizarDesglose();
    }

    function renderFactura() {
        const info = document.getElementById("notaFacturaInfo");
        if (!info) return;
        if (!facturaActual) {
            info.classList.add("d-none");
            info.innerHTML = "";
            renderLineasFactura();
            return;
        }
        const f = facturaActual;
        const disponible = Number(f.total || 0) - Number(f.notas_credito || 0);
        info.innerHTML = `
            <div class="nota-factura-card">
                <div><span>Cliente</span><strong>${esc(f.cliente || "")}</strong></div>
                <div><span>Factura</span><strong>#${esc(f.consecutivo)}</strong></div>
                <div><span>Fecha</span><strong>${esc(f.fecha_format || "")}</strong></div>
                <div><span>Total factura</span><strong>${money(f.total)}</strong></div>
                <div><span>Créditos aplicados</span><strong>${money(f.notas_credito)}</strong></div>
                <div><span>Disponible para crédito</span><strong>${money(disponible)}</strong></div>
            </div>`;
        info.classList.remove("d-none");
        renderLineasFactura();
    }

    async function buscarFactura() {
        const fac = Number(document.getElementById("notaFactura")?.value || 0);
        if (!fac) {
            Swal.fire("Factura", "Ingresá un número de factura.", "warning");
            return;
        }
        const boton = document.getElementById("btnBuscarFacturaNota");
        if (boton) boton.disabled = true;
        try {
            const formData = new FormData();
            formData.append("factura", fac);
            const respuesta = await fetch("/notas/getFactura", { method: "POST", body: formData });
            const json = await respuesta.json();
            if (!respuesta.ok || !json.ok) throw new Error(json.msg || "No se encontró la factura.");
            facturaActual = json.data;
            renderFactura();
            const tipo = document.getElementById("notaTipo")?.value || "credito";
            const disponible = Math.max(0, Number(facturaActual.total || 0) - Number(facturaActual.notas_credito || 0));
            const monto = document.getElementById("notaMonto");
            if (monto) monto.value = (tipo === "credito" ? disponible : Number(facturaActual.total || 0)).toFixed(2);
            actualizarDesglose();
        } catch (error) {
            facturaActual = null;
            renderFactura();
            Swal.fire("Factura", error.message, "error");
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    function actualizarDesglose() {
        const total = Number(document.getElementById("notaMonto")?.value || 0);
        const conIva = document.getElementById("notaConIva")?.checked;
        const contenedor = document.getElementById("notaDesglose");
        if (!contenedor) return;
        const subtotal = conIva ? total / 1.13 : total;
        const impuesto = conIva ? total - subtotal : 0;
        contenedor.innerHTML = `<span>Subtotal ${money(subtotal)}</span><span>IVA ${money(impuesto)}</span><strong>Total ${money(total)}</strong>`;
    }

    async function guardarNota() {
        if (!facturaActual) {
            Swal.fire("Factura requerida", "Buscá y seleccioná la factura de referencia.", "warning");
            return;
        }
        const tipo = document.getElementById("notaTipo")?.value || "credito";
        const motivo = document.getElementById("notaMotivo")?.value || "";
        const total = Number(document.getElementById("notaMonto")?.value || 0);
        if (!motivo) {
            Swal.fire("Motivo requerido", "Seleccioná el motivo de la nota.", "warning");
            return;
        }
        if (total <= 0) {
            Swal.fire("Monto inválido", "Ingresá un monto mayor a cero.", "warning");
            return;
        }
        if (tipo === "credito" && total > Number(facturaActual.total || 0) - Number(facturaActual.notas_credito || 0) + 0.01) {
            Swal.fire("Monto inválido", "El crédito supera el disponible de la factura.", "warning");
            return;
        }
        const boton = document.getElementById("btnGuardarNota");
        if (boton) boton.disabled = true;
        try {
            const formData = new FormData();
            formData.append("tipo", tipo);
            formData.append("factura", facturaActual.consecutivo);
            formData.append("motivo", motivo);
            formData.append("detalle", document.getElementById("notaDetalle")?.value || "");
            formData.append("total", total.toFixed(2));
            formData.append("con_iva", document.getElementById("notaConIva")?.checked ? "1" : "0");
            const itemsNota = itemsSeleccionadosNota();
            if (itemsNota.length) formData.append("items_json", JSON.stringify(itemsNota));
            formData.append("request_id", (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
            const respuesta = await fetch("/notas/crear", { method: "POST", body: formData });
            const json = await respuesta.json();
            if (!respuesta.ok || !json.estado) throw new Error(json.error || "No se pudo guardar la nota.");
            $("#notaModal").modal("hide");
            await cargarNotas(1, true);
            Swal.fire("Nota emitida", `${json.data.numero} guardada correctamente.`, "success");
        } catch (error) {
            Swal.fire("No se pudo guardar", error.message, "error");
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    async function verDetalle(id) {
        const contenido = document.getElementById("notaDetalleContenido");
        if (!contenido) return;
        contenido.innerHTML = '<div class="notas-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando…</div>';
        $("#notaDetalleModal").modal("show");
        try {
            const formData = new FormData();
            formData.append("id", id);
            const respuesta = await fetch("/notas/detalle", { method: "POST", body: formData });
            if (!respuesta.ok) throw new Error("No se pudo cargar el detalle.");
            contenido.innerHTML = await respuesta.text();
        } catch (error) {
            contenido.innerHTML = '<div class="notas-vacio">No se pudo cargar el detalle.</div>';
        }
    }

    async function anular(id) {
        const confirmacion = await Swal.fire({
            title: "¿Anular esta nota?",
            text: "La nota quedará marcada como anulada. No se borra el documento.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Sí, anular",
            cancelButtonText: "Cancelar",
        });
        if (!confirmacion.isConfirmed) return;
        const formData = new FormData();
        formData.append("id", id);
        try {
            const respuesta = await fetch("/notas/anular", { method: "POST", body: formData });
            const json = await respuesta.json();
            if (!respuesta.ok || !json.estado) throw new Error(json.error || "No se pudo anular.");
            await cargarNotas(1, true);
            Swal.fire("Nota anulada", "El documento quedó marcado como anulado.", "success");
        } catch (error) {
            Swal.fire("No se pudo anular", error.message, "error");
        }
    }

    function aplicarPreset(boton) {
        const hoy = fechaCR();
        const [anio, mes] = hoy.split("-").map(Number);
        const desplazamiento = Number(boton.dataset.mes || 0);
        const fecha = new Date(anio, mes - 1 + desplazamiento, 1);
        const y = fecha.getFullYear();
        const m = fecha.getMonth() + 1;
        document.getElementById("notaFechaInicio").value = `${y}-${String(m).padStart(2, "0")}-01`;
        document.getElementById("notaFechaFin").value = `${y}-${String(m).padStart(2, "0")}-${new Date(y, m, 0).getDate()}`;
        cargarNotas(1, true);
    }

    $(document).on("click", "#btnNuevaNota", function () {
        limpiarFormulario();
        $("#notaModal").modal("show");
    });
    $(document).on("click", "#btnBuscarFacturaNota", buscarFactura);
    $(document).on("change", "#notaTipo", function () {
        renderMotivos();
        if (facturaActual) {
            const disponible = Math.max(0, Number(facturaActual.total || 0) - Number(facturaActual.notas_credito || 0));
            const monto = document.getElementById("notaMonto");
            if (monto) monto.value = (this.value === "credito" ? disponible : Number(facturaActual.total || 0)).toFixed(2);
            actualizarDesglose();
        }
    });
    $(document).on("change", ".nota-linea-check", actualizarMontoDesdeLineas);
    $(document).on("input change", ".nota-linea-cantidad", actualizarMontoDesdeLineas);
    $(document).on("input", "#notaMonto", actualizarDesglose);
    $(document).on("change", "#notaConIva", actualizarDesglose);
    $(document).on("click", "#btnGuardarNota", guardarNota);
    $(document).on("click", "#btnBuscarNotas", function () { cargarNotas(1, true); });
    $(document).on("keydown", "#notaBuscar", function (e) { if (e.key === "Enter") cargarNotas(1, true); });
    $(document).on("click", "#btnCargarMasNotas", function () { cargarNotas(paginaActual + 1, false); });
    $(document).on("click", ".nota-detalle-btn", function () { verDetalle(this.dataset.id); });
    $(document).on("click", ".nota-anular-btn", function () { anular(this.dataset.id); });
    $(document).on("click", ".notas-preset", function () { aplicarPreset(this); });
    $(document).on("click", "#btnLimpiarNotas", function () {
        const hoy = fechaCR();
        const [anio, mes] = hoy.split("-").map(Number);
        document.getElementById("notaFechaInicio").value = `${anio}-${String(mes).padStart(2, "0")}-01`;
        document.getElementById("notaFechaFin").value = `${anio}-${String(mes).padStart(2, "0")}-${new Date(anio, mes, 0).getDate()}`;
        document.getElementById("notaTipoFiltro").value = "";
        document.getElementById("notaEstadoFiltro").value = "";
        document.getElementById("notaBuscar").value = "";
        cargarNotas(1, true);
    });

    renderMotivos();
    if (document.getElementById("notasResultado")) leerEstado();
    $(document).on("pagina:cargada", function () {
        if (document.getElementById("notasResultado")) leerEstado();
    });
})();
