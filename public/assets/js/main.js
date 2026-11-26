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
})
$("#bodyContent").on("click", ".table.sort thead tr th", function (e) {
    console.log(e)
    let classTable = e.target.offsetParent.dataset.class
    let body = e.target.offsetParent.lastElementChild
    let columnId = null
    console.log(classTable)
    if (classTable != undefined && classTable != "undefined" && classTable != null) {
        columnId = $(`.${classTable}.table.sort thead tr th`).index(this)
        console.log(`.${classTable}.table.sort thead tr th`)
    } else {
        columnId = $(".table.sort thead tr th").index(this)
        console.log(".table.sort thead tr th")
    }
    let tipo = $(this).data('type')
    let inner = $(this).data('inner')
    let tbodyMain = $(body)
    let tbody = $(tbodyMain).children()
    let sortr = $(tbodyMain).data('sorts')
    let result;
    console.log(columnId)
    if (!inner) {
        result = ordenarFila(columnId, tipo, sortr, tbody)
    } else {
        result = ordenarFilaByData(columnId, tipo, sortr, tbody)
    }
    $(tbodyMain).html(result)
    if (sortr == 'ASC') {
        $(tbodyMain).data('sorts', 'DESC')

    } else {
        $(tbodyMain).data('sorts', 'ASC')
    }
})

function hasClass(element, cls) {
    return (' ' + element.className + ' ').indexOf(' ' + cls + ' ') > -1;
}

/* =========================================================================
   Paginación compartida (ventana + elipsis)
   -------------------------------------------------------------------------
   Devuelve el HTML de los <li> de un <ul class="pagination"> mostrando solo
   una ventana de páginas alrededor de la actual, con primera/última y
   elipsis. Mantiene las clases y el data-page que ya usan los handlers
   existentes (.paginationItem, .paginationBtn, .pre_nex).

   Uso:  buildPaginationItems(paginaActual, totalPaginas, opciones)
   ========================================================================= */
function buildPaginationItems(current, total, options = {}) {
    const opts = Object.assign({
        itemClass: "paginationBtn",   // clase de los números de página
        navClass: "pre_nex",          // clase de anterior/siguiente/primera/última
        windowSize: 2,                // páginas a cada lado de la actual
        edgeCount: 1,                 // páginas fijas en los extremos
        limit: 20,                    // filas por página actuales
        perPage: true,                // mostrar el selector de filas
        labels: { first: "«", prev: "‹", next: "›", last: "»" }
    }, options);

    total = parseInt(total, 10) || 0;
    current = Math.min(Math.max(parseInt(current, 10) || 1, 1), Math.max(total, 1));
    if (total < 2) return "";

    const pageItem = (page, active) =>
        `<li class="page-item ${opts.itemClass} ${active ? "active" : ""}" data-page="${page}"${active ? ' aria-current="page"' : ""}>` +
        `<a class="page-link" href="#">${page}</a></li>`;

    const navItem = (page, disabled, label, title, extraClass) =>
        `<li class="page-item ${opts.navClass} ${extraClass} ${disabled ? "disabled" : ""}" data-page="${page}"${disabled ? ' aria-disabled="true"' : ""}>` +
        `<a class="page-link" href="#" aria-label="${title}">${label}</a></li>`;

    let html = opts.perPage === false ? "" : paginationPerPageHtml(opts.limit);
    html += navItem(1, current === 1, opts.labels.first, "Primera página", "page-first");
    html += navItem(Math.max(1, current - 1), current === 1, opts.labels.prev, "Página anterior", "page-prev");

    // Páginas visibles: extremos + ventana alrededor de la actual
    const visibles = new Set();
    for (let p = 1; p <= Math.min(opts.edgeCount, total); p++) visibles.add(p);
    for (let p = Math.max(1, total - opts.edgeCount + 1); p <= total; p++) visibles.add(p);
    for (let p = Math.max(1, current - opts.windowSize); p <= Math.min(total, current + opts.windowSize); p++) visibles.add(p);
    if (total <= 7) for (let p = 1; p <= total; p++) visibles.add(p);

    const paginas = Array.from(visibles).sort((a, b) => a - b);
    let anterior = 0;
    for (const p of paginas) {
        if (anterior && p - anterior > 1) {
            html += `<li class="page-item disabled ellipsis"><span class="page-link">…</span></li>`;
        }
        html += pageItem(p, p === current);
        anterior = p;
    }

    html += navItem(Math.min(total, current + 1), current === total, opts.labels.next, "Página siguiente", "page-next");
    html += navItem(total, current === total, opts.labels.last, "Última página", "page-last");

    if (opts.jump !== false) html += paginationJumpHtml(total);
    return html;
}

