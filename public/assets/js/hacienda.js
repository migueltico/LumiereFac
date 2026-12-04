(function ($) {
    "use strict";

    function aviso(titulo, texto, tipo) {
        if (window.Swal) Swal.fire(titulo, texto, tipo || "info");
        else alert(titulo + "\n" + texto);
    }

    function post(url, data) {
        return fetch(url, { method: "POST", body: data }).then(function (r) {
            return r.json().then(function (json) { return { ok: r.ok, json: json }; });
        });
    }

    function recargar() {
        if (typeof loadPage === "function") loadPage(null, "/hacienda");
        else location.reload();
    }

    $(document).on("change", "#hdaTipo", function () {
        const nota = this.value === "NC" || this.value === "ND";
        $(".hda-factura").toggleClass("d-none", nota);
        $(".hda-nota").toggleClass("d-none", !nota);
    });

    $(document).on("submit", "#hdaConfigForm", function (e) {
        e.preventDefault();
        const boton = document.getElementById("hdaGuardarConfig");
        if (boton) boton.disabled = true;
        post("/hacienda/guardarConfig", new FormData(this))
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo guardar.");
                aviso("Configuración", "Datos guardados.", "success");
                recargar();
            })
            .catch(function (e) { aviso("Configuración", e.message, "error"); })
            .finally(function () { if (boton) boton.disabled = false; });
    });

    $(document).on("submit", "#hdaCertForm", function (e) {
        e.preventDefault();
        const boton = document.getElementById("hdaSubirCert");
        if (boton) boton.disabled = true;
        post("/hacienda/certificado", new FormData(this))
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo subir el certificado.");
                aviso("Certificado", "Certificado cargado y activado.", "success");
                recargar();
            })
            .catch(function (e) { aviso("Certificado", e.message, "error"); })
            .finally(function () { if (boton) boton.disabled = false; });
    });

    $(document).on("click", "#hdaGenerar", function () {
        const boton = this;
        const tipo = document.getElementById("hdaTipo").value;
        const fd = new FormData();
        fd.append("tipo", tipo);
        if (tipo === "FE" || tipo === "TE") fd.append("factura", document.getElementById("hdaFactura").value);
        else fd.append("nota", document.getElementById("hdaNota").value);
        boton.disabled = true;
        post("/hacienda/generar", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo generar.");
                aviso("Comprobante generado", "Clave: " + r.json.data.clave, "success");
                recargar();
            })
            .catch(function (e) { aviso("Comprobante", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", ".hdaEnviar", function () {
        const boton = this;
        const fd = new FormData();
        fd.append("idfe", boton.dataset.id);
        boton.disabled = true;
        post("/hacienda/enviar", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo enviar.");
                aviso("Envío Hacienda", r.json.mensaje || "Enviado.", "success");
                recargar();
            })
            .catch(function (e) { aviso("Envío Hacienda", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", ".hdaConsultar", function () {
        const boton = this;
        const fd = new FormData();
        fd.append("idfe", boton.dataset.id);
        boton.disabled = true;
        post("/hacienda/consultar", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo consultar.");
                aviso("Estado Hacienda", "Estado: " + (r.json.ind_estado || "sin dato"), "info");
                recargar();
            })
            .catch(function (e) { aviso("Estado Hacienda", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", ".hdaGuardarCabys", function () {
        const boton = this;
        const id = boton.dataset.id;
        const input = document.querySelector('.hdaCabys[data-id="' + id + '"]');
        const cabys = input ? input.value.trim() : "";
        const fd = new FormData();
        fd.append("idproducto", id);
        fd.append("cabys", cabys);
        boton.disabled = true;
        post("/hacienda/cabys", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo guardar el CABYS.");
                aviso("CABYS", "Código guardado.", "success");
                recargar();
            })
            .catch(function (e) { aviso("CABYS", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", "#hdaRefrescar", function () { recargar(); });
})(jQuery);
