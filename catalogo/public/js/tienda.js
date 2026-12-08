/**
 * Interactividad del catalogo.
 *
 * El HTML de la coleccion lo genera el servidor. Aqui solo se ocultan,
 * ordenan y actualizan las tarjetas ya renderizadas, de modo que no hay
 * plantillas duplicadas entre el servidor y el navegador.
 */

import { moneda, ProductCard, CartLine } from './componentes.js';

/** Datos que el servidor embedded en la pagina. */
const datos = JSON.parse(document.getElementById('tiendaDatos')?.textContent || '{}');
const productos = Array.isArray(datos.productos) ? datos.productos : [];
const configuracion = datos.configuracion || {};

const productById = new Map(productos.map((producto) => [producto.id, producto]));

const grid = document.getElementById('productGrid');
const productDialog = document.getElementById('productDialog');
const cartDialog = document.getElementById('cartDialog');
const checkoutDialog = document.getElementById('checkoutDialog');
const successDialog = document.getElementById('successDialog');
const searchInput = document.getElementById('searchInput');

/** Lee un valor del almacenamiento local. */
function leer(key, alterno) {
  try {
    return JSON.parse(localStorage.getItem(key)) || alterno;
  } catch (error) {
    return alterno;
  }
}

/** Guarda un valor en el almacenamiento local. */
function guardar(key, valor) {
  try {
    localStorage.setItem(key, JSON.stringify(valor));
  } catch (error) {
    /* Puede no estar disponible en navegacion privada. */
  }
}

const carritoGuardado = leer('lumiere-cart', leer('menta-cart', []));
const favoritosGuardados = leer('lumiere-favorites', leer('menta-favorites', []));

const estado = {
  categoria: 'Todo',
  consulta: '',
  orden: 'featured',
  soloFavoritos: false,
  soloColeccion: false,
  favoritos: new Set(Array.isArray(favoritosGuardados) ? favoritosGuardados.filter((id) => productById.has(id)) : []),
  carrito: Array.isArray(carritoGuardado) ? carritoGuardado.filter((item) => (
    item && productById.has(item.id)
      && productById.get(item.id).sizes.includes(item.size)
      && Number.isInteger(item.qty) && item.qty > 0
  )) : [],
};

/** Porcentaje de descuento global configurado. */
function descuentoGlobal() {
  return configuracion.globalDiscount && configuracion.globalDiscount.enabled
    ? Math.max(0, Math.min(100, Number(configuracion.globalDiscount.percent) || 0))
    : 0;
}

/** Porcentaje de descuento de un producto. */
function promocionProducto(producto) {
  return producto.promotion && producto.promotion.enabled
    ? Math.max(0, Math.min(100, Number(producto.promotion.percent) || 0))
    : 0;
}

/** Descuento que aplica a un producto. */
function descuentoEfectivo(producto) {
  return Math.max(descuentoGlobal(), promocionProducto(producto));
}

/** Precio final de un producto. */
function precioFinal(producto) {
  return producto.price * (1 - descuentoEfectivo(producto) / 100);
}

/** Total del carrito. */
function totalCarrito() {
  return estado.carrito.reduce((total, item) => {
    const producto = productById.get(item.id);
    return total + (producto ? precioFinal(producto) * item.qty : 0);
  }, 0);
}

/**
 * Muestra u oculta las tarjetas ya renderizadas por el servidor.
 * No se reconstruye el HTML: solo se ajusta el atributo hidden.
 */
