<?php
/**
 * userCart.php
 * The shopper's cart. Items live in the cart_items table keyed by the PHP
 * session ID, so the cart survives leaving and returning to the site.
 * POST actions: add, update (change quantity), remove, clear.
 * Requests sent by JavaScript (fetch) get a JSON reply instead of a redirect.
 */
require 'config.php';

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch' || !empty($_POST['ajax']);

/** Return the cart lines (joined with products) and the cart total. */
function getCart(PDO $pdo) {
    $st = $pdo->prepare('SELECT c.product_id, c.quantity, p.name, p.category, p.price, p.stock, p.image_file
                         FROM cart_items c JOIN products p ON p.product_id = c.product_id
                         WHERE c.session_id = ? ORDER BY p.name');
    $st->execute([sid()]);
    $lines = $st->fetchAll();
    $total = 0;
    foreach ($lines as &$l) {
        $l['line_total'] = $l['price'] * $l['quantity'];
        $total += $l['line_total'];
    }
    return [$lines, $total];
}

/** Remove one product from this session's cart. */
function removeProduct(PDO $pdo, $pid) {
    $pdo->prepare('DELETE FROM cart_items WHERE session_id = ? AND product_id = ?')->execute([sid(), (int)$pid]);
}

/** Set a product's quantity (0 removes it); capped at available stock. */
function updateQuantity(PDO $pdo, $pid, $qty) {
    $p = Product::getProduct($pdo, $pid);
    $qty = (int)$qty;
    if (!$p || $qty <= 0) { removeProduct($pdo, $pid); return 0; }
    $qty = min($qty, $p->getStock());
    if ($qty <= 0) { removeProduct($pdo, $pid); return 0; }
    $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE session_id = ? AND product_id = ?')->execute([$qty, sid(), (int)$pid]);
    return $qty;
}

// ----- Handle cart actions ------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $pid    = (int)($_POST['pid'] ?? 0);
    $msg    = '';

    if ($action === 'add') {
        $p = Product::getProduct($pdo, $pid);
        if ($p && $p->inStock()) {
            $p->addToCart($pdo, sid(), $_POST['qty'] ?? 1);
            $msg = $p->getProductName() . ' added to your cart.';
        } else {
            $msg = 'That item is sold out.';
        }
    } elseif ($action === 'update') {
        updateQuantity($pdo, $pid, $_POST['qty'] ?? 1);
        $msg = 'Cart updated.';
    } elseif ($action === 'remove') {
        removeProduct($pdo, $pid);
        $msg = 'Item removed.';
    } elseif ($action === 'clear') {
        $pdo->prepare('DELETE FROM cart_items WHERE session_id = ?')->execute([sid()]);
        $msg = 'Your cart is empty.';
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'message' => $msg, 'count' => cartCount($pdo)]);
        exit;
    }
    flash($msg);
    redirect($action === 'add' && !empty($_POST['back']) ? $_POST['back'] : 'userCart.php');
}

[$lines, $total] = getCart($pdo);
$freeDelivery = 35;
$title  = 'Your cart';
$active = 'cart';
include 'includes/header.php';
?>

<section class="page-head">
  <div class="container-xl">
    <h1 class="page-title">Your cart</h1>
    <p class="page-sub"><?= $lines ? count($lines) . ' item' . (count($lines) === 1 ? '' : 's') . ' saved to this browser.' : 'Nothing here yet.' ?></p>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
  <?php if (!$lines): ?>
    <div class="empty">
      <h2>Your cart is empty</h2>
      <p>Add something from the shop and it will wait here, even if you close the tab.</p>
      <a class="btn-primary-u" href="shop.php">Go to the shop</a>
    </div>
  <?php else: ?>
    <div class="row g-5">
      <div class="col-lg-8">
        <ul class="cart-lines">
          <?php foreach ($lines as $l): ?>
            <li class="cart-line">
              <a class="cart-thumb" href="productPage.php?pid=<?= $l['product_id'] ?>" style="--cat: <?= categoryColor($l['category']) ?>">
                <img src="<?= e($l['image_file']) ?>" alt="" width="120" height="120">
              </a>
              <div class="cart-info">
                <p class="pcard-cat"><?= e($l['category']) ?></p>
                <h2 class="cart-name"><a href="productPage.php?pid=<?= $l['product_id'] ?>"><?= e($l['name']) ?></a></h2>
                <p class="cart-unit"><?= money($l['price']) ?> each</p>
              </div>
              <form class="cart-qty" method="post" action="userCart.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="pid" value="<?= $l['product_id'] ?>">
                <label class="visually-hidden" for="q<?= $l['product_id'] ?>">Quantity for <?= e($l['name']) ?></label>
                <input id="q<?= $l['product_id'] ?>" name="qty" type="number" min="0" max="<?= (int)$l['stock'] ?>" value="<?= (int)$l['quantity'] ?>" data-autosubmit>
                <noscript><button type="submit">Update</button></noscript>
              </form>
              <p class="cart-line-total"><?= money($l['line_total']) ?></p>
              <form method="post" action="userCart.php" class="cart-remove">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="pid" value="<?= $l['product_id'] ?>">
                <button type="submit" aria-label="Remove <?= e($l['name']) ?>">Remove</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
        <form method="post" action="userCart.php" class="mt-3">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="clear">
          <button class="text-link btn-reset" type="submit">Empty cart</button>
        </form>
      </div>

      <div class="col-lg-4">
        <aside class="summary">
          <h2 class="summary-title">Order summary</h2>
          <dl>
            <div><dt>Subtotal</dt><dd><?= money($total) ?></dd></div>
            <div><dt>Pickup in store</dt><dd>Free</dd></div>
            <div class="summary-total"><dt>Total</dt><dd><?= money($total) ?></dd></div>
          </dl>
          <?php if ($total < $freeDelivery): ?>
            <p class="summary-note">Add <?= money($freeDelivery - $total) ?> more for free delivery.</p>
          <?php else: ?>
            <p class="summary-note">Your order qualifies for free delivery.</p>
          <?php endif; ?>
          <a class="btn-primary-u btn-wide" href="checkout.php">Go to checkout</a>
          <a class="btn-ghost-u btn-wide" href="shop.php">Keep shopping</a>
        </aside>
      </div>
    </div>
  <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
