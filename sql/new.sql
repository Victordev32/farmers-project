-- Update products table to include status and description
USE farmers_dashboard;
ALTER TABLE products 
ADD COLUMN description TEXT AFTER stock_quantity,
ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active' AFTER description;

-- Sample data for testing
INSERT INTO products (name, category, price, stock_quantity, description, status) VALUES
('Organic Tomatoes', 'vegetables', 3.50, 150, 'Fresh organic tomatoes from our farm', 'active'),
('Fresh Carrots', 'vegetables', 2.75, 8, 'Sweet and crunchy carrots', 'active'),
('Green Apples', 'fruits', 4.20, 120, 'Crisp green apples, perfect for snacking', 'active'),
('Farm Eggs', 'poultry', 5.00, 0, 'Free-range farm eggs', 'inactive'),
('Whole Wheat Bread', 'grains', 3.25, 60, 'Freshly baked whole wheat bread', 'active');