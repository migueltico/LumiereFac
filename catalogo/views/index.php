<?php
/**
 * Catalogo de la tienda.
 *
 * El HTML se genera en el servidor: la coleccion, los filtros y los bloques
 * opcionales llegan ya renderizados, y el navegador solo interactua con los
 * componentes web. No hay framework ni runtime de JavaScript en el servidor.
 *
 * @var array $productos
 * @var array $categorias
 * @var array $configuracion
 */
$productos = isset($productos) ? $productos : array();
$categorias = isset($categorias) ? $categorias : array();
$configuracion = isset($configuracion) ? $configuracion : array();

$descuentoGlobal = $configuracion['globalDiscount'] ?? array('enabled' => false, 'percent' => 0);
$coleccionMarca = $configuracion['brandCollection'] ?? array('enabled' => false, 'productIds' => array());
$campana = $configuracion['campaignBanner'] ?? array('enabled' => false);

$iconoCorazon = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 8.7c0 4.5-8.8 10.7-8.8 10.7S3.2 13.2 3.2 8.7a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/></svg>';
$iconoFlecha = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>';
$iconoCerrar = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 5 19 19M19 5 5 19"/></svg>';
$iconoLupa = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.7"/><path d="m16 16 5 5"/></svg>';
$iconoBolsa = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 8h15l-1.2 12h-12L4.5 8Z"/><path d="M8.5 9V6a3.5 3.5 0 0 1 7 0v3"/></svg>';

/** Etiqueta de promocion de un producto, si tiene. */
function tiendaPromocion($producto, $descuentoGlobal)
{
    $porcentaje = 0;
    if (!empty($producto['promotion']['enabled'])) {
        $porcentaje = max(0, min(100, (int) $producto['promotion']['percent']));
    }
    if (!empty($descuentoGlobal['enabled'])) {
        $porcentaje = max($porcentaje, max(0, min(100, (int) $descuentoGlobal['percent'])));
    }
    if ($porcentaje <= 0) {
        return '';
    }
    return '<span class="promotion-badge">-' . $porcentaje . '%</span>';
}

/** Precio final de un producto, con el descuento aplicado. */
function tiendaPrecioFinal($producto, $descuentoGlobal)
{
    $precio = (float) $producto['price'];
    $porcentaje = 0;
    if (!empty($producto['promotion']['enabled'])) {
        $porcentaje = max(0, min(100, (int) $producto['promotion']['percent']));
    }
    if (!empty($descuentoGlobal['enabled'])) {
        $porcentaje = max($porcentaje, max(0, min(100, (int) $descuentoGlobal['percent'])));
    }
    $final = $precio * (1 - $porcentaje / 100);
    return array('precio' => $precio, 'final' => $final, 'porcentaje' => $porcentaje);
}

