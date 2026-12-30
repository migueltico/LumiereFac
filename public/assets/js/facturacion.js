var _PAGA_CON = "";
var _FAC_REQUEST_ID = null;

// Token único por intento de factura. Si la respuesta se pierde y el cajero
// reintenta, el servidor reconoce el mismo token y NO crea otra factura.
function generarIdFactura() {
	if (window.crypto && typeof window.crypto.randomUUID === "function") {
		return window.crypto.randomUUID();
	}
	return (
		"fac-" +
		Date.now() +
		"-" +
		Math.random().toString(36).slice(2, 10)
	);
}

function obtenerIdFactura() {
	if (_FAC_REQUEST_ID) return _FAC_REQUEST_ID;
	_FAC_REQUEST_ID = generarIdFactura();
	return _FAC_REQUEST_ID;
}

function limpiarIdFactura() {
	_FAC_REQUEST_ID = null;
	localStorage.removeItem("fac_request_id");
}

let factEmptyObserver = null;

function actualizarEstadoTablaFactura() {
	const tbody = document.getElementById("appendItemRowProduct");
	const vacio = document.getElementById("factTableEmpty");
	if (!tbody || !vacio) return;
	const tieneFilas = tbody.children.length > 0;
	vacio.classList.toggle("d-none", tieneFilas);
	vacio.setAttribute("aria-hidden", tieneFilas ? "true" : "false");
}

function inicializarEstadoTablaFactura() {
	const tbody = document.getElementById("appendItemRowProduct");
	const vacio = document.getElementById("factTableEmpty");
	if (!tbody || !vacio) return;
	if (factEmptyObserver) {
		factEmptyObserver.disconnect();
	}
	factEmptyObserver = new MutationObserver(actualizarEstadoTablaFactura);
	factEmptyObserver.observe(tbody, { childList: true });
	actualizarEstadoTablaFactura();
}

document.addEventListener("pagina:cargada", function () {
	if (document.getElementById("appendItemRowProduct")) {
		inicializarEstadoTablaFactura();
	}
});

$("document").ready(function () {
	localStorage.setItem("fac_active_btn", 0);
	// El token vive solo en esta página: cada venta nueva recibe uno nuevo.
	localStorage.removeItem("fac_request_id");
	inicializarEstadoTablaFactura();
});
$("#bodyContent").on("click", "#rePrintFactBtn", function (e) {
	fetch("/facturacion/getlast/prints", {
		method: "POST",
	})
		.then((resp) => resp.text())
		.then((resp) => {
			let content = document.getElementById("contentSearchRePrintFac");
			content.innerHTML = resp;
		});
});

$("#bodyContent").on("click", ".getDataFacModal", function (e) {
	let formData = new FormData();
	let value = e.target.dataset.id;
	formData.append("fac", value);
	fetch("/facturacion/searchFacByNumberGeneral", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.text())
		.then((resp) => {
			let content = document.getElementById("reportDetalleContent");
			content.innerHTML = resp;
		});
});

$("#bodyContent").on("click", "#btnCambios_fac", function (e) {
	$("#rowsFactDetailsSearch").html("");
	$("#SearchFacModal").modal("toggle");
});
$("#bodyContent").on("click", "#btnAplicarDevolucion", function (e) {
	aplicarDevolucion();
});
$("#bodyContent").on("keypress", "#SearchFac_input", function (e) {
	if (e.keyCode == 13) {
		getFacData(this.value);
	}
});
$("#bodyContent").on("click", "#SearchFac_inputBtn", function (e) {
	getFacData(document.getElementById("SearchFac_input").value);
});
$("#bodyContent").on("keypress", "#searchProductOfertaEdit", function (e) {
	if (e.charCode == 13) {
		if (e.target.value.length > 0) {
			searchProductToOferta(
				e,
				"searchProductOfertaEdit",
				"ofertaRowsEditModal"
			);
		} else {
			Swal.fire({
				position: "top",
				title: "Falta codigo",
				text: "Debes ingresar el codigo de un producto",
				icon: "error",
				confirmButtonText: "OK",
				timer: 2500,
				timerProgressBar: true,
			});
		}
	}
});
$("#bodyContent").on("keypress", "#searchProductOfertaAdd", function (e) {
	if (e.charCode == 13) {
		if (e.target.value.length > 0) {
			searchProductToOferta(
				e,
				"searchProductOfertaAdd",
				"ofertaRowsModal"
			);
		} else {
			Swal.fire({
				position: "top",
				title: "Falta codigo",
				text: "Debes ingresar el codigo de un producto",
				icon: "error",
				confirmButtonText: "OK",
				timer: 2500,
				timerProgressBar: true,
			});
		}
	}
});
function searchProductToOferta(e, idSearch, idTbody) {
	let element = document.getElementById(idSearch);
	let toSearch = document.getElementById(idSearch).value;
	element.focus();
	element.setSelectionRange(0, toSearch.length);
	let resultCompare = existProductRowIntable(toSearch, idTbody);
	if (resultCompare == true) {
		let formData = new FormData();
		formData.append("codigo", toSearch);
		fetch("/admin/ofertas/getproduct", {
			method: "POST",
			body: formData,
		})
			.then((resp) => resp.text())
			.then((resp) => {
				if (resp != "0" && resp != "duplicado") {
					$(`#${idTbody}`).append(resp);
				} else {
					if (resp == "duplicado")
						Swal.fire({
							position: "top",
							title: `Producto`,
							text: `Este producto ya se encuentra en otra oferta.`,
							icon: "error",
							confirmButtonText: "OK",
							timer: 5000,
							timerProgressBar: true,
						});
				}
			});
	}
}
function existProductRowIntable(toSearch, idTable) {
	let body2 = document.getElementById(idTable);
	for (let item of body2.children) {
		let inner = item.children[0].innerText;
		if (toSearch.trim() == inner) {
			Swal.fire({
				position: "top",
				title: "El producto ya esta registrado",
				icon: "error",
				confirmButtonText: "OK",
				timer: 3500,
				timerProgressBar: true,
			});
			return item.children;
		}
	}
	return true;
}
function getProductsRowsOnTable(idTableBody) {
	let body2 = document.getElementById(idTableBody);
	let ids = "";
	for (let item of body2.children) {
		let inner = item.children[0].innerText;
		ids += inner + ",";
	}
	let products = ids.slice(0, -1);
	return products;
}

$("#bodyContent").on("click", ".delete_row_oferta", function (e) {
	let id = this.dataset.id;
	let row = document.getElementById(id);
	row.remove();
});
$("#bodyContent").on("click", ".delete_oferta_btn", function (e) {
	let id = this.dataset.id;
	let row = document.getElementById("oferta_" + id);

	let formData = new FormData();
	formData.append("idOferta", id);
	fetch("/admin/ofertas/deleteoferta", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.estado && resp.error == "00000") {
				row.remove();
				Swal.fire({
					position: "top",
					title: `Oferta`,
					text: `Oferta eliminada correctamente.`,
					icon: "success",
					confirmButtonText: "OK",
					timer: 5000,
					timerProgressBar: true,
				});
			} else {
				Swal.fire({
					position: "top",
					title: `Oferta`,
					text: `Ha ocurrido un problema al tratar de eliminar esta oferta.`,
					icon: "error",
					confirmButtonText: "OK",
					timer: 5000,
					timerProgressBar: true,
				});
			}
		});
});

$("#bodyContent").on("click", "#btnNewoferta", function (e) {
	document.getElementById("ofertas_AddOfertaForm").reset();
	let bodyTable = document.getElementById("ofertaRowsModal");
	bodyTable.innerHTML = "";
});
$("#bodyContent").on("click", ".edit_oferta_btn", function (e) {
	document.getElementById("ofertas_EditOfertaForm").reset();
	let bodyTable = document.getElementById("ofertaRowsEditModal");
	bodyTable.innerHTML = "";
	let idbtnEdit = document.getElementById("ofertas_add_btnEditOferta");
	idbtnEdit.dataset.id = "";
	let id = this.dataset.id;
	let formData = new FormData();
	formData.append("idOferta", id);
	fetch("/admin/ofertas/getofertasbyid", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.estado && resp.error == "00000") {
				let oferta = resp.data;
				let idbtnEdit = document.getElementById(
					"ofertas_add_btnEditOferta"
				);
				let nombre = document.getElementById("ofertas_edit_nombre");
				let cantidad = document.getElementById(
					"ofertas_edit_cantidad"
				);
				let tipoOferta = document.getElementById(
					"ofertas_edit_tipooferta"
				);
				let descuento = document.getElementById(
					"ofertas_edit_descuento"
				);
				let unica = document.getElementById("ofertas_edit_unica");
				let tbody = document.getElementById("ofertaRowsEditModal");
				nombre.value = oferta.nombreOferta;
				cantidad.value = oferta.cantidad;
				tipoOferta.value = oferta.productoOrlista;
				descuento.value = oferta.descuento;
				unica.checked = oferta.unica == 0 ? false : true;
				tbody.innerHTML = resp.htmlRows;
				idbtnEdit.dataset.id = oferta.idOferta;
			}
		});
});
$("#bodyContent").on("click", "#ofertas_add_btnAddOferta", function (e) {
	let formData = new FormData(
		document.getElementById("ofertas_AddOfertaForm")
	);
	let productos = getProductsRowsOnTable("ofertaRowsModal");
	formData.append("productos", productos);
	fetch("/admin/ofertas/addoferta", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error == "00000") {
				Swal.fire({
					position: "top",
					title: `Oferta`,
					text: `Oferta Agregada correctamente.`,
					icon: "success",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				}).then((result) => {
					if (result.isConfirmed) {
						$(`#ofertas_addOfertas`).modal("toggle");
						loadPage(null, "/admin/ofertas");
					}
				});
			} else {
				Swal.fire({
					position: "top",
					title: `Error`,
					text: `${JSON.stringify(resp.errorMsg)}`,
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
			}
		});
});
$("#bodyContent").on("click", "#ofertas_add_btnEditOferta", function (e) {
	let formData = new FormData(
		document.getElementById("ofertas_EditOfertaForm")
	);
	let idbtnEdit = document.getElementById("ofertas_add_btnEditOferta");
	let productos = getProductsRowsOnTable("ofertaRowsEditModal");
	formData.append("productos", productos);
	formData.append("idOferta", idbtnEdit.dataset.id);
	fetch("/admin/ofertas/updateoferta", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error == "00000") {
				let nombre = document.getElementById("ofertas_edit_nombre");
				let tipoOferta = document.getElementById(
					"ofertas_edit_tipooferta"
				);
				let descuento = document.getElementById(
					"ofertas_edit_descuento"
				);
				let unica = document.getElementById("ofertas_edit_unica");
				Swal.fire({
					position: "top",
					title: `Oferta`,
					text: `Oferta actualizada correctamente.`,
					icon: "success",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				}).then((result) => {
					if (result.isConfirmed) {
						$(`#ofertas_editOfertas`).modal("toggle");
						loadPage(null, "/admin/ofertas");
					}
				});
			} else {
				Swal.fire({
					position: "top",
					title: `Error`,
					text: `${JSON.stringify(resp.errorMsg)}`,
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
			}
		});
});

$("#bodyContent").on("change", ".inputCantFactRow", function (e) {
	validateInputCantRow(this);
});
$("#bodyContent").on("blur", ".inputCantFactRow", function (e) {
	validateInputCantRow(this);
});
$("#bodyContent").on("change", ".inputSelectRowFact", function (e) {
	calcAmountAllRowDevolution();
});

function aplicarDevolucion() {
	let rows = document.querySelector("#rowsFactDetailsSearch");
	let fac = document.querySelector("#idfacDevolucion").value;
	let childs = rows.children;
	let selecteds = [];
	let total = 0.0;
	for (const child of childs) {
		if (child.children[8].children[0].checked) {
			let totalRow = child.children[9].children[0].value;
			let rows = {
				idproducto: child.children[0].dataset.id,
				cant: child.children[7].children[0].value,
				total: totalRow,
			};
			total += parseFloat(totalRow);
			selecteds.push(rows);
		}
	}
	let fecha_max_devolucion = document.getElementById("fecha_max_devolucion");
	let json = {
		items: selecteds,
		fac: fac,
		fechaMax: fecha_max_devolucion.dataset.fecha,
		total,
	};
	//console.log(json)
	if (json.items.length == 0) return;
	let headers = {
		"Content-Type": "application/json",
	};
	fetch("/facturacion/agregar/devolucion", {
		method: "POST",
		headers: headers,
		body: JSON.stringify(json),
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (!resp || resp.estado !== true || resp.error) {
				Swal.fire({
					position: "top",
					title: "No se pudo aplicar la devolución",
					text: (resp && resp.error) || "La operación fue revertida.",
					icon: "error",
					confirmButtonText: "OK",
				});
				return;
			}
			// Solo se refresca la factura cuando el servidor confirmó la
			// transacción; si falló, no se muestra un saldo que no existe.
			getFacData(fac);
			Swal.fire({
				position: "top",
				title: `Devolucion aplicada correctamente`,
				icon: "success",
				confirmButtonText: "OK",
				timer: 3000,
				timerProgressBar: true,
			});
		})
		.catch(() => {
			Swal.fire({
				position: "top",
				title: "No se pudo aplicar la devolución",
				text: "No se confirmó la operación. Revisá la conexión e intentá de nuevo.",
				icon: "error",
				confirmButtonText: "OK",
			});
		});
}

function validateInputCantRow(input) {
	let max = parseInt(input.max);
	let value = parseInt(input.value);
	if (max >= value) {
		calcAmountAllRowDevolution();
	} else {
		Swal.fire({
			position: "top",
			title: `Cantidad maxima superada`,
			text: `La cantidad de ${input.value} Unidad${
				input.value > 1 ? "es" : ""
			} supera la cantidad de ${input.max} Unidad${
				input.max > 1 ? "es" : ""
			} facturada${input.max > 1 ? "s" : ""} del producto.`,
			icon: "error",
			confirmButtonText: "OK",
			// timer: 8000,
			// timerProgressBar: true
		});
		input.value = input.max;
	}
}

function calcAmountAllRowDevolution() {
	let rows = document.querySelector("#rowsFactDetailsSearch");
	let childs = rows.children;
	let totalSpan = document.getElementById("NewCreditTotal");
	let saldoActual_devolucion = document.getElementById(
		"saldoActual_devolucion"
	).innerHTML;
	let newTotal = 0.0;
	for (const child of childs) {
		if (child.children[8].children[0].checked) {
			let amountBack = 0.0;
			let totalRow = parseFloat(child.children[6].textContent);
			let cant = parseInt(child.children[2].dataset.realcant);
			let NewCant = parseFloat(child.children[7].children[0].value);
			amountBack = (totalRow / cant) * NewCant;
			// console.table([totalRow, cant, NewCant, amountBack])
			child.children[9].children[0].value = amountBack;
			newTotal += parseFloat(amountBack);
		} else {
			child.children[9].children[0].value = "0.00";
		}
	}
	if (newTotal > 0) {
		newTotal += parseFloat(saldoActual_devolucion);
		totalSpan.innerText = ConvertLabelFormat(newTotal);
		totalSpan.dataset.total = newTotal;
	} else {
		totalSpan.innerText = "0.00";
		totalSpan.dataset.total = "0.00";
	}
}

function formatDate(dateString, symbol, returnSymbol) {
	let dataArray = dateString.split(symbol);
	let returnDate = "";
	returnDate =
		dataArray[2] +
		returnSymbol +
		dataArray[0] +
		returnSymbol +
		dataArray[1];
	return returnDate;
}

function getFacData(fac) {
	let regex = "^[+]?([0-9]+(?:[0-9]*)?|[0-9]+)$";
	let resultRegex = fac.match(regex);
	if (resultRegex) {
		let formData = new FormData();
		formData.append("fac", fac);
		fetch("facturacion/consultar/factura", {
			method: "POST",
			body: formData,
		})
			.then((resp) => resp.json())
			.then((resp) => {
				if (resp !== null) {
					let idfacDevolucion =
						document.getElementById("idfacDevolucion");
					let fecha_max_devolucion = document.getElementById(
						"fecha_max_devolucion"
					);
					let fecha_venta_devolucion = document.getElementById(
						"fecha_venta_devolucion"
					);
					let saldoActual_devolucion = document.getElementById(
						"saldoActual_devolucion"
					);

					saldoActual_devolucion.innerText = resp.hasDevolution
						? resp.devolucion_details.Saldo
						: "0.00";
					fecha_venta_devolucion.innerText = resp.fechaFormat;
					fecha_max_devolucion.innerText = resp.fecha_final;
					fecha_max_devolucion.dataset.fecha = resp.fecha_final;
					let d1 = new Date(formatDate(resp.dateNow, "-", "-"));
					let d2 = new Date(
						formatDate(resp.fecha_final, "-", "-")
					);
					if (d1 > d2) {
						fecha_max_devolucion.style.color = "red";
					} else {
						fecha_max_devolucion.style.color = "blue";
					}
					let trs = "";
					idfacDevolucion.value = fac;
					resp.details.forEach((element, index) => {
						let cantidadModificada = ``;
						if (
							element.originalCant != undefined &&
							element.originalCant != element.cantidad
						) {
							cantidadModificada = `<strong style="color:red;">(${element.cantidad})</strong>`;
						}
						if (element.originalCant == undefined) {
							cantidadModificada = ``;
							element.originalCant = element.cantidad;
						}
						let row = `
                <tr id="ChangesRow_${element.idproducto}">
                    <td data-id="${element.idproducto}">${element.codigo}</td>
                    <td>${element.descripcion_short}</td>
                    <td data-realcant="${element.cantidad}">${
							element.originalCant
						} ${cantidadModificada}</td>
                    <td>${element.precio}</td>
                    <td class='text-center'>${element.descuento}%</td>
                    <td class='text-center'>${element.iva}%</td>
                    <td>${element.total}</td>
                    <td><input class="inputCantFactRow" style='text-align:center' ${
					element.cantidad == 0 ? "disabled" : ""
				} type="number" min='${
							element.cantidad > 0 ? 1 : 0
						}' max='${element.cantidad}' value='${
							element.cantidad > 0 ? 1 : 0
						}'></td>
                    <td class='text-center'><input class="inputSelectRowFact" type='checkbox' ${
					element.cantidad == 0 ? "disabled" : ""
				} data-codigo="${element.idproducto}" data-cantidad="${
							element.cantidad
						}" data-precio="${
							element.precio
						}" data-descuento="${
							element.descuento
						}" data-iva="${element.iva}" data-total="${
							element.total
						}" ></td>
                    <td><input style='text-align:center;max-width:80px' type="text" disabled value='0.00'></td>
                </tr>
                `;
						trs += row;
					});
					$("#rowsFactDetailsSearch").html(trs);
				} else {
					$("#rowsFactDetailsSearch").html("");
					Swal.fire({
						position: "top",
						title: `No existe`,
						text: `La factura #${fac} no se encuentra o no existe en la Base de datos. Por favor verifica e intenta de nuevo.`,
						icon: "error",
						confirmButtonText: "OK",
						// timer: 8000,
						// timerProgressBar: true
					});
				}
			});
	} else {
		$("#rowsFactDetailsSearch").html("");
		if (fac == "") {
			Swal.fire({
				position: "top",
				title: `Error`,
				html: `Por favor escriba el numero de la factura a consultar.`,
				icon: "error",
				confirmButtonText: "OK",
				// timer: 8000,
				// timerProgressBar: true
			});
		} else {
			Swal.fire({
				position: "top",
				title: `Error`,
				html: `La factura "<strong>${fac}</strong>" solo debe contener caracteres numericos.`,
				icon: "error",
				confirmButtonText: "OK",
				// timer: 8000,
				// timerProgressBar: true
			});
		}
	}
}

$("#bodyContent").on("change", "#ckCambios", function (e) {
	let groupCambiosBtn = document.getElementById("groupCambiosBtn");
	groupCambiosBtn.style.display = this.checked ? "block" : "none";
});

//SE EJECUTA AL PRESIONAR ENTER EN EL INPUT DE BUSQUEDA EN INVENTARIO
$("#bodyContent").on("change", ".cantInputFact", function (e) {
	let tr = $(e.target).parent().parent().children();
	RefreshCalcTotalRowPrice(tr, 0);
	getSubTotalAndTotal();
});
$("#bodyContent").on("click", ".btnDeleteRowTarjeta", function (e) {
	let id = this.dataset.id;
	let cb = document.getElementById("MultiTipoPagoFact");
	let allMonto = document.getElementsByClassName("tarjertaInputs_monto")[0];
	let rowtarjetas = document.getElementsByClassName("rowtarjetas");
	let totalFactAmount =
		document.getElementById("totalFactAmount").textContent;
	let amountsaldo =
		document.getElementById("totalFactAmount").dataset.amountsaldo;
	let row = document.getElementById(id);
	row.remove();
	if (!cb.checked) {
		if (rowtarjetas.length == 0) {
			allMonto.disabled = true;
			allMonto.value =
				localStorage.saldo != "false" &&
				localStorage.saldo != undefined
					? amountsaldo
					: totalFactAmount;
		}
	}
});
$("#bodyContent").on("click", "#addNewTarjeta", function (e) {
	let allMonto = document.getElementsByClassName("tarjertaInputs_monto")[0];
	let cb = document.getElementById("MultiTipoPagoFact");
	let d = new Date();
	let randID = "tarjeta_" + d.getTime() + "_" + Math.floor(Math.random() * 1000);
	let mainRow = document.createElement("div");
	mainRow.classList.add("rowtarjetas", "fac-tarjeta-extra-row");
	mainRow.id = randID;
	mainRow.innerHTML =
		'<div class="fac-field">' +
			'<label class="fac-field-label">Tarjeta</label>' +
			'<input type="text" class="form-control fac-field-input tarjertaInputs_tarjeta inputRowsTarjeta" maxlength="4" placeholder="Últimos 4 dígitos" data-id="' + randID + '">' +
		'</div>' +
		'<div class="fac-field">' +
			'<label class="fac-field-label">Monto</label>' +
			'<input type="text" class="form-control fac-field-input lbMontoToPay tarjertaInputs_monto inputRowsTarjetaMonto" id="tarjetaMonto_' + randID + '" value="0.00">' +
		'</div>' +
		'<button type="button" class="btn btnDeleteRowTarjeta" data-id="' + randID + '" aria-label="Quitar tarjeta">×</button>';
	let addrowtarjeta = document.getElementById("addrowtarjeta");
	let pagoContraEntrega = document.getElementById("pagoContraEntrega");
	if (!pagoContraEntrega.checked) {
		addrowtarjeta.appendChild(mainRow);
		if (!cb.checked) {
			allMonto.disabled = false;
			allMonto.value = "0.00";
		}
	}
});
$("#bodyContent").on("change", "#MultiTipoPagoFact", function (e) {
	multiState(e);
});

