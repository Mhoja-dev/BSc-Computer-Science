-- Create Database
CREATE DATABASE IF NOT EXISTS shop_sales_db;
-- Use Database
USE shop_sales_db;
-- =========================
-- PRODUCTS TABLE
-- =========================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- =========================
-- SALES TABLE
-- =========================
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity_sold INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id)
    REFERENCES products(id)
    ON DELETE CASCADE
);
-- =========================
-- INSERT DEFAULT PRODUCTS
-- =========================
INSERT INTO products
(product_name, price, quantity)
VALUES
('Cooking Oil', 5000, 50),
('Fresh Water', 1000, 100),
('Juice', 2000, 80),
('Unga wa Ngano', 3000, 60);