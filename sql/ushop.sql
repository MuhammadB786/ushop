-- =====================================================================
-- uShop database script  (CSIT 337 Final Project, Fall 2026)
-- Import in phpMyAdmin (XAMPP) or from a terminal:
--     mysql -u root < sql/ushop.sql
-- Creates the `ushop` database, its tables, sample data, and the
-- non-root account `ushop_user` that the PHP code uses through PDO.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ushop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ushop;

-- Drop in dependency order so the script can be re-run safely.
DROP TABLE IF EXISTS checkout_items, checkout, cart_items, contact_messages, admins, products;

-- ---------------------------------------------------------------------
-- products: everything shown on the shop and product pages
-- ---------------------------------------------------------------------
CREATE TABLE products (
  product_id   INT            NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100)   NOT NULL,
  category     VARCHAR(50)    NOT NULL,
  price        DECIMAL(10,2)  NOT NULL,
  stock        INT            NOT NULL DEFAULT 0,
  image_file   VARCHAR(255)   NOT NULL,
  description  TEXT           NOT NULL,
  featured     TINYINT(1)     NOT NULL DEFAULT 0,
  badge        VARCHAR(20)    NULL,          -- small label on the card, e.g. 'Restocked'
  PRIMARY KEY (product_id),
  CONSTRAINT chk_price CHECK (price >= 0),
  CONSTRAINT chk_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- cart_items: one row per product in each shopper's session cart