function multiState(e) {
	const MultipagoSwitch = document.getElementById("MultiTipoPagoFact");
	let rowtarjetas = document.querySelectorAll(".rowtarjetas");
	const InputSwitch = document.getElementsByClassName("fact_switchBtns");
	const InputRadio = document.getElementsByClassName("fact_rbRadiosBtns");
	let totalFactura = document.getElementById("totalFactAmount");
	const removeElements = (elms) => elms.forEach((el) => el.remove());
	removeElements(rowtarjetas);
	let btnApartado = document.getElementById("btnTypeApartado");
	$(".cardHeaderSwitch").removeClass("selectedMethodPay");
	$("#FacSendModal .card").removeClass("pago-card-seleccionado");
	let pagoContraEntrega =
		document.getElementById("pagoContraEntrega").checked;
	if (!pagoContraEntrega) {
		if (MultipagoSwitch.checked) {
			if (hasClass(btnApartado, "active")) {
				$(".lbMontoToPay").prop("disabled", false);
				$(".lbMontoToPay").val(
					roundUpToNearest100(
						totalFactura.dataset.amount.replace(",", "") / 3
					).toFixed(2)
				);
				for (let i = 0; i < InputSwitch.length; i++) {
					InputSwitch[i].checked = false;
					InputSwitch[i].style.display = "block";
					InputRadio[i].style.display = "none";
				}
			} else {
				$(".lbMontoToPay").prop("disabled", false);
				$(".lbMontoToPay").val("0.00");
				for (let i = 0; i < InputSwitch.length; i++) {
					InputSwitch[i].checked = false;
					InputSwitch[i].style.display = "block";
					InputRadio[i].style.display = "none";
				}
			}
		} else {
			if (hasClass(btnApartado, "active")) {
				//console.log(localStorage.saldo, localStorage.saldo != 'false' && localStorage.saldo != undefined)
				if (
					localStorage.saldo != "false" &&
					localStorage.saldo != undefined
				) {
					$(".lbMontoToPay").val(
						totalFactura.dataset.amountsaldo
					);
				} else {
					$(".lbMontoToPay").val(
						roundUpToNearest100(
							totalFactura.dataset.amount.replace(
								",",
								""
							) / 3
						).toFixed(2)
					);
				}
				$(".cardHeaderSwitch")
					.first()
					.addClass("selectedMethodPay");
				$(".fact_switchBtns input[type='checkbox").prop(
					"checked",
					false
				);
				$(".lbMontoToPay").prop("disabled", true);
				InputRadio[0].checked = true;
				for (let i = 0; i < InputSwitch.length; i++) {
					InputSwitch[i].checked = false;
					InputSwitch[i].style.display = "none";
					InputRadio[i].style.display = "block";
					MultipagoSwitch.style.display = "block";
				}
			} else {
				if (
					localStorage.saldo != "false" &&
					localStorage.saldo != undefined
				) {
					$(".lbMontoToPay").val(
						totalFactura.dataset.amountsaldo
					);
				} else {
					$(".lbMontoToPay").val(totalFactura.dataset.amount);
				}
				$(".cardHeaderSwitch")
					.first()
					.addClass("selectedMethodPay");
				$(".fact_switchBtns input[type='checkbox").prop(
					"checked",
					false
				);
				$(".lbMontoToPay").prop("disabled", true);
				InputRadio[0].checked = true;
				for (let i = 0; i < InputSwitch.length; i++) {
					InputSwitch[i].checked = false;
					InputSwitch[i].style.display = "none";
					InputRadio[i].style.display = "block";
					MultipagoSwitch.style.display = "block";
				}
			}
		}
	}
	if (!MultipagoSwitch.checked) {
		const radioSeleccionado = document.querySelector(
			"#FacSendModal .fact_rbRadiosBtns:checked"
		);
		if (radioSeleccionado) {
			const card = radioSeleccionado.closest(".card");
			if (card) $(card).addClass("pago-card-seleccionado");
		}
	}
}
$("#bodyContent").on("change", "#pagoContraEntrega", function (e) {
	let tr = document.getElementById("appendItemRowProduct");
	let Multi = document.getElementById("MultiTipoPagoFact").checked;
	let rowtarjetas = document.querySelectorAll(".rowtarjetas");
	let count = tr.getElementsByTagName("tr");
	const removeElements = (elms) => elms.forEach((el) => el.remove());
	removeElements(rowtarjetas);
	if (Multi && this.checked) {
		$(".lbMontoToPay").prop("disabled", true);
	} else {
		$(".lbMontoToPay").prop("disabled", false);
	}
	if (this.checked && count.length > 0) {
		$("#btnMakeFact").prop("disabled", false);
		$(".lbMontoToPay").prop("disabled", true);
		$(".lbMontoToPay").val("0.00");
	} else if (count.length > 0) {
		$("#btnMakeFact").prop("disabled", false);
		$(".lbMontoToPay").prop("disabled", false);
	} else {
		$("#btnMakeFact").prop("disabled", true);
	}
});
function validarStockAntesDeFacturar() {
	const problemas = [];
	$("#appendItemRowProduct tr.productRowFac").each(function () {
		const fila = $(this);
		const cantidad = parseInt(fila.find(".cantInputFact").val(), 10) || 0;
		const stock = parseInt(String(fila.children().eq(5).text()).replace(/[^0-9-]/g, ""), 10);
		const codigo = String(fila.children().eq(0).data("codigo") || fila.children().eq(0).text() || "").trim();
		const descripcion = String(fila.children().eq(1).text() || "").trim();
		const id = String(fila.children().eq(0).data("id") || "").trim();
		const nombre = codigo + (descripcion ? " - " + descripcion : "");
		if (!Number.isFinite(stock) || stock <= 0) {
			problemas.push({ id: id, codigo: codigo, descripcion: descripcion, stock: Number.isFinite(stock) ? stock : 0, cantidad: cantidad, texto: `<li><strong>${escapeHtml(nombre)}</strong>: no tiene stock disponible (stock: ${Number.isFinite(stock) ? stock : 0}).</li>` });
		} else if (cantidad > stock) {
			problemas.push({ id: id, codigo: codigo, descripcion: descripcion, stock: stock, cantidad: cantidad, texto: `<li><strong>${escapeHtml(nombre)}</strong>: pedís ${cantidad} pero solo hay ${stock}.</li>` });
		}
	});
	if (problemas.length === 0) return true;
	// Si el usuario puede agregar stock, llevar directo al modal del primer problema.
	if (typeof window.facStockAbrirModal === "function" && problemas[0].id) {
		if (window.facStockAbrirModal(problemas[0])) return false;
	}
	Swal.fire({
		position: "top",
		title: "No se puede facturar",
		html: `<div style="text-align:left"><p class="mb-2">Revisá estos productos antes de continuar:</p><ul class="mb-2 pl-3">${problemas.map(function (p) { return p.texto; }).join("")}</ul><small>Actualizá el inventario o quitá esos productos de la factura.</small></div>`,
		icon: "warning",
		confirmButtonText: "Entendido",
	});
	return false;
}

$("#bodyContent").on("click", "#PrintFactBtn", function (e) {
	let tr = document.getElementById("appendItemRowProduct");
	let count = tr.getElementsByTagName("tr");
	let Multi = document.getElementById("MultiTipoPagoFact");
	let clienteDatID = document.getElementById("fac_cliente_input");
	let fac_active_btn = localStorage.getItem("fac_active_btn");
	let canShowModal = true;
	// No reabrir el modal ni liberar el bloqueo mientras hay una factura
	// enviándose: eso permitía generar la misma venta dos veces.
	if (fac_active_btn == 1) {
		Swal.fire({
			position: "top",
			title: "Factura en proceso",
			text: "Ya se está generando una factura. Espere a que termine antes de volver a facturar.",
			icon: "warning",
			confirmButtonText: "OK",
		});
		return;
	}

	// Un solo token para todo el intento; se limpia al completar la venta.
	obtenerIdFactura();

	Multi.checked = false;
	multiState(e);

	if (count.length == 0) {
		Swal.fire({
			position: "top",
			title: "",
			text: "Asegurese de tener algun producto a facturar",
			icon: "error",
			confirmButtonText: "OK",
			timer: 2500,
			timerProgressBar: true,
		});
		$("#btnMakeFact").prop("disabled", true);
		canShowModal = false;
		return;
	}

	if (!validarStockAntesDeFacturar()) {
		canShowModal = false;
		return;
	}

	if (
		clienteDatID.dataset.cliente == "" ||
		clienteDatID.dataset.cliente == null ||
		clienteDatID.dataset.cliente == undefined
	) {
		Swal.fire({
			position: "top",
			title: "",
			text: "Asegurese de tener un cliente seleccionado",
			icon: "error",
			confirmButtonText: "OK",
			timer: 2500,
			timerProgressBar: true,
		});
		canShowModal = false;
		$("#btnMakeFact").prop("disabled", true);
		return;
	}
	//show modal
	if (canShowModal) {
		$("#FacSendModal").modal("show");
	}

	let btn_Envio = document.getElementById("btnTypeEnvio");
	let btnApartado = document.getElementById("btnTypeApartado");
	let btn_pagoContraEntrega = document.getElementById(
		"pagoContraEntregaContainer"
	);
	let pagoContraEntrega = document.getElementById("pagoContraEntrega");
	pagoContraEntrega.checked = false;
	$(".tarjertaInputs_tarjeta").val("");
	$(".transferenciaInputs_referencia").val("");
	$(".transferenciaInputs_banco").val("");
	$(".sinpeInputs_referencia").val("");
	$("#sinpeReferenciaPendiente").prop("checked", false);
	if (hasClass(btn_Envio, "active")) {
		btn_pagoContraEntrega.style.display = "block";
	} else {
		btn_pagoContraEntrega.style.display = "none";
	}

	let amount = document.getElementsByClassName("totalFactAmount")[0];
	let btn = document.getElementById("btnMakeFact");
	let amountFloat = parseFloat(amount.dataset.amount.replace(",", ""));
	if (amountFloat > 0.0) {
		$(btn).prop("disabled", false);
	} else {
		$(btn).prop("disabled", true);
	}
	if (hasClass(btnApartado, "active")) {
		$(".lbMontoToPay").prop("disabled", false);
		$(".lbMontoToPay").val(
			roundUpToNearest100(amountFloat / 3).toFixed(2)
		);
	} else {
		$(".lbMontoToPay").prop("disabled", true);
	}
});
$("#bodyContent").on("click", "#group_type_fac .tipo-opcion", function (e) {
	$("#group_type_fac .tipo-opcion").removeClass("active btn-primary btn-info").attr("aria-pressed", "false");
	$(this).addClass("active").attr("aria-pressed", "true");

	let cliente = document.getElementById("fac_cliente_input");
	let precioEnvioWrapper = document.getElementById("precioEnvioWrapper");
	let precioEnvio = document.getElementById("precioEnvio");
	let btnTypeLocal = document.getElementById("btnTypeLocal");
	let btnTypeEnvio = document.getElementById("btnTypeEnvio");
	let wrapperAbono = document.getElementById("ckAbonoSwWrapper");
	let ckAbonoSw = document.getElementById("ckAbonoSw");
	let apartadosWrapper = document.getElementById("apartadosWrapper");
	let btnTypeApartado = document.getElementById("btnTypeApartado");
	let abono = btnTypeApartado.classList.contains("active");
	let envio = btnTypeEnvio.classList.contains("active");
	precioEnvio.value = "0.00";
	if (envio) {
		precioEnvioWrapper.style.display = "block";
		precioEnvio.value = "0.00";
	} else {
		precioEnvioWrapper.style.display = "none";
		precioEnvio.value = "0.00";
		getSubTotalAndTotal();
	}
	if (abono) {
		wrapperAbono.style.display = "none";
	} else {
		wrapperAbono.style.display = "none";
		wrapperAbono.checked = false;
		ckAbonoSw.checked = false;
	}
	if (
		parseInt(cliente.dataset.idgenerico) ==
		parseInt(cliente.dataset.cliente)
	) {
		if (abono || envio) {
			$("#group_type_fac .tipo-opcion").removeClass("active btn-primary btn-info").attr("aria-pressed", "false");
			btnTypeLocal.classList.add("active");
			btnTypeLocal.setAttribute("aria-pressed", "true");
			wrapperAbono.style.display = "none";
			wrapperAbono.checked = false;
			precioEnvioWrapper.style.display = "none";
			precioEnvio.value = "0.00";
			getSubTotalAndTotal();
			Swal.fire({
				position: "top",
				title: "Tipo de venta requiere Cliente",
				text: "Debes seleccionar un cliente diferente",
				icon: "error",
				confirmButtonText: "OK",
				timer: 2500,
				timerProgressBar: true,
			});
		}
	}
});

function parseMontoFac(valor) {
	let texto = String(valor == null ? 0 : valor).trim().replace(/\s/g, "").replace(/[^0-9.,-]/g, "");
	if (texto === "") return 0;
	const ultimaComa = texto.lastIndexOf(",");
	const ultimoPunto = texto.lastIndexOf(".");
	if (ultimaComa >= 0 && ultimoPunto >= 0) {
		texto = ultimaComa > ultimoPunto
			? texto.replace(/\./g, "").replace(",", ".")
			: texto.replace(/,/g, "");
	} else if (ultimaComa >= 0) {
		const partes = texto.split(",");
		texto = partes.length === 2 && partes[1].length === 2
			? partes[0] + "." + partes[1]
			: texto.replace(/,/g, "");
	}
	const numero = parseFloat(texto);
	return Number.isFinite(numero) ? numero : 0;
}

function resetFactScreen() {
	if (typeof window.facBorradorLimpiar === "function") window.facBorradorLimpiar();
	localStorage.removeItem("saldo");
	localStorage.removeItem("ofertas");
	localStorage.setItem("fac_active_btn", 0);
	limpiarIdFactura();
	_PAGA_CON = "";
	$(`.modal-backdrop`).remove();
	$("#btnMakeFact").prop("disabled", false);
	loadPage(null, "facturacion/facturar");
}
/**
 * Facturar Inicio
 */
$("#bodyContent").on("click", "#btnMakeFact", function (e) {
	e.preventDefault();
	//desactiva boton para evitar doble facturacion
	$("#btnMakeFact").prop("disabled", true);
	//se setea en el localstorage el estado del boton de facturacion para evitar doble facturacion
	let fac_active_btn = localStorage.getItem("fac_active_btn");
	if (fac_active_btn == 1) {
		alert(
			"Ya se encuentra una factura en proceso, por favor evite el doble click al facturar"
		);
		return;
	} else {
		localStorage.setItem("fac_active_btn", 1);
	}

	const cb = document.getElementById("MultiTipoPagoFact");
	let btnTypeApartado = document.getElementById("btnTypeApartado");
	let PagoNormal = document.getElementById("pagoContraEntrega").checked;
	let isApartado = btnTypeApartado.classList.contains("active");
	PagoNormal = PagoNormal ? 0 : 1;
	const modalidadActual = typeof window.modalidadPagoEnvioActual === "function" ? window.modalidadPagoEnvioActual() : "contado";
	if (typeof window.validarPagaConEfectivo === "function" && !window.validarPagaConEfectivo()) {
		return;
	}
	if (modalidadActual === "abono") {
		const totalAbono = parseMontoFac(document.getElementById("totalFactAmount")?.dataset.amount || 0);
		let pagadoAbono = 0;
		if (cb.checked) {
			document.querySelectorAll("#FacSendModal .switchGroupAmount").forEach(function (sw) {
				if (!sw.checked) return;
				const input = document.querySelector("#FacSendModal ." + sw.dataset.inputval + "_monto");
				pagadoAbono += parseMontoFac(input ? input.value : 0);
			});
		} else {
			const radio = document.querySelector("#FacSendModal .fact_rbRadiosBtns:checked");
			if (radio) {
				const input = document.querySelector("#FacSendModal ." + radio.dataset.inputval + "_monto");
				pagadoAbono = parseMontoFac(input ? input.value : 0);
			}
		}
		if (totalAbono > 0 && Math.abs(pagadoAbono - totalAbono) <= 0.01) {
			Swal.fire({
				position: "top",
				title: "El abono cubre todo el total",
				text: "Para cobrar el total ahora, cambiá la forma de pago del envío a Contado.",
				icon: "warning",
				confirmButtonText: "Entendido",
			});
			resetFactBlockeo();
			return;
		}
	}
	if (modalidadActual === "contra_entrega" && !isApartado) {
		// Contra entrega no lleva métodos ni monto inicial.
		getProductsRowsForFac([], 0, false, "Unico");
		return;
	}
	//se valida si el multi pago esta activo
	if (cb.checked) {
		let method = PagoMultipleFac(PagoNormal, isApartado);

		if (method.state) {
			getProductsRowsForFac(
				method.methodsArray,
				PagoNormal,
				isApartado,
				"multiple"
			);
		}
	} else {
		let method = PagoUnicoFac();
		//let isOk = true

		// method.map(e => (e.state == false ? isOk = true : isOk = false))
		const modalidadRevision = typeof window.modalidadPagoEnvioActual === "function" ? window.modalidadPagoEnvioActual() : "contado";
		if (method[0] && method[0].state && !isApartado && modalidadRevision !== "abono" && modalidadRevision !== "contra_entrega") {
			const totalPagar = parseFloat(String(document.querySelector("#amountModalTitle")?.textContent || "0").replace(/[^0-9.,]/g, "").replace(/,/g, "")) || 0;
			const metodo = method[0].methods || {};
			let pagado = parseFloat(String(metodo.monto || 0).replace(/,/g, "")) || 0;
			if (metodo.hasMore) pagado += parseFloat(String(metodo.totalExtraCards || 0).replace(/,/g, "")) || 0;
			if (pagado + 0.10 < totalPagar) {
				Swal.fire({ position: "top", title: "El pago no cubre el total", text: "Completá el monto o elegí abono inicial.", icon: "error", confirmButtonText: "OK" });
				resetFactBlockeo();
				return;
			}
		}
		if (method[0].state) {
			getProductsRowsForFac(method, PagoNormal, isApartado, "Unico");
		} else if (PagoNormal.checked) {
		}
	}
});

function convertToFacNumber() {
	ConvertLabelFormat(111);
}

function getProductsRowsForFac(
	method,
	pagoContraEntrega,
	isApartado,
	tipoPago
) {
	let rows = document.getElementsByClassName("productRowFac");
	let amounts = document.getElementById("totalFactAmount").dataset.amount;
	let cliente = document.getElementById("fac_cliente_input");
	let idCliente = cliente.dataset.cliente;
	let nameCliente = cliente.value;
	let idVendedor =
		document.getElementById("InputVendedorFact").dataset.vendedor;
	let nameVendedor = document.getElementById("InputVendedorFact").value;
	let monto_envio = document.getElementById("precioEnvio").value;
	let itemsFac = [];
	let gran_subtotal = 0.0;
	let gran_subtotal_descuento = 0.0;
	let methodPay = method;
	let cantidadArticulos = 0;
	let ivaMonto = 0.0;
	for (let row of rows) {
		let id = row.children[0].dataset.id;
		let cod = row.children[0].dataset.codigo;
		let descripcion = row.children[1].textContent;
		let talla = row.children[2].textContent;
		let cantidad = parseInt(row.children[4].children[0].value);
		let iva =
			row.children[3].textContent > 0
				? row.children[3].textContent
				: 0;
		let precio = ConvertLabelFormat(
			parseFloat(row.children[6].textContent)
		);
		let subtotal = ConvertLabelFormat(
			parseFloat(row.children[8].textContent)
		);
		let total_iva = ConvertLabelFormat(
			parseFloat(row.children[9].textContent)
		);

		let descuento =
			row.children[7].textContent !== "N/A"
				? row.children[7].textContent
				: 0;
		cantidadArticulos += cantidad;
		let json = {
			cod,
			id,
			descripcion,
			talla,
			cantidad,
			iva: iva,
			descuento,
			precio,
			subtotal,
			total_iva,
		};
		gran_subtotal_descuento += parseFloat(row.children[8].textContent);
		gran_subtotal +=
			parseFloat(row.children[6].textContent) * parseInt(cantidad);
		itemsFac.push(json);
	}
	if (itemsFac.length == 0) {
		itemsFac = 0;
	}
	//comprueba si  existe en methods em tipo es igual a 'tarjeta' con un foreach
	let hasTarjeta = false;
	method.map((e) => {
		if (e.methods.tipo == "tarjeta") {
			hasTarjeta = true;
		}
	});
	let Okprint = document.getElementById("SendFactBoolean");
	let tipoVenta = parseInt($("#group_type_fac .active").data("tipo"));
	let totalAmountWithOutFormat = parseFloat(amounts.replace(",", ""));
	let iva = totalAmountWithOutFormat - gran_subtotal_descuento - monto_envio;
	let saldoUsed = parseFloat(localStorage.saldo);
	let inputSearchFacSaldo = document.getElementById(
		"inputSearchFacSaldo"
	).value;
	let inputFacNewSaldoNow = document.getElementById(
		"inputFacNewSaldoNow"
	).value;
	let finalJson = {
		items: itemsFac,
		total: amounts,
		subtotal_descuento: ConvertLabelFormat(gran_subtotal_descuento),
		descuento: ConvertLabelFormat(
			gran_subtotal - gran_subtotal_descuento
		), // precio sin descuento menos precio con descuento
		iva,
		idCliente: idCliente,
		nameCliente: nameCliente,
		idVendedor,
		nameVendedor,
		methodPay,
		cantidadArticulos,
		tipoVenta,
		monto_envio,
		firstAbono: isApartado,
		sendFac: Okprint.checked ? 1 : 0,
		estado: tipoVenta == 1 ? 1 : 0,
		hasPay: !!(pagoContraEntrega === 1 || pagoContraEntrega === true),
		modalidadPago: (typeof window.modalidadPagoEnvioActual === "function" ? window.modalidadPagoEnvioActual() : "contado"),
		hasSaldo:
			localStorage.saldo != "false" && localStorage.saldo != undefined
				? true
				: false,
		saldo:
			localStorage.saldo != "false" && localStorage.saldo != undefined
				? parseFloat(saldoUsed)
				: false,
		saldo_ref: inputSearchFacSaldo.trim(),
		new_saldo: inputFacNewSaldoNow.trim(),
		wasPayTarjeta: hasTarjeta,
		envio_persona: tipoVenta === 2 ? (document.getElementById("envioPersona")?.value || "") : "",
		envio_telefono: tipoVenta === 2 ? (document.getElementById("envioTelefono")?.value || "") : "",
		envio_direccion: tipoVenta === 2 ? (document.getElementById("envioDireccion")?.value || "") : "",
		envio_referencia: tipoVenta === 2 ? (document.getElementById("envioReferencia")?.value || "") : "",
		envio_notas: tipoVenta === 2 ? (document.getElementById("envioNotas")?.value || "") : "",
		requestId: obtenerIdFactura(),
	};
	mostrarResumenPago(finalJson);
}
let resumenPendiente = null;

