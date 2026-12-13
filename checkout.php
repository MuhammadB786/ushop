<?php
/**
 * checkout.php
 * Checkout page: shipping details form, order review, and the checkout()
 * transaction that saves the order, its items, updates stock and clears
 * this session's cart. After success it shows the order confirmation.
 * Demo store: no payment is taken.
 */
require 'config.php';

const DELIVERY_FEE  = 4.99;  // delivery under the free threshold
const FREE_DELIVERY = 35.00;

/** Return this session's cart lines and subtotal. */
function getCart(PDO $pdo) {
    $st = $pdo->prepare('SELECT c.product_id, c.quantity, p.name, p.category, p.price, p.stock, p.image_file
                         FROM cart_items c JOIN products p ON p.product_id = c.product_id
                         WHERE c.session_id = ? ORDER BY p.name');
    $st->execute([sid()]);
    $lines = $st->fetchAll();
    $subtotal = 0;
    foreach ($lines as $l) $subtotal += $l['price'] * $l['quantity'];
    return [$lines, $subtotal];
}

/** Delivery fee for a method and subtotal. */
function deliveryFee($method, $subtotal) {
    return ($method === 'delivery' && $subtotal < FREE_DELIVERY) ? DELIVERY_FEE : 0.0;
}

/**
 * Place the order in one database transaction.
 * Returns the new checkout_id, or throws RuntimeException with a message
 * the shopper can act on (for example when stock ran out).
 */
function checkout(PDO $pdo, array $customer) {
    $pdo->beginTransaction();
    try {
        // Lock the products in this cart so stock cannot change underneath us.
        $st = $pdo->prepare('SELECT c.product_id, c.quantity, p.name, p.price, p.stock
                             FROM cart_items c JOIN products p ON p.product_id = c.product_id
                             WHERE c.session_id = ? FOR UPDATE');
        $st->execute([sid()]);
        $lines = $st->fetchAll();
        if (!$lines) throw new RuntimeException('Your cart is empty.');

        $subtotal = 0;
        foreach ($lines as $l) {
            if ($l['quantity'] > $l['stock']) {
                throw new RuntimeException('Only ' . $l['stock'] . ' of "' . $l['name'] . '" left. Update your cart and try again.');
            }
            $subtotal += $l['price'] * $l['quantity'];
        }
        $total = round($subtotal + deliveryFee($customer['method'], $subtotal), 2);

        $pdo->prepare('INSERT INTO checkout (session_id, customer_name, email, shipping_address, total) VALUES (?, ?, ?, ?, ?)')
            ->execute([sid(), $customer['name'], $customer['email'], $customer['address'], $total]);
        $orderId = (int)$pdo->lastInsertId();

        $item  = $pdo->prepare('INSERT INTO checkout_items (checkout_id, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, ?)');
        $stock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ?');
        foreach ($lines as $l) {
            $item->execute([$orderId, $l['product_id'], $l['name'], $l['quantity'], $l['price']]);
            $stock->execute([$l['quantity'], $l['product_id']]);
        }

        $pdo->prepare('DELETE FROM cart_items WHERE session_id = ?')->execute([sid()]);
        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ----- Confirmation view (?order=ID, only for the session that placed it) ----
if (isset($_GET['order'])) {
    $st = $pdo->prepare('SELECT * FROM checkout WHERE checkout_id = ? AND session_id = ?');
    $st->execute([(int)$_GET['order'], sid()]);
    $order = $st->fetch();
    if ($order) {
        $st = $pdo->prepare('SELECT * FROM checkout_items WHERE checkout_id = ?');
        $st->execute([$order['checkout_id']]);
        $items = $st->fetchAll();
        $title = 'Order confirmed'; $active = 'cart';
        include 'includes/header.php'; ?>
        <section class="ticket-wrap gutter">
          <div class="ticket-copy">
            <h1>Got it, <?= e(strtok($order['customer_name'], ' ')) ?>.</h1>
            <p>Your order is on the packing table. We sent the details to <?= e($order['email']) ?>.
              <?= str_starts_with($order['shipping_address'], 'Pickup') ? 'Bring this ticket number to the store at ' . e(STORE_ROOM) . '.' : 'It will reach you in two business days.' ?></p>
            <a class="text-link" href="shop.php">Keep shopping</a>
          </div>
          <!-- The receipt, styled as a ticket stub -->
          <article class="ticket" aria-label="Order receipt">
            <div class="ticket-top">
              <div>
                <p class="ticket-label">ORDER NO.</p>
                <p class="ticket-num">#<?= str_pad($order['checkout_id'], 5, '0', STR_PAD_LEFT) ?></p>
                <p class="ticket-label"><?= e(strtoupper(date('D M j Y, g:i A', strtotime($order['created_at'])))) ?></p>
              </div>
              <p class="ticket-stamp" aria-hidden="true">Packed<br>by hand</p>
            </div>
            <table class="ticket-table">
              <thead><tr><th scope="col">ITEM</th><th scope="col">QTY</th><th scope="col" class="text-end">AMOUNT</th></tr></thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                  <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td class="text-end"><?= money($it['unit_price'] * $it['quantity']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot><tr><th scope="row" colspan="2">TOTAL (DEMO, NOT CHARGED)</th><td class="text-end"><?= money($order['total']) ?></td></tr></tfoot>
            </table>
            <p class="ticket-ship"><?= e(strtoupper($order['shipping_address'])) ?></p>
            <div class="ticket-bar" aria-hidden="true"></div>
          </article>
        </section>
        <?php include 'includes/footer.php';
        exit;
    }
}

// ----- Place order ---------------------------------------------------------
[$lines, $subtotal] = getCart($pdo);
$errors = [];
$form = ['name' => '', 'email' => '', 'method' => 'pickup', 'hall' => '', 'room' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? $v);

    if (mb_strlen($form['name']) < 2)                         $errors['name']  = 'Enter your full name.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))    $errors['email'] = 'Enter an email like name@example.com.';
    if (!in_array($form['method'], ['pickup', 'delivery'], true)) $form['method'] = 'pickup';
    if ($form['method'] === 'delivery') {
        if ($form['hall'] === '') $errors['hall'] = 'Enter your street address.';
        if ($form['room'] === '') $errors['room'] = 'Enter your city and ZIP code.';
    }

    if (!$errors) {
        $address = $form['method'] === 'pickup'
            ? 'Pickup: ' . STORE_ROOM
            : 'Delivery: ' . $form['hall'] . ', ' . $form['room'];
        try {
            $orderId = checkout($pdo, ['name' => $form['name'], 'email' => $form['email'], 'address' => $address, 'method' => $form['method']]);
            redirect('checkout.php?order=' . $orderId);
        } catch (RuntimeException $e) {
            $errors['form'] = $e->getMessage();
        }
    }
}

if (!$lines) { flash('Your cart is empty. Add something before checking out.', 'warn'); redirect('userCart.php'); }

$fee   = deliveryFee($form['method'], $subtotal);
$title = 'Checkout'; $active = 'cart';
include 'includes/header.php';
?>

<section class="page-head">
  <div class="container-xl">
    <h1 class="page-title">Checkout</h1>
    <p class="page-sub">Demo store: placing an order saves it, but no card is charged.</p>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
    <div class="row g-5">
      <div class="col-lg-7">
        <?php if (!empty($errors['form'])): ?><div class="flash flash-warn" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
        <form class="checkout-form" method="post" action="checkout.php" novalidate data-checkout
              data-subtotal="<?= $subtotal ?>" data-fee="<?= DELIVERY_FEE ?>" data-free="<?= FREE_DELIVERY ?>">
          <?= csrfField() ?>
          <fieldset>
            <legend>Your details</legend>
            <div class="field">
              <label for="name">Full name</label>
              <input id="name" name="name" autocomplete="name" value="<?= e($form['name']) ?>" required <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="nameErr"' : '' ?>>
              <?php if (isset($errors['name'])): ?><p class="field-error" id="nameErr"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" autocomplete="email" value="<?= e($form['email']) ?>" required <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="emailErr"' : '' ?>>
              <?php if (isset($errors['email'])): ?><p class="field-error" id="emailErr"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
          </fieldset>

          <fieldset>
            <legend>How do you want it?</legend>
            <div class="method">
              <label class="method-opt">
                <input type="radio" name="method" value="pickup" <?= $form['method'] === 'pickup' ? 'checked' : '' ?>>
                <span><strong>Pick up in store</strong><small>Free, usually ready the same day</small></span>
              </label>
              <label class="method-opt">
                <input type="radio" name="method" value="delivery" <?= $form['method'] === 'delivery' ? 'checked' : '' ?>>
                <span><strong>Deliver to my address</strong><small><?= $subtotal >= FREE_DELIVERY ? 'Free for this order' : money(DELIVERY_FEE) . ', free over ' . money(FREE_DELIVERY) ?>, 2 days</small></span>
              </label>
            </div>
            <div class="delivery-fields" data-delivery-fields <?= $form['method'] === 'delivery' ? '' : 'hidden' ?>>
              <div class="field">
                <label for="hall">Street address</label>
                <input id="hall" name="hall" value="<?= e($form['hall']) ?>" maxlength="120" autocomplete="street-address">
                <?php if (isset($errors['hall'])): ?><p class="field-error"><?= e($errors['hall']) ?></p><?php endif; ?>
              </div>
              <div class="field">
                <label for="room">City and ZIP</label>
                <input id="room" name="room" value="<?= e($form['room']) ?>" maxlength="60">
                <?php if (isset($errors['room'])): ?><p class="field-error"><?= e($errors['room']) ?></p><?php endif; ?>
              </div>
            </div>
          </fieldset>

          <button class="btn-primary-u btn-wide" type="submit">Place order</button>
        </form>
      </div>

      <div class="col-lg-5">
        <aside class="summary">
          <h2 class="summary-title">In your cart</h2>
          <ul class="summary-lines">
            <?php foreach ($lines as $l): ?>
              <li><span><?= e($l['name']) ?> <small>&times; <?= (int)$l['quantity'] ?></small></span><span><?= money($l['price'] * $l['quantity']) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <dl>
            <div><dt>Subtotal</dt><dd><?= money($subtotal) ?></dd></div>
            <div><dt>Delivery</dt><dd data-fee-out><?= $fee ? money($fee) : 'Free' ?></dd></div>
            <div class="summary-total"><dt>Total</dt><dd data-total-out><?= money($subtotal + $fee) ?></dd></div>
          </dl>
          <a class="text-link" href="userCart.php">Edit cart</a>
        </aside>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
