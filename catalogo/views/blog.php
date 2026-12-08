<?php
/**
 * Blog de la tienda.
 *
 * @var array $articulos
 */
$articulos = isset($articulos) ? $articulos : array();

$iconoFlechaAbajo = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16m-6-6 6 6 6-6"/></svg>';
$iconoFlechaArriba = '<svg class="od-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 20V4m-6 6 6-6 6 6"/></svg>';

/** Secciones de cada articulo del blog. */
$cuerpos = array(
    'armario-capsula' => array(
        'categoria' => 'Estilo diario',
        'titulo' => 'Un armario cápsula que se adapta a ti',
        'imagen' => 'blazer.jpg',
        'alt' => 'Mujer con blazer camel sobre un conjunto sencillo',
        'ancla' => 'capsulaTitle',
        'parrafos' => array(
            array('p', 'Un armario cápsula no tiene por qué ser una lista rígida de prendas. Su utilidad está en reunir piezas que te gusten, que respondan a tu rutina y que puedas combinar sin tener que empezar de cero cada mañana.'),
            array('h3', 'Empieza por lo que ya usas'),
            array('p', 'Observa qué prendas repites durante una semana. Quizá siempre vuelves a unos vaqueros cómodos, una camisa amplia o un vestido fácil de llevar. Esas repeticiones dicen más sobre tu estilo que cualquier tendencia pasajera.'),
            array('h3', 'Construye combinaciones, no cantidades'),
            array('p', 'Elige dos o tres colores que convivan bien entre sí y añade una pieza que aporte contraste. Por ejemplo, un blazer puede acompañar un conjunto sencillo de día o dar estructura a un vestido por la tarde.'),
            array('ul', array(
                'Conserva las prendas que te quedan bien y se ajustan a tu día a día.',
                'Prueba cada pieza nueva con al menos dos conjuntos que ya tengas.',
                'Deja espacio para accesorios que expresen tu personalidad.',
            )),
            array('p', 'La meta no es vestir siempre igual: es tener una base desde la que puedas decidir con libertad.'),
        ),
    ),
    'un-vestido-tres-formas' => array(
        'categoria' => 'Ideas para combinar',
        'titulo' => 'Un vestido, tres maneras de llevarlo',
        'imagen' => 'vestido-blanco.jpg',
        'alt' => 'Mujer con vestido midi blanco',
        'ancla' => 'vestidoTitle',
        'parrafos' => array(
            array('p', 'Un vestido midi puede cambiar de carácter según las prendas que lo acompañen. Antes de reservarlo para una sola ocasión, prueba estas tres combinaciones y ajusta los detalles a tu clima y a tu comodidad.'),
            array('h3', 'Para un día relajado'),
            array('p', 'Llévalo con calzado plano y un bolso de tamaño práctico. Si necesitas una capa adicional, una camisa abierta suaviza el conjunto sin restarle movimiento.'),
            array('h3', 'Para una jornada de trabajo'),
            array('p', 'Añade un blazer y un bolso de líneas sencillas. La capa exterior aporta estructura; un cinturón, si te gusta marcar la cintura, cambia la silueta sin cambiar de vestido.'),
            array('h3', 'Para salir por la tarde'),
            array('p', 'Cambia el calzado y el bolso, y deja que una sola pieza de joyería sea el punto de atención. No necesitas sumar muchos elementos: elegir uno con intención suele dar más claridad al look.'),
            array('p', 'Piensa en estas opciones como un punto de partida, no como reglas. La mejor combinación es la que puedes llevar con naturalidad.'),
        ),
    ),
    'accesorios-con-intencion' => array(
        'categoria' => 'Accesorios',
        'titulo' => 'Pequeños detalles que cambian un conjunto',
        'imagen' => 'bolso.jpg',
        'alt' => 'Mujer con bolso beige de hombro',
        'ancla' => 'accesoriosTitle',
        'parrafos' => array(
            array('p', 'Los accesorios hacen más que completar un look: pueden darle un tono distinto a prendas que ya conoces. El secreto está en decidir qué quieres destacar antes de elegirlos.'),
            array('h3', 'Elige un punto de atención'),
            array('p', 'Si la ropa tiene estampados o varios colores, un bolso de tono neutro puede dar descanso visual. Si el conjunto es sencillo, un accesorio con textura o una forma especial puede convertirse en el protagonista.'),
            array('h3', 'Piensa en proporciones'),
            array('p', 'Un bolso amplio funciona bien cuando necesitas llevar más cosas; uno pequeño libera la silueta cuando buscas ligereza. Prueba ambos frente al espejo con tu ropa habitual: la proporción cambia cómo percibes el conjunto.'),
            array('h3', 'Haz sitio a lo práctico'),
            array('p', 'Un accesorio que te obliga a estar pendiente de él rara vez se convierte en favorito. Prioriza el que se ajusta a tu rutina y añade interés sin restarte comodidad.'),
            array('p', 'No se trata de tener muchos accesorios, sino de reconocer cuáles hacen que un conjunto se sienta más tuyo.'),
        ),
    ),
);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#d8f2e6">
  <link rel="icon" type="image/svg+xml" href="/tienda/img/favicon.ico">
  <meta name="description" content="Ideas de estilo y accesorios en lumiere. Blog de demostración.">
  <title>lumiere — Blog</title>
  <link rel="stylesheet" href="/tienda/css/tienda.css?v=<?= (int) @filemtime(__DIR__ . '/index.php') ?>">
  <link rel="stylesheet" href="/tienda/css/blog.css?v=<?= (int) @filemtime(__DIR__ . '/blog.php') ?>">