function metodosPagoResumen(datos) {
	const salida = [];
	(datos.methodPay || []).forEach((entrada) => {
		const metodo = entrada && entrada.methods ? entrada.methods : entrada;
		if (!metodo || !metodo.tipo) return;
		salida.push({
			tipo: metodo.tipo,
			monto: metodo.monto,
			banco: metodo.banco || "",
			referencia: metodo.referencia || "",
			tarjeta: metodo.tarjeta || "",
			extraCards: metodo.extraCards || [],
		});
	});
	return salida;
}

function mostrarResumenPago(datos) {
	resumenPendiente = datos;
	const tipo = Number(datos.tipoVenta);
	const tipoTexto = tipo === 2 ? "Envío" : tipo === 3 ? "Apartado" : "Local";
	const caja = document.getElementById("id_caja_fac_input");
	const cliente = document.getElementById("fac_cliente_input");
	const lineasResumen = Array.isArray(datos.items) ? datos.items : [];
	const unidadesResumen = lineasResumen.reduce((total, item) => total + (Number(item.cantidad) || 0), 0);
	const metodos = metodosPagoResumen(datos).map((metodo) => {
		let detalle = "";
		if (metodo.tipo === "tarjeta") {
			detalle = metodo.tarjeta ? ` · Tarjeta ${escapeHtml(metodo.tarjeta)}` : "";
			if (metodo.extraCards.length) detalle += ` · ${metodo.extraCards.length} tarjeta(s) adicional(es)`;
		} else if (metodo.tipo === "transferencia") {
			detalle = ` · ${escapeHtml(metodo.banco || "Banco")}`;
			if (metodo.referencia) detalle += ` · Ref. ${escapeHtml(metodo.referencia)}`;
		} else if (metodo.tipo === "sinpe") {
			if (String(metodo.referencia).toUpperCase() === "PENDIENTE" || !metodo.referencia) {
				detalle = ' · <span class="badge badge-warning">Referencia pendiente</span>';
			} else {
				detalle = ` · Ref. ${escapeHtml(metodo.referencia)}`;
			}
		}
		const etiqueta = metodo.tipo === "sinpe" ? "SINPE" : metodo.tipo === "transferencia" ? "Transferencia" : metodo.tipo.charAt(0).toUpperCase() + metodo.tipo.slice(1);
		return `<li><strong>${escapeHtml(etiqueta)}:</strong> ₡${formatearMonto(metodo.monto || 0)}${detalle}</li>`;
	}).join("");
	const modalidadResumen = datos.modalidadPago || "contado";
	const pagosHtml = modalidadResumen === "contra_entrega"
		? '<span class="text-muted">Contra entrega · se cobra al recibir</span>'
		: (metodos ? `<ul class="fac-resumen-pagos mb-0">${metodos}</ul>` : '<span class="text-muted">Sin pago registrado</span>');
	const abonoPendienteHtml = modalidadResumen === "abono"
		? `<div class="fac-resumen-linea"><span>Modalidad</span><strong>Abono inicial</strong></div>`
		: "";
	const saldoHtml = datos.hasSaldo
		? `<div class="fac-resumen-linea"><span>Saldo a favor aplicado</span><strong>₡${formatearMonto(datos.saldo || 0)}</strong></div>
		   <div class="fac-resumen-linea"><span>Saldo restante</span><strong>₡${formatearMonto(datos.new_saldo || 0)}</strong></div>`
		: "";
	const pagaConResumen = typeof window.datosPagaConResumen === "function" ? window.datosPagaConResumen() : null;
	const pagaConHtml = (() => {
		if (!pagaConResumen || !pagaConResumen.activo || pagaConResumen.paga <= 0) return "";
		const vuelto = Number(pagaConResumen.vuelto) || 0;
		const etiquetaVuelto = vuelto < -0.009
			? "Falta"
			: (vuelto > 0.009 ? "Vuelto" : "Vuelto exacto");
		const valorVuelto = vuelto < -0.009 ? Math.abs(vuelto) : Math.max(0, vuelto);
		return `<div class="fac-resumen-linea fac-resumen-paga-con"><span>Paga con</span><strong>₡${formatearMonto(pagaConResumen.paga)}</strong></div>`
			+ `<div class="fac-resumen-linea fac-resumen-vuelto"><span>${etiquetaVuelto}</span><strong>₡${formatearMonto(valorVuelto)}</strong></div>`;
	})();
	const envio = Number(String(datos.monto_envio || 0).replace(",", "")) || 0;
	const subtotalConDescuento = Number(String(datos.subtotal_descuento || 0).replace(/,/g, "")) || 0;
	const descuento = Number(String(datos.descuento || 0).replace(/,/g, "")) || 0;
	const subtotalAntesDescuento = subtotalConDescuento + descuento;
	const html = `
		<div class="fac-resumen-cliente">
			<span><strong>Cliente:</strong> ${escapeHtml(datos.nameCliente || (cliente ? cliente.value : ""))}</span>
			<span><strong>Tipo:</strong> ${tipoTexto}</span>
			<span><strong>Caja:</strong> #${escapeHtml(caja ? caja.value : "")}</span>
		</div>
		<div class="fac-resumen-meta">
			<span><strong>${lineasResumen.length}</strong> línea${lineasResumen.length === 1 ? "" : "s"}</span>
			<span><strong>${unidadesResumen}</strong> unidad${unidadesResumen === 1 ? "" : "es"}</span>
		</div>
		<div class="fac-resumen-linea"><span>Subtotal</span><strong>₡${formatearMonto(subtotalAntesDescuento)}</strong></div>
		<div class="fac-resumen-linea"><span>Descuento</span><strong>${descuento > 0 ? "−₡" + formatearMonto(descuento) : "₡" + formatearMonto(0)}</strong></div>
		<div class="fac-resumen-linea"><span>IVA</span><strong>₡${formatearMonto(datos.iva || 0)}</strong></div>
		<div class="fac-resumen-linea"><span>Envío</span><strong>₡${formatearMonto(envio)}</strong></div>
		${saldoHtml}
		<div class="fac-resumen-total"><span>Total a cobrar</span><strong>₡${formatearMonto(datos.total || 0)}</strong></div>
		${pagaConHtml}
		${abonoPendienteHtml}
		<div class="fac-resumen-pago"><span>Forma de pago</span>${pagosHtml}</div>`;
	$("#facResumenContenido").html(html);
	$("#FacSendModal").modal("hide");
	$("#FacResumenModal").modal("show");
}

function liberarResumenPago() {
	resumenPendiente = null;
	resetFactBlockeo();
}

$(document).on("click", "#btnEditarResumenPago", function () {
	$("#FacResumenModal").modal("hide");
	liberarResumenPago();
	$("#FacSendModal").modal("show");
});
$(document).on("click", "#btnConfirmarResumenPago", function () {
	if (!resumenPendiente) return;
	const datos = resumenPendiente;
	resumenPendiente = null;
	$(this).prop("disabled", true);
	$("#FacResumenModal").modal("hide");
	$("#FacSendModal").modal("hide");
	printFact(datos);
	setTimeout(() => $("#btnConfirmarResumenPago").prop("disabled", false), 600);
});
$(document).on("hidden.bs.modal", "#FacResumenModal", function () {
	if (resumenPendiente) {
		liberarResumenPago();
		$("#FacSendModal").modal("show");
	}
});

function resetFactBlockeo() {
	let fac_active_btn = localStorage.getItem("fac_active_btn");
	if (fac_active_btn == 1) {
		localStorage.setItem("fac_active_btn", 0);
	}
	$("#btnMakeFact").prop("disabled", false);
}

