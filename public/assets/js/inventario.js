$('#bodyContent').on("click", "#addProduct #AddProductFormBtn", function (e) {
    e.preventDefault();
    agregarProducto(e)
    ////console.log("CLICK EN AGREGAR");
})
//GENERA CODIGO DE BARRAS
$('#bodyContent').on("click", "#addProduct #addProduct_generarCodigo", function (e) {
    e.preventDefault();
    generarCodigo(e, '#addProduct')
})

//DB SELECTED
$('#bodyContent').on("click", ".db_selected", function (e) {
    let db = e.target.dataset.db
    let element = `.${db}_selectCombo`
    if ($(element).css('display') == 'none') {
        $(element).css('display', 'block')
    } else {
        $(element).css('display', 'none')
    }
})

//REFRESCA LA TABLA EN INVENTARIO
$('#bodyContent').on("click", "#btnRefrescarProducto", function (e) {
    e.preventDefault();
    let input = document.getElementById("productSearch").value
    if (!$(this).hasClass("disabled")) {
        let page = document.querySelector(".paginationBtn.active")
        loadTable(e, page.dataset.page, input)
    }
})
$('#bodyContent').on("keypress", "#searchProductTrasladoAdd", function (e) {
    if (e.charCode == 13) {
        if (e.target.value.length > 0) {
            searchProductToTraslado(e, 'searchProductTrasladoAdd', 'trasladoRowsModal')
        } else {
            Swal.fire({
                position: 'top',
                title: 'Falta codigo',
                text: 'Debes ingresar el codigo de un producto',
                icon: 'error',
                confirmButtonText: 'OK',
                timer: 2500,
                timerProgressBar: true
            })
        }
    }
})
$('#bodyContent').on("click", ".seeTrasladoDetalle", async function ({ target }) {
    let formData = new FormData()
    let id = target.dataset.id
    formData.append("id", id)
    let request = await fetch("/inventario/getTrasladobyId", { method: "POST", body: formData })
    let response = await request.text()
    let detalle_traslado_modal = document.getElementById('detalle_traslado_modal')
    detalle_traslado_modal.innerHTML = response
})
function searchProductToTraslado(e, idSearch, idTbody) {
    let element = document.getElementById(idSearch)
    let toSearch = document.getElementById(idSearch).value
    element.focus();
    element.setSelectionRange(0, toSearch.length);
    let resultCompare = existProductRowIntableTraslate(toSearch, idTbody)
    if (resultCompare == true) {
        let formData = new FormData()
        formData.append("codigo", toSearch)
        fetch("/inventario/addtableProduct/getproductTraslado", {
            method: "POST",
            body: formData
        }).then(resp => resp.text())
            .then(resp => {
                if (resp != "0") {
                    $(`#${idTbody}`).append(resp)
                } else {
                    Swal.fire({
                        position: 'top',
                        title: 'No se encontro el codigo de producto',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        timer: 2500,
                        timerProgressBar: true
                    })
                }
            })

    }
}
function existProductRowIntableTraslate(toSearch, idTable) {
    let body2 = document.getElementById(idTable)
    for (let item of body2.children) {
        let inner = item.children[0].innerText
        if (toSearch.trim() == inner) {
            item.children[5].children[0].value = parseInt(item.children[5].children[0].value) + 1
            return item.children
        }
    }
    return true
}
//SE EJECUTA AL PRESIONAR EL BTN NUEVO PARA NUEVO PRODUCTO
$('#bodyContent').on("click", "#newProduct", function (e) {
    let newProduct = document.getElementById("AddProductForm")
    newProduct.reset();

    //ocultar los combos de otras tiendas
    $(".uncheck_db").each((i, element) => {
        $(element).css("display", "none")
    })
    resetInputImage(e, '#addProduct')
    $("#addProduct #addProduct_imageContainer").html('')
})

$('#bodyContent').on("click", "#newTraslado", function (e) {
    console.log("Traslado")
    let traslado_form = document.getElementById("traslado_form")
    let trasladoRowsModal = document.getElementById("trasladoRowsModal")
    traslado_form.reset();
    trasladoRowsModal.innerHTML = ""
    getTraslados()
})
//Traslado
$('#bodyContent').on("click", "#btnCrearTraslado", async function (e) {
    let traslado_form = document.getElementById("traslado_form")
    let formData = new FormData(traslado_form)
    let productos = []
    let body = document.getElementById('trasladoRowsModal')
    for (let item of body.children) {

        let json = {
            codigo: item.children[0].innerText,
            descripcion: item.children[1].innerText,
            marca: item.children[2].innerText,
            estilo: item.children[3].innerText,
            talla: item.children[4].innerText,
            cantidad: item.children[5].children[0].value
        }
        productos.push(json)
    }
    if (productos.length == 0) {
        Swal.fire({
            position: 'top',
            title: `No hay articulos agregados en el traslado`,
            icon: 'info',
            confirmButtonText: 'OK',
            timer: 2500,
            timerProgressBar: true
        })
        return
    }
    formData.append("productos", JSON.stringify(productos))
    try {
        let sendData = await fetch('/inventario/insertTraslado', { method: "POST", body: formData })
        let response = await sendData.json()

        if (response.dbTraslate == "SUCCESS") {
            $("#traslado_modal").modal("toggle")
            loadPage(null, "/inventario/listarproductos")
            Swal.fire({
                position: 'top',
                title: `Cambios Guardados`,
                icon: 'success',
                confirmButtonText: 'OK',
                timer: 2500,
                timerProgressBar: true
            })
        } else {
            Swal.fire({
                position: 'top',
                title: `Hubo un error al guardar los cambios`,
                icon: 'error',
                confirmButtonText: 'OK',
                timer: 2500,
                timerProgressBar: true
            })
        }
        console.log(response)
    } catch (error) {
        console.log(error)
    }


})
$('#bodyContent').on("click", ".acceptTrasladoOrDevolution", async function (e) {
    console.log(e)
    let dbOrigen = e.target.dataset.dborigen
    let dbTraslado = e.target.dataset.dbtraslado
    let id = e.target.dataset.id
    let codigos = document.getElementById(`id_traslado_items${id}`).value
    let formData = new FormData()

    formData.append("id", id)
    formData.append("dbOrigen", dbOrigen)
    formData.append("dbTraslado", dbTraslado)
    formData.append("codigos", codigos)
    let request = await fetch("/inventario/acceptTraslado", { method: "POST", body: formData })
    let response = await request.json()
    getTraslados()
    console.log(response)

})
$('#bodyContent').on("click", ".cancelarTrasladoBtn", async function (e) {
    console.log(e)
    let dbOrigen = e.target.dataset.dborigen
    let dbTraslado = e.target.dataset.dbtraslado
    let id = e.target.dataset.id
    let codigos = document.getElementById(`id_traslado_items${id}`).value
    let formData = new FormData()

    formData.append("id", id)
    formData.append("dbOrigen", dbOrigen)
    formData.append("dbTraslado", dbTraslado)
    formData.append("codigos", codigos)
    let request = await fetch("/inventario/cancelarTraslado", { method: "POST", body: formData })
    let response = await request.json()
    getTraslados()
    console.log(response)

})
$('#bodyContent').on("click", ".devolucionTrasladoBtn", async function (e) {
    console.log(e)
    let dbOrigen = e.target.dataset.dborigen
    let dbTraslado = e.target.dataset.dbtraslado
    let id = e.target.dataset.id
    let codigos = document.getElementById(`id_traslado_items${id}`).value
    let formData = new FormData()

    formData.append("id", id)
    formData.append("dbOrigen", dbOrigen)
    formData.append("dbTraslado", dbTraslado)
    formData.append("codigos", codigos)

    let request = await fetch("/inventario/devolucionTrasladoBtn", { method: "POST", body: formData })
    let response = await request.json()
    getTraslados()
    console.log(response)

})
//Pagination Inventario
$('#bodyContent').on("click", ".paginacion-inventario .pagina-btn", function (e) {
    const page = this.dataset.page;
    const search = document.getElementsByClassName('inputSearchPagination')[0]?.value || "";
    if (page) loadTable(null, page, search);
})
$('#bodyContent').on("change", ".porPaginaInventario", function () {
    const search = document.getElementsByClassName('inputSearchPagination')[0]?.value || "";
    loadTable(null, 1, search);
})
$('#bodyContent').on("click", ".paginationInventario", function (e) {
    let page = this.dataset.page
    let search = document.getElementsByClassName('inputSearchPagination')[0].value

    //console.log(this.dataset.page)
    if (!$(this).hasClass("disabled")) {
        loadTable(e, page, search)
    }
})
//SE EJECUTA AL PRESIONAR ENTER EN EL INPUT DE BUSQUEDA EN INVENTARIO
function obtenerStockFilter() {
    return document.querySelector(".product-stock-filter button.active")?.dataset.stockFilter || "all";
}

