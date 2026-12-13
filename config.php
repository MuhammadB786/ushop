<?php
/**
 * config.php
 * Shared setup included by every page:
 *   - starts the PHP session (the session ID identifies the shopper's cart)
 *   - opens the PDO connection to the `ushop` MySQL database
 *   - defines small helper functions used by the views
 *
 * Database settings default to the XAMPP account created in sql/ushop.sql.
 * They can be overridden with environment variables (used for hosting).
 */

// On serverless hosting (Vercel) each request may run on a different machine,
// so sessions are stored in MySQL when DB_SESSIONS is set. XAMPP uses normal file sessions.
$useDbSessions = (bool)getenv('DB_SESSIONS');

date_default_timezone_set('America/New_York');

// ----- Database connection (PDO) ---------------------------------------
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'ushop';
$dbUser = getenv('DB_USER') ?: 'ushop_user';
$dbPass = getenv('DB_PASS') ?: 'ushop_pass';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
];
// Hosted MySQL services usually require TLS; turn it on when DB_SSL is set.
if (getenv('DB_SSL')) {
    $ca = getenv('DB_SSL_CA');
    foreach ([$ca, '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem'] as $path) {
        if ($path && is_readable($path)) { $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $path; break; }
    }
}

try {
    $pdo = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, $pdoOptions);
    // Store times are Eastern; hosted databases run on UTC, so match the DB session to PHP.
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $e) {
    http_response_code(500);
    die('<p style="font-family:sans-serif;padding:2rem">The store could not connect to the database. '
      . 'Start MySQL in XAMPP and import <code>sql/ushop.sql</code>, then reload this page.</p>');
}

// ----- Sessions -------------------------------------------------------------
if ($useDbSessions) {
    /** Stores PHP session data in the `sessions` table (used only for hosting). */
    class DbSessionHandler implements SessionHandlerInterface {
        public function __construct(private PDO $pdo) {}
        public function open($path, $name): bool { return true; }
        public function close(): bool { return true; }
        public function read($id): string|false {
            $st = $this->pdo->prepare('SELECT data FROM sessions WHERE id = ?');
            $st->execute([$id]);
            return (string)($st->fetchColumn() ?: '');
        }
        public function write($id, $data): bool {
            $st = $this->pdo->prepare('REPLACE INTO sessions (id, data, updated_at) VALUES (?, ?, NOW())');
            return $st->execute([$id, $data]);
        }
        public function destroy($id): bool {
            return $this->pdo->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
        }
        public function gc($max): int|false {
            $st = $this->pdo->prepare('DELETE FROM sessions WHERE updated_at < (NOW() - INTERVAL ? SECOND)');
            $st->execute([$max]);
            return $st->rowCount();
        }
    }
    session_set_save_handler(new DbSessionHandler($pdo), true);
}
session_start();

require_once __DIR__ . '/product.php';

// ----- Store identity (change these to rebrand the whole site) ---------
const STORE_NAME = 'uShop';
const STORE_ROOM = '214 Market Street';

// Heritage goods lead the store; Essentials are the everyday basics.
const HERITAGE_CATS  = ['Apparel', 'Headwear', 'Gifts', 'Prints'];
const ESSENTIAL_CATS = ['Textbooks', 'Tech', 'Home', 'Study', 'Snacks'];

// ----- Helpers -----------------------------------------------------------

/** Store SKU shown in mono type, e.g. HU-APP-0001 */
function sku($pid, $category) {
    return 'HU-' . strtoupper(substr($category, 0, 3)) . '-' . str_pad((int)$pid, 4, '0', STR_PAD_LEFT);
}

/** All photos for a product: the main image plus name-2.jpg, name-3.jpg ... if they exist. */
function productImages($mainImage) {
    $images = [$mainImage];
    $info = pathinfo($mainImage);
    for ($i = 2; $i <= 6; $i++) {
        $extra = $info['dirname'] . '/' . $info['filename'] . '-' . $i . '.' . ($info['extension'] ?? 'jpg');
        if (is_file(__DIR__ . '/' . $extra)) $images[] = $extra;
    }
    return $images;
}

/** True when a category belongs to the Heritage side of the store. */
function isHeritage($category) {
    return in_array($category, HERITAGE_CATS, true);
}

/** Escape text for safe HTML output. */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Format a number as US dollars, e.g. 12.5 -> $12.50 */
function money($amount) {
    return '$' . number_format((float)$amount, 2);
}

/** The current shopper's session ID (the key for cart_items). */
function sid() {
    return session_id();
}

/** Total number of units in this session's cart (shown in the header badge). */
function cartCount(PDO $pdo) {
    $st = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE session_id = ?');
    $st->execute([sid()]);
    return (int)$st->fetchColumn();
}

/** Create (once per session) and return a CSRF token for forms. */
function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** Hidden input that carries the CSRF token. */
function csrfField() {
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/** Stop the request if a POSTed form does not carry the right token. */
function checkCsrf() {
    if (!hash_equals(csrfToken(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Your session expired. Go back, reload the page and try again.');
    }
}

/** Store a one-time message to show on the next page. */
function flash($text, $type = 'ok') {
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

/** Return and clear the one-time message. */
function takeFlash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Redirect to a relative URL and stop. */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/** The background color used for each category's product art and chips. */
function categoryColor($category) {
    $colors = [
        'Textbooks' => '#2E4A3F', // bottle green
        'Tech'      => '#2B3A55', // midnight navy
        'Home'      => '#6B1E23', // oxblood
        'Study'     => '#7A5A2B', // saddle tan
        'Apparel'   => '#4A2A3A', // plum
        'Snacks'    => '#7B3B22', // rust
    ];
    return $colors[$category] ?? '#3B3F4A';
}