</head>
<body>
  <a class="skip-link" href="#contenido">Saltar al contenido</a>
  <header class="site-header" id="inicio">
    <div class="shell header-main">
      <a class="brand" href="/" aria-label="lumiere, ir a la tienda">lumiere</a>
      <nav class="primary-nav" aria-label="Navegación principal">
        <a href="/">Tienda</a>
        <a href="/#coleccion">Ropa</a>
        <a href="/#coleccion">Accesorios</a>
        <a href="/blog" aria-current="page">Blog</a>
      </nav>
    </div>
  </header>
  <main id="contenido">
    <section class="hero" aria-labelledby="blogTitle">
      <div class="shell hero-layout">
        <div class="hero-copy">
          <p class="eyebrow">Blog de lumiere</p>
          <h1 id="blogTitle">Ideas de estilo para ti</h1>
          <p class="hero-description">Tres guías para combinar ropa femenina y accesorios de formas que puedas adaptar a tu día a día.</p>
          <a class="text-link" href="#articulos">Explorar artículos <?= $iconoFlechaAbajo ?></a>
        </div>
        <div class="hero-visual" role="img" aria-label="Fotografía editorial de moda femenina"></div>
      </div>
    </section>

    <section class="index-section shell" id="articulos" aria-labelledby="indexTitle">
      <div class="section-heading">
        <p class="eyebrow">Lecturas</p>
        <h2 id="indexTitle">Explora el blog</h2>
      </div>
      <nav class="article-index" aria-label="Artículos del blog">
        <?php $numero = 0; foreach ($cuerpos as $ancla => $cuerpo): $numero++; ?>
        <a href="#<?= htmlspecialchars($ancla, ENT_QUOTES, 'UTF-8') ?>">
          <span class="index-number"><?= str_pad((string) $numero, 2, '0', STR_PAD_LEFT) ?></span>
          <span>
            <span class="index-category"><?= htmlspecialchars($cuerpo['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="index-title"><?= htmlspecialchars($cuerpo['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
          </span>
          <span class="index-action">Leer artículo</span>
        </a>
        <?php endforeach; ?>
      </nav>
    </section>

    <?php foreach ($cuerpos as $ancla => $cuerpo): ?>
    <article class="story" id="<?= htmlspecialchars($ancla, ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="<?= htmlspecialchars($cuerpo['ancla'], ENT_QUOTES, 'UTF-8') ?>">
      <div class="shell story-layout">
        <figure class="story-image">
          <img class="od-media" src="/tienda/img/<?= htmlspecialchars($cuerpo['imagen'], ENT_QUOTES, 'UTF-8') ?>" width="900" height="1350" loading="lazy" alt="<?= htmlspecialchars($cuerpo['alt'], ENT_QUOTES, 'UTF-8') ?>">
        </figure>
        <div class="story-content">
          <p class="eyebrow"><?= htmlspecialchars($cuerpo['categoria'], ENT_QUOTES, 'UTF-8') ?></p>
          <h2 id="<?= htmlspecialchars($cuerpo['ancla'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cuerpo['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
          <?php foreach ($cuerpo['parrafos'] as $bloque): ?>
            <?php if ($bloque[0] === 'h3'): ?>
              <h3><?= htmlspecialchars($bloque[1], ENT_QUOTES, 'UTF-8') ?></h3>
            <?php elseif ($bloque[0] === 'ul'): ?>
              <ul>
                <?php foreach ($bloque[1] as $punto): ?>
                <li><?= htmlspecialchars($punto, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p><?= htmlspecialchars($bloque[1], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
          <?php endforeach; ?>
          <a class="text-link" href="#articulos">Volver a los artículos <?= $iconoFlechaArriba ?></a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>

    <section class="shop-invite" aria-labelledby="shopTitle">
      <div class="shell invite-layout">
        <h2 id="shopTitle">Lleva estas ideas a tu propio estilo</h2>
        <a class="shop-button" href="/#coleccion">Explorar la tienda</a>
      </div>
    </section>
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
</body>
</html>
