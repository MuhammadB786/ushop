<?php
/**
 * admin.php
 * Staff area. Admins sign in (password checked with password_verify) and can:
 *   - see store stats (revenue, orders, low stock)
 *   - add, edit (name, category, price, stock, description) and delete products
 *   - view orders with their items
 *   - read contact messages
 * Demo login: admin / ushop2026
 */
require 'config.php';

$isAdmin = !empty($_SESSION['admin_id']);
$tab = $_GET['tab'] ?? 'products';
$categoriesList = ['Textbooks', 'Tech', 'Home', 'Study', 'Apparel', 'Snacks'];

// ----- Sign out --------------------------------------------------------------
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    flash('Signed out.');
    redirect('admin.php');
}

// ----- Sign in ---------------------------------------------------------------
$loginError = '';
if (!$isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    checkCsrf();
    $st = $pdo->prepare('SELECT admin_id, username, password_hash FROM admins WHERE username = ?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $admin = $st->fetch();
    if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
        session_regenerate_id(true);
        // Keep this browser's cart after the session ID changes.
        $pdo->prepare('UPDATE cart_items SET session_id = ? WHERE session_id = ?')->execute([session_id(), $_POST['old_sid'] ?? '']);
        $_SESSION['admin_id']   = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['username'];
        flash('Welcome back, ' . $admin['username'] . '.');
        redirect('admin.php');
    }
    $loginError = 'That username and password do not match. Check them and try again.';
}

// ----- Admin actions (add / update / delete product) -------------------------
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $cat    = in_array($_POST['category'] ?? '', $categoriesList, true) ? $_POST['category'] : 'Study';
    $price  = max(0, (float)($_POST['price'] ?? 0));
    $stock  = max(0, (int)($_POST['stock'] ?? 0));
    $desc   = trim($_POST['description'] ?? '');
    $image  = trim($_POST['image_file'] ?? '') ?: 'images/products/default.svg';

    if ($action === 'add') {
        if ($name === '') {
            flash('Give the product a name before adding it.', 'warn');
        } else {
            Product::createProduct($pdo, $name, $cat, $price, $stock, $image, $desc);
            flash('Added "' . $name . '".');
        }
    } elseif ($action === 'update') {
        $p = Product::getProduct($pdo, $_POST['pid'] ?? 0);
        if ($p) {
            $p->setName($name ?: $p->getProductName());
            $p->setPCat($cat);
            $p->setPPrice($price);
            $p->setStock($stock);
            $p->setDescription($desc);
            $p->setImage($image);
            $p->save($pdo);
            flash('Saved changes to "' . $p->getProductName() . '".');
        }
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM products WHERE product_id = ?')->execute([(int)$_POST['pid']]);
            flash('Product deleted.');
        } catch (PDOException $e) {
            // Products that appear in past orders are kept to preserve order history.
            flash('This product is in past orders, so it was kept. Set its stock to 0 to hide it from sale.', 'warn');
        }
    } elseif ($action === 'delete_message') {
        $pdo->prepare('DELETE FROM contact_messages WHERE message_id = ?')->execute([(int)$_POST['mid']]);
        flash('Message deleted.');
    }
    redirect('admin.php?tab=' . urlencode($_POST['tab'] ?? 'products'));
}

$title = 'Staff'; $active = '';
include 'includes/header.php';

// ----- Sign-in view ----------------------------------------------------------
if (!$isAdmin): ?>
  <section class="section">
    <div class="container-xl">
      <form class="panel login" method="post" action="admin.php">
        <?= csrfField() ?>
        <input type="hidden" name="old_sid" value="<?= e(session_id()) ?>">
        <h1 class="page-title">Staff sign in</h1>
        <p class="page-sub">Manage products, orders and messages.</p>
        <?php if ($loginError): ?><div class="flash flash-warn" role="alert"><?= e($loginError) ?></div><?php endif; ?>
        <div class="field"><label for="username">Username</label><input id="username" name="username" autocomplete="username" required></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn-primary-u btn-wide" name="login" value="1" type="submit">Sign in</button>
        <p class="login-hint">Demo account: admin / ushop2026</p>
      </form>
    </div>
  </section>
