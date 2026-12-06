(function () {
    "use strict";

    function iniciarWiki() {
        var nav = document.querySelector(".wiki-nav");
        if (!nav) return;
        var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
        var secciones = links.map(function (link) {
            return document.getElementById(link.getAttribute("href").slice(1));
        }).filter(Boolean);
        if (!secciones.length) return;

        function activar(id) {
            links.forEach(function (link) {
                link.classList.toggle("is-active", link.getAttribute("href") === "#" + id);
            });
        }

        function anclaActual() {
            var hash = window.location.hash || "";
            if (!hash || hash.indexOf("#/") === 0) return null;
            try {
                var id = decodeURIComponent(hash.slice(1));
                return id ? document.getElementById(id) : null;
            } catch (error) {
                return null;
            }
        }

        function irAAncla() {
            var target = anclaActual();
            if (!target) return;
            target.scrollIntoView({ block: "start" });
            activar(target.id);
        }

        nav.addEventListener("click", function (event) {
            var link = event.target.closest('a[href^="#"]');
            if (!link) return;
            var target = document.getElementById(link.getAttribute("href").slice(1));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: "smooth", block: "start" });
            history.replaceState(null, "", "#" + target.id);
            activar(target.id);
        });

        if ("IntersectionObserver" in window) {
            var observador = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) activar(entry.target.id);
                });
            }, { rootMargin: "-20% 0px -65% 0px", threshold: 0 });
            secciones.forEach(function (seccion) { observador.observe(seccion); });
        }

        activar(secciones[0].id);
        window.setTimeout(irAAncla, 0);
        window.addEventListener("hashchange", function () {
            window.setTimeout(irAAncla, 0);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", iniciarWiki);
    } else {
        iniciarWiki();
    }
})();