$('#bodyContent').on("click", ".product-stock-filter button", function () {
    $(this).addClass("active").siblings().removeClass("active");
    const contexto = this.closest(".product-stock-filter")?.dataset.stockContext;
    if (contexto === "stock") {
        refreshStock();
    } else {
        const buscador = document.getElementById("productSearch");
        loadTable(null, 1, buscador ? buscador.value : "");
    }
});

$('#bodyContent').on("keypress", "#productSearch", function (e) {
    if (e.charCode == 13) {
        let toSearch = document.getElementById('productSearch').value
        let element = document.getElementById('productSearch')
        let estado = document.getElementById('checkestado')
        let img = '<div class="loading"><img src="/public/assets/img/loading.gif"></div>';
        $(".loadTable").html('')
        $(".loadTable").append(img)
        //console.log(toSearch);
        let formData = new FormData()
        formData.append("toSearch", toSearch)
        formData.append('estado', (estado.checked ? 0 : 1))
        formData.append('porPagina', (document.querySelector('.porPaginaInventario') || {}).value || '20')
        formData.append('stockFilter', obtenerStockFilter())
        // formData.append('pagination', pagination)
        fetch("/inventario/search", {
            method: "POST",
            body: formData
        }).then(resp => resp.text())
            .then(resp => {

                selectText(toSearch, element)
                $(".loadTable").html(resp)
            })
    }

})

async function getTraslados() {
    let requestText = await fetch("/inventario/gettraslado", { method: "POST" })
    let response = await requestText.text()
    let container = document.getElementById('nav_lista_traslado')
    container.innerHTML = response
}
function paginationSearch(toSearch, page) {
    let formData = new FormData()
    let initLimit = page

    formData.append("toSearch", toSearch)
    formData.append("initLimit", initLimit)
    fetch("/clientes/search/searchclient", {
        method: "POST",
        body: formData
    })
        .then(resp => resp.text())
        .then(resp => {
            //console.log(resp);
        })


}

function selectText(text, element) {
    element.focus();
    element.setSelectionRange(0, text.length);
}
//SE EJECUTA AL PRESIONAR ENTER EN EL INPUT DE BUSQUEDA EN INVENTARIO
$('#bodyContent').on("keypress", "#productSearchStockInventario", function (e) {
    if (e.charCode == 13) {
        let toSearch = document.getElementById('productSearchStockInventario').value
        let element = document.getElementById('productSearchStockInventario')
        let estado = document.getElementById('checkestado')
        let img = '<div class="loading"><img src="/public/assets/img/loading.gif"></div>';
        $(".loadTable").html('')
        $(".loadTable").append(img)
        //console.log(toSearch);
        let formData = new FormData()
        formData.append('estado', (estado.checked ? 0 : 1))
        formData.append('porPagina', (document.querySelector('.porPaginaInventario') || {}).value || '20')
        formData.append("toSearch", toSearch)
        formData.append('stockFilter', obtenerStockFilter())
        fetch("/inventario/search/stock", {
            method: "POST",
            body: formData
        }).then(resp => resp.text())
            .then(resp => {
                $(".loadTable").html(resp)
                selectText(toSearch, element)
            })
    }

})
//Calcula el precio sugerido
$('#bodyContent').on("click", ".BtnCalcularSugerido", function (e) {
    let id = e.target.dataset.id
    let costo = document.getElementById(`costo_${id}`).value
    let unitario = document.getElementById(`unitario_${id}`).value
    let formData = new FormData()
    formData.append("id", id)
    formData.append("costo", costo)
    formData.append("unitario", unitario)
    fetch("/inventario/calcular/sugerido", {
        method: "POST",
        body: formData
    }).then(resp => resp.json())
        .then(resp => {
            let sugerido = document.getElementById(`sugerido_${id}`)
            let precioVenta = document.getElementById(`precioVenta_${id}`)
            if (precioVenta.value == "" || precioVenta.value == 0.00 || precioVenta.value == 0) {
                precioVenta.value = resp.precio_sugerido.toFixed(2)
            }
            sugerido.innerText = resp.precio_sugerido.toFixed(2)
            //console.log(sugerido.innerText);
        })

})
//DETECTA EL CLICK EN LA X PARA REMOVER IMAGEN DEL MODAL
$('#bodyContent').on("click", "#addProduct .imgContainerChildren span", function ({
    target
}) {
    removeItemFromDt(target, '#addProduct')
})
//Muestra imagenes desde la miniatura de la tabla
function abrirGaleriaProducto(elemento) {
    const el = elemento;
    const idProduct = el.dataset.idproductedit || "";
    const name = el.dataset.name || "Producto";
    let urls = (el.dataset.urls || "").split(",").map(function (u) { return u.trim(); }).filter(Boolean);
    const sinImagenes = urls.length === 0;
    $('#galleryShow .carousel-inner').html('');
    $('#galleryShow .carousel-indicators').html('');
    $('#galleryShow #galleryShowTitle').text(name);
    $('#galleryShow #galleryShowCount').text((sinImagenes ? "Sin imágenes cargadas" : urls.length + (urls.length === 1 ? " imagen" : " imágenes")) + (idProduct ? " · Código interno #" + idProduct : ""));
    $('#galleryShow .carousel-control-prev, #galleryShow .carousel-control-next').toggle(!sinImagenes && urls.length > 1);
    if (sinImagenes) {
        $('#galleryShow .carousel-inner').append('<div class="carousel-item active"><div class="gallery-empty"><i class="bi bi-images"></i><strong>Sin imágenes cargadas</strong><span>Podés agregar imágenes desde Editar producto.</span></div></div>');
    }
    urls.forEach(function (url, i) {
        const img = `
        <div class="carousel-item ${i === 0 ? 'active' : ''}">
            <img src="${escapeHtml(url)}" class="d-block w-100 gallery-image" alt="Imagen de ${escapeHtml(name)}">
        </div>`;
        const indicator = `<li data-target="#carouselIndicators" data-slide-to="${i}" class="${i === 0 ? 'active' : ''}"></li>`;
        $('#galleryShow .carousel-indicators').append(indicator);
        $('#galleryShow .carousel-inner').append(img);
    });
    $('#galleryShow').modal('show');
}

