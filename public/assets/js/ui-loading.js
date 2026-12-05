/**
 * Cargadores visuales reutilizables.
 * Evitan la pantalla en blanco mientras se carga una sección o una tabla.
 */
(function () {
	const UI = (window.LumiereUI = window.LumiereUI || {});

	function line(width, className) {
		return '<span class="lum-skeleton-line ' + (className || "") + '" style="width:' + width + '"></span>';
	}

	function pageSkeleton() {
		return '' +
			'<div class="lum-page-skeleton" role="status" aria-live="polite" aria-busy="true">' +
			'<span class="lum-sr-only">Cargando sección…</span>' +
			'<div class="lum-page-progress"><span></span></div>' +
			'<div class="lum-page-head">' +
			line("34%", "lum-skeleton-line-title") +
			line("58%", "lum-skeleton-line-sub") +
			'</div>' +
			'<div class="lum-page-cards">' +
			'<div class="lum-page-card">' + line("52%") + line("76%", "lum-skeleton-line-lg") + line("42%", "lum-skeleton-line-sm") + '</div>' +
			'<div class="lum-page-card">' + line("46%") + line("68%", "lum-skeleton-line-lg") + line("38%", "lum-skeleton-line-sm") + '</div>' +
			'<div class="lum-page-card">' + line("56%") + line("72%", "lum-skeleton-line-lg") + line("45%", "lum-skeleton-line-sm") + '</div>' +
			'</div>' +
			'<div class="lum-page-table">' +
			'<div class="lum-page-table-head">' + line("16%") + line("30%") + line("16%") + line("18%") + '</div>' +
			Array.from({ length: 6 }).map(function () {
				return '<div class="lum-page-table-row">' + line("13%") + line("32%") + line("15%") + line("17%") + '</div>';
			}).join("") +
			'</div>' +
			'</div>';
	}

	function tableSkeleton(rows, columns) {
		const filas = Math.max(1, Number(rows) || 6);
		const columnas = Math.max(1, Number(columns) || 5);
		return '' +
			'<div class="lum-table-skeleton" style="--lum-cols:' + columnas + '" role="status" aria-live="polite" aria-busy="true">' +
			'<span class="lum-sr-only">Cargando tabla…</span>' +
			'<div class="lum-table-skeleton-head">' +
			Array.from({ length: columnas }).map(function () { return line("100%", "lum-skeleton-line-th"); }).join("") +
			'</div>' +
			Array.from({ length: filas }).map(function () {
				return '<div class="lum-table-skeleton-row">' +
					Array.from({ length: columnas }).map(function () { return line("100%", "lum-skeleton-line-cell"); }).join("") +
					'</div>';
			}).join("") +
			'</div>';
	}

	function showTable(target, rows, columns) {
		const root = typeof target === "string" ? document.querySelector(target) : target;
		if (!root) return;
		const table = root.tagName === "TABLE" ? root : root.querySelector("table");
		if (table) {
			const body = table.querySelector("tbody");
			const celdas = Math.max(1, Number(columns) || table.querySelectorAll("thead th").length || 5);
			if (body) {
				const filas = Math.max(1, Number(rows) || 6);
				const modelo = '';
				const tr = Array.from({ length: celdas }).map(function () {
					return '<td><span class="lum-skeleton-line lum-skeleton-line-cell"></span></td>';
				}).join("");
				body.innerHTML = Array.from({ length: filas }).map(function () { return '<tr class="lum-skeleton-tr">' + tr + '</tr>'; }).join("");
				root.setAttribute("aria-busy", "true");
				return;
			}
		}
		root.innerHTML = tableSkeleton(rows, columns);
		root.setAttribute("aria-busy", "true");
	}

	UI.pageSkeleton = pageSkeleton;
	UI.tableSkeleton = tableSkeleton;
	UI.showTableSkeleton = showTable;
})();
