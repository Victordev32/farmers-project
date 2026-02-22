-- 1. First, add farmer_id column to customers table
USE farmers_dashboard;
ALTER TABLE customers ADD COLUMN farmer_id INT NOT NULL DEFAULT 1 AFTER id;

-- 2. Add farmer_id column to orders table  
ALTER TABLE orders ADD COLUMN farmer_id INT NOT NULL DEFAULT 1 AFTER id;

-- 3. Add farmer_id column to products table (if not already there)
ALTER TABLE products ADD COLUMN farmer_id INT NOT NULL DEFAULT 1 AFTER id;

-- 4. Add foreign key constraints after adding the columns
ALTER TABLE customers ADD FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE;
ALTER TABLE orders ADD FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE;
ALTER TABLE products ADD FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE;

-- 5. Update existing records to associate with farmer_id 1 (or your specific farmer)
UPDATE customers SET farmer_id = 1 WHERE farmer_id = 0 OR farmer_id IS NULL;
UPDATE orders SET farmer_id = 1 WHERE farmer_id = 0 OR farmer_id IS NULL;
UPDATE products SET farmer_id = 1 WHERE farmer_id = 0 OR farmer_id IS NULL;

-- 6. Optional: Remove the DEFAULT constraint after data is populated
ALTER TABLE customers ALTER COLUMN farmer_id DROP DEFAULT;
ALTER TABLE orders ALTER COLUMN farmer_id DROP DEFAULT;
ALTER TABLE products ALTER COLUMN farmer_id DROP DEFAULT;