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
    loadPage(e, null)
})
$("li.redirectLink").click((e) => {
    // Dashboard recarga el shell completo; no debe restaurar la última
    // página visitada encima de la navegación explícita.
    try { sessionStorage.removeItem("lumiere:ultima-pagina"); } catch (error) { }
    window.location.replace(e.target.dataset.linkto);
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
    }
}

function loadPage(e, link) {
    scrollToTop()
    localStorage.removeItem('saldo')
    localStorage.removeItem('ofertas')
    let url = (link == null ? $(e.target).data('linkto') : link);
    let img = '<div class="loading"><img src="/public/assets/img/loading.gif"></div>';
    $(".bodyContent").html('')
    $(".bodyContent").append(img)
    fetch(url, {
            method: "POST"
        })
        .then((result) => result.text())
        .then((html) => {
            $(".bodyContent").html(html)
            // Recordar la última página solo durante esta pestaña/sesión.
            // sessionStorage se conserva al refrescar y se pierde al cerrarla.
            if (url && String(url).indexOf("/logout") !== 0) {
                try {
                    const ruta = String(url).charAt(0) === "/" ? String(url) : "/" + String(url);
                    sessionStorage.setItem("lumiere:ultima-pagina", ruta);
                } catch (error) { }
            }
            // Aviso a los módulos que necesitan inicializarse después del AJAX.
            document.dispatchEvent(new CustomEvent("pagina:cargada", { detail: { url: url } }));
            let w = $(window).width()
            // if (w > 768) {
            //     $(".lateral").css({
            //         display: 'none'
            //     })
            // }
        })
        .catch((err) => {
            //console.log('error en FETCH:', err);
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
    const contenedor = document.querySelector(".bodyContent");
    if (!contenedor || contenedor.children.length > 0) return;
    let ruta = null;
    try {
        ruta = sessionStorage.getItem("lumiere:ultima-pagina");
    } catch (error) {
        return;
    }
    if (!ruta || ruta.charAt(0) !== "/") return;
    // No restaurar el shell del dashboard encima de sí mismo.
    if (ruta === "/dashboard" || ruta === "/dashboard/") return;
    loadPage(null, ruta);
}

$(document).ready(function () {
    // Se ejecuta después de que el shell de /dashboard terminó de cargar.
    setTimeout(restaurarUltimaPagina, 0);
})