function aplicarFiltros() {
  const consulta = estado.consulta.trim().toLowerCase();
  const visibles = [];

  grid.querySelectorAll('product-card').forEach((tarjeta) => {
    const producto = JSON.parse(tarjeta.getAttribute('product') || '{}');
    let visible = true;

    if (estado.categoria !== 'Todo' && producto.category !== estado.categoria) {
      visible = false;
    }
    if (estado.soloFavoritos && !estado.favoritos.has(producto.id)) {
      visible = false;
    }
    if (estado.soloColeccion) {
      const ids = (configuracion.brandCollection && configuracion.brandCollection.productIds) || [];
      if (!ids.includes(producto.id)) {
        visible = false;
      }
    }
    if (consulta) {
      const texto = `${producto.name} ${producto.category} ${producto.description || ''}`.toLowerCase();
      if (!texto.includes(consulta)) {
        visible = false;
      }
    }

    tarjeta.hidden = !visible;
    if (visible) {
      visibles.push(tarjeta);
    }
  });

  if (estado.orden === 'price-asc') {
    visibles.sort((a, b) => precioFinal(JSON.parse(a.getAttribute('product'))) - precioFinal(JSON.parse(b.getAttribute('product'))));
  } else if (estado.orden === 'price-desc') {
    visibles.sort((a, b) => precioFinal(JSON.parse(b.getAttribute('product'))) - precioFinal(JSON.parse(a.getAttribute('product'))));
  }
  visibles.forEach((tarjeta) => grid.appendChild(tarjeta));

  document.getElementById('catalogTitle').textContent = estado.soloColeccion ? 'Selección de marca' : 'La colección';
  document.getElementById('resultCount').textContent = `${visibles.length} ${visibles.length === 1 ? 'artículo' : 'artículos'}`;
  document.getElementById('emptyState').hidden = visibles.length !== 0;

  document.querySelectorAll('[data-category]').forEach((boton) => {
    boton.setAttribute('aria-pressed', String(boton.dataset.category === estado.categoria));
  });
  document.getElementById('favoritesButton').setAttribute('aria-pressed', String(estado.soloFavoritos));
  document.getElementById('favoritesButton').setAttribute(
    'aria-label',
    estado.soloFavoritos ? 'Mostrar todos los artículos' : 'Ver favoritos',
  );
}

/** Marca o desmarca un favorito. */
function alternarFavorito(id) {
  if (estado.favoritos.has(id)) {
    estado.favoritos.delete(id);
  } else {
    estado.favoritos.add(id);
  }
  guardar('lumiere-favorites', Array.from(estado.favoritos));
  grid.querySelectorAll('product-card').forEach((tarjeta) => {
    const producto = JSON.parse(tarjeta.getAttribute('product') || '{}');
    if (producto.id === id) {
      tarjeta.favorito = estado.favoritos.has(id);
    }
  });
  aplicarFiltros();
}

/** Abre el detalle de un producto. */
function abrirProducto(id) {
  const producto = productById.get(id);
  if (!producto) {
    return;
  }
  const tallas = producto.sizes.length === 1 ? '' : `
    <fieldset class="size-fieldset">
      <legend>Elige tu talla</legend>
      <div class="size-options">
        ${producto.sizes.map((talla) => `<label><input type="radio" name="productSize" value="${talla}"><span>${talla}</span></label>`).join('')}
      </div>
      <span class="field-error" id="sizeError" role="alert"></span>
    </fieldset>`;
  const porcentaje = descuentoEfectivo(producto);
  const etiqueta = porcentaje > 0 ? `<span class="promotion-badge">-${porcentaje}%</span>` : '';
  const precio = porcentaje > 0
    ? `<span class="product-price"><s>${moneda(producto.price)}</s> ${moneda(precioFinal(producto))}</span>`
    : `<span class="product-price">${moneda(precioFinal(producto))}</span>`;

  document.getElementById('productDetail').innerHTML = `
    <div class="detail-layout">
      <div class="detail-media">
        <img class="od-media" src="${producto.image}" width="${producto.width}" height="${producto.height}" alt="${producto.name}">
      </div>
      <div class="detail-copy">
        <span class="product-category">${producto.category}</span>
        ${etiqueta}
        <h2>${producto.name}</h2>
        ${precio}
        <p class="detail-description">${producto.description || ''}</p>
        ${tallas}
        <button class="button" id="addToCart" type="button" data-product-id="${producto.id}">Añadir a la bolsa</button>
      </div>
    </div>`;
  productDialog.showModal();
}

/** Agrega un producto a la bolsa. */
function agregarAlCarrito(id, talla) {
  const producto = productById.get(id);
  if (!producto) {
    return;
  }
  const size = producto.sizes.length === 1 ? producto.sizes[0] : talla;
  if (!size) {
    const error = document.getElementById('sizeError');
    if (error) {
      error.textContent = 'Elegí una talla.';
    }
    return;
  }
  const existente = estado.carrito.find((item) => item.id === id && item.size === size);
  if (existente) {
    existente.qty += 1;
  } else {
    estado.carrito.push({ id, size, qty: 1 });
  }
  guardar('lumiere-cart', estado.carrito);
  renderizarCarrito();
  productDialog.close();
  cartDialog.showModal();
}