$('#bodyContent').on("click", ".SeeImgProduct", function (e) {
    e.preventDefault();
    abrirGaleriaProducto(this);
});
$('#bodyContent').on("keydown", ".SeeImgProduct", function (e) {
    if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        abrirGaleriaProducto(this);
    }
});

$("#bodyContent").on('click', '.btnSaveProductPrice', function (e) {
    saveProductPrice(e)
})
$("#bodyContent").on('click', '.addStockBtn', function (e) {
    let id = e.target.dataset.id
    addStock(id)
})
$("#bodyContent").on('click', '.addMinStockBtn', function (e) {
    let id = e.target.dataset.id
    addMinStock(id)
})

function refreshStock() {
    let img = '<div class="loading"><img src="/public/assets/img/loading.gif" alt="Loading..."></div>';
    let toSearch = document.getElementById('productSearchStockInventario')
    let estado = document.getElementById('checkestado')
    let formData = new FormData()
    formData.append('estado', (estado.checked ? 0 : 1))
        formData.append('porPagina', (document.querySelector('.porPaginaInventario') || {}).value || '20')
    formData.append('toSearch', toSearch.value)
    formData.append('stockFilter', obtenerStockFilter())
    $(".loadTable").html('')
    $(".loadTable").append(img)
    let url = '/inventario/refreshProductstock';
    fetch(url, {
        method: 'POST',
        body: formData
    })
        .then((result) => result.text())
        .then((html) => {
            $(".loadTable").html(html)
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
        });
}


function saveProductPrice(e) {
    let id = e.target.dataset.id
    let precioVenta = document.getElementById(`precioVenta_${id}`)
    let unitario = document.getElementById(`unitario_${id}`)
    let sugerido = document.getElementById(`sugerido_${id}`)
    let costo = document.getElementById(`costo_${id}`)
    let formData = new FormData()
    formData.append('venta', precioVenta.value)
    formData.append('costo', costo.value)
    formData.append('unitario', unitario.value)
    formData.append('sugerido', sugerido.innerText)
    formData.append('id', id)
    fetch("/inventario/saveProductPrice", {
        method: 'POST',
        body: formData
    })
        .then((resp) => resp.json())
        .then((resp) => {
            //console.log(resp);
            if (resp.error == '00000') {
                //refreshStock()
                Swal.fire({
                    position: 'top',
                    title: 'Producto Actualizado',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    timer: 2500
                })
            } else if (resp.error == 'ER001') {
                //on click on refreshj
                Swal.fire({
                    position: 'top',
                    title: resp.msg,
                    text: 'No tienes permisos para modificar el precio de venta, por favor comuniquese con un administrador para realizar esta accion',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    if (result.isConfirmed) {
                        refreshStock()
                    }
                  });

            }else{
                refreshStock()
                Swal.fire({
                    position: 'top',
                    title: resp.msg,
                    text: resp.errorData.errorMsg[2],
                    icon: 'error',
                    confirmButtonText: 'OK'
                })
            }
        })
}

function addStock(id) {
    Swal.fire({
        title: 'Ingrese la cantidad para Agregar al stock actual',
        input: 'number',
        inputAttributes: {
            autocapitalize: 'off'
        },
        showCancelButton: true,
        confirmButtonText: 'Agregar',
        showLoaderOnConfirm: true,
        preConfirm: (data) => {
            let formData = new FormData()
            formData.append('stock', (data.length == 0 ? 0 : data))
            formData.append('id', id)
            return fetch('/inventario/updateStock', {
                method: "POST",
                body: formData
            })
                .then(resp => resp.json()).then(resp => {
                    let stock = document.getElementById(`StockInner_${id}`)
                    let now = stock.innerText
                    stock.innerText = parseInt((data.length == 0 ? 0 : data)) + parseInt(now)
                    return resp
                })
                .catch(error => {
                    Swal.showValidationMessage(
                        `Request failed: ${error}`
                    )
                })
        },
    }).then((result) => {
        // refreshStock()
        if (result.value.error == "00000") {

            Swal.fire({
                position: 'top',
                title: `Stock Actualizado a ${result.value.newStock}`,
                icon: 'success',
                confirmButtonText: 'OK',
                timer: 2500
            })
        } else {
            //console.log(result.value);
            refreshStock()
            Swal.fire({
                position: 'top',
                title: 'Error al actualizar el stock',
                icon: 'error',
                confirmButtonText: 'OK'
            })
        }

    })
}

function addMinStock(id) {
    Swal.fire({
        title: 'Ingrese la cantidad minima del stock de este producto',
        input: 'number',
        inputAttributes: {
            autocapitalize: 'off'
        },
        showCancelButton: true,
        confirmButtonText: 'Agregar',
        showLoaderOnConfirm: true,
        preConfirm: (data) => {
            let formData = new FormData()
            formData.append('MinStock', (data.length == 0 ? 0 : data))
            formData.append('id', id)
            return fetch('/inventario/updateMinStock', {
                method: "POST",
                body: formData
            })
                .then(resp => resp.json()).then(resp => {
                    ////console.log(resp);
                    let MinStock = document.getElementById(`MinStockInner_${id}`)
                    MinStock.innerText = (data.length == 0 ? 0 : data)
                    return resp
                })
                .catch(error => {
                    Swal.showValidationMessage(
                        `Request failed: ${error}`
                    )
                })
        },
    }).then((result) => {
        if (result.value.error == "00000") {
            let MinStock = document.getElementById(`MinStockInner_${id}`)
            let Stock = document.getElementById(`StockInner_${id}`)
            let Min = parseInt(MinStock.innerText)
            let StockNow = parseInt(Stock.innerText)
            if (StockNow <= Min) {
                //console.log(StockNow);
                Stock.classList.add("text-danger")
                Stock.classList.remove("text-success")
            } else {
                Stock.classList.remove("text-danger")
                Stock.classList.add("text-success")
            }
            Swal.fire({
                position: 'top',
                title: 'Stock Actualizado',
                icon: 'success',
                confirmButtonText: 'OK',
                timer: 2500
            })
        } else {
            refreshStock()
            Swal.fire({
                position: 'top',
                title: 'Error al actualizar el stock',
                icon: 'error',
                confirmButtonText: 'OK'
            })
        }

    })
}

