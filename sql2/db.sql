-- Create database
CREATE DATABASE IF NOT EXISTS farmers_dashboard;
USE farmers_dashboard;

-- Create users table (for authentication - should be first)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    farm_name VARCHAR(150),
    phone VARCHAR(20),
    user_type ENUM('farmer', 'admin') DEFAULT 'farmer',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create farmers table (alternative to users for farmer-specific data)
CREATE TABLE IF NOT EXISTS farmers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    farm_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    farm_type VARCHAR(50),
    currency VARCHAR(10) DEFAULT 'USD',
    measurement_units VARCHAR(20) DEFAULT 'imperial',
    tax_rate DECIMAL(5,2) DEFAULT 8.5,
    low_stock_alerts BOOLEAN DEFAULT TRUE,
    new_order_alerts BOOLEAN DEFAULT TRUE,
    weekly_reports BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL DEFAULT 1,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    phone VARCHAR(50),
    email VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
);

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL DEFAULT 1,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL,
    description TEXT,
    unit VARCHAR(50) DEFAULT 'per item',
    status ENUM('active', 'inactive') DEFAULT 'active',
    image_url VARCHAR(500),
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
);

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL DEFAULT 1,
    customer_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    delivery_address TEXT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
);

-- Create order_items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- Insert sample data for users
INSERT INTO users (name, email, password, farm_name, phone, user_type) VALUES 
('John Doe', 'farmer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Green Valley Farm', '+1 (555) 123-4567', 'farmer'),
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Farmers Hub', '+1 (555) 987-6543', 'admin');

-- Insert sample data for farmers
INSERT INTO farmers (name, email, password, farm_name, phone, farm_type) VALUES 
('John Doe', 'farmer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Green Valley Farm', '+1 (555) 123-4567', 'vegetable');

-- Insert sample data for products
INSERT INTO products (name, category, price, stock_quantity, description, status) VALUES
('Organic Tomatoes', 'Vegetables', 3.50, 150, 'Fresh organic tomatoes from our farm', 'active'),
('Fresh Carrots', 'Vegetables', 2.75, 200, 'Sweet and crunchy carrots', 'active'),
('Green Apples', 'Fruits', 4.20, 120, 'Crisp green apples, perfect for snacking', 'active'),
('Farm Eggs', 'Dairy', 5.00, 80, 'Free-range farm eggs', 'active'),
('Whole Wheat Bread', 'Bakery', 3.25, 60, 'Freshly baked whole wheat bread', 'active'),
('Organic Milk', 'Dairy', 4.50, 90, 'Fresh organic milk', 'active'),
('Sweet Corn', 'Vegetables', 2.50, 180, 'Sweet and tender corn', 'active');

-- Insert sample data for customers
INSERT INTO customers (name, email, phone, address) VALUES
('John Smith', 'john.smith@example.com', '555-1234', '123 Main St, Cityville'),
('Maria Garcia', 'maria.garcia@example.com', '555-5678', '456 Oak Ave, Townsville'),
('Robert Johnson', 'robert.johnson@example.com', '555-9012', '789 Pine Rd, Villageton'),
('Sarah Williams', 'sarah.williams@example.com', '555-3456', '321 Elm St, Hamletville');

-- Insert sample data for orders
INSERT INTO orders (customer_id, total_amount, status, order_date) VALUES
(1, 25.50, 'completed', '2023-06-15'),
(2, 18.75, 'completed', '2023-06-16'),
(3, 32.20, 'processing', '2023-06-17'),
(4, 12.50, 'pending', '2023-06-18'),
(1, 22.80, 'completed', '2023-06-19'),
(2, 15.30, 'completed', '2023-06-20');

-- Create function to check if product can be ordered
DELIMITER //
CREATE FUNCTION IF NOT EXISTS can_order_product(product_id INT) 
RETURNS BOOLEAN
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE product_status VARCHAR(20);
    DECLARE product_stock INT;
    
    SELECT status, stock_quantity INTO product_status, product_stock 
    FROM products WHERE id = product_id;
    
    RETURN (product_status = 'active' AND product_stock > 0);
END//
DELIMITER ;