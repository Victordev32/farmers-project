<?php
// Database connection - Using your existing farmers_dashboard database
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

// DEBUG: Check what tables exist in the database
echo " DEBUG INFO ";
echo " Database: $dbname";
$tables_result = $conn->query("SHOW TABLES");
if ($tables_result) {
    echo "<!-- Tables in database: -->";
    while ($table_row = $tables_result->fetch_array()) {
        echo "Table: " . $table_row[0] . "";
    }
} else {
    echo "Could not fetch tables";
}

// DEBUG: Check products table structure
$products_structure = $conn->query("DESCRIBE products");
if ($products_structure) {
    echo "<!-- Products table structure: -->";
    while ($col = $products_structure->fetch_assoc()) {
        echo "Column: " . $col['Field'] . " Type: " . $col['Type'] . "";
    }
} else {
    echo " Products table doesn't exist or error describing it";
}

// DEBUG: Check farmers table structure  
$farmers_structure = $conn->query("DESCRIBE farmers");
if ($farmers_structure) {
    echo " Farmers table structure: ";
    while ($col = $farmers_structure->fetch_assoc()) {
        echo "Column: " . $col['Field'] . " Type: " . $col['Type'] . "";
    }
} else {
    echo "Farmers table doesn't exist or error describing it";
}

// DEBUG: Check actual products data
$debug_products = $conn->query("SELECT COUNT(*) as count FROM products");
if ($debug_products) {
    $count_row = $debug_products->fetch_assoc();
    echo " Total products in database: " . $count_row['count'] . "";
    
    // Show sample products
    $sample_products = $conn->query("SELECT id, name, farmer_id, status, stock_quantity FROM products");
    if ($sample_products && $sample_products->num_rows > 0) {
        echo "<!-- Sample products: --> ";
        while ($product = $sample_products->fetch_assoc()) {
            echo "Product: ID=" . $product['id'] . " Name=" . $product['name'] . " FarmerID=" . $product['farmer_id'] . " Status=" . $product['status'] . " Stock=" . $product['stock_quantity'];
        }
    }
} else {
    echo "<!-- Could not count products -->";
}

