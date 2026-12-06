/**
 * Borrador de factura + stock rápido.
 *
 * - Mantiene la factura en proceso en sessionStorage/localStorage mientras el
 *   cajero cambia de sección.
 * - Al volver a Facturar, reconstruye las líneas desde el servidor para que
 *   cantidades, precios y stock vuelvan a quedar vigentes.
 * - Si el usuario tiene permiso stock_agregar, permite agregar stock desde un
 *   modal sin salir de la facturación.
 */
(function () {
	const KEY = "lumiere:factura-borrador:v1";
	let restaurando = false;
	function claveBorrador() {
		const vendedor = document.getElementById("InputVendedorFact");
		const id = vendedor ? String(vendedor.dataset.vendedor || "") : "";
		return KEY + ":" + (id || "anon");
	}
	let restaurandoPagina = false;
	let dejarPasar = false;
	let tGuardar = null;

	function rutaActual() {
		return String(window.location.hash || "").replace(/^#/, "").split("?")[0];
	}

	function enFacturacion() {
		// La tabla es la fuente confiable: durante el cambio de hash la URL ya
		// apunta a la sección nueva, pero el contenido actual sigue siendo Facturar.
		return !!document.getElementById("appendItemRowProduct");
	}

	function filas() {
		return $("#appendItemRowProduct tr.productRowFac");
	}

	function leerBorrador() {
		try {
			const valor = localStorage.getItem(claveBorrador());
			if (!valor) return null;
			const borrador = JSON.parse(valor);
			if (!borrador || !Array.isArray(borrador.items)) return null;
			return borrador;
		} catch (error) {
			return null;
		}
	}

	function guardarBorrador() {
		if (restaurando || !enFacturacion()) return;
		const items = [];
		filas().each(function () {
			const fila = $(this);
			const celdas = fila.children();
			const codigo = String(celdas.eq(0).data("codigo") || "").trim();
			const id = String(celdas.eq(0).data("id") || "").trim();
			if (!codigo) return;
			items.push({
				codigo: codigo,
				id: id,
				cantidad: parseInt(fila.find(".cantInputFact").val(), 10) || 1,
			});
		});
		const clienteInput = document.getElementById("fac_cliente_input");
		const tipoActivo = document.querySelector("#group_type_fac .tipo-opcion.active");
		const envioInput = document.getElementById("precioEnvio");
		const envio = {
			persona: document.getElementById("envioPersona")?.value || "",
			telefono: document.getElementById("envioTelefono")?.value || "",
			direccion: document.getElementById("envioDireccion")?.value || "",
			referencia: document.getElementById("envioReferencia")?.value || "",
			notas: document.getElementById("envioNotas")?.value || "",
			costo: document.getElementById("envioCosto")?.value || "",
		};
		const borrador = {
			items: items,
			cliente: clienteInput ? {
				id: String(clienteInput.dataset.cliente || ""),
				nombre: String(clienteInput.value || ""),
			} : null,
			tipo: tipoActivo ? String(tipoActivo.dataset.tipo || "1") : "1",
			montoEnvio: envioInput ? String(envioInput.value || "") : "",
			envio: envio,
			guardadoEl: Date.now(),
		};
		if (!items.length && !borrador.cliente?.id) {
			localStorage.removeItem(claveBorrador());
			return;
		}
		try {
			localStorage.setItem(claveBorrador(), JSON.stringify(borrador));
		} catch (error) {}
	}

	function limpiarBorrador() {
		try {
			localStorage.removeItem(claveBorrador());
		} catch (error) {}
	}
	window.facBorradorLimpiar = limpiarBorrador;

	function programarGuardado() {
		if (restaurando) return;
		clearTimeout(tGuardar);
		tGuardar = setTimeout(guardarBorrador, 120);
	}

	function normalizarDestino(link, evento) {
		let url = link;
		if (url === null || typeof url === "undefined") {
			const objetivo = evento && (evento.currentTarget || evento.target);
			const item = objetivo ? $(objetivo).closest("[data-linkto]") : null;
			url = item && item.length ? item.data("linkto") : null;
		}
		if (!url) return "";
		url = String(url).replace(/^#/, "").split("?")[0];
		if (url.charAt(0) !== "/") url = "/" + url;
		return url.replace(/\/+/g, "/").replace(/\/$/, "");
	}

	function abrirStock(producto) {
		const modal = $("#facStockModal");
		if (!modal.length || !producto || !producto.id) return false;
		$("#facStockProductoId").val(producto.id);
		$("#facStockProductoNombre").text((producto.codigo || "") + (producto.descripcion ? " - " + producto.descripcion : ""));
		$("#facStockActual").text(Number(producto.stock || 0));
		$("#facStockCantidad").val(1);
		$("#facStockError").addClass("d-none").text("");
		modal.modal("show");
		return true;
	}
	window.facStockAbrirModal = abrirStock;

	async function guardarStock() {
		const id = Number($("#facStockProductoId").val() || 0);
		const cantidad = parseInt($("#facStockCantidad").val(), 10);
		const error = $("#facStockError");
		if (!id || !Number.isFinite(cantidad) || cantidad <= 0) {
			error.removeClass("d-none").text("Ingresá una cantidad mayor a cero.");
			return;
		}
		const boton = $("#facStockGuardar");
		boton.prop("disabled", true).text("Agregando…");
		try {
			const fd = new FormData();
			fd.append("id", id);
			fd.append("stock", cantidad);
			const respuesta = await fetch("/inventario/updateStock", { method: "POST", body: fd });
			const data = await respuesta.json();
			if (!data || data.error !== "00000") {
				throw new Error(data && data.msg ? data.msg : "No se pudo actualizar el stock.");
			}
			const nuevoStock = data.newStock !== undefined ? data.newStock : Number($("#facStockActual").text()) + cantidad;
			filas().each(function () {
				const fila = $(this);
				if (String(fila.children().eq(0).data("id")) === String(id)) {
					fila.children().eq(5).text(nuevoStock);
				}
			});
			$("#facStockModal").modal("hide");
			programarGuardado();
			Swal.fire({
				position: "top",
				title: "Stock actualizado",
				text: "Stock actual: " + nuevoStock + ". Ya podés continuar con la factura.",
				icon: "success",
				confirmButtonText: "OK",
			});
		} catch (e) {
			error.removeClass("d-none").text(e.message || "No se pudo actualizar el stock.");
		} finally {
			boton.prop("disabled", false).html('<i class="bi bi-plus-circle"></i> Agregar stock');
		}
	}

	function aplicarTipo(tipo) {
		const boton = document.querySelector('#group_type_fac .tipo-opcion[data-tipo="' + tipo + '"]');
		if (!boton) return;
		$("#group_type_fac .tipo-opcion").removeClass("active").attr("aria-pressed", "false");
		$(boton).addClass("active").attr("aria-pressed", "true");
	}

	function sincronizarPanelesTipo(tipo) {
		const esEnvio = String(tipo) === "2";
		const esApartado = String(tipo) === "3";
		const envioWrapper = document.getElementById("precioEnvioWrapper");
		const apartadoWrapper = document.getElementById("apartadosWrapper");
		const abonoWrapper = document.getElementById("ckAbonoSwWrapper");
		if (envioWrapper) envioWrapper.style.display = esEnvio ? "block" : "none";
		if (apartadoWrapper) apartadoWrapper.style.display = esApartado ? "flex" : "none";
		if (abonoWrapper) abonoWrapper.style.display = "none";
		if (typeof window.renderEnvioResumen === "function" && esEnvio) {
			window.renderEnvioResumen();
		}
	}

	async function restaurarBorrador() {
		if (restaurandoPagina || !enFacturacion()) return;
		if (!filas().length && !document.getElementById("fac_cliente_input")) return;
		const borrador = leerBorrador();
		if (!borrador || !borrador.items.length) {
			restaurandoPagina = true;
			return;
		}
		restaurandoPagina = true;
		restaurando = true;
		const faltantes = [];
		let recuperados = 0;
		try {
			for (const item of borrador.items) {
				const scan = document.getElementById("ScanCode");
				if (!scan || !item.codigo) continue;
				scan.value = item.codigo;
				await window.getProductFact();
				const fila = filas().filter(function () {
					return String($(this).children().eq(0).data("codigo")) === String(item.codigo);
				}).last();
				if (!fila.length) {
					faltantes.push(item.codigo);
					continue;
				}
				const cantidad = Math.max(1, parseInt(item.cantidad, 10) || 1);
				const input = fila.find(".cantInputFact");
				if (input.length) input.val(cantidad);
				RefreshCalcTotalRowPrice(fila.children(), 0);
				recuperados++;
			}
			if (borrador.cliente && document.getElementById("fac_cliente_input")) {
				const cliente = document.getElementById("fac_cliente_input");
				cliente.value = borrador.cliente.nombre || "";
				cliente.dataset.cliente = borrador.cliente.id || "";
			}
			aplicarTipo(borrador.tipo || "1");
			sincronizarPanelesTipo(borrador.tipo || "1");
			if (borrador.montoEnvio && document.getElementById("precioEnvio")) {
				document.getElementById("precioEnvio").value = borrador.montoEnvio;
			}
			if (borrador.envio) {
				const mapa = {
					envioPersona: "persona",
					envioTelefono: "telefono",
					envioDireccion: "direccion",
					envioReferencia: "referencia",
					envioNotas: "notas",
					envioCosto: "costo",
				};
				Object.keys(mapa).forEach(function (id) {
					const el = document.getElementById(id);
					if (el) el.value = borrador.envio[mapa[id]] || "";
				});
				if (typeof window.renderEnvioResumen === "function") window.renderEnvioResumen();
			}
			getSubTotalAndTotal();
			guardarBorrador();
			if (faltantes.length) {
				Swal.fire({
					title: "Algunos productos no se recuperaron",
					html: "No se pudieron volver a cargar: <strong>" + faltantes.map(function (c) { return $("<div>").text(c).html(); }).join(", ") + "</strong>.<br>Puede que ya no existan o no tengan stock.",
					icon: "warning",
					confirmButtonText: "Entendido",
				});
			}
		} finally {
			restaurando = false;
		}
	}

	function instalarGuardiaNavegacion() {
		if (typeof window.loadPage !== "function" || window.loadPage.__facDraftWrap) return;
		const original = window.loadPage;
		const envuelto = function (e, link, opciones) {
			const destino = normalizarDestino(link, e);
			if (!dejarPasar && enFacturacion() && filas().length && destino && destino.indexOf("/facturacion/facturar") !== 0) {
				if (e && typeof e.preventDefault === "function") e.preventDefault();
				guardarBorrador();
				Swal.fire({
					title: "Vas a salir de Facturación",
					html: "Tenés una factura en proceso.<br><br>Podés mantenerla guardada para continuarla después, o descartarla y empezar de cero.",
					icon: "question",
					showCancelButton: true,
					showDenyButton: true,
					confirmButtonText: "Mantener y salir",
					denyButtonText: "Descartar y salir",
					cancelButtonText: "Seguir facturando",
					reverseButtons: true,
				}).then(function (resultado) {
					if (resultado.isDismissed) return;
					dejarPasar = true;
					if (resultado.isDenied) {
						limpiarBorrador();
						localStorage.removeItem("saldo");
						localStorage.removeItem("ofertas");
						localStorage.setItem("fac_active_btn", 0);
					} else {
						guardarBorrador();
					}
					original.call(window, e, link, opciones);
					setTimeout(function () { dejarPasar = false; }, 1200);
				});
				return;
			}
			return original.apply(window, arguments);
		};
		envuelto.__facDraftWrap = true;
		window.loadPage = envuelto;
	}

	$(document).on("click", "#btnNuevaFactura", function () {
		const hayFactura = filas().length > 0;
		if (!hayFactura) {
			resetFactScreen();
			return;
		}
		Swal.fire({
			title: "¿Empezar una factura nueva?",
			html: "Hay una factura en proceso.<br><br>Si empezás una nueva, se descarta lo que está cargado en esta pantalla.",
			icon: "warning",
			showCancelButton: true,
			confirmButtonText: "Descartar y empezar nueva",
			cancelButtonText: "Seguir con esta factura",
			reverseButtons: true,
		}).then(function (resultado) {
			if (!resultado.isConfirmed) return;
			limpiarBorrador();
			resetFactScreen();
		});
	});

	$(function () {
		setTimeout(instalarGuardiaNavegacion, 0);
		// El borrador vive en localStorage. Al refrescar no hay que mostrar el
		// diálogo nativo de "¿volver a cargar?": se guarda y se recupera solo.
		window.addEventListener("beforeunload", function () {
			if (enFacturacion() && filas().length) guardarBorrador();
		});
		window.addEventListener("pagehide", function () {
			if (enFacturacion() && filas().length) guardarBorrador();
		});
		document.addEventListener("pagina:cargada", function (evento) {
			const url = String(evento && evento.detail && evento.detail.url || "");
			if (url.indexOf("/facturacion/facturar") === 0) {
				restaurandoPagina = false;
				setTimeout(restaurarBorrador, 120);
			} else {
				programarGuardado();
			}
		});
		$(document).on("input change", "#bodyContent input, #bodyContent select", programarGuardado);
		$(document).on("click", "#appendItemRowProduct .removeItemProductBtn, #group_type_fac .tipo-opcion, .codeToAddInputSearchClientCard", programarGuardado);
		$(document).on("click", "#facStockGuardar", guardarStock);
	});
})();
