<?php
/**
 * includes/header.php
 * Shared page head, top navigation and toast message. Each page sets $title,
 * $active (nav item to highlight) and optionally $bodyClass before including this.
 */
$title     = $title  ?? STORE_NAME;
$active    = $active ?? '';
$bodyClass = $bodyClass ?? '';
$count     = cartCount($pdo);
$flash     = takeFlash();
$nav = [
    'shop'       => ['shop.php',                  'Shop'],
    'essentials' => ['shop.php?side=essentials',  'Essentials'],
    'contact'    => ['contact.php',               'Visit'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e(STORE_NAME) ?></title>
  <meta name="description" content="uShop: heritage apparel, gifts, and everyday essentials. Free pickup in store, delivery free over $35.">
  <link rel="icon" href="images/favicon.svg" type="image/svg+xml">
  <link rel="preload" href="fonts/bigshoulders.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="vendor/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="topline">
    <span>Open today 9 to 7 at <?= e(STORE_ROOM) ?></span>
    <span class="d-none d-md-inline">Free pickup in store. Delivery free over $35.</span>
  </div>
  <nav class="navbar navbar-expand-lg" aria-label="Main">
    <div class="container-fluid gutter">
      <a class="brand" href="index.php" aria-label="<?= e(STORE_NAME) ?> home">
        <span class="brand-text"><strong>uShop</strong><span>Goods &amp; Essentials</span></span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
              aria-controls="mainNav" aria-expanded="false" aria-label="Open menu">Menu</button>

      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto">
          <?php foreach ($nav as $key => [$href, $label]): ?>
            <li class="nav-item">
              <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= $href ?>"
                 <?= $active === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
            </li>
          <?php endforeach; ?>
        </ul>

        <form class="header-search" action="shop.php" method="get" role="search">
          <label class="visually-hidden" for="q">Search the store</label>
          <input id="q" name="q" type="search" placeholder="Search the store" value="<?= e($_GET['q'] ?? '') ?>">
        </form>

        <a class="bag-link<?= $active === 'cart' ? ' active' : '' ?>" href="userCart.php">
          Bag <span class="bag-count" data-cart-count><?= $count ?></span>
        </a>
      </div>
    </div>
  </nav>
</header>

<?php if ($flash): ?>
  <!-- One-time message shown as a small toast (see js/app.js) -->
  <div class="toast-u show is-<?= e($flash['type']) ?>" role="status" data-flash><?= e($flash['text']) ?></div>
<?php endif; ?>

<main id="main">
