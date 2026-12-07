CREATE DATABASE IF NOT EXISTS cafe_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_pos;

-- ---------- Menu items ----------
CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(80) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  description VARCHAR(255) DEFAULT '',
  image VARCHAR(500) DEFAULT '',
  emoji VARCHAR(10) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Bills ----------
CREATE TABLE bills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bill_no VARCHAR(30) UNIQUE NOT NULL,
  order_no VARCHAR(30),
  customer VARCHAR(150) DEFAULT 'Walk-in customer',
  phone VARCHAR(30) DEFAULT '',
  payment VARCHAR(20) DEFAULT 'Cash',
  subtotal DECIMAL(12,2) DEFAULT 0,
  discount DECIMAL(12,2) DEFAULT 0,
  tax DECIMAL(12,2) DEFAULT 0,
  total DECIMAL(12,2) DEFAULT 0,
  bill_date DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bill_date (bill_date)
) ENGINE=InnoDB;

-- ---------- Bill items ----------
CREATE TABLE bill_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bill_id INT NOT NULL,
  menu_item_id INT DEFAULT NULL,
  name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL,
  FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Seed menu ----------
INSERT INTO menu_items (name, category, price, description, image, emoji) VALUES
('Espresso','Coffee',90,'Single shot','https://images.unsplash.com/photo-1510707577719-ae7c14805e3a?w=400&h=300&fit=crop&auto=format','☕'),
('Americano','Coffee',120,'Espresso & hot water','https://images.unsplash.com/photo-1551030173-122aabc4489c?w=400&h=300&fit=crop&auto=format','🖤'),
('Cappuccino','Coffee',150,'Espresso, milk foam','https://images.unsplash.com/photo-1572442388796-11668a67e53d?w=400&h=300&fit=crop&auto=format','☕'),
('Cafe Latte','Coffee',160,'Smooth milky coffee','https://images.unsplash.com/photo-1541167760496-1628856ab772?w=400&h=300&fit=crop&auto=format','🥛'),
('Cold Coffee','Beverages',180,'Chilled coffee','https://images.unsplash.com/photo-1517701604599-bb29b565090c?w=400&h=300&fit=crop&auto=format','🧋'),
('Iced Tea','Beverages',110,'Refreshing lemon tea','https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&h=300&fit=crop&auto=format','🧊'),
('Fresh Lime Soda','Beverages',100,'Sweet or salted','https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=400&h=300&fit=crop&auto=format','🍋'),
('Veg Sandwich','Snacks',140,'Grilled vegetable','https://images.unsplash.com/photo-1528735602780-2552fd46c7af?w=400&h=300&fit=crop&auto=format','🥪'),
('French Fries','Snacks',130,'Crispy salted fries','https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400&h=300&fit=crop&auto=format','🍟'),
('Cheese Garlic Bread','Snacks',160,'Cheesy garlic toast','https://images.unsplash.com/photo-1573140247632-f8fd74997d5c?w=400&h=300&fit=crop&auto=format','🥖'),
('Chocolate Brownie','Desserts',130,'Warm chocolate brownie','https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=400&h=300&fit=crop&auto=format','🍫'),
('Cheesecake','Desserts',190,'Creamy slice','https://images.unsplash.com/photo-1524351199678-941a58a3df50?w=400&h=300&fit=crop&auto=format','🍰');

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) UNIQUE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;