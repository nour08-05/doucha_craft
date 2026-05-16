-- =====================================================
-- DOUCHA'S CRAFT — database.sql
-- Importer UNE SEULE FOIS dans phpMyAdmin
-- =====================================================

CREATE DATABASE IF NOT EXISTS doucha_craft
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE doucha_craft;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  email VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Mot de passe défini via reset_admin.php après import
INSERT INTO admins (username, password, email)
VALUES ('admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin@douchascraft.com')
ON DUPLICATE KEY UPDATE id=id;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30),
  address TEXT,
  city VARCHAR(100),
  governorate VARCHAR(100),
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (slug,name) VALUES
  ('accessoires','Accessoires'),('vetements','Vêtements'),
  ('jouets','Jouets & Bébé'),('maison','Maison & Décoration');

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  stock INT DEFAULT 0,
  image VARCHAR(500),
  category_id INT,
  customizable TINYINT(1) DEFAULT 1,
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO products (id,name,description,price,stock,image,category_id) VALUES
  (1,'Tote Bag en Crochet','Tote bag fait main, pratique et stylé pour tous les jours.',65.00,5,'images/tote.PNG',1),
  (2,'Porte-monnaie','Petit porte-monnaie fait main, parfait pour pièces et cartes.',55.00,8,'images/porte_monnaie.PNG',1),
  (3,'Gilet en Crochet','Gilet fait main, confortable, look bohème.',85.00,3,'images/jillet.PNG',2),
  (4,'Baby BEAR Set','Doudou tout doux, idéal pour les bébés.',30.00,10,'images/image3.jpeg',3),
  (5,'Étui à lunettes Panda','Étui panda en crochet, mignon et protecteur.',25.00,6,'images/image14.jpeg',1),
  (6,'Bonnet & Écharpe','Ensemble bonnet et écharpe, chaud et élégant.',45.00,4,'images/cachcole.PNG',2),
  (7,'Trousse','Trousse crochetée à la main, teinte saumon.',20.00,12,'images/trouse.PNG',1),
  (8,'Cardigan bébé','Cardigan lavande en crochet, col contrasté.',50.00,5,'images/violet.PNG',3),
  (9,'Bandeau & Mitaines','Set bandeau et mitaines, stylé pour les jours froids.',15.00,7,'images/gans.PNG',2);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) NOT NULL UNIQUE,
  customer_id INT DEFAULT NULL,
  customer_email_link VARCHAR(200) DEFAULT NULL,
  customer_name VARCHAR(200) NOT NULL,
  customer_email VARCHAR(200) NOT NULL,
  customer_phone VARCHAR(30),
  address TEXT NOT NULL,
  city VARCHAR(100) NOT NULL,
  postal_code VARCHAR(10),
  governorate VARCHAR(100),
  payment_method ENUM('cash','virement','d17') DEFAULT 'cash',
  subtotal DECIMAL(10,2) DEFAULT 0,
  delivery_fee DECIMAL(10,2) DEFAULT 7.00,
  discount DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(10,2) DEFAULT 0,
  notes TEXT,
  status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  name VARCHAR(200) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  email VARCHAR(200) NOT NULL,
  phone VARCHAR(30),
  subject VARCHAR(300),
  message TEXT NOT NULL,
  status ENUM('new','read','replied') DEFAULT 'new',
  reply_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contact_id INT NOT NULL,
  admin_id INT,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promo_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  type ENUM('percent','fixed') DEFAULT 'fixed',
  value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) DEFAULT 0,
  max_uses INT DEFAULT NULL,
  used_count INT DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  expires_at DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO promo_codes (code,type,value,min_order,max_uses,active) VALUES
  ('BIENVENUE10','percent',10,0,100,1),
  ('ETE2025','fixed',15,80,50,1),
  ('DOUCHA20','percent',20,150,30,1),
  ('LIVRAISON','fixed',7,0,NULL,1);

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('order','contact','stock','promo') DEFAULT 'order',
  title VARCHAR(200) NOT NULL,
  message TEXT,
  link VARCHAR(300),
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DROP TRIGGER IF EXISTS trg_order_notif;
DROP TRIGGER IF EXISTS trg_contact_notif;

DELIMITER $$
CREATE TRIGGER trg_order_notif AFTER INSERT ON orders FOR EACH ROW
BEGIN
  INSERT INTO notifications (type,title,message,link)
  VALUES ('order',CONCAT('Commande #',NEW.order_number),CONCAT(NEW.customer_name,' — ',NEW.total,' DT'),CONCAT('orders.php?id=',NEW.id));
END$$
CREATE TRIGGER trg_contact_notif AFTER INSERT ON contacts FOR EACH ROW
BEGIN
  INSERT INTO notifications (type,title,message,link)
  VALUES ('contact',CONCAT('Message de ',NEW.name),SUBSTRING(NEW.message,1,100),CONCAT('contacts.php?id=',NEW.id));
END$$
DELIMITER ;

CREATE OR REPLACE VIEW order_stats AS
SELECT
  COUNT(*) AS total_orders,
  SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) AS delivered,
  SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) AS pending,
  SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled,
  COALESCE(SUM(CASE WHEN status='delivered' THEN total END),0) AS total_revenue,
  COALESCE(SUM(CASE WHEN DATE(created_at)=CURDATE() THEN 1 END),0) AS today_orders,
  COALESCE(SUM(CASE WHEN YEARWEEK(created_at,1)=YEARWEEK(NOW(),1) THEN total END),0) AS week_revenue,
  COALESCE(SUM(CASE WHEN MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) THEN total END),0) AS month_revenue
FROM orders;
