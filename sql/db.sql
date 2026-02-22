-- Create database
CREATE DATABASE farmers_dashboard;
USE farmers_dashboard;

-- Create products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create customers table
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    order_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Insert sample data
INSERT INTO products (name, category, price, stock_quantity) VALUES
('Organic Tomatoes', 'Vegetables', 3.50, 150),
('Fresh Carrots', 'Vegetables', 2.75, 200),
('Green Apples', 'Fruits', 4.20, 120),
('Farm Eggs', 'Dairy', 5.00, 80),
('Whole Wheat Bread', 'Bakery', 3.25, 60),
('Organic Milk', 'Dairy', 4.50, 90),
('Sweet Corn', 'Vegetables', 2.50, 180);

INSERT INTO customers (name, email, phone, address) VALUES
('John Smith', 'john.smith@example.com', '555-1234', '123 Main St, Cityville'),
('Maria Garcia', 'maria.garcia@example.com', '555-5678', '456 Oak Ave, Townsville'),
('Robert Johnson', 'robert.johnson@example.com', '555-9012', '789 Pine Rd, Villageton'),
('Sarah Williams', 'sarah.williams@example.com', '555-3456', '321 Elm St, Hamletville');

INSERT INTO orders (customer_id, total_amount, status, order_date) VALUES
(1, 25.50, 'completed', '2023-06-15'),
(2, 18.75, 'completed', '2023-06-16'),
(3, 32.20, 'processing', '2023-06-17'),
(4, 12.50, 'pending', '2023-06-18'),
(1, 22.80, 'completed', '2023-06-19'),
(2, 15.30, 'completed', '2023-06-20');