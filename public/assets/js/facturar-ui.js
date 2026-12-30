/**
 * Refuerzos de la pantalla de facturación: datos de envío, saldo a favor
 * y reimpresión rápida de la última factura.
 */
(function () {
	$(function () {
		let envioSnapshot = null;
		let envioConfirmado = false;
		function datosEnvio() {
			return {
				persona: (document.getElementById("envioPersona")?.value || "").trim(),
				telefono: (document.getElementById("envioTelefono")?.value || "").trim(),
				direccion: (document.getElementById("envioDireccion")?.value || "").trim(),
				referencia: (document.getElementById("envioReferencia")?.value || "").trim(),
				notas: (document.getElementById("envioNotas")?.value || "").trim(),
				costo: (document.getElementById("envioCosto")?.value || "0.00").trim(),
			};
		}

		function renderResumenEnvio() {
			const resumen = document.getElementById("envioResumen");
			if (!resumen) return;
			const datos = datosEnvio();
			// La dirección es el dato mínimo. Sin dirección no se muestran
			// personas, teléfonos ni referencias sueltas en el comprobante.
			if (!datos.direccion) {
				resumen.innerHTML = '<span class="envio-sin-datos">Sin datos de envío.</span>';
				return;
			}
			const filas = [];
			if (datos.persona) filas.push(`<div class="envio-resumen-line"><strong>Recibe:</strong><span>${escapeHtml(datos.persona)}</span></div>`);
			if (datos.telefono) filas.push(`<div class="envio-resumen-line"><strong>Teléfono:</strong><span>${escapeHtml(datos.telefono)}</span></div>`);
			if (datos.direccion) filas.push(`<div class="envio-resumen-line"><strong>Dirección:</strong><span>${escapeHtml(datos.direccion)}</span></div>`);
			if (datos.referencia) filas.push(`<div class="envio-resumen-line"><strong>Referencia:</strong><span>${escapeHtml(datos.referencia)}</span></div>`);
			if (datos.notas) filas.push(`<div class="envio-resumen-line"><strong>Notas:</strong><span>${escapeHtml(datos.notas)}</span></div>`);
			filas.push(`<div class="envio-resumen-line"><strong>Envío:</strong><span>₡${Number(String(datos.costo).replace(",", "") || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span></div>`);
			resumen.innerHTML = filas.join("");
		}

		window.renderEnvioResumen = renderResumenEnvio;
		window.limpiarDatosEnvioFactura = limpiarDatosEnvio;

		$(document).on("show.bs.modal", "#datosEnvioModal", function () {
			const datos = datosEnvio();
			envioSnapshot = JSON.parse(JSON.stringify(datos));
			envioConfirmado = false;
		});

		$(document).on("hidden.bs.modal", "#datosEnvioModal", function () {
			if (envioConfirmado || !envioSnapshot) return;
			const mapa = {
				envioPersona: "persona",
				envioTelefono: "telefono",
				envioDireccion: "direccion",
				envioReferencia: "referencia",
				envioNotas: "notas",
				envioCosto: "costo",
			};
			Object.keys(mapa).forEach(function (id) {
				const el = document.getElementById(id);
				if (el) el.value = envioSnapshot[mapa[id]] || "";
			});
			renderResumenEnvio();
		});

		function abrirDatosEnvio() {
			const modal = $("#datosEnvioModal");
			if (!modal.length) return;
			renderResumenEnvio();
			modal.modal("show");
		}

		function limpiarDatosEnvio() {
			["envioPersona", "envioTelefono", "envioDireccion", "envioReferencia", "envioNotas"].forEach((id) => {
				const el = document.getElementById(id);
				if (el) el.value = "";
			});
			const costo = document.getElementById("envioCosto");
			if (costo) costo.value = "0.00";
			const precio = document.getElementById("precioEnvio");
			if (precio) precio.value = "0.00";
			renderResumenEnvio();
			getSubTotalAndTotal();
		}

		$(document).on("click", "#guardarDatosEnvio", function () {
			const datos = datosEnvio();
			if (!datos.direccion) {
				const tieneDetalle = datos.persona || datos.telefono || datos.referencia || datos.notas;
				if (tieneDetalle) {
					Swal.fire({
						title: "Falta la dirección de envío",
						text: "Completá la dirección para guardar los datos de envío.",
						icon: "warning",
						confirmButtonText: "Entendido",
					});
					return;
				}
			}
			const costo = document.getElementById("envioCosto");
			const precio = document.getElementById("precioEnvio");
			if (precio) precio.value = costo ? costo.value : "0.00";
			renderResumenEnvio();
			envioConfirmado = true;
			$("#datosEnvioModal").modal("hide");
			getSubTotalAndTotal();
		});

		$(document).on("click", "#btnEditarEnvio", function (evento) {
			evento.preventDefault();
			abrirDatosEnvio();
		});

		$(document).on("click", "#quitarEnvioBtn", function () {
			limpiarDatosEnvio();
			envioConfirmado = true;
			$("#datosEnvioModal").modal("hide");
			const local = document.getElementById("btnTypeLocal");
			if (local) local.click();
		});

		$(document).on("click", "#btnTypeEnvio", function () {
			setTimeout(function () {
				if ($("#btnTypeEnvio").hasClass("active")) abrirDatosEnvio();
			}, 20);
		});

		function ajustarTotalVisible() {
			const monto = document.getElementById("totalFactAmount");
			if (!monto) return;
			// El símbolo de moneda ya no va dentro del número. Además del
			// ajuste por ancho, se fija un tamaño base según la longitud para
			// que hasta un monto de 100 millones quede dentro de la tarjeta.
			const texto = String(monto.textContent || "").trim();
			const digitos = texto.replace(/\D/g, "").length;
			monto.style.fontSize = "";
			let tamano = parseFloat(getComputedStyle(monto).fontSize) || 48;
			if (digitos >= 12) tamano = Math.min(tamano, 34);
			else if (digitos >= 10) tamano = Math.min(tamano, 42);
			else if (digitos >= 8) tamano = Math.min(tamano, 50);
			monto.style.fontSize = tamano + "px";
			const minimo = 20;
			let intentos = 0;
			while (tamano > minimo && intentos < 30) {
				const anchoDisponible = monto.clientWidth;
				if (!anchoDisponible || monto.scrollWidth <= anchoDisponible + 1) break;
				tamano -= 1;
				monto.style.fontSize = tamano + "px";
				intentos++;
			}
		}

		let observadorTotal = null;
		function conectarObservadorTotal() {
			const monto = document.getElementById("totalFactAmount");
			if (!monto) return;
			if (observadorTotal) observadorTotal.disconnect();
			if (window.MutationObserver) {
				observadorTotal = new MutationObserver(ajustarTotalVisible);
				observadorTotal.observe(monto, {
					childList: true,
					characterData: true,
					subtree: true,
				});
			}
			ajustarTotalVisible();
		}

		$(function () {
			$(window).on("resize", ajustarTotalVisible);
			$(document).on("pagina:cargada", function () {
				setTimeout(conectarObservadorTotal, 30);
			});
			setTimeout(conectarObservadorTotal, 50);
		});

		window.modalidadPagoEnvioActual = function () {
			const select = document.getElementById("formaPagoEnvio");
			const valor = select ? String(select.value || "contado") : "contado";
			return ["contado", "contra_entrega", "abono"].indexOf(valor) !== -1 ? valor : "contado";
		};

		function actualizarMetodosPagoActivos() {
			const multi = document.getElementById("MultiTipoPagoFact");
			const esMultiple = !!(multi && multi.checked);
			document.querySelectorAll("#FacSendModal .fac-pagos-grid > .card").forEach(function (card) {
				const radio = card.querySelector(".fact_rbRadiosBtns");
				const toggle = card.querySelector(".switchGroupAmount");
				const activo = esMultiple
					? !!(toggle && toggle.checked)
					: !!(radio && radio.checked);
				card.classList.toggle("pago-metodo-activo", activo);
			});
		}

		function pintarEstilosPagoMultiple() {
			const check = document.getElementById("MultiTipoPagoFact");
			if (!check || !check.checked) return;
			document.querySelectorAll("#FacSendModal .modal-body > .card").forEach(function (card) {
				const toggle = card.querySelector(".switchGroupAmount");
				const activo = !!(toggle && toggle.checked);
				card.classList.toggle("pago-card-seleccionado", activo);
				const header = card.querySelector(".cardHeaderSwitch");
				if (header) header.classList.toggle("selectedMethodPay", activo);
			});
		}

		function pintarMetodosPago() {
			const check = document.getElementById("MultiTipoPagoFact");
			const multi = !!(check && check.checked);
			document.querySelectorAll(".fac-metodo-opcion").forEach(function (boton) {
				const activo = String(boton.dataset.multipago || "0") === (multi ? "1" : "0");
				boton.classList.toggle("is-active", activo);
				boton.setAttribute("aria-checked", activo ? "true" : "false");
			});
			const ayuda = document.getElementById("facMetodosHelp");
			if (ayuda) {
				ayuda.textContent = multi
					? "Combiná el total entre efectivo, tarjeta, transferencia y SINPE."
					: "El cobro se registra con un único método.";
			}
			pintarEstilosPagoMultiple();
			actualizarMetodosPagoActivos();
		}

		$(document).on("click", ".fac-metodo-opcion", function () {
			const check = document.getElementById("MultiTipoPagoFact");
			if (!check) return;
			check.checked = String(this.dataset.multipago || "0") === "1";
			check.dispatchEvent(new Event("change", { bubbles: true }));
			pintarMetodosPago();
		});

		$(document).on("change", "#MultiTipoPagoFact", pintarMetodosPago);
		$(document).on("change", "#FacSendModal .switchGroupAmount", function () {
			window.setTimeout(function () {
				pintarEstilosPagoMultiple();
				actualizarMetodosPagoActivos();
			}, 20);
		});
		$(document).on("change", "#FacSendModal .fact_rbRadiosBtns", function () {
			window.setTimeout(actualizarMetodosPagoActivos, 20);
		});
		$(document).on("shown.bs.modal", "#FacSendModal", function () {
			window.setTimeout(function () {
				pintarEstilosPagoMultiple();
				actualizarMetodosPagoActivos();
			}, 80);
		});

		function pagaConNumero(valor) {
			let texto = String(valor == null ? 0 : valor).trim().replace(/\s/g, "").replace(/[^0-9.,-]/g, "");
			if (texto === "") return 0;
			const ultimaComa = texto.lastIndexOf(",");
			const ultimoPunto = texto.lastIndexOf(".");
			if (ultimaComa >= 0 && ultimoPunto >= 0) {
				// Formato "30,000.00" o "30.000,00": el último separador es decimal.
				if (ultimaComa > ultimoPunto) {
					texto = texto.replace(/\./g, "").replace(",", ".");
				} else {
					texto = texto.replace(/,/g, "");
				}
			} else if (ultimaComa >= 0) {
				const partes = texto.split(",");
				if (partes.length === 2 && partes[1].length === 2) {
					texto = partes[0] + "." + partes[1];
				} else {
					texto = texto.replace(/,/g, "");
				}
			}
			const numero = parseFloat(texto);
			return Number.isFinite(numero) ? numero : 0;
		}

		function efectivoEstaActivo() {
			const modalidad = typeof window.modalidadPagoEnvioActual === "function" ? window.modalidadPagoEnvioActual() : "contado";
			if (modalidad === "contra_entrega") return false;
			const multi = document.getElementById("MultiTipoPagoFact");
			if (multi && multi.checked) {
				const switchEfectivo = document.querySelector(".switchGroupAmount[data-inputval='efectivoInputs']");
				return !!(switchEfectivo && switchEfectivo.checked);
			}
			const radio = document.getElementById("fact_rbRadioEfectivo");
			return !!(radio && radio.checked);
		}

		function pagaConSugerida(monto) {
			const activo = document.getElementById("redondeoPagosActivo");
			const multiploInput = document.getElementById("redondeoPagosMultiplo");
			const multiplo = multiploInput ? pagaConNumero(multiploInput.value) : 0;
			if (activo && activo.value === "1" && multiplo > 1 && monto > 0) {
				return Math.ceil(monto / multiplo) * multiplo;
			}
			return monto;
		}

		function actualizarVuelto(forzarSugerido) {
			const input = document.getElementById("pagaConEfectivo");
			const caja = document.getElementById("facVueltoBox");
			const valor = document.getElementById("facVuelto");
			const ayuda = document.getElementById("facPagaConHint");
			if (!input || !caja || !valor) return;
			const activo = efectivoEstaActivo();
			input.disabled = !activo;
			if (!activo) {
				input.value = "0.00";
				input.dataset.auto = "1";
				caja.classList.remove("is-positive", "is-negative");
				caja.classList.add("is-exact");
				valor.textContent = "₡0.00";
				if (ayuda) ayuda.textContent = "";
				return;
			}
			const monto = pagaConNumero(document.querySelector(".efectivoInputs_monto")?.value || 0);
			const sugerida = pagaConSugerida(monto);
			if (forzarSugerido || input.dataset.auto !== "0" || input.value === "" || input.value === "0.00") {
				input.value = formatearMonto(sugerida);
				input.dataset.auto = "1";
			}
			const paga = pagaConNumero(input.value);
			const diferencia = paga - monto;
			caja.classList.remove("is-positive", "is-negative", "is-exact");
			if (diferencia > 0.009) {
				caja.classList.add("is-positive");
				valor.textContent = "₡" + formatearMonto(diferencia);
			} else if (diferencia < -0.009) {
				caja.classList.add("is-negative");
				valor.textContent = "Falta ₡" + formatearMonto(Math.abs(diferencia));
			} else {
				caja.classList.add("is-exact");
				valor.textContent = "₡0.00";
			}
			if (ayuda) {
				const conRedondeo = sugerida > monto + 0.009;
				ayuda.textContent = conRedondeo
					? "Sugerido con redondeo a ₡" + formatearMonto(sugerida) + "."
					: "";
			}
		}

		window.datosPagaConResumen = function () {
			if (!efectivoEstaActivo()) return { activo: false };
			const input = document.getElementById("pagaConEfectivo");
			const monto = pagaConNumero(document.querySelector(".efectivoInputs_monto")?.value || 0);
			const paga = pagaConNumero(input ? input.value : 0);
			return { activo: true, monto, paga, vuelto: paga - monto };
		};

		window.validarPagaConEfectivo = function () {
			if (!efectivoEstaActivo()) return true;
			const datos = window.datosPagaConResumen();
			if (datos.paga + 0.009 < datos.monto) {
				Swal.fire({
					position: "top",
					title: "Paga con es menor al monto",
					text: "El efectivo recibido no cubre la parte que se está aplicando.",
					icon: "error",
					confirmButtonText: "OK",
				});
				return false;
			}
			return true;
		};

		$(document).on("shown.bs.modal", "#FacSendModal", function () {
			window.setTimeout(function () { actualizarVuelto(true); }, 120);
		});
		$(document).on("input", "#pagaConEfectivo", function () {
			this.dataset.auto = "0";
			actualizarVuelto(false);
		});
		$(document).on("blur", "#pagaConEfectivo", function () {
			const n = pagaConNumero(this.value);
			this.value = formatearMonto(n);
			actualizarVuelto(false);
		});
		$(document).on("input change", "#FacSendModal .efectivoInputs_monto", function () {
			actualizarVuelto(false);
		});
		$(document).on("change", "#fact_rbRadioEfectivo, #FacSendModal .switchGroupAmount, #MultiTipoPagoFact", function () {
			window.setTimeout(function () { actualizarVuelto(true); }, 40);
		});

		function tarjetaMetodoPago(clave) {
			return document.querySelector('#FacSendModal .fac-pagos-grid > .card[data-metodo-pago="' + clave + '"]');
		}

		function metodosPagoActivos() {
			return Array.prototype.slice.call(document.querySelectorAll("#FacSendModal .fac-pagos-grid > .card.pago-metodo-activo"));
		}

		function prepararAccionesMetodos() {
			document.querySelectorAll("#FacSendModal .fac-pagos-grid > .card").forEach(function (card) {
				if (card.querySelector(".fac-metodo-acciones")) return;
				const acciones = document.createElement("div");
				acciones.className = "fac-metodo-acciones";
				acciones.innerHTML = '<button type="button" class="fac-accion-cambiar" data-accion="cambiar"><i class="bi bi-arrow-left-right"></i> Cambiar método</button>' +
					'<button type="button" class="fac-accion-quitar" data-accion="quitar">Quitar</button>';
				const header = card.querySelector(".cardHeaderSwitch");
				if (header) header.appendChild(acciones);
			});
		}

		function actualizarAccionesMetodos() {
			const activos = metodosPagoActivos().length;
			document.querySelectorAll("#FacSendModal .fac-pagos-grid > .card").forEach(function (card) {
				const quitar = card.querySelector(".fac-accion-quitar");
				if (quitar) quitar.hidden = activos <= 1;
			});
			const agregar = document.getElementById("facAgregarMetodoPago");
			if (agregar) agregar.disabled = activos >= 4;
		}


		function actualizarAvisoSaldoPago() {
			const aviso = document.getElementById("facPagoSaldoAviso");
			if (!aviso) return;
			const totalEl = document.getElementById("totalFactAmount");
			const saldoGuardado = localStorage.getItem("saldo");
			const haySaldo = !!totalEl && saldoGuardado != null && saldoGuardado != "false" && saldoGuardado != "undefined";
			aviso.hidden = !haySaldo;
			if (!haySaldo) return;
			const num = (v) => parseFloat(String(v || "0").replace(/,/g, "")) || 0;
			const fc = (v) => "\u20a1" + Number(v || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			const total = num(totalEl.dataset.amount);
			const aPagar = num(totalEl.dataset.amountsaldo);
			const usado = Math.max(0, total - aPagar);
			const monto = document.getElementById("facPagoSaldoMonto");
			const restante = document.getElementById("facPagoSaldoAPagar");
			if (monto) monto.textContent = fc(usado);
			if (restante) restante.textContent = fc(aPagar);
		}

		function sincronizarMetodosPago() {
			let activos = metodosPagoActivos();
			if (activos.length === 0) {
				const efectivo = tarjetaMetodoPago("efectivo");
				if (efectivo) {
					efectivo.classList.add("pago-metodo-activo");
					activos = [efectivo];
				}
			}
			const modalidadActualPago = typeof window.modalidadPagoEnvioActual === "function"
				? window.modalidadPagoEnvioActual()
				: "contado";
			if (activos.length === 1 && modalidadActualPago !== "abono" && modalidadActualPago !== "contra_entrega") {
				const unico = activos[0].querySelector(".lbMontoToPay");
				if (unico && !unico.disabled && pagaConNumero(unico.value) <= 0) {
					// Si hay saldo a favor aplicado, el monto a cobrar es el que queda
					// despues del saldo (data-amountsaldo), no el total bruto. Antes se
					// rellenaba con el total y se cobraba en efectivo aunque el saldo
					// cubriera toda la factura.
					const totalFactura = pagaConNumero(document.getElementById("totalFactAmount")?.dataset.amount || 0);
					const saldoGuardado = localStorage.getItem("saldo");
					const haySaldo = saldoGuardado != null && saldoGuardado != "false" && saldoGuardado != "undefined";
					const montoConSaldo = pagaConNumero(document.getElementById("totalFactAmount")?.dataset.amountsaldo || 0);
					const monto = haySaldo ? montoConSaldo : totalFactura;
					if (monto > 0) unico.value = monto.toFixed(2);
				}
			}
			const multi = activos.length > 1;
			const check = document.getElementById("MultiTipoPagoFact");
			if (check) check.checked = multi;
			document.querySelectorAll("#FacSendModal .fac-pagos-grid > .card").forEach(function (card) {
				const activo = card.classList.contains("pago-metodo-activo");
				const radio = card.querySelector(".fact_rbRadiosBtns");
				const toggle = card.querySelector(".switchGroupAmount");
				if (toggle) toggle.checked = activo && multi;
				if (radio && !multi) radio.checked = activo;
			});
			if (!multi && activos[0]) {
				const radio = activos[0].querySelector(".fact_rbRadiosBtns");
				if (radio) radio.checked = true;
			}
			actualizarMetodosPagoActivos();
			pintarEstilosPagoMultiple();
			actualizarAccionesMetodos();
			actualizarAvisoSaldoPago();
			window.setTimeout(function () { actualizarVuelto(false); }, 20);
		}

		function cerrarPickerMetodo() {
			const picker = document.getElementById("facMetodoPicker");
			if (picker) picker.hidden = true;
		}

		function abrirPickerMetodo(modo, card) {
			const picker = document.getElementById("facMetodoPicker");
			if (!picker) return;
			picker.dataset.modo = modo;
			picker.dataset.target = card ? (card.dataset.metodoPago || "") : "";
			const title = picker.querySelector(".fac-metodo-picker-head");
			if (title) title.textContent = modo === "cambiar" ? "Cambiar método" : "Agregar método";
			picker.querySelectorAll("[data-metodo-opcion]").forEach(function (boton) {
				const otro = tarjetaMetodoPago(boton.dataset.metodoOpcion);
				const activo = !!(otro && otro.classList.contains("pago-metodo-activo"));
				boton.hidden = activo;
			});
			picker.hidden = false;
		}

		function activarMetodoPago(clave, reemplazar) {
			const nuevo = tarjetaMetodoPago(clave);
			if (!nuevo) return;
			if (reemplazar && reemplazar !== nuevo) {
				const monto = reemplazar.querySelector(".lbMontoToPay");
				const destino = nuevo.querySelector(".lbMontoToPay");
				if (monto && destino && (destino.value === "" || destino.value === "0.00")) destino.value = monto.value;
				reemplazar.classList.remove("pago-metodo-activo");
				const toggleViejo = reemplazar.querySelector(".switchGroupAmount");
				if (toggleViejo) toggleViejo.checked = false;
			} else if (!reemplazar) {
				// Un método extra empieza en cero: el cajero reparte el total
				// entre los métodos en lugar de duplicarlo.
				const destinoNuevo = nuevo.querySelector(".lbMontoToPay");
				if (destinoNuevo) destinoNuevo.value = "0.00";
			}
			nuevo.classList.add("pago-metodo-activo");
			sincronizarMetodosPago();
			cerrarPickerMetodo();
		}

		$(document).on("click", "#facAgregarMetodoPago", function (evento) {
			evento.preventDefault();
			prepararAccionesMetodos();
			abrirPickerMetodo("agregar", null);
		});

		$(document).on("click", "#FacSendModal .fac-accion-cambiar", function (evento) {
			evento.preventDefault();
			evento.stopImmediatePropagation();
			prepararAccionesMetodos();
			abrirPickerMetodo("cambiar", this.closest(".card"));
		});

		$(document).on("click", "#FacSendModal .fac-accion-quitar", function (evento) {
			evento.preventDefault();
			evento.stopImmediatePropagation();
			const activos = metodosPagoActivos();
			if (activos.length <= 1) return;
			const card = this.closest(".card");
			card.classList.remove("pago-metodo-activo");
			const toggle = card.querySelector(".switchGroupAmount");
			if (toggle) toggle.checked = false;
			sincronizarMetodosPago();
		});

		$(document).on("click", "#facMetodoPicker [data-metodo-opcion]", function (evento) {
			evento.stopPropagation();
			const picker = document.getElementById("facMetodoPicker");
			const modo = picker ? picker.dataset.modo : "agregar";
			const objetivoKey = picker ? picker.dataset.target : "";
			const objetivo = objetivoKey ? tarjetaMetodoPago(objetivoKey) : null;
			activarMetodoPago(this.dataset.metodoOpcion, modo === "cambiar" ? objetivo : null);
		});

		$(document).on("click", function (evento) {
			if (!$(evento.target).closest("#facMetodoPicker, #facAgregarMetodoPago, .fac-accion-cambiar").length) {
				cerrarPickerMetodo();
			}
		});

		function actualizarModoConfigPago() {
			const esEnvio = $("#btnTypeEnvio").hasClass("active");
			const modal = document.getElementById("FacSendModal");
			if (modal) {
				modal.classList.toggle("modo-envio", esEnvio);
				modal.classList.toggle("modo-local", !esEnvio);
			}
			const config = document.querySelector("#FacSendModal .fac-pago-config");
			if (config) config.style.display = esEnvio ? "" : "none";
		}

		$(document).on("shown.bs.modal", "#FacSendModal", function () {
			prepararAccionesMetodos();
			sincronizarMetodosPago();
			actualizarModoConfigPago();
		});
		$(document).on("change", "#FacSendModal .fact_rbRadiosBtns", function () {
			window.setTimeout(sincronizarMetodosPago, 10);
		});
		$(document).on("change", "#FacSendModal .switchGroupAmount", function () {
			window.setTimeout(sincronizarMetodosPago, 10);
		});

		function pintarFormaPagoEnvio() {
			const select = document.getElementById("formaPagoEnvio");
			const valor = select ? String(select.value || "contado") : "contado";
			document.querySelectorAll(".fac-forma-pago-opcion").forEach(function (boton) {
				const activo = String(boton.dataset.formaPago || "") === valor;
				boton.classList.toggle("is-active", activo);
				boton.setAttribute("aria-checked", activo ? "true" : "false");
			});
		}

		$(document).on("click", ".fac-forma-pago-opcion", function () {
			const select = document.getElementById("formaPagoEnvio");
			if (!select) return;
			select.value = String(this.dataset.formaPago || "contado");
			select.dispatchEvent(new Event("change", { bubbles: true }));
		});

		function aplicarModoPagoEnvio() {
			const esEnvio = $("#btnTypeEnvio").hasClass("active");
			const contenedor = document.getElementById("pagoContraEntregaContainer");
			const modalidad = window.modalidadPagoEnvioActual();
			if (contenedor) {
				contenedor.style.display = esEnvio ? "block" : "none";
				contenedor.classList.toggle("modo-contra", modalidad === "contra_entrega");
				contenedor.classList.toggle("modo-abono", modalidad === "abono");
				const config = contenedor.closest(".fac-pago-config");
				if (config) config.classList.toggle("solo-metodos", !esEnvio);
			}
			const ayuda = document.getElementById("formaPagoEnvioHelp");
			const contra = modalidad === "contra_entrega";
			const checkContra = document.getElementById("pagoContraEntrega");
			if (checkContra) checkContra.checked = contra;
			const panelMetodos = document.querySelector("#FacSendModal .fac-pagos-panel");
			if (panelMetodos) panelMetodos.style.display = contra ? "none" : "";
			$(".lbMontoToPay").prop("disabled", contra);
			if (contra) {
				$(".switchGroupAmount").prop("checked", false);
				$(".lbMontoToPay").val("0.00");
			} else {
				// Al volver de Contra entrega, el panel debe recuperar su método
				// activo aunque los switches se hayan apagado.
				window.setTimeout(function () {
					if (typeof sincronizarMetodosPago === "function") sincronizarMetodosPago();
				}, 25);
			}
			if (ayuda) {
				ayuda.textContent = contra
					? "El cliente paga al recibir el envío. El cobro se registra desde Entregas pendientes."
					: (modalidad === "abono"
						? "Registrá una parte menor al total; si cubre todo, usá Contado."
						: "Se cobra el total al generar la factura.");
			}
			pintarFormaPagoEnvio();
			pintarMetodosPago();
			actualizarModoConfigPago();
			window.setTimeout(function () { actualizarVuelto(false); }, 30);
		}

		$(document).on("change", "#formaPagoEnvio", aplicarModoPagoEnvio);
		$(document).on("shown.bs.modal", "#FacSendModal", aplicarModoPagoEnvio);
		$(document).on("click", "#btnTypeLocal, #btnTypeApartado", function () {
			const select = document.getElementById("formaPagoEnvio");
			if (select) select.value = "contado";
		});
		$(document).on("pagina:cargada", function () {
			const select = document.getElementById("formaPagoEnvio");
			if (select) select.value = "contado";
		});

		function actualizarEstadoCambios() {
			const boton = document.getElementById("btnAbrirCambios");
			if (!boton) return;
			const saldo = localStorage.getItem("saldo");
			const activo = !!saldo && saldo !== "false" && saldo !== "undefined";
			boton.classList.toggle("is-active", activo);
			const estado = boton.querySelector(".factura-option-estado");
			if (estado) {
				const montoSaldo = Number(saldo);
				estado.textContent = activo
					? "Saldo aplicado: \u20a1" + montoSaldo.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })
					: "Incluye saldo a favor";
			}
			const quitar = document.getElementById("resetSaldostatus");
			if (quitar) quitar.style.display = activo ? "inline-flex" : "none";
			const quitarInline = document.getElementById("quitarSaldoInline");
			if (quitarInline) quitarInline.style.display = activo ? "inline-flex" : "none";
		}

		function cargarSaldosCambios(busqueda) {
			const destino = document.getElementById("cambiosSaldosResultados");
			if (!destino) return;
			if (!String(busqueda || "").trim()) {
				destino.innerHTML = '<div class="cambios-saldos-empty"><i class="bi bi-person-lines-fill"></i><strong>Buscá un cliente para ver sus facturas</strong><span>Podés buscar por nombre, cédula o número de factura. Te mostramos sus últimas facturas y cuáles tienen saldo a favor disponible.</span></div>';
				return;
			}
			destino.innerHTML = '<div class="cambios-saldos-cargando"><span class="spinner-border spinner-border-sm"></span> Buscando facturas del cliente…</div>';
			const formulario = new FormData();
			formulario.append("busqueda", busqueda || "");
			fetch("/facturacion/cambios/saldos", { method: "POST", body: formulario })
				.then(function (respuesta) {
					if (!respuesta.ok) throw new Error("No se pudieron consultar los saldos.");
					return respuesta.text();
				})
				.then(function (html) { destino.innerHTML = html; })
				.catch(function (error) {
					destino.innerHTML = '<div class="cambios-saldos-empty"><i class="bi bi-exclamation-circle"></i><strong>No se pudo consultar</strong><span>' + (error.message || "Revisá la conexión.") + '</span></div>';
				});
		}

		$(document).on("shown.bs.modal", "#cambiosDevolucionesModal", function () {
			actualizarEstadoCambios();
			const busqueda = (document.getElementById("cambiosClienteBusqueda")?.value || "").trim();
			cargarSaldosCambios(busqueda);
		});

		$(document).on("click", "#btnCambiosBuscarCliente", function () {
			cargarSaldosCambios((document.getElementById("cambiosClienteBusqueda")?.value || "").trim());
		});

		$(document).on("keypress", "#cambiosClienteBusqueda", function (evento) {
			if (evento.key === "Enter") {
				evento.preventDefault();
				cargarSaldosCambios(this.value.trim());
			}
		});

		$(document).on("click", ".cambio-saldo-item", function () {
			const fac = String(this.dataset.fac || "").trim();
			if (!fac) return;
			// El saldo a favor es de un cliente: lo seleccionamos solo en la factura
			// para que el servidor no rechace el saldo por "pertenece a otro cliente".
			const idCliente = String(this.dataset.idcliente || "").trim();
			const nombreCliente = String(this.dataset.cliente || "").trim();
			const inputCliente = document.getElementById("fac_cliente_input");
			if (idCliente && inputCliente) {
				inputCliente.value = nombreCliente;
				inputCliente.dataset.cliente = idCliente;
			}
			const input = document.getElementById("inputSearchFacSaldo");
			if (input) input.value = fac;
			if (typeof saldoDevoluciones === "function") saldoDevoluciones(fac);
			$("#cambiosDevolucionesModal").modal("hide");
			setTimeout(actualizarEstadoCambios, 1200);
		});

		function renderApartadosCliente(apartados) {
			const destino = document.getElementById("apartadosClienteLista");
			if (!destino) return;
			if (!apartados || !apartados.length) {
				destino.innerHTML = '<div class="apartados-cliente-empty"><i class="bi bi-inbox"></i><strong>No hay apartados abiertos</strong><span>Este cliente no tiene apartados pendientes de abono.</span></div>';
				return;
			}
			destino.innerHTML = apartados.map(function (item) {
				const total = Number(item.total || 0);
				const abonado = Number(item.abonado || 0);
				const saldo = Math.max(0, total - abonado);
				return '<button type="button" class="apartado-cliente-item" data-fac="' + parseInt(item.consecutivo || 0, 10) + '" data-total="' + total.toFixed(2) + '" data-abonado="' + abonado.toFixed(2) + '" data-saldo="' + saldo.toFixed(2) + '" data-fecha="' + escapeHtml(item.fecha || "") + '" data-fecha-final="' + escapeHtml(item.fecha_final || "") + '">'
					+ '<span class="apartado-cliente-icon"><i class="bi bi-receipt"></i></span>'
					+ '<span class="apartado-cliente-datos"><strong>Factura #' + parseInt(item.consecutivo || 0, 10) + '</strong><small>' + escapeHtml(item.fecha || "") + ' · vence ' + escapeHtml(item.fecha_final || "") + '</small></span>'
					+ '<span class="apartado-cliente-montos"><strong>₡' + saldo.toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</strong><small>saldo pendiente</small></span>'
					+ '<span class="apartado-cliente-flecha"><i class="bi bi-chevron-right"></i></span>'
					+ '</button>';
			}).join("");
		}

		function cargarApartadosCliente(id, alCargar) {
			const destino = document.getElementById("apartadosClienteLista");
			if (destino) destino.innerHTML = '<div class="apartados-cliente-cargando"><span class="spinner-border spinner-border-sm"></span> Buscando apartados abiertos…</div>';
			const formulario = new FormData();
			formulario.append("cliente", String(id));
			fetch("/facturacion/apartados/getApartadosHasClient", { method: "POST", body: formulario })
				.then(function (respuesta) { return respuesta.json(); })
				.then(function (respuesta) {
					const apartados = (respuesta && respuesta.error === "00000") ? (respuesta.data || []) : [];
					renderApartadosCliente(apartados);
					if (typeof alCargar === "function") alCargar(apartados);
				})
				.catch(function () { renderApartadosCliente([]); });
		}

		$(document).on("click", "#btnTypeApartado", function () {
			setTimeout(function () {
				if (!$("#btnTypeApartado").hasClass("active")) return;
				const cliente = document.getElementById("fac_cliente_input");
				if (!cliente) return;
				const idCliente = parseInt(cliente.dataset.cliente || "0", 10);
				const idGenerico = parseInt(cliente.dataset.idGenerico || cliente.dataset.idgenerico || "0", 10);
				if (!idCliente || idCliente === idGenerico) return;
				const nombre = document.getElementById("apartadoClienteNombre");
				if (nombre) nombre.textContent = cliente.value || "Cliente";
				const filtro = document.getElementById("apartadosFiltroFactura");
				if (filtro) filtro.value = "";
				cargarApartadosCliente(idCliente, function (apartados) {
					// Si el cliente no tiene apartados abiertos no mostramos un
					// modal vacío: la persona está creando un apartado nuevo.
					if (!apartados || !apartados.length) return;
					$("#buscarApartadosModal").modal("show");
				});
			}, 60);
		});

		$(document).on("click", "#btnBuscarApartadoCliente", function () {
			const cliente = document.getElementById("fac_cliente_input");
			if (!cliente) return;
			const idCliente = parseInt(cliente.dataset.cliente || "0", 10);
			const idGenerico = parseInt(cliente.dataset.idGenerico || cliente.dataset.idgenerico || "0", 10);
			if (!idCliente || idCliente === idGenerico) {
				Swal.fire({
					title: "Seleccioná un cliente",
					text: "Primero elegí el cliente para buscar sus apartados abiertos.",
					icon: "info",
					confirmButtonText: "Entendido",
				});
				return;
			}
			const nombre = document.getElementById("apartadoClienteNombre");
			if (nombre) nombre.textContent = cliente.value || "Cliente";
			const filtro = document.getElementById("apartadosFiltroFactura");
			if (filtro) filtro.value = "";
			$("#buscarApartadosModal").modal("show");
			cargarApartadosCliente(idCliente);
		});

		$(document).on("click", "#btnCambiarClienteApartado", function () {
			$("#buscarApartadosModal").modal("hide");
			setTimeout(function () { $("#SearchClientModal").modal("show"); }, 180);
		});

		$(document).on("input", "#apartadosFiltroFactura", function () {
			const filtro = (this.value || "").trim().toLowerCase();
			$("#apartadosClienteLista .apartado-cliente-item").each(function () {
				const fac = String(this.dataset.fac || "").toLowerCase();
				const texto = String(this.textContent || "").toLowerCase();
				this.style.display = (!filtro || fac.indexOf(filtro) !== -1 || texto.indexOf(filtro) !== -1) ? "" : "none";
			});
		});

		$(document).on("click", ".apartado-cliente-item", function () {
			const fac = String(this.dataset.fac || "");
			if (!fac) return;
			const total = Number(this.dataset.total || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			const abonado = Number(this.dataset.abonado || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			const saldo = Number(this.dataset.saldo || 0).toLocaleString("es-CR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			const titulo = document.getElementById("facturaTitleAbono");
			if (titulo) titulo.textContent = "Factura#: " + fac;
			const input = document.getElementById("idfactura");
			if (input) input.value = fac;
			const resumen = document.getElementById("abonoSaldoData");
			if (resumen) {
				resumen.innerHTML = '<div class="abono-resumen-item"><span>Total factura</span><strong class="money-value">₡' + total + '</strong></div><div class="abono-resumen-item"><span>Total abonado</span><strong class="money-value">₡' + abonado + '</strong></div><div class="abono-resumen-item saldo"><span>Saldo pendiente</span><strong class="money-value">₡' + saldo + '</strong></div><div class="abono-resumen-item"><span>Vigencia</span><strong>' + escapeHtml(this.dataset.fecha || "") + ' al ' + escapeHtml(this.dataset.fechaFinal || "") + '</strong></div>';
			}
			$("#buscarApartadosModal").modal("hide");
			setTimeout(function () {
				$("#apartados_abonar").modal("show");
				if (typeof getProductFacAbono === "function") getProductFacAbono(fac);
			}, 180);
		});

		$(document).on("click", "#btnAbrirCambios", function () {
			actualizarEstadoCambios();
			$("#cambiosDevolucionesModal").modal("show");
		});

		$(document).on("hidden.bs.modal", "#cambiosDevolucionesModal", function () {
			actualizarEstadoCambios();
		});

		$(document).on("click", "#resetSaldostatus, #quitarSaldoInline", function (evento) {
			if (evento.currentTarget.id === "quitarSaldoInline") {
				const reset = document.getElementById("resetSaldostatus");
				if (reset) reset.click();
				else {
					localStorage.removeItem("saldo");
					$(".hiddenSaldosInput").hide();
					getSubTotalAndTotal();
				}
			}
			setTimeout(actualizarEstadoCambios, 30);
		});

		$(document).on("click", "#rePrintUltimaBtn", function () {
			const fac = parseInt(this.dataset.fac, 10);
			if (fac > 0 && typeof ReprintFact === "function") ReprintFact(fac);
		});

		$(document).on("pagina:cargada", function () {
			if (document.getElementById("group_type_fac")) {
				limpiarDatosEnvio();
				actualizarEstadoCambios();
			}
		});
	});
})();