/* Filas por página: 20 (por defecto), 50, 100 y 500 */
function paginationPerPageHtml(limit) {
    const actual = [20, 50, 100, 500].includes(parseInt(limit, 10)) ? parseInt(limit, 10) : 20;
    let options = "";
    for (const n of [20, 50, 100, 500]) {
        options += `<option value="${n}"${n === actual ? " selected" : ""}>${n}</option>`;
    }
    return `<li class="page-item page-perpage">
        <span class="pagination-perpage">
            <span class="pagination-perpage-label">Filas</span>
            <select class="paginationPerPage" aria-label="Filas por página">${options}</select>
        </span>
    </li>`;
}

/* Ir a una página concreta: input + botón, compartido por todas las paginaciones */
function paginationJumpHtml(total) {
    return `<li class="page-item page-jump">
        <span class="pagination-jump">
            <span class="pagination-jump-label">Ir a</span>
            <input type="number" class="paginationJumpInput" data-total="${total}" min="1" max="${total}" step="1"
                   inputmode="numeric" placeholder="—" aria-label="Escribir el número de página">
            <button type="button" class="paginationJumpBtn" aria-label="Ir a la página escrita">Ir</button>
        </span>
    </li>`;
}

/**
 * Valida lo escrito en el input de salto.
 * Devuelve la página (1..total) o null si no es un número.
 * Si el número está fuera de rango lo ajusta y lo marca en amarillo.
 */
function parsePaginationInput(input, total) {
    const max = Math.max(1, parseInt(total, 10) || 1);
    const raw = (input.value || "").trim();
    input.classList.remove("is-invalid", "is-clamped");

    if (!/^\d+$/.test(raw)) {
        input.classList.add("is-invalid");
        setTimeout(() => input.classList.remove("is-invalid"), 1400);
        return null;
    }

    let page = parseInt(raw, 10);
    if (page < 1 || page > max) {
        page = Math.min(Math.max(page, 1), max);
        input.classList.add("is-clamped");
        setTimeout(() => input.classList.remove("is-clamped"), 1400);
    }

    input.value = page;
    input.blur();
    return page;
}

/**
 * Engancha el salto directo dentro de un contenedor.
 * selector: contenedor donde vive la paginación (ej. ".pagination_inventario").
 * onJump: función que recibe la página validada.
 */
function bindPaginationJump(selector, onJump) {
    $(document).on("click", selector + " .paginationJumpBtn", function () {
        const wrap = this.closest(".pagination-jump");
        const input = wrap ? wrap.querySelector(".paginationJumpInput") : null;
        if (!input) return;
        const page = parsePaginationInput(input, input.dataset.total);
        if (page !== null) onJump(page, this);
    });

    $(document).on("keypress", selector + " .paginationJumpInput", function (e) {
        if (e.which === 13) {
            e.preventDefault();
            const wrap = this.closest(".pagination-jump");
            const btn = wrap ? wrap.querySelector(".paginationJumpBtn") : null;
            if (btn) btn.click();
        }
    });
}

/**
 * Engancha el selector de filas por página.
 * onLimit recibe (filas, select).
 */
function bindPaginationLimit(selector, onLimit) {
    $(document).on("change", selector + " .paginationPerPage", function () {
        onLimit(parseInt(this.value, 10) || 20, this);
    });
}

function ordenarFila(columna, tipo, sortr, tr) {
    let rows;
    if (sortr == 'ASC') {
        if (tipo == 1) {
            rows = tr.sort((a, b) => a.children[columna].innerText - b.children[columna].innerText);
        } else {
            rows = tr.sort((a, b) =>
                ("" + a.children[columna].innerText).localeCompare(b.children[columna].innerText)
            );
        }
    } else {
        if (tipo == 1) {
            rows = tr.sort((a, b) => b.children[columna].innerText - a.children[columna].innerText);
        } else {
            rows = tr.sort((a, b) =>
                ("" + b.children[columna].innerText).localeCompare(a.children[columna].innerText)
            );
        }
    }
    return rows
}

function ordenarFilaByData(columna, tipo, sortr, tr) {
    let rows;
    if (sortr == 'ASC') {
        if (tipo == 1) {
            rows = tr.sort((a, b) => $(a.children[columna]).data("value") - $(b.children[columna]).data("value"));
        } else {
            rows = tr.sort((a, b) =>
                ("" + $(a.children[columna]).data("value")).localeCompare($(b.children[columna]).data("value"))
            );
        }
    } else {
        if (tipo == 1) {
            rows = tr.sort((a, b) => $(b.children[columna]).data("value") - $(a.children[columna]).data("value"));
        } else {
            rows = tr.sort((a, b) =>
                ("" + $(b.children[columna]).data("value")).localeCompare($(a.children[columna]).data("value"))
            );
        }
    }
    return rows
}