<?php include 'includes/footer.php'; exit; endif;

// ----- Dashboard data --------------------------------------------------------
$stats = $pdo->query('SELECT
    (SELECT COUNT(*) FROM checkout) AS orders,
    (SELECT COALESCE(SUM(total),0) FROM checkout) AS revenue,
    (SELECT COUNT(*) FROM products) AS products,
    (SELECT COUNT(*) FROM products WHERE stock <= 5) AS low,
    (SELECT COUNT(*) FROM contact_messages) AS messages')->fetch();
?>

<section class="page-head">
  <div class="container-xl admin-head">
    <div>
      <h1 class="page-title">Store dashboard</h1>
      <p class="page-sub">Signed in as <?= e($_SESSION['admin_name']) ?>. <a class="text-link" href="admin.php?logout=1">Sign out</a></p>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
    <dl class="stats">
      <div><dt>Revenue</dt><dd><?= money($stats['revenue']) ?></dd></div>
      <div><dt>Orders</dt><dd><?= (int)$stats['orders'] ?></dd></div>
      <div><dt>Products</dt><dd><?= (int)$stats['products'] ?></dd></div>
      <div><dt>Low or sold out</dt><dd><?= (int)$stats['low'] ?></dd></div>
    </dl>

    <nav class="chips admin-tabs" aria-label="Dashboard sections">
      <a class="chip<?= $tab === 'products' ? ' active' : '' ?>" href="admin.php?tab=products">Products</a>
      <a class="chip<?= $tab === 'orders' ? ' active' : '' ?>" href="admin.php?tab=orders">Orders <span><?= (int)$stats['orders'] ?></span></a>
      <a class="chip<?= $tab === 'messages' ? ' active' : '' ?>" href="admin.php?tab=messages">Messages <span><?= (int)$stats['messages'] ?></span></a>
    </nav>

<?php if ($tab === 'orders'):
    $orders = $pdo->query('SELECT * FROM checkout ORDER BY created_at DESC, checkout_id DESC')->fetchAll();
    $itemSt = $pdo->prepare('SELECT * FROM checkout_items WHERE checkout_id = ?'); ?>
    <?php if (!$orders): ?>
      <div class="empty"><h2>No orders yet</h2><p>Orders appear here as soon as a shopper checks out.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th scope="col">Order</th><th scope="col">Placed</th><th scope="col">Customer</th><th scope="col">Ships to</th><th scope="col">Items</th><th scope="col" class="text-end">Total</th></tr></thead>
          <tbody>
          <?php foreach ($orders as $o): $itemSt->execute([$o['checkout_id']]); ?>
            <tr>
              <td>#<?= str_pad($o['checkout_id'], 5, '0', STR_PAD_LEFT) ?></td>
              <td><?= e(date('M j, g:i A', strtotime($o['created_at']))) ?></td>
              <td><?= e($o['customer_name']) ?><br><small><?= e($o['email']) ?></small></td>
              <td><?= e($o['shipping_address']) ?></td>
              <td><?php foreach ($itemSt->fetchAll() as $it): ?><?= (int)$it['quantity'] ?> &times; <?= e($it['product_name']) ?><br><?php endforeach; ?></td>
              <td class="text-end"><?= money($o['total']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

<?php elseif ($tab === 'messages'):
    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC, message_id DESC')->fetchAll(); ?>
    <?php if (!$messages): ?>
      <div class="empty"><h2>No messages</h2><p>Messages sent from the contact page show up here.</p></div>
    <?php else: ?>
      <ul class="messages">
        <?php foreach ($messages as $m): ?>
          <li class="panel">
            <div class="msg-head">
              <strong><?= e($m['name']) ?></strong> <span><?= e($m['email']) ?></span>
              <span class="badge-u"><?= e($m['topic']) ?></span>
              <time><?= e(date('M j, g:i A', strtotime($m['created_at']))) ?></time>
            </div>
            <p><?= nl2br(e($m['message'])) ?></p>
            <form method="post" action="admin.php"><?= csrfField() ?>
              <input type="hidden" name="action" value="delete_message"><input type="hidden" name="tab" value="messages">
              <input type="hidden" name="mid" value="<?= (int)$m['message_id'] ?>">
              <button class="text-link btn-reset" type="submit">Delete message</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

<?php else:
    $products = Product::loadTable($pdo, '', '', 2); ?>
    <details class="panel add-product">
      <summary>Add a product</summary>
      <form method="post" action="admin.php" class="row g-3">
        <?= csrfField() ?><input type="hidden" name="action" value="add">
        <div class="col-md-6 field"><label for="n-name">Name</label><input id="n-name" name="name" required></div>
        <div class="col-md-2 field"><label for="n-cat">Category</label>
          <select id="n-cat" name="category"><?php foreach ($categoriesList as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2 field"><label for="n-price">Price</label><input id="n-price" name="price" type="number" step="0.01" min="0" required></div>
        <div class="col-md-2 field"><label for="n-stock">Stock</label><input id="n-stock" name="stock" type="number" min="0" value="10"></div>
        <div class="col-md-8 field"><label for="n-desc">Description</label><input id="n-desc" name="description"></div>
        <div class="col-md-4 field"><label for="n-img">Image path</label><input id="n-img" name="image_file" placeholder="images/products/default.svg"></div>
        <div class="col-12"><button class="btn-primary-u" type="submit">Add product</button></div>
      </form>
    </details>

    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): $fid = 'f' . $p->getPID(); ?>
          <tr>
            <td>
              <form id="<?= $fid ?>" method="post" action="admin.php"><?= csrfField() ?>
                <input type="hidden" name="action" value="update"><input type="hidden" name="pid" value="<?= $p->getPID() ?>">
                <input type="hidden" name="description" value="<?= e($p->getDescription()) ?>">
                <input type="hidden" name="image_file" value="<?= e($p->getImage()) ?>">
              </form>
              <label class="visually-hidden" for="<?= $fid ?>n">Name</label>
              <input id="<?= $fid ?>n" form="<?= $fid ?>" name="name" value="<?= e($p->getProductName()) ?>" class="cell-input cell-wide">
            </td>
            <td>
              <label class="visually-hidden" for="<?= $fid ?>c">Category</label>
              <select id="<?= $fid ?>c" form="<?= $fid ?>" name="category" class="cell-input">
                <?php foreach ($categoriesList as $c): ?><option <?= $c === $p->getProductCat() ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?>
              </select>
            </td>
            <td><label class="visually-hidden" for="<?= $fid ?>p">Price</label>
              <input id="<?= $fid ?>p" form="<?= $fid ?>" name="price" type="number" step="0.01" min="0" value="<?= number_format($p->getPrice(), 2, '.', '') ?>" class="cell-input cell-num"></td>
            <td><label class="visually-hidden" for="<?= $fid ?>s">Stock</label>
              <input id="<?= $fid ?>s" form="<?= $fid ?>" name="stock" type="number" min="0" value="<?= $p->getStock() ?>" class="cell-input cell-num<?= $p->getStock() <= 5 ? ' is-low' : '' ?>"></td>
            <td class="cell-actions">
              <button form="<?= $fid ?>" class="btn-small" type="submit">Save</button>
              <form method="post" action="admin.php" data-confirm="Delete <?= e($p->getProductName()) ?>?"><?= csrfField() ?>
                <input type="hidden" name="action" value="delete"><input type="hidden" name="pid" value="<?= $p->getPID() ?>">
                <button class="btn-small btn-danger-u" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
