/**
 * Bootstrap 4 no apila bien modales abiertos desde otro modal.
 * Mantiene una pila real de apertura y asigna profundidad creciente.
 */
(function ($) {
	if (!$ || !$.fn || !$.fn.modal) return;

	const BASE_MODAL = 1050;
	const BASE_BACKDROP = 1040;
	const PASO = 30;
	const pila = [];

	function ordenarPila() {
		pila.forEach(function (elemento, indice) {
			const z = BASE_MODAL + indice * PASO;
			elemento.style.zIndex = String(z);
			$(elemento).find(".modal-dialog").css("z-index", String(z + 1));
		});
		$(".modal-backdrop").each(function (indice) {
			this.style.zIndex = String(BASE_BACKDROP + indice * PASO);
		});
	}

	$(document).on("show.bs.modal", ".modal", function () {
		if (pila.indexOf(this) === -1) pila.push(this);
		ordenarPila();
	});

	$(document).on("shown.bs.modal", ".modal", function () {
		ordenarPila();
		const indice = pila.indexOf(this);
		const z = BASE_MODAL + Math.max(0, indice) * PASO;
		$(".modal-backdrop").last().css("z-index", String(z - 10));
	});

	$(document).on("hidden.bs.modal", ".modal", function () {
		const indice = pila.indexOf(this);
		if (indice !== -1) pila.splice(indice, 1);
		this.style.zIndex = "";
		$(this).find(".modal-dialog").css("z-index", "");
		setTimeout(ordenarPila, 0);
	});

	$(document).on("click", "[data-open-modal]", function (evento) {
		evento.preventDefault();
		const selector = $(this).data("open-modal");
		if (!selector) return;
		$(selector).modal("show");
	});
})(window.jQuery);
