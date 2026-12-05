/**
 * Reportes del dashboard: Productos, Vendedores y Mensuales.
 * Los datos se piden por AJAX, se cachean en servidor y se dibujan con Chart.js.
 */
(function () {
	const ENDPOINTS = {
		productos: "/dashboard/productos/data",
		vendedores: "/dashboard/vendedores/data",
		mensuales: "/dashboard/mensuales/data",
	};
	const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Setiembre", "Octubre", "Noviembre", "Diciembre"];
	const charts = {};

	const numero = (valor) => {
		const n = Number(String(valor == null ? 0 : valor).replace(/,/g, ""));
		return Number.isFinite(n) ? n : 0;
	};
	const dinero = (valor) => "₡" + numero(valor).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	const entero = (valor) => numero(valor).toLocaleString("es-CR");
	const escapar = (valor) => String(valor == null ? "" : valor).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
	const corto = (texto, max) => {
		const t = String(texto == null ? "" : texto);
		return t.length > max ? t.slice(0, max - 1) + "…" : t;
	};
	const fechaCorta = (fecha) => {
		const partes = String(fecha || "").split("-");
		return partes.length === 3 ? partes[2] + "/" + partes[1] : String(fecha || "");
	};
	const duracion = (segundos) => {
		const total = Math.max(0, Number(segundos) || 0);
		if (total >= 3600) return Math.floor(total / 3600) + " h " + Math.floor((total % 3600) / 60) + " min";
		return Math.max(1, Math.floor(total / 60)) + " min";
	};

	function htmlKpis(items) {
		return items.map((item) => `
			<div class="report-kpi">
				<span>${escapar(item.label)}</span>
				<strong>${escapar(item.value)}</strong>
				<small>${escapar(item.detail || "")}</small>
			</div>`).join("");
	}

	function htmlResumen(items) {
		return items.map((item) => `
			<div class="report-summary-row">
				<span>${escapar(item.label)}</span>
				<strong>${escapar(item.value)}</strong>
			</div>`).join("");
	}

	function pintarCache(root, meta) {
		const label = root.querySelector("[data-cache-label]");
		if (!label) return;
		if (!meta || !meta.existe) {
			label.textContent = "Datos recién calculados";
			return;
		}
		label.textContent = "Datos de hace " + duracion(meta.edad) + " · se actualizan cada 30 min";
	}

	function pintarGrafico(id, config) {
		const canvas = document.getElementById(id);
		if (!canvas || typeof Chart === "undefined") return;
		if (charts[id]) {
			try { charts[id].destroy(); } catch (error) { }
		}
		charts[id] = new Chart(canvas.getContext("2d"), config);
	}

	const colores = ["#1f83c4", "#18a58e", "#e4a11b", "#d95c6a", "#7b68c9", "#4aa3df", "#65b78a", "#c57a3c", "#8e9fb0", "#b8578f"];
	const coloresSuaves = ["rgba(31,131,196,.72)", "rgba(24,165,142,.72)", "rgba(228,161,27,.72)", "rgba(217,92,106,.72)", "rgba(123,104,201,.72)", "rgba(74,163,223,.72)"];

	function graficoVacio(canvasId) {
		if (charts[canvasId]) {
			try { charts[canvasId].destroy(); } catch (error) { }
			delete charts[canvasId];
		}
	}

	function cargar(root, payload, refrescar) {
		const tipo = root.dataset.report;
		const endpoint = ENDPOINTS[tipo];
		if (!endpoint) return;
		const boton = root.querySelector("[data-report-refresh]");
		if (boton) boton.disabled = true;
		root.classList.add("report-loading");

		const datos = Object.assign({}, payload || {});
		if (refrescar) datos.refresh = "1";

		return fetch(endpoint, {
			method: "POST",
			headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
			body: new URLSearchParams(datos).toString(),
		})
			.then((respuesta) => respuesta.json().then((cuerpo) => ({ ok: respuesta.ok, cuerpo })))
			.then((resultado) => {
				if (!resultado.ok || !resultado.cuerpo.ok) {
					throw new Error((resultado.cuerpo && resultado.cuerpo.msg) || "No se pudo cargar el reporte.");
				}
				pintarCache(root, resultado.cuerpo.cache);
				return resultado.cuerpo;
			})
			.catch((error) => {
				if (typeof Swal !== "undefined") {
					Swal.fire("Reporte", error.message || "No se pudo cargar el reporte.", "error");
				}
			})
			.finally(() => {
				if (boton) boton.disabled = false;
				root.classList.remove("report-loading");
			});
	}

	function initFiltro(root, callback) {
		const contenedor = root.querySelector('[id$="Filtro"]');
		if (!contenedor || typeof window.FiltroFecha !== "function") return null;
		return new window.FiltroFecha({
			root: contenedor,
			start: contenedor.dataset.start || "",
			end: contenedor.dataset.end || "",
			onApply: (rango) => callback(rango),
			onReset: (rango) => callback(rango),
		});
	}

	function botonRefrescar(root, callback) {
		const boton = root.querySelector("[data-report-refresh]");
		if (boton) boton.addEventListener("click", callback);
	}

	function initProductos(root) {
		let filtro = null;
		const actualizar = (rango, refrescar) => {
			cargar(root, { start: rango.start, end: rango.end }, !!refrescar).then((cuerpo) => {
				if (!cuerpo) return;
				pintarProductos(root, cuerpo);
			});
		};

		filtro = initFiltro(root, (rango) => {
			if (!rango) return;
			actualizar(rango, false);
		});
		botonRefrescar(root, () => {
			if (filtro) actualizar(filtro.getRange(), true);
		});
		if (filtro) actualizar(filtro.getRange(), false);
	}

	function pintarProductos(root, cuerpo) {
		const datos = cuerpo.data || {};
		const kpis = datos.kpis || {};
		const productos = datos.productos || [];
		const categorias = datos.categorias || [];
		const diario = datos.diario || [];
		const ventas = numero(kpis.ventas);
		const facturas = numero(kpis.facturas);
		const promedio = facturas > 0 ? ventas / facturas : 0;

		const kpisHtml = htmlKpis([
			{ label: "Ventas del período", value: dinero(ventas), detail: "Monto vendido" },
			{ label: "Facturas", value: entero(facturas), detail: "Documentos con venta" },
			{ label: "Unidades", value: entero(kpis.unidades), detail: "Artículos vendidos" },
			{ label: "Ticket promedio", value: dinero(promedio), detail: "Por factura" },
		]);
		root.querySelector("[data-kpis]").innerHTML = kpisHtml;

		const top = productos.slice(0, 10);
		pintarGrafico("reporteProductosBarras", {
			type: "horizontalBar",
			data: {
				labels: top.map((p) => corto(p.descripcion_short || p.codigo || "Producto", 24)),
				datasets: [{ label: "Ventas", data: top.map((p) => numero(p.ventas)), backgroundColor: coloresSuaves[0], borderColor: colores[0], borderWidth: 1 }],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { display: false },
				scales: {
					xAxes: [{ ticks: { beginAtZero: true, callback: (v) => "₡" + Number(v).toLocaleString("es-CR") } }],
					yAxes: [{ ticks: { fontSize: 11 } }],
				},
				tooltips: { callbacks: { label: (item) => " " + dinero(item.xLabel != null ? item.xLabel : item.value) } },
			},
		});

		const topCategorias = categorias.slice(0, 7);
		pintarGrafico("reporteProductosCategorias", {
			type: "doughnut",
			data: {
				labels: topCategorias.map((c) => corto(c.categoria || "Sin categoría", 22)),
				datasets: [{ data: topCategorias.map((c) => numero(c.ventas)), backgroundColor: colores }],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { position: "bottom", labels: { boxWidth: 10, fontSize: 10 } },
				tooltips: { callbacks: { label: (item) => " " + (item.label || "") + ": " + dinero(item.xLabel != null ? item.xLabel : (item.yLabel != null ? item.yLabel : item.value)) } },
			},
		});

		pintarGrafico("reporteProductosDiario", {
			type: "line",
			data: {
				labels: diario.map((d) => fechaCorta(d.fecha)),
				datasets: [{
					label: "Ventas",
					data: diario.map((d) => numero(d.ventas)),
					borderColor: colores[0],
					backgroundColor: "rgba(31,131,196,.12)",
					pointBackgroundColor: colores[0],
					pointRadius: 3,
					fill: true,
					lineTension: .25,
				}],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { display: false },
				scales: { yAxes: [{ ticks: { beginAtZero: true, callback: (v) => "₡" + Number(v).toLocaleString("es-CR") } }] },
				tooltips: { callbacks: { label: (item) => " " + dinero(item.yLabel != null ? item.yLabel : item.value) } },
			},
		});

		const mayor = productos[0];
		const mayorCategoria = categorias[0];
		root.querySelector("[data-summary]").innerHTML = htmlResumen([
			{ label: "Ticket promedio", value: dinero(promedio) },
			{ label: "Producto líder", value: mayor ? corto(mayor.descripcion_short || mayor.codigo || "—", 24) : "—" },
			{ label: "Categoría líder", value: mayorCategoria ? corto(mayorCategoria.categoria || "—", 24) : "—" },
			{ label: "Unidades por factura", value: facturas > 0 ? (numero(kpis.unidades) / facturas).toFixed(1) : "0.0" },
		]);

		const tbody = root.querySelector("[data-table]");
		tbody.innerHTML = productos.map((p) => `
			<tr>
				<td>
					<strong>${escapar(p.descripcion_short || "—")}</strong>
					${p.marca ? `<small>${escapar(p.marca)}</small>` : ""}
				</td>
				<td><span class="report-code">${escapar(p.codigo || "—")}</span></td>
				<td class="text-right">${entero(p.unidades)}</td>
				<td class="text-right"><strong>${dinero(p.ventas)}</strong></td>
				<td class="text-right">${entero(p.facturas)}</td>
				<td class="text-right ${numero(p.stock) <= 0 ? "text-danger" : ""}">${entero(p.stock)}</td>
			</tr>`).join("");
		const vacio = root.querySelector("[data-empty]");
		const tabla = root.querySelector(".table-responsive");
		if (vacio) vacio.classList.toggle("d-none", productos.length > 0);
		if (tabla) tabla.classList.toggle("d-none", productos.length === 0);
		const contador = root.querySelector("[data-count]");
		if (contador) contador.textContent = productos.length + " producto(s)";
	}

	function initVendedores(root) {
		let filtro = null;
		const actualizar = (rango, refrescar) => {
			cargar(root, { start: rango.start, end: rango.end }, !!refrescar).then((cuerpo) => {
				if (cuerpo) pintarVendedores(root, cuerpo);
			});
		};
		filtro = initFiltro(root, (rango) => {
			if (rango) actualizar(rango, false);
		});
		botonRefrescar(root, () => {
			if (filtro) actualizar(filtro.getRange(), true);
		});
		if (filtro) actualizar(filtro.getRange(), false);
	}

	function pintarVendedores(root, cuerpo) {
		const datos = cuerpo.data || {};
		const kpis = datos.kpis || {};
		const vendedores = datos.vendedores || [];
		const diario = datos.diario || [];
		const ventas = numero(kpis.ventas);
		const facturas = numero(kpis.facturas);
		const ticket = facturas > 0 ? ventas / facturas : 0;
		const mejor = vendedores[0];

		root.querySelector("[data-kpis]").innerHTML = htmlKpis([
			{ label: "Ventas del período", value: dinero(ventas), detail: "Facturación total" },
			{ label: "Facturas", value: entero(facturas), detail: "Documentos emitidos" },
			{ label: "Vendedores", value: entero(kpis.vendedores), detail: "Con ventas" },
			{ label: "Ticket promedio", value: dinero(ticket), detail: "Por factura" },
		]);

		const top = vendedores.slice(0, 10);
		pintarGrafico("reporteVendedoresBarras", {
			type: "horizontalBar",
			data: {
				labels: top.map((v) => corto(v.vendedor || "Vendedor", 24)),
				datasets: [{ label: "Ventas", data: top.map((v) => numero(v.ventas)), backgroundColor: coloresSuaves[1], borderColor: colores[1], borderWidth: 1 }],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { display: false },
				scales: {
					xAxes: [{ ticks: { beginAtZero: true, callback: (v) => "₡" + Number(v).toLocaleString("es-CR") } }],
					yAxes: [{ ticks: { fontSize: 11 } }],
				},
				tooltips: { callbacks: { label: (item) => " " + dinero(item.xLabel != null ? item.xLabel : item.value) } },
			},
		});

		const topParticipacion = vendedores.slice(0, 6);
		pintarGrafico("reporteVendedoresParticipacion", {
			type: "doughnut",
			data: {
				labels: topParticipacion.map((v) => corto(v.vendedor || "Vendedor", 22)),
				datasets: [{ data: topParticipacion.map((v) => numero(v.ventas)), backgroundColor: colores }],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { position: "bottom", labels: { boxWidth: 10, fontSize: 10 } },
				tooltips: { callbacks: { label: (item) => " " + (item.label || "") + ": " + dinero(item.xLabel != null ? item.xLabel : (item.yLabel != null ? item.yLabel : item.value)) } },
			},
		});

		pintarGrafico("reporteVendedoresDiario", {
			type: "line",
			data: {
				labels: diario.map((d) => fechaCorta(d.fecha)),
				datasets: [{ label: "Ventas", data: diario.map((d) => numero(d.ventas)), borderColor: colores[1], backgroundColor: "rgba(24,165,142,.12)", pointBackgroundColor: colores[1], pointRadius: 3, fill: true, lineTension: .25 }],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { display: false },
				scales: { yAxes: [{ ticks: { beginAtZero: true, callback: (v) => "₡" + Number(v).toLocaleString("es-CR") } }] },
				tooltips: { callbacks: { label: (item) => " " + dinero(item.yLabel != null ? item.yLabel : item.value) } },
			},
		});

		root.querySelector("[data-summary]").innerHTML = htmlResumen([
			{ label: "Mejor vendedor", value: mejor ? corto(mejor.vendedor || "—", 24) : "—" },
			{ label: "Ventas del mejor", value: mejor ? dinero(mejor.ventas) : "₡0,00" },
			{ label: "Participación líder", value: mejor && ventas > 0 ? ((numero(mejor.ventas) / ventas) * 100).toFixed(1) + "%" : "0%" },
			{ label: "Promedio por vendedor", value: vendedores.length ? dinero(ventas / vendedores.length) : "₡0,00" },
		]);

		root.querySelector("[data-table]").innerHTML = vendedores.map((v) => {
			const participacion = ventas > 0 ? (numero(v.ventas) / ventas) * 100 : 0;
			return `<tr>
				<td><strong>${escapar(v.vendedor || "—")}</strong></td>
				<td class="text-right">${entero(v.facturas)}</td>
				<td class="text-right"><strong>${dinero(v.ventas)}</strong></td>
				<td class="text-right">${dinero(v.ticket)}</td>
				<td class="text-right"><span class="report-share"><span style="width:${Math.min(100, participacion)}%"></span></span> ${participacion.toFixed(1)}%</td>
			</tr>`;
		}).join("");
		const vacio = root.querySelector("[data-empty]");
		const tabla = root.querySelector(".table-responsive");
		if (vacio) vacio.classList.toggle("d-none", vendedores.length > 0);
		if (tabla) tabla.classList.toggle("d-none", vendedores.length === 0);
		const contador = root.querySelector("[data-count]");
		if (contador) contador.textContent = vendedores.length + " vendedor(es)";
	}

	function initMensuales(root) {
		const selector = root.querySelector("#reporteMensualesAnio");
		const boton = root.querySelector("#reporteMensualesAplicar");
		const actualizar = (refrescar) => {
			if (!selector) return;
			cargar(root, { anio: selector.value }, !!refrescar).then((cuerpo) => {
				if (cuerpo) pintarMensuales(root, cuerpo);
			});
		};
		if (boton) boton.addEventListener("click", () => actualizar(false));
		botonRefrescar(root, () => actualizar(true));
		actualizar(false);
	}

	function pintarMensuales(root, cuerpo) {
		const datos = cuerpo.data || {};
		const anio = Number(cuerpo.anio || 0);
		const filas = {};
		(datos.mensual || []).forEach((fila) => { filas[Number(fila.mes)] = fila; });
		const anteriores = {};
		(datos.anterior || []).forEach((fila) => { anteriores[Number(fila.mes)] = fila; });
		const meses = MESES.map((nombre, indice) => {
			const actual = filas[indice + 1] || {};
			const anterior = anteriores[indice + 1] || {};
			return {
				mes: indice + 1,
				nombre,
				facturas: numero(actual.facturas),
				unidades: numero(actual.unidades),
				ventas: numero(actual.ventas),
				ticket: numero(actual.ticket),
				anterior: numero(anterior.ventas),
			};
		});
		const ventas = meses.reduce((total, mes) => total + mes.ventas, 0);
		const facturas = meses.reduce((total, mes) => total + mes.facturas, 0);
		const anteriorTotal = meses.reduce((total, mes) => total + mes.anterior, 0);
		const mejorMes = meses.slice().sort((a, b) => b.ventas - a.ventas)[0];
		const crecimiento = anteriorTotal > 0 ? ((ventas - anteriorTotal) / anteriorTotal) * 100 : null;

		root.querySelector("[data-kpis]").innerHTML = htmlKpis([
			{ label: "Ventas " + anio, value: dinero(ventas), detail: "Facturación del año" },
			{ label: "Facturas", value: entero(facturas), detail: "Documentos del año" },
			{ label: "Promedio mensual", value: dinero(ventas / 12), detail: "Ventas por mes" },
			{ label: "Mejor mes", value: mejorMes && mejorMes.ventas > 0 ? mejorMes.nombre : "—", detail: mejorMes && mejorMes.ventas > 0 ? dinero(mejorMes.ventas) : "Sin ventas" },
		]);

		pintarGrafico("reporteMensualesChart", {
			type: "bar",
			data: {
				labels: MESES.map((m) => m.slice(0, 3)),
				datasets: [
					{ label: "Ventas " + anio, data: meses.map((m) => m.ventas), backgroundColor: coloresSuaves[0], borderColor: colores[0], borderWidth: 1, type: "bar" },
					{ label: "Año anterior", data: meses.map((m) => m.anterior), borderColor: colores[1], backgroundColor: "rgba(24,165,142,.10)", pointBackgroundColor: colores[1], pointRadius: 3, fill: false, lineTension: .25, type: "line" },
				],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				legend: { position: "bottom", labels: { boxWidth: 12, fontSize: 11 } },
				scales: { yAxes: [{ ticks: { beginAtZero: true, callback: (v) => "₡" + Number(v).toLocaleString("es-CR") } }] },
				tooltips: {
					callbacks: {
						label: (item) => {
							const etiqueta = item.datasetIndex === 0 ? "Ventas " + anio : "Año anterior";
							return " " + etiqueta + ": " + dinero(item.yLabel);
						},
					},
				},
			},
		});

		root.querySelector("[data-table]").innerHTML = meses.map((mes) => {
			let comparacion = "—";
			if (mes.anterior > 0) {
				const variacion = ((mes.ventas - mes.anterior) / mes.anterior) * 100;
				comparacion = `<span class="${variacion >= 0 ? "text-success" : "text-danger"}">${variacion >= 0 ? "+" : ""}${variacion.toFixed(1)}%</span>`;
			}
			return `<tr>
				<td><strong>${mes.nombre}</strong></td>
				<td class="text-right">${entero(mes.facturas)}</td>
				<td class="text-right">${entero(mes.unidades)}</td>
				<td class="text-right"><strong>${dinero(mes.ventas)}</strong></td>
				<td class="text-right">${dinero(mes.ticket)}</td>
				<td class="text-right">${comparacion}</td>
			</tr>`;
		}).join("");
		const contador = root.querySelector("[data-count]");
		if (contador) contador.textContent = crecimiento === null ? "Sin año anterior" : (crecimiento >= 0 ? "+" : "") + crecimiento.toFixed(1) + "% vs " + (anio - 1);
	}

	function initReportes() {
		const root = document.querySelector(".dashboard-report[data-report]");
		if (!root || root.dataset.reportListo === "1") return;
		root.dataset.reportListo = "1";
		if (root.dataset.report === "productos") initProductos(root);
		if (root.dataset.report === "vendedores") initVendedores(root);
		if (root.dataset.report === "mensuales") initMensuales(root);
	}

	$(document).ready(initReportes);
	document.addEventListener("pagina:cargada", function () {
		window.setTimeout(initReportes, 40);
	});
})();
