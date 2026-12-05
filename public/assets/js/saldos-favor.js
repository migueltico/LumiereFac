(function () {
	$(function () {
		let cargando = false;

		function filtros(pagina) {
			const fd = new FormData();
			fd.append("busqueda", (document.getElementById("saldosFavorBusqueda")?.value || "").trim());
			fd.append("estado", document.getElementById("saldosFavorEstado")?.value || "todos");
			fd.append("porPagina", document.getElementById("saldosFavorPorPagina")?.value || "20");
			fd.append("page", String(pagina || 1));
			return fd;
		}

		async function cargar(pagina) {
			if (cargando) return;
			const resultado = document.getElementById("saldosFavorResultado");
			if (!resultado) return;
			cargando = true;
			const anterior = resultado.innerHTML;
			const boton = document.getElementById("saldosFavorBuscarBtn");
			const textoOriginal = boton ? boton.innerHTML : "";
			if (boton) {
				boton.disabled = true;
				boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Buscando…';
			}
			resultado.setAttribute("aria-busy", "true");
			resultado.innerHTML = window.LumiereUI && window.LumiereUI.tableSkeleton
				? window.LumiereUI.tableSkeleton(6, 7)
				: '<div class="loading"></div>';
			try {
				const respuesta = await fetch("/facturacion/saldos-favor/buscar", {
					method: "POST",
					body: filtros(pagina),
				});
				if (!respuesta.ok) throw new Error("No se pudo consultar los saldos.");
				resultado.innerHTML = await respuesta.text();
				const total = Number(respuesta.headers.get("X-Saldos-Total") || 0);
				resultado.dataset.total = String(total);
			} catch (error) {
				resultado.innerHTML = anterior;
				Swal.fire({
					title: "No se pudo cargar",
					text: error.message || "Revisá la conexión e intentá nuevamente.",
					icon: "error",
					confirmButtonText: "OK",
				});
			} finally {
				cargando = false;
				resultado.removeAttribute("aria-busy");
				if (boton) {
					boton.disabled = false;
					boton.innerHTML = textoOriginal;
				}
			}
		}

		$(document).on("submit", "#saldosFavorForm", function (evento) {
			evento.preventDefault();
			cargar(1);
		});

		$(document).on("click", "#saldosFavorResultado .pagina-btn", function () {
			const pagina = Number(this.dataset.page || 1);
			if (pagina > 0) cargar(pagina);
		});

		$(document).on("change", "#saldosFavorEstado, #saldosFavorPorPagina", function () {
			cargar(1);
		});

		$(document).on("click", "#saldosFavorLimpiar", function () {
			const busqueda = document.getElementById("saldosFavorBusqueda");
			const estado = document.getElementById("saldosFavorEstado");
			const porPagina = document.getElementById("saldosFavorPorPagina");
			if (busqueda) busqueda.value = "";
			if (estado) estado.value = "todos";
			if (porPagina) porPagina.value = "20";
			cargar(1);
		});
	});
})();
