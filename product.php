<?php
/**
 * product.php
 * The Product class: loads a product's attributes from the database and
 * provides the shop's catalogue and cart operations (model layer).
 */

class Product
{
    private $pid;
    private $name;
    private $category;
    private $price;
    private $stock;
    private $imageFile;
    private $description;
    private $badge;

    /** Build a Product from a database row (associative array). */
    public function __construct(array $row = [])
    {
        $this->pid         = (int)($row['product_id'] ?? 0);
        $this->name        = $row['name'] ?? '';
        $this->category    = $row['category'] ?? '';
        $this->price       = (float)($row['price'] ?? 0);
        $this->stock       = (int)($row['stock'] ?? 0);
        $this->imageFile   = $row['image_file'] ?? '';
        $this->description = $row['description'] ?? '';
        $this->badge       = $row['badge'] ?? null;
    }

    // ----- Database operations -------------------------------------------

    /** Insert a new product and return its new product ID. */
    public static function createProduct(PDO $pdo, $name, $category, $price, $stock, $file, $description = '')
    {
        $st = $pdo->prepare('INSERT INTO products (name, category, price, stock, image_file, description)
                             VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$name, $category, $price, $stock, $file, $description]);
        return (int)$pdo->lastInsertId();
    }

    /** Return one product by ID, or null when it does not exist. */
    public static function getProduct(PDO $pdo, $pid)
    {
        $st = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
        $st->execute([(int)$pid]);
        $row = $st->fetch();
        return $row ? new Product($row) : null;
    }

    /**
     * Load the product table for the shop page.
     * $category: '' for all categories; $search: text to match in name/description.
     * $sort: 0 = price low to high, 1 = price high to low, anything else = featured first.
     */
    public static function loadTable(PDO $pdo, $category = '', $search = '', $sort = -1, array $inCategories = [])
    {
        $sql = 'SELECT * FROM products WHERE 1=1';
        $params = [];
        if ($inCategories) {
            $sql .= ' AND category IN (' . implode(',', array_fill(0, count($inCategories), '?')) . ')';
            array_push($params, ...$inCategories);
        }
        if ($category !== '') {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        if ($search !== '') {
            $sql .= ' AND (name LIKE ? OR description LIKE ? OR category LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $st = $pdo->prepare($sql . ' ' . self::sort($sort));
        $st->execute($params);
        return array_map(fn($r) => new Product($r), $st->fetchAll());
    }

    /** Return the ORDER BY clause for a sort option (0 = low-high, 1 = high-low). */
    public static function sort($option)
    {
        switch ((int)$option) {
            case 0:  return 'ORDER BY price ASC, name';
            case 1:  return 'ORDER BY price DESC, name';
            case 2:  return 'ORDER BY name ASC';
            default: return 'ORDER BY featured DESC, (stock = 0), product_id';
        }
    }

    /** Return the list of categories with how many products each has. */
    public static function categories(PDO $pdo)
    {
        return $pdo->query('SELECT category, COUNT(*) AS n FROM products GROUP BY category ORDER BY category')->fetchAll();
    }

    /** Return the featured products shown on the home page. */
    public static function featured(PDO $pdo, $limit = 8)
    {
        $st = $pdo->prepare('SELECT * FROM products WHERE featured = 1 AND stock > 0 ORDER BY product_id LIMIT ' . (int)$limit);
        $st->execute();
        return array_map(fn($r) => new Product($r), $st->fetchAll());
    }

    /** Return other products from the same category. */
    public function related(PDO $pdo, $limit = 4)
    {
        $st = $pdo->prepare('SELECT * FROM products WHERE category = ? AND product_id <> ? ORDER BY featured DESC, product_id LIMIT ' . (int)$limit);
        $st->execute([$this->category, $this->pid]);
        return array_map(fn($r) => new Product($r), $st->fetchAll());
    }

    /**
     * Add this product to a session's cart. Adding it again raises the quantity.
     * The quantity is capped at the available stock. Returns the new quantity.
     */
    public function addToCart(PDO $pdo, $sessionId, $qty = 1)
    {
        $qty = max(1, (int)$qty);
        $st = $pdo->prepare('SELECT quantity FROM cart_items WHERE session_id = ? AND product_id = ?');
        $st->execute([$sessionId, $this->pid]);
        $current = (int)$st->fetchColumn();
        $newQty = min($this->stock, $current + $qty);
        if ($newQty <= 0) return 0;
        $st = $pdo->prepare('INSERT INTO cart_items (session_id, product_id, quantity) VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
        $st->execute([$sessionId, $this->pid, $newQty]);
        return $newQty;
    }

    /** Update this product's details (used by the admin page). */
    public function save(PDO $pdo)
    {
        $st = $pdo->prepare('UPDATE products SET name=?, category=?, price=?, stock=?, image_file=?, description=? WHERE product_id=?');
        $st->execute([$this->name, $this->category, $this->price, $this->stock, $this->imageFile, $this->description, $this->pid]);
    }

    // ----- Getters and setters ------------------------------------------

    public function getPID()          { return $this->pid; }
    public function getProductName()  { return $this->name; }
    public function getProductCat()   { return $this->category; }
    public function getPrice()        { return $this->price; }
    public function getStock()        { return $this->stock; }
    public function getImage()        { return $this->imageFile; }
    public function getDescription()  { return $this->description; }
    public function inStock()         { return $this->stock > 0; }
    public function getBadge()        { return $this->badge; }
    public function getSku()          { return sku($this->pid, $this->category); }
    /** Main photo plus any extra gallery photos. */
    public function getImages()       { return productImages($this->imageFile); }

    public function setPID($pid)        { $this->pid = (int)$pid; }
    public function setName($name)      { $this->name = trim($name); }
    public function setPPrice($price)   { $this->price = max(0, (float)$price); }
    public function setPCat($category)  { $this->category = trim($category); }
    public function setStock($stock)    { $this->stock = max(0, (int)$stock); }
    public function setImage($file)     { $this->imageFile = trim($file); }
    public function setDescription($d)  { $this->description = trim($d); }

    /** Price formatted as a string, e.g. "$24.99". */
    public function formatProductPrice()
    {
        return '$' . number_format($this->price, 2);
    }

    /** Short stock message shown on cards and the product page. */
    public function stockLabel()
    {
        if ($this->stock <= 0) return 'Sold out';
        if ($this->stock <= 5) return 'Only ' . $this->stock . ' left';
        return 'In stock';
    }
}