/** Formatea un monto al estilo del diseno. */
function tiendaMoneda($valor)
{
    return 'USD ' . number_format((float) $valor, 2, '.', ',');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#d8f2e6">
  <link rel="icon" type="image/svg+xml" href="/tienda/img/favicon.ico">
  <meta name="description" content="Moda femenina y accesorios en lumiere. Explora la colección de demostración.">
  <title>lumiere — Moda femenina</title>
  <link rel="stylesheet" href="/tienda/css/tienda.css?v=<?= (int) @filemtime(__DIR__ . '/index.php') ?>">
</head>
<body>
  <a class="skip-link" href="#contenido">Saltar al contenido</a>
  <div class="notice">Catálogo de demostración · No se procesan pagos reales</div>
  <?php if (!empty($descuentoGlobal['enabled'])): ?>
  <div class="promotion-bar" data-optional-block="globalDiscount">
    <div class="shell promotion-inner">
      <p class="promotion-copy" id="promotionText">Descuento de <?= (int) $descuentoGlobal['percent'] ?>% en toda la colección</p>
      <span class="module-note">Bloque dinámico: se puede activar o desactivar.</span>
    </div>
  </div>
  <?php endif; ?>
  <header class="site-header" id="inicio">
    <div class="shell header-main">
      <a class="brand" href="/" aria-label="lumiere, inicio">lumiere</a>
      <nav class="primary-nav" aria-label="Navegación principal">
        <a href="#coleccion" data-category-link="Todo">Novedades</a>
        <a href="#coleccion" data-category-link="Todo">Ropa</a>
        <?php foreach ($categorias as $categoria): ?>
        <a href="#coleccion" data-category-link="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <a href="/blog">Blog</a>
      </nav>
      <div class="header-actions">
        <button class="icon-button od-touch" id="searchToggle" type="button" aria-label="Buscar" aria-expanded="false" aria-controls="searchPanel">
          <?= $iconoLupa ?>
        </button>
        <button class="icon-button od-touch" id="favoritesButton" type="button" aria-label="Ver favoritos" aria-pressed="false">
          <?= $iconoCorazon ?>
        </button>
        <button class="icon-button od-touch" id="cartButton" type="button" aria-label="Abrir bolsa">
          <?= $iconoBolsa ?>
          <span class="count-badge" id="cartCount" aria-hidden="true"></span>
        </button>
      </div>
    </div>
    <div class="search-panel" id="searchPanel" hidden>
      <div class="shell">
        <label for="searchInput">Buscar prendas y accesorios</label>
        <div class="search-box">
          <?= $iconoLupa ?>
          <input id="searchInput" type="search" autocomplete="off" placeholder="Vestidos, blusas, bolsos…">
          <button id="clearSearch" type="button">Limpiar</button>
        </div>
      </div>
    </div>
  </header>
  <main id="contenido">
    <section class="hero" aria-labelledby="heroTitle">
      <div class="hero-copy">
        <h1 id="heroTitle">Ropa femenina<br><em>para cada día.</em></h1>
        <div class="hero-actions">
          <a class="button" href="#coleccion" data-category-link="Todo">Explorar ropa <?= $iconoFlecha ?></a>
          <a class="button secondary" href="#coleccion" data-category-link="Accesorios">Ver accesorios</a>
        </div>
      </div>
      <div class="hero-visual" role="img" aria-label="Modelo con blazer, vaqueros y bolso"></div>
    </section>
    <?php if (!empty($coleccionMarca['enabled'])): ?>
    <section class="brand-collection shell" id="brandCollection" data-optional-block="brandCollection" aria-labelledby="brandCollectionTitle">
      <div class="brand-collection-copy">
        <p class="module-note">Bloque dinámico: se puede activar o desactivar. Marca y productos de ejemplo.</p>
        <h2 id="brandCollectionTitle">Colección de marca invitada</h2>
        <a class="button" id="brandCollectionLink" href="#coleccion">Ver esta selección <?= $iconoFlecha ?></a>
      </div>
      <div class="brand-collection-media">
        <img class="od-media" src="/tienda/img/blazer.jpg" width="900" height="1350" loading="lazy" alt="Modelo con blazer camel de la selección de ejemplo">
      </div>
    </section>
    <?php endif; ?>
    <section class="catalog shell" id="coleccion" aria-labelledby="catalogTitle">
      <div class="section-heading">
        <h2 id="catalogTitle">La colección</h2>
        <p class="result-count" id="resultCount" aria-live="polite"><?= count($productos) ?> artículos</p>
      </div>
      <div class="catalog-controls">
        <div class="filters" id="filters" role="group" aria-label="Filtrar por categoría">
          <button class="filter-button" type="button" data-category="Todo" aria-pressed="true">Todo</button>
          <?php foreach ($categorias as $categoria): ?>
          <button class="filter-button" type="button" data-category="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?></button>
          <?php endforeach; ?>
        </div>
        <label class="sort-control" for="sortSelect">Ordenar
          <select id="sortSelect">
            <option value="featured">Destacados</option>
            <option value="price-asc">Precio: menor a mayor</option>
            <option value="price-desc">Precio: mayor a menor</option>
          </select>
        </label>
      </div>
      <div class="product-grid" id="productGrid">
        <?php foreach ($productos as $producto): ?>
        <?php
        $precios = tiendaPrecioFinal($producto, $descuentoGlobal);
        $etiquetaPromocion = tiendaPromocion($producto, $descuentoGlobal);
        $precioMarca = $precios['porcentaje'] > 0
            ? '<span class="product-price"><s>' . tiendaMoneda($precios['precio']) . '</s> ' . tiendaMoneda($precios['final']) . '</span>'
            : '<span class="product-price">' . tiendaMoneda($precios['final']) . '</span>';
        $datosProducto = htmlspecialchars(json_encode($producto, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $nombre = htmlspecialchars($producto['name'], ENT_QUOTES, 'UTF-8');
        $imagen = htmlspecialchars($producto['image'], ENT_QUOTES, 'UTF-8');
        $categoria = htmlspecialchars($producto['category'], ENT_QUOTES, 'UTF-8');
        ?>
        <product-card
          product="<?= $datosProducto ?>"
          precio="<?= htmlspecialchars((string) $precios['final'], ENT_QUOTES, 'UTF-8') ?>"
          precioOriginal="<?= htmlspecialchars((string) $precios['precio'], ENT_QUOTES, 'UTF-8') ?>"
          porcentaje="<?= (int) $precios['porcentaje'] ?>">
          <article class="product-card">
            <div class="product-image-wrap">
              <button class="product-image-button" type="button" data-open="<?= $datosProducto ?>" aria-label="Ver <?= $nombre ?>">
                <img class="od-media od-media-cover" src="<?= $imagen ?>" width="<?= (int) $producto['width'] ?>" height="<?= (int) $producto['height'] ?>" loading="lazy" alt="<?= $nombre ?>">
              </button>
              <?= $etiquetaPromocion ?>
              <button class="favorite-card od-touch" type="button" data-favorite="<?= $datosProducto ?>" aria-label="Añadir a favoritos: <?= $nombre ?>" aria-pressed="false"><?= $iconoCorazon ?></button>
            </div>
            <span class="product-category"><?= $categoria ?></span>
            <button class="product-title" type="button" data-open="<?= $datosProducto ?>"><?= $nombre ?></button>
            <?= $precioMarca ?>
          </article>
        </product-card>
        <?php endforeach; ?>
      </div>
      <div class="empty-state" id="emptyState" hidden>
        <h3>No encontramos prendas</h3>
        <p>Prueba otra búsqueda o cambia los filtros.</p>
        <button class="button" id="resetFilters" type="button">Ver toda la colección</button>
      </div>
    </section>
    <?php if (!empty($campana['enabled'])): ?>
    <section class="feature shell" id="campaignBanner" data-optional-block="campaignBanner" aria-labelledby="featureTitle">
      <div class="feature-copy">
        <p class="module-note">Bloque dinámico: se puede activar o desactivar.</p>
        <h2 id="featureTitle">Especial accesorios</h2>
        <a class="button secondary" href="#coleccion" data-category-link="Accesorios">Explorar accesorios <?= $iconoFlecha ?></a>
      </div>
      <div class="feature-media">
        <img class="od-media" src="/tienda/img/bolso-estudio.jpg" width="900" height="1329" loading="lazy" alt="Modelo con bolso blanco de cadena">
      </div>
    </section>
    <?php endif; ?>
  </main>
  <footer class="site-footer">
    <div class="shell footer-inner">
      <a class="brand" href="/" aria-label="lumiere, volver al inicio">lumiere</a>
      <div class="footer-meta">
        <p>lumiere es una tienda de demostración. Los artículos y precios son ejemplos; no se procesan pedidos ni pagos reales.</p>
        <a href="/blog">Visitar el blog</a><br>
        <a href="https://www.pexels.com/" target="_blank" rel="noopener noreferrer">Fotografías de Pexels</a>
      </div>
    </div>
  </footer>
  <dialog class="product-dialog" id="productDialog" aria-label="Detalle del producto">
    <button class="dialog-close" type="button" data-close-dialog="productDialog" aria-label="Cerrar detalle">
      <?= $iconoCerrar ?>
    </button>
    <div id="productDetail"></div>
  </dialog>
  <dialog class="drawer" id="cartDialog" aria-label="Bolsa de compra">
    <div class="drawer-header">
      <h2>Tu bolsa</h2>
      <button class="dialog-close" type="button" data-close-dialog="cartDialog" aria-label="Cerrar bolsa">
        <?= $iconoCerrar ?>
      </button>
    </div>
    <div class="drawer-body" id="cartItems"></div>
    <div class="drawer-footer">
      <div class="subtotal"><span>Subtotal</span><span id="cartSubtotal">USD 0,00</span></div>
      <button class="button" id="checkoutButton" type="button">Continuar pedido de prueba</button>
      <p>No se realizará ningún cobro.</p>
    </div>
  </dialog>
  <dialog class="checkout-dialog" id="checkoutDialog" aria-label="Pedido de prueba">
    <div class="dialog-top">
      <h2>Pedido de prueba</h2>
      <button class="dialog-close" type="button" data-close-dialog="checkoutDialog" aria-label="Cerrar pedido">
        <?= $iconoCerrar ?>
      </button>
    </div>
    <p class="checkout-note">Este formulario es una demostración. Los datos no se envían ni se guardan.</p>
    <form id="checkoutForm" novalidate>
      <div class="error-summary" id="errorSummary" role="alert" hidden></div>
      <div class="form-field">
        <label for="checkoutName">Nombre completo *</label>
        <input id="checkoutName" name="name" type="text" autocomplete="name" required minlength="2" aria-describedby="nameError">
        <span class="field-error" id="nameError"></span>
      </div>
      <div class="form-field">
        <label for="checkoutEmail">Correo electrónico *</label>
        <input id="checkoutEmail" name="email" type="email" autocomplete="email" required aria-describedby="emailError">
        <span class="field-error" id="emailError"></span>
      </div>
      <div class="form-field">
        <label for="checkoutAddress">Dirección de entrega *</label>
        <input id="checkoutAddress" name="address" type="text" autocomplete="street-address" required minlength="5" aria-describedby="addressError">
        <span class="field-error" id="addressError"></span>
      </div>
      <div class="subtotal"><span>Total de muestra</span><span id="checkoutTotal">USD 0,00</span></div>
      <div class="checkout-actions">
        <button class="text-button" id="backToCart" type="button">Volver a la bolsa</button>
        <button class="button" id="submitOrder" type="submit">Simular pedido</button>
      </div>
    </form>
  </dialog>
  <dialog class="success-dialog" id="successDialog" aria-label="Confirmación de prueba">
    <div class="dialog-top">
      <h2>Pedido simulado</h2>
      <button class="dialog-close" type="button" data-close-dialog="successDialog" aria-label="Cerrar confirmación">
        <?= $iconoCerrar ?>
      </button>
    </div>
    <p id="successMessage"></p>
    <button class="button" type="button" data-close-dialog="successDialog">Seguir explorando</button>
  </dialog>
  <script type="application/json" id="tiendaDatos"><?= json_encode(array(
      'productos' => $productos,
      'configuracion' => $configuracion,
  ), JSON_UNESCAPED_UNICODE) ?></script>
  <script type="module" src="/tienda/js/tienda.js?v=<?= (int) @filemtime(__DIR__ . '/index.php') ?>"></script>
</body>
</html>
