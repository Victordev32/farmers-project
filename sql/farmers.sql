-- Add this to your existing database
USE farmers_dashboard;
CREATE TABLE IF NOT EXISTS farmers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    farm_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    farm_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert demo farmer
INSERT INTO farmers (name, email, password, farm_name, phone, farm_type) VALUES 
('John Doe', 'farmer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Green Valley Farm', '+1 (555) 123-4567', 'vegetable');
-- Password is "password"