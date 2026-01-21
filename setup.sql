-- Users Table (if not already created)
CREATE TABLE IF NOT EXISTS users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin_sec', 'staff_user', 'regular_user', 'guest_user') DEFAULT 'regular_user',
    is_verified BOOLEAN DEFAULT 1,
    failed_attempts INT DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- OTP Table for registration verification
CREATE TABLE IF NOT EXISTS otp_codes (
    otp_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Cart Table
CREATE TABLE IF NOT EXISTS cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Orders Table
CREATE TABLE IF NOT EXISTS orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Admin Table (Separate from Users)
CREATE TABLE IF NOT EXISTS admin (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Staff Table (Separate from Users)
CREATE TABLE IF NOT EXISTS staff (
    staff_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sample Products
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM products;
DELETE FROM staff;
DELETE FROM admin;
DELETE FROM users WHERE role IN ('admin_sec', 'staff_user', 'regular_user', 'guest_user');

INSERT INTO products (name, description, price, stock) VALUES
('Espresso', 'Strong and bold single shot espresso', 3.50, 100),
('Cappuccino', 'Classic cappuccino with steamed milk and foam', 4.50, 100),
('Latte', 'Smooth latte with espresso and steamed milk', 4.75, 100),
('Americano', 'Double espresso with hot water', 3.75, 100),
('Mocha', 'Espresso with chocolate and steamed milk', 5.00, 100),
('Macchiato', 'Espresso marked with steamed milk', 4.25, 100);

-- Sample Admin Account (password: admin123)
INSERT INTO admin (username, email, password_hash, is_active) VALUES
('admin', 'admin@ecommerce.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 1);

-- Sample Staff Accounts (password: admin123)
INSERT INTO staff (username, email, password_hash, is_active) VALUES
('staff1', 'staff1@ecommerce.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 1),
('staff2', 'staff2@ecommerce.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 1);

-- Sample Customer Account (for orders)
INSERT INTO users (username, email, password_hash, role, is_verified) VALUES
('customer1', 'customer1@example.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 'regular_user', 1);

-- Sample Orders for testing (references customer1 user)
INSERT INTO orders (user_id, total, status) VALUES
((SELECT user_id FROM users WHERE username = 'customer1'), 15.50, 'pending'),
((SELECT user_id FROM users WHERE username = 'customer1'), 24.75, 'approved'),
((SELECT user_id FROM users WHERE username = 'customer1'), 12.25, 'pending');

-- ============================================================
-- MANUAL ADMIN ACCOUNT MANAGEMENT
-- ============================================================
-- To create a new admin account:
-- INSERT INTO admin (username, email, password_hash, is_active) VALUES
-- ('admin2', 'admin2@ecommerce.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 1);

-- To create a new staff account:
-- INSERT INTO staff (username, email, password_hash, is_active) VALUES
-- ('staff3', 'staff3@ecommerce.com', '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq', 1);

-- To reset an admin password:
-- UPDATE admin SET password_hash = '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq' 
-- WHERE username = 'admin';

-- To reset a staff password:
-- UPDATE staff SET password_hash = '$2y$10$nOUIs5kJ7naTuTQo6S5/O.DKwDwNrEsvqHp0WqM3.6OyPxw.4jNGq' 
-- WHERE username = 'staff1';

-- To delete an admin account:
-- DELETE FROM admin WHERE username = 'admin2';

-- To delete a staff account:
-- DELETE FROM staff WHERE username = 'staff3';

-- To view all admin accounts:
-- SELECT * FROM admin;

-- To view all staff accounts:
-- SELECT * FROM staff;