function agregarProducto(e) {
    if (!validarFormADD('#addProduct')) {
        let url = '/inventario/addproduct';
        let form = document.getElementById('AddProductForm')
        let formDatas = new FormData(form)
        let urls = []
        let dbs = ''
        $(".db_selected").each((i, element) => {
            if (element.checked)
                dbs += element.dataset.db + ";"
        })
        if (dbs.length == 0) {
            Swal.fire({
                position: 'top',
                title: "Selecciona una Tienda",
                icon: 'info',
                confirmButtonText: 'OK'
            })
            return
        }

        //Seleccionamos los COMBOS por Tienda
        let dbs_string = document.getElementById("dbs_product").value
        dbs_string = dbs_string.split(";")

        let dataCombos = ""
        dbs_string.forEach(db => {
            const catEl = document.getElementById(`addProduct_cbCategoria_${db}`) || document.getElementById('addProduct_cbCategoria');
            const catPreEl = document.getElementById(`addProduct_cbCategoriaPrecio_${db}`) || document.getElementById('addProduct_cbCategoriaPrecio');
            const tallaEl = document.getElementById(`addProduct_cbTalla_${db}`) || document.getElementById('addProduct_cbTalla');
            let cat = catEl ? catEl.value : '0';
            let catPre = catPreEl ? catPreEl.value : '0';
            let talla = tallaEl ? tallaEl.value : '0';
            dataCombos += `${db},${cat},${catPre},${talla};`
        });

        formDatas.append("urls", urls)
        formDatas.append("dbs", dbs.slice(0, -1))
        formDatas.append("combos", dataCombos.slice(0, -1))
        fetch(url, {
            method: 'POST',
            body: formDatas
        })
            .then((resp) => resp.json())
            .then((resp) => {
                //console.log(resp);
                if (resp.error == '0') {
                    Swal.fire({
                        position: 'top',
                        title: 'Producto Agregado',
                        text: resp.msg,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    })
                    $("#addProduct #addProduct_imageContainer").html('')
                    $("#addProduct #addProduct_txtcodigoBarra").val('')
                    loadTable(e, 1, "")
                } else if (resp.error == '2') {
                    $("#addProduct #addProduct_txtcodigoBarra").val('')
                    Swal.fire({
                        position: 'top',
                        title: "Codigo de barras",
                        text: resp.msg,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    })
                } else {
                    $("#addProduct #addProduct_txtcodigoBarra").val('')
                    Swal.fire({
                        position: 'top',
                        title: resp.msg,
                        text: resp.errorData.errorMsg[2],
                        icon: 'error',
                        confirmButtonText: 'OK'
                    })
                }
            })
            .catch((err) => {
                Swal.fire({
                    position: 'top',
                    title: 'Error!',
                    text: err,
                    icon: 'error',
                    confirmButtonText: 'Ok'
                })
                $("#addProduct #addProduct_txtcodigoBarra").val('')
            });
    }
}

function generarCodigo(e, modalId) {
    let url = '/inventario/generar/codigobarras';
    fetch(url, {
        method: 'POST',
    })
        .then((result) => result.json())
        .then((resp) => {
            $(`${modalId}_txtcodigoBarra `).val(resp.codigo)
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
        });
}

function loadTable(e, pagination, search = "") {
    let img = ` <div class = "loading"><img src ="/public/assets/img/loading.gif" ></div>`;
    let formData = new FormData()
    let url = document.getElementsByClassName('urlPagination')[0].dataset.url
    let estado = document.getElementById('checkestado')
    //console.log(url);
    formData.append('estado', (estado.checked ? 0 : 1))
        formData.append('porPagina', (document.querySelector('.porPaginaInventario') || {}).value || '20')
    formData.append('pagination', pagination)
    formData.append('toSearch', search)
    formData.append('stockFilter', obtenerStockFilter())
    //console.log("To search: " + search);
    $(".loadTable").html('')
    $(".loadTable").append(img)
    fetch(url, {
        method: 'POST',
        body: formData
    })
        .then((result) => result.text())
        .then((html) => {
            $(".loadTable").html(html)
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
        });
}

function removeImgAdd2({
    target
}, modalId) {
    let classes = $(target.classList)
    if (classes[1] == 'fade' || classes[0] == 'close' || classes[0] == 'closeBtn') {
        $(`${modalId}_imageContainer`).html('');
    }
}

function actualizarIvaProducto(modalId) {
    const prefix = String(modalId).replace(/^#/, "");
    const check = document.getElementById(prefix + "_iva");
    const valor = document.getElementById(prefix + "_iva_valor");
    if (!check || !valor) return;
    valor.disabled = !check.checked;
    const campo = valor.closest(".product-field");
    if (campo) campo.classList.toggle("is-disabled", !check.checked);
    if (check.checked) {
        valor.placeholder = "13";
        if (!valor.value) valor.value = "13";
    } else {
        valor.value = "";
        valor.placeholder = "No aplica";
    }
}

$(document).on("change", "#addProduct_iva, #EditProduct_iva", function () {
    const modalId = this.id.indexOf("addProduct") === 0 ? "#addProduct" : "#EditProduct";
    actualizarIvaProducto(modalId);
});
$(document).on("shown.bs.modal", "#addProduct, #EditProduct", function () {
    actualizarIvaProducto(this.id === "addProduct" ? "#addProduct" : "#EditProduct");
});

let productCatalogTimer = null;

function cerrarSugerenciasProducto(excepto) {
    document.querySelectorAll(".product-autocomplete .product-suggest").forEach(function (lista) {
        const contenedor = lista.closest(".product-autocomplete");
        if (excepto && contenedor === excepto) return;
        lista.classList.remove("show");
        lista.innerHTML = "";
    });
}

function cargarSugerenciasProducto(input) {
    const contenedor = input.closest(".product-autocomplete");
    if (!contenedor) return;
    const lista = contenedor.querySelector(".product-suggest");
    if (!lista) return;
    const campo = input.dataset.catalogo || "marca";
    const token = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const fd = new FormData();
    fd.append("campo", campo);
    fd.append("q", input.value.trim());
    fetch("/inventario/catalogos/producto", { method: "POST", headers: { "X-CSRF-Token": token }, body: fd })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
            const items = Array.isArray(resp.items) ? resp.items : [];
            if (!items.length) { cerrarSugerenciasProducto(); lista.innerHTML = ""; return; }
            lista.innerHTML = items.map(function (valor) {
                return '<button type="button" class="product-suggest-item" data-value="' + labelEsc(valor) + '">' + labelEsc(valor) + "</button>";
            }).join("");
            lista.classList.add("show");
        })
        .catch(function () { cerrarSugerenciasProducto(contenedor); });
}

