/**
 * Filtros, paginación y recarga AJAX de las secciones de facturación:
 * pendientes, historial, apartados y reimpresión.
 * Se apoya en FiltroFecha (componente reutilizable) y en las tablas del legacy.
 */
(function () {
	const cargarParcial = async (url, datos, contenedor, onOk) => {
		const respuesta = await fetch(url, { method: "POST", body: datos });
		if (!respuesta.ok) throw new Error("No se pudo cargar la sección.");
		const html = await respuesta.text();
		const destino = typeof contenedor === "string" ? document.querySelector(contenedor) : contenedor;
		if (destino) destino.innerHTML = html;
		if (typeof onOk === "function") onOk(respuesta);
		return respuesta;
	};

	const valor = (id) => {
		const el = document.getElementById(id);
		return el ? el.value : "";
	};

	const botonCargando = (boton, activo, texto) => {
		if (!boton) return;
		if (activo) {
			boton.dataset.textoOriginal = boton.innerHTML;
			boton.disabled = true;
			boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + (texto || "Cargando");
		} else {
			boton.disabled = false;
			boton.innerHTML = boton.dataset.textoOriginal || "Buscar";
		}
	};

	/* ---------------------------- Pendientes ---------------------------- */
	const cargarPendientes = async (pagina = 1) => {
		const form = document.getElementById("pendientesFiltros");
		if (!form) return;
		const boton = form.querySelector('button[type="submit"]');
		botonCargando(boton, true);
		try {
			const datos = new FormData(form);
			datos.append("page", String(pagina));
			await cargarParcial("/facturacion/pendientes/tabla", datos, "#pendientesTablaWrap", (respuesta) => {
				const total = Number(respuesta.headers.get("X-Pendientes-Total") || 0);
				const totalEl = document.getElementById("pendientesTotal");
				const resumen = document.getElementById("pendientesResumen");
				if (totalEl) totalEl.textContent = `${total} pendientes`;
				if (resumen) resumen.textContent = `${total} factura(s) pendiente(s)`;
			});
		} finally {
			botonCargando(boton, false);
		}
	};

	$("#bodyContent").on("submit", "#pendientesFiltros", function (evento) {
		evento.preventDefault();
		cargarPendientes(1);
	});
	$("#bodyContent").on("change", "#pendientesPorPagina, #pendientesTipo", function () {
		cargarPendientes(1);
	});
	$("#bodyContent").on("click", "#pendientesLimpiar", function () {
		const form = document.getElementById("pendientesFiltros");
		if (form) form.reset();
		cargarPendientes(1);
	});
	$("#bodyContent").on("click", "#pendientesTablaWrap .pagina-btn", function () {
		cargarPendientes(parseInt(this.dataset.page, 10) || 1);
	});

	// Búsqueda local inmediata en la página visible. Al borrar el término se
	// restauran las filas; el botón Filtrar sigue haciendo la búsqueda servidor.
	$("#bodyContent").on("input keyup", "#pendientesBuscar", function () {
		if (!window.filtrarTablaPorTexto) return;
		const resultado = window.filtrarTablaPorTexto("#pendientesTabla", this.value);
		const totalEl = document.getElementById("pendientesTotal");
		const total = totalEl ? parseInt(totalEl.textContent, 10) || 0 : 0;
		const resumen = document.getElementById("pendientesResumen");
		if (resumen) {
			resumen.textContent = this.value.trim() !== ""
				? `${resultado.visibles} de ${total} factura(s) en esta página`
				: `${total} factura(s) pendiente(s)`;
		}
	});

	/* ----------------------------- Historial ---------------------------- */
	let historialFecha = null;

	const rangoHistorial = () => {
		if (historialFecha && typeof historialFecha.getRange === "function") {
			return historialFecha.getRange();
		}
		const root = document.getElementById("historialFiltroFecha");
		return root ? { start: root.dataset.start, end: root.dataset.end } : null;
	};

	const inicializarFechaHistorial = () => {
		const root = document.getElementById("historialFiltroFecha");
		if (!root || typeof window.FiltroFecha !== "function") return;
		if (historialFecha && historialFecha.root === root) return;
		historialFecha = new window.FiltroFecha({
			root: root,
			start: root.dataset.start || "",
			end: root.dataset.end || "",
			onApply: () => cargarHistorial(1),
		});
	};

	const cargarHistorial = async (pagina = 1) => {
		const rango = rangoHistorial();
		if (!rango || !rango.start || !rango.end) return;
		const boton = document.getElementById("buscarFacturasHistorial");
		botonCargando(boton, true);
		try {
			const datos = new FormData();
			datos.append("start", rango.start);
			datos.append("end", rango.end);
			datos.append("busqueda", valor("historialBuscar"));
			datos.append("tipo", valor("historialTipo") || "0");
			datos.append("porPagina", valor("historialPorPagina") || "20");
			datos.append("page", String(pagina));
			await cargarParcial("/facturacion/historial/historialdiariocontent", datos, "#historialDiarioContent", (respuesta) => {
				const total = Number(respuesta.headers.get("X-Historial-Total") || 0);
				const totalEl = document.getElementById("historialTotal");
				const resumen = document.getElementById("historialResumen");
				if (totalEl) totalEl.textContent = `${total} facturas`;
				if (resumen) resumen.textContent = `${total} factura(s) en el período`;
			});
		} finally {
			botonCargando(boton, false);
		}
	};

	$("#bodyContent").on("submit", "#historialFiltros", function (evento) {
		evento.preventDefault();
		cargarHistorial(1);
	});
	$("#bodyContent").on("change", "#historialPorPagina, #historialTipo", function () {
		cargarHistorial(1);
	});
	$("#bodyContent").on("click", "#historialLimpiar", function () {
		const form = document.getElementById("historialFiltros");
		if (form) {
			form.reset();
		}
		if (historialFecha && typeof historialFecha.reset === "function") {
			historialFecha.reset();
		}
		cargarHistorial(1);
	});
	$("#bodyContent").on("click", "#historialDiarioContent .pagina-btn", function () {
		cargarHistorial(parseInt(this.dataset.page, 10) || 1);
	});

	/* ----------------------------- Apartados ---------------------------- */
	const cargarApartados = async (pagina = 1) => {
		const form = document.getElementById("apartadosFiltros");
		if (!form) return;
		const boton = form.querySelector('button[type="submit"]');
		botonCargando(boton, true);
		try {
			const datos = new FormData(form);
			datos.append("page", String(pagina));
			await cargarParcial("/facturacion/historial/apartados/tabla", datos, "#apartadosTablaWrap", (respuesta) => {
				const total = Number(respuesta.headers.get("X-Apartados-Total") || 0);
				const totalEl = document.getElementById("apartadosTotal");
				const resumen = document.getElementById("apartadosResumen");
				if (totalEl) totalEl.textContent = `${total} apartados`;
				if (resumen) resumen.textContent = `${total} apartado(s)`;
			});
		} finally {
			botonCargando(boton, false);
		}
	};

	$("#bodyContent").on("submit", "#apartadosFiltros", function (evento) {
		evento.preventDefault();
		cargarApartados(1);
	});
	$("#bodyContent").on("change", "#apartadosEstado, #apartadosPorPagina", function () {
		cargarApartados(1);
	});
	$("#bodyContent").on("click", "#apartadosLimpiar", function () {
		const form = document.getElementById("apartadosFiltros");
		if (form) form.reset();
		cargarApartados(1);
	});
	$("#bodyContent").on("click", "#apartadosTablaWrap .pagina-btn", function () {
		cargarApartados(parseInt(this.dataset.page, 10) || 1);
	});

	/* ---------------------------- Reimpresión ---------------------------- */
	const cargarReimpresion = async (pagina = 1) => {
		const form = document.getElementById("reprintFiltros");
		if (!form) return;
		const boton = form.querySelector('button[type="submit"]');
		botonCargando(boton, true);
		try {
			const datos = new FormData(form);
			datos.append("page", String(pagina));
			await cargarParcial("/facturacion/getlast/prints", datos, "#reprintLista", (respuesta) => {
				const total = Number(respuesta.headers.get("X-Reprint-Total") || 0);
				const totalEl = document.getElementById("reprintTotal");
				const resumen = document.getElementById("reprintResumen");
				if (totalEl) totalEl.textContent = `${total} facturas`;
				if (resumen) resumen.textContent = `${total} factura(s) reimprimible(s)`;
			});
		} finally {
			botonCargando(boton, false);
		}
	};

	$("#bodyContent").on("submit", "#reprintFiltros", function (evento) {
		evento.preventDefault();
		cargarReimpresion(1);
	});
	$("#bodyContent").on("change", "#reprintPorPagina", function () {
		cargarReimpresion(1);
	});
	$("#bodyContent").on("click", "#reprintLimpiar", function () {
		const form = document.getElementById("reprintFiltros");
		if (form) form.reset();
		cargarReimpresion(1);
	});
	$("#bodyContent").on("click", "#reprintLista .pagina-btn", function () {
		cargarReimpresion(parseInt(this.dataset.page, 10) || 1);
	});

	// Paginación del listado de reimpresión cuando se abre desde el modal.
	$("#bodyContent").on("click", "#contentSearchRePrintFac .pagina-btn", function () {
		const pagina = parseInt(this.dataset.page, 10) || 1;
		const datos = new FormData();
		datos.append("page", String(pagina));
		cargarParcial("/facturacion/getlast/prints", datos, "#contentSearchRePrintFac").catch(() => {
			Swal.fire("Reimpresión", "No se pudo cargar la página del listado.", "error");
		});
	});

	const copiarNumeroFactura = async (numero) => {
		const texto = String(numero || "").replace(/^#/, "").trim();
		if (!texto) return;
		try {
			if (navigator.clipboard && window.isSecureContext) {
				await navigator.clipboard.writeText(texto);
			} else {
				const area = document.createElement("textarea");
				area.value = texto;
				area.style.position = "fixed";
				area.style.opacity = "0";
				document.body.appendChild(area);
				area.select();
				document.execCommand("copy");
				area.remove();
			}
			Swal.fire({
				position: "top",
				title: "Número copiado",
				text: `Factura #${texto}`,
				icon: "success",
				confirmButtonText: "OK",
				timer: 1600,
				timerProgressBar: true,
			});
		} catch (error) {
			Swal.fire("No se pudo copiar", "Copiá el número manualmente.", "warning");
		}
	};

	const abrirDetalleFactura = (item, numero) => {
		const detalle = item.find(".factura-detalle-original .card-body").first();
		const contenido = detalle.length ? detalle.html() : item.find(".card-body").first().html();
		$("#detalleFacturaNumero").text(`#${numero}`);
		$("#detalleFacturaContenido").html(contenido || '<div class="sec-empty">No hay detalle disponible.</div>');
		$("#copiarFacturaDetalle").attr("data-factura", numero);
		$("#modalDetalleFactura").modal("show");
	};

	$("#bodyContent").on("click", ".verDetalleFactura, .factura-link", function (event) {
		event.preventDefault();
		event.stopPropagation();
		const item = $(this).closest(".factura-item");
		const numero = $(this).hasClass("factura-link")
			? $(this).text().replace(/^#/, "").trim()
			: item.find(".factura-link").first().text().replace(/^#/, "").trim();
		if (item.length) abrirDetalleFactura(item, numero);
	});

	$("#bodyContent").on("click", ".marcarProcesadaBtn", async function () {
		const button = this;
		const fac = button.dataset.fac || "";
		if (!fac) return;
		const marcada = button.dataset.procesada === "1";
		const accion = marcada ? "desmarcar" : "marcar";
		const textoOriginal = button.innerHTML;
		button.disabled = true;
		button.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando…';
		try {
			const token = document.querySelector('meta[name="csrf-token"]')?.content || "";
			const respuesta = await fetch("/facturacion/historial/marcarProcesada", {
				method: "POST",
				headers: { "Content-Type": "application/x-www-form-urlencoded", "X-CSRF-Token": token },
				body: new URLSearchParams({ fac: fac, accion: accion }).toString(),
			});
			const json = await respuesta.json();
			if (!respuesta.ok || json.error !== "00000") throw new Error(json.msg || "No se pudo cambiar el estado de la factura.");
			const procesada = Number(json.procesada) === 1;
			button.dataset.procesada = procesada ? "1" : "0";
			button.classList.toggle("btn-success", procesada);
			button.classList.toggle("btn-outline-success", !procesada);
			button.disabled = false;
			button.innerHTML = procesada ? '<i class="bi bi-check2-circle"></i> Procesada' : '<i class="bi bi-check2-circle"></i> Marcar procesada';
			button.title = procesada ? "Quitar marca de procesada" : "Marcar esta factura como procesada";
			const item = $(button).closest(".factura-item");
			const info = item.find(".factura-procesada-info").first();
			if (procesada) {
				info.show().find(".factura-procesada-fecha").text(json.procesada_fecha || "");
			} else {
				info.hide().find(".factura-procesada-fecha").text("");
			}
			if ($("#modalDetalleFactura").hasClass("show") && $("#detalleFacturaNumero").text().trim() === "#" + fac) {
				const contenido = item.find(".factura-detalle-original .card-body").first().html();
				if (contenido) $("#detalleFacturaContenido").html(contenido);
			}
		} catch (error) {
			button.disabled = false;
			button.innerHTML = textoOriginal;
			Swal.fire("No se pudo cambiar", error.message, "error");
		}
	});

	$("#bodyContent").on("click", ".copiar-factura", function (event) {
		event.preventDefault();
		event.stopPropagation();
		copiarNumeroFactura($(this).attr("data-factura") || $(this).closest(".factura-item").find(".factura-link").text());
	});

	$("#bodyContent").on("click", "#copiarFacturaDetalle", function () {
		copiarNumeroFactura($(this).attr("data-factura"));
	});

	const iniciarSecciones = () => {
		inicializarFechaHistorial();
	};
	document.addEventListener("pagina:cargada", iniciarSecciones);
	$(document).ready(iniciarSecciones);
})();
