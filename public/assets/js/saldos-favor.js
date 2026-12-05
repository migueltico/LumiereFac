/**
 * Sección Saldos a favor: búsqueda por cliente, estado y paginación.
 */
(function () {
	$(function () {
		const formulario = document.getElementById("saldosFavorForm");
		const resultado = document.getElementById("saldosFavorResultado");
		if (!formulario || !resultado) return;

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
			cargando = true;
			const boton = document.getElementById("saldosFavorBuscarBtn");
			const textoOriginal = boton ? boton.innerHTML : "";
			if (boton) {
				boton.disabled = true;
				boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Buscando…';
			}
			resultado.classList.add("saldos-favor-cargando");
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
				Swal.fire({
					title: "No se pudo cargar",
					text: error.message || "Revisá la conexión e intentá nuevamente.",
					icon: "error",
					confirmButtonText: "OK",
				});
			} finally {
				cargando = false;
				resultado.classList.remove("saldos-favor-cargando");
				if (boton) {
					boton.disabled = false;
					boton.innerHTML = textoOriginal;
				}
			}
		}

		formulario.addEventListener("submit", function (evento) {
			evento.preventDefault();
			cargar(1);
		});

		$("#saldosFavorResultado").on("click", ".pagina-btn", function () {
			const pagina = Number(this.dataset.page || 1);
			if (pagina > 0) cargar(pagina);
		});

		$("#saldosFavorEstado, #saldosFavorPorPagina").on("change", function () {
			cargar(1);
		});

		$("#saldosFavorLimpiar").on("click", function () {
			document.getElementById("saldosFavorBusqueda").value = "";
			document.getElementById("saldosFavorEstado").value = "todos";
			document.getElementById("saldosFavorPorPagina").value = "20";
			cargar(1);
		});
	});
})();
