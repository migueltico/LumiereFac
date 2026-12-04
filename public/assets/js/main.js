// CSRF: agrega el token a todos los POST/PUT/PATCH/DELETE del mismo origen.
// Se hace una sola vez para no tocar los cientos de fetch heredados.
(function () {
    const tokenActual = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") || "" : "";
    };
    const metodosEscritura = ["POST", "PUT", "PATCH", "DELETE"];

    const esMismoOrigen = (input) => {
        try {
            const url = typeof input === "string" ? input : (input && input.url) || "";
            if (!url) return true;
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch (error) {
            return true;
        }
    };

    const fetchOriginal = window.fetch.bind(window);
    window.fetch = function (input, init) {
        const token = tokenActual();
        const opciones = Object.assign({}, init || {});
        let metodo = (opciones.method || (input && input.method) || "GET").toUpperCase();
        if (token && metodosEscritura.includes(metodo) && esMismoOrigen(input)) {
            if (input instanceof Request) {
                const headers = new Headers(input.headers);
                headers.set("X-CSRF-Token", token);
                input = new Request(input, { headers: headers });
            } else {
                opciones.headers = new Headers(opciones.headers || {});
                opciones.headers.set("X-CSRF-Token", token);
            }
        }
        return fetchOriginal(input, opciones);
    };

    document.addEventListener("submit", function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const token = tokenActual();
        if (!token || form.querySelector('input[name="_csrf"]')) return;
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = "_csrf";
        input.value = token;
        form.appendChild(input);
    }, true);
})();

$(document).ready(function () {
    $('.pass_show').append('<span class="ptxt">Mostrar</span>');
});


$(document).on('click', '.pass_show .ptxt', function () {

    $(this).text($(this).text() == "Show" ? "Esconder" : "Mostrar");

    $(this).prev().attr('type', function (index, attr) {
        return attr == 'password' ? 'text' : 'password';
    });

});

$("#bodyHtml").on("click", "#subirBtn", function () {
    $("#bodyMain").scrollTop(0)
});

/**
 * Mejora progresiva de tablas.
 * Reemplaza el ordenamiento heredado, que dependía de índices globales y se
 * rompía cuando había más de una tabla o filas de estado vacío.
 */
;(function () {
    const esFilaEspecial = (fila) => {
        return fila.dataset.empty === '1'
            || fila.classList.contains('cajas-empty-row')
            || fila.classList.contains('table-search-empty');
    };

    const numero = (valor) => {
        if (typeof valor === 'number') return valor;
        let texto = String(valor == null ? '' : valor).trim();
        if (texto === '') return 0;
        texto = texto.replace(/[₡$\s]/g, '');
        if (texto.includes(',') && texto.includes('.')) {
            texto = texto.replace(/,/g, '');
        } else {
            texto = texto.replace(/,/g, '.');
        }
        const n = parseFloat(texto);
        return Number.isFinite(n) ? n : 0;
    };

    const valorCelda = (celda, tipo) => {
        if (!celda) return '';
        const dataValue = celda.getAttribute('data-value');
        const valor = dataValue !== null ? dataValue : celda.textContent.trim();
        return tipo === 1 ? numero(valor) : String(valor);
    };

    const ordenarTabla = (th) => {
        const tabla = th.closest('table');
        if (!tabla || !tabla.classList.contains('sort') || !tabla.tHead || !tabla.tBodies[0]) return;
        const cabeceras = Array.from(tabla.tHead.rows[0].cells);
        const columna = cabeceras.indexOf(th);
        if (columna < 0 || th.dataset.sort === 'false') return;

        const filas = Array.from(tabla.tBodies[0].rows).filter((fila) => !esFilaEspecial(fila));
        if (filas.length < 2) return;

        const tipo = Number(th.dataset.type) === 1 ? 1 : 0;
        const direccion = th.dataset.sortDir === 'asc' ? 'desc' : 'asc';
        const factor = direccion === 'asc' ? 1 : -1;

        cabeceras.forEach((cabecera) => {
            cabecera.classList.remove('sorted-asc', 'sorted-desc');
            cabecera.removeAttribute('aria-sort');
        });
        th.dataset.sortDir = direccion;
        th.classList.add(direccion === 'asc' ? 'sorted-asc' : 'sorted-desc');
        th.setAttribute('aria-sort', direccion === 'asc' ? 'ascending' : 'descending');

        filas.sort((a, b) => {
            const va = valorCelda(a.cells[columna], tipo);
            const vb = valorCelda(b.cells[columna], tipo);
            if (tipo === 1) return (va - vb) * factor;
            return String(va).localeCompare(String(vb), 'es', { numeric: true, sensitivity: 'base' }) * factor;
        });

        const filaVacia = Array.from(tabla.tBodies[0].rows).find(esFilaEspecial);
        filas.forEach((fila) => tabla.tBodies[0].appendChild(fila));
        if (filaVacia) tabla.tBodies[0].appendChild(filaVacia);
    };

    $(document).on('click', '#bodyContent .table.sort thead th', function () {
        ordenarTabla(this);
    });

    $(document).on('keydown', '#bodyContent .table.sort thead th', function (evento) {
        if (evento.key === 'Enter' || evento.key === ' ') {
            evento.preventDefault();
            ordenarTabla(this);
        }
    });

    /**
     * Filtro local por texto. Se usa en el buscador del historial de cajas.
     * Devuelve cuántas filas quedaron visibles y cuántas había.
     */
    window.filtrarTablaPorTexto = function (tabla, termino) {
        const elemento = typeof tabla === 'string' ? document.querySelector(tabla) : tabla;
        if (!elemento || !elemento.tBodies[0]) return { visibles: 0, total: 0 };

        const busqueda = String(termino == null ? '' : termino).trim().toLowerCase();
        const filas = Array.from(elemento.tBodies[0].rows).filter((fila) => {
            return fila.dataset.empty !== '1' && !fila.classList.contains('cajas-empty-row');
        });
        let visibles = 0;
        filas.forEach((fila) => {
            const coincide = busqueda === '' || fila.textContent.toLowerCase().includes(busqueda);
            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles += 1;
        });

        let filaVacia = elemento.tBodies[0].querySelector('tr.table-search-empty');
        if (visibles === 0 && filas.length > 0 && busqueda !== '') {
            if (!filaVacia) {
                filaVacia = document.createElement('tr');
                filaVacia.className = 'table-search-empty';
                filaVacia.innerHTML = '<td colspan="' + elemento.tHead.rows[0].cells.length + '" class="text-center text-muted py-4">No hay coincidencias con la búsqueda.</td>';
                elemento.tBodies[0].appendChild(filaVacia);
            }
            filaVacia.style.display = '';
        } else if (filaVacia) {
            filaVacia.style.display = 'none';
        }

        const vaciaOriginal = elemento.tBodies[0].querySelector('tr.cajas-empty-row');
        if (vaciaOriginal) {
            vaciaOriginal.style.display = busqueda === '' || filas.length === 0 ? '' : 'none';
        }

        return { visibles, total: filas.length };
    };
})();

function hasClass(element, cls) {
    return (' ' + element.className + ' ').indexOf(' ' + cls + ' ') > -1;
}

function escapeHtml(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (char) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char];
    });
}
