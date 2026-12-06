/**
 * Consulta de cuenta por cliente o factura desde Facturación.
 * Los resultados incluyen facturas, abonos, saldos y devoluciones.
 */
(function () {
	$(function () {
		let cargando = false;

		function resultados(html) {
			const destino = document.getElementById("consultaCuentaResultado");
			if (destino) destino.innerHTML = html;
		}

		async function consultar(datos) {
			if (cargando) return;
			const destino = document.getElementById("consultaCuentaResultado");
			if (!destino) return;
			cargando = true;
			const boton = document.getElementById("consultaCuentaBuscarBtn");
			const texto = boton ? boton.innerHTML : "";
			if (boton) {
				boton.disabled = true;
				boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Consultando…';
			}
			if (window.LumiereUI && window.LumiereUI.tableSkeleton) {
				destino.innerHTML = window.LumiereUI.tableSkeleton(5, 5);
			} else {
				destino.innerHTML = '<div class="loading"></div>';
			}
			try {
				const respuesta = await fetch("/facturacion/consulta-cuenta", { method: "POST", body: datos });
				if (!respuesta.ok) throw new Error("No se pudo consultar la cuenta.");
				resultados(await respuesta.text());
			} catch (error) {
				resultados('<div class="consulta-cuenta-error"><i class="bi bi-exclamation-circle"></i><strong>No se pudo consultar</strong><span>' + (error.message || "Revisá la conexión e intentá de nuevo.") + '</span></div>');
			} finally {
				cargando = false;
				if (boton) {
					boton.disabled = false;
					boton.innerHTML = texto;
				}
			}
		}

		$(document).on("submit", "#consultaCuentaForm", function (evento) {
			evento.preventDefault();
			const fd = new FormData();
			fd.append("tipo", document.getElementById("consultaCuentaTipo")?.value || "cliente");
			fd.append("busqueda", (document.getElementById("consultaCuentaBusqueda")?.value || "").trim());
			consultar(fd);
		});

		$(document).on("click", ".consulta-cuenta-cliente", function () {
			const fd = new FormData();
			fd.append("tipo", "cliente");
			fd.append("idcliente", String(this.dataset.id || ""));
			fd.append("busqueda", "");
			consultar(fd);
		});

		$(document).on("click", ".verCuentaPendiente", function () {
			const fac = String(this.dataset.fac || "").trim();
			if (!fac) return;
			const tipo = document.getElementById("consultaCuentaTipo");
			const busqueda = document.getElementById("consultaCuentaBusqueda");
			if (tipo) tipo.value = "factura";
			if (busqueda) busqueda.value = fac;
			$("#consultaCuentaModal").modal("show");
			$("#consultaCuentaForm").trigger("submit");
		});

		$(document).on("keydown", "#consultaCuentaBusqueda", function (evento) {
			if (evento.key === "Enter") {
				evento.preventDefault();
				$("#consultaCuentaForm").trigger("submit");
			}
		});
	});
})();
