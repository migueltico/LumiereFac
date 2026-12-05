/**
 * Configuración del sistema: guardado AJAX, solo disponible para administradores.
 */
(function () {
	$(function () {
		$(document).on("submit", "#configuracionForm", async function (evento) {
			evento.preventDefault();
			const formulario = this;
			const boton = document.getElementById("configuracionGuardar");
			const texto = boton ? boton.innerHTML : "";
			if (boton) {
				boton.disabled = true;
				boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando…';
			}
			try {
				const respuesta = await fetch("/admin/configuracion/guardar", {
					method: "POST",
					body: new FormData(formulario),
				});
				let data = null;
				try { data = await respuesta.json(); } catch (error) { data = null; }
				if (!respuesta.ok || !data || data.error) {
					throw new Error(data && data.msg ? data.msg : "No se pudo guardar la configuración.");
				}
				Swal.fire({
					position: "top",
					title: "Configuración guardada",
					text: data.msg || "Los cambios se aplicaron correctamente.",
					icon: "success",
					confirmButtonText: "OK",
					timer: 2800,
					timerProgressBar: true,
				});
			} catch (error) {
				Swal.fire({
					title: "No se pudo guardar",
					text: error.message || "Revisá los valores e intentá nuevamente.",
					icon: "error",
					confirmButtonText: "OK",
				});
			} finally {
				if (boton) {
					boton.disabled = false;
					boton.innerHTML = texto;
				}
			}
		});
	});
})();