function PagoUnicoFac() {
	let InputsRadio = document.querySelectorAll(".fact_rbRadiosBtns");
	for (let input of InputsRadio) {
		if (input.checked) {
			let inputClass = input.dataset.inputval;
			let result = verificaCamposPago(inputClass, false);
			if (result.state) {
				return [result];
			} else if (!result.campos) {
				Swal.fire({
					position: "top",
					title: "Campos Incompletos",
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
				resetFactBlockeo();
				return [result];
			} else if (result.methods.hasMore && !result.methods.total) {
				Swal.fire({
					position: "top",
					title: "Monto no coincide con total de factura",
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
				resetFactBlockeo();
				return [result];
			}
		}
	}
}

function PagoMultipleFac(hasPagoNormal, isApartado) {
	let montoToPay = document.getElementsByClassName("lbMontoToPay");
	let montoTotalFactura =
		document.getElementById("totalFactAmount").dataset.amount;
	let Allswitch = document.getElementsByClassName("switchGroupAmount");
	let sumaDeCamposTotal = 0.0;
	let result;
	let methodsArray = [];
	for (let switchItem of Allswitch) {
		if (switchItem.checked) {
			let itemId = switchItem.dataset.inputval;
			//console.log("CHECK", itemId);
			result = verificaCamposPago(itemId, true);
			if (result.state) {
				let monto = document.getElementsByClassName(
					`${itemId}_monto`
				)[0].value;

				let valor = monto;

				valor = valor.replace(",", "");
				valor = parseFloat(valor);
				if (result.methods.hasMore) {
					valor += result.methods.totalExtraCards;
				}
				//console.log("with Extra mount", valor);
				sumaDeCamposTotal =
					parseFloat(sumaDeCamposTotal) + parseFloat(valor);
				methodsArray.push(result);
			} else {
				methodsArray.push(result);
				Swal.fire({
					position: "top",
					title: "Campos Incompletos",
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
				resetFactBlockeo();
				return methodsArray;
			}
		}
	}
	if (
		localStorage.saldo !== undefined &&
		localStorage.saldo !== false &&
		localStorage.saldo !== "false"
	) {
		let newAmount = document.getElementById("amountModalTitle");
		parseInt(newAmount.innerText.replace(",", ""));
		montoTotalFactura = parseFloat(newAmount.innerHTML.replace(",", ""));
	}
	const totalFactura = parseFloat(String(montoTotalFactura).replace(/,/g, "")) || 0;
	const totalPagado = parseFloat(sumaDeCamposTotal) || 0;
	const totalCoincide = Math.abs(totalPagado - totalFactura) <= 0.01;
	const modalidadEnvio = typeof window.modalidadPagoEnvioActual === "function"
		? window.modalidadPagoEnvioActual()
		: "contado";
	if (modalidadEnvio === "contra_entrega") {
		return { state: true, methodsArray: [] };
	}
	if (modalidadEnvio === "abono") {
		if (totalPagado <= 0) {
			Swal.fire({ position: "top", title: "Ingresá el monto del abono", text: "El abono inicial debe ser mayor a cero.", icon: "error", confirmButtonText: "OK" });
			resetFactBlockeo();
			return methodsArray;
		}
		if (totalPagado > totalFactura + 0.01) {
			Swal.fire({ position: "top", title: "El abono supera el total", text: "Revisá el monto ingresado.", icon: "error", confirmButtonText: "OK" });
			resetFactBlockeo();
			return methodsArray;
		}
		if (Math.abs(totalPagado - totalFactura) <= 0.01) {
			Swal.fire({
				position: "top",
				title: "El abono cubre todo el total",
				text: "Para cobrar el total ahora, cambiá la forma de pago del envío a Contado.",
				icon: "warning",
				confirmButtonText: "Entendido",
			});
			resetFactBlockeo();
			return methodsArray;
		}
		return { state: true, methodsArray };
	}
	//get 3third part of amount
	let thirdPart = roundUpToNearest100(totalFactura / 3);
	let thirPartWithFormat = ConvertLabelFormat(thirdPart);

	//PAGO ES LO MISMO QUE PAGO CONTRA ENTREGA
	if ((totalCoincide && hasPagoNormal) || (!hasPagoNormal && !isApartado)) {
		return {
			state: true,
			methodsArray,
		};
	} else if (hasPagoNormal && isApartado) {
		//verificamos que el monto de apartado sea al menos el 1/3 del total
		if (totalPagado >= parseFloat(thirdPart)) {
			methodsArray = {
				state: true,
				methodsArray,
			};
		} else {
			methodsArray = {
				state: false,
				methodsArray,
			};
			Swal.fire({
				position: "top",
				title: `Se debe abonar al menos ${thirPartWithFormat} del total de la factura`,
				icon: "error",
				confirmButtonText: "OK",
				timer: 4500,
				timerProgressBar: true,
			});
			resetFactBlockeo();
		}
	} else {
		methodsArray = {
			state: false,
			methodsArray,
		};
		Swal.fire({
			position: "top",
			title: "Monto incorrecto",
			html: `Pagos: <strong>₡${formatearMonto(totalPagado)}</strong><br>Total: <strong>₡${formatearMonto(totalFactura)}</strong>`,
			icon: "error",
			confirmButtonText: "OK",
			timer: 3500,
		});
		resetFactBlockeo();
	}
	return methodsArray;
}
function roundUpToNearest100(num) {
	return Math.ceil(num / 100) * 100;
}
function verificaCamposPago(inputClass, multi) {
	switch (inputClass) {
		case "efectivoInputs":
			let Emonto = document.getElementsByClassName(
				`${inputClass}_monto`
			)[0].value;
			let withOutFormatMonto = Number(Emonto.replace(",", ""));

			if (Emonto.length > 0) {
				let methods = {
					tipo: "efectivo",
					monto: parseFloat(Emonto.replace(",", "")).toFixed(2),
					montoWithFormat: Emonto,
				};
				console.log(_PAGA_CON.length);
				_PAGA_CON +=
					_PAGA_CON.length > 0
						? `;Efectivo,${methods.monto}`
						: `Efectivo,${methods.monto}`;
				return {
					state: true,
					methods,
				};
			} else {
				return {
					state: false,
				};
			}
			break;
		case "tarjertaInputs":
			let pagoContraEntrega =
				document.getElementById("pagoContraEntrega").checked;
			let abono = btnTypeApartado.classList.contains("active");
			let Tmonto = document.getElementsByClassName(
				`${inputClass}_monto`
			)[0].value;
			let tarjeta = document.getElementsByClassName(
				`${inputClass}_tarjeta`
			)[0].value;
			let tarjetaIds =
				document.getElementsByClassName(`inputRowsTarjeta`);
			let rowtarjetas = document.getElementsByClassName("rowtarjetas");
			allLength = true;
			for (tarjetId of tarjetaIds) {
				if (tarjetId.value.length == 0) {
					allLength = false;
				}
			}

			// tarjetaMonto_
			let hasMore = rowtarjetas.length !== 0 ? true : false;
			let totalGroup = 0.0;
			Tmontolength = Tmonto.length > 0 ? true : false;
			tarjetalength = tarjeta.length > 0 ? true : false;
			if (pagoContraEntrega || abono) {
				Tmontolength = true;
				tarjetalength = true;
				allLength = true;
			}

			if (Tmonto.length > 0 && tarjeta.length > 0 && allLength) {
				let methods = {
					tipo: "tarjeta",
					monto: parseFloat(Tmonto.replace(",", "")).toFixed(2),
					tarjeta,
					montoWithFormat: Tmonto,
					hasMore,
				};
				if (hasMore) {
					let extras = [];

					let inputRowsTarjeta =
						document.getElementsByClassName(
							"inputRowsTarjeta"
						);
					for (tarjeta of inputRowsTarjeta) {
						//console.log("Rows value", tarjeta.value);
						let montoId = `tarjetaMonto_${tarjeta.dataset.id}`;
						let monto =
							document.getElementById(montoId).value;
						let withOutFormatMonto = parseFloat(
							monto.replace(",", "")
						).toFixed(2);
						totalGroup =
							totalGroup + parseFloat(withOutFormatMonto);
						//console.log(monto);
						let newTarjeta = {
							tipo: "tarjeta",
							tarjeta: tarjeta.value,
							monto: parseFloat(withOutFormatMonto),
							montoWithFormat: monto,
						};
						extras.push(newTarjeta);
					}
					methods.extraCards = extras;
					methods.totalExtraCards = totalGroup;
					//console.log("Set News tarjetas", methods);
				}

				if (hasMore) {
					let btnTypeApartado =
						document.getElementById("btnTypeApartado");
					let abono =
						btnTypeApartado.classList.contains("active");
					let amounts =
						document.getElementById("totalFactAmount").dataset
							.amount;
					let montoTarjetaId =
						document.getElementById("montoTarjetaId").value;
					amounts = amounts.replace(",", "");
					amounts = parseFloat(amounts);
					montoTarjetaId = montoTarjetaId.replace(",", "");
					montoTarjetaId = parseFloat(montoTarjetaId);
					totalGroup = totalGroup + montoTarjetaId;
					_PAGA_CON +=
						_PAGA_CON.length > 0
							? `;Tarjeta,${parseFloat(totalGroup).toFixed(
									2
							  )}`
							: `Tarjeta,${parseFloat(totalGroup).toFixed(
									2
							  )}`;
					if (
						amounts !== totalGroup &&
						!multi &&
						!abono &&
						!pagoContraEntrega
					) {
						return {
							state: false,
							methods,
							total: false,
							campos: true,
						};
					} else {
						return {
							state: true,
							methods,
							total: true,
							campos: true,
						};
					}
				} else {
					_PAGA_CON +=
						_PAGA_CON.length > 0
							? `;Tarjeta,${methods.monto}`
							: `Tarjeta,${methods.monto}`;
					return {
						state: true,
						methods,
						campos: true,
					};
				}
			} else {
				return {
					state: false,
					campos: false,
				};
			}
			break;
		case "transferenciaInputs":
			const bancoSelect = document.getElementsByClassName(
				`transferenciaInputs_banco`
			)[0];
			const BnSelected = bancoSelect ? bancoSelect.selectedIndex : -1;
			const bancoOption = bancoSelect && BnSelected >= 0 ? bancoSelect.options[BnSelected] : null;
			let banco = bancoOption ? String(bancoOption.text || "") : "";
			let referencia = document.getElementsByClassName(
				`${inputClass}_referencia`
			)[0].value.trim();
			let Trmonto = document.getElementsByClassName(
				`${inputClass}_monto`
			)[0].value;
			if (
				banco.length > 0 &&
				banco !== "Seleccione" &&
				referencia.length > 0 &&
				Trmonto.length > 0
			) {
				let methods = {
					tipo: "transferencia",
					monto: parseFloat(Trmonto.replace(",", "")).toFixed(2),
					banco,
					referencia,
					montoWithFormat: Trmonto,
				};
				_PAGA_CON +=
					_PAGA_CON.length > 0
						? `;Transferencia,${methods.monto}`
						: `Transferencia,${methods.monto}`;
				return {
					state: true,
					methods,
				};
			} else {
				return {
					state: false,
				};
			}
			break;
		case "sinpeInputs":
			let referenciaSinpe = document.getElementsByClassName(
				`${inputClass}_referencia`
			)[0].value.trim();
			let SinpeMonto = document.getElementsByClassName(
				`${inputClass}_monto`
			)[0].value;
			let sinpePendiente = document.getElementById("sinpeReferenciaPendiente")
				? document.getElementById("sinpeReferenciaPendiente").checked
				: false;
			if (
				SinpeMonto.length > 0 &&
				(referenciaSinpe.length > 0 || sinpePendiente)
			) {
				let methods = {
					tipo: "sinpe",
					monto: parseFloat(SinpeMonto.replace(",", "")).toFixed(2),
					referencia: referenciaSinpe.length > 0 ? referenciaSinpe : "PENDIENTE",
					sinpePendiente,
					montoWithFormat: SinpeMonto,
				};
				_PAGA_CON +=
					_PAGA_CON.length > 0
						? `;SINPE,${methods.monto}`
						: `SINPE,${methods.monto}`;
				return {
					state: true,
					methods,
				};
			} else {
				return {
					state: false,
				};
			}
			break;
	}
}

function printFact(datos) {
	// La revisión y confirmación ya se hicieron en el resumen previo.
	// No abrir un segundo diálogo después de confirmar.
	let headers = {
		"Content-Type": "application/json",
	};
	$("#btnMakeFact").prop("disabled", true);
	let Okprint = document.getElementById("SendFactBoolean");
	fetch("/facturacion/facturaVenta", {
		method: "POST",
		headers: headers,
		body: JSON.stringify(datos),
	})
		.then(async (resp) => {
			if (!resp.ok) {
				let detalle = "";
				try {
					const cuerpo = await resp.json();
					detalle = cuerpo && (cuerpo.detalle || cuerpo.msg) ? (cuerpo.detalle || cuerpo.msg) : "";
				} catch (error) { }
				throw new Error(detalle || ("HTTP " + resp.status));
			}
			return resp.text();
		})
		.then((resp) => {
			if (Okprint.checked) {
				$(`#FacSendModal`).modal("toggle");
				let h = resp;
				let d = $("<div>")
					.addClass("printContainer")
					.html(h)
					.appendTo("html");
				window.print();
				d.remove();
			} else {
				$(`#FacSendModal`).modal("toggle");
				Swal.fire({
					position: "top",
					title: "Factura",
					text: "Factura generada correctamente",
					icon: "success",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
				Okprint.checked = true;
				_PAGA_CON = "";
			}
			resetFactScreen();
		})
		.catch((error) => {
			// Si falla la red/el servidor se libera el bloqueo para
			// reintentar, reutilizando el mismo token de idempotencia.
			$("#btnMakeFact").prop("disabled", false);
			localStorage.setItem("fac_active_btn", 0);
			Swal.fire({
				position: "top",
				title: "No se pudo generar la factura",
				text: error && error.message
					? `La factura fue revertida: ${error.message}`
					: "No se confirmó la factura. Revisa la conexión e intenta de nuevo.",
				icon: "error",
				confirmButtonText: "OK",
			});
		});
}function habilitarBotonFac() {
	$("#btnMakeFact").prop("disabled", false);
	localStorage.setItem("fac_active_btn", 0);
	fac_active_btn = false;
}
function ReprintFact(fac) {
	let formData = new FormData();
	formData.append("fac", fac);
	fetch("/facturacion/reprintFact", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.text())
		.then((resp) => {
			//$(`#reimprimirModal`).modal('toggle')
			let h = resp;
			let d = $("<div>")
				.addClass("printContainer")
				.html(h)
				.appendTo("html");
			window.print();
			d.remove();

			//resetFactScreen()
		});
}
$("#bodyContent").on("click", ".execute_reprint", function (e) {
	let fac = e.target.dataset.fac;
	ReprintFact(fac);
});
$("#bodyContent").on("keypress", "#SearchReprintFac_input", function (e) {
	if (e.key == "Enter") {
		let formData = new FormData();
		let value = e.target.value;
		formData.append("fac", value);
		fetch("/facturacion/searchFacByNumber", {
			method: "POST",
			body: formData,
		})
			.then((resp) => resp.text())
			.then((resp) => {
				let content = document.getElementById(
					"contentSearchRePrintFac"
				);
				content.innerHTML = resp;
			});
	}
});
$("#bodyContent").on(
	"change",
	".fact_switchBtns input[type='checkbox']",
	function (e) {
		let check = e.target.checked;
		if (check) {
			$(this).parent().parent().parent().addClass("selectedMethodPay");
		} else {
			$(this)
				.parent()
				.parent()
				.parent()
				.removeClass("selectedMethodPay");
		}
	}
);

$("#bodyContent").on("blur", ".lbMontoToPay", function (e) {
	if (this.value == "") this.value = 0.0;
	e.preventDefault();
	this.value = parseFloat(this.value.replace(/,/g, ""))
		.toFixed(2)
		.toString()
		.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	//document.getElementById("display").value = this.value.replace(/,/g, "")
});

/////////Cambia el color del titulo del metodo de pago
$("#bodyContent").on("change", ".fact_rbRadiosBtns", function (e) {
	$(".fact_rbRadiosBtns").removeClass("selectedMethodPay");
	$(this).parent().parent().addClass("selectedMethodPay");
});

$("#bodyContent").on("click", ".cardHeaderSwitch", function (e) {
	// En el flujo nuevo, las tarjetas se cambian desde sus botones.
	if (document.querySelector("#FacSendModal .fac-pagos-panel")) return;
	const cb = document.getElementById("MultiTipoPagoFact");
	if (!cb.checked) {
		$(".cardHeaderSwitch").removeClass("selectedMethodPay");
		$(this).children().children().prop("checked", true);
		$(this).addClass("selectedMethodPay");
	} else {
		let label = $(this).children("div").find("label");
		if ($(this).hasClass("selectedMethodPay")) {
			$(this).removeClass("selectedMethodPay");
		} else {
			$(this).addClass("selectedMethodPay");
		}
		let check = $(this).find(".fact_switchBtns").find("input")[0];
		check.checked = !check.checked;
	}
});

function marcarTarjetaPagoSeleccionada(card) {
	if ($("#MultiTipoPagoFact").prop("checked")) return;
	card = card && card.jquery ? card[0] : card;
	if (!card) return;
	const radio = card.querySelector(".fact_rbRadiosBtns");
	if (!radio) return;
	radio.checked = true;
	$("#FacSendModal .cardHeaderSwitch").removeClass("selectedMethodPay");
	$(card).find(".cardHeaderSwitch").first().addClass("selectedMethodPay");
	$("#FacSendModal .card").removeClass("pago-card-seleccionado");
	$(card).addClass("pago-card-seleccionado");
}

$(document).on("shown.bs.modal", "#FacSendModal", function () {
	const card = document.querySelector("#FacSendModal .fact_rbRadiosBtns:checked");
	if (card) marcarTarjetaPagoSeleccionada(card.closest(".card"));
});
function activarMetodoPagoDesdeCampo(campo) {
	const card = campo.closest(".card");
	if (!card) return;
	if (!document.getElementById("MultiTipoPagoFact").checked) {
		marcarTarjetaPagoSeleccionada(card);
		return;
	}
	if (campo.closest(".fact_switchBtns")) return;
	const toggle = card.querySelector(".switchGroupAmount");
	if (toggle && !toggle.checked) {
		toggle.checked = true;
		$(toggle).trigger("change");
	}
}

$(document).on(
	"click focusin input",
	"#FacSendModal .card .form-control, #FacSendModal .card select, #FacSendModal .card input[type='checkbox'], #FacSendModal .card .custom-control-label, #FacSendModal .card .input-group-text",
	function () {
		activarMetodoPagoDesdeCampo(this);
	}
);
$(document).on("change", ".fact_switchBtns input[type='checkbox']", function () {
	const card = this.closest(".card");
	if (!card) return;
	$(card).toggleClass("pago-card-seleccionado", this.checked);
});
$(document).on("click", "#FacSendModal .cardHeaderSwitch", function () {
	if (document.querySelector("#FacSendModal .fac-pagos-panel")) return;
	if ($("#MultiTipoPagoFact").prop("checked")) return;
	marcarTarjetaPagoSeleccionada(this.closest(".card"));
});
$(document).on("change", "#FacSendModal .fact_rbRadiosBtns", function () {
	marcarTarjetaPagoSeleccionada(this.closest(".card"));
});

////////////////
$(window).keypress(function (e) {
	let FactMain = document.getElementById("bodyFactMain");
	if (e.charCode == 17 && e.ctrlKey == true && FactMain) {
		$("#paginationModal").html("");
		$("#contentSearchFac").html("");
		$("#SearchProductModal").modal("toggle");

		let element = document.getElementById("SearchProductInputCtrlQ");
		element.focus();
		SearchProductModalFact("", 1);
	}
});
$("#bodyContent").on("click", "#btnCodigoBarrasModal", function (e) {
	$("#paginationModal").html("");
	$("#contentSearchFac").html("");
	$("#SearchProductModal").modal("toggle");

	let element = document.getElementById("SearchProductInputCtrlQ");
	element.focus();
	SearchProductModalFact("", 1);
});
$("#bodyContent").on("blur", ".cantInputFact", function (e) {
	if (this.value < 1) {
		this.value = 1;
		let tr = $(e.target).parent().parent().children();
		RefreshCalcTotalRowPrice(tr, 0);
		getSubTotalAndTotal();
		Swal.fire({
			position: "top",
			title: "Error en la cantidad",
			text:
				"La cantidad no puede ser 0 o una cantidad negativa, se cambia cantidad a 1 UND de. " +
				tr[1].innerText,
			icon: "error",
			confirmButtonText: "OK",
		});
	}
});
$("#bodyContent").on("change", ".cantInputFact", function (e) {
	if (this.value < 1) {
		this.value = 1;
		let tr = $(e.target).parent().parent().children();
		RefreshCalcTotalRowPrice(tr, 0);
		getSubTotalAndTotal();
		Swal.fire({
			position: "top",
			title: "Error en la cantidad",
			text:
				"La cantidad no puede ser 0 o una cantidad negativa, se cambia cantidad a 1 UND. " +
				tr[1].innerText,
			icon: "error",
			confirmButtonText: "OK",
		});
	}
});
$("#bodyContent").on("change", ".cantInputFact", function () {
	const fila = $(this).closest("tr");
	const stock = parseInt(String(fila.children().eq(5).text()).replace(/[^0-9-]/g, ""), 10);
	const cantidad = parseInt(this.value, 10) || 0;
	if (Number.isFinite(stock) && (stock <= 0 || cantidad > stock)) {
		this.value = stock > 0 ? stock : 1;
		RefreshCalcTotalRowPrice(fila.children(), 0);
		getSubTotalAndTotal();
		const codigo = String(fila.children().eq(0).text() || "").trim();
		const descripcion = String(fila.children().eq(1).text() || "").trim();
		Swal.fire({
			position: "top",
			title: stock <= 0 ? "Producto sin stock" : "Cantidad mayor al stock",
			html: stock <= 0
				? `El producto <strong>${escapeHtml(codigo)} - ${escapeHtml(descripcion)}</strong> no tiene stock disponible.`
				: `El producto <strong>${escapeHtml(codigo)} - ${escapeHtml(descripcion)}</strong> solo tiene <strong>${stock}</strong> disponible(s).`,
			icon: "warning",
			confirmButtonText: "OK",
		});
	}
});

$("#bodyContent").on("keypress", "#ScanCode", function (e) {
	if (e.charCode == 13) {
		if (e.target.value.length > 0) {
			getProductFact(e);
		} else {
			Swal.fire({
				position: "top",
				title: "Falta codigo",
				text: "Debes ingresar el codigo de un producto",
				icon: "error",
				confirmButtonText: "OK",
				timer: 2500,
				timerProgressBar: true,
			});
		}
	}
});
function getRandom(min, max) {
	return Math.floor(Math.random() * (max - min) + min);
}
/**
 * *************************************************************************************
 * *************************************************************************************
 */

async function getProductFact(e) {
	let element = document.getElementById("ScanCode");
	let toSearch = document.getElementById("ScanCode").value;
	element.focus();
	element.setSelectionRange(0, toSearch.length);
	let resultCompare = existProductRow(toSearch);
	if (resultCompare == true) {
		let element = document.getElementById("productSearch");
		let formData = new FormData();
		formData.append("toSearch", toSearch);

		let data = await fetch("/facturacion/search/product", {
			method: "POST",
			body: formData,
		});
		let resp = await data.json();
		if (resp.data !== false) {
			let data = resp.data;
			if (data.stock <= 0) {
				const opcionesStock = {
					position: "top",
					title: "No se puede agregar: sin stock",
					html: `El producto <strong>${escapeHtml(data.codigo)} - ${escapeHtml(data.descripcion_short || data.descripcion || "")}</strong> tiene stock <strong>${escapeHtml(data.stock)}</strong>.<br>Actualizá el inventario antes de facturarlo.`,
					icon: "error",
					confirmButtonText: "OK",
				};
				if (document.getElementById("facStockModal") && typeof window.facStockAbrirModal === "function") {
					opcionesStock.showDenyButton = true;
					opcionesStock.denyButtonText = "Agregar stock";
					opcionesStock.showCancelButton = true;
					opcionesStock.cancelButtonText = "Cerrar";
				}
				Swal.fire(opcionesStock).then(function (resultado) {
					if (resultado.isDenied && typeof window.facStockAbrirModal === "function") {
						window.facStockAbrirModal({ id: data.idproducto, codigo: data.codigo, descripcion: data.descripcion_short || data.descripcion || "", stock: data.stock });
					}
				});
				return;
			}
			let oferta;
			// si oferta id exites
			if (data.idOferta > 0) {
				//Obtengo la info de la oferta
				oferta = await getOferta(data.idOferta);
				console.log(oferta);
				//verifico si existe alguna oferta registrada
				let jsonOferta = localStorage.getItem("ofertas");
				//si existe alguna oferta registrada agrego verifico si ya existe y si se puede stackear
				if (jsonOferta) {
					// se parsea
					jsonOferta = JSON.parse(jsonOferta);
					//valido si existe el ID de la oferta en la lista de ofertas registradas en localstorage
					let resutl = jsonOferta.id.some(
						(e) => e == data.idOferta
					);
					// valido si es true o false, si existe la oferta
					if (resutl) {
						//asignamos el ID de la oferta repetida para verificar los siguientes pasos
						let id = `oferta_${data.idOferta}`;
						if (jsonOferta[id]["unica"] == 0) {
							//asigno la cantidad maxima actual a variable
							let aumentarMaxima =
								jsonOferta[id]["cantidadMaximaActual"];

							//valido si la cantidad es por cada producto en la lista o solo por la oferta
							if (jsonOferta[id]["productoOrlista"] == 1) {
								//consigo la canstidad de productos
								let totalCodigos =
									jsonOferta[id]["productosID"]
										.length;
								//agrego a la cantidad maxima la cantidad por oferta X cantidad de productos
								jsonOferta[id]["cantidadMaximaActual"] =
									parseInt(aumentarMaxima) +
									parseInt(oferta.cantidad) *
										totalCodigos;
							} else if (
								jsonOferta[id]["productoOrlista"] == 2
							) {
								// solo por oferta
								//actualizo la cantidad maxima suamandole el valor de la cantidad de oferta
								jsonOferta[id]["cantidadMaximaActual"] =
									parseInt(aumentarMaxima) +
									parseInt(oferta.cantidad);
							}
						}
						localStorage.setItem(
							"ofertas",
							JSON.stringify(jsonOferta)
						);
					} else {
						//Ya existen ofertas pero la actual hay que agregarla

						let productosCodigo = oferta.productos.split(",");

						//se agrega el ID y los nuevos datos de la oferta
						jsonOferta["id"] = [
							...jsonOferta.id,
							oferta.idOferta,
						];
						jsonOferta[`oferta_${oferta.idOferta}`] = {
							...oferta,
						};
						jsonOferta[`oferta_${oferta.idOferta}`][
							"productosID"
						] = productosCodigo;
						jsonOferta[`oferta_${oferta.idOferta}`][
							"cantidadUsadaActual"
						] = 0;
						jsonOferta[`oferta_${oferta.idOferta}`][
							"cantidadMaximaActual"
						] =
							oferta.productoOrlista == 1
								? parseInt(oferta.cantidad) *
								  productosCodigo.length
								: oferta.cantidad;

						localStorage.setItem(
							"ofertas",
							JSON.stringify(jsonOferta)
						);
					}
				} else {
					jsonOferta = {
						id: [oferta.idOferta],
					};
					let productosCodigo = oferta.productos.split(",");
					let totalCodigos = productosCodigo.length;
					jsonOferta[`oferta_${oferta.idOferta}`] = {
						...oferta,
					};
					jsonOferta[`oferta_${oferta.idOferta}`][
						"productosID"
					] = productosCodigo;
					jsonOferta[`oferta_${oferta.idOferta}`][
						"cantidadUsadaActual"
					] = 0;
					jsonOferta[`oferta_${oferta.idOferta}`][
						"cantidadMaximaActual"
					] =
						oferta.productoOrlista == 1
							? parseInt(oferta.cantidad) * totalCodigos
							: oferta.cantidad;

					localStorage.setItem(
						"ofertas",
						JSON.stringify(jsonOferta)
					);
				}
			} else {
				oferta = false;
			}

			let hasProductoOferta = verificarProductoOferta(data.codigo);
			if (hasProductoOferta != undefined && hasProductoOferta.estado) {
				data.descuento = parseInt(hasProductoOferta.descuento);
				data.descuento_descripcion =
					"Oferta id:" + hasProductoOferta.id;
			} else {
				hasProductoOferta = {
					estado: false,
					descuento: null,
				};
			}
			let descuento =
				data.descuento == null ? "N/A" : data.descuento + "%";
			let des_descuento =
				data.descuento_descripcion == null
					? "Sin Descuento"
					: data.descuento_descripcion;
			let precios = calcTotalRowPrice(
				data.precio_venta,
				data.descuento == null ? 0 : data.descuento,
				data.activado_iva == 0 ? 0 : data.iva
			);
			let randnum = getRandom(10, 10000);

			let row = /*html*/ `
                        <tr class="productRowFac ${
						data.descuento == null ? "trNotDiscount" : ""
					}" id="itemRowProduct_${
				data.idproducto
			}_${randnum}"  data-hasoferta="${
				hasProductoOferta.estado ? 1 : 0
			}">
                            <td scope="row" data-oferta="${
							hasProductoOferta.estado ? 1 : 0
						}" data-codigo="${data.codigo}" data-id="${
				data.idproducto
			}" data-toggle="tooltip"data-placement="bottom" title="${
				data.idproducto
			}">${data.codigo}</td>
                            <td scope="row">${
							hasProductoOferta.estado
								? "(- OFERTA " + data.idOferta + "-)"
								: ""
						} ${data.descripcion_short} | ${data.marca}</td>
                            <td scope="row">${data.talla}</td>
                            <td scope="row">${
							data.activado_iva == 0 ? 0 : data.iva
						}</td>
                            <td scope="row" data-oferta="${
							oferta.idOferta
						}"><input type="number" min="1" ${
				hasProductoOferta.estado ? 'max="1" disabled' : ""
			} class="cantInputFact" id="id_${
				data.idproducto
			}" style="width: 43px !important;text-align:center" name="" id="" value="1"  data-oferta="${
				oferta.idOferta
			}"></td>
                            <td scope="row">${data.stock}</td>
                            <td scope="row" ${
							data.precio_venta < 1
								? 'style="color:red;"'
								: ""
						}>${data.precio_venta}</td>
                            <td scope="row" ${
							data.descuento == null
								? 'class="tdNotDiscount"'
								: ""
						} data-toggle="tooltip" data-descuento="${
				data.descuento == null ? 0 : data.descuento
			}" data-placement="bottom" title="${des_descuento}">${descuento}</td>
                            <td scope="row" class="productRowFac_subtotal">${
							precios[0]
						}</td>
                            <td scope="row" class="productRowFac_total">${
							precios[1]
						}</td>
                            <td scope="row"><button class="btn btn-danger removeItemProductBtn" data-id="${
							data.idproducto
						}" data-rand="${randnum}" data-oferta="${
				oferta.idOferta == undefined && hasProductoOferta.estado
					? hasProductoOferta.id
					: oferta.idOferta
			}">X</button></td>
                        </tr>
            `;
			$("#appendItemRowProduct").append(row);
			getSubTotalAndTotal();
		} else {
			Swal.fire({
				position: "top",
				title: resp.msg,
				text: resp.errorData.errorMsg[2],
				icon: "error",
				confirmButtonText: "OK",
			});
		}
	} else {
		RefreshCalcTotalRowPrice(resultCompare, 1);
		getSubTotalAndTotal();
	}
	getSubTotalAndTotal();
}
function verificarProductoOferta(codigo) {
	let jsonOferta = localStorage.getItem("ofertas");
	jsonOferta = JSON.parse(jsonOferta);

	if (jsonOferta) {
		let result;
		jsonOferta.id.map((e) => {
			let id = `oferta_${e}`;
			let idnum = e;
			let producto = jsonOferta[id]["productosID"];
			producto.map((cod) => {
				if (cod == codigo) {
					if (
						jsonOferta[id]["cantidadUsadaActual"] <
						jsonOferta[id]["cantidadMaximaActual"]
					) {
						jsonOferta[id]["cantidadUsadaActual"] =
							parseInt(
								jsonOferta[id]["cantidadUsadaActual"]
							) + 1;
						localStorage.setItem(
							"ofertas",
							JSON.stringify(jsonOferta)
						);
						result = {
							estado: true,
							descuento: jsonOferta[id]["descuento"],
							id: idnum,
						};
					}
				}
			});
		});
		return result;
	} else {
		return { estado: false };
	}
}
function updateOferta(idOferta, deleteOferta, cant, idRowDelete) {
	let check = "check_" + idOferta;
	if (check == "check_undefined" || check == "check_") {
		return;
	}

	if (!deleteOferta) {
		let jsonOferta = localStorage.getItem("ofertas");
		//si existe alguna oferta registrada agrego verifico si ya existe y si se puede stackear
		// se parsea
		jsonOferta = JSON.parse(jsonOferta);

		//valido si existe el ID de la oferta en la lista de ofertas registradas en localstorage
		let result = jsonOferta.id.some((e) => e == idOferta);
		//asigno la cantidad maxima actual a variable
		if (result) {
			let id = `oferta_${idOferta}`;
			if (jsonOferta[id]["unica"] == 1) {
				//valido si la cantidad es por cada producto en la lista o solo por la oferta
				if (jsonOferta[id]["productoOrlista"] == 1) {
					// cantidad por cada producto en la oferta
					//consigo la canstidad de productos
					let totalCodigos =
						jsonOferta[id]["productosID"].length;
					//agrego a la cantidad maxima la cantidad por oferta X cantidad de productos
					jsonOferta[id]["cantidadMaximaActual"] =
						parseInt(jsonOferta[id].cantidad) * totalCodigos;
				} else if (jsonOferta[id]["productoOrlista"] == 2) {
					// solo por oferta
					//actualizo la cantidad maxima suamandole el valor de la cantidad de oferta
					jsonOferta[id]["cantidadMaximaActual"] = parseInt(
						jsonOferta[id].cantidad
					);
				}

				localStorage.setItem("ofertas", JSON.stringify(jsonOferta));
			} else {
				//si pueden repertirse la misma oferta
				//valido si la cantidad es por cada producto en la lista o solo por la oferta
				if (jsonOferta[id]["productoOrlista"] == 1) {
					//consigo la canstidad de productos
					let totalCodigos =
						jsonOferta[id]["productosID"].length;
					//agrego a la cantidad maxima la cantidad por oferta X cantidad de productos
					jsonOferta[id]["cantidadMaximaActual"] =
						parseInt(jsonOferta[id].cantidad) *
						totalCodigos *
						parseInt(cant);
				} else if (jsonOferta[id]["productoOrlista"] == 2) {
					// solo por oferta
					//actualizo la cantidad maxima suamandole el valor de la cantidad de oferta
					jsonOferta[id]["cantidadMaximaActual"] =
						parseInt(jsonOferta[id].cantidad) *
						parseInt(cant);
				}

				localStorage.setItem("ofertas", JSON.stringify(jsonOferta));
			}
		}
	} else {
		let row_delete = document.getElementById(idRowDelete);
		let jsonOferta = localStorage.getItem("ofertas");
		// se parsea
		jsonOferta = JSON.parse(jsonOferta);
		let id = `oferta_${idOferta}`;
		if (row_delete.dataset.hasoferta == 1 && id != "oferta_undefined") {
			jsonOferta[id]["cantidadUsadaActual"] =
				parseInt(jsonOferta[id]["cantidadUsadaActual"]) - 1;
			localStorage.setItem("ofertas", JSON.stringify(jsonOferta));
			return;
		}
		if (id != "oferta_undefined") {
			//si existe alguna oferta registrada agrego verifico si ya existe y si se puede stackear

			jsonOferta.id.map((e, i) => {
				if (e == idOferta) {
					jsonOferta.id.splice(i, 1);
				}
			});
			delete jsonOferta[id];
			localStorage.setItem("ofertas", JSON.stringify(jsonOferta));
		}
	}
}

async function getOferta(id) {
	try {
		let formData = new FormData();
		formData.append("idOferta", id);
		let data = await fetch("/admin/ofertas/getofertasbyid", {
			method: "POST",
			body: formData,
		});
		let oferta = await data.json();
		if (oferta.estado && oferta.error == "00000") {
			return oferta.data;
		} else {
			return false;
		}
	} catch (error) {
		console.log(error);
		return false;
	}
}

function ConvertLabelFormat(amountValue) {
	let valor = amountValue;
	valor = valor
		.toFixed(2)
		.toString()
		.replace(/\B(?=(\d{3})+(?!\d))/g, ",");

	return valor;
}

function roundHundred(value, rd1, rd2) {
	// return Math.round(value / rd1) * rd2
	return value;
}
$("#bodyContent").on("click", ".removeItemProductBtn", function (e) {
	removeItemProduct(
		e.target.dataset.id,
		e.target.dataset.oferta,
		e.target.dataset.rand
	);
});

function removeItemProduct(id, idOferta, rand) {
	updateOferta(idOferta, true, 0, `itemRowProduct_${id}_${rand}`);
	$(`#itemRowProduct_${id}_${rand}`).remove();
	getSubTotalAndTotal();
}
//total
function pintarResumenSaldo(activo, datos) {
  const bloque = document.getElementById("facturaSummarySaldo");
  if (!bloque) return;
  if (!activo) {
    bloque.hidden = true;
    return;
  }
  const fc = (v) => "\u20a1" + Number(v || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  const ref = (document.getElementById("inputSearchFacSaldo")?.value || "").trim();
  set("facturaSummaryTotalVenta", fc(datos.total));
  set("facturaSummarySaldoMonto", "\u2212" + fc(datos.saldoUsado));
  set("facturaSummarySaldoRef", ref ? " \u00b7 Factura #" + ref : "");
  const filaRestante = document.getElementById("facturaSummaryRestanteFila");
  if (filaRestante) filaRestante.hidden = !(datos.saldoRestante > 0);
  set("facturaSummarySaldoRestante", fc(datos.saldoRestante));
  bloque.hidden = false;
}

function getSubTotalAndTotal() {
  let monto_envio = document.getElementById("precioEnvio").value;
  let inputFacSaldoNow = document.getElementById("inputFacSaldoNow").value;
  let inputFacNewSaldoNow = document.getElementById("inputFacNewSaldoNow");
  let total = parseFloat(monto_envio);
  let cantRow = 0;
  $(".productRowFac .productRowFac_total").each((i, element) => {
    let amount = $(element).text();
    total += parseFloat(amount);
    cantRow++;
  });
  $("#CantidadFooterFact").text(`Cantidad de Lineas: ${cantRow}`);

  let saldoDisponible = parseFloat(inputFacSaldoNow) || 0;
  let haySaldo = localStorage.saldo != "false" && localStorage.saldo != undefined && saldoDisponible > 0;
  let totalLessSaldo = total;
  let saldoUsed = 0;
  let saldoRestante = 0;
  if (haySaldo) {
    // Se aplica como maximo el total de la venta. Antes, cuando el saldo era
    // igual al total, el monto aplicado quedaba en 0 y no se descontaba.
    saldoUsed = Math.min(saldoDisponible, total);
    totalLessSaldo = Math.max(0, total - saldoUsed);
    saldoRestante = Math.max(0, saldoDisponible - saldoUsed);
    inputFacNewSaldoNow.value = saldoRestante.toFixed(2);
    // Con productos guardamos lo realmente aplicado; sin productos se
    // conserva el saldo disponible para cuando se agreguen.
    if (total > 0) {
      localStorage.saldo = saldoUsed.toFixed(2);
    }
  } else {
    inputFacNewSaldoNow.value = "0.00";
  }

  let numRound = roundHundred(total, 5, 5);
  let newFormat = ConvertLabelFormat(numRound);
  let numRoundSaldo = roundHundred(totalLessSaldo, 5, 5);
  let newFormatSaldo = ConvertLabelFormat(numRoundSaldo);

  // El numero grande muestra lo que realmente paga el cliente.
  $("#totalFactAmount").text(haySaldo ? newFormatSaldo : newFormat);
  $("#totalFactAmount").attr("data-amount", newFormat);
  $("#totalFactAmount").attr("data-amountsaldo", newFormatSaldo);

  if (haySaldo) {
    $(".lbMontoToPay").val(newFormatSaldo);
    $("#amountModalTitle").text(newFormatSaldo);
  } else {
    $(".lbMontoToPay").val(newFormat);
    $("#amountModalTitle").text(newFormat);
  }

  pintarResumenSaldo(haySaldo, {
    total: numRound,
    saldoUsado: saldoUsed,
    saldoRestante: saldoRestante,
  });
}

function calcTotalRowPrice(precio, descuento, iva) {
	let descuentoPorcent = parseFloat(descuento / 100);
	let ivaPorcent = parseFloat(iva / 100);
	let precioVentaSub = parseFloat(
		precio - parseFloat(precio * descuentoPorcent)
	);
	let TotaliVa = 0;
	if (iva == 0) {
		TotaliVa = parseFloat(precioVentaSub);
	} else {
		TotaliVa = parseFloat(
			precioVentaSub + parseFloat(precioVentaSub * ivaPorcent)
		);
	}

	return [precioVentaSub.toFixed(2), TotaliVa.toFixed(2)];
}

function RefreshCalcTotalRowPrice(tds, sum) {
	let cant = $(tds[4]).children().val();
	let total = parseInt(cant) + parseInt(sum);
	let precio = parseFloat($(tds[6]).text());
	let descuento = tds[7].dataset.descuento;
	let descuento_porcentaje = 0;
	let monto_reducir = 0;
	let totalAll = 0;
	if (descuento > 0) {
		descuento_porcentaje = parseFloat(descuento / 100);
	}
	monto_reducir = parseFloat(precio) * parseFloat(descuento_porcentaje);
	precio -= monto_reducir;
	totalAll = parseFloat(precio) * parseInt(total);

	$(tds[4]).children("input").val(total);
	$(tds[8]).text(totalAll.toFixed(2));
	let ivaPercent = parseInt($(tds[3]).text(), 10) || 0;
	let iva = ivaPercent / 100;
	let iva_sum = parseFloat(totalAll * iva);
	let newTotal = parseFloat(totalAll + iva_sum);
	$(tds[9]).text(newTotal.toFixed(2));
	updateOferta(tds[4].dataset.oferta, false, parseInt(cant) + parseInt(sum));
}

function existProductRow(toSearch) {
	let body2 = document.getElementById("appendItemRowProduct");
	let children;
	let stop = false;
	if (body2.children.length > 0) {
		for (let item of body2.children) {
			let inner = item.children[0].innerText;

			if (toSearch == inner) {
				if (item.children[0].dataset.oferta == 1) {
					stop = true;
				} else {
					children = item.children;
					stop = false;
				}
			} else {
				stop = true;
			}
		}
		return stop ? true : children;
	} else {
		return true;
	}
}
/**
 * *************************************************************************************
 * *************************************************************************************
 */

$("#bodyContent").on("change", "#descuentosSelect", function (e) {
	let descuento = this.value;
	let tds = document.getElementsByClassName("tdNotDiscount");
	let trs = document.getElementsByClassName("trNotDiscount");
	for (td of tds) {
		td.dataset.descuento = descuento;
		td.textContent = descuento + "%";
	}
	for (tr of trs) {
		RefreshCalcTotalRowPrice($(tr).children(), 0);
	}
	getSubTotalAndTotal();
});
$("#bodyContent").on("change", "#canDiscountFac", function (e) {
	let descuentos = document.getElementById("descuentosSelect");
	let tds = document.getElementsByClassName("tdNotDiscount");
	let trs = document.getElementsByClassName("trNotDiscount");
	if (this.checked) {
		descuentos.disabled = false;
	} else {
		descuentos.disabled = true;
		for (td of tds) {
			td.dataset.descuento = 0;
			td.textContent = "N/A";
		}
		descuentos.options[0].selected = true;
		for (tr of trs) {
			RefreshCalcTotalRowPrice($(tr).children(), 0);
		}
		getSubTotalAndTotal();
	}
});
$("#bodyContent").on("keypress", "#SearchProductInputCtrlQ", function (e) {
	if (e.charCode == 13) {
		SearchProductModalFact(this.value, 1);
	}
});
$("#bodyContent").on("click", "#SearchProductInputCtrlQBtn", function (e) {
	SearchProductModalFact(document.getElementById("SearchProductInputCtrlQ").value, 1);
});
$("#bodyContent").on("click", "#paginationModal .paginationBtn", function (e) {
	let valueInput = document.getElementById("SearchProductInputCtrlQ").value;
	SearchProductModalFact(valueInput, this.dataset.page);
});
$("#bodyContent").on(
	"click",
	"#paginationModalCliente .paginationBtn",
	function (e) {
		let valueInput = document.getElementById("SearchClient_input").value;
		searchClient(valueInput, this.dataset.page);
	}
);
$("#bodyContent").on("click", "#paginationModal .pre_nex", function (e) {
	let valueInput = document.getElementById("SearchProductInputCtrlQ").value;

	SearchProductModalFact(valueInput, this.dataset.page);
});
$("#bodyContent").on(
	"click",
	"#paginationModalCliente .pre_nexCliente",
	function (e) {
		let valueInput = document.getElementById("SearchClient_input").value;

		searchClient(valueInput, this.dataset.page);
	}
);
$("#bodyContent").on("click", ".codeToAddInputSearch", function (e) {
	// Si el código está dentro de una tarjeta, la tarjeta completa maneja el
	// clic y evita que el modal se abra/cierre dos veces.
	if ($(this).closest(".codeToAddInputSearchCard").length) return;
	$("#bodyContent #ScanCode").val("");
	$("#bodyContent #ScanCode").val(this.innerText);
	$("#SearchProductModal").modal("hide");

	let element = document.getElementById("ScanCode");
	let toSearch = document.getElementById("ScanCode").value;
	element.focus();
	element.setSelectionRange(0, toSearch.length);
});
$("#bodyContent").on("click", ".codeToAddInputSearchCard", function (e) {
	const card = $(e.target).closest(".codeToAddInputSearchCard")[0];
	const codigo = card ? card.dataset.codebar : this.dataset.codebar;
	const stock = card ? Number(card.dataset.stock) : NaN;
	if (!Number.isNaN(stock) && stock <= 0) {
		const opcionesStock = {
			position: "top",
			title: "No se puede agregar: sin stock",
			html: `El producto <strong>${escapeHtml(codigo)} - ${escapeHtml(card?.dataset.desc || "")}</strong> tiene stock <strong>${stock}</strong>.<br>Actualizá el inventario antes de facturarlo.`,
			icon: "error",
			confirmButtonText: "OK",
		};
		if (document.getElementById("facStockModal") && typeof window.facStockAbrirModal === "function") {
			opcionesStock.showDenyButton = true;
			opcionesStock.denyButtonText = "Agregar stock";
			opcionesStock.showCancelButton = true;
			opcionesStock.cancelButtonText = "Cerrar";
		}
		Swal.fire(opcionesStock).then(function (resultado) {
			if (resultado.isDenied && typeof window.facStockAbrirModal === "function") {
				window.facStockAbrirModal({ id: card?.dataset.id, codigo: codigo, descripcion: card?.dataset.desc || "", stock: stock });
			}
		});
		return;
	}

	$("#bodyContent #ScanCode").val(codigo);
	$("#SearchProductModal").modal("hide");
	let element = document.getElementById("ScanCode");
	let toSearch = document.getElementById("ScanCode").value;
	element.focus();
	element.setSelectionRange(0, toSearch.length);
});
$("#bodyContent").on("click", ".codeToAddInputSearchClientCard", function (e) {
	// Toda la tarjeta del cliente es clickeable, no solo el nombre.
	const card = $(e.target).closest(".codeToAddInputSearchClientCard")[0];
	if (!card) return;
	const id = card.dataset.id;
	const name = card.dataset.name;
	const inputCliente = document.getElementById("fac_cliente_input");
	if (!inputCliente) return;
	inputCliente.value = name || "";
	inputCliente.dataset.cliente = id || "";
	$("#SearchClientModal").modal("hide");
});
$("#bodyContent").on("click", "#fac_cliente", function (e) {
	clearBodySearchClient();
	// Carga la primera página en cuanto se abre el buscador.
	searchClient("", 1);
});
$("#bodyContent").on("blur", "#precioEnvio", function (e) {
	getSubTotalAndTotal();
});

$("#bodyContent").on("click", "#resetSaldostatus", function (e) {
	let inputSearchFacSaldo = document.getElementById("inputSearchFacSaldo");
	inputSearchFacSaldo.value = "";
	getSubTotalAndTotal();
	localStorage.removeItem("saldo");
	$(".hiddenSaldosInput").css({
		display: "none",
	});
});

function clearBodySearchClient() {
	$("#contentSearchClient").html("");
	$("#paginationModalCliente").html("");
}
$("#bodyContent").on("keypress", "#inputSearchFacSaldo", function (e) {
	if (e.key == "Enter") {
		let regex = "^[+]?([0-9]+(?:[0-9]*)?|[0-9]+)$";
		let fac = this.value;
		let resultRegex = fac.match(regex);
		if (resultRegex) {
			saldoDevoluciones(this.value);
		} else {
			localStorage.setItem("saldo", "false");
			$(".hiddenSaldosInput").css({
				display: "none",
			});
			getSubTotalAndTotal();
			Swal.fire({
				position: "top",
				title: `Formato de factura incorrecto`,
				text: `Por favor ingresa un formato numérico`,
				icon: "error",
				confirmButtonText: "OK",
			});
		}
	}
});
//saldo
function saldoDevoluciones(fac) {
	let formData = new FormData();
	formData.append("fac", fac);
	fetch("/facturacion/consultar/saldo", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			console.table(resp);

			if (resp.error == "00000") {
				// loadPage(null, "/facturacion/cajas")
				if (!resp.data) {
					$(".hiddenSaldosInput").css({
						display: "none",
					});
					localStorage.setItem("saldo", "false");
					getSubTotalAndTotal();
					Swal.fire({
						position: "top",
						title: `Sin saldo`,
						text: `No se encuentra saldo pendiente relacionado a la factura #${fac}`,
						confirmButtonText: "OK",
					});
				} else {
					$(".hiddenSaldosInput").css({
						display: "block",
					});
					let inputFacSaldoNow =
						document.getElementById("inputFacSaldoNow");
					let inputFacNewSaldoNow = document.getElementById(
						"inputFacNewSaldoNow"
					);
					inputFacSaldoNow.value = resp.data.Saldo;
					inputFacNewSaldoNow.value = parseFloat(
						resp.data.Saldo
					);
					localStorage.setItem("saldo", resp.data.Saldo);
					getSubTotalAndTotal();
					Swal.fire({
						position: "top",
						title: `Saldo ₡${resp.data.Saldo}`,
						text: `Fecha maxima para usar: ${resp.data.fechaMaxReclamo}`,
						confirmButtonText: "OK",
					});
				}
			}
		});
}

function SearchProductModalFact(toSearch, page) {
	let formData = new FormData();
	let initLimit = page;
	const filtroStock = document.querySelector("#SearchProductModal .product-stock-filter .active")?.dataset.stockFilter || "all";

	formData.append("toSearch", toSearch);
	formData.append("initLimit", initLimit);
	formData.append("stockFilter", filtroStock);
	fetch("/facturacion/search/product/ctrlq", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			$("#contentSearchFac").html("");
			const paginasProductos = parseInt(resp.paginacion?.paginas, 10) || 1;
			const paginaProductos = Math.min(paginasProductos, Math.max(1, parseInt(page, 10) || 1));
			const infoProductos = document.getElementById("paginationInfoProducto");
			if (infoProductos) {
				infoProductos.textContent = `Página ${paginaProductos} de ${paginasProductos} · ${resp.cantidad || 0} productos`;
			}
			const items = paginacionModalHtml(paginasProductos, paginaProductos, "paginationBtn", "pre_nex");

			resp.data.map((el, i) => {
				let url = el.image_url.split(",");
				const sinStock = Number(el.stock) <= 0;
				let producto = `    <div class="col-6 ">
                                        <div class="card mb-3 codeToAddInputSearchCard ${sinStock ? "producto-sin-stock" : "producto-con-stock"}" style="width: 100%;" data-codebar="${escapeHtml(el.codigo)}" data-id="${Number(el.idproducto) || 0}" data-stock="${Number(el.stock) || 0}" data-desc="${escapeHtml(el.descripcion_short || el.descripcion || "")}">
                                        <div class="row no-gutters">
                                            <div class="col-md-4 cardImgBody">
                                            <img src="${
										url[0] == ""
											? "/public/assets/img/not-found.png"
											: escapeHtml(url[0])
									}" class="card-img" alt="...">
                                            </div>
                                            <div class="col-md-8">
                                            <div class="card-body">
                                                <h6 class="card-title">${escapeHtml(el.descripcion)}</h6>
                                                <p class="product-stock-line ${
											sinStock ? "stock-empty" : "stock-available"
										}">₡ ${escapeHtml(el.precio_venta)} | <span class="stock-pill ${
					sinStock ? "stock-pill-empty" : "stock-pill-ok"
				}">Stock: ${escapeHtml(el.stock)}</span></p>
                                                <span class="icon_codeToAddInputSearch"><span class="codeToAddInputSearch">${escapeHtml(el.codigo)}</span></span>
                                                </br>
                                                <span class=""><small class="text-muted">${
											el.iva > 0
												? "<strong>IVA: </strong>" +
												  el.iva +
												  "%"
												: ""
										}${
					el.descuento > 0
						? " | <strong>Descuento: </strong>" +
						  el.descuento +
						  "%"
						: ""
				}</small></span>
                                                </br>
                                                <span class=""><small class="text-muted">Marca: ${escapeHtml(el.marca)} | Categoria: ${escapeHtml(el.categoria)} | Talla: ${escapeHtml(el.talla)}</small></span>
                                                <p class=""><small class="text-muted">Estado: ${
											el.estado == 1
												? "Activo"
												: "Inactivo"
										}</small></p>
                                            </div>
                                            </div>
                                        </div>
                                    </div>                                
                                    </div>                                
              `;

				$("#contentSearchFac").append(producto);
			});
			$("#paginationModal").html("");
			$("#paginationModal").html(items);
		});
}
$("#bodyContent").on("click", "#SearchProductModal .product-stock-filter button", function () {
    $(this).addClass("active").siblings().removeClass("active");
    const input = document.getElementById("SearchProductInputCtrlQ");
    SearchProductModalFact(input ? input.value : "", 1);
});
$("#bodyContent").on("click", "#callModalAddClient", function (e) {
	$("#SearchClientModal").modal("hide");
	$("#clientes_addCliente").modal("toggle");
});
$("#bodyContent").on("keypress", "#SearchClient_input", function (e) {
	if (e.charCode == 13) {
		searchClient(this.value, 1);
	}
});
$("#bodyContent").on("click", "#SearchClient_inputBtn", function (e) {
	searchClient(document.getElementById("SearchClient_input").value, 1);
});

function formatearMonto(valor) {
	const numero = parseFloat(String(valor == null ? 0 : valor).replace(/,/g, ''));
	return Number.isFinite(numero) ? numero.toLocaleString('es-CR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '0.00';
}

/**
 * Paginación compacta para modales: muestra solo una ventana de páginas,
 * nunca cientos de botones como pasaba con clientes.
 */
function paginacionModalHtml(totalPaginas, paginaActual, clasePagina, claseNav) {
	totalPaginas = Math.max(1, parseInt(totalPaginas, 10) || 1);
	paginaActual = Math.min(totalPaginas, Math.max(1, parseInt(paginaActual, 10) || 1));
	const rangoInicio = Math.max(1, paginaActual - 2);
	const rangoFin = Math.min(totalPaginas, paginaActual + 2);
	const items = [];

	items.push(`<li class="page-item ${paginaActual <= 1 ? "disabled" : ""}">
		<button type="button" class="page-link ${claseNav}" data-page="${Math.max(1, paginaActual - 1)}" aria-label="Anterior">&laquo;</button>
	</li>`);

	if (rangoInicio > 1) {
		items.push(`<li class="page-item"><button type="button" class="page-link ${clasePagina}" data-page="1">1</button></li>`);
		if (rangoInicio > 2) {
			items.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
		}
	}

	for (let n = rangoInicio; n <= rangoFin; n++) {
		items.push(`<li class="page-item ${n === paginaActual ? "active" : ""}">
			<button type="button" class="page-link ${clasePagina}" data-page="${n}" ${n === paginaActual ? 'aria-current="page"' : ""}>${n}</button>
		</li>`);
	}

	if (rangoFin < totalPaginas) {
		if (rangoFin < totalPaginas - 1) {
			items.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
		}
		items.push(`<li class="page-item"><button type="button" class="page-link ${clasePagina}" data-page="${totalPaginas}">${totalPaginas}</button></li>`);
	}

	items.push(`<li class="page-item ${paginaActual >= totalPaginas ? "disabled" : ""}">
		<button type="button" class="page-link ${claseNav}" data-page="${Math.min(totalPaginas, paginaActual + 1)}" aria-label="Siguiente">&raquo;</button>
	</li>`);

	return items.join("");
}

function searchClient(toSearch, page) {
	let formData = new FormData();
	let initLimit = page;

	formData.append("toSearch", toSearch);
	formData.append("initLimit", initLimit);
	fetch("/clientes/search/searchclient", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			$("#contentSearchClient").html("");
			const paginasClientes = parseInt(resp.paginacion?.paginas, 10) || 1;
			const paginaClientes = Math.min(paginasClientes, Math.max(1, parseInt(page, 10) || 1));
			const infoClientes = document.getElementById("paginationInfoCliente");
			if (infoClientes) {
				infoClientes.textContent = `Página ${paginaClientes} de ${paginasClientes} · ${resp.cantidad || 0} clientes`;
			}
			const items = paginacionModalHtml(paginasClientes, paginaClientes, "paginationBtn", "pre_nexCliente");

			resp.data.map((el, i) => {
				let cliente = `    <div class="col-6">
                                        <div class="card mb-2 codeToAddInputSearchClientCard" style="width: 100%; cursor:pointer;" data-name="${escapeHtml(el.nombre)}" data-id="${escapeHtml(el.idcliente)}">
                                        <div class="row no-gutters">                                           
                                            <div class="col-md-8">
                                            <div class="card-body">
                                                <h5 class="card-title">
                                                    <div class="icon_codeToAddInputSearch"><p class="card-text codeToAddInputSearchClient" data-name="${escapeHtml(el.nombre)}"  data-id="${escapeHtml(el.idcliente)}">${escapeHtml(el.nombre)}</p></div>
                                                </h5>
                                                <p class="card-text">${escapeHtml(el.email)}</p>
                                                <p class="card-text"><strong>Tel: </strong> ${escapeHtml(el.telefono)}</p>
                                            </div>
                                            </div>
                                        </div>
                                    </div>                                
                                    </div>                                
              `;

				$("#contentSearchClient").append(cliente);
			});
			$("#paginationModalCliente").html("");
			$("#paginationModalCliente").html(items);
		});
}

$("#bodyContent").on("click", "#btnAbrirCaja", function (e) {
	abrirCaja();
});

function abrirCaja() {
	let form = document.getElementById("cajas_form_addcaja");
	let formData = new FormData(form);
	let cb = document.getElementById("cbSelectuser");
	let monto = parseInt(document.getElementById("cajas_monto").value);
	let user = parseInt(cb.options[cb.selectedIndex].value);
	if (user !== 0 && !isNaN(monto)) {
		Swal.fire({
			title: "¿Crear caja?",
			icon: "question",
			showCancelButton: true,
			confirmButtonText: "Crear",
			cancelButtonText: "Cancelar",
			confirmButtonColor: "#1f83c4",
			cancelButtonColor: "#6e8193",
		}).then((resultado) => {
			if (!resultado.isConfirmed) return;
			fetch("/facturacion/cajas/abrirCaja", {
				method: "POST",
				body: formData,
			})
				.then((resp) => resp.json())
				.then((resp) => {
					if (resp.error == "00000") {
						$("#cajas_addcaja").modal("toggle");
						form.reset();
						loadPage(null, "/facturacion/cajas");
						Swal.fire({
							position: "top",
							title: `Caja creada`,
							icon: "success",
							confirmButtonText: "OK",
							timer: 3200,
							timerProgressBar: true,
						});
					} else {
						Swal.fire({
							position: "top",
							title: "No se pudo crear la caja",
							text: resp.msg || "Revisá los datos e intentá de nuevo.",
							icon: "error",
							confirmButtonText: "OK",
						});
					}
				})
				.catch(() => {
					Swal.fire("Error", "No se pudo crear la caja.", "error");
				});
		});
	} else {
		Swal.fire("Datos incompletos", "Selecciona un usuario y escribe un monto inicial válido.", "warning");
	}
}
$("#bodyContent").on("click", ".btnAbrirCajaEstado", function (e) {
	const id = this.dataset.caja;
	Swal.fire({
		title: "¿Deseas abrir esta caja?",
		text: "La caja quedará habilitada para facturar.",
		icon: "question",
		showCancelButton: true,
		confirmButtonText: "Sí, abrir caja",
		cancelButtonText: "Cancelar",
		confirmButtonColor: "#1f83c4",
		cancelButtonColor: "#6e8193",
	}).then((resultado) => {
		if (resultado.isConfirmed) {
			AbrirCajaEstado(id);
		}
	});
});
$("#bodyContent").on("click", ".btnCancelarCajaPendiente", function (e) {
	const id = this.dataset.caja;
	if (!id) return;
	Swal.fire({
		title: "¿Cancelar caja pendiente?",
		text: "La caja no llegó a abrirse y no aparecerá en el historial de cajas cerradas.",
		icon: "warning",
		showCancelButton: true,
		confirmButtonText: "Sí, cancelar",
		cancelButtonText: "Volver",
		confirmButtonColor: "#c74444",
		cancelButtonColor: "#6e8193",
	}).then((resultado) => {
		if (!resultado.isConfirmed) return;
		const formData = new FormData();
		formData.append("idcaja", id);
		fetch("/facturacion/cajas/cancelar", {
			method: "POST",
			body: formData,
		})
			.then((resp) => resp.json())
			.then((resp) => {
				if (resp.error === "00000") {
					loadPage(null, "/facturacion/cajas");
					Swal.fire({
						position: "top",
						title: "Caja cancelada",
						text: "La caja pendiente fue cancelada.",
						icon: "success",
						confirmButtonText: "OK",
						timer: 2200,
						timerProgressBar: true,
					});
				} else {
					Swal.fire({
						title: "No se pudo cancelar",
						text: resp.msg || "Intentá nuevamente.",
						icon: "error",
						confirmButtonText: "OK",
					});
				}
			})
			.catch(() => {
				Swal.fire("Error", "No se pudo cancelar la caja.", "error");
			});
	});
});
$("#bodyContent").on("click", ".btnCerrarCajaEstado", function (e) {
	let id = this.dataset.caja;
	let monto = this.dataset.monto;
	btnCerrarCajaEstado(id, monto);
});

function AbrirCajaEstado(id) {
	let formData = new FormData();
	formData.append("idcaja", id);
	fetch("/facturacion/cajas/abrirCajaEstado", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error == "00000") {
				loadPage(null, "/facturacion/cajas");
				Swal.fire({
					position: "top",
					title: `Caja Abierta`,
					icon: "success",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
			}
		});
}

let cajaCierreActual = 0;
let cajaCierrePagos = 0;
let cajaCierreBase = 0;
let cajaCierreMovNeto = 0;

function calcularDiferenciaCaja() {
	const efectivo = document.getElementById("caja_efectivo");
	if (!efectivo) return;
	const suma =
		(parseFloat(efectivo.value) || 0) +
		(parseFloat(document.getElementById("caja_tarjeta").value) || 0) +
		(parseFloat(document.getElementById("caja_transferencia").value) || 0) +
		(parseFloat(document.getElementById("caja_sinpe").value) || 0);
	const totalSystem = parseFloat(
		document.getElementById("caja_totalsystem").dataset.total || 0
	);
	document.getElementById("caja_total").innerHTML = suma.toFixed(2);
	document.getElementById("caja_diferencia").innerHTML = (
		suma - totalSystem
	).toFixed(2);
	document.getElementById("inputDiff").value = (suma - totalSystem).toFixed(2);
}

function actualizarTotalesCierreCaja() {
	const totalSystem = document.getElementById("caja_totalsystem");
	if (!totalSystem) return;
	const esperado = cajaCierreBase + cajaCierrePagos + cajaCierreMovNeto;
	totalSystem.dataset.total = esperado.toFixed(2);
	const spans = totalSystem.querySelectorAll("span");
	if (spans.length) {
		spans[spans.length - 1].textContent = esperado.toFixed(2);
	}
	const facturado = document.getElementById("caja_total_facturado");
	if (facturado) facturado.value = cajaCierrePagos.toFixed(2);
	calcularDiferenciaCaja();
}

let movimientosCajaDraft = [];

function renderizarMovimientosCaja() {
	const cont = document.getElementById("listaMovimientosCaja");
	if (!cont) return;
	if (!movimientosCajaDraft.length) {
		cont.innerHTML = '<div class="mov-caja-vacio"><i class="bi bi-receipt"></i><span>Todavía no hay movimientos.</span></div>';
	} else {
		cont.innerHTML = movimientosCajaDraft.map((mov, index) => `
			<div class="mov-caja-item">
				<div>
					<span class="badge ${mov.tipo === "ingreso" ? "badge-success" : "badge-danger"}">${mov.tipo === "ingreso" ? "Ingreso" : "Egreso"}</span>
					<strong>${escapeHtml(mov.categoria)}</strong>
					${mov.referencia ? `<small>${escapeHtml(mov.referencia)}</small>` : ""}
				</div>
				<div class="mov-caja-item-monto">
					<span class="${mov.tipo === "ingreso" ? "text-success" : "text-danger"}">${mov.tipo === "ingreso" ? "+" : "−"}₡${formatearMonto(mov.monto)}</span>
					<button type="button" class="btn btn-sm btn-outline-danger eliminarMovimientoCaja" data-index="${index}" title="Quitar"><i class="bi bi-x"></i></button>
				</div>
			</div>`).join("");
	}
	cajaCierreMovNeto = movimientosCajaDraft.reduce(
		(total, mov) => total + (mov.tipo === "ingreso" ? mov.monto : -mov.monto),
		0
	);
	const neto = document.getElementById("movCajaNeto");
	if (neto) neto.textContent = "₡" + formatearMonto(cajaCierreMovNeto);
	actualizarTotalesCierreCaja();
}

function reiniciarCierreCaja() {
	movimientosCajaDraft = [];
	cajaCierreActual = 0;
	cajaCierrePagos = 0;
	cajaCierreBase = 0;
	cajaCierreMovNeto = 0;
	const form = document.getElementById("formCerrarCaja");
	if (form) form.reset();
	["caja_efectivo", "caja_tarjeta", "caja_transferencia", "caja_sinpe"].forEach((id) => {
		const campo = document.getElementById(id);
		if (campo) campo.value = "0.00";
	});
	const comentario = document.getElementById("caja_comentario");
	if (comentario) comentario.value = "";
	const motivo = document.getElementById("caja_motivo");
	if (motivo) motivo.value = "";
	["movCajaMonto", "movCajaReferencia"].forEach((id) => {
		const campo = document.getElementById(id);
		if (campo) campo.value = "";
	});
	const neto = document.getElementById("movCajaNeto");
	if (neto) neto.textContent = "₡0,00";
	const lista = document.getElementById("listaMovimientosCaja");
	if (lista) lista.innerHTML = '<div class="mov-caja-vacio"><i class="bi bi-receipt"></i><span>Todavía no hay movimientos.</span></div>';
}

$("#bodyContent").on("click", "#btnAgregarMovimientoCaja", function () {
	const monto = parseFloat((document.getElementById("movCajaMonto").value || "0").replace(/,/g, ""));
	if (!monto || monto <= 0) {
		Swal.fire("Monto inválido", "Ingresá un monto mayor a cero.", "error");
		return;
	}
	movimientosCajaDraft.push({
		tipo: document.getElementById("movCajaTipo").value,
		categoria: document.getElementById("movCajaCategoria").value,
		monto: monto,
		referencia: document.getElementById("movCajaReferencia").value.trim(),
	});
	document.getElementById("movCajaMonto").value = "";
	document.getElementById("movCajaReferencia").value = "";
	renderizarMovimientosCaja();
});

$("#bodyContent").on("click", ".eliminarMovimientoCaja", function () {
	const index = parseInt(this.dataset.index, 10);
	if (Number.isNaN(index)) return;
	movimientosCajaDraft.splice(index, 1);
	renderizarMovimientosCaja();
});

$(document).on("hidden.bs.modal", "#cajas_cerrarCaja", function () {
	reiniciarCierreCaja();
});

function formatearFechaHoraCaja(valor, conHora) {
	if (!valor) return "—";
	const partes = String(valor).split(" ");
	const fecha = partes[0].split("-");
	if (fecha.length !== 3) return String(valor);
	let salida = `${fecha[2]}/${fecha[1]}/${fecha[0]}`;
	if (conHora && partes[1]) {
		const hora = partes[1].split(":");
		let h = parseInt(hora[0], 10);
		const ampm = h >= 12 ? "PM" : "AM";
		h = h % 12 || 12;
		salida += ` ${String(h).padStart(2, "0")}:${hora[1]} ${ampm}`;
	}
	return salida;
}

$("#bodyContent").on("click", ".verDetalleCaja", function () {
	const id = parseInt(this.dataset.caja);
	if (!id) return;
	const formData = new FormData();
	formData.append("idcaja", id);
	fetch("/facturacion/cajas/detalle", { method: "POST", body: formData })
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error !== "00000") {
				Swal.fire("No se pudo abrir", resp.msg || "Intentá nuevamente.", "error");
				return;
			}
			const caja = resp.caja || {};
			const sistema = resp.sistema || {};
			const metodos = [
				["Efectivo", Number(sistema.efectivo || 0), Number(caja.efectivo || 0)],
				["Tarjeta", Number(sistema.tarjeta || 0), Number(caja.tarjetas || 0)],
				["Transferencia", Number(sistema.transferencia || 0), Number(caja.transferencias || 0)],
				["SINPE", Number(sistema.sinpe || 0), Number(caja.sinpes || 0)],
			];
			const ventasActuales = metodos.reduce((total, fila) => total + fila[1], 0);
			const contado = metodos.reduce((total, fila) => total + fila[2], 0);
			const movNeto = Number(resp.movimientos_neto || 0);
			const base = Number(caja.caja_base || 0);
			// El cierre guardado es la fuente de verdad para una caja histórica.
			// Si las facturas actuales no coinciden, se muestra una alerta en
			// vez de cambiar silenciosamente el total o la diferencia.
			const ventasCierre = Number(caja.total_facturado || 0);
			const conciliado = Math.abs(ventasActuales - ventasCierre) < 0.05;
			const ventas = conciliado ? ventasActuales : ventasCierre;
			const esperado = base + ventas + movNeto;
			const diferencia = conciliado ? contado - esperado : Number(caja.diferencia || 0);
			const diferenciaActual = contado - (base + ventasActuales + movNeto);
			const facturasFueraHtml = (resp.facturas_fuera_cierre || []).map((f) => `
				<li>
					<strong>#${String(f.consecutivo || "").replace(/[^0-9]/g, "")}</strong>
					<span>${escapeHtml(f.fecha_format || "Sin fecha")}</span>
					<span>${escapeHtml(f.usuario || "Usuario no disponible")}</span>
					<strong>₡${formatearMonto(f.pago || 0)}</strong>
				</li>`).join("");
			const alertaConciliacion = conciliado ? "" : `
				<div class="alert alert-warning caja-detalle-alerta">
					<strong>El cierre guardado no coincide con las facturas actuales.</strong>
					<div class="mt-1">Total guardado al cierre: ₡${formatearMonto(ventasCierre)} · Facturas actuales: ₡${formatearMonto(ventasActuales)} (₡${formatearMonto(ventasActuales - ventasCierre)} más).</div>
					<div>La diferencia guardada es ₡${formatearMonto(Number(caja.diferencia || 0))}; con las facturas actuales sería ₡${formatearMonto(diferenciaActual)}. Puede haber una factura registrada fuera del corte de caja.</div>
					${facturasFueraHtml ? `<div class="caja-facturas-fuera"><strong>Facturas que podrían estar fuera del cierre:</strong><ul>${facturasFueraHtml}</ul></div>` : ""}
				</div>`;
			const filasConteo = metodos.map(([nombre, sistemaMonto, contadoMonto]) => `
				<tr>
					<td>${nombre}</td>
					<td class="text-right">₡${formatearMonto(contadoMonto)}</td>
				</tr>`).join("");
			const filasMov = (resp.movimientos || []).map((mov) => `
				<tr>
					<td><span class="badge ${mov.tipo === "ingreso" ? "badge-success" : "badge-danger"}">${mov.tipo === "ingreso" ? "Ingreso" : "Egreso"}</span> ${escapeHtml(mov.categoria || "")}</td>
					<td>${escapeHtml(mov.referencia || "—")}</td>
					<td class="text-right ${mov.tipo === "ingreso" ? "text-success" : "text-danger"}">₡${formatearMonto(mov.monto || 0)}</td>
					<td>${formatearFechaHoraCaja(mov.fecha, true)}</td>
				</tr>`).join("");
			$("#cajaDetalleTitulo").text(`Caja #${caja.idcaja || id}`);
			$("#cajaDetalleContenido").html(`
				<div class="caja-detalle-meta">
					<span><strong>Usuario:</strong> ${escapeHtml(caja.usuario || "—")}</span>
					<span><strong>Apertura:</strong> ${formatearFechaHoraCaja(caja.fecha_apertura || caja.fecha_init, false)}</span>
					<span><strong>Cierre:</strong> ${formatearFechaHoraCaja(caja.fecha_cierre, true)}</span>
				</div>
				<div class="caja-detalle-resumen">
					<div><span>Total facturado al cierre</span><strong>₡${formatearMonto(ventas)}</strong></div>
					<div><span>Monto base</span><strong>₡${formatearMonto(base)}</strong></div>
					<div><span>Movimientos</span><strong class="${movNeto < 0 ? "text-danger" : "text-success"}">₡${formatearMonto(movNeto)}</strong></div>
					<div><span>Total esperado</span><strong>₡${formatearMonto(esperado)}</strong></div>
					<div><span>Total contado al cierre</span><strong>₡${formatearMonto(contado)}</strong></div>
					<div><span>Diferencia</span><strong class="${!conciliado || diferencia < 0 ? "text-danger" : "text-success"}">₡${formatearMonto(diferencia)}</strong>${conciliado ? "" : '<span class="caja-alerta-dato" tabindex="0" role="button" data-tip="El cierre guardado no coincide con las facturas actuales. Revisá el detalle antes de tomar decisiones sobre esta caja.">!</span>'}</div>
				</div>
				${alertaConciliacion}
				<h6>Conteo al cierre</h6>
				<p class="caja-detalle-ayuda">Es el dinero que se contó al cerrar la caja, por método.</p>
				<div class="table-responsive">
					<table class="table table-sm">
						<thead><tr><th>Método</th><th class="text-right">Contado</th></tr></thead>
						<tbody>
							${filasConteo}
							<tr class="caja-detalle-total-conteo">
								<td>Total contado</td>
								<td class="text-right">₡${formatearMonto(contado)}</td>
							</tr>
						</tbody>
					</table>
				</div>
				<h6>Movimientos de caja</h6>
				${filasMov ? `<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Movimiento</th><th>Referencia</th><th class="text-right">Monto</th><th>Fecha</th></tr></thead><tbody>${filasMov}</tbody></table></div>` : '<p class="text-muted">Sin movimientos registrados.</p>'}
				<div class="caja-detalle-formula">
					<strong>Fórmula:</strong> Total esperado = base + ventas + movimientos. Diferencia = contado − esperado.
				</div>
				<div class="mt-3">
					<p><strong>Motivo:</strong> ${escapeHtml(caja.motivo_diferencia || "Sin clasificar")}</p>
					<p><strong>Comentario:</strong> ${escapeHtml(caja.comentario || "Sin comentarios")}</p>
				</div>`);
			$("#cajaDetalleModal").modal("show");
		})
		.catch(() => Swal.fire("Error", "No se pudo cargar el detalle de la caja.", "error"));
});

function btnCerrarCajaEstado(id, monto) {
	reiniciarCierreCaja();
	cajaCierreActual = id;
	let formData = new FormData();
	formData.append("idcaja", id);
	fetch("/facturacion/cajas/obtenerEstadoCajaEstado", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			//console.log(resp);

			if (resp.error == "00000") {
				let data = resp.data;
				cajaCierreMovNeto = 0;
				cajaCierreBase = parseFloat(monto) || 0;
				cajaCierrePagos =
					parseFloat(resp.tarjeta) +
					parseFloat(resp.efectivo) +
					parseFloat(resp.transferencia) +
					parseFloat(resp.sinpe || 0);
				let btncerrarCajaFinal =
					document.getElementById("btncerrarCajaFinal");
				let total = cajaCierrePagos + cajaCierreBase;
				let caja_total_facturado = document.getElementById(
					"caja_total_facturado"
				);
				caja_total_facturado.value =
					resp.tarjeta + resp.efectivo + resp.transferencia + (resp.sinpe || 0);
				let montos = `
                <div class="alert alert-primary d-flex justify-content-between" role="alert">
                <span>Caja Base:</span> <span>${monto}</span>
                </div>
                <div class="alert alert-success d-flex justify-content-between" role="alert">
                <span>Efectivo:</span> <span>${
					resp.efectivo.toFixed(2) == null
						? "0.00"
						: resp.efectivo.toFixed(2)
				}</span>
                </div>
                <div class="alert alert-success d-flex justify-content-between" role="alert">
                <span>Tarjetas:</span> <span>${
					resp.tarjeta.toFixed(2) == null
						? "0.00"
						: resp.tarjeta.toFixed(2)
				}</span>
                </div>
                <div class="alert alert-success d-flex justify-content-between" role="alert">
                <span>Transferencias:</span> <span>${
					resp.transferencia.toFixed(2) == null
						? "0.00"
						: resp.transferencia.toFixed(2)
				}</span>
                </div>
                <div class="alert alert-success d-flex justify-content-between" role="alert">
                <span>SINPE:</span> <span>${
					(resp.sinpe || 0).toFixed(2)
				}</span>
                </div>
                <div class="alert alert-info d-flex justify-content-between" id="caja_totalsystem" data-total="${total.toFixed(
					2
				)}" role="alert">
                <span><strong>Total esperado:</span> <span>${total.toFixed(
					2
				)}</strong></span>
                </div>
                
                `;
				btncerrarCajaFinal.dataset.id = id;
				$("#montosCajaCerrar").html(montos);
				renderizarMovimientosCaja();
			}
		});
}
$("#bodyContent").on("blur", ".caja_blur", function (e) {
	if (this.value == "") {
		this.value = 0;
	}
	calcularDiferenciaCaja();
});
$("#bodyContent").on("blur", ".abonoMontosModal", function (e) {
	if (this.value == "") this.value = 0.0;
	e.preventDefault();
	this.value = parseFloat(this.value.replace(/,/g, ""))
		.toFixed(2)
		.toString()
		.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	//document.getElementById("display").value = this.value.replace(/,/g, "")
});
$("#bodyContent").on("change", "#ckAbonoSw", function (e) {
	if (this.checked) {
		let cliente = document.getElementById("fac_cliente_input");
		getApartadosHasClient(cliente.dataset.cliente);
		apartadosWrapper.style.display = "flex";
	} else {
		apartadosWrapper.style.display = "none";
	}
});
$("#bodyContent").on("click", "#btnMakeAbono", function (e) {
	if (this.dataset.factura !== "0") {
		let abonoSaldoData = document.getElementById("abonoSaldoData");
		let facturaTitleAbono = document.getElementById("facturaTitleAbono");
		let idfactura = document.getElementById("idfactura");
		let fecha_final = this.dataset.fechaFinal;
		let fecha_incio = this.dataset.fechaIncio;
		facturaTitleAbono.innerText = "Factura#: " + this.dataset.factura;
		idfactura.value = parseInt(this.dataset.factura);
		abonoSaldoData.innerHTML = `<div class="abono-resumen-item"><span>Total factura</span><strong class="money-value">₡${this.dataset.total}</strong></div><div class="abono-resumen-item"><span>Total abonado</span><strong class="money-value">₡${this.dataset.abono}</strong></div><div class="abono-resumen-item saldo"><span>Saldo pendiente</span><strong class="money-value">₡${this.dataset.saldo}</strong></div><div class="abono-resumen-item"><span>Vigencia</span><strong>${fecha_incio} al ${fecha_final}</strong></div>`;
		$("#apartados_abonar").modal("toggle");
		getProductFacAbono(this.dataset.factura);
	}
});
$("#bodyContent").on("change", "#apartadosSelect", function (e) {
	let apartado = this;
	let btnMakeAbono = document.getElementById("btnMakeAbono");

	btnMakeAbono.dataset.factura =
		apartado.options[apartado.selectedIndex].value;
	btnMakeAbono.dataset.abono =
		apartado.options[apartado.selectedIndex].dataset.abono;
	btnMakeAbono.dataset.total =
		apartado.options[apartado.selectedIndex].dataset.total;
	btnMakeAbono.dataset.saldo =
		apartado.options[apartado.selectedIndex].dataset.saldo;
	btnMakeAbono.dataset.fechaFinal =
		apartado.options[apartado.selectedIndex].dataset.fechaFinal;
	btnMakeAbono.dataset.fechaIncio =
		apartado.options[apartado.selectedIndex].dataset.fechaIncio;
});

function formatDate(date) {
	//2020-12-08 16:16:54
	let arrayDate = date.split(" ")[0].split("-");
	let newDate = arrayDate[2] + "-" + arrayDate[1] + "-" + arrayDate[0];
	return newDate;
}

function getApartadosHasClient(id) {
	let formData = new FormData();
	formData.append("cliente", id);
	fetch("/facturacion/apartados/getApartadosHasClient", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error == "00000") {
				let apartado = resp.data;
				let apartadosSelect =
					document.getElementById("apartadosSelect");
				apartadosSelect.textContent = "";
				if (apartado !== []) {
					let opt = document.createElement("option");
					opt.appendChild(
						document.createTextNode(`Seleccione un apartado`)
					);
					opt.value = 0;
					opt.disabled = true;
					opt.selected = true;
					apartadosSelect.appendChild(opt);
				}

				apartado.map((item) => {
					let opt = document.createElement("option");
					let saldo =
						parseFloat(item.total) - parseFloat(item.abonado);
					opt.appendChild(
						document.createTextNode(
							`Fac# ${
								item.consecutivo
							} (Saldo: ${saldo.toFixed(2)}) (Total:${
								item.total
							})`
						)
					);
					opt.value = item.consecutivo;
					opt.dataset.saldo = saldo.toFixed(2);
					opt.dataset.abono = item.abonado;
					opt.dataset.total = item.total;
					opt.dataset.fechaIncio = item.fecha;
					opt.dataset.fechaFinal = item.fecha_final;
					apartadosSelect.appendChild(opt);
				});
			}
		});
}

function getProductFacAbono(id) {
	let formData = new FormData();
	formData.append("fac", id);
	$("#productosListAbono").html("");
	fetch("/facturacion/apartados/getProductsFromApartado", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error == "00000") {
				let products = resp.data;

				products.map((item) => {
					let iva = parseInt(item.iva);
					$("#productosListAbono").append(
						`<li class="list-group-item abono-producto">
							<div class="abono-producto-info">
								<strong>${escapeHtml(String(item.descripcion_short || "").toUpperCase())}</strong>
								<small>Precio: ₡${formatearMonto(item.precio)}${iva > 0 ? ` · IVA: ${escapeHtml(item.iva)}%` : ""} · Cant: ${escapeHtml(item.cantidad)}</small>
							</div>
							<span class="abono-producto-total money-value">₡${formatearMonto(item.total)}</span>
						</li>`
					);
				});
			}
		});
}
$("#bodyContent").on("click", "#btnAbonarPrint", function (e) {
	setAbono();
});
$("#bodyContent").on("click", ".productosPendienteBtn", function (e) {
	productosPendienteBtn(parseInt(this.dataset.id));
});
$("#bodyContent").on("click", ".facturaChangeState", function (e) {
	facturaChangeState(parseInt(this.dataset.id));
});
$("#bodyContent").on("click", ".completarSinpeBtn", function () {
	const id = parseInt(this.dataset.id);
	if (!id) return;
	Swal.fire({
		title: "Referencia SINPE pendiente",
		text: "Ingresá la referencia o comprobante de la factura #" + id,
		input: "text",
		inputPlaceholder: "Ej. 123456789",
		showCancelButton: true,
		confirmButtonText: "Guardar referencia",
		cancelButtonText: "Cancelar",
		inputValidator: (value) => {
			if (!value || !value.trim()) return "La referencia no puede quedar vacía.";
			if (value.trim().length > 80) return "La referencia es demasiado larga.";
			return null;
		},
	}).then((resultado) => {
		if (!resultado.isConfirmed) return;
		const formData = new FormData();
		formData.append("id", id);
		formData.append("referencia", resultado.value.trim());
		fetch("/facturacion/pendientes/referenciaSinpe", { method: "POST", body: formData })
			.then((resp) => resp.json())
			.then((resp) => {
				if (resp.error === "00000") {
					Swal.fire({
						position: "top",
						title: "Referencia actualizada",
						icon: "success",
						confirmButtonText: "OK",
						timer: 2000,
					});
					loadPage(null, "/facturacion/historial/diario");
					return;
				}
				Swal.fire("No se pudo guardar", resp.msg || "Intentá nuevamente.", "error");
			})
			.catch(() => Swal.fire("Error", "No se pudo guardar la referencia SINPE.", "error"));
	});
});
$("#bodyContent").on("click", ".cancelarPendienteFac", function () {
	const id = parseInt(this.dataset.id);
	if (!id) return;
	Swal.fire({
		title: "¿Cancelar factura pendiente?",
		text: "Se marcará como cancelada y sus productos volverán al stock.",
		icon: "warning",
		showCancelButton: true,
		confirmButtonText: "Sí, cancelar",
		cancelButtonText: "Volver",
		confirmButtonColor: "#c74444",
		cancelButtonColor: "#6e8193",
	}).then((resultado) => {
		if (!resultado.isConfirmed) return;
		const formData = new FormData();
		formData.append("id", id);
		fetch("/facturacion/pendientes/cancelar", { method: "POST", body: formData })
			.then((resp) => resp.json())
			.then((resp) => {
				if (resp.error === "00000") {
					loadPage(null, "/facturacion/pendientes");
					Swal.fire({
						position: "top",
						title: "Factura cancelada",
						text: "El stock fue devuelto.",
						icon: "success",
						confirmButtonText: "OK",
						timer: 2200,
					});
					return;
				}
				Swal.fire("No se pudo cancelar", resp.msg || "Intentá nuevamente.", "error");
			})
			.catch(() => Swal.fire("Error", "No se pudo cancelar la factura.", "error"));
	});
});
$("#bodyContent").on("click", "#btncerrarCajaFinal", function (e) {
	cerrarCajaFinal(parseInt(this.dataset.id));
});
$("#bodyContent").on("click", "#BtncancelPendingFac", function (e) {
	let id = this.dataset.id;
	let formData = new FormData();
	formData.append("id", id);
	fetch("/facturacion/pendientes/productos", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.text())
		.then((resp) => {
			//console.log(resp);
			let productos = resp;
			let wrapper = document.getElementById("productosPendientesRows");
			wrapper.innerHTML = productos;
			$("#productosPendientesModal").modal("toggle");
		});
});