/** Dibuja las lineas de la bolsa. */
function renderizarCarrito() {
  const cantidad = estado.carrito.reduce((total, item) => total + item.qty, 0);
  document.getElementById('cartCount').textContent = cantidad ? String(cantidad) : '';
  document.getElementById('cartButton').setAttribute(
    'aria-label',
    cantidad ? `Abrir bolsa, ${cantidad} artículos` : 'Abrir bolsa, vacía',
  );
  document.getElementById('cartSubtotal').textContent = moneda(totalCarrito());
  document.getElementById('checkoutTotal').textContent = moneda(totalCarrito());
  document.getElementById('checkoutButton').disabled = cantidad === 0;

  const contenedor = document.getElementById('cartItems');
  contenedor.innerHTML = '';
  if (!cantidad) {
    contenedor.innerHTML = `
      <div class="cart-empty">
        <h3>Tu bolsa está vacía</h3>
        <p>Explora la colección y añade tus prendas favoritas.</p>
        <button class="button" type="button" data-close-dialog="cartDialog">Ver la colección</button>
      </div>`;
    return;
  }
  estado.carrito.forEach((item, indice) => {
    const linea = document.createElement('cart-line');
    linea.setAttribute('item', JSON.stringify(item));
    linea.setAttribute('product', JSON.stringify(productById.get(item.id)));
    linea.setAttribute('index', String(indice));
    contenedor.appendChild(linea);
  });
}

/** Cambia la cantidad de una linea de la bolsa. */
function cambiarCantidad(indice, accion) {
  const item = estado.carrito[indice];
  if (!item) {
    return;
  }
  if (accion === 'increase') {
    item.qty += 1;
  } else if (accion === 'decrease') {
    item.qty -= 1;
    if (item.qty <= 0) {
      estado.carrito.splice(indice, 1);
    }
  } else if (accion === 'remove') {
    estado.carrito.splice(indice, 1);
  }
  guardar('lumiere-cart', estado.carrito);
  renderizarCarrito();
}

/** Valida un campo del formulario de pedido. */
function validarCampo(campo) {
  const valor = campo.input.value.trim();
  let mensaje = '';
  if (campo.input.id === 'checkoutName') {
    mensaje = valor.length < 2 ? 'Escribí tu nombre completo.' : '';
  } else if (campo.input.id === 'checkoutEmail') {
    mensaje = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor) ? 'Escribí un correo válido.' : '';
  } else if (campo.input.id === 'checkoutAddress') {
    mensaje = valor.length < 5 ? 'Escribí la dirección de entrega.' : '';
  }
  const error = document.getElementById(`${campo.input.id}Error`);
  if (error) {
    error.textContent = mensaje;
  }
  campo.input.setAttribute('aria-invalid', mensaje ? 'true' : 'false');
  return !mensaje;
}

document.getElementById('filters').addEventListener('click', (evento) => {
  const boton = evento.target.closest('[data-category]');
  if (!boton) {
    return;
  }
  estado.categoria = boton.dataset.category;
  estado.soloFavoritos = false;
  estado.soloColeccion = false;
  aplicarFiltros();
});

document.querySelectorAll('[data-category-link]').forEach((enlace) => {
  enlace.addEventListener('click', (evento) => {
    evento.preventDefault();
    estado.categoria = enlace.dataset.categoryLink;
    estado.soloFavoritos = false;
    estado.soloColeccion = false;
    aplicarFiltros();
    document.getElementById('coleccion').scrollIntoView({ behavior: 'smooth' });
  });
});

const enlaceMarca = document.getElementById('brandCollectionLink');
if (enlaceMarca) {
  enlaceMarca.addEventListener('click', (evento) => {
    evento.preventDefault();
    estado.soloColeccion = true;
    estado.soloFavoritos = false;
    estado.categoria = 'Todo';
    aplicarFiltros();
    document.getElementById('coleccion').scrollIntoView({ behavior: 'smooth' });
  });
}

document.getElementById('sortSelect').addEventListener('change', (evento) => {
  estado.orden = evento.target.value;
  aplicarFiltros();
});

document.getElementById('searchToggle').addEventListener('click', () => {
  const panel = document.getElementById('searchPanel');
  const abierto = panel.hasAttribute('hidden');
  if (abierto) {
    panel.removeAttribute('hidden');
    searchInput.focus();
  } else {
    panel.setAttribute('hidden', '');
  }
  document.getElementById('searchToggle').setAttribute('aria-expanded', String(abierto));
});