-- ---------------------------------------------------------------------
CREATE TABLE cart_items (
  session_id  VARCHAR(128) NOT NULL,
  product_id  INT          NOT NULL,
  quantity    INT          NOT NULL,
  PRIMARY KEY (session_id, product_id),
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
  CONSTRAINT chk_cart_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- checkout: one record per order placed
-- ---------------------------------------------------------------------
CREATE TABLE checkout (
  checkout_id       INT            NOT NULL AUTO_INCREMENT,
  session_id        VARCHAR(128)   NOT NULL,
  customer_name     VARCHAR(100)   NOT NULL,
  email             VARCHAR(255)   NOT NULL,
  shipping_address  VARCHAR(255)   NOT NULL,
  total             DECIMAL(10,2)  NOT NULL,
  created_at        DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (checkout_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- checkout_items: the products purchased in each order
-- (name and price are copied so order history never changes)
-- ---------------------------------------------------------------------
CREATE TABLE checkout_items (
  checkout_item_id  INT            NOT NULL AUTO_INCREMENT,
  checkout_id       INT            NOT NULL,
  product_id        INT            NOT NULL,
  product_name      VARCHAR(100)   NOT NULL,
  quantity          INT            NOT NULL,
  unit_price        DECIMAL(10,2)  NOT NULL,
  PRIMARY KEY (checkout_item_id),
  CONSTRAINT fk_item_checkout FOREIGN KEY (checkout_id) REFERENCES checkout(checkout_id) ON DELETE CASCADE,
  CONSTRAINT fk_item_product  FOREIGN KEY (product_id)  REFERENCES products(product_id) ON DELETE RESTRICT,
  CONSTRAINT chk_item_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- admins: store staff who can sign in to admin.php
-- password_hash holds a PHP password_hash() (bcrypt) value
-- ---------------------------------------------------------------------
CREATE TABLE admins (
  admin_id       INT          NOT NULL AUTO_INCREMENT,
  username       VARCHAR(50)  NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  PRIMARY KEY (admin_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- contact_messages: messages sent from contact.php, read in admin.php
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
  message_id  INT          NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(255) NOT NULL,
  topic       VARCHAR(50)  NOT NULL,
  message     TEXT         NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (message_id)
) ENGINE=InnoDB;

-- Demo admin login:  admin / ushop2026
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$10$Bt4eCnxrYiCW9eDxxPFuuOHZWW6kor/gjlGcST23RUye9vr7Atwlq');

-- Sample catalogue. Heritage goods lead the store; Essentials are the everyday basics.
-- Each product has a main photo (image_file); extra gallery photos use the same name with -2, -3.
INSERT INTO products (name, category, price, stock, image_file, description, featured, badge) VALUES
('Heritage Crewneck, Navy',            'Apparel',  58.00, 24, 'images/products/heritage-crewneck.jpg',   'Heavyweight 14 oz loopback fleece with the logo in raised flock. Cut a little roomy, the way 1960s crewnecks were.', 1, 'Restocked'),
('Reverse-Weave Hoodie, Heather Gray', 'Apparel',  68.00, 18, 'images/products/reverse-weave-hoodie.jpg','Sideways-knit fleece that shrinks in length, not width. Arched lettering, double-layer hood, kangaroo pocket.', 1, NULL),
('Varsity Jacket, Wool and Leather',   'Apparel', 189.00,  6, 'images/products/varsity-jacket.jpg',     'Melton wool body, cowhide sleeves, striped knit trim and snap buttons. Quilted lining. Made to last for decades.', 1, 'Last 6'),
('Striped Rugby Shirt',                'Apparel',  74.00, 12, 'images/products/rugby-shirt.jpg',        'Navy and red hoops in thick cotton jersey with a white twill collar and rubber buttons. Built for the weekend, not the scrum.', 1, NULL),
('Practice Tee, Ash',                  'Apparel',  28.00, 40, 'images/products/practice-tee.jpg',       'Soft ringspun cotton printed with a vintage athletic stencil. Gets better every wash.', 0, NULL),
('Wool Varsity Cap',                   'Headwear', 32.00, 20, 'images/products/varsity-cap.jpg',        'Six-panel wool cap with a leather strap and brass buckle.', 1, 'Bestseller'),
('Ribbed Watch Beanie',                'Headwear', 26.00, 30, 'images/products/beanie.jpg',             'Merino blend, double cuff, woven label. For cold January mornings.', 0, NULL),
('Stoneware Mug',                      'Gifts',    18.00, 36, 'images/products/crest-mug.jpg',          'Hand-glazed stoneware, 14 oz, logo fired on in navy. Holds a proper amount of coffee.', 1, NULL),
('Wool Stadium Blanket',                'Gifts',    95.00,  9, 'images/products/alumni-blanket.jpg',     'Woven stadium blanket in navy and red with a fringe edge. A good gift.', 0, NULL),
('Chenille Patch Set',                 'Gifts',    14.00, 50, 'images/products/patch-set.jpg',          'Three iron-on chenille patches: a star, a chevron and a circle.', 0, NULL),
('Canvas Book Tote',                   'Gifts',    24.00, 28, 'images/products/canvas-tote.jpg',        '18 oz natural canvas with leather handles. Fits two textbooks and a laptop.', 0, NULL),
('Framed Print: Clock Tower',      'Prints',   45.00, 14, 'images/products/archive-print.jpg',      'Reproduction of an antique architectural drawing, printed on cotton rag and framed in oak.', 1, NULL),
('Felt Pennant',              'Prints',   22.00, 25, 'images/products/pennant.jpg',            'Wool-felt pennant with sewn letters. Hang it over your desk.', 0, NULL),
('Calculus: Early Transcendentals, 9th Ed. (Used)', 'Textbooks', 64.00, 6,  'images/products/calculus.jpg',     'Lightly highlighted copy of the standard Calc I to III text. All pages intact, no access code needed.', 0, NULL),
('Intro to Psychology, 3rd Ed. (Rental)',           'Textbooks', 29.50, 12, 'images/products/psych.jpg',        'Four-month rental. Return it in the prepaid mailer.', 0, NULL),
('Data Structures in Java, 4th Ed.',                'Textbooks', 48.00, 4,  'images/products/java.jpg',         'Lists, trees, graphs and hashing with worked examples.', 0, NULL),
('Graphing Calculator TI-84 Plus CE',               'Tech',     119.00, 9,  'images/products/calculator.jpg',   'Rechargeable color graphing calculator approved for SAT, ACT and most math courses.', 0, NULL),
('65W USB-C Laptop Charger',                        'Tech',      29.99, 30, 'images/products/charger.jpg',      'Compact GaN charger with two ports. Charges a laptop and phone at the same time.', 0, NULL),
('Noise-Cancelling Headphones',                     'Tech',      79.00, 15, 'images/products/headphones.jpg',   '30-hour battery and active noise cancelling for loud commutes and quiet offices.', 0, NULL),
('Twin XL Sheet Set',                               'Home',      34.00, 22, 'images/products/sheets.jpg',       'Fits standard Twin XL mattresses. Brushed microfiber, four pieces.', 0, NULL),
('LED Desk Lamp with USB Port',                     'Home',      26.00, 25, 'images/products/lamp.jpg',         'Three brightness levels and a USB port to charge your phone.', 0, NULL),
('Spiral Notebook 5-Pack',                          'Study',     12.00, 60, 'images/products/notebooks.jpg',    'College-ruled, 100 sheets each, with perforated pages.', 0, NULL),
('Highlighter Set (12 colors)',                     'Study',      8.50, 80, 'images/products/highlighters.jpg', 'Chisel-tip highlighters that do not bleed through textbook pages.', 0, NULL),
('Study Snack Box',                                 'Snacks',    19.99, 30, 'images/products/snackbox.jpg',     'Twenty assorted snacks to get you through study sessions.', 0, NULL),
('Cold Brew Coffee Concentrate',                    'Snacks',    13.50, 28, 'images/products/coldbrew.jpg',     'Makes eight cups. Mix with water or milk.', 0, NULL),
('Energy Bar 12-Pack',                              'Snacks',    16.00, 0,  'images/products/bars.jpg',         'Oat and peanut butter bars, 10g protein each.', 0, NULL);

-- ---------------------------------------------------------------------
-- Application account used by PDO (never root)
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'ushop_user'@'localhost' IDENTIFIED BY 'ushop_pass';
GRANT SELECT, INSERT, UPDATE, DELETE ON ushop.* TO 'ushop_user'@'localhost';
FLUSH PRIVILEGES;
