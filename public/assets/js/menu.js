$("#main_menu li a.btnSlideDown").click(function (e) {
    e.preventDefault();
    if ($(this).next('.listitems').hasClass('isDown')) {
        $('.listitems.isDown').slideToggle()
        $('.listitems').removeClass('isDown')
        $('.active').removeClass('active')
        $(this).removeClass('activeBtn')

    } else {
        $('.listitems.isDown').slideToggle()
        $('.listitems').removeClass('isDown')
        $('.activeBtn').removeClass('activeBtn')
        $(this).next('.listitems').slideToggle()
        $(this).next('.listitems').addClass('isDown')
        $(this).next('.listitems').addClass('active')
        $(this).addClass('activeBtn')
    }
})
$("#main_menu li.uniq_menu").click(function (e) {
    // e.preventDefault();
    //alert('aaa')


})
$("li.dataLink").click((e) => {
    e.preventDefault();
    navegarHash($(e.currentTarget).data("linkto"));
})
$("li.redirectLink").click(function (e) {
    // Dashboard recarga el shell completo; no debe restaurar la última
    // página visitada encima de la navegación explícita.
    try { sessionStorage.removeItem("lumiere:ultima-pagina"); } catch (error) { }
    const destino = $(this).data("linkto") || "/dashboard";
    window.location.replace(destino);
})
$('a[href="/logout"]').click(function () {
    try { sessionStorage.removeItem("lumiere:ultima-pagina"); } catch (error) { }
})
$("#btn_menu_toggle").click((e) => {
    $(".lateral").toggle(100)
    let bodyMain = document.getElementById('bodyMain')
    bodyMain.style.width ='100%'
    //console.log('click');
})

$(".dataLink").click((e) => {
    let w = $(window).width()
    if (w <= 768) {
        $(".lateral").toggle(500)
    }
})
$(window).resize(function (e) {
    let w = $(window).width()
    if (w > 768) {
        $(".lateral").css({
            display: 'block'
        })
    }
});

function scrollToTop() {
    let BodyMain = document.getElementsByClassName('bodyMain')[0];
    if (BodyMain) {
        BodyMain.scrollTop = 0;
        // Evita que una tabla ancha deje la sección desplazada horizontalmente.
        BodyMain.scrollLeft = 0;
    }
    try {
        window.scrollTo(0, 0);
    } catch (error) { }
}

// Rutas cortas para escribir el hash más fácil. La ruta canónica siempre es
// la misma que usa el menú (por ejemplo #/facturacion/facturar).
const LUMIERE_ALIAS_RUTAS = {
    "/dashboard": "/dashboard/general",
    "/facturar": "/facturacion/facturar",
    "/facturas": "/facturacion/historial/diario",
    "/pendientes": "/facturacion/pendientes",
    "/apartados": "/facturacion/historial/apartados",
    "/reimpresion": "/facturacion/reprint",
    "/cajas": "/facturacion/cajas",
    "/historial": "/facturacion/historial/diario",
    "/clientes": "/clientes/lista",
    "/inventario": "/inventario/listarproductos",
    "/stock": "/inventario/addstock",
    "/etiquetas": "/inventario/impresion/etiquetas",
    "/usuarios": "/usuarios",
    "/permisos": "/roles",
    "/roles": "/roles",
    "/reportes": "/reportes",
    "/gastos": "/admin/gastos",
    "/descuentos": "/admin/descuentos",
    "/ofertas": "/admin/ofertas",
    "/general": "/admin/general",
    "/configuracion": "/admin/general",
    "/logs": "/historial/logs"
};

let lumiereRutaCargada = null;

