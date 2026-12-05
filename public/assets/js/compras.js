/**
 * Entradas de inventario por compra.
 * Flujo alterno y aislado del ajuste manual existente.
 */
(function () {
    let lineas = [];
    let productos = [];
    let cargando = false;
    let paginaActual = 1;
    let totalCompras = 0;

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
                timeZone: "America/Costa_Rica", year: "numeric", month: "2-digit", day: "2-digit",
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
        const resultado = document.getElementById("comprasResultado");
        if (!resultado) return;
        totalCompras = Number(resultado.dataset.total || 0);
        paginaActual = Number(resultado.dataset.page || 1);
        const cantidad = document.getElementById("compraStatCantidad");
        const unidades = document.getElementById("compraStatUnidades");
        const monto = document.getElementById("compraStatMonto");
        if (cantidad) cantidad.textContent = totalCompras.toLocaleString("es-CR");
        if (unidades) unidades.textContent = Number(resultado.dataset.unidades || 0).toLocaleString("es-CR");
        if (monto) monto.textContent = money(Number(resultado.dataset.monto || 0));
        actualizarPie();
    }

    function actualizarPie() {
        const filas = document.querySelectorAll("#comprasTablaBody tr[data-idcompra]").length;
        const mostrados = document.getElementById("compraMostrados");
        if (mostrados) mostrados.textContent = filas.toLocaleString("es-CR");
        const boton = document.getElementById("btnCargarMasCompras");
        if (boton) boton.classList.toggle("d-none", filas >= totalCompras);
    }

    function parametros(pagina) {
        const formData = new FormData();
        formData.append("fechaInicio", document.getElementById("compraFechaInicio")?.value || "");
        formData.append("fechaFin", document.getElementById("compraFechaFin")?.value || "");
        formData.append("buscar", document.getElementById("compraBuscar")?.value || "");
        formData.append("pagina", pagina || 1);
        formData.append("porPagina", document.getElementById("compraPorPagina")?.value || "25");
        return formData;
    }

    function validarRango() {
        const inicio = document.getElementById("compraFechaInicio")?.value || "";
        const fin = document.getElementById("compraFechaFin")?.value || "";
        if (!inicio || !fin || inicio > fin) {
            Swal.fire("Fechas inválidas", "Seleccioná un rango de fechas válido.", "warning");
            return false;
        }
        return true;
    }

    async function cargarCompras(pagina, reemplazar) {
        if (cargando || !validarRango()) return;
        cargando = true;
        const contenedor = document.getElementById("comprasResultadoCard");
        if (reemplazar && contenedor) {
            contenedor.innerHTML = '<div class="compras-cargando"><span class="spinner-border spinner-border-sm"></span> Consultando compras…</div>';
        }
        try {
            const respuesta = await fetch("/inventario/compras/getCompras", { method: "POST", body: parametros(pagina) });
            if (!respuesta.ok) throw new Error("No se pudo cargar el listado.");
            const html = await respuesta.text();
            if (reemplazar && contenedor) {
                contenedor.innerHTML = html;
                leerEstado();
            } else {
                const doc = new DOMParser().parseFromString(html, "text/html");
                const nuevas = doc.querySelectorAll("#comprasTablaBody tr[data-idcompra]");
                const cuerpo = document.getElementById("comprasTablaBody");
                if (cuerpo && nuevas.length) {
                    nuevas.forEach(function (fila) { cuerpo.appendChild(fila); });
                    paginaActual++;
                    actualizarPie();
                }
            }
        } catch (error) {
            if (contenedor && reemplazar) {
                contenedor.innerHTML = '<div class="compras-vacio"><i class="bi bi-exclamation-triangle"></i><strong>No se pudo cargar</strong><span>Intentá nuevamente.</span></div>';
            }
            Swal.fire("Compras", "No se pudo cargar el listado.", "error");
        } finally {
            cargando = false;
        }
    }

    function limpiarCompra() {
        lineas = [];
        productos = [];
        ["compraNumeroFactura", "compraObservaciones", "compraBuscarProducto"].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = "";
        });
        const proveedor = document.getElementById("compraProveedorId");
        if (proveedor && proveedor.options.length) proveedor.selectedIndex = 0;
        const fecha = document.getElementById("compraFecha");
        if (fecha) fecha.value = fechaCR();
        const modoIva = document.getElementById("compraModoIva");
        if (modoIva) modoIva.value = "incluido";
        const resultados = document.getElementById("compraResultados");
        if (resultados) {
            resultados.classList.add("d-none");
            resultados.innerHTML = "";
        }
        renderLineas();
    }

    function renderLineas() {
        const cuerpo = document.getElementById("compraLineas");
        if (!cuerpo) return;
        if (!lineas.length) {
            cuerpo.innerHTML = '<tr><td colspan="6"><div class="compras-vacio">Buscá productos para armar la compra.</div></td></tr>';
            actualizarResumenCompra();
            return;
        }
        cuerpo.innerHTML = lineas.map(function (linea, index) {
            return `<tr data-index="${index}">
                <td><strong>${esc(linea.descripcion)}</strong><small>${esc(linea.codigo || "")} · Stock actual ${Number(linea.stock || 0)}</small></td>
                <td class="text-right"><input type="number" class="form-control form-control-sm text-right compra-cantidad" data-index="${index}" min="1" step="1" value="${Number(linea.cantidad || 1)}"></td>
                <td class="text-right"><input type="number" class="form-control form-control-sm text-right compra-costo" data-index="${index}" min="0" step="0.01" value="${Number(linea.costo || 0).toFixed(2)}"></td>
                <td class="text-center"><input type="checkbox" class="compra-actualiza" data-index="${index}" ${linea.actualiza ? "checked" : ""}></td>
                <td class="text-right"><strong>${money(Number(linea.cantidad || 0) * Number(linea.costo || 0))}</strong></td>
                <td class="text-right"><button type="button" class="btn btn-sm btn-link text-danger compra-quitar" data-index="${index}"><i class="bi bi-trash"></i></button></td>
            </tr>`;
        }).join("");
        actualizarResumenCompra();
    }

    function actualizarResumenCompra() {
        const bruto = lineas.reduce(function (suma, l) { return suma + Number(l.cantidad || 0) * Number(l.costo || 0); }, 0);
        const modo = document.getElementById("compraModoIva")?.value || "incluido";
        let subtotal = bruto;
        let impuesto = 0;
        let total = bruto;
        if (modo === "incluido") {
            subtotal = bruto / 1.13;
            impuesto = bruto - subtotal;
            total = bruto;
        } else if (modo === "agregado") {
            impuesto = bruto * 0.13;
            total = bruto + impuesto;
        }
        const contenedor = document.getElementById("compraResumen");
        if (contenedor) {
            contenedor.innerHTML = `<span>Subtotal ${money(subtotal)}</span><span>IVA ${money(impuesto)}</span><strong>Total ${money(total)}</strong>`;
        }
    }

    function agregarProducto(producto) {
        const existente = lineas.find(function (l) { return Number(l.idproducto) === Number(producto.idproducto); });
        if (existente) {
            existente.cantidad = Number(existente.cantidad || 0) + 1;
        } else {
            lineas.push({
                idproducto: Number(producto.idproducto),
                codigo: producto.codigo,
                descripcion: producto.descripcion_short || producto.descripcion || "Producto",
                stock: Number(producto.stock || 0),
                cantidad: 1,
                costo: Number(producto.precio_costo || 0),
                actualiza: false,
            });
        }
        renderLineas();
    }

    async function buscarProducto() {
        const texto = document.getElementById("compraBuscarProducto")?.value.trim() || "";
        if (!texto) return;
        const boton = document.getElementById("btnBuscarProductoCompra");
        if (boton) boton.disabled = true;
        try {
            const formData = new FormData();
            formData.append("texto", texto);
            const respuesta = await fetch("/inventario/compras/buscarProducto", { method: "POST", body: formData });
            const json = await respuesta.json();
            productos = Array.isArray(json.data) ? json.data : [];
            const contenedor = document.getElementById("compraResultados");
            if (!contenedor) return;
            if (!productos.length) {
                contenedor.innerHTML = '<div class="compra-resultado-vacio">No se encontraron productos activos.</div>';
            } else {
                contenedor.innerHTML = productos.map(function (p, index) {
                    return `<button type="button" class="compra-resultado-item" data-index="${index}">
                        <span><strong>${esc(p.descripcion_short || p.descripcion || "Producto")}</strong><small>${esc(p.codigo)} · ${esc(p.marca || "")} · Stock ${Number(p.stock || 0)}</small></span>
                        <span class="compra-resultado-costo">Costo ${money(p.precio_costo || 0)}</span>
                        <i class="bi bi-plus-circle"></i>
                    </button>`;
                }).join("");
            }
            contenedor.classList.remove("d-none");
        } catch (error) {
            Swal.fire("Productos", "No se pudo buscar el producto.", "error");
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    async function guardarCompra() {
        const idproveedor = Number(document.getElementById("compraProveedorId")?.value || 0);
        const fecha = document.getElementById("compraFecha")?.value || "";
        if (idproveedor <= 0 || !fecha) {
            Swal.fire("Datos incompletos", "Seleccioná el proveedor y la fecha de la compra.", "warning");
            return;
        }
        if (!lineas.length) {
            Swal.fire("Sin productos", "Agregá al menos un producto.", "warning");
            return;
        }
        if (lineas.some(function (l) { return Number(l.costo || 0) <= 0 || Number(l.cantidad || 0) <= 0; })) {
            Swal.fire("Línea incompleta", "Cada producto necesita cantidad y costo mayores a cero.", "warning");
            return;
        }
        const boton = document.getElementById("btnGuardarCompra");
        if (boton) boton.disabled = true;
        try {
            const formData = new FormData();
            formData.append("idproveedor", idproveedor);
            formData.append("numero_factura", document.getElementById("compraNumeroFactura")?.value || "");
            formData.append("fecha", fecha);
            formData.append("observaciones", document.getElementById("compraObservaciones")?.value || "");
            formData.append("modo_iva", document.getElementById("compraModoIva")?.value || "incluido");
            formData.append("request_id", (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
            formData.append("items_json", JSON.stringify(lineas.map(function (l) {
                return { idproducto: l.idproducto, cantidad: Number(l.cantidad), costo_unitario: Number(l.costo), actualiza_costo: l.actualiza ? 1 : 0 };
            })));
            const respuesta = await fetch("/inventario/compras/crear", { method: "POST", body: formData });
            const json = await respuesta.json();
            if (!respuesta.ok || !json.estado) throw new Error(json.error || "No se pudo registrar la compra.");
            $("#compraModal").modal("hide");
            await cargarCompras(1, true);
            Swal.fire("Compra registrada", `Ingresaron ${json.data.unidades} unidad(es).`, "success");
        } catch (error) {
            Swal.fire("No se pudo registrar", error.message, "error");
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    async function verDetalle(id) {
        const contenido = document.getElementById("compraDetalleContenido");
        if (!contenido) return;
        contenido.innerHTML = '<div class="compras-cargando"><span class="spinner-border spinner-border-sm"></span> Cargando…</div>';
        $("#compraDetalleModal").modal("show");
        try {
            const formData = new FormData();
            formData.append("id", id);
            const respuesta = await fetch("/inventario/compras/detalle", { method: "POST", body: formData });
            if (!respuesta.ok) throw new Error("No se pudo cargar el detalle.");
            contenido.innerHTML = await respuesta.text();
        } catch (error) {
            contenido.innerHTML = '<div class="compras-vacio">No se pudo cargar el detalle.</div>';
        }
    }

    function aplicarPreset(boton) {
        const hoy = fechaCR();
        const [anio, mes] = hoy.split("-").map(Number);
        const desplazamiento = Number(boton.dataset.mes || 0);
        const fecha = new Date(anio, mes - 1 + desplazamiento, 1);
        const y = fecha.getFullYear();
        const m = fecha.getMonth() + 1;
        document.getElementById("compraFechaInicio").value = `${y}-${String(m).padStart(2, "0")}-01`;
        document.getElementById("compraFechaFin").value = `${y}-${String(m).padStart(2, "0")}-${new Date(y, m, 0).getDate()}`;
        cargarCompras(1, true);
    }

    $(document).on("click", "#btnNuevoProveedor", function () {
        ["proveedorNombre", "proveedorCedula", "proveedorTelefono", "proveedorEmail"].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = "";
        });
        $("#proveedorModal").modal("show");
    });

    async function guardarProveedor() {
        const nombre = document.getElementById("proveedorNombre")?.value.trim() || "";
        if (!nombre) {
            Swal.fire("Proveedor", "Ingresá el nombre del proveedor.", "warning");
            return;
        }
        const boton = document.getElementById("btnGuardarProveedor");
        if (boton) boton.disabled = true;
        try {
            const formData = new FormData();
            formData.append("nombre", nombre);
            formData.append("cedula", document.getElementById("proveedorCedula")?.value || "");
            formData.append("telefono", document.getElementById("proveedorTelefono")?.value || "");
            formData.append("email", document.getElementById("proveedorEmail")?.value || "");
            const respuesta = await fetch("/inventario/compras/crearProveedor", { method: "POST", body: formData });
            const json = await respuesta.json();
            if (!respuesta.ok || !json.estado) throw new Error(json.error || "No se pudo guardar el proveedor.");
            const select = document.getElementById("compraProveedorId");
            if (select) {
                const option = document.createElement("option");
                option.value = json.data.idproveedor;
                option.textContent = json.data.nombre;
                select.appendChild(option);
                select.value = json.data.idproveedor;
            }
            $("#proveedorModal").modal("hide");
            Swal.fire("Proveedor guardado", json.data.nombre, "success");
        } catch (error) {
            Swal.fire("Proveedor", error.message, "error");
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    $(document).on("click", "#btnGuardarProveedor", guardarProveedor);

    $(document).on("click", "#btnEntradaCompra", function (e) {
        e.preventDefault();
        loadPage(null, "/inventario/compras");
    });
    $(document).on("click", "#btnNuevaCompra", function () {
        limpiarCompra();
        $("#compraModal").modal("show");
    });
    $(document).on("change", "#compraLineas", function (e) {
        const objetivo = e.target;
        const index = Number(objetivo.dataset.index);
        if (!lineas[index]) return;
        if (objetivo.classList.contains("compra-cantidad")) lineas[index].cantidad = Math.max(1, Number(objetivo.value || 1));
        if (objetivo.classList.contains("compra-costo")) lineas[index].costo = Math.max(0, Number(objetivo.value || 0));
        if (objetivo.classList.contains("compra-actualiza")) lineas[index].actualiza = objetivo.checked;
        renderLineas();
    });
    $(document).on("input", "#compraLineas input", function (e) {
        const index = Number(e.target.dataset.index);
        if (!lineas[index]) return;
        if (e.target.classList.contains("compra-cantidad")) lineas[index].cantidad = Math.max(1, Number(e.target.value || 1));
        if (e.target.classList.contains("compra-costo")) lineas[index].costo = Math.max(0, Number(e.target.value || 0));
        actualizarResumenCompra();
    });
    $(document).on("click", ".compra-quitar", function () {
        const index = Number(this.dataset.index);
        lineas.splice(index, 1);
        renderLineas();
    });
    $(document).on("click", "#btnBuscarProductoCompra", buscarProducto);
    $(document).on("keydown", "#compraBuscarProducto", function (e) { if (e.key === "Enter") { e.preventDefault(); buscarProducto(); } });
    $(document).on("click", ".compra-resultado-item", function () {
        const producto = productos[Number(this.dataset.index)];
        if (producto) {
            agregarProducto(producto);
            document.getElementById("compraResultados")?.classList.add("d-none");
            document.getElementById("compraBuscarProducto").value = "";
        }
    });
    $(document).on("change", "#compraModoIva", actualizarResumenCompra);
    $(document).on("click", "#btnGuardarCompra", guardarCompra);
    $(document).on("click", "#btnBuscarCompras", function () { cargarCompras(1, true); });
    $(document).on("keydown", "#compraBuscar", function (e) { if (e.key === "Enter") cargarCompras(1, true); });
    $(document).on("click", "#btnCargarMasCompras", function () { cargarCompras(paginaActual + 1, false); });
    $(document).on("click", ".compra-detalle-btn", function () { verDetalle(this.dataset.id); });
    $(document).on("click", ".compras-preset", function () { aplicarPreset(this); });
    $(document).on("click", "#btnLimpiarCompras", function () {
        const hoy = fechaCR();
        const [anio, mes] = hoy.split("-").map(Number);
        document.getElementById("compraFechaInicio").value = `${anio}-${String(mes).padStart(2, "0")}-01`;
        document.getElementById("compraFechaFin").value = `${anio}-${String(mes).padStart(2, "0")}-${new Date(anio, mes, 0).getDate()}`;
        document.getElementById("compraBuscar").value = "";
        cargarCompras(1, true);
    });

    if (document.getElementById("comprasResultado")) leerEstado();
    $(document).on("pagina:cargada", function () {
        if (document.getElementById("comprasResultado")) leerEstado();
    });
})();

    function cerrarResultadosCompra() {
        const contenedor = document.getElementById("compraResultados");
        if (contenedor) contenedor.classList.add("d-none");
    }

    // Cierra el desplegable al hacer clic fuera del buscador o al presionar Escape.
    $(document).on("click", function (e) {
        if ($(e.target).closest("#compraResultados, #compraBuscarProducto, #btnBuscarProductoCompra").length) return;
        cerrarResultadosCompra();
    });
    $(document).on("keydown", function (e) {
        if (e.key === "Escape" || e.key === "Esc") cerrarResultadosCompra();
    });
    $(document).on("input", "#compraBuscarProducto", function () {
        if (!this.value.trim()) cerrarResultadosCompra();
    });
    $(document).on("hidden.bs.modal", "#compraModal", function () {
        cerrarResultadosCompra();
    });
