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
        const tab = hdaTabActual();
        try { sessionStorage.setItem("hda:tab", tab); } catch (error) { }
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

    function cabysSugeridos(aplicar) {
        const fd = new FormData();
        if (aplicar) fd.append("aplicar", "1");
        return post("/hacienda/cabysSugeridos", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudieron calcular los CABYS.");
            return r.json;
        });
    }

    $(document).on("click", "#hdaPreviewCabys", function () {
        const boton = this;
        boton.disabled = true;
        cabysSugeridos(false).then(function (data) {
            if (!data.total) {
                aviso("CABYS", "No hay productos pendientes con sugerencia.", "info");
                return;
            }
            const filas = data.data.slice(0, 8).map(function (x) {
                return "<div class='text-left small'><strong>" + x.producto + "</strong><br>" + x.cabys + " · " + x.descripcion_cabys + "</div>";
            }).join("<hr class='my-1'>");
            Swal.fire({ title: data.total + " sugerencias", html: filas, width: 600, confirmButtonText: "Cerrar" });
        }).catch(function (e) { aviso("CABYS", e.message, "error"); })
          .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", "#hdaAsignarCabys", function () {
        const boton = this;
        if (!window.Swal) { if (!confirm("¿Asignar CABYS sugeridos a los productos pendientes?")) return; }
        const ejecutar = function () {
            boton.disabled = true;
            cabysSugeridos(true).then(function (data) {
                aviso("CABYS", data.total + " productos actualizados.", "success");
                recargar();
            }).catch(function (e) { aviso("CABYS", e.message, "error"); })
              .finally(function () { boton.disabled = false; });
        };
        if (window.Swal) {
            Swal.fire({ title: "Asignar CABYS sugeridos", text: "Se asignarán códigos a los productos que no tengan CABYS. Revisalos después.", icon: "question", showCancelButton: true, confirmButtonText: "Asignar", cancelButtonText: "Cancelar" })
                .then(function (r) { if (r.isConfirmed) ejecutar(); });
        } else ejecutar();
    });

    function escHtml(v) {
        return String(v == null ? "" : v).replace(/[&<>"']/g, function (c) { return {"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c]; });
    }

    $(document).on("click", "#hdaCabysBuscar", function () {
        const q = document.getElementById("hdaCabysQuery").value.trim();
        if (q.length < 2) { aviso("CABYS", "Escribí al menos 2 caracteres.", "warning"); return; }
        const fd = new FormData();
        fd.append("q", q);
        post("/hacienda/cabysBuscar", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo buscar en Hacienda.");
            const cont = document.getElementById("hdaCabysResultados");
            if (!r.json.data.length) { cont.innerHTML = "<div class='text-muted small'>Sin resultados.</div>"; return; }
            cont.innerHTML = r.json.data.map(function (x) {
                return "<div class='d-flex justify-content-between border-bottom py-1 small'><span><strong>" + escHtml(x.codigo) + "</strong> · " + escHtml(x.descripcion) + " · IVA " + escHtml(x.impuesto) + "</span><button type='button' class='btn btn-sm btn-outline-primary hdaCabysUsar' data-codigo='" + escHtml(x.codigo) + "' data-desc='" + escHtml(x.descripcion) + "'>Usar</button></div>";
            }).join("");
        }).catch(function (e) { aviso("CABYS", e.message, "error"); });
    });

    $(document).on("click", ".hdaCabysUsar", function () {
        document.getElementById("hdaCabysManual").value = this.dataset.codigo;
        document.getElementById("hdaCabysValidado").innerHTML = "<span class='text-success'>Seleccionado: " + escHtml(this.dataset.desc) + "</span>";
    });

    $(document).on("click", "#hdaCabysValidar", function () {
        const codigo = document.getElementById("hdaCabysManual").value.trim();
        const fd = new FormData();
        fd.append("codigo", codigo);
        post("/hacienda/cabysValidar", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "CABYS inválido.");
            document.getElementById("hdaCabysValidado").innerHTML = "<span class='text-success'><strong>Válido:</strong> " + escHtml(r.json.data.descripcion) + " · IVA " + escHtml(r.json.data.impuesto) + "</span>";
        }).catch(function (e) {
            document.getElementById("hdaCabysValidado").innerHTML = "<span class='text-danger'>" + escHtml(e.message) + "</span>";
        });
    });

    $(document).on("click", "#hdaCabysAgregarManual", function () {
        const codigo = document.getElementById("hdaCabysManual").value.trim();
        const fd = new FormData();
        fd.append("codigo", codigo);
        fd.append("categoria", document.getElementById("hdaCabysCategoria").value);
        fd.append("palabras", document.getElementById("hdaCabysPalabras").value);
        post("/hacienda/cabysAgregar", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo agregar.");
            aviso("CABYS", "Código validado y agregado al catálogo.", "success");
            recargar();
        }).catch(function (e) { aviso("CABYS", e.message, "error"); });
    });

    $(document).on("click", ".hdaCabysEliminar", function () {
        const id = this.dataset.id;
        if (!confirm("¿Quitar este código manual del catálogo?")) return;
        const fd = new FormData();
        fd.append("idcabys", id);
        post("/hacienda/cabysEliminar", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo eliminar.");
            recargar();
        }).catch(function (e) { aviso("CABYS", e.message, "error"); });
    });

    function actualizarPreviewSecuencia() {
        const valor = parseInt(document.getElementById("hdaSecValor")?.value || 0, 10);
        const preview = document.getElementById("hdaSecPreview");
        if (!preview) return;
        preview.textContent = "La próxima será la " + (valor + 1);
    }

    $(document).on("change input", "#hdaSecValor", actualizarPreviewSecuencia);

    $(document).on("click", "#hdaSecGuardar", function () {
        const boton = this;
        const fd = new FormData();
        fd.append("tipo", document.getElementById("hdaSecTipo").value);
        fd.append("modo", "ultimo");
        fd.append("valor", document.getElementById("hdaSecValor").value);
        boton.disabled = true;
        post("/hacienda/configurarSecuencia", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo configurar.");
                aviso("Consecutivo", "Próximo a usar: " + r.json.siguiente, "success");
                recargar();
            })
            .catch(function (e) { aviso("Consecutivo", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    function cabysPorCategoria(aplicar) {
        const fd = new FormData();
        if (aplicar) fd.append("aplicar", "1");
        return post("/hacienda/cabysPorCategoria", fd).then(function (r) {
            if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo calcular.");
            return r.json;
        });
    }

    $(document).on("click", "#hdaPreviewCategoria", function () {
        cabysPorCategoria(false).then(function (data) {
            if (!data.total) { aviso("CABYS por categoría", "No hay categorías con sugerencia.", "info"); return; }
            const filas = data.data.slice(0, 10).map(function (x) {
                return "<div class='text-left small'><strong>" + escHtml(x.categoria) + "</strong> (" + x.pendientes + ") → " + escHtml(x.cabys) + "</div>";
            }).join("<hr class='my-1'>");
            Swal.fire({ title: data.total + " categorías", html: filas, width: 600, confirmButtonText: "Cerrar" });
        }).catch(function (e) { aviso("CABYS por categoría", e.message, "error"); });
    });

    $(document).on("click", "#hdaAsignarCategoria", function () {
        const ejecutar = function () {
            cabysPorCategoria(true).then(function (data) {
                aviso("CABYS por categoría", data.total + " categorías procesadas.", "success");
                recargar();
            }).catch(function (e) { aviso("CABYS por categoría", e.message, "error"); });
        };
        if (window.Swal) {
            Swal.fire({ title: "Asignar por categoría", text: "Se asignará el CABYS sugerido a los productos pendientes de cada categoría. Revisalos después.", icon: "question", showCancelButton: true, confirmButtonText: "Asignar", cancelButtonText: "Cancelar" })
                .then(function (r) { if (r.isConfirmed) ejecutar(); });
        } else if (confirm("¿Asignar CABYS por categoría?")) ejecutar();
    });

    function emailFormData() {
        return new FormData(document.getElementById("hdaEmailForm"));
    }

    $(document).on("click", "#hdaEmailGuardar", function () {
        const boton = this;
        boton.disabled = true;
        post("/hacienda/guardarEmail", emailFormData())
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo guardar el correo.");
                aviso("Correo", "Configuración guardada. Ahora testeá el correo.", "success");
                recargar();
            })
            .catch(function (e) { aviso("Correo", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", "#hdaEmailProbar", function () {
        const boton = this;
        const form = new FormData(document.getElementById("hdaEmailForm"));
        const destino = (form.get("email_test_to") || "").trim();
        if (!destino) { aviso("Correo", "Completá el correo de prueba.", "warning"); return; }
        boton.disabled = true;
        post("/hacienda/guardarEmail", form)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo guardar la configuración.");
                const fd = new FormData();
                fd.append("email_test_to", destino);
                return post("/hacienda/probarEmail", fd);
            })
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo enviar la prueba.");
                aviso("Correo", "Prueba enviada. Revisá la bandeja del destinatario.", "success");
                recargar();
            })
            .catch(function (e) { aviso("Correo", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("change", "#hdaEmailToggle", function () {
        const toggle = this;
        const activar = toggle.checked;
        const fd = new FormData();
        fd.append("habilitado", activar ? "1" : "0");
        toggle.disabled = true;
        post("/hacienda/habilitarEmail", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo cambiar el envío.");
                aviso("Correo", activar ? "Envío de correos activado." : "Envío de correos desactivado.", "success");
                recargar();
            })
            .catch(function (e) {
                toggle.checked = !activar;
                toggle.disabled = false;
                aviso("Correo", e.message, "error");
            });
    });

    $(document).on("click", ".hdaEnviarEmail", function () {
        const boton = this;
        const id = boton.dataset.id;
        const sugerido = boton.dataset.correo || "";
        const correo = prompt("Correo del destinatario:", sugerido);
        if (correo === null) return;
        if (!correo.trim()) { aviso("Correo", "Ingresá un destinatario.", "warning"); return; }
        boton.disabled = true;
        const fd = new FormData();
        fd.append("idfe", id);
        fd.append("correo", correo.trim());
        post("/hacienda/enviarEmail", fd)
            .then(function (r) {
                if (!r.ok || !r.json.estado) throw new Error(r.json.error || "No se pudo enviar.");
                aviso("Correo", "Correo enviado.", "success");
            })
            .catch(function (e) { aviso("Correo", e.message, "error"); })
            .finally(function () { boton.disabled = false; });
    });

    $(document).on("click", "#hdaRefrescar", function () { recargar(); });
})(jQuery);
    const HDA_TABS = ["config", "consecutivos", "emitir", "documentos", "cabys", "correo"];

    function hdaTabActual() {
        return document.querySelector(".hda-pane.active")?.dataset.pane || "config";
    }

    function hdaMostrarTab(nombre, recordar) {
        if (HDA_TABS.indexOf(nombre) < 0) nombre = "config";
        document.querySelectorAll(".hda-pane").forEach(function (pane) {
            pane.classList.toggle("active", pane.dataset.pane === nombre);
        });
        document.querySelectorAll("#hdaTabs .nav-link").forEach(function (link) {
            link.classList.toggle("active", link.dataset.hdaTab === nombre);
        });
        if (recordar) {
            try { sessionStorage.setItem("hda:tab", nombre); } catch (error) { }
        }
    }

    $(document).on("click", "#hdaTabs .nav-link[data-hda-tab]", function (e) {
        e.preventDefault();
        hdaMostrarTab(this.dataset.hdaTab, true);
    });

    function hdaRestaurarTab() {
        if (!document.querySelector(".hda-pane")) return;
        let tab = "config";
        try { tab = sessionStorage.getItem("hda:tab") || "config"; } catch (error) { }
        hdaMostrarTab(tab, false);
    }

    $(document).on("pagina:cargada", function (e) {
        if (e.originalEvent?.detail?.url === "/hacienda") hdaRestaurarTab();
    });
    setTimeout(hdaRestaurarTab, 80);

    // Ubicaciones de Costa Rica (API con caché de 1 año)
    let hdaGeoData = null;
    let hdaGeoLoading = false;

    function hdaLlenarProvincias() {
        const select = document.getElementById("hdaProvincia");
        if (!select || select.dataset.geoReady === "1") return;
        if (hdaGeoLoading) return;
        hdaGeoLoading = true;
        fetch("/ubicaciones/arbol", { credentials: "same-origin" })
            .then(function (r) { if (!r.ok) throw new Error("No se pudo cargar ubicaciones"); return r.json(); })
            .catch(function () {
                return fetch("/public/assets/data/cr-locations.json", { credentials: "same-origin" })
                    .then(function (r) { if (!r.ok) throw new Error("No se pudo cargar ubicaciones"); return r.json(); });
            })
            .then(function (data) {
                hdaGeoData = data;
                const actual = select.dataset.selected || select.value;
                select.innerHTML = "";
                Object.keys(data.provincias).forEach(function (codigo) {
                    const p = data.provincias[codigo];
                    const opt = document.createElement("option");
                    opt.value = codigo;
                    opt.textContent = p.nombre;
                    if (codigo === actual) opt.selected = true;
                    select.appendChild(opt);
                });
                select.dataset.geoReady = "1";
                hdaLlenarCantones(select.value, document.getElementById("hdaCanton")?.dataset.selected || "01");
            })
            .catch(function () {
                const selectP = document.getElementById("hdaProvincia");
                if (selectP && selectP.options.length === 1) selectP.options[0].textContent = "No se pudo cargar";
            })
            .finally(function () { hdaGeoLoading = false; });
    }

    function hdaLlenarCantones(provincia, seleccionado) {
        const select = document.getElementById("hdaCanton");
        if (!select || !hdaGeoData?.provincias?.[provincia]) return;
        const cantones = hdaGeoData.provincias[provincia].cantones || {};
        select.innerHTML = "";
        Object.keys(cantones).forEach(function (codigo) {
            const opt = document.createElement("option");
            opt.value = codigo;
            opt.textContent = cantones[codigo].nombre;
            if (codigo === seleccionado) opt.selected = true;
            select.appendChild(opt);
        });
        select.dataset.selected = "";
        hdaLlenarDistritos(provincia, select.value, document.getElementById("hdaDistrito")?.dataset.selected || "01");
    }

    function hdaLlenarDistritos(provincia, canton, seleccionado) {
        const select = document.getElementById("hdaDistrito");
        if (!select || !hdaGeoData?.provincias?.[provincia]?.cantones?.[canton]) return;
        const distritos = hdaGeoData.provincias[provincia].cantones[canton].distritos || {};
        select.innerHTML = "";
        Object.keys(distritos).forEach(function (codigo) {
            const opt = document.createElement("option");
            opt.value = codigo;
            opt.textContent = distritos[codigo];
            if (codigo === seleccionado) opt.selected = true;
            select.appendChild(opt);
        });
        select.dataset.selected = "";
    }

    $(document).on("change", "#hdaProvincia", function () {
        hdaLlenarCantones(this.value, "01");
    });
    $(document).on("change", "#hdaCanton", function () {
        hdaLlenarDistritos(document.getElementById("hdaProvincia").value, this.value, "01");
    });

    const hdaGeoObserver = new MutationObserver(function () { hdaLlenarProvincias(); });
    hdaGeoObserver.observe(document.body, { childList: true, subtree: true });
    setTimeout(hdaLlenarProvincias, 100);

    $(document).on("input", "#hdaCatalogoFiltro", function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll("#hdaCatalogoTabla tbody tr").forEach(function (tr) {
            tr.style.display = tr.innerText.toLowerCase().indexOf(q) >= 0 ? "" : "none";
        });
    });

/* Datos fijos para el XML. */
(function ($) {
    "use strict";
    let xmdGeo = null;
    let xmdCargando = false;

    function xmdOpciones(select, datos, seleccionado) {
        if (!select) return;
        const actual = seleccionado != null ? String(seleccionado) : String(select.value || "");
        select.innerHTML = '<option value="">Sin configurar</option>';
        Object.keys(datos || {}).forEach(function (codigo) {
            const item = datos[codigo];
            const opt = document.createElement("option");
            opt.value = codigo;
            opt.textContent = item && item.nombre ? item.nombre : String(item || "");
            select.appendChild(opt);
        });
        select.value = actual;
        if (select.value !== actual) select.value = "";
    }

    function xmdCargarSelects(grupo) {
        if (!xmdGeo) return;
        const prefijo = grupo === "emisor" ? "xmdEmisor" : "xmdReceptor";
        const provincia = document.getElementById(prefijo + "Provincia");
        const canton = document.getElementById(prefijo + "Canton");
        const distrito = document.getElementById(prefijo + "Distrito");
        if (!provincia || !canton || !distrito) return;
        xmdOpciones(provincia, xmdGeo, provincia.dataset.selected || provincia.value);
        const cantones = xmdGeo?.[provincia.value]?.cantones || {};
        xmdOpciones(canton, cantones, canton.dataset.selected || canton.value);
        const distritos = cantones?.[canton.value]?.distritos || {};
        xmdOpciones(distrito, distritos, distrito.dataset.selected || distrito.value);
        provincia.dataset.selected = "";
        canton.dataset.selected = "";
        distrito.dataset.selected = "";
    }

    function xmdActualizarSelects(grupo) {
        const prefijo = grupo === "emisor" ? "xmdEmisor" : "xmdReceptor";
        const provincia = document.getElementById(prefijo + "Provincia");
        const canton = document.getElementById(prefijo + "Canton");
        const distrito = document.getElementById(prefijo + "Distrito");
        if (!provincia || !canton || !distrito) return;
        const cantones = xmdGeo?.[provincia.value]?.cantones || {};
        xmdOpciones(canton, cantones, "");
        xmdOpciones(distrito, {}, "");
    }

    function xmdCargarGeo() {
        if (xmdGeo || xmdCargando) return;
        if (!document.getElementById("xmdEmisorProvincia")) return;
        xmdCargando = true;
        fetch("/ubicaciones/arbol", { credentials: "same-origin" })
            .then(function (r) { if (!r.ok) throw new Error("No se pudieron cargar las ubicaciones."); return r.json(); })
            .then(function (json) {
                xmdGeo = json.provincias || {};
                xmdCargarSelects("emisor");
                xmdCargarSelects("receptor");
            })
            .catch(function () { })
            .finally(function () { xmdCargando = false; });
    }

    $(document).on("change", "#xmdEmisorProvincia, #xmdReceptorProvincia", function () {
        xmdActualizarSelects(this.id.indexOf("Emisor") >= 0 ? "emisor" : "receptor");
    });

    $(document).on("change", "#xmdEmisorCanton, #xmdReceptorCanton", function () {
        const grupo = this.id.indexOf("Emisor") >= 0 ? "emisor" : "receptor";
        const prefijo = grupo === "emisor" ? "xmdEmisor" : "xmdReceptor";
        const provincia = document.getElementById(prefijo + "Provincia");
        const distrito = document.getElementById(prefijo + "Distrito");
        const distritos = xmdGeo?.[provincia?.value]?.cantones?.[this.value]?.distritos || {};
        xmdOpciones(distrito, distritos, "");
    });

    $(document).on("submit", "#xmlDefaultsForm", function (event) {
        event.preventDefault();
        const form = this;
        const estado = document.getElementById("xmlDefaultsEstado");
        const boton = document.getElementById("xmlDefaultsGuardar");
        if (boton) boton.disabled = true;
        if (estado) estado.textContent = "Guardando…";
        fetch("/hacienda/xmlDefaults", {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
        })
            .then(function (r) { return r.json().then(function (json) { return { ok: r.ok, json: json }; }); })
            .then(function (resultado) {
                if (!resultado.ok || !resultado.json.estado) throw new Error(resultado.json.error || "No se pudieron guardar los datos.");
                if (estado) estado.textContent = "Datos guardados.";
            })
            .catch(function (error) {
                if (estado) estado.textContent = error.message;
            })
            .finally(function () { if (boton) boton.disabled = false; });
    });

    $(document).ready(xmdCargarGeo);
    document.addEventListener("pagina:cargada", function () { window.setTimeout(xmdCargarGeo, 80); });
})(jQuery);
