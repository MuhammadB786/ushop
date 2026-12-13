<?php
/**
 * index.php
 * Home page: full-bleed hero, lookbook, the heritage collection, and the
 * Essentials list.
 */
require 'config.php';

$heritage   = Product::loadTable($pdo, '', '', -1, HERITAGE_CATS);
$essentials = array_slice(Product::loadTable($pdo, '', '', -1, ESSENTIAL_CATS), 0, 8);

/** Look up a product by name for the lookbook captions. */
$byName = [];
foreach ($heritage as $p) $byName[$p->getProductName()] = $p;
$look = fn($name) => $byName[$name] ?? $heritage[0];


$title = 'Heritage goods and everyday essentials';
$active = 'home';
$bodyClass = 'is-home';
include 'includes/header.php';
?>

<!-- Hero: one full-bleed photo, oversized name cropped at the edge, one link -->
<section class="hero" aria-labelledby="heroTitle">
  <img class="hero-img" src="images/home/hero.jpg" alt="Heritage crewneck and varsity cap on stone steps in late afternoon light" width="2000" height="1250">
  <div class="hero-shade" aria-hidden="true"></div>
  <div class="hero-copy gutter">
    <p class="hero-note">Fall 2026 &mdash; the heritage collection is back on the shelves.</p>
    <a class="hero-link" href="shop.php">Shop the collection</a>
  </div>
  <h1 class="hero-title" id="heroTitle"><span class="visually-hidden"><?= e(STORE_NAME) ?>: </span><span aria-hidden="true" data-split>uShop</span></h1>
</section>

<!-- Lookbook: one big photo, two small, captions in mono -->
<section class="look gutter" aria-label="Lookbook">
  <?php $a = $look('Heritage Crewneck, Navy'); $b = $look('Varsity Jacket, Wool and Leather'); $c = $look('Stoneware Mug'); ?>
  <figure class="look-a">
    <a href="productPage.php?pid=<?= $a->getPID() ?>"><img src="images/home/look-1.jpg" alt="The heritage crewneck worn between bookshelves" loading="lazy" width="1200" height="1500"></a>
    <figcaption><span><?= e($a->getProductName()) ?></span><span class="mono"><?= $a->formatProductPrice() ?></span></figcaption>
  </figure>
  <div class="look-side">
    <h2 class="look-title">Made to be worn for years.</h2>
    <p class="look-text">Heavy fleece, real wool, chenille you can feel with your eyes closed. Everything in the heritage line is built to last, then get borrowed by a sibling.</p>
    <figure class="look-b">
      <a href="productPage.php?pid=<?= $b->getPID() ?>"><img src="images/home/look-2.jpg" alt="Varsity jacket hanging in a wooden locker" loading="lazy" width="900" height="1100"></a>
      <figcaption><span><?= e($b->getProductName()) ?></span><span class="mono"><?= $b->formatProductPrice() ?></span></figcaption>
    </figure>
    <figure class="look-c">
      <a href="productPage.php?pid=<?= $c->getPID() ?>"><img src="images/home/look-3.jpg" alt="Stoneware mug on a desk next to an open notebook" loading="lazy" width="900" height="700"></a>
      <figcaption><span><?= e($c->getProductName()) ?></span><span class="mono"><?= $c->formatProductPrice() ?></span></figcaption>
    </figure>
  </div>
</section>

<!-- The heritage collection: mixed tile sizes -->
<section class="collection gutter" aria-labelledby="colTitle">
  <div class="block-head">
    <h2 class="block-title" id="colTitle">The collection</h2>
    <a class="text-link" href="shop.php">All <?= count($heritage) ?> pieces</a>
  </div>
  <div class="tile-grid">
    <?php foreach (array_slice($heritage, 0, 9) as $i => $p) { $tileClass = $i === 0 ? 'tile-lg' : ''; include 'includes/product-card.php'; } $tileClass = ''; ?>
  </div>
</section>

<!-- Essentials: compact, utilitarian list -->
<section class="essentials gutter" aria-labelledby="essTitle">
  <div class="ess-head">
    <h2 class="block-title" id="essTitle">Essentials</h2>
    <p>Books, chargers, sheets and snacks. Priced at what it costs us plus a little for the lights.</p>
    <a class="text-link" href="shop.php?side=essentials">See every essential</a>
  </div>
  <?php $items = $essentials; include 'includes/essentials-list.php'; ?>
</section>

<?php include 'includes/footer.php'; ?>