$(document).on("focus input", ".product-autocomplete input", function () {
    const input = this;
    const contenedor = input.closest(".product-autocomplete");
    cerrarSugerenciasProducto(contenedor);
    clearTimeout(productCatalogTimer);
    productCatalogTimer = setTimeout(function () { cargarSugerenciasProducto(input); }, 180);
});

$(document).on("click", ".product-suggest-item", function (e) {
    e.preventDefault();
    const contenedor = this.closest(".product-autocomplete");
    const input = contenedor?.querySelector("input");
    if (!input) return;
    input.value = this.dataset.value || "";
    cerrarSugerenciasProducto();
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".product-autocomplete").length) cerrarSugerenciasProducto();
});

$(document).on("keydown", ".product-autocomplete input", function (e) {
    if (e.key === "Escape") cerrarSugerenciasProducto();
});

$(document).on("hidden.bs.modal", "#addProduct, #EditProduct", function () {
    cerrarSugerenciasProducto();
});

function productViewEsc(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (c) {
        return {"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c];
    });
}

$(document).on("click", ".ViewProductBtn", function () {
    const id = this.dataset.idproductedit;
    const modal = $("#viewProductModal");
    const contenido = document.getElementById("viewProductContent");
    if (!contenido) return;
    contenido.innerHTML = '<div class="product-view-loading"><span class="spinner-border spinner-border-sm"></span> Cargando producto...</div>';
    modal.modal("show");
    const fd = new FormData();
    fd.append("idproducto", id);
    fetch("/inventario/getProductById", { method: "POST", body: fd })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
            const d = resp && resp.data ? resp.data[0] : null;
            if (!d) throw new Error("Producto no encontrado");
            const imagen = (d.image_url || "").split(",")[0];
            const precio = function (v) { return "₡" + Number(v || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
            contenido.innerHTML = `
                <div class="product-view-layout">
                    <div class="product-view-image">
                        ${imagen ? '<img src="' + productViewEsc(imagen) + '" alt="' + productViewEsc(d.descripcion) + '">' : '<div class="product-view-noimg"><i class="bi bi-image"></i>Sin imagen</div>'}
                    </div>
                    <div class="product-view-body">
                        <div class="product-view-title"><h4>${productViewEsc(d.descripcion)}</h4><span>${productViewEsc(d.descripcion_short || "")}</span></div>
                        <div class="product-view-grid">
                            <div><span>Código</span><strong>${productViewEsc(d.codigo || "—")}</strong></div>
                            <div><span>CABYS</span><strong>${productViewEsc(d.cabys || "Sin asignar")}</strong></div>
                            <div><span>Categoría</span><strong>${productViewEsc(d.categoria || "—")}</strong></div>
                            <div><span>Marca / estilo</span><strong>${productViewEsc(d.marca || "—")} · ${productViewEsc(d.estilo || "—")}</strong></div>
                            <div><span>Talla</span><strong>${productViewEsc(d.talla_descripcion || d.talla || "—")}</strong></div>
                            <div><span>Stock / mínimo</span><strong>${Number(d.stock || 0)} / ${Number(d.min_stock || 0)}</strong></div>
                            <div><span>Precio de venta (sin IVA)</span><strong>${precio(d.precio_venta)}</strong></div>
                            <div><span>Costo (sin IVA)</span><strong>${precio(d.precio_costo)}</strong></div>
                            <div><span>IVA</span><strong>${Number(d.activado_iva) === 1 ? Number(d.iva || 0) + "%" : "Exento"}</strong></div>
                            <div><span>Estado</span><strong>${Number(d.estado) === 1 ? "Activo" : "Inactivo"}</strong></div>
                        </div>
                    </div>
                </div>`;
        })
        .catch(function (e) {
            contenido.innerHTML = '<div class="product-view-loading text-danger">' + productViewEsc(e.message) + "</div>";
        });
});

function validarFormADD(modalId) {
    let descripcion = $(modalId + "_descripcion").val()
    let descripcion_short = $(modalId + "_descripcion_short").val()
    let estilo = $(modalId + "_estilo").val()
    let marca = $(modalId + "_marca").val()
    let codigo = $(modalId + "_txtcodigoBarra").val()
    let cbTalla = $(modalId + "_cbTalla").children("option:selected").val()
    let cbCategoria = $(modalId + "_cbCategoria").children("option:selected").val()
    let cbCategoriaPrecio = $(modalId + "_cbCategoriaPrecio").children("option:selected").val()
    let cbDescuento = $(modalId + "_cbDescuento").children("option:selected").val()
    let iva = $(modalId + "_iva").prop("checked")
    let iva_valor = $(modalId + "_iva_valor").val()
    let validate = 0
    $(modalId + "_iva_valor").removeClass('is-invalid')
    $(modalId + "_descripcion").removeClass('is-invalid')
    $(modalId + "_descripcion_short").removeClass('is-invalid')
    $(modalId + "_estilo").removeClass('is-invalid')
    $(modalId + "_marca").removeClass('is-invalid')
    $(modalId + "_txtcodigoBarra").removeClass('is-invalid')
    $(modalId + "_cbTalla").removeClass('is-invalid')
    $(modalId + "_cbCategoria").removeClass('is-invalid')
    $(modalId + "_cbCategoriaPrecio").removeClass('is-invalid')
    $(modalId + "_cbDescuento").removeClass('is-invalid')

    if (iva && iva_valor == '') {
        $(modalId + "_iva_valor").addClass('is-invalid')
        validate = 1
    }
    if (descripcion == '') {
        $(modalId + "_descripcion").addClass('is-invalid')
        validate = 1
    }
    if (descripcion_short == '') {
        $(modalId + "_descripcion_short").addClass('is-invalid')
        validate = 1
    }
    if (estilo == '') {
        $(modalId + "_estilo").addClass('is-invalid')
        validate = 1
    }
    if (marca == '') {
        $(modalId + "_marca").addClass('is-invalid')
        validate = 1
    }
    if (codigo == '') {
        $(modalId + "_txtcodigoBarra").addClass('is-invalid')
        validate = 1
    }
    if (cbTalla == '0') {
        $(modalId + "_cbTalla").addClass('is-invalid')
        validate = 1
    }
    if (cbCategoria == '0') {
        $(modalId + "_cbCategoria").addClass('is-invalid')
        validate = 1
    }
    if (cbCategoriaPrecio == '0') {
        $(modalId + "_cbCategoriaPrecio").addClass('is-invalid')
        validate = 1
    }
    // if (cbDescuento == '0') {
    //     $(modalId + "_cbDescuento").addClass('is-invalid')
    //     validate = 1
    // }
    return validate

}



