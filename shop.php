<?php
/**
 * shop.php
 * The shop. Two sides with different layouts on purpose:
 *   - Collection (heritage apparel and goods): photo tiles in a mixed grid
 *   - Essentials (textbooks, tech, home, study, snacks): a dense list
 * Supports category filter, keyword search (?q=) and price sort
 * (0 = low to high, 1 = high to low, 2 = name).
 */
require 'config.php';

$side     = ($_GET['side'] ?? '') === 'essentials' ? 'essentials' : 'collection';
$category = trim($_GET['category'] ?? '');
$search   = trim($_GET['q'] ?? '');
$sort     = isset($_GET['sort']) && $_GET['sort'] !== '' ? (int)$_GET['sort'] : -1;

// A category or search decides the side automatically.
if ($category !== '') $side = isHeritage($category) ? 'collection' : 'essentials';

$cats = $side === 'collection' ? HERITAGE_CATS : ESSENTIAL_CATS;
if ($search !== '') {
    // Search looks across the whole store and shows both sides.
    $heritage   = Product::loadTable($pdo, $category, $search, $sort, HERITAGE_CATS);
    $essentials = Product::loadTable($pdo, $category, $search, $sort, ESSENTIAL_CATS);
} else {
    $products = Product::loadTable($pdo, $category, '', $sort, $cats);
}

/** Build a shop.php link that keeps the current filters but changes some. */
function shopLink(array $change) {
    $params = array_merge(['side' => $_GET['side'] ?? '', 'category' => $_GET['category'] ?? '', 'sort' => $_GET['sort'] ?? ''], $change);
    return 'shop.php?' . http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
}

$title  = $search !== '' ? 'Search: ' . $search : ($category ?: ($side === 'collection' ? 'The collection' : 'Essentials'));
$active = $side === 'essentials' && $search === '' ? 'essentials' : 'shop';
include 'includes/header.php';
?>

<section class="page-top gutter">
  <?php if ($search !== ''): ?>
    <h1 class="page-title">&ldquo;<?= e($search) ?>&rdquo;</h1>
    <p class="page-sub"><?= count($heritage) + count($essentials) ?> results across the store. <a class="text-link" href="shop.php">Clear search</a></p>
  <?php else: ?>
    <h1 class="page-title"><?= e($category ?: ($side === 'collection' ? 'The collection' : 'Essentials')) ?></h1>
    <p class="page-sub"><?= $side === 'collection'
        ? 'Heritage apparel and goods, made in small runs and restocked each season.'
        : 'The everyday stuff, priced fairly and always in stock.' ?></p>
  <?php endif; ?>
</section>

<?php if ($search === ''): ?>
<div class="filterbar gutter">
  <nav class="filters" aria-label="Filter by category">
    <a class="filter<?= $category === '' ? ' active' : '' ?>" href="<?= e(shopLink(['category' => '', 'side' => $side === 'essentials' ? 'essentials' : ''])) ?>">All</a>
    <?php foreach ($cats as $c): ?>
      <a class="filter<?= $category === $c ? ' active' : '' ?>" href="<?= e(shopLink(['category' => $c])) ?>"><?= e($c) ?></a>
    <?php endforeach; ?>
  </nav>
  <form class="sort-form" method="get" action="shop.php">
    <?php if ($side === 'essentials' && $category === ''): ?><input type="hidden" name="side" value="essentials"><?php endif; ?>
    <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
    <label for="sort">Sort</label>
    <select id="sort" name="sort" data-autosubmit>
      <option value="" <?= $sort === -1 ? 'selected' : '' ?>>Featured</option>
      <option value="0" <?= $sort === 0 ? 'selected' : '' ?>>Price, low to high</option>
      <option value="1" <?= $sort === 1 ? 'selected' : '' ?>>Price, high to low</option>
      <option value="2" <?= $sort === 2 ? 'selected' : '' ?>>Name, A to Z</option>
    </select>
    <noscript><button type="submit">Apply</button></noscript>
  </form>
</div>
<?php endif; ?>

<section class="shop-body gutter">
  <?php if ($search !== ''): ?>
    <?php if (!$heritage && !$essentials): ?>
      <div class="empty">
        <h2>Nothing by that name</h2>
        <p>Try one word, like &ldquo;hoodie&rdquo; or &ldquo;charger&rdquo;, or ask the store chat.</p>
        <a class="text-link" href="shop.php">Browse the collection</a>
      </div>
    <?php endif; ?>
    <?php if ($heritage): ?>
      <h2 class="block-title small">From the collection</h2>
      <div class="tile-grid is-even"><?php foreach ($heritage as $p) include 'includes/product-card.php'; ?></div>
    <?php endif; ?>
    <?php if ($essentials): ?>
      <h2 class="block-title small">Essentials</h2>
      <?php $items = $essentials; include 'includes/essentials-list.php'; ?>
    <?php endif; ?>
  <?php elseif (!$products): ?>
    <div class="empty"><h2>Empty shelf</h2><p>Nothing here right now. Check back after the next restock.</p><a class="text-link" href="shop.php">See everything</a></div>
  <?php elseif ($side === 'collection'): ?>
    <div class="tile-grid">
      <?php foreach ($products as $i => $p) { $tileClass = ($i % 7 === 0) ? 'tile-lg' : ''; include 'includes/product-card.php'; } ?>
    </div>
  <?php else: ?>
    <?php $items = $products; include 'includes/essentials-list.php'; ?>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
