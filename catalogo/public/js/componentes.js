/**
 * Componentes web de la tienda.
 *
 * Se usan custom elements sin Shadow DOM a proposito: el diseno esta
 * organizado por clases (.product-card, .cart-line) y el CSS vive en un solo
 * archivo. Con shadow roots habria que duplicar esos estilos dentro de cada
 * componente. Las variables CSS (--mint, --forest, ...) si atraviesan el
 * shadow DOM, asi que los tokens se comparten igual.
 *
 * Cada componente expone sus datos como propiedades y avisa con eventos.
 */

const ICONO_CORAZON = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 8.7c0 4.5-8.8 10.7-8.8 10.7S3.2 13.2 3.2 8.7a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/></svg>';

/** Escapa texto para insertarlo en HTML. */
function escapar(texto) {
  return String(texto ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));
}

/** Formatea un monto al estilo del diseno. */
export function moneda(valor) {
  return 'USD ' + Number(valor || 0).toFixed(2).replace('.', ',');
}

/**
 * Tarjeta de producto de la coleccion.
 */
class ProductCard extends HTMLElement {
  static get observedAttributes() {
    return ['product', 'precio', 'precioOriginal', 'porcentaje', 'favorito'];
  }

  /** Producto a mostrar. */
  get product() {
    try {
      return JSON.parse(this.getAttribute('product') || '{}');
    } catch (error) {
      return {};
    }
  }

  /** Precio final con descuento aplicado. */
  get precio() {
    return Number(this.getAttribute('precio') || 0);
  }

  /** Precio de lista, sin descuento. */
  get precioOriginal() {
    return Number(this.getAttribute('precioOriginal') || 0);
  }

  /** Porcentaje de descuento vigente. */
  get porcentaje() {
    return Number(this.getAttribute('porcentaje') || 0);
  }

  /** Si el producto esta marcado como favorito. */
  get favorito() {
    return this.getAttribute('favorito') === '1';
  }

  /** Marca el producto como favorito o lo quita. */
  set favorito(valor) {
    this.setAttribute('favorito', valor ? '1' : '0');
  }

  connectedCallback() {
    // El servidor ya envio el markup de la tarjeta: no se vuelve a dibujar,
    // asi la coleccion se ve completa aunque el navegador no ejecute JS.
    if (!this.firstElementChild) {
      this.renderizar();
    }
  }

  attributeChangedCallback(nombre) {
    // Solo el estado de favorito cambia el markup.
    if (nombre === 'favorito' && this.isConnected) {
      this.renderizar();
    }
  }

  /** Vuelve a dibujar la tarjeta. */
  renderizar() {
    const producto = this.product;
    if (!producto.id) {
      return;
    }
    const etiqueta = this.porcentaje > 0
      ? `<span class="promotion-badge">-${this.porcentaje}%</span>`
      : '';
    const precioTexto = this.porcentaje > 0
      ? `<span class="product-price"><s>${moneda(this.precioOriginal)}</s> ${moneda(this.precio)}</span>`
      : `<span class="product-price">${moneda(this.precio)}</span>`;
    const estadoFavorito = this.favorito ? '1' : '0';
    const accionFavorito = this.favorito ? 'Quitar de favoritos: ' : 'Añadir a favoritos: ';

    this.innerHTML = `
      <article class="product-card">
        <div class="product-image-wrap">
          <button class="product-image-button" type="button" data-open="${escapar(producto.id)}" aria-label="Ver ${escapar(producto.name)}">
            <img class="od-media od-media-cover" src="${escapar(producto.image)}" width="${producto.width || 900}" height="${producto.height || 1350}" loading="lazy" alt="${escapar(producto.name)}">
          </button>
          ${etiqueta}
          <button class="favorite-card od-touch" type="button" data-favorite="${escapar(producto.id)}" aria-label="${escapar(accionFavorito)}${escapar(producto.name)}" aria-pressed="${estadoFavorito}">${ICONO_CORAZON}</button>
        </div>
        <span class="product-category">${escapar(producto.category)}</span>
        <button class="product-title" type="button" data-open="${escapar(producto.id)}">${escapar(producto.name)}</button>
        ${precioTexto}
      </article>`;
  }
}

/**
 * Linea de la bolsa de compra.
 */
class CartLine extends HTMLElement {
  static get observedAttributes() {
    return ['item', 'product', 'index'];
  }

  /** Linea del carrito. */
  get item() {
    try {
      return JSON.parse(this.getAttribute('item') || '{}');
    } catch (error) {
      return {};
    }
  }

  /** Producto de la linea. */
  get product() {
    try {
      return JSON.parse(this.getAttribute('product') || '{}');
    } catch (error) {
      return {};
    }
  }

  /** Posicion de la linea en la bolsa. */
  get index() {
    return Number(this.getAttribute('index') || 0);
  }

  connectedCallback() {
    this.renderizar();
  }

  attributeChangedCallback() {
    if (this.isConnected) {
      this.renderizar();
    }
  }

  /** Dibuja la linea. */
  renderizar() {
    const producto = this.product;
    const item = this.item;
    if (!producto.id) {
      return;
    }
    this.innerHTML = `
      <article class="cart-line">
        <img class="od-media" src="${escapar(producto.image)}" width="${producto.width || 900}" height="${producto.height || 1350}" alt="">
        <div class="cart-line-copy">
          <strong>${escapar(producto.name)}</strong>
          <span>${escapar(producto.category)} · ${escapar(item.size || '')}</span>
        </div>
        <div class="cart-line-actions">
          <button class="quantity-button" type="button" data-cart-action="decrease" data-index="${this.index}" aria-label="Reducir cantidad de ${escapar(producto.name)}">−</button>
          <span class="quantity-value">${Number(item.qty || 0)}</span>
          <button class="quantity-button" type="button" data-cart-action="increase" data-index="${this.index}" aria-label="Aumentar cantidad de ${escapar(producto.name)}">+</button>
          <button class="quantity-button" type="button" data-cart-action="remove" data-index="${this.index}" aria-label="Quitar ${escapar(producto.name)} de la bolsa">×</button>
        </div>
      </article>`;
  }
}

if (!customElements.get('product-card')) {
  customElements.define('product-card', ProductCard);
}
if (!customElements.get('cart-line')) {
  customElements.define('cart-line', CartLine);
}

export { ProductCard, CartLine };