function normalizarRuta(url) {
    if (url === null || typeof url === "undefined") return null;
    let ruta = String(url).trim();
    if (!ruta || ruta === "#" || ruta === "#/") return null;
    ruta = ruta.replace(/^#/, "").split("?")[0];
    if (ruta.indexOf("#") !== -1) ruta = ruta.split("#")[0];
    if (ruta.charAt(0) !== "/") ruta = "/" + ruta;
    ruta = ruta.replace(/\/+/g, "/");
    if (ruta.length > 1) ruta = ruta.replace(/\/$/, "");
    const alias = LUMIERE_ALIAS_RUTAS[ruta.toLowerCase()];
    return alias || ruta;
}

function rutaDesdeHash() {
    // Las rutas internas usan #/ruta. Un hash como #devoluciones es un ancla
    // de la página actual (por ejemplo la Wiki) y no debe intentar cargar una
    // sección inexistente al refrescar o al usar atrás/adelante.
    const hash = window.location.hash || "";
    if (hash.indexOf("#/") !== 0) return null;
    try {
        return normalizarRuta(decodeURIComponent(hash.slice(1)));
    } catch (error) {
        return normalizarRuta(hash.slice(1));
    }
}

function hashDeRuta(url) {
    const ruta = normalizarRuta(url);
    return ruta ? "#" + ruta : "";
}

function sincronizarHash(url) {
    const hash = hashDeRuta(url);
    if (!hash || window.location.hash === hash) return;
    try {
        // replaceState no dispara hashchange ni crea una entrada extra en el
        // historial para acciones internas (guardar, cancelar, etc.).
        window.history.replaceState(null, "", hash);
    } catch (error) {
        window.location.hash = hash;
    }
}

function marcarSeccionMenu(url) {
    const ruta = normalizarRuta(url);
    const $items = $("#main_menu li.dataLink");
    $items.removeClass("menu-activo");
    $("#main_menu li.redirectLink").removeClass("menu-activo");
    if (ruta === "/dashboard") {
        $("#main_menu li.redirectLink[data-linkto='/dashboard']").addClass("menu-activo");
        return;
    }
    const $item = $items.filter(function () {
        return normalizarRuta($(this).data("linkto")) === ruta;
    }).first();
    if (!$item.length) return;

    $item.addClass("menu-activo");
    const $submenu = $item.closest(".listitems");
    if (!$submenu.length) return;
    $(".listitems.isDown").not($submenu).stop(true, true).slideUp().removeClass("isDown active");
    $(".btnSlideDown.activeBtn").not($submenu.prev(".btnSlideDown")).removeClass("activeBtn");
    if (!$submenu.hasClass("isDown")) {
        $submenu.stop(true, true).slideDown(0).addClass("isDown active");
        $submenu.prev(".btnSlideDown").addClass("activeBtn");
    }
}

function navegarHash(url) {
    const ruta = normalizarRuta(url);
    if (!ruta) return;
    const hash = "#" + ruta;
    if (window.location.hash === hash) {
        // Si ya está en la misma sección, recargar el contenido.
        loadPage(null, ruta, { desdeHash: true });
        return;
    }
    window.location.hash = hash;
}

function cargarRutaActualDelHash() {
    const ruta = rutaDesdeHash();
    if (!ruta) {
        // Se quitó el hash (por ejemplo, atrás desde la primera sección):
        // volver al shell del dashboard.
        if (window.location.pathname === "/dashboard") {
            window.location.replace("/dashboard");
        }
        return;
    }
    if (ruta === "/dashboard") {
        // El shell ya trae el dashboard por defecto; al venir desde una
        // sección por hash hay que recargar el shell completo.
        window.location.replace("/dashboard#/dashboard");
        return;
    }
    if (ruta === lumiereRutaCargada && $(".bodyContent").children().length > 0) {
        marcarSeccionMenu(ruta);
        return;
    }
    loadPage(null, ruta, { desdeHash: true });
}

function loadPage(e, link, opciones) {
    opciones = opciones || {};
    let url = link == null
        ? $(e && (e.currentTarget || e.target)).closest("[data-linkto]").data("linkto")
        : link;
    url = normalizarRuta(url);
    if (!url) return;

    scrollToTop()
    localStorage.removeItem('saldo')
    localStorage.removeItem('ofertas')
    let img = window.LumiereUI && window.LumiereUI.pageSkeleton ? window.LumiereUI.pageSkeleton() : '<div class="loading"></div>';
    $(".bodyContent").html('')
    $(".bodyContent").append(img)
    fetch(url, {
            method: "POST"
        })
        .then((result) => {
            if (result.status === 404) {
                throw new Error("Ruta no encontrada");
            }
            return result.text();
        })
        .then((html) => {
            $(".bodyContent").html(html)
            lumiereRutaCargada = url;
            sincronizarHash(url);
            marcarSeccionMenu(url);
            // Recordar la última página solo durante esta pestaña/sesión.
            // sessionStorage se conserva al refrescar y se pierde al cerrarla.
            if (url && String(url).indexOf("/logout") !== 0) {
                try {
                    sessionStorage.setItem("lumiere:ultima-pagina", url);
                } catch (error) { }
            }
            // Aviso a los módulos que necesitan inicializarse después del AJAX.
            document.dispatchEvent(new CustomEvent("pagina:cargada", { detail: { url: url } }));
        })
        .catch((err) => {
            $(".bodyContent").html('<div class="sec-empty">No se pudo cargar la sección solicitada.</div>');
        });
}
//BORRAR ES TEMPORAL
function loadPage2(e) {
    scrollToTop()
    let img = '<div class="loading"><img src="/public/assets/img/loading.gif" alt="Loading..."></div>';
    $(".bodyContent").html('')
    $(".bodyContent").append(img)
    // let url = '/inventario/listarproductos';
    let url = '/dashboard/general';
    fetch(url, {
            method: 'POST'
        })
        .then((result) => result.text())
        .then((html) => {
            $(".bodyContent").html(html)

            // window['startChars']()
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
        });
}
function restaurarUltimaPagina() {
    // El hash es la fuente principal: al refrescar se recarga esa sección.
    // El shell del dashboard trae contenido por defecto, por eso el hash se
    // revisa antes de decidir si el bodyContent está vacío.
    const rutaHash = rutaDesdeHash();
    if (rutaHash) {
        if (rutaHash === "/dashboard") {
            // El shell ya está mostrando el dashboard por defecto.
            marcarSeccionMenu("/dashboard");
            return;
        }
        loadPage(null, rutaHash, { desdeHash: true });
        return;
    }

    const contenedor = document.querySelector(".bodyContent");
    if (!contenedor || contenedor.children.length > 0) return;

    // Compatibilidad con la última página guardada en esta pestaña cuando
    // todavía no hay hash en la URL.
    let ruta = null;
    try {
        ruta = sessionStorage.getItem("lumiere:ultima-pagina");
    } catch (error) {
        return;
    }
    ruta = normalizarRuta(ruta);
    if (!ruta) return;
    if (ruta === "/dashboard" || ruta === "/dashboard/") return;
    loadPage(null, ruta);
}

$(document).ready(function () {
    // Se ejecuta después de que el shell de /dashboard terminó de cargar.
    setTimeout(restaurarUltimaPagina, 0);
    $(window).on("hashchange", cargarRutaActualDelHash);
})