//**************************************************************************** */
//**************************************************************************** */
//*****           ****        ********             ****                 ****** */
//*****    ***********   *****   **********   ***************    ************* */
//*****    ***********   *******   ********   ***************    ************* */
//*****         ******   *******   ********   ***************    ************* */
//*****    ***********   *******   ********   ***************    ************* */
//*****    ***********   *******   ********   ***************    ************* */
//*****    ***********   *****   **********   ***************    ************* */
//*****           ****        ********             **********    ************* */
//**************************************************************************** */
//**************************************************************************** */


//SE EJECUTA AL PRESIONAR EDITAR EN ALGUN PRODUCTO
$('#bodyContent').on("click", "#EditProduct #EditProduct_generarCodigo", function (e) {
    e.preventDefault();
    generarCodigo(e, '#EditProduct')
})

//CARGA DATOS AL MODAL DE EDICION
$("#bodyContent").on("click", ".EditProductBtn", function (e) {
    miStorage = window.localStorage;
    miStorage.setItem('deleteUrls', '');
    resetInputImage(e, '#EditProduct')
    $(`#EditProduct #EditProduct_imageContainer`).html('')
    loadDataEditModal(e, '#EditProduct')
});
$("#bodyContent").on("click", "#EditProduct #EditProductFormBtn", function (e) {
    e.preventDefault()
    UpdateEditModal(e, '#EditProduct')

});
//DETECTA EL CLICK EN LA X PARA REMOVER IMAGEN DEL MODAL
$('#bodyContent').on("click", "#EditProduct .imgContainerChildren span", function ({
    target
}) {
    let hasUrl = $(target).data('hasurl')
    miStorage = window.localStorage;
    let data = miStorage.getItem('deleteUrls')
    data = (data == null ? '' : data)
    let datoString = (hasUrl == '1' ? $(target).data('url') : '')
    let newData = data + (data == '' ? datoString : `,${datoString}`)
    miStorage.setItem('deleteUrls', newData);
    removeItemFromDt(target, '#EditProduct')
})
//REMUEVE LA IMAGEN SELECCIONADA DEL DATA TRANSFER
function removeItemFromDt(target, modalId) {
    let url2 = $(target).data('url')
    let indexImg = $(target).data('index')
    let el = $(target).parent()
    //let filesImages = $(`${modalId}_filesImages`)
    dt.items.remove(indexImg)
    $(el).remove()
    DeleteTransferItem(modalId)
}

function DeleteTransferItem(modalId) {
    let filesImages = $(`${modalId}_filesImages`)[0] // selecciono el elemento como tal pero con la utilidad de usar jquery con dos ID
    let filesImageHidden = $(`${modalId}_filesImageHidden`)[0]
    let data = filesImages.files
    for (var i = 0; i < data.length; i++) {
        // dt.items.add(new File([], data))
        dt.items.add(new File([data[i]], data[i].name, {
            type: data[i].type,
            lastModified: new Date().getTime()
        }))
    }
    filesImageHidden.files = dt.files
}

function loadDataEditModal(e, modalId) {
    let id = $(e.target).data('idproductedit')

    ////console.log(e.target.dataset.idproductedit);
    let formDatas = new FormData()
    let filesImageHidden = $(`${modalId}_filesImageHidden`)[0]
    formDatas.append('idproducto', id)
    fetch('/inventario/getProductById', {
        method: 'POST',
        body: formDatas
    }).then((result) => result.json())
        .then((resp) => {
            ////console.log(resp);
            if (!resp.error) {
                let datos = resp.data[0]
                let id = datos.idproducto
                $(`${modalId}_imageContainer`).html('')
                $(`${modalId}_editIdProducto`).text(`Editar Producto #${id}`)
                $(`${modalId}_idproducto`).val(id)

                let urls = ''
                if (datos.image_url !== '') {
                    // $(`${modalId}_originalUrl`).val(datos.image_url)
                    urls = datos.image_url.split(',')
                    urls.map((image, index) => {
                        if (image !== '') {

                            let img = `<div class="imgContainerChildren imgWrapper shadow">
                            <span class="shadow-sm" data-hasurl='1' data-url="${image}" data-index="${index}">x</span>
                            <img src="${image}" />
                            </div>`;
                            $(`${modalId}_imageContainer`).append(img);
                        }
                    })
                }
                $(`${modalId}_descripcion`).val(datos.descripcion)
                $(`${modalId}_descripcion_short`).val(datos.descripcion_short)
                $(`${modalId}_cabys`).val(datos.cabys || '')
                $(`${modalId}_marca`).val(datos.marca)
                $(`${modalId}_estilo`).val(datos.estilo)
                $(`${modalId}_txtcodigoBarra`).val(datos.codigo)
                $(`${modalId}_editEstadoCheck`).prop('checked', (datos.estado == 1 ? true : false))

                if (datos.activado_iva == '1') {
                    $(`${modalId}_iva`).prop('checked', true)
                }
                $(`${modalId}_iva_valor`).val(datos.iva)
                actualizarIvaProducto(modalId)

                $(`${modalId}_cbTalla option`).each((i, option) => {
                    if ($(option).val() == datos.idtalla) {
                        $(option).prop("selected", true)
                    }
                })
                $(`${modalId}_cbCategoria option`).each((i, option) => {
                    if ($(option).val() == datos.idcategoria) {
                        $(option).prop("selected", true)
                    }
                })
                $(`${modalId}_cbCategoriaPrecio option`).each((i, option) => {
                    if ($(option).val() == datos.categoriaPrecio) {
                        $(option).prop("selected", true)
                    }
                })
                $(`${modalId}_cbDescuento option`).each((i, option) => {
                    if ($(option).val() == datos.iddescuento) {
                        $(option).prop("selected", true)
                    }
                })
                $(`${modalId}_cbOferta option`).each((i, option) => {
                    if ($(option).val() == datos.idOferta) {
                        $(option).prop("selected", true)
                    }
                })


                makeBlobFile(urls, modalId)
            } else {
                //console.log(resp);
            }
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
        });
    //  TransferInput(modalId)
}