searchInput.addEventListener('input', () => {
  estado.consulta = searchInput.value;
  aplicarFiltros();
});

document.getElementById('clearSearch').addEventListener('click', () => {
  searchInput.value = '';
  estado.consulta = '';
  aplicarFiltros();
  searchInput.focus();
});

document.getElementById('favoritesButton').addEventListener('click', () => {
  estado.soloFavoritos = !estado.soloFavoritos;
  estado.soloColeccion = false;
  aplicarFiltros();
});

document.getElementById('resetFilters').addEventListener('click', () => {
  estado.categoria = 'Todo';
  estado.consulta = '';
  estado.soloFavoritos = false;
  estado.soloColeccion = false;
  searchInput.value = '';
  aplicarFiltros();
});

grid.addEventListener('click', (evento) => {
  const abrir = evento.target.closest('[data-open]');
  if (abrir) {
    abrirProducto(abrir.dataset.open);
    return;
  }
  const favorito = evento.target.closest('[data-favorite]');
  if (favorito) {
    alternarFavorito(favorito.dataset.favorite);
  }
});

document.getElementById('productDetail').addEventListener('click', (evento) => {
  const boton = evento.target.closest('#addToCart');
  if (!boton) {
    return;
  }
  const seleccionada = document.querySelector('#productDetail input[name="productSize"]:checked');
  agregarAlCarrito(boton.dataset.productId, seleccionada ? seleccionada.value : '');
});

document.getElementById('cartButton').addEventListener('click', () => {
  renderizarCarrito();
  cartDialog.showModal();
});

document.getElementById('cartItems').addEventListener('click', (evento) => {
  const boton = evento.target.closest('[data-cart-action]');
  if (!boton) {
    return;
  }
  cambiarCantidad(Number(boton.dataset.index), boton.dataset.cartAction);
});

document.getElementById('checkoutButton').addEventListener('click', () => {
  cartDialog.close();
  checkoutDialog.showModal();
});

document.getElementById('backToCart').addEventListener('click', () => {
  checkoutDialog.close();
  cartDialog.showModal();
});

document.addEventListener('click', (evento) => {
  const cerrar = evento.target.closest('[data-close-dialog]');
  if (cerrar) {
    const dialogo = document.getElementById(cerrar.dataset.closeDialog);
    if (dialogo && dialogo.open) {
      dialogo.close();
    }
  }
});

document.querySelectorAll('dialog').forEach((dialogo) => {
  dialogo.addEventListener('click', (evento) => {
    if (evento.target === dialogo) {
      dialogo.close();
    }
  });
});

const formulario = document.getElementById('checkoutForm');
const campos = [
  { input: document.getElementById('checkoutName'), error: document.getElementById('nameError') },
  { input: document.getElementById('checkoutEmail'), error: document.getElementById('emailError') },
  { input: document.getElementById('checkoutAddress'), error: document.getElementById('addressError') },
];

campos.forEach((campo) => {
  campo.input.addEventListener('blur', () => validarCampo(campo));
});

formulario.addEventListener('submit', (evento) => {
  evento.preventDefault();
  const resumen = document.getElementById('errorSummary');
  const invalidos = campos.filter((campo) => !validarCampo(campo));
  if (invalidos.length) {
    resumen.textContent = 'Revisá los campos marcados.';
    resumen.removeAttribute('hidden');
    invalidos[0].input.focus();
    return;
  }
  resumen.setAttribute('hidden', '');
  checkoutDialog.close();
  document.getElementById('successMessage').textContent = 'Pedido simulado por USD ' + moneda(totalCarrito()).replace('USD ', '') + '. No se cobró nada.';
  successDialog.showModal();
});

/** Al cargar, se sincronizan los precios y favoritos ya renderizados. */
function inicializar() {
  grid.querySelectorAll('product-card').forEach((tarjeta) => {
    const producto = JSON.parse(tarjeta.getAttribute('product') || '{}');
    const porcentaje = descuentoEfectivo(producto);
    tarjeta.setAttribute('precio', String(precioFinal(producto)));
    tarjeta.setAttribute('precioOriginal', String(producto.price));
    tarjeta.setAttribute('porcentaje', String(porcentaje));
    tarjeta.favorito = estado.favoritos.has(producto.id);
  });
  renderizarCarrito();
  aplicarFiltros();
}

inicializar();
