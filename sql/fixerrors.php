<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "farmers_dashboard";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fix queries array
$fixQueries = [
    // Fix orders table
    "ALTER TABLE orders ADD COLUMN delivery_address TEXT AFTER status",
    "ALTER TABLE orders ADD COLUMN order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER delivery_address",
    
    // Fix customers table
    "ALTER TABLE customers ADD COLUMN address TEXT AFTER name",
    "ALTER TABLE customers ADD COLUMN phone VARCHAR(50) AFTER address", 
    "ALTER TABLE customers ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER phone",
    
    // Create order_items table
    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Fix products table
    "ALTER TABLE products ADD COLUMN stock_quantity INT DEFAULT 10 AFTER farmer_id",
    "ALTER TABLE products ADD COLUMN unit VARCHAR(50) DEFAULT 'per item' AFTER stock_quantity",
    "ALTER TABLE products ADD COLUMN status VARCHAR(20) DEFAULT 'available' AFTER unit",
    "ALTER TABLE products ADD COLUMN image_url VARCHAR(500) AFTER status",
    "ALTER TABLE products ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER image_url",
    
    // Create farmers table
    "CREATE TABLE IF NOT EXISTS farmers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        farm_name VARCHAR(255) NOT NULL,
        farmer_name VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Add farmer_id to customers and orders (if not already done)
    "ALTER TABLE customers ADD COLUMN farmer_id INT NOT NULL DEFAULT 1 AFTER id",
    "ALTER TABLE orders ADD COLUMN farmer_id INT NOT NULL DEFAULT 1 AFTER id",
    
    // Update existing data
    "UPDATE customers SET farmer_id = 1",
    "UPDATE orders SET farmer_id = 1"
];

echo "Fixing database tables...<br>";

foreach ($fixQueries as $index => $query) {
    echo "Executing query " . ($index + 1) . ": " . substr($query, 0, 60) . "... ";
    
    if ($conn->query($query) === TRUE) {
        echo "✓ Success<br>";
    } else {
        // If column already exists, it's not an error - continue
        if (strpos($conn->error, "Duplicate column") !== false) {
            echo "✓ Already exists<br>";
        } else {
            echo "✗ Error: " . $conn->error . "<br>";
        }
    }
}

echo "<br>Database fix completed!";

// Verify the fixes
echo "<br><br>Verifying table structures:<br>";

$checks = [
    "orders" => ["delivery_address", "order_date", "farmer_id"],
    "customers" => ["address", "phone", "created_at", "farmer_id"],
    "products" => ["stock_quantity", "unit", "status", "image_url"]
];

foreach ($checks as $table => $columns) {
    echo "<br>Checking $table table:<br>";
    foreach ($columns as $column) {
        $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($result->num_rows > 0) {
            echo "✓ $table.$column exists<br>";
        } else {
            echo "✗ $table.$column missing<br>";
        }
    }
}

// Check if tables exist
$tables = ['order_items', 'farmers'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✓ $table table exists<br>";
    } else {
        echo "✗ $table table missing<br>";
    }
}

$conn->close();
?>