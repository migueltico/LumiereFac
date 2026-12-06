/* Tour guiado de Facturar: solo novedades, con modales reales y foco nítido. */
(function () {
    "use strict";

    var steps = [
        {
            target: "#btnNuevaFactura",
            icon: "bi-plus-circle",
            title: "Nueva factura",
            html: "Es el botón nuevo para empezar una venta limpia. Si ya terminaste una factura, desde acá limpiás la pantalla sin salir de Facturar.",
        },
        {
            target: "#group_type_fac",
            icon: "bi-signpost-split",
            title: "Tipo de venta",
            html: "La barra cambió y ahora cada tipo tiene su flujo. <strong>Envío</strong> abre datos de entrega y <strong>Apartado</strong> trabaja con abonos y saldo pendiente.",
        },
        {
            target: "#descuentosSelect",
            icon: "bi-percent",
            title: "Descuento disponible",
            html: "Antes el selector estaba apagado hasta marcar la casilla. Ahora la casilla viene activa y podés elegir el descuento directamente: el total cambia al instante.",
        },
        {
            modal: "#datosEnvioModal",
            target: "#datosEnvioModal .modal-content",
            setup: "envio",
            icon: "bi-truck",
            title: "Datos de envío",
            html: "Este modal es nuevo. La <strong>dirección</strong> es obligatoria y el resto de datos es opcional. Todo se guarda y sale impreso al final de la factura.",
        },
        {
            modal: "#FacSendModal",
            target: ".fac-forma-pago-opciones",
            setup: "pago",
            icon: "bi-truck",
            title: "Condición del envío",
            html: "Elegí cuándo se cobra: <strong>contado</strong>, <strong>contra entrega</strong> o <strong>abono inicial</strong>. Si es contra entrega, el cobro se registra después desde Entregas pendientes.",
        },
        {
            modal: "#FacSendModal",
            target: "#facAgregarMetodoPago",
            icon: "bi-plus-circle",
            title: "Agregar otro método",
            html: "Efectivo queda seleccionado por defecto. Si el cliente paga una parte con tarjeta, transferencia o SINPE, agregá el método y repartí el monto.",
        },
        {
            modal: "#FacSendModal",
            target: "#pagaConEfectivo",
            icon: "bi-cash",
            title: "Paga con y vuelto",
            html: "En efectivo podés indicar con cuánto paga el cliente. El sistema calcula el <strong>vuelto</strong> automáticamente; si configuraste redondeo, sugiere el monto redondeado.",
        },
        {
            modal: "#cambiosDevolucionesModal",
            target: "#cambiosDevolucionesModal .modal-content",
            setup: "cambios",
            icon: "bi-arrow-left-right",
            title: "Cambio o devoluciones",
            html: "El modal se simplificó: un solo buscador para cliente o factura, el saldo a favor disponible y el botón <strong>Registrar devolución</strong> que genera la nota automáticamente.",
        },
        {
            modal: "#entregasPendientesModal",
            target: "#entregasPendientesModal .modal-content",
            setup: "entregas",
            icon: "bi-box-seam",
            title: "Entregas pendientes",
            html: "Este panel muestra los envíos recientes. Podés <strong>marcar enviado</strong>, <strong>cobrar el saldo</strong> de un contra entrega o registrar un abono, sin abrir la cuenta del cliente.",
        },
        {
            target: "#btnGuiaFacturacion",
            icon: "bi-compass",
            title: "La guía queda a mano",
            html: "Podés repetir este recorrido desde <strong>Guía</strong> en la barra superior. La <strong>Wiki</strong> tiene la explicación completa de los módulos.",
            final: true,
        },
    ];

    var active = false;
    var current = 0;
    var lastFocus = null;
    var autoChecked = false;
    var autoStarted = false;
    var welcomeDom = null;
    var welcomeActive = false;
    var welcomeShown = false;
    var dom = null;
    var resizeTimer = null;
    var openedModals = [];
    var currentModalSelector = "";

    function csrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") : "";
    }

    function facturarRoot() {
        return document.getElementById("facturarRoot");
    }

    function ensureDom() {
        if (dom) return dom;
        var wrap = document.createElement("div");
        wrap.id = "facturaGuia";
        wrap.className = "ftour";
        wrap.setAttribute("aria-hidden", "true");
        wrap.innerHTML =
            '<div class="ftour-overlay"></div>' +
            '<div class="ftour-spotlight" id="ftourSpotlight"></div>' +
            '<div class="ftour-card" role="dialog" aria-modal="true" aria-labelledby="ftourTitle" tabindex="-1">' +
                '<div class="ftour-top">' +
                    '<span class="ftour-kicker"><i class="bi bi-star-fill"></i> Guía de facturación</span>' +
                '</div>' +
                '<div class="ftour-icon" id="ftourIcon"><i class="bi bi-compass"></i></div>' +
                '<h3 id="ftourTitle"></h3>' +
                '<p id="ftourText"></p>' +
                '<div class="ftour-progress" id="ftourProgress"></div>' +
                '<div class="ftour-actions">' +
                    '<button type="button" class="ftour-btn ftour-btn-ghost" data-tour-skip="1">Salir guía</button>' +
                    '<div class="ftour-actions-right">' +
                        '<button type="button" class="ftour-btn ftour-btn-soft" data-tour-prev="1">Anterior</button>' +
                        '<button type="button" class="ftour-btn ftour-btn-primary" data-tour-next="1">Siguiente</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        document.body.appendChild(wrap);
        dom = wrap;

        wrap.addEventListener("click", function (event) {
            var target = event.target;
            if (target.closest("[data-tour-skip]")) { close(); return; }
            if (target.closest("[data-tour-prev]")) { previous(); return; }
            if (target.closest("[data-tour-next]")) { next(); return; }
        });

        document.addEventListener("keydown", function (event) {
            if (!active) {
                if (welcomeActive && event.key === "Escape") {
                    event.preventDefault();
                    dismissWelcome();
                }
                return;
            }
            if (event.key === "ArrowRight") { event.preventDefault(); next(); }
            else if (event.key === "ArrowLeft") { event.preventDefault(); previous(); }
        });

        window.addEventListener("resize", function () {
            if (!active) return;
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                if (!active) return;
                var step = steps[current];
                var target = step && step.target ? document.querySelector(step.target) : null;
                positionCard(target);
            }, 120);
        });
        return dom;
    }

    function ensureWelcome() {
        if (welcomeDom) return welcomeDom;
        var wrap = document.createElement("div");
        wrap.id = "facturaBienvenida";
        wrap.className = "ftour-welcome";
        wrap.setAttribute("aria-hidden", "true");
        wrap.innerHTML =
            '<div class="ftour-welcome-card" role="dialog" aria-modal="true" aria-labelledby="facturaBienvenidaTitulo" tabindex="-1">' +
                '<button type="button" class="ftour-close" data-welcome-close="1" aria-label="Cerrar" style="position:absolute;right:12px;top:12px;">&times;</button>' +
                '<div class="ftour-welcome-icon"><i class="bi bi-star-fill"></i></div>' +
                '<div class="ftour-welcome-eyebrow">Nueva pantalla de facturación</div>' +
                '<h3 id="facturaBienvenidaTitulo">Bienvenido a Facturar</h3>' +
                '<p>Actualizamos la pantalla de Facturación. Te vamos a mostrar los ajustes nuevos que cambiaron la forma de vender, cobrar y entregar.</p>' +
                '<div class="ftour-welcome-actions">' +
                    '<button type="button" class="ftour-welcome-btn ghost" data-welcome-skip="1">Ahora no</button>' +
                    '<button type="button" class="ftour-welcome-btn primary" data-welcome-start="1">Mostrar cambios</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(wrap);
        wrap.addEventListener("click", function (event) {
            if (event.target.closest("[data-welcome-start]")) {
                hideWelcome();
                start(false);
                return;
            }
            if (event.target.closest("[data-welcome-skip]") || event.target.closest("[data-welcome-close]")) {
                dismissWelcome();
                return;
            }
            if (event.target === wrap) dismissWelcome();
        });
        welcomeDom = wrap;
        return wrap;
    }

    function showWelcome() {
        if (active || welcomeActive || !facturarRoot()) return;
        ensureWelcome();
        welcomeActive = true;
        welcomeShown = true;
        autoStarted = true;
        document.body.classList.add("ftour-open");
        welcomeDom.classList.add("is-open");
        welcomeDom.setAttribute("aria-hidden", "false");
        window.setTimeout(function () {
            var card = welcomeDom.querySelector(".ftour-welcome-card");
            if (card) card.focus();
        }, 60);
    }

    function hideWelcome() {
        if (!welcomeActive) return;
        welcomeActive = false;
        if (welcomeDom) {
            welcomeDom.classList.remove("is-open");
            welcomeDom.setAttribute("aria-hidden", "true");
        }
        if (!active) document.body.classList.remove("ftour-open");
    }

    function dismissWelcome() {
        hideWelcome();
        markSeen();
    }

    function markSeen() {
        var root = facturarRoot();
        if (root) root.setAttribute("data-guia-facturacion", "1");
        try {
            fetch("/facturacion/guia/vista", {
                method: "POST",
                credentials: "same-origin",
                keepalive: true,
            }).catch(function () {});
        } catch (error) {}
    }

    function resetPaymentDemo() {
        var contenedor = document.getElementById("pagoContraEntregaContainer");
        if (contenedor) contenedor.style.display = "none";
        var select = document.getElementById("formaPagoEnvio");
        if (select) select.value = "contado";
        $(".lbMontoToPay").prop("disabled", false);
    }

    function closeOpenedModals() {
        openedModals.forEach(function (selector) {
            var $modal = $(selector);
            if ($modal.hasClass("show")) $modal.modal("hide");
        });
        openedModals = [];
        resetPaymentDemo();
    }

    function openModalForStep(step, done) {
        closeOpenedModals();
        if (!step.modal) {
            if (done) done();
            return;
        }
        var $modal = $(step.modal);
        if (!$modal.length) {
            if (done) done();
            return;
        }
        openedModals.push(step.modal);
        var finalized = false;
        var mostrarFormaPagoDemo = function () {
            var botonContado = document.querySelector('.fac-forma-pago-opcion[data-forma-pago="contado"]');
            if (botonContado) botonContado.click();
            var contenedor = document.getElementById("pagoContraEntregaContainer");
            if (contenedor) contenedor.style.display = "block";
            var config = document.querySelector("#FacSendModal .fac-pago-config");
            if (config) config.style.display = "block";
            var modal = document.getElementById("FacSendModal");
            if (modal) {
                modal.classList.add("modo-envio");
                modal.classList.remove("modo-local");
            }
        };
        var finalize = function () {
            if (finalized) return;
            finalized = true;
            if (step.setup === "pago") {
                // El handler general del modal oculta este bloque al abrirse.
                // Lo mostramos después para que el foco tenga un objetivo real.
                mostrarFormaPagoDemo();
                window.setTimeout(mostrarFormaPagoDemo, 140);
                window.setTimeout(function () {
                    mostrarFormaPagoDemo();
                    if (done) done();
                }, 300);
                return;
            }
            window.setTimeout(function () {
                if (done) done();
            }, 40);
        };
        $modal.one("shown.bs.modal", finalize);
        $modal.modal("show");
        // Respaldo por si el modal ya estaba abierto o no dispara el evento.
        window.setTimeout(finalize, 550);
    }

    function close() {
        if (!active) return;
        active = false;
        closeOpenedModals();
        currentModalSelector = "";
        if (dom) {
            hideHighlight();
            dom.classList.remove("is-open");
            dom.setAttribute("aria-hidden", "true");
            var card = dom.querySelector(".ftour-card");
            if (card) card.classList.remove("is-modal");
        }
        document.body.classList.remove("ftour-open");
        if (lastFocus && typeof lastFocus.focus === "function") {
            try { lastFocus.focus(); } catch (error) {}
        }
        lastFocus = null;
        markSeen();
    }

    function previous() {
        if (current <= 0) return;
        current -= 1;
        render();
    }

    function next() {
        if (current >= steps.length - 1) { close(); return; }
        current += 1;
        render();
    }

    function isModalTarget(target) {
        return !!(target && target.closest && target.closest(".modal"));
    }

    function hideHighlight() {
        if (!dom) return;
        var spot = dom.querySelector("#ftourSpotlight");
        var card = dom.querySelector(".ftour-card");
        if (spot) {
            spot.style.transition = "none";
            spot.classList.remove("is-visible");
        }
        if (card) {
            card.style.transition = "none";
            card.classList.remove("is-visible");
        }
        window.requestAnimationFrame(function () {
            if (spot) spot.style.transition = "";
            if (card) card.style.transition = "";
        });
    }

    function revealHighlight(target) {
        if (!active || !dom) return;
        positionCard(target);
        window.requestAnimationFrame(function () {
            if (!active || !dom) return;
            var spot = dom.querySelector("#ftourSpotlight");
            var card = dom.querySelector(".ftour-card");
            if (spot && spot.style.display !== "none") spot.classList.add("is-visible");
            if (card) card.classList.add("is-visible");
        });
    }

    function positionCard(target) {
        var card = dom.querySelector(".ftour-card");
        var spot = dom.querySelector("#ftourSpotlight");
        if (!card || !spot) return;
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var pad = 8;
        if (!target) {
            var cwNoTarget = card.offsetWidth || 390;
            var chNoTarget = card.offsetHeight || 280;
            spot.style.display = "none";
            card.style.left = Math.max(12, (vw - cwNoTarget) / 2) + "px";
            card.style.top = Math.max(12, (vh - chNoTarget) / 2) + "px";
            return;
        }
        var rect = target.getBoundingClientRect();
        var modalTarget = isModalTarget(target);
        // El ancho cambia entre tarjeta normal y tarjeta junto a modal.
        // Debe medirse después de cambiar la clase para no desbordar.
        card.classList.toggle("is-modal", modalTarget);
        var cw = card.offsetWidth || (modalTarget ? 340 : 390);
        var ch = card.offsetHeight || 280;
        var top = rect.top - pad;
        var left = rect.left - pad;
        var width = rect.width + pad * 2;
        var height = rect.height + pad * 2;
        if (width < 32) { width = 32; left = rect.left + rect.width / 2 - 16; }
        if (height < 24) { height = 24; top = rect.top + rect.height / 2 - 12; }
        spot.style.display = "block";
        var spotLeft = Math.max(4, Math.min(vw - 36, left));
        var spotTop = Math.max(4, Math.min(vh - 28, top));
        var spotWidth = Math.max(32, Math.min(width, vw - spotLeft - 4));
        var spotHeight = Math.max(24, Math.min(height, vh - spotTop - 4));
        spot.style.top = spotTop + "px";
        spot.style.left = spotLeft + "px";
        spot.style.width = spotWidth + "px";
        spot.style.height = spotHeight + "px";

        // Colocar la tarjeta lo más cerca posible del elemento señalado.
        // Se prueban posiciones alrededor del recuadro y se elige la más
        // cercana que no tape el objetivo ni se salga del viewport.
        var margin = 12;
        var candidates = [
            { left: rect.right + margin, top: rect.top },
            { left: rect.left, top: rect.bottom + margin },
            { left: rect.left - cw - margin, top: rect.top },
            { left: rect.right - cw, top: rect.top - ch - margin },
            { left: rect.left + rect.width / 2 - cw / 2, top: rect.bottom + margin },
            { left: rect.left + rect.width / 2 - cw / 2, top: rect.top - ch - margin }
        ];
        function cardOverlapsTarget(left, top) {
            return !(
                left + cw < rect.left - 6 ||
                left > rect.right + 6 ||
                top + ch < rect.top - 6 ||
                top > rect.bottom + 6
            );
        }
        var centerX = rect.left + rect.width / 2;
        var centerY = rect.top + rect.height / 2;
        var chosen = null;
        var bestScore = Infinity;
        candidates.forEach(function (candidate) {
            var left = Math.max(8, Math.min(vw - cw - 8, candidate.left));
            var top = Math.max(8, Math.min(vh - ch - 8, candidate.top));
            var cardCenterX = left + cw / 2;
            var cardCenterY = top + ch / 2;
            var distance = Math.sqrt(
                Math.pow(cardCenterX - centerX, 2) +
                Math.pow(cardCenterY - centerY, 2)
            );
            var score = distance;
            if (cardOverlapsTarget(left, top)) score += 10000;
            score += Math.abs(left - candidate.left) + Math.abs(top - candidate.top);
            if (score < bestScore) {
                bestScore = score;
                chosen = { left: left, top: top };
            }
        });
        if (chosen) {
            card.style.left = chosen.left + "px";
            card.style.top = chosen.top + "px";
        }
    }

    function render() {
        if (!active || !dom) return;
        var step = steps[current];
        var target = step.target ? document.querySelector(step.target) : null;
        if (step.target && !target) {
            var nextStep = current + 1;
            if (nextStep < steps.length) { current = nextStep; render(); return; }
            target = null;
        }
        hideHighlight();
        var hadModal = currentModalSelector !== "";
        var stepToRender = step;
        if (step.modal) {
            if (currentModalSelector !== step.modal) {
                openModalForStep(step, function () {
                    if (!active) return;
                    var targetNow = document.querySelector(stepToRender.target);
                    revealHighlight(targetNow);
                });
                currentModalSelector = step.modal;
            } else {
                window.setTimeout(function () {
                    if (!active || steps[current] !== stepToRender) return;
                    var targetNow = document.querySelector(stepToRender.target);
                    revealHighlight(targetNow);
                }, 120);
            }
        } else if (currentModalSelector !== "") {
            closeOpenedModals();
            currentModalSelector = "";
        }
        if (target) {
            var rect = target.getBoundingClientRect();
            if (rect.top < 0 || rect.bottom > window.innerHeight) {
                target.scrollIntoView({ block: "center", behavior: "smooth" });
            }
        }
        var icon = dom.querySelector("#ftourIcon");
        icon.innerHTML = '<i class="bi ' + step.icon + '"></i>';
        dom.querySelector("#ftourTitle").textContent = step.title;
        dom.querySelector("#ftourText").innerHTML = step.html;
        var progress = dom.querySelector("#ftourProgress");
        progress.innerHTML = steps.map(function (_, index) {
            return '<span class="ftour-dot' + (index === current ? " is-active" : index < current ? " is-done" : "") + '"></span>';
        }).join("");
        var prev = dom.querySelector("[data-tour-prev]");
        prev.disabled = current === 0;
        var nextButton = dom.querySelector("[data-tour-next]");
        nextButton.textContent = current === steps.length - 1 ? "Finalizar" : "Siguiente";
        dom.querySelector(".ftour-card").classList.toggle("ftour-final", !!step.final);
        if (!step.modal) {
            window.setTimeout(function () {
                if (!active || current !== steps.indexOf(stepToRender)) return;
                var targetNow = stepToRender.target ? document.querySelector(stepToRender.target) : null;
                if (targetNow) {
                    var rectNow = targetNow.getBoundingClientRect();
                    if (rectNow.top < 0 || rectNow.bottom > window.innerHeight) {
                        targetNow.scrollIntoView({ block: "center", behavior: "smooth" });
                    }
                }
                revealHighlight(targetNow);
            }, hadModal ? 220 : 20);
        }
    }

    function start(auto) {
        if (active) return;
        if (!facturarRoot()) return;
        hideWelcome();
        ensureDom();
        closeOpenedModals();
        currentModalSelector = "";
        active = true;
        current = 0;
        autoStarted = true;
        lastFocus = document.activeElement;
        document.body.classList.add("ftour-open");
        dom.classList.add("is-open");
        dom.setAttribute("aria-hidden", "false");
        hideHighlight();
        render();
        window.setTimeout(function () {
            var card = dom.querySelector(".ftour-card");
            if (card) card.focus();
        }, 60);
    }

    function autoIntent() {
        if (autoChecked) return;
        var root = facturarRoot();
        if (!root) return;
        autoChecked = true;
        var directa = false;
        try { directa = sessionStorage.getItem("lumiere:guiaFacturarDirecta") === "1"; } catch (error) {}
        if (directa) {
            try { sessionStorage.removeItem("lumiere:guiaFacturarDirecta"); } catch (error) {}
            window.setTimeout(function () {
                if (!active && !autoStarted) start(true);
            }, 850);
            return;
        }
        var pending = false;
        try { pending = sessionStorage.getItem("lumiere:guiaFacturarPendiente") === "1"; } catch (error) {}
        if (pending) {
            try { sessionStorage.removeItem("lumiere:guiaFacturarPendiente"); } catch (error) {}
        }
        var vista = root.getAttribute("data-guia-facturacion") === "1";
        if (pending || !vista) {
            if (document.querySelector('.modal.show')) {
                autoChecked = false;
                window.setTimeout(autoIntent, 900);
                return;
            }
            window.setTimeout(function () {
                if (!active && !autoStarted && !welcomeActive) showWelcome();
            }, 850);
        }
    }

    function irAFacturarYRepetir() {
        try { sessionStorage.setItem("lumiere:guiaFacturarDirecta", "1"); } catch (error) {}
        window.location.href = "/dashboard#/facturacion/facturar";
    }

    function bind() {
        $(document).on("click", "#btnGuiaFacturacion", function (event) {
            event.preventDefault();
            if (facturarRoot()) start(false);
            else irAFacturarYRepetir();
        });
        $(document).on("click", "[data-guia-repeat]", function (event) {
            event.preventDefault();
            if (facturarRoot()) start(false);
            else irAFacturarYRepetir();
        });
        $(document).on("pagina:cargada", function () {
            autoChecked = false;
            autoIntent();
        });
        $(document).ready(function () {
            window.setTimeout(autoIntent, 260);
        });
    }

    bind();
})();
