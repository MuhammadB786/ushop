<?php
/**
 * includes/product-card.php
 * Heritage product tile: photo (swaps to a second photo on hover when one
 * exists), badge, name, SKU and price, with a quick "Add to bag" on hover.
 * Expects $p (Product). Optional $tileClass for size variants (tile-lg).
 */
$imgs = $p->getImages();
$tileClass = $tileClass ?? '';
?>
<article class="tile <?= e($tileClass) ?><?= $p->inStock() ? '' : ' is-soldout' ?>">
  <a class="tile-media" href="productPage.php?pid=<?= $p->getPID() ?>">
    <img class="tile-img" src="<?= e($imgs[0]) ?>" alt="<?= e($p->getProductName()) ?>" loading="lazy" width="800" height="1000">
    <?php if (isset($imgs[1])): ?>
      <img class="tile-img tile-img-alt" src="<?= e($imgs[1]) ?>" alt="" loading="lazy" width="800" height="1000">
    <?php endif; ?>
    <?php if (!$p->inStock()): ?>
      <span class="badge-stitch">Sold out</span>
    <?php elseif ($p->getBadge()): ?>
      <span class="badge-stitch"><?= e($p->getBadge()) ?></span>
    <?php endif; ?>
  </a>
  <?php if ($p->inStock()): ?>
    <form class="tile-quick" method="post" action="userCart.php" data-add-to-cart>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="pid" value="<?= $p->getPID() ?>">
      <button type="submit">Add to bag <span aria-hidden="true">+</span></button>
    </form>
  <?php endif; ?>
  <div class="tile-meta">
    <h3 class="tile-name"><a href="productPage.php?pid=<?= $p->getPID() ?>"><?= e($p->getProductName()) ?></a></h3>
    <p class="tile-price"><?= $p->formatProductPrice() ?></p>
    <p class="tile-sku"><?= e($p->getSku()) ?></p>
  </div>
</article>