function recargarDespuesDeAbono() {
	if (document.getElementById("pendientesTabla")) {
		$(`.modal-backdrop`).remove();
		$("#apartados_abonar").modal("hide");
		loadPage(null, "/facturacion/pendientes");
		return;
	}
	resetFactScreen();
}

function setAbono() {
	let form = document.getElementById("apartados_form_abonar");
	const vendedorEl = document.getElementById("InputVendedorFact");
	const clienteEl = document.getElementById("fac_cliente_input");
	let InputVendedorFact = vendedorEl ? vendedorEl.value : "";
	let fac_cliente_input = clienteEl ? clienteEl.value : "";
	let bancoAbono = document.getElementById("bancoAbono");
	let banco = bancoAbono.options[bancoAbono.selectedIndex].textContent;
	let formData = new FormData(form);
	banco = banco == "Seleccione" ? "" : banco;
	let extras = [];
	let totalGroup = 0;
	let inputRowsTarjeta =
		document.getElementsByClassName("inputRowsTarjeta2");
	let stringCards = "";
	for (tarjeta of inputRowsTarjeta) {
		//console.log("Rows value", tarjeta.value);
		let montoId = `tarjetaMonto_${tarjeta.dataset.id}`;
		let monto = document.getElementById(montoId).value;
		let withOutFormatMonto = parseFloat(monto.replace(",", "")).toFixed(
			2
		);
		totalGroup = totalGroup + parseFloat(withOutFormatMonto);
		stringCards +=
			tarjeta.value +
			"," +
			parseFloat(withOutFormatMonto) +
			",tarjeta;";
	}

	formData.append("vendedor", InputVendedorFact);
	formData.append("cliente", fac_cliente_input);
	formData.append("banco", banco);
	formData.append("cards", stringCards);
	formData.append("totalCards", totalGroup);
	fetch("/facturacion/apartados/setAbono", {
		method: "POST",
		body: formData,
	})
		.then(async (resp) => {
			const texto = await resp.text();
			if (!resp.ok) {
				let mensaje = "No se pudo registrar el abono.";
				try {
					const cuerpo = JSON.parse(texto);
					mensaje = cuerpo.msg || mensaje;
				} catch (error) { }
				throw new Error(mensaje);
			}
			return texto;
		})
		.then((resp) => {
			if (resp.includes("hoja")) {
				let h = resp;
				let d = $("<div>")
					.addClass("printContainer")
					.html(h)
					.appendTo("html");
				window.print();
				d.remove();
				recargarDespuesDeAbono();
			} else {
				try {
					let obj = JSON.parse(resp);
					if (obj.error) {
						Swal.fire({
							position: "top",
							title: `${obj.msg}`,
							icon: "error",
							confirmButtonText: "OK",
							timer: 2500,
							timerProgressBar: true,
						});
					}
				} catch (error) {
					Swal.fire({
						position: "top",
						title: "No se pudo registrar el abono",
						text: "La operación no fue confirmada.",
						icon: "error",
						confirmButtonText: "OK",
					});
				}
			}
		})
		.catch((error) => {
			Swal.fire({
				position: "top",
				title: "No se pudo registrar el abono",
				text: error.message || "La operación fue revertida.",
				icon: "error",
				confirmButtonText: "OK",
			});
		});
}

