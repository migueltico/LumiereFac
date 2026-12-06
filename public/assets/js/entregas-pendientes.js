/**
 * Panel rápido de entregas pendientes dentro de Facturación.
 */
(function () {
	$(function () {
		let cargando = false;
		let pagina = 1;

		async function cargar(nuevaPagina) {
			const destino = document.getElementById("entregasPendientesResultado");
			if (!destino || cargando) return;
			if (nuevaPagina !== undefined) pagina = Math.max(1, parseInt(nuevaPagina, 10) || 1);
			cargando = true;
			if (window.LumiereUI && window.LumiereUI.tableSkeleton) {
				destino.innerHTML = window.LumiereUI.tableSkeleton(5, 4);
			}
			const datos = new FormData();
			datos.append("busqueda", (document.getElementById("entregasPendientesBusqueda")?.value || "").trim());
			datos.append("page", String(pagina));
			try {
				const respuesta = await fetch("/facturacion/pendientes/panel", { method: "POST", body: datos });
				if (!respuesta.ok) throw new Error("No se pudieron cargar las entregas.");
				destino.innerHTML = await respuesta.text();
			} catch (error) {
				destino.innerHTML = '<div class="entrega-panel-vacio"><i class="bi bi-exclamation-circle"></i><strong>No se pudieron cargar</strong><span>' + (error.message || "Revisá la conexión.") + "</span></div>";
			} finally {
				cargando = false;
			}
		}

		$(document).on("show.bs.modal", "#entregasPendientesModal", function () {
			cargar(1);
		});

		$(document).on("submit", "#entregasPendientesBuscar", function (evento) {
			evento.preventDefault();
			cargar(1);
		});

		$(document).on("click", ".entregaPanelPagina", function () {
			if (this.disabled) return;
			cargar(this.dataset.page);
		});

		function abrirCobroEnvio(boton, cobrarTodo) {
			const fac = String(boton.dataset.fac || "").trim();
			if (!fac) return;
			const total = Number(boton.dataset.total || 0);
			const abonado = Number(boton.dataset.abonado || 0);
			const saldo = Number(boton.dataset.saldo || 0);
			const fmt = (n) => Number(n || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			const titulo = document.getElementById("facturaTitleAbono");
			if (titulo) titulo.textContent = (cobrarTodo ? "Cobrar envío · Factura #" : "Registrar abono · Factura #") + fac;
			const subtitulo = document.getElementById("abonoModalSubtitulo");
			if (subtitulo) subtitulo.textContent = cobrarTodo
				? "Registrá el cobro total del saldo pendiente y el método de pago."
				: "Registrá el monto del nuevo abono y el método de pago utilizado.";
			const nota = document.getElementById("abonoNotaPie");
			if (nota) nota.textContent = cobrarTodo
				? "Al registrar el cobro, el saldo del envío queda en cero."
				: "El abono se descuenta del saldo pendiente del apartado.";
			const botonRegistrar = document.getElementById("btnAbonarPrint");
			if (botonRegistrar) botonRegistrar.innerHTML = cobrarTodo
				? '<i class="bi bi-check2"></i> Registrar cobro'
				: '<i class="bi bi-check2"></i> Registrar abono';
			const input = document.getElementById("idfactura");
			if (input) input.value = fac;
			const resumen = document.getElementById("abonoSaldoData");
			if (resumen) {
				resumen.innerHTML = '<div class="abono-resumen-item"><span>Total factura</span><strong class="money-value">₡' + fmt(total) + '</strong></div><div class="abono-resumen-item"><span>Total abonado</span><strong class="money-value">₡' + fmt(abonado) + '</strong></div><div class="abono-resumen-item saldo"><span>Saldo pendiente</span><strong class="money-value">₡' + fmt(saldo) + '</strong></div>';
			}
			$(".abonoMontosModal").val("0.00");
			if (cobrarTodo) {
				const efectivo = document.getElementById("efectivoMontoAbono");
				if (efectivo) efectivo.value = Number(saldo).toFixed(2);
			}
			$("#apartados_abonar").modal("show");
			if (typeof getProductFacAbono === "function") getProductFacAbono(fac);
		}

		$(document).on("click", ".abonarEnvioPendiente", function () {
			abrirCobroEnvio(this, false);
		});
		$(document).on("click", ".cobrarEnvioPendiente", function () {
			abrirCobroEnvio(this, true);
		});

		$(document).on("click", ".marcarEnvioRealizado", function () {
			const fac = String(this.dataset.fac || "").trim();
			if (!fac) return;
			const boton = this;
			Swal.fire({
				title: "¿Marcar envío como realizado?",
				text: "La factura #" + fac + " saldrá de la lista de entregas pendientes. Si quedaba saldo por cobrar, la factura seguirá en pendientes.",
				icon: "question",
				showCancelButton: true,
				confirmButtonText: "Sí, ya se envió",
				cancelButtonText: "Cancelar",
			}).then(async (resultado) => {
				if (!resultado.isConfirmed) return;
				boton.disabled = true;
				try {
					const datos = new FormData();
					datos.append("fac", fac);
					const respuesta = await fetch("/facturacion/pendientes/enviar", { method: "POST", body: datos });
					const data = await respuesta.json();
					if (!respuesta.ok || data.error) throw new Error(data.msg || "No se pudo registrar el envío.");
					await cargar();
					Swal.fire({ position: "top", title: "Envío registrado", text: "La factura #" + fac + " quedó marcada como enviada.", icon: "success", confirmButtonText: "OK", timer: 2200, timerProgressBar: true });
					if (!document.querySelector("#entregasPendientesResultado .entrega-panel-item") && pagina > 1) cargar(pagina - 1);
				} catch (error) {
					Swal.fire("No se pudo registrar", error.message || "Intentá nuevamente.", "error");
					boton.disabled = false;
				}
			});
		});

		$(document).on("click", ".marcarEntregaPendiente", function () {
			const fac = String(this.dataset.fac || "").trim();
			if (!fac) return;
			const boton = this;
			Swal.fire({
				title: "¿Marcar como entregada?",
				text: "La factura #" + fac + " saldrá de la lista de entregas pendientes.",
				icon: "question",
				showCancelButton: true,
				confirmButtonText: "Sí, entregar",
				cancelButtonText: "Cancelar",
			}).then(async (resultado) => {
				if (!resultado.isConfirmed) return;
				boton.disabled = true;
				try {
					const datos = new FormData();
					datos.append("fac", fac);
					const respuesta = await fetch("/facturacion/pendientes/entregar", { method: "POST", body: datos });
					const data = await respuesta.json();
					if (!respuesta.ok || data.error) throw new Error(data.msg || "No se pudo marcar la entrega.");
					Swal.fire({ position: "top", title: "Entrega registrada", text: "La factura #" + fac + " quedó marcada como entregada.", icon: "success", confirmButtonText: "OK", timer: 2300, timerProgressBar: true });
					cargar();
				} catch (error) {
					Swal.fire("No se pudo marcar", error.message || "Intentá nuevamente.", "error");
					boton.disabled = false;
				}
			});
		});
	});
})();
