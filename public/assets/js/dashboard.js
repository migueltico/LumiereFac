$(document).ready(function () {
    startChars = async function () {
        let data1 = await getMoreSalesPerMonth()
        let data2 = await getLastWeekSales()
        //console.log(data1, data2)
        let canvas1 = document.getElementById("getMoreSalesPerMonth");
        let canvas2 = document.getElementById("getLastWeekSales");
        if (!canvas1 || !canvas2) return;
        let ctx1 = canvas1.getContext("2d");
        let ctx2 = canvas2.getContext("2d");
        if (!ctx1 || !ctx2) return;
        let columnsName = []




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
                legend: {
                    position: 'bottom'

                },
                title: {
                    display: true,
                    text: '6 Productos con mayor ventas en los ultimos 30 dias corridos',
                    fontSize: 18
                },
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
                legend: {
                    position: 'bottom'

                },
                title: {
                    display: true,
                    text: 'Ventas Diarias en Semana actual',
                    fontSize: 18
                },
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
    }
    startChars().catch(function (error) {
        console.error('[dashboard] no se pudieron dibujar los gráficos', error)
    })


})
async function jsonSeguro(url, vacio) {
    try {
        let data = await fetch(url, {
            method: "POST"
        })
        let tipo = data.headers.get("content-type") || ""
        if (!data.ok || !tipo.includes("application/json")) return vacio
        let json = await data.json()
        if (!json || !Array.isArray(json.cantidad)) return vacio
        return json
    } catch (error) {
        //console.log('[dashboard] sin estadísticas', error)
        return vacio
    }
}
async function getMoreSalesPerMonth() {
    return jsonSeguro("/estadisticas/getMoreSalesPerMonth", {
        columns: [],
        cantidad: []
    })
}
async function getLastWeekSales() {
    return jsonSeguro("/estadisticas/getLastWeekSales", {
        columns: [],
        cantidad: []
    })
}

function randColor() {
    return Math.floor(Math.random() * 255);
}