function productosPendienteBtn(id) {
	let formData = new FormData();
	formData.append("id", id);
	fetch("/facturacion/pendientes/productos", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.text())
		.then((resp) => {
			let productos = resp;
			let wrapper = document.getElementById("productosPendientesRows");
			wrapper.innerHTML = productos;
			$("#productosPendientesModal").modal("toggle");
		});
}

function facturaChangeState(id) {
	let formData = new FormData();
	formData.append("id", id);
	fetch("/facturacion/pendientes/changeStateFac", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			if (resp.error === "00000") {
				loadPage(null, "/facturacion/pendientes");
				Swal.fire({
					position: "top",
					title: "Factura habilitada",
					text: "Se actualizó el estado de la factura #" + id,
					icon: "success",
					confirmButtonText: "OK",
					timer: 2200,
				});
				return;
			}
			Swal.fire({
				position: "top",
				title: "No se pudo habilitar la factura",
				text: resp.msg || "La factura no cumple las condiciones para habilitarse.",
				icon: "error",
				confirmButtonText: "OK",
			});
		})
		.catch(() => {
			Swal.fire("Error", "No se pudo actualizar la factura pendiente.", "error");
		});
}

function cerrarCajaFinal(id) {
	let form = document.getElementById("formCerrarCaja");
	let formData = new FormData(form);
	formData.append("id", id);
	formData.append("movimientos", JSON.stringify(movimientosCajaDraft));
	fetch("/facturacion/cajas/cerrarcajafinal", {
		method: "POST",
		body: formData,
	})
		.then((resp) => resp.json())
		.then((resp) => {
			//console.log(resp);
			if (resp.error == "00000") {
				$("#cajas_cerrarCaja").modal("toggle");
				loadPage(null, "/facturacion/cajas");
				Swal.fire({
					position: "top",
					title: `Caja cerrada`,
					icon: "success",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
			} else {
				Swal.fire({
					position: "top",
					title: `Error`,
					text: resp.msg || resp.error || "No se pudo cerrar la caja.",
					icon: "error",
					confirmButtonText: "OK",
					timer: 2500,
					timerProgressBar: true,
				});
				//console.log(resp);
			}
		})
		.catch((error) => {
			Swal.fire({
				position: "top",
				title: `Error`,
				text: error.message || "No se pudo cerrar la caja.",
				icon: "error",
				confirmButtonText: "OK",
				timer: 2500,
				timerProgressBar: true,
			});
		});
}

$("#bodyContent").on("click", ".btnDeleteRowTarjeta2", function (e) {
	let id = this.dataset.id;
	let row = document.getElementById(id);
	row.remove();
});

$("#bodyContent").on("click", "#addNewTarjeta2", function (e) {
	//console.log('CLICK');
	let allMonto = document.getElementsByClassName("tarjertaInputs_monto2")[0];
	let d = new Date();
	let n = d.getSeconds();
	let letras = ["a", "b", "c", "d"];
	let randID =
		letras[Math.floor(Math.random() * 4)] +
		Math.floor(Math.random() * 100) +
		n;
	let mainRow = document.createElement("div");
	let inputGroup1 = document.createElement("div");
	let inputGroup2 = document.createElement("div");
	let inputGroup3 = document.createElement("div");
	let prepend1 = document.createElement("div");
	let prepend2 = document.createElement("div");
	let input1 = document.createElement("input");
	let input2 = document.createElement("input");
	let span1 = document.createElement("span");
	let span2 = document.createElement("span");
	let button = document.createElement("button");
	let = document.createElement("div");
	mainRow.classList.add("row", "rowtarjetas2");
	mainRow.id = randID;

	// *****GROUP 1*****/
	inputGroup1.classList.add(
		"input-group",
		"mb-3",
		"mt-3",
		"col-lg-5",
		"col-md-5",
		"col-sm-11"
	);
	prepend1.classList.add("input-group-prepend");
	input1.classList.add(
		"form-control",
		"tarjertaInputs_tarjeta2",
		"inputRowsTarjeta2"
	);
	input1.type = "text";
	input1.maxLength = 4;
	input1.placeholder = "Ultimos 4 Digitos";
	input1.dataset.id = randID;
	span1.classList.add("input-group-text");

	span1.textContent = "# Tarjeta";
	prepend1.appendChild(span1);
	inputGroup1.appendChild(prepend1);
	inputGroup1.appendChild(input1);
	// *****GROUP 2*****/
	inputGroup2.classList.add(
		"input-group",
		"mb-3",
		"mt-3",
		"col-lg-6",
		"col-md-6",
		"col-sm-12"
	);
	prepend2.classList.add("input-group-prepend");
	input2.classList.add(
		"form-control",
		"tarjertaInputs_monto2",
		"inputRowsTarjetaMonto2",
		"lbMontoToPay"
	);
	input2.value = "0.00";
	input2.id = "tarjetaMonto_" + randID;
	input2.type = "text";
	input2.placeholder = "Ultimos 4 Digitos";
	span2.classList.add("input-group-text");

	span2.textContent = "Monto";
	prepend2.appendChild(span2);
	inputGroup2.appendChild(prepend2);
	inputGroup2.appendChild(input2);

	// *****BTN*****/
	inputGroup3.classList.add(
		"input-group",
		"mb-3",
		"mt-3",
		"col-lg-1",
		"col-md-1",
		"col-sm-1"
	);
	button.textContent = "X";
	button.dataset.id = randID;
	button.classList.add("btn", "btn-danger", "btnDeleteRowTarjeta2");

	inputGroup3.appendChild(button);
	mainRow.appendChild(inputGroup1);
	mainRow.appendChild(inputGroup2);
	mainRow.appendChild(inputGroup3);
	let addrowtarjeta = document.getElementById("addrowtarjeta2");
	addrowtarjeta.appendChild(mainRow);
});

/**
 * *************************************************************************************
 * ***************************REPORTES**********************************************************
 */

$("#bodyContent").on("change", "#reportTypeSelect", function (e) {
	let reportTypeSelect = document.getElementById("reportTypeSelect");
	//console.log(reportTypeSelect.selectedOptions[0].value);
});

/**
 * Historial de cajas: componente de fecha unificado, filtro por usuario,
 * búsqueda local y actualización por AJAX.
 */
(function () {
	const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Setiembre", "Octubre", "Noviembre", "Diciembre"];
	const parseIso = (valor) => {
		const partes = String(valor || "").split("-").map(Number);
		if (partes.length !== 3 || partes.some((n) => !Number.isFinite(n))) return null;
		return new Date(partes[0], partes[1] - 1, partes[2]);
	};
	const formatoVisible = (valor) => {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(valor || "")) return valor || "";
		const [y, m, d] = valor.split("-");
		return `${d}/${m}/${y}`;
	};
	const nombreMes = (date) => `${MESES[date.getMonth()]} ${date.getFullYear()}`;

	const tituloRango = (start, end) => {
		const inicio = parseIso(start);
		const fin = parseIso(end);
		if (!inicio || !fin) return { titulo: "Período seleccionado", detalle: "" };
		const dias = Math.round((fin - inicio) / 86400000) + 1;
		const mismoMes = inicio.getMonth() === fin.getMonth() && inicio.getFullYear() === fin.getFullYear();
		const primerosDias = inicio.getDate() === 1;
		const ultimoDiaDelMes = fin.getDate() === new Date(fin.getFullYear(), fin.getMonth() + 1, 0).getDate();
		if (mismoMes) {
			return {
				titulo: nombreMes(inicio),
				detalle: `${primerosDias && ultimoDiaDelMes ? "Mes completo" : `Del ${formatoVisible(start)} al ${formatoVisible(end)}`} · ${dias} día(s)`
			};
		}
		return {
			titulo: `${nombreMes(inicio)} – ${nombreMes(fin)}`,
			detalle: `${primerosDias && ultimoDiaDelMes ? "Meses completos" : `Del ${formatoVisible(start)} al ${formatoVisible(end)}`} · ${dias} día(s)`
		};
	};

	const actualizarCorte = (titulo, detalle) => {
		const tituloEl = document.getElementById("cajasCorteTitulo");
		const detalleEl = document.getElementById("cajasCorteDetalle");
		if (tituloEl && titulo) tituloEl.textContent = titulo;
		if (detalleEl && detalle) detalleEl.textContent = detalle;
	};

	let totalCajas = 0;

	const actualizarResultado = (visibles, total) => {
		const resultado = document.getElementById("cajasCorteResultado");
		if (!resultado) return;
		resultado.textContent = visibles === total ? String(total) : `${visibles} de ${total}`;
	};

	const aplicarBusqueda = () => {
		const buscador = document.getElementById("cajasBuscar");
		if (!buscador) return;
		// Al borrar la búsqueda hay que volver a mostrar las filas, no solo
		// actualizar el contador. Era el bug que dejaba la tabla "vacía".
		if (window.filtrarTablaPorTexto) {
			window.filtrarTablaPorTexto("#cajasHistorialTabla", buscador.value);
		}
		if (buscador.value.trim() === "") {
			actualizarResultado(totalCajas, totalCajas);
			return;
		}
		const resultado = window.filtrarTablaPorTexto
			? window.filtrarTablaPorTexto("#cajasHistorialTabla", buscador.value)
			: { visibles: 0, total: 0 };
		actualizarResultado(resultado.visibles, totalCajas);
	};

	const mostrarError = (texto) => {
		const error = document.getElementById("cajasFiltroError");
		if (!error) return;
		error.textContent = texto;
		error.classList.remove("d-none");
	};

	const limpiarError = () => {
		const error = document.getElementById("cajasFiltroError");
		if (!error) return;
		error.textContent = "";
		error.classList.add("d-none");
	};

	const cerrarPanelUsuario = () => {
		const panel = document.getElementById("cajasUsuarioPanel");
		const toggle = document.getElementById("cajasUsuarioToggle");
		if (panel) panel.classList.add("d-none");
		if (toggle) toggle.setAttribute("aria-expanded", "false");
	};

	const filtrarListaUsuarios = () => {
		const buscador = document.getElementById("cajasUsuarioBuscar");
		const lista = document.getElementById("cajasUsuarioLista");
		if (!buscador || !lista) return;
		const termino = buscador.value.trim().toLowerCase();
		const opciones = Array.from(lista.querySelectorAll(".cajas-usuario-opcion"));
		let visibles = 0;
		opciones.forEach((opcion) => {
			const coincide = termino === "" || (opcion.dataset.nombre || "").toLowerCase().includes(termino);
			opcion.style.display = coincide ? "" : "none";
			if (coincide) visibles += 1;
		});
		let vacio = lista.querySelector(".cajas-usuario-vacio");
		if (visibles === 0) {
			if (!vacio) {
				vacio = document.createElement("div");
				vacio.className = "cajas-usuario-vacio";
				vacio.textContent = "No hay usuarios que coincidan.";
				lista.appendChild(vacio);
			}
			vacio.style.display = "";
		} else if (vacio) {
			vacio.style.display = "none";
		}
	};

	let componenteFecha = null;

	const rangoActual = () => {
		if (componenteFecha && typeof componenteFecha.getRange === "function") {
			return componenteFecha.getRange();
		}
		const root = document.getElementById("cajasFiltroFecha");
		if (!root) return null;
		return { start: root.dataset.start, end: root.dataset.end, mode: "rango" };
	};

	const resetUsuario = () => {
		const usuario = document.getElementById("cajasUsuario");
		const etiqueta = document.getElementById("cajasUsuarioLabel");
		if (usuario) usuario.value = "0";
		if (etiqueta) etiqueta.textContent = "Todos los usuarios";
		const lista = document.getElementById("cajasUsuarioLista");
		if (lista) {
			lista.querySelectorAll(".cajas-usuario-opcion").forEach((opcion) => {
				opcion.classList.toggle("activo", opcion.dataset.id === "0");
			});
		}
	};

	const cargarFiltro = async (limpiarBusqueda, pagina = 1) => {
		const rango = rangoActual();
		if (!rango || !rango.start || !rango.end) {
			return mostrarError("Selecciona un rango o un mes válido.");
		}
		if (rango.start > rango.end) {
			return mostrarError("La fecha inicial no puede ser mayor que la final.");
		}

		limpiarError();
		if (componenteFecha && typeof componenteFecha.setLoading === "function") {
			componenteFecha.setLoading(true);
		}
		const contenedorCajas = document.getElementById("cajasHistorial");
		if (contenedorCajas && window.LumiereUI && window.LumiereUI.showTableSkeleton) {
			window.LumiereUI.showTableSkeleton(contenedorCajas, 6, 6);
		}

		try {
			const datos = new FormData();
			datos.append("start", rango.start);
			datos.append("end", rango.end);
			const usuario = document.getElementById("cajasUsuario");
			datos.append("usuario", usuario ? usuario.value || "0" : "0");
			const selectorPorPagina = document.getElementById("cajasPorPagina");
			datos.append("porPagina", selectorPorPagina ? selectorPorPagina.value : "20");
			datos.append("page", String(Math.max(1, pagina)));

			const respuesta = await fetch("/facturacion/cajas/filtrar", { method: "POST", body: datos });
			if (respuesta.status === 422) {
				const error = await respuesta.json();
				throw new Error(error.error || "Rango de fechas inválido.");
			}
			if (!respuesta.ok) throw new Error("No se pudo consultar el historial.");
			const html = await respuesta.text();
			const contenedor = document.getElementById("cajasHistorial");
			if (contenedor) contenedor.innerHTML = html;

			const corte = tituloRango(rango.start, rango.end);
			const tituloHeader = respuesta.headers.get("X-Cajas-Titulo");
			const detalleHeader = respuesta.headers.get("X-Cajas-Detalle");
			actualizarCorte(
				tituloHeader ? decodeURIComponent(tituloHeader) : corte.titulo,
				detalleHeader ? decodeURIComponent(detalleHeader) : corte.detalle
			);
			const cantidad = Number(respuesta.headers.get("X-Cajas-Count") || 0);
			totalCajas = cantidad;
			actualizarResultado(cantidad, cantidad);
			const resumen = document.getElementById("cajasFiltroResumen");
			if (resumen) resumen.textContent = `${cantidad} caja(s) · ${formatoVisible(rango.start)} al ${formatoVisible(rango.end)}`;
			if (limpiarBusqueda) {
				const buscador = document.getElementById("cajasBuscar");
				if (buscador) buscador.value = "";
			}
			aplicarBusqueda();
		} catch (error) {
			mostrarError(error.message || "Error al filtrar las cajas.");
		} finally {
			if (componenteFecha && typeof componenteFecha.setLoading === "function") {
				componenteFecha.setLoading(false);
			}
		}
	};

	const seleccionarUsuario = (id, nombre) => {
		const hidden = document.getElementById("cajasUsuario");
		const label = document.getElementById("cajasUsuarioLabel");
		if (hidden) hidden.value = String(id);
		if (label) label.textContent = nombre || "Todos los usuarios";
		const lista = document.getElementById("cajasUsuarioLista");
		if (lista) {
			lista.querySelectorAll(".cajas-usuario-opcion").forEach((opcion) => {
				opcion.classList.toggle("activo", String(opcion.dataset.id) === String(id));
			});
		}
		cerrarPanelUsuario();
		cargarFiltro(true, 1);
	};

	const inicializarCajas = () => {
		const root = document.getElementById("cajasFiltroFecha");
		if (!root || typeof window.FiltroFecha !== "function") return;
		if (!componenteFecha || componenteFecha.root !== root) {
			const inicio = root.dataset.start || "";
			const fin = root.dataset.end || "";
			componenteFecha = new window.FiltroFecha({
				root: root,
				start: inicio,
				end: fin,
				onApply: () => cargarFiltro(true, 1),
				onReset: () => {
					resetUsuario();
					cargarFiltro(true, 1);
				}
			});
			window.cajasFiltroFecha = componenteFecha;
		}
		const totalEl = document.getElementById("cajasCorteResultado");
		const totalInicial = totalEl ? parseInt(totalEl.textContent, 10) : 0;
		totalCajas = Number.isFinite(totalInicial) ? totalInicial : 0;
		const buscador = document.getElementById("cajasBuscar");
		if (buscador && buscador.value.trim() !== "") {
			aplicarBusqueda();
		}
	};

	$("#bodyContent").on("click", "#cajasUsuarioToggle", function (evento) {
		evento.stopPropagation();
		const panel = document.getElementById("cajasUsuarioPanel");
		if (!panel) return;
		const abrir = panel.classList.contains("d-none");
		const rect = this.getBoundingClientRect();
		const espacioAbajo = window.innerHeight - rect.bottom;
		// Si el control está cerca del borde inferior, el panel se abre hacia arriba.
		panel.classList.toggle("abre-arriba", espacioAbajo < 340 && rect.top > 340);
		panel.classList.toggle("d-none", !abrir);
		this.setAttribute("aria-expanded", abrir ? "true" : "false");
		if (abrir) {
			const buscador = document.getElementById("cajasUsuarioBuscar");
			if (buscador) {
				buscador.value = "";
				filtrarListaUsuarios();
				setTimeout(() => buscador.focus(), 30);
			}
		}
	});

	$("#bodyContent").on("click", "#cajasUsuarioPanel", function (evento) {
		evento.stopPropagation();
	});

	$("#bodyContent").on("input keyup", "#cajasUsuarioBuscar", filtrarListaUsuarios);

	$("#bodyContent").on("click", ".cajas-usuario-opcion", function () {
		seleccionarUsuario(this.dataset.id || "0", this.dataset.nombre || "Todos los usuarios");
	});

	$(document).on("click", function (evento) {
		if (!evento.target.closest || !evento.target.closest("#cajasUsuarioPanel, #cajasUsuarioToggle")) {
			cerrarPanelUsuario();
		}
	});

	$("#bodyContent").on("click", "#cajasHistorial .pagina-btn", function () {
		const pagina = parseInt(this.dataset.page, 10);
		if (!Number.isNaN(pagina) && pagina > 0) {
			cargarFiltro(true, pagina);
		}
	});

	$("#bodyContent").on("change", "#cajasPorPagina", function () {
		cargarFiltro(true, 1);
	});

	$("#bodyContent").on("input keyup", "#cajasBuscar", aplicarBusqueda);

	document.addEventListener("pagina:cargada", function () {
		if (document.getElementById("cajasFiltroFecha")) {
			inicializarCajas();
		}
	});
	$(document).ready(inicializarCajas);
})();








/* Tooltip global para avisos de cajas: se dibuja fuera del table-responsive
   para que el overflow de la tabla no corte el texto. */
(function () {
    let tooltip = null;

    function obtenerTooltip() {
        if (!tooltip) {
            tooltip = document.createElement('div');
            tooltip.className = 'caja-tooltip-global';
            document.body.appendChild(tooltip);
        }
        return tooltip;
    }

    function mostrarTooltipCaja(elemento) {
        const texto = elemento && elemento.dataset ? elemento.dataset.tip : '';
        if (!texto) return;
        const tip = obtenerTooltip();
        tip.textContent = texto;
        tip.style.display = 'block';

        const rect = elemento.getBoundingClientRect();
        const ancho = tip.offsetWidth;
        const alto = tip.offsetHeight;
        let left = rect.left + rect.width / 2 - ancho / 2;
        left = Math.max(8, Math.min(left, window.innerWidth - ancho - 8));
        let top = rect.top - alto - 8;
        if (top < 8) top = rect.bottom + 8;
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
    }

    function ocultarTooltipCaja() {
        if (tooltip) tooltip.style.display = 'none';
    }

    $(document).on('mouseenter focusin', '.caja-alerta-dato', function () {
        mostrarTooltipCaja(this);
    });
    $(document).on('mouseleave focusout', '.caja-alerta-dato', ocultarTooltipCaja);
    $(window).on('scroll', ocultarTooltipCaja);
})();

/* --------------------------------------------------------------------------
 * Visor/editor XML de factura (reimpresión e historial)
 * ------------------------------------------------------------------------ */
let xmlFacturaActual = "";
let xmlFacturaTimer = null;
let xmlFacturaNumero = "";
let xmlGeoTree = null;
let xmlGeoPromise = null;

function xmlGeoLoad() {
    if (xmlGeoTree) return Promise.resolve(xmlGeoTree);
    if (xmlGeoPromise) return xmlGeoPromise;
    xmlGeoPromise = fetch("/ubicaciones/arbol", { credentials: "same-origin" })
        .then(function (r) { if (!r.ok) throw new Error("Sin ubicaciones"); return r.json(); })
        .then(function (json) {
            xmlGeoTree = json.provincias || {};
            return xmlGeoTree;
        })
        .catch(function () {
            xmlGeoTree = null;
            return null;
        })
        .finally(function () { xmlGeoPromise = null; });
    return xmlGeoPromise;
}

function xmlGeoSelect(group, field) {
    return document.querySelector('#xmlFacturaModal .xml-input[data-group="' + group + '"][data-field="' + field + '"]');
}

function xmlGeoAgregarOpciones(select, opciones, seleccionado, placeholder) {
    if (!select) return;
    select.innerHTML = "";
    const vacio = document.createElement("option");
    vacio.value = "";
    vacio.textContent = placeholder || "Sin configurar";
    select.appendChild(vacio);
    Object.keys(opciones || {}).forEach(function (codigo) {
        const dato = opciones[codigo];
        const opt = document.createElement("option");
        opt.value = codigo;
        opt.textContent = dato.nombre || dato;
        select.appendChild(opt);
    });
    select.value = seleccionado != null ? String(seleccionado) : "";
    if (select.value !== String(seleccionado || "")) select.value = "";
}

function xmlGeoFillCantones(group, seleccionado) {
    const provinciaSelect = xmlGeoSelect(group, "provincia");
    const cantonSelect = xmlGeoSelect(group, "canton");
    if (!provinciaSelect || !cantonSelect) return;
    const cantones = xmlGeoTree?.[provinciaSelect.value]?.cantones || {};
    xmlGeoAgregarOpciones(cantonSelect, cantones, seleccionado, "Sin configurar");
    xmlGeoFillDistritos(group, "");
}

function xmlGeoFillDistritos(group, seleccionado) {
    const provinciaSelect = xmlGeoSelect(group, "provincia");
    const cantonSelect = xmlGeoSelect(group, "canton");
    const distritoSelect = xmlGeoSelect(group, "distrito");
    if (!provinciaSelect || !cantonSelect || !distritoSelect) return;
    const distritos = xmlGeoTree?.[provinciaSelect.value]?.cantones?.[cantonSelect.value]?.distritos || {};
    xmlGeoAgregarOpciones(distritoSelect, distritos, seleccionado, "Sin configurar");
}

function xmlGeoPopulate(datos) {
    if (!xmlGeoTree || !datos) return;
    ["emisor", "receptor"].forEach(function (group) {
        const valores = datos[group] || {};
        const provinciaSelect = xmlGeoSelect(group, "provincia");
        if (!provinciaSelect) return;
        xmlGeoAgregarOpciones(provinciaSelect, xmlGeoTree, valores.provincia, "Sin configurar");
        xmlGeoFillCantones(group, valores.canton);
        const cantonSelect = xmlGeoSelect(group, "canton");
        if (cantonSelect) cantonSelect.value = valores.canton || "";
        xmlGeoFillDistritos(group, valores.distrito);
        const distritoSelect = xmlGeoSelect(group, "distrito");
        if (distritoSelect) distritoSelect.value = valores.distrito || "";
    });
}

$(document).on("change", '#xmlFacturaModal select[data-field="provincia"]', function () {
    const group = this.dataset.group;
    xmlGeoFillCantones(group, "");
    xmlFacturaProgramarPreview();
});

$(document).on("change", '#xmlFacturaModal select[data-field="canton"]', function () {
    const group = this.dataset.group;
    xmlGeoFillDistritos(group, "");
    xmlFacturaProgramarPreview();
});

function xmlFacturaCampoValor(input) {
    return input ? String(input.value || "") : "";
}

function xmlFacturaRecogerDatos() {
    const datos = { factura: {}, emisor: {}, receptor: {}, lineas: [] };
    document.querySelectorAll("#xmlFacturaModal .xml-input").forEach(function (input) {
        const grupo = input.dataset.group;
        const campo = input.dataset.field;
        if (!datos[grupo]) datos[grupo] = {};
        datos[grupo][campo] = input.value;
    });
    document.querySelectorAll("#xmlFacturaLineas .xml-line-card").forEach(function (fila) {
        const linea = {};
        fila.querySelectorAll(".xml-line-input").forEach(function (input) {
            linea[input.dataset.field] = input.value;
        });
        datos.lineas.push(linea);
    });
    return datos;
}

function xmlFacturaRenderLineas(lineas) {
    const cuerpo = document.getElementById("xmlFacturaLineas");
    if (!cuerpo) return;
    cuerpo.innerHTML = (lineas || []).map(function (linea, index) {
        const campos = [
            ["codigo", "Código", linea.codigo, "Código comercial", "xml-line-short"],
            ["cantidad", "Cantidad", linea.cantidad, "1", "xml-line-short"],
            ["unidad", "Unidad", linea.unidad || "Unid", "Unid", "xml-line-short"],
            ["precio", "Precio unitario", linea.precio, "0.00", "xml-line-short"],
            ["descuento", "Descuento %", linea.descuento, "0", "xml-line-short"],
            ["iva", "IVA %", linea.iva, "13", "xml-line-short"],
        ];
        return `<div class="xml-line-card">
            <div class="xml-line-head"><strong>Línea ${index + 1}</strong></div>
            <div class="xml-line-grid">
                <input type="hidden" class="xml-line-input" data-index="${index}" data-field="cabys" value="${escapeHtml(linea.cabys || "")}">
                ${campos.map(function (campo) {
                    return `<label class="${campo[4]}"><span>${campo[1]}</span><input type="text" class="form-control xml-line-input" data-index="${index}" data-field="${campo[0]}" value="${escapeHtml(campo[2] || "")}" placeholder="${campo[3]}"></label>`;
                }).join("")}
                <label class="xml-line-detail"><span>Detalle</span><input type="text" class="form-control xml-line-input" data-index="${index}" data-field="detalle" value="${escapeHtml(linea.detalle || "")}" placeholder="Descripción del producto"></label>
            </div>
        </div>`;
    }).join("") || '<div class="xml-empty-lines">Sin líneas para editar.</div>';
}

function xmlFacturaResaltar(xml) {
    let escapado = String(xml || "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;");
    escapado = escapado
        .replace(/(&lt;!--[\s\S]*?--&gt;)/g, '<span class="xml-comment">$1</span>')
        .replace(/(&lt;\?[\s\S]*?\?&gt;)/g, '<span class="xml-decl">$1</span>');
    return escapado.replace(/(&lt;\/?)([\w:.-]+)([\s\S]*?)(\/?&gt;)/g, function (match, apertura, etiqueta, atributos, cierre) {
        const atributosResaltados = atributos.replace(/([\w:.-]+)(=)(&quot;[\s\S]*?&quot;|&#39;[\s\S]*?&#39;)/g, '<span class="xml-attr">$1</span>$2<span class="xml-val">$3</span>');
        return '<span class="xml-tag">' + apertura + etiqueta + '</span>' + atributosResaltados + '<span class="xml-tag">' + cierre + '</span>';
    });
}

function xmlFacturaSetPreview(xml) {
    const preview = document.getElementById("xmlFacturaPreview");
    if (!preview) return;
    preview.innerHTML = xml ? xmlFacturaResaltar(xml) : "";
}

function xmlFacturaPintar(datos, xml) {
    xmlGeoPopulate(datos);
    document.querySelectorAll("#xmlFacturaModal .xml-input").forEach(function (input) {
        const valor = datos?.[input.dataset.group]?.[input.dataset.field];
        input.value = valor == null ? "" : String(valor);
    });
    xmlFacturaRenderLineas(datos?.lineas || []);
    xmlFacturaActual = xml || "";
    xmlFacturaSetPreview(xmlFacturaActual);
}

async function xmlFacturaActualizarPreview() {
    if (!xmlFacturaNumero) return;
    const status = document.getElementById("xmlFacturaStatus");
    if (status) status.textContent = "Generando XML…";
    const token = document.querySelector('meta[name="csrf-token"]')?.content || "";
    try {
        const respuesta = await fetch("/facturacion/xmlFacturaPreview", {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
            body: JSON.stringify({ fac: xmlFacturaNumero, datos: xmlFacturaRecogerDatos() }),
        });
        const json = await respuesta.json();
        if (!respuesta.ok || !json.ok) throw new Error(json.msg || "No se pudo generar el XML.");
        xmlFacturaActual = json.xml || "";
        xmlFacturaSetPreview(xmlFacturaActual);
        if (status) status.textContent = "";
    } catch (error) {
        if (status) status.textContent = error.message;
    }
}

function xmlFacturaProgramarPreview() {
    clearTimeout(xmlFacturaTimer);
    xmlFacturaTimer = setTimeout(xmlFacturaActualizarPreview, 350);
}

$(document).on("click", ".xmlFacturaBtn", async function () {
    const fac = this.dataset.fac || "";
    xmlFacturaNumero = fac;
    const modal = $("#xmlFacturaModal");
    const status = document.getElementById("xmlFacturaStatus");
    document.getElementById("xmlFacturaNumero").textContent = "#" + fac;
    xmlFacturaSetPreview("");
    if (status) status.textContent = "";
    modal.modal("show");
    try {
        const [respuesta] = await Promise.all([
            fetch("/facturacion/xmlFacturaDatos?fac=" + encodeURIComponent(fac)),
            xmlGeoLoad(),
        ]);
        const json = await respuesta.json();
        if (!respuesta.ok || !json.ok) throw new Error(json.msg || "No se pudo cargar la factura.");
        xmlFacturaPintar(json.datos, json.xml);
    } catch (error) {
        xmlFacturaSetPreview(error.message);
    }
});

$(document).on("input change", "#xmlFacturaModal .xml-input, #xmlFacturaLineas .xml-line-input", xmlFacturaProgramarPreview);

$(document).on("click", "#xmlFacturaCopiar", async function () {
    if (!xmlFacturaActual) return;
    try {
        await navigator.clipboard.writeText(xmlFacturaActual);
        const status = document.getElementById("xmlFacturaStatus");
        if (status) status.textContent = "XML copiado.";
        const boton = document.getElementById("xmlFacturaCopiar");
        if (boton) {
            const original = boton.innerHTML;
            boton.innerHTML = '<i class="bi bi-check2"></i> Copiado';
            setTimeout(function () { boton.innerHTML = original; }, 1600);
        }
        setTimeout(function () { if (status) status.textContent = ""; }, 1800);
    } catch (error) {
        const status = document.getElementById("xmlFacturaStatus");
        if (status) status.textContent = "No se pudo copiar.";
    }
});

$(document).on("click", "#xmlFacturaDescargar", function () {
    if (!xmlFacturaActual) return;
    const blob = new Blob([xmlFacturaActual], { type: "application/xml;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = "factura-" + xmlFacturaNumero + "-v4.4.xml";
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
});

$(document).on("hidden.bs.modal", "#xmlFacturaModal", function () {
    clearTimeout(xmlFacturaTimer);
    xmlFacturaNumero = "";
});