function UpdateEditModal(e, modalId) {
    if (!validarFormADD(modalId)) {
        let form = $(`${modalId} #EditProductForm`)[0]
        //let form = document.getElementById('EditProductForm')
        let formData = new FormData(form)
        let urlsToDelete = localStorage.getItem('deleteUrls')
        formData.append("urlsToDelete", urlsToDelete)
        //  for (var value of formData.values()) {
        //      //console.log(value);
        //  }

        fetch("/inventario/updateProduct", {
            method: 'POST',
            body: formData
        }).then(resp => resp.json())
            .then(resp => {
                if (resp.error == "00000") {
                    // Swal.fire({
                    //     position: 'top',
                    //     title: 'Producto Actualizado',
                    //     icon: 'success',
                    //     confirmButtonText: 'OK'
                    // })
                } else {
                    Swal.fire({
                        position: 'top',
                        title: 'Error al actualizar el Producto',
                        text: resp.error + ": Codigo de barra duplicado",
                        icon: 'error',
                        confirmButtonText: 'OK'
                    })
                }
                $(`#EditProduct`).modal('toggle')
                let page = document.querySelector(".paginationBtn.active")
                let input = document.getElementById("productSearch").value
                loadTable(e, page.dataset.page, input)
            }).catch((err) => {
                //console.log('error en FETCH:', err);
                loadTable(e, 1, "")
            });
    }
}

//************END GROUP EDIT **********************************************************/


$("#bodyContent").on("change", "#addProduct_filesImages", function (e) {
    TransferInput('#addProduct')
});
$("#bodyContent").on("change", "#EditProduct_filesImages", function (e) {
    TransferInput('#EditProduct')
});
const dt = new DataTransfer()
/**
 * Se transfiere los input File al Input Principal y se añade la imagen al container pasado como
 * @param {string} modalId Main id del MODAL para no confundir con otros inputs de otros modals
 */
function TransferInput(modalId) {
    // //console.log('TransferInput Change');
    $(`${modalId}_imageContainer`).html('');
    let filesImages = $(`${modalId}_filesImages`)[0]
    let filesImageHidden = $(`${modalId}_filesImageHidden`)[0]
    let data = filesImages.files
    for (var i = 0; i < data.length; i++) {
        // dt.items.add(new File([], data))
        dt.items.add(new File([data[i]], data[i].name, {
            type: data[i].type,
            lastModified: new Date().getTime()
        }))
    }
    filesImageHidden.files = dt.files
    $(`${modalId}_filesImages`).val('')
    for (var i = 0; i < filesImageHidden.files.length; i++) {
        // //console.log(filesImageHidden.files[i]);
        let reader = new FileReader();
        reader.readAsDataURL(filesImageHidden.files[i]); // convert to base64 string
        let index = i
        reader.onload = function (e) {
            let image = e.target.result
            let img = `<div class="imgContainerChildren imgWrapper shadow">
            <span class="shadow-sm"  data-hasurl='0'  data-url="${image}" data-index="${index}">x</span>
            <img src="${image}" />
            </div>`;
            $(`${modalId}_imageContainer`).append(img);
        };

    }

    // //console.log(filesImageHidden);
}

function resetInputImage(e, modalId) {

    $(`${modalId}_filesImages`).val('')
    dt.clearData()
}

function makeBlobFile(urls, modalId) {
    if (urls !== '') {
        let filesImageHidden = $(`${modalId}_filesImageHidden`)[0]
        urls.map((url, i) => {
            fetch(urls[i])
                .then(res => res.blob())
                .then(blob => {
                    // let nameImg = makeid(3, blob.type);
                    let nameImg = GetFilename(url);
                    let long = (urls.length - 1)
                    //  dt.items.add(new File([blob], makeid(8), blob))
                    dt.items.add(new File([blob], nameImg, {
                        type: blob.type,
                        lastModified: new Date().getTime(),
                    }))
                    filesImageHidden.files = dt.files
                    // $(`${modalId} #imageContainer`).html('');
                })



        })

    }
}

function makeid(length, type) {
    let result = '';
    let characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let charactersLength = characters.length;
    for (let i = 0; i < length; i++) {
        result += characters.charAt(Math.floor(Math.random() * charactersLength));
    }
    let mime = type
    mime = mime.split('/')
    mime = 'image_' + result + '.' + mime[1]
    return mime.toLowerCase()
}

function GetFilename(url) {
    if (url) {
        var m = url.toString().match(/.*\/(.+?)\./);
        if (m && m.length > 1) {
            let mime = url.split('.')[1]
            return m[1] + '.' + mime;
        }
    }
    return "nothing";
}
$("#bodyContent").on("click", '.printToast', function (e) {
    let codigo = e.target.dataset.idproduct
    let producto = e.target.dataset.name
    let estilo = e.target.dataset.estilo
    let talla = e.target.dataset.talla
    let precio = e.target.dataset.precio
    let toPrint = localStorage.getItem("toPrint")
    let newJson = {
        codigo,
        producto,
        precio,
        estilo,
        talla,
        cantidad: 1

    }
    if (toPrint !== null) {
        toPrint = JSON.parse(toPrint)
        toPrint.push(newJson)
    } else {
        toPrint = []
        toPrint.push(newJson)
    }
    //console.log(estilo, talla);
    localStorage.setItem('toPrint', JSON.stringify(toPrint))
    Swal.fire({
        position: 'top',
        title: `${codigo} - ${producto}`,
        text: "Agregado a la cola de impresion",
        icon: 'success',
        confirmButtonText: 'OK',
        timer: 2500,
        timerProgressBar: true
    })
    $(this).first().parent().parent().parent().css({
        backgroundColor: '#2780e3'
    })
})
let labelProductos = [];

function labelEsc(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (c) {
        return {"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c];
    });
}

function actualizarContadorCola() {
    const toPrint = JSON.parse(localStorage.getItem("toPrint") || "[]") || [];
    const count = document.getElementById("labelQueueCount");
    if (count) count.innerText = toPrint.length + (toPrint.length === 1 ? " producto" : " productos");
    const empty = document.getElementById("labelQueueEmpty");
    if (empty) empty.style.display = toPrint.length ? "none" : "flex";
    const botonImprimir = document.getElementById("makePdfPrint");
    if (botonImprimir) botonImprimir.disabled = toPrint.length === 0;
}

