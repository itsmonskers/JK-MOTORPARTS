-- JK Motorparts Database Schema
-- Smart Solutions: POS, RSA, and Rewards System

CREATE DATABASE IF NOT EXISTS jk_motorparts;
USE jk_motorparts;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer', 'technician') DEFAULT 'customer',
    contact VARCHAR(20),
    address TEXT,
    points INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    barcode VARCHAR(50) UNIQUE,
    category VARCHAR(50),
    is_archived BOOLEAN DEFAULT FALSE,
    archived_at TIMESTAMP NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'gcash') DEFAULT 'cash',
    points_earned INT DEFAULT 0,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Transaction items table
CREATE TABLE IF NOT EXISTS transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Rewards catalog table
CREATE TABLE IF NOT EXISTS rewards_catalog (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(200) NOT NULL,
    description TEXT,
    required_points INT NOT NULL,
    discount_percentage DECIMAL(5, 2) DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    is_archived BOOLEAN DEFAULT FALSE,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Rewards redemptions table
CREATE TABLE IF NOT EXISTS rewards_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward_id INT NOT NULL,
    points_used INT NOT NULL,
    status ENUM('pending', 'approved', 'redeemed', 'cancelled') DEFAULT 'pending',
    date_redeemed TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reward_id) REFERENCES rewards_catalog(id) ON DELETE CASCADE
);

-- RSA requests table
CREATE TABLE IF NOT EXISTS rsa_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ticket_number VARCHAR(50) UNIQUE NOT NULL,
    issue_type VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    location TEXT NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    status ENUM('pending', 'assigned', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    assigned_to INT,
    admin_notes TEXT,
    technician_notes TEXT,
    date_requested TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_completed TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- Activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: admin123)
-- Password hash generated with: password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO users (name, email, password, role, contact) VALUES
('Admin User', 'admin@jkmotorparts.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'admin', '09123456789');

-- Insert sample technician (password: admin123)
INSERT INTO users (name, email, password, role, contact) VALUES
('John Technician', 'technician@jkmotorparts.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'technician', '09123456790');

-- Insert sample products
INSERT INTO products (name, description, price, stock, barcode, category) VALUES
('Motor Oil 1L', 'High-quality motor oil for all vehicle types', 350.00, 100, 'PROD001', 'Lubricants'),
('Brake Pad Set', 'Premium brake pad set front and rear', 1200.00, 50, 'PROD002', 'Brake System'),
('Air Filter', 'Standard air filter replacement', 450.00, 75, 'PROD003', 'Filters'),
('Spark Plug', 'Iridium spark plug set of 4', 800.00, 60, 'PROD004', 'Ignition'),
('Battery 12V', 'Car battery 12V 60Ah', 3500.00, 30, 'PROD005', 'Electrical');

-- Insert sample rewards
INSERT INTO rewards_catalog (reward_name, description, required_points, discount_percentage, is_active) VALUES
('5% Discount', 'Get 5% discount on your next purchase', 100, 5.00, TRUE),
('10% Discount', 'Get 10% discount on your next purchase', 200, 10.00, TRUE),
('Free Oil Change', 'Free motor oil change service', 500, 0, TRUE),
('15% Discount', 'Get 15% discount on your next purchase', 300, 15.00, TRUE),
('Free Towing Service', 'Free roadside towing service', 1000, 0, TRUE);

