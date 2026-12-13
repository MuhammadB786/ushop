<?php
/**
 * productPage.php
 * Product detail page (?pid=ID): sticky photo gallery on the left, details on
 * the right (price, SKU, stock, quantity, add to bag), a materials story,
 * a size guide for apparel, and a "Pairs with" row.
 */
require 'config.php';

/** Load a product by ID; returns null if missing. */
function loadProduct(PDO $pdo, $pid) {
    return Product::getProduct($pdo, $pid);
}

$p = loadProduct($pdo, $_GET['pid'] ?? 0);
if (!$p) {
    http_response_code(404);
    $title = 'Not found'; $active = 'shop';
    include 'includes/header.php'; ?>
    <section class="lost gutter">
      <p class="lost-code mono">404 / SHELF EMPTY</p>
      <h1 class="lost-title">Someone borrowed this page and never brought it back.</h1>
      <p class="page-sub">The product may have sold out for good or moved. The rest of the store is right where we left it.</p>
      <a class="text-link" href="shop.php">Back to the collection</a>
    </section>
    <?php include 'includes/footer.php';
    exit;
}

$images   = $p->getImages();
$heritage = isHeritage($p->getProductCat());
$related  = $p->related($pdo, 4);
$materials = [
    'Apparel'   => 'Cut and sewn in small runs. Fleece is 80/20 cotton-poly, brushed inside; wool pieces are 70% wool melton. Wash cold, hang dry, and it will look better in year four than in week one.',
    'Headwear'  => 'Wool and merino blends with woven labels and real metal hardware. Spot clean. Reshape while damp.',
    'Gifts'     => 'Made by small makers we can name: a stoneware studio two towns over, a mill that still weaves blankets on shuttle looms.',
    'Prints'    => 'Printed from archival scans on cotton rag paper. Frames are solid oak with UV-filtering glass.',
];

$title  = $p->getProductName();
$active = $heritage ? 'shop' : 'essentials';
include 'includes/header.php';
?>

<section class="pdp gutter">
  <div class="pdp-gallery">
    <?php foreach ($images as $i => $img): ?>
      <img src="<?= e($img) ?>" alt="<?= e($p->getProductName()) ?><?= $i ? ', photo ' . ($i + 1) : '' ?>" width="1000" height="1250" <?= $i ? 'loading="lazy"' : '' ?>>
    <?php endforeach; ?>
  </div>

  <div class="pdp-info">
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="shop.php<?= $heritage ? '' : '?side=essentials' ?>"><?= $heritage ? 'Collection' : 'Essentials' ?></a>
      <span aria-hidden="true">/</span>
      <a href="shop.php?category=<?= urlencode($p->getProductCat()) ?>"><?= e($p->getProductCat()) ?></a>
    </nav>
    <h1 class="pdp-title"><?= e($p->getProductName()) ?></h1>
    <div class="pdp-line">
      <p class="pdp-price"><?= $p->formatProductPrice() ?></p>
      <p class="mono pdp-sku"><?= e($p->getSku()) ?></p>
    </div>
    <p class="pdp-stock <?= $p->inStock() ? ($p->getStock() <= 5 ? 'is-low' : '') : 'is-out' ?>"><?= e($p->stockLabel()) ?><?= $p->inStock() && $p->getStock() > 5 ? ', ' . $p->getStock() . ' on the shelf' : '' ?></p>
    <p class="pdp-desc"><?= e($p->getDescription()) ?></p>

    <?php if ($p->inStock()): ?>
      <form class="buy" method="post" action="userCart.php" data-add-to-cart>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="pid" value="<?= $p->getPID() ?>">
        <div class="qty" data-qty>
          <button type="button" data-step="-1" aria-label="Decrease quantity">&minus;</button>
          <label class="visually-hidden" for="qty">Quantity</label>
          <input id="qty" name="qty" type="number" min="1" max="<?= $p->getStock() ?>" value="1" inputmode="numeric">
          <button type="button" data-step="1" aria-label="Increase quantity">+</button>
        </div>
        <button class="btn-main" type="submit">Add to bag</button>
      </form>
    <?php else: ?>
      <p class="soldout-note">Sold out for now. Ask the store chat when it&rsquo;s back, or <a class="text-link" href="contact.php">leave us a note</a>.</p>
    <?php endif; ?>

    <div class="pdp-more">
      <?php if (isset($materials[$p->getProductCat()])): ?>
        <details open>
          <summary>Materials and care</summary>
          <p><?= e($materials[$p->getProductCat()]) ?></p>
        </details>
      <?php endif; ?>
      <?php if ($p->getProductCat() === 'Apparel'): ?>
        <details>
          <summary>Size guide</summary>
          <table class="size-table">
            <caption class="visually-hidden">Chest width in inches</caption>
            <thead><tr><th scope="col">Size</th><th scope="col">XS</th><th scope="col">S</th><th scope="col">M</th><th scope="col">L</th><th scope="col">XL</th></tr></thead>
            <tbody><tr><th scope="row">Chest (in)</th><td>19</td><td>20.5</td><td>22</td><td>23.5</td><td>25</td></tr></tbody>
          </table>
          <p>Pick your size at pickup, or add it in the checkout note. Between sizes? Go up.</p>
        </details>
      <?php endif; ?>
      <details>
        <summary>Pickup, delivery and returns</summary>
        <p>Free pickup at <?= e(STORE_ROOM) ?>, usually the same day. Delivery in two days, free over $35. Unworn items come back within 30 days.</p>
      </details>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="pairs gutter" aria-labelledby="pairsTitle">
  <div class="block-head">
    <h2 class="block-title small" id="pairsTitle">Pairs with</h2>
    <a class="text-link" href="shop.php?category=<?= urlencode($p->getProductCat()) ?>">More <?= e(strtolower($p->getProductCat())) ?></a>
  </div>
  <?php if ($heritage): ?>
    <div class="tile-grid is-even"><?php foreach ($related as $p) include 'includes/product-card.php'; ?></div>
  <?php else: ?>
    <?php $items = $related; include 'includes/essentials-list.php'; ?>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
