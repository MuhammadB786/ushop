<?php
/**
 * includes/essentials-list.php
 * Dense, list-style layout for everyday Essentials (textbooks, tech, home,
 * study, snacks). Expects $items (array of Product).
 */
?>
<ol class="ess-list">
  <?php foreach ($items as $p): ?>
    <li class="ess-row<?= $p->inStock() ? '' : ' is-soldout' ?>">
      <span class="ess-sku"><?= e($p->getSku()) ?></span>
      <a class="ess-name" href="productPage.php?pid=<?= $p->getPID() ?>"><?= e($p->getProductName()) ?></a>
      <span class="ess-cat"><?= e($p->getProductCat()) ?></span>
      <span class="ess-stock"><?= $p->inStock() ? ($p->getStock() <= 5 ? 'Last ' . $p->getStock() : $p->getStock() . ' on shelf') : 'Out' ?></span>
      <span class="ess-price"><?= $p->formatProductPrice() ?></span>
      <?php if ($p->inStock()): ?>
        <form method="post" action="userCart.php" data-add-to-cart>
          <?= csrfField() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="pid" value="<?= $p->getPID() ?>">
          <button class="ess-add" type="submit" aria-label="Add <?= e($p->getProductName()) ?> to bag">Add</button>
        </form>
      <?php else: ?>
        <span class="ess-add is-off">Back soon</span>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ol>
