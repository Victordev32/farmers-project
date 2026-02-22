-- Enhanced orders table with product relationships
USE farmers_dashboard;
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- Function to check if product can be ordered
DELIMITER //
CREATE FUNCTION can_order_product(product_id INT) 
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