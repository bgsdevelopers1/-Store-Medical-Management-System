-- Medical Store Management System - Cloudflare D1 (SQLite) Schema
-- Note: Cloudflare D1 handles transactions automatically; do not wrap in BEGIN/COMMIT.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  name TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'staff' CHECK (role IN ('admin', 'staff')),
  pic TEXT NOT NULL DEFAULT 'fk.jpg',
  number TEXT NOT NULL DEFAULT '',
  date TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  pic TEXT NOT NULL DEFAULT 'fk.jpg',
  details TEXT NOT NULL DEFAULT '',
  date TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS suppliers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  pic TEXT NOT NULL DEFAULT 'fk.jpg',
  number TEXT NOT NULL,
  address TEXT NOT NULL DEFAULT '',
  cnic TEXT NOT NULL DEFAULT '',
  date TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS inventeries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  catId INTEGER NOT NULL,
  supplier TEXT NOT NULL,
  name TEXT NOT NULL,
  unit TEXT NOT NULL,
  price REAL NOT NULL CHECK (price >= 0),
  stock INTEGER NOT NULL DEFAULT 50 CHECK (stock >= 0),
  pic TEXT NOT NULL DEFAULT 'fk.jpg',
  description TEXT NOT NULL DEFAULT '',
  company TEXT NOT NULL DEFAULT '',
  date TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (catId) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS site (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  title TEXT NOT NULL,
  name TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS sold (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  contact TEXT NOT NULL,
  discount REAL NOT NULL DEFAULT 0 CHECK (discount >= 0),
  item INTEGER NOT NULL CHECK (item > 0),
  amount REAL NOT NULL CHECK (amount >= 0),
  userId INTEGER NOT NULL,
  date TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS sold_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  soldId INTEGER NOT NULL,
  inventoryId INTEGER,
  itemName TEXT NOT NULL,
  unitPrice REAL NOT NULL CHECK (unitPrice >= 0),
  quantity INTEGER NOT NULL CHECK (quantity > 0),
  lineTotal REAL NOT NULL CHECK (lineTotal >= 0),
  FOREIGN KEY (soldId) REFERENCES sold(id) ON DELETE CASCADE,
  FOREIGN KEY (inventoryId) REFERENCES inventeries(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_inventeries_catId ON inventeries(catId);
CREATE INDEX IF NOT EXISTS idx_inventeries_name ON inventeries(name);
CREATE INDEX IF NOT EXISTS idx_sold_userId ON sold(userId);
CREATE INDEX IF NOT EXISTS idx_sold_date ON sold(date);
CREATE INDEX IF NOT EXISTS idx_sold_items_soldId ON sold_items(soldId);

-- Seed Site Configuration
INSERT OR IGNORE INTO site (id, title, name) VALUES
(1, 'Medical Store Management', 'Medical Store');

-- Seed Users (bcrypt password hashes)
-- Admin: admin@gmail.com / Admin@2026!
-- Staff: staff@gmail.com / Staff@2026!
INSERT OR IGNORE INTO users (id, email, password, name, role, pic, number, date) VALUES
(1, 'admin@gmail.com', '$2y$10$cAH1QkfadNgYiL5dXCwz8ef6cywQsIkA0wxGhwcGSOHJ9YIuJcAVe', 'Store Admin', 'admin', 'fk.jpg', '0335-6910260', '2026-12-20 09:00:00'),
(2, 'staff@gmail.com', '$2y$10$F1gJa/RGBT4lvM722IKPDu8bjBSI1maNjWymaMgTzb8nq0SBmQZAm', 'Pharmacy Staff', 'staff', 'fk.jpg', '0300-1234567', '2026-12-22 10:30:00');

-- Seed Categories
INSERT OR IGNORE INTO categories (id, name, pic, details, date) VALUES
(1, 'Capsule', 'cap.png', 'Oral hard and soft gelatin capsules', '2026-12-20 09:15:00'),
(2, 'Tablets', 'tablet.png', 'Compressed medicinal tablets and caplets', '2026-12-20 09:16:00'),
(3, 'Syrup', 'syrup.png', 'Liquid oral suspensions and syrups', '2026-12-20 09:17:00'),
(4, 'Cream', 'cream.png', 'Topical dermatological creams', '2026-12-20 09:18:00'),
(5, 'Lotion', 'lotion.png', 'Medicated skin and scalp lotions', '2026-12-20 09:19:00'),
(6, 'Syringe', 'syrunj.png', 'Sterile disposable syringes and needles', '2026-12-20 09:20:00'),
(7, 'Injection', 'injection.jpg', 'Injectable vials and ampoules', '2026-12-20 09:21:00'),
(8, 'Other', 'fk.jpg', 'First aid kits and general healthcare supplies', '2026-12-20 09:22:00');

-- Seed Suppliers
INSERT OR IGNORE INTO suppliers (id, name, pic, number, address, cnic, date) VALUES
(1, 'Arif Pharma Distributors', 'fk.jpg', '0321-5551020', 'Plot 14, Industrial Medical Zone, Lahore', '35202-1144556-1', '2026-12-20 10:00:00'),
(2, 'MedLife Wholesale', 'fk.jpg', '0333-8884421', 'Suite 8, City Medicine Market, Karachi', '42101-7788990-3', '2026-12-21 11:00:00'),
(3, 'Apex Healthcare Supply', 'fk.jpg', '0345-7773210', 'Block B, Main Pharma Plaza, Islamabad', '61101-2233445-5', '2026-12-22 12:00:00');

-- Seed Inventories
INSERT OR IGNORE INTO inventeries (id, catId, supplier, name, unit, price, stock, pic, description, company, date) VALUES
(1, 1, 'Arif Pharma Distributors', 'Amoxil', '500mg', 25.00, 120, 'cap.png', 'Broad-spectrum antibiotic capsules for bacterial infections', 'GSK', '2026-12-21 10:10:00'),
(2, 1, 'MedLife Wholesale', 'Omeprazole', '20mg', 18.00, 95, 'cap.png', 'Proton pump inhibitor for acid reflux and ulcers', 'Getz Pharma', '2026-12-21 10:15:00'),
(3, 2, 'Arif Pharma Distributors', 'Panadol Extra', '500mg', 12.00, 200, 'tablet.png', 'Analgesic and antipyretic tablets for fever and pain relief', 'GSK', '2026-12-21 10:20:00'),
(4, 2, 'Arif Pharma Distributors', 'Disprin', '300mg', 8.00, 180, 'tablet.png', 'Soluble aspirin tablets for mild pain and headaches', 'Reckitt', '2026-12-21 10:25:00'),
(5, 2, 'Apex Healthcare Supply', 'Augmentin', '625mg', 45.00, 80, 'tablet.png', 'Amoxicillin and clavulanate potassium combination tablets', 'GSK', '2026-12-22 09:00:00'),
(6, 3, 'MedLife Wholesale', 'Brufen Syrup', '120ml', 140.00, 45, 'syrup.png', 'Ibuprofen oral suspension for pediatric fever and inflammation', 'Abbott', '2026-12-22 09:10:00'),
(7, 3, 'Apex Healthcare Supply', 'Acefyl Cough Syrup', '125ml', 165.00, 60, 'syrup.png', 'Bronchodilator cough syrup for chest congestion', 'Nabiqasim', '2026-12-22 09:20:00'),
(8, 4, 'MedLife Wholesale', 'Hydrocortisone Cream', '15g', 110.00, 40, 'cream.png', 'Topical corticosteroid cream for skin irritation and eczema', 'Bayer', '2026-12-23 11:00:00'),
(9, 5, 'Apex Healthcare Supply', 'Calamine Lotion', '100ml', 130.00, 35, 'lotion.png', 'Soothing antipruritic lotion for minor skin rashes', 'Sami Pharma', '2026-12-24 14:00:00'),
(10, 6, 'Arif Pharma Distributors', 'BD Disposable Syringe', '5ml', 20.00, 300, 'syrunj.png', 'Sterile single-use Luer-Lok syringe with 23G needle', 'BD Medical', '2026-12-25 10:00:00'),
(11, 7, 'Apex Healthcare Supply', 'Ceftriaxone Injection', '1g', 280.00, 50, 'injection.jpg', 'Third-generation cephalosporin IV/IM antibiotic vial', 'Roche', '2026-12-26 12:30:00'),
(12, 8, 'MedLife Wholesale', 'Digital Thermometer', '1pc', 450.00, 25, 'fk.jpg', 'Fast-read clinical digital fever thermometer', 'Omron', '2026-12-27 15:00:00');

-- Seed Recent Sales
INSERT OR IGNORE INTO sold (id, name, contact, discount, item, amount, userId, date) VALUES
(1, 'Tariq Mahmood', '0344-5584686', 10.00, 3, 180.00, 1, '2026-12-27 16:45:00'),
(2, 'Sanaullah Khan', '0345-1212345', 25.00, 2, 280.00, 1, '2026-12-28 11:20:00'),
(3, 'Ayesha Siddiqui', '0301-9988776', 0.00, 2, 310.00, 2, '2026-12-29 10:05:00');

INSERT OR IGNORE INTO sold_items (id, soldId, inventoryId, itemName, unitPrice, quantity, lineTotal) VALUES
(1, 1, 3, 'Panadol Extra', 12.00, 5, 60.00),
(2, 1, 1, 'Amoxil', 25.00, 4, 100.00),
(3, 1, 10, 'BD Disposable Syringe', 20.00, 1, 20.00),
(4, 2, 6, 'Brufen Syrup', 140.00, 2, 280.00),
(5, 3, 7, 'Acefyl Cough Syrup', 165.00, 1, 165.00),
(6, 3, 5, 'Augmentin', 45.00, 3, 135.00);
