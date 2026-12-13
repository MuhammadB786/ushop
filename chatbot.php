<?php
/**
 * chatbot.php
 * Back end for the FAQ chatbot (js/chatbot.js posts ?q=... here).
 * Answers from three sources, in order:
 *   1. order lookups ("order 12") for orders placed in this browser session
 *   2. store FAQ keywords (shipping, returns, hours, payment, ...)
 *   3. a product search in the database ("do you have chargers?")
 * Returns JSON: { reply: string, products: [{name, price, url}] }
 */
require 'config.php';
header('Content-Type: application/json');

$q = mb_strtolower(trim($_POST['q'] ?? $_GET['q'] ?? ''));
$q = mb_substr($q, 0, 200);

/** Send the reply and stop. */
function reply($text, $products = []) {
    echo json_encode(['reply' => $text, 'products' => $products]);
    exit;
}

if ($q === '') reply('Ask me anything about the store: shipping, returns, pickup hours, or a product you need.');

// 1. Order lookup -------------------------------------------------------------
if (preg_match('/order\s*#?\s*(\d+)/', $q, $m)) {
    $st = $pdo->prepare('SELECT checkout_id, total, shipping_address, created_at FROM checkout WHERE checkout_id = ? AND session_id = ?');
    $st->execute([(int)$m[1], sid()]);
    if ($o = $st->fetch()) {
        $when = date('M j \a\t g:i A', strtotime($o['created_at']));
        $where = str_starts_with($o['shipping_address'], 'Pickup') ? 'It will be ready for pickup at the store, ' . STORE_ROOM . '.' : 'It is on its way to ' . substr($o['shipping_address'], 10) . '.';
        reply('Order #' . str_pad($o['checkout_id'], 5, '0', STR_PAD_LEFT) . ' was placed ' . $when . ' for ' . money($o['total']) . '. ' . $where);
    }
    reply('I can only see orders placed from this browser. Check the number in your confirmation, or use the contact page and we will look it up.');
}

// 2. FAQ keywords ("word*" = prefix match) ---------------------------------------
$faq = [
    [['hello', 'hi', 'hey', 'good morning', 'good evening'], 'Hi! I can help with shipping, returns, pickup hours, payment, or finding a product.'],
    [['ship*', 'deliver*', 'arriv*', 'how long'], 'Delivery takes two business days and is free on orders over $35 (otherwise $4.99). Pickup at the store is free and usually ready the same day.'],
    [['return*', 'refund*', 'exchange*'], 'Return unopened items within 30 days with your order number for a full refund. Bring them to the store at 214 Market Street.'],
    [['rent', 'rental*', 'renting'], 'Textbook rentals are due back within four months. Drop them at the store or use the prepaid mailer.'],
    [['hour*', 'open', 'close*', 'pickup', 'pick up', 'where are you', 'location'], 'Pickup is at the store, 214 Market Street: Monday to Friday 9 AM to 7 PM, Saturday 11 AM to 4 PM, closed Sunday.'],
    [['pay', 'paying', 'payment*', 'credit card', 'cash', 'charged'], 'This is a demo store for a class project: checkout saves your order but does not charge a card.'],
    [['contact*', 'email', 'phone', 'human', 'person', 'help'], 'Send a message from the Contact page and a staff member replies within one business day. You can also email store@ushop.example.'],
    [['discount*', 'coupon*', 'sale', 'promo*'], 'There are no coupon codes right now, but delivery is free on any order over $35.'],
    [['categor*', 'what do you sell', 'what do you have'], 'We carry Textbooks, Tech, Home goods, Study supplies, Apparel and Snacks. Try asking for something specific, like "headphones".'],
    [['thank*'], 'Happy to help. Have a good one.'],
];
foreach ($faq as [$keys, $answer]) {
    foreach ($keys as $k) {
        // "word*" matches any word starting with "word"; otherwise the whole word or phrase must match
        $pattern = str_ends_with($k, '*') ? '/\\b' . preg_quote(rtrim($k, '*'), '/') . '/' : '/\\b' . preg_quote($k, '/') . '\\b/';
        if (preg_match($pattern, $q)) reply($answer);
    }
}

// 3. Product search -------------------------------------------------------------
$stop = ['do', 'you', 'have', 'any', 'a', 'an', 'the', 'i', 'need', 'want', 'looking', 'for', 'sell', 'is', 'are', 'there',
         'some', 'can', 'get', 'buy', 'price', 'of', 'how', 'much', 'cost', 'does', 'what', 'me', 'my', 'in', 'stock', 'please'];
$words = array_filter(preg_split('/[^a-z0-9]+/', $q), fn($w) => strlen($w) > 2 && !in_array($w, $stop, true));
$found = [];
foreach ($words as $w) {
    $stem = rtrim($w, 's');  // "chargers" -> "charger"
    $st = $pdo->prepare('SELECT product_id, name, price, stock FROM products WHERE name LIKE ? OR category LIKE ? OR description LIKE ? ORDER BY stock = 0, featured DESC LIMIT 3');
    $like = '%' . $stem . '%';
    $st->execute([$like, $like, $like]);
    foreach ($st->fetchAll() as $r) $found[$r['product_id']] = $r;
    if (count($found) >= 3) break;
}
if ($found) {
    $products = array_map(fn($r) => [
        'name'  => $r['name'],
        'price' => money($r['price']) . ($r['stock'] > 0 ? '' : ' (sold out)'),
        'url'   => 'productPage.php?pid=' . $r['product_id'],
    ], array_slice(array_values($found), 0, 3));
    reply('Here is what I found:', $products);
}

reply('I am not sure about that one. I can answer questions about shipping, returns, pickup hours and payment, or find a product if you name it.');
