$(document).ready(function () {
    startChars = async function () {
        // El shell puede cargar una sección por hash y quitar el dashboard
        // antes de que terminen las peticiones de los gráficos.
        const canvas1 = document.getElementById("getMoreSalesPerMonth");
        const canvas2 = document.getElementById("getLastWeekSales");
        if (!canvas1 || !canvas2) return;
        let data1 = await getMoreSalesPerMonth()
        let data2 = await getLastWeekSales()
        if (!document.getElementById("getMoreSalesPerMonth") || !document.getElementById("getLastWeekSales")) return;
        //console.log(data1, data2)
        let ctx1 = canvas1.getContext("2d");
        let ctx2 = canvas2.getContext("2d");
        let columnsName = []

        // Al refrescar el caché se vuelven a dibujar los gráficos.
        if (window.__dashboardCharts && window.__dashboardCharts.length) {
            window.__dashboardCharts.forEach((chart) => {
                try { chart.destroy(); } catch (error) { /* gráfico ya eliminado */ }
            });
        }
        window.__dashboardCharts = [];

        let myChart1 = new Chart(ctx1, {
            type: "pie",
            data: {
                labels: [...data1.columns],
                datasets: [{
                    label: '',
                    data: [...data1.cantidad],
                    backgroundColor: [
                        `rgb(235, 52, 103,1)`,
                        `rgb(52, 160, 237,1)`,
                        `rgb(52, 237, 172,1)`,
                        `rgb(255, 218, 33,1)`,
                        `rgb(196, 69, 255,1)`, //5
                        `rgb(255, 69, 218,1)`,
                        `rgb(196, 110, 255,1)`,
                        `rgb(58, 80, 230,1)`,
                    ]
                }]
            },
            options: {

                fill: false,
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'right',
                    labels: { boxWidth: 10, fontSize: 11 }

                },
                title: { display: false },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }

            }
        });
        let myChart2 = new Chart(ctx2, {
            type: "bar",
            data: {
                labels: [...data2.columns],
                datasets: [{
                    label: '',
                    data: [...data2.cantidad],
                    backgroundColor: [
                        `rgb(235, 52, 103,1)`,
                        `rgb(52, 160, 237,1)`,
                        `rgb(52, 237, 172,1)`,
                        `rgb(196, 110, 255,1)`,
                        `rgb(255, 218, 33,1)`,
                        `rgb(255, 69, 218,1)`,
                        `rgb(196, 69, 255,1)`, 
                    ]
                }],
                minBarLength: 2,
            },
            options: {

                fill: false,
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'bottom'

                },
                title: { display: false },
                animation: {
                    animateScale: true,
                    animateRotate: true
                },
                scales: {
                    yAxes: [{
                        display: true,
                        ticks: {
                            suggestedMin: 0, // minimum will be 0, unless there is a lower value.
                            // OR //
                            beginAtZero: true // minimum value will be 0.
                        }
                    }]

                }

            }
        });
        window.__dashboardCharts = [myChart1, myChart2];
        actualizarEstadoCache();
    }

    const formatoDuracion = (segundos) => {
        const total = Math.max(0, Number(segundos) || 0);
        const horas = Math.floor(total / 3600);
        const minutos = Math.floor((total % 3600) / 60);
        if (horas > 0) return `${horas} h ${minutos} min`;
        return `${minutos} min`;
    };

    async function actualizarEstadoCache() {
        const info = document.getElementById("dashboardCacheInfo");
        if (!info) return;
        try {
            const respuesta = await fetch("/estadisticas/cache-status", { method: "POST" });
            if (!respuesta.ok) throw new Error("sin respuesta");
            const datos = await respuesta.json();
            const entradas = [datos.masVendidos, datos.semana];
            const activas = entradas.filter((entrada) => entrada && entrada.existe);
            if (!activas.length) {
                info.textContent = "Caché vacío · los datos se están generando";
                return;
            }
            const edad = Math.max(...activas.map((entrada) => Number(entrada.edad) || 0));
            const restante = Math.min(...activas.map((entrada) => Number(entrada.restante) || 0));
            info.textContent = `Caché: ${formatoDuracion(edad)} usados · quedan ${formatoDuracion(restante)} (TTL ${formatoDuracion(datos.ttl)})`;
        } catch (error) {
            info.textContent = "No se pudo consultar el estado del caché";
        }
    }

    $("#dashboardCacheRefresh").on("click", async function () {
        const boton = this;
        const texto = boton.innerHTML;
        boton.disabled = true;
        boton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Actualizando';
        try {
            const respuesta = await fetch("/estadisticas/refresh-cache", { method: "POST" });
            if (!respuesta.ok) throw new Error("No se pudo refrescar");
            await startChars();
            await cargarResumenGeneral();
            await actualizarEstadoCache();
        } catch (error) {
            Swal.fire("Caché", "No se pudo refrescar el caché.", "error");
        } finally {
            boton.disabled = false;
            boton.innerHTML = texto;
        }
    });

    // General también se carga por hash/AJAX; al reemplazarse el contenido
    // hay que volver a crear los gráficos y el resumen sobre los nuevos nodos.
    $(document).on("pagina:cargada", function () {
        if (document.getElementById("getMoreSalesPerMonth") && document.getElementById("getLastWeekSales")) {
            startChars();
            cargarResumenGeneral();
        }
    });

    startChars()
    cargarResumenGeneral()
    setInterval(actualizarEstadoCache, 60000)
})
function resumenDinero(valor) {
    return "₡" + Number(valor || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function resumenEntero(valor) {
    return Number(valor || 0).toLocaleString("es-CR");
}

function resumenEscapar(valor) {
    return String(valor == null ? "" : valor).replace(/[&<>"']/g, function (c) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
}

function resumenDuracion(segundos) {
    const total = Math.max(0, Number(segundos) || 0);
    if (total >= 3600) return Math.floor(total / 3600) + " h " + Math.floor((total % 3600) / 60) + " min";
    return Math.max(1, Math.floor(total / 60)) + " min";
}

async function cargarResumenGeneral() {
    const kpis = document.getElementById("dashboardResumenKpis");
    if (!kpis) return;
    try {
        const respuesta = await fetch("/estadisticas/resumen", { method: "POST" });
        if (!respuesta.ok) throw new Error("sin respuesta");
        const cuerpo = await respuesta.json();
        if (!cuerpo || !cuerpo.ok) throw new Error((cuerpo && cuerpo.msg) || "Sin datos");
        const datos = cuerpo.data || {};
        const hoy = datos.hoy || {};
        const mes = datos.mes || {};
        const cajas = datos.cajas || {};
        const pendientes = datos.pendientes || {};
        const stockBajo = Number(datos.stock_bajo || 0);
        const facturasMes = Number(mes.facturas || 0);
        const ventasMes = Number(mes.ventas || 0);

        kpis.innerHTML = [
            { label: "Ventas de hoy", value: resumenDinero(hoy.ventas), detail: resumenEntero(hoy.facturas) + " factura(s)" },
            { label: "Ventas del mes", value: resumenDinero(ventasMes), detail: resumenEntero(facturasMes) + " factura(s)" },
            { label: "Ticket promedio", value: resumenDinero(facturasMes > 0 ? ventasMes / facturasMes : 0), detail: "Por factura del mes" },
            { label: "Stock bajo", value: resumenEntero(stockBajo), detail: "Productos por reponer" },
        ].map(function (item) {
            return '<div class="report-kpi"><span>' + resumenEscapar(item.label) + '</span><strong>' + resumenEscapar(item.value) + '</strong><small>' + resumenEscapar(item.detail) + '</small></div>';
        }).join("");

        const operativo = document.getElementById("dashboardOperativo");
        if (operativo) {
            operativo.innerHTML = [
                { label: "Cajas abiertas", value: cajas.abiertas || 0, clase: "ok" },
                { label: "Cajas pendientes", value: cajas.pendientes || 0, clase: "warn" },
                { label: "Facturas pendientes", value: pendientes.facturas || 0, clase: "warn" },
                { label: "Apartados pendientes", value: pendientes.apartados || 0, clase: "warn" },
                { label: "Productos en stock bajo", value: stockBajo, clase: "danger" },
            ].map(function (item) {
                return '<span class="dashboard-op-chip dashboard-op-chip--' + item.clase + '"><strong>' + resumenEntero(item.value) + '</strong> ' + resumenEscapar(item.label) + '</span>';
            }).join("");
        }

        const actualizado = document.getElementById("dashboardResumenActualizado");
        if (actualizado) {
            const cache = cuerpo.cache || {};
            actualizado.textContent = cache.existe
                ? "Datos de hace " + resumenDuracion(cache.edad) + " · se actualizan cada 5 min"
                : "Datos recién calculados";
        }

        const ultimas = document.getElementById("dashboardUltimasVentas");
        if (ultimas) {
            ultimas.innerHTML = (datos.recientes || []).map(function (f) {
                const tipo = Number(f.tipo) === 2 ? "Envío" : Number(f.tipo) === 3 ? "Apartado" : "Local";
                return '<tr>' +
                    '<td><strong>#' + resumenEscapar(f.consecutivo) + '</strong><small>' + tipo + '</small></td>' +
                    '<td>' + resumenEscapar(f.cliente) + '</td>' +
                    '<td>' + resumenEscapar(f.vendedor) + '</td>' +
                    '<td class="text-nowrap">' + resumenEscapar(f.fecha_format || "") + '</td>' +
                    '<td class="text-right"><strong>' + resumenDinero(f.total) + '</strong></td>' +
                    '</tr>';
            }).join("") || '<tr><td colspan="5" class="text-center text-muted py-4">Sin ventas recientes.</td></tr>';
        }

        const stock = document.getElementById("dashboardStockBajo");
        if (stock) {
            stock.innerHTML = (datos.stock || []).map(function (p) {
                const bajo = Number(p.stock) <= 0;
                return '<div class="dashboard-stock-item">' +
                    '<div><strong>' + resumenEscapar(p.descripcion_short || "Producto") + '</strong><small>' + resumenEscapar(p.codigo || "") + '</small></div>' +
                    '<div class="dashboard-stock-numbers ' + (bajo ? "is-empty" : "is-low") + '"><strong>' + resumenEntero(p.stock) + '</strong><small>mín. ' + resumenEntero(p.min_stock) + '</small></div>' +
                    '</div>';
            }).join("") || '<div class="text-muted small py-4 text-center">No hay productos con stock bajo.</div>';
        }
    } catch (error) {
        const actualizado = document.getElementById("dashboardResumenActualizado");
        if (actualizado) actualizado.textContent = "No se pudo consultar el resumen";
    }
}

async function getMoreSalesPerMonth() {
    let data = await fetch("/estadisticas/getMoreSalesPerMonth", {
        method: "POST"
    })
    let json = await data.json()
    return json
}
async function getLastWeekSales() {
    let data = await fetch("/estadisticas/getLastWeekSales", {
        method: "POST"
    })
    let json = await data.json()
    return json
}

function randColor() {
    return Math.floor(Math.random() * 255);
}