function buscarProductoEtiqueta() {
    const input = document.getElementById("labelProductSearch");
    const contenedor = document.getElementById("labelProductResults");
    if (!input || !contenedor) return;
    const texto = input.value.trim();
    contenedor.innerHTML = '<div class="labels-empty"><span class="spinner-border spinner-border-sm"></span><span>Buscando productos...</span></div>';
    const fd = new FormData();
    fd.append("toSearch", texto);
    fd.append("initLimit", "1");
    fd.append("stockFilter", "all");
    fetch("/facturacion/search/product/ctrlq", { method: "POST", body: fd })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
            labelProductos = Array.isArray(resp.data) ? resp.data : [];
            if (!labelProductos.length) {
                contenedor.innerHTML = '<div class="labels-empty"><i class="bi bi-inbox"></i><span>No se encontraron productos.</span></div>';
                return;
            }
            contenedor.innerHTML = labelProductos.slice(0, 24).map(function (p, i) {
                const img = (p.image_url || "").split(",")[0];
                return `<div class="label-result">
                    <div class="label-result-img">${img ? '<img src="' + labelEsc(img) + '" alt="">' : '<i class="bi bi-image"></i>'}</div>
                    <div class="label-result-info"><strong>${labelEsc(p.descripcion)}</strong><small>${labelEsc(p.codigo)} · ${labelEsc(p.marca || "Sin marca")} · Stock ${Number(p.stock || 0)}</small></div>
                    <div class="label-result-price">${Number(p.precio_venta || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
                    <button type="button" class="btn btn-outline-primary labelAddBtn" data-index="${i}"><i class="bi bi-plus-lg"></i> Agregar</button>
                </div>`;
            }).join("");
        })
        .catch(function () {
            contenedor.innerHTML = '<div class="labels-empty"><span>No se pudo buscar productos.</span></div>';
        });
}

function agregarEtiquetaProducto(producto) {
    let toPrint = JSON.parse(localStorage.getItem("toPrint") || "[]") || [];
    const existente = toPrint.find(function (item) { return String(item.codigo) === String(producto.codigo); });
    if (existente) {
        existente.cantidad = Number(existente.cantidad || 1) + 1;
    } else {
        toPrint.push({
            codigo: producto.codigo,
            producto: producto.descripcion,
            precio: producto.precio_venta,
            estilo: producto.estilo || "—",
            talla: producto.talla || "—",
            cantidad: 1
        });
    }
    localStorage.setItem("toPrint", JSON.stringify(toPrint));
    getLocalStoreToPrint();
}

$("#bodyContent").on("click", "#labelProductSearchBtn", buscarProductoEtiqueta);
$("#bodyContent").on("keypress", "#labelProductSearch", function (e) {
    if (e.charCode === 13) { e.preventDefault(); buscarProductoEtiqueta(); }
});
$("#bodyContent").on("click", ".labelAddBtn", function () {
    const producto = labelProductos[Number(this.dataset.index)];
    if (producto) agregarEtiquetaProducto(producto);
});
$("#bodyContent").on("click", ".labelRemoveItem", function () {
    let toPrint = JSON.parse(localStorage.getItem("toPrint") || "[]") || [];
    toPrint.splice(Number(this.dataset.index), 1);
    localStorage.setItem("toPrint", JSON.stringify(toPrint));
    getLocalStoreToPrint();
});

$("#bodyContent").on("click", '#newQueque', function (e) {
    localStorage.removeItem('toPrint')
    $("#tbodyPrint").html("")
    actualizarContadorCola();
})
$("#bodyContent").on("change", '.inputPrintCantJson', function (e) {
    let toPrint = localStorage.getItem("toPrint")
    let cant = this.value
    let index = parseInt(this.dataset.index)
    //console.log(cant);
    toPrint = JSON.parse(toPrint)
    toPrint[index].cantidad = parseInt(cant)
    localStorage.setItem('toPrint', JSON.stringify(toPrint))
    //getLocalStoreToPrint()

})
$("#bodyContent").on("click", '#loadDataProduct', function (e) {
    getLocalStoreToPrint()
})
$("#bodyContent").on("click", '.disableProduct', function (e) {
    e.preventDefault()
    let disableProductEl = e.target
    let id = disableProductEl.dataset.enable
    let estado = parseInt(disableProductEl.dataset.estado)
    disableProduct(id, estado, e)
})
$("#bodyContent").on("click", '#makePdfPrint', function (e) {
    // fetch("/reportes/etiquetas", {
    //         method: "GET"
    //     }).then(resp => resp.text())
    //     .then(resp => //console.log(resp))
    printPDF()
})

function getLocalStoreToPrint() {
    $("#tbodyPrint").html("");
    let toPrint = [];
    try { toPrint = JSON.parse(localStorage.getItem("toPrint") || "[]") || []; } catch (e) { toPrint = []; }
    toPrint.forEach(function (item, i) {
        const row = `<tr>
            <td><span class="label-code">${labelEsc(item.codigo)}</span></td>
            <td><strong>${labelEsc(item.producto)}</strong></td>
            <td>${labelEsc(item.estilo || "—")}</td>
            <td>${labelEsc(item.talla || "—")}</td>
            <td class="text-center"><input class="form-control inputPrintCantJson label-qty" type="number" min="1" data-index="${i}" name="codigo_${labelEsc(item.codigo)}" value="${Number(item.cantidad || 1)}"></td>
            <td class="text-right"><button type="button" class="btn btn-sm btn-link text-danger labelRemoveItem" data-index="${i}" title="Quitar"><i class="bi bi-trash"></i></button></td>
        </tr>`;
        $("#tbodyPrint").append(row);
    });
    actualizarContadorCola();
}

function printPDF() {
    let toPrint = localStorage.getItem("toPrint")
    let cola = [];
    try { cola = JSON.parse(toPrint || "[]") || []; } catch (e) { cola = []; }
    if (!cola.length) return;
    let body = ''
    let headers = {
        "Content-Type": "application/json"
    }
    fetch("/reportes/etiquetas", {
        method: "POST",
        headers: headers,
        body: toPrint
    }).then(resp => resp.text())
        .then(resp => {
            let h = resp;
            let d = $("<div>").addClass("printContainer").html(h).appendTo("html");
            window.print();
            d.remove();
        })

}

function disableProduct(id, estado, e) {
    let msg = ['inhabilitado', 'habilitado']
    estado = estado == 0 ? 1 : 0
    let formData = new FormData()
    formData.append("id", id)
    formData.append("estado", estado)

    fetch("/inventario/update/product/estado", {
        method: 'POST',
        body: formData
    }).then(resp => resp.json())
        .then(resp => {
            if (resp.error == "00000") {
                loadTable(e, 1, "")
                Swal.fire({
                    position: 'top',
                    title: `Producto ${msg[estado]} correctamente`,
                    icon: 'success',
                    confirmButtonText: 'OK'
                })
            } else {
                loadTable(e, 1, "")
                Swal.fire({
                    position: 'top',
                    title: 'Error al actualizar estado',
                    text: `No se pudo actualizar el estado del Producto`,
                    icon: 'error',
                    confirmButtonText: 'OK'
                })
            }

        }).catch((err) => {
            //console.log('error en FETCH:', err);
            loadTable(e, 1, "")
        });

}


//NO BORRAR, SIRVE PARA CONVERTIR URLS CON FETCH EN FILES

// fetch(url)
// .then(res => res.blob())
// .then(blob => {
//     const file = new File([blob], 'dot.png', blob)
//     //console.log(file)
// })


