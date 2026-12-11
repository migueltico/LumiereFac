/**
 * Filtros, paginación y recarga AJAX de las secciones de facturación:
 * pendientes, historial, apartados y reimpresión.
 * Se apoya en FiltroFecha (componente reutilizable) y en las tablas del legacy.
 */
(function () {
	const cargarParcial = async (url, datos, contenedor, onOk) => {
		const destino = typeof contenedor === "string" ? document.querySelector(contenedor) : contenedor;
		const anterior = destino ? destino.innerHTML : "";
		if (destino && window.LumiereUI && window.LumiereUI.showTableSkeleton) {
			window.LumiereUI.showTableSkeleton(destino, 6, 5);
		}
		try {
			const respuesta = await fetch(url, { method: "POST", body: datos });
			if (!respuesta.ok) throw new Error("No se pudo cargar la sección.");
			const html = await respuesta.text();
			if (destino) destino.innerHTML = html;
			if (typeof onOk === "function") onOk(respuesta);
			return respuesta;
		} catch (error) {
			if (destino && anterior) destino.innerHTML = anterior;
			throw error;
		}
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
	$("#bodyContent").on("change", "#pendientesPorPagina, #pendientesTipo, #pendientesEstado", function () {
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
	$("#bodyContent").on("click", ".irApartadosPendiente", function (evento) {
		evento.preventDefault();
		loadPage(null, "/facturacion/historial/apartados");
	});

	$("#bodyContent").on("click", ".abonarPendiente", function () {
		const boton = $(this);
		const fac = String(boton.data("fac") || "").trim();
		if (!fac) return;
		const total = Number(boton.data("total") || 0);
		const abonado = Number(boton.data("abonado") || 0);
		const saldo = Number(boton.data("saldo") || 0);
		const cliente = String(boton.data("cliente") || "");
		const inputCliente = document.getElementById("fac_cliente_input");
		if (inputCliente) {
			inputCliente.value = cliente;
			inputCliente.dataset.cliente = inputCliente.dataset.cliente || "";
		}
		const inputFactura = document.getElementById("idfactura");
		if (inputFactura) inputFactura.value = fac;
		const titulo = document.getElementById("facturaTitleAbono");
		if (titulo) titulo.textContent = "Factura#: " + fac;
		const resumen = document.getElementById("abonoSaldoData");
		if (resumen) {
			const fmt = (n) => Number(n || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			resumen.innerHTML = `<div class="abono-resumen-item"><span>Total factura</span><strong class="money-value">₡${fmt(total)}</strong></div><div class="abono-resumen-item"><span>Total abonado</span><strong class="money-value">₡${fmt(abonado)}</strong></div><div class="abono-resumen-item saldo"><span>Saldo pendiente</span><strong class="money-value">₡${fmt(saldo)}</strong></div>`;
		}
		$(".abonoMontosModal").val("0.00");
		$("#tarjetaAbono, #referenciaAbono, #referenciaSinpeAbono").val("");
		$("#apartados_abonar").modal("show");
		if (typeof getProductFacAbono === "function") getProductFacAbono(fac);
	});

	$("#bodyContent").on("click", ".irFacturarAbono", function () {
		const fac = String($(this).data("fac") || "");
		Swal.fire({
			title: "Necesitás una caja abierta",
			text: "Los abonos se registran dentro de una caja. Te llevamos a Facturación para que puedas abrir o usar tu caja y continuar.",
			icon: "info",
			showCancelButton: true,
			confirmButtonText: "Ir a Facturación",
			cancelButtonText: "Quedarme aquí",
		}).then((resultado) => {
			if (resultado.isConfirmed) loadPage(null, "/facturacion/facturar");
		});
	});

	$("#bodyContent").on("click", ".pending-tab", function () {
		const vista = String(this.dataset.vista || "activos");
		$(".pending-tab").removeClass("active").attr("aria-selected", "false");
		$(this).addClass("active").attr("aria-selected", "true");
		const input = document.getElementById("pendientesVistaInput");
		if (input) input.value = vista;
		const nota = document.getElementById("pendingInconclusoNote");
		if (nota) nota.classList.toggle("d-none", vista !== "inconclusos");
		cargarPendientes(1);
	});

	$("#bodyContent").on("click", ".reactivarPendiente", function () {
		const id = parseInt(this.dataset.id, 10) || 0;
		if (!id) return;
		Swal.fire({
			title: "¿Reactivar pendiente?",
			text: "Volverá a la cola activa para que pueda gestionarse.",
			icon: "question",
			showCancelButton: true,
			confirmButtonText: "Reactivar",
			cancelButtonText: "Cancelar",
		}).then((resultado) => {
			if (!resultado.isConfirmed) return;
			const datos = new FormData();
			datos.append("fac", String(id));
			fetch("/facturacion/pendientes/reactivar", { method: "POST", body: datos })
				.then((resp) => resp.json())
				.then((resp) => {
					if (!resp.error) {
						cargarPendientes(1);
						Swal.fire({ position: "top", title: "Pendiente reactivado", icon: "success", confirmButtonText: "OK", timer: 2200, timerProgressBar: true });
					} else {
						Swal.fire("No se pudo reactivar", resp.msg || "Intentá nuevamente.", "error");
					}
				})
				.catch(() => Swal.fire("Error", "No se pudo reactivar el pendiente.", "error"));
		});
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

	$("#bodyContent").on("click", ".copiar-factura", function (event) {
		event.preventDefault();
		event.stopPropagation();
		copiarNumeroFactura($(this).attr("data-factura") || $(this).closest(".factura-item").find(".factura-link").text());
	});

	// Marca que el cliente retiro el apartado: es la fecha desde la que corre
	// el plazo de devolucion.
	$("#bodyContent").on("click", ".marcarRetiroApartado", function (event) {
		event.preventDefault();
		event.stopPropagation();
		const boton = $(this);
		const fac = String(boton.attr("data-factura") || "").trim();
		if (!fac || typeof Swal === "undefined") return;
		Swal.fire({
			position: "top",
			title: "¿Registrar el retiro?",
			text: "El plazo de devolución del apartado #" + fac + " va a contar desde hoy.",
			icon: "question",
			showCancelButton: true,
			confirmButtonText: "Si, registrar",
			cancelButtonText: "Cancelar"
		}).then((respuesta) => {
			if (!respuesta.isConfirmed) return;
			const datos = new FormData();
			datos.append("idfactura", fac);
			botonCargando(boton[0], true);
			fetch("/facturacion/apartados/marcarRetiro", { method: "POST", body: datos })
				.then((r) => r.json())
				.then((resp) => {
					if (resp && resp.ok) {
						Swal.fire({
							position: "top",
							title: "Retiro registrado",
							text: resp.fecha_retiro ? "Retirado el " + resp.fecha_retiro : "",
							icon: "success",
							confirmButtonText: "OK"
						});
						cargarApartados(1);
					} else {
						Swal.fire({
							position: "top",
							title: "No se pudo registrar",
							text: (resp && resp.msg) || "Error desconocido",
							icon: "error",
							confirmButtonText: "OK"
						});
					}
				})
				.catch(() => {
					Swal.fire({
						position: "top",
						title: "Error de conexión",
						icon: "error",
						confirmButtonText: "OK"
					});
				})
				.finally(() => {
					botonCargando(boton[0], false);
				});
		});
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
