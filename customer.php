<?php
// Database connection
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

// Handle order processing
// Handle order processing - INCLUDING PHONE FIELD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    // Process the order
    $customer_name = $_POST['customer_name'] ?? '';
     $customer_email = $_POST['customer_email'] ?? '';
    $delivery_address = $_POST['delivery_address'] ?? '';
    $city = $_POST['city'] ?? '';
    $zip_code = $_POST['zip_code'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $phone = $_POST['phone'] ?? ''; // ADD PHONE FIELD
    $cart_data = json_decode($_POST['cart_data'] ?? '[]', true);
    
    // Calculate total
    $subtotal = 0;
    foreach ($cart_data as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    $delivery_fee = 5.00;
    $total_amount = $subtotal + $delivery_fee;
    
    try {
        // Start transaction
        $conn->begin_transaction();
        
        // Get farmer_id from the first product in cart
        $first_product_id = intval($cart_data[0]['id']);
        $farmer_query = $conn->query("SELECT farmer_id FROM products WHERE id = $first_product_id");
        if ($farmer_query && $farmer_query->num_rows > 0) {
            $farmer_row = $farmer_query->fetch_assoc();
            $farmer_id = $farmer_row['farmer_id'];
        } else {
            $farmer_id = 1; // Default farmer if not found
        }
        
        // 1. INSERT INTO CUSTOMERS TABLE (INCLUDING PHONE)
        $customer_sql = "INSERT INTO customers (farmer_id, name,email, address, phone, created_at) 
                        VALUES ($farmer_id, 
                                '" . $conn->real_escape_string($customer_name) . "', 
                                '" . $conn->real_escape_string($customer_email) . "', 
                                '" . $conn->real_escape_string($delivery_address . ', ' . $city . ' ' . $zip_code) . "', 
                                '" . $conn->real_escape_string($phone) . "',
                                NOW())";
        
        if (!$conn->query($customer_sql)) {
            throw new Exception("Failed to insert customer: " . $conn->error);
        }
        $customer_id = $conn->insert_id;
        
        // 2. INSERT INTO ORDERS TABLE 
        $order_sql = "INSERT INTO orders (farmer_id, customer_id, total_amount, status, delivery_address, order_date) 
                     VALUES ($farmer_id, $customer_id, $total_amount, 'pending', 
                             '" . $conn->real_escape_string($delivery_address . ', ' . $city . ' ' . $zip_code) . "', 
                             NOW())";
        
        if (!$conn->query($order_sql)) {
            throw new Exception("Failed to insert order: " . $conn->error);
        }
        $order_id = $conn->insert_id;
        
        // 3. INSERT INTO ORDER_ITEMS TABLE
        $conn->query("CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // 4. INSERT ORDER ITEMS AND UPDATE PRODUCT INVENTORY
        foreach ($cart_data as $item) {
            // Insert into order_items
            $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price,total_price) 
                        VALUES ($order_id, " . intval($item['id']) . ", " . intval($item['quantity']) . ", " . floatval($item['price']) . ",".floatval($item['price'])*intval($item['quantity']).")";
            
            if (!$conn->query($item_sql)) {
                throw new Exception("Failed to insert order item: " . $conn->error);
            }
            
            // Update products inventory
            $update_sql = "UPDATE products SET stock_quantity = stock_quantity - " . intval($item['quantity']) . " 
                          WHERE id = " . intval($item['id']);
            
            if (!$conn->query($update_sql)) {
                throw new Exception("Failed to update product stock: " . $conn->error);
            }
        }
        
        // Commit transaction
        $conn->commit();
        $order_success = true;
        $order_message = "Order placed successfully! Order ID: #" . $order_id;
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $order_success = false;
        $order_message = "Error processing order: " . $e->getMessage();
    }
}

// Flexible product query that works with different database structures
$products = [];
$total_products = 0;

// Try multiple query approaches
$query_attempts = [
    // Try the ideal query first
    "SELECT p.*, f.farm_name, f.name 
     FROM products p 
     JOIN farmers f ON p.farmer_id = f.id 
     WHERE (p.status = 'available' OR p.status IS NULL) 
     AND (p.stock_quantity > 0 OR p.stock_quantity IS NULL)
     ORDER BY p.id DESC",
    
    // Try without stock and status checks
    "SELECT p.*, f.farm_name, f.name 
     FROM products p 
     JOIN farmers f ON p.farmer_id = f.id 
     ORDER BY p.id DESC",
    
    // Try just basic products
    "SELECT * FROM products WHERE status = 'available' OR status IS NULL ORDER BY id DESC",
    
    // Last resort - get all products
    "SELECT * FROM products ORDER BY id DESC"
];

foreach ($query_attempts as $products_sql) {
    $products_result = $conn->query($products_sql);
    if ($products_result !== false && $products_result->num_rows > 0) {
        while($row = $products_result->fetch_assoc()) {
            // Ensure all required fields have default values
            $row['stock_quantity'] = $row['stock_quantity'] ?? 10;
            $row['status'] = $row['status'] ?? 'available';
            $row['unit'] = $row['unit'] ?? 'per item';
            $row['image'] = $row['image'] ?? 'uploads/products/placehoder.jpg';
            $row['farm_name'] = $row['farm_name'] ?? 'Local Farm';
            $row['name'] = $row['name'] ?? 'Local Farmer';
            
            $products[] = $row;
        }
        $total_products = count($products);
        break;
    }
}

// If still no products, check if tables exist
if ($total_products === 0) {
    $tables_check = $conn->query("SHOW TABLES LIKE 'products'");
    if ($tables_check->num_rows === 0) {
        // Create basic tables if they don't exist
        $conn->query("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            farmer_id INT DEFAULT 1,
            stock_quantity INT DEFAULT 10,
            unit VARCHAR(50) DEFAULT 'per item',
            status VARCHAR(20) DEFAULT 'available',
            image_url VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $conn->query("CREATE TABLE IF NOT EXISTS farmers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            farm_name VARCHAR(255) NOT NULL,
            farmer_name VARCHAR(255) NOT NULL
        )");
        
        // Insert sample farmer
        $conn->query("INSERT IGNORE INTO farmers (id, farm_name, farmer_name) VALUES (1, 'Local Farm', 'Local Farmer')");
        
        // Insert sample products
        $conn->query("INSERT IGNORE INTO products (id, name, description, price, farmer_id, image_url) VALUES 
            (1, 'Organic Tomatoes', 'Fresh, vine-ripened organic tomatoes', 4.99, 1, 'https://images.unsplash.com/photo-1546470427-e212b7d31075?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'),
            (2, 'Honeycrisp Apples', 'Crisp and sweet apples', 3.49, 1, 'https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'),
            (3, 'Farm Fresh Eggs', 'Free-range eggs from pasture-raised chickens', 6.99, 1, 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80')
        ");
        
        // Reload products
        $products_result = $conn->query("SELECT * FROM products");
        if ($products_result && $products_result->num_rows > 0) {
            while($row = $products_result->fetch_assoc()) {
                $row['name'] = 'Local Farm';
                $row['name'] = 'Local Farmer';
                $products[] = $row;
            }
            $total_products = count($products);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Hub - Fresh from Local Farms</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #2e7d32;
            --light-green: #4caf50;
            --dark-green: #1b5e20;
            --white: #ffffff;
            --light-gray: #f5f5f5;
            --medium-gray: #e0e0e0;
            --dark-gray: #424242;
            --black: #212121;
            --accent: #ff9800;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: var(--black);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-green);
            text-decoration: none;
        }

        .logo i {
            font-size: 28px;
        }

        .search-bar {
            display: flex;
            flex: 1;
            max-width: 500px;
            margin: 0 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius) 0 0 var(--radius);
            font-size: 16px;
        }

        .search-bar button {
            background-color: var(--primary-green);
            color: var(--white);
            border: none;
            padding: 0 20px;
            border-radius: 0 var(--radius) var(--radius) 0;
            cursor: pointer;
            font-weight: 600;
        }

        .user-actions {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-link {
            color: var(--dark-gray);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: var(--primary-green);
        }

        .cart-icon {
            position: relative;
            cursor: pointer;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--accent);
            color: var(--white);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 80px 0;
            text-align: center;
            margin-bottom: 40px;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto 30px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        .btn-primary {
            background-color: var(--primary-green);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--dark-green);
        }

        .categories {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            overflow-x: auto;
            padding: 10px 0;
        }

        .category {
            background-color: var(--white);
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            white-space: nowrap;
            box-shadow: var(--shadow);
            transition: all 0.3s;
        }

        .category.active {
            background-color: var(--primary-green);
            color: var(--white);
        }

        .products-section {
            padding: 20px 0 40px;
        }

        .section-title {
            margin-bottom: 30px;
            font-size: 28px;
            color: var(--primary-green);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .product-card {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .product-image {
            height: 200px;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .farmer-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: var(--primary-green);
            color: var(--white);
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent);
            color: var(--white);
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .product-farmer {
            color: var(--dark-gray);
            font-size: 14px;
            margin-bottom: 10px;
        }

        .product-description {
            color: var(--dark-gray);
            font-size: 14px;
            margin-bottom: 15px;
            height: 60px;
            overflow: hidden;
        }

        .product-price {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary-green);
            margin-bottom: 15px;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .btn-primary {
            background-color: var(--primary-green);
            color: var(--white);
            flex: 2;
        }

        .btn-primary:hover {
            background-color: var(--dark-green);
        }

        .btn-primary:disabled {
            background-color: var(--medium-gray);
            cursor: not-allowed;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary-green);
            color: var(--primary-green);
            flex: 1;
        }

        .btn-outline:hover {
            background-color: var(--primary-green);
            color: var(--white);
        }

        .cart-container {
            position: fixed;
            top: 0;
            right: -400px;
            width: 380px;
            height: 100vh;
            background-color: var(--white);
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
            transition: right 0.3s ease;
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }

        .cart-container.active {
            right: 0;
        }

        .cart-header {
            padding: 20px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-header h2 {
            font-size: 20px;
        }

        .close-cart {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--dark-gray);
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .cart-item {
            display: flex;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .cart-item-image {
            width: 80px;
            height: 80px;
            background-color: #f8f9fa;
            border-radius: 4px;
            margin-right: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .cart-item-farmer {
            font-size: 12px;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .cart-item-price {
            color: var(--primary-green);
            font-weight: bold;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            margin-top: 5px;
        }

        .quantity-btn {
            width: 25px;
            height: 25px;
            background-color: #f1f1f1;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .quantity-input {
            width: 40px;
            text-align: center;
            margin: 0 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 2px;
        }

        .remove-item {
            color: var(--accent);
            background: none;
            border: none;
            cursor: pointer;
            margin-left: 10px;
        }

        .cart-summary {
            padding: 20px;
            border-top: 1px solid var(--medium-gray);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .summary-total {
            font-weight: bold;
            font-size: 18px;
            border-top: 1px solid var(--medium-gray);
            padding-top: 10px;
            margin-top: 10px;
        }

        .checkout-btn {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-green);
            color: var(--white);
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 15px;
        }

        .checkout-btn:hover {
            background-color: var(--dark-green);
        }

        .checkout-btn:disabled {
            background-color: var(--medium-gray);
            cursor: not-allowed;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background-color: var(--white);
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: 4px;
            font-size: 16px;
        }

        .payment-methods {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }

        .payment-method {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: 4px;
            cursor: pointer;
        }

        .payment-method.active {
            border-color: var(--primary-green);
            background-color: #e8f5e9;
        }

        .receipt {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: var(--radius);
            margin-top: 20px;
        }

        .receipt-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .receipt-total {
            border-top: 1px solid var(--medium-gray);
            padding-top: 10px;
            margin-top: 10px;
            font-weight: bold;
            font-size: 18px;
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .overlay.active {
            display: block;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 4px;
            box-shadow: var(--shadow);
            z-index: 3000;
            transition: transform 0.3s ease;
        }

        .notification.success {
            background-color: var(--primary-green);
            color: white;
        }

        .notification.error {
            background-color: #f44336;
            color: white;
        }

        footer {
            background-color: var(--dark-green);
            color: var(--white);
            padding: 40px 0;
            margin-top: 60px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }

        .footer-section h3 {
            margin-bottom: 20px;
            font-size: 18px;
        }

        .footer-section a {
            color: var(--light-gray);
            text-decoration: none;
            display: block;
            margin-bottom: 10px;
        }

        .footer-section a:hover {
            color: var(--white);
        }

        .copyright {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            .search-bar {
                max-width: 100%;
                margin: 0;
                width: 100%;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }

            .cart-container {
                width: 100%;
                right: -100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="#" class="logo">
                    <i class="fas fa-seedling"></i>
                    <span>Farmers Hub</span>
                </a>
                <div class="search-bar">
                    <input type="text" placeholder="Search fresh produce...">
                    <button><i class="fas fa-search"></i> Search</button>
                </div>
                <div class="user-actions">
                    <a href="index.php" class="nav-link"><i class="fas fa-tractor"></i> Farmer Portal</a>
                    <a href="user/login.php" class="nav-link"><i class="fas fa-user"></i> Sign In</a>
                    <div class="cart-icon" id="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cart-count">0</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1>Fresh From Local Farms</h1>
            <p>Discover the finest produce directly from farmers in your community. Support local agriculture while enjoying the freshest ingredients.</p>
            <button class="btn btn-primary">Shop Seasonal Produce</button>
        </div>
    </section>

    <main class="container">
        <div class="categories">
            <div class="category active">All Products</div>
            <div class="category">Vegetables</div>
            <div class="category">Fruits</div>
            <div class="category">Dairy & Eggs</div>
            <div class="category">Grains</div>
            <div class="category">Meat & Poultry</div>
            <div class="category">Herbs</div>
            <div class="category">Honey</div>
        </div>

        <section class="products-section">
            <h2 class="section-title">
                Fresh From Our Farmers
                <span id="products-count"><?php echo $total_products; ?> products</span>
            </h2>
            <div class="products-grid" id="products-grid">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php 
        // If image_url is a filename only, prepend uploads/products path
        if (!empty($product['image']) && strpos($product['image'], 'http') === false) {
            // It's a local file, prepend the uploads path
            echo  $product['image'];
        } else {
            // It's already a full URL or empty, use as is or default
            echo $product['image'] ?: 'https://images.unsplash.com/photo-1546470427-e212b7d31075?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80';
        }
    ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <div class="farmer-badge"><?php echo htmlspecialchars($product['farm_name']); ?></div>
                                <div class="stock-badge">Stock: <?php echo $product['stock_quantity']; ?></div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="product-farmer">By <?php echo htmlspecialchars($product['name']); ?> - <?php echo htmlspecialchars($product['name']); ?></div>
                                <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                <div class="product-price">$<?php echo number_format($product['price'], 2); ?> <small><?php echo htmlspecialchars($product['unit']); ?></small></div>
                                <div class="product-actions">
                                    <button class="btn btn-outline details-btn" 
                                            data-id="<?php echo $product['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                            data-farmer="<?php echo htmlspecialchars($product['name']); ?>"
                                            data-price="<?php echo $product['price']; ?>"
                                            data-unit="<?php echo htmlspecialchars($product['unit']); ?>"
                                            data-description="<?php echo htmlspecialchars($product['description']); ?>">
                                        <i class="fas fa-info-circle"></i> Details
                                    </button>
                                    <button class="btn btn-primary add-to-cart-btn" 
                                            data-id="<?php echo $product['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                            data-farmer="<?php echo htmlspecialchars($product['farm_name']); ?>"
                                            data-price="<?php echo $product['price']; ?>"
                                            data-image="<?php echo $product['image_url']; ?>"
                                            data-unit="<?php echo htmlspecialchars($product['unit']); ?>"
                                            data-stock="<?php echo $product['stock_quantity']; ?>">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                        <h3>No products available</h3>
                        <p>The system will automatically create sample products if none exist.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div class="cart-container" id="cart">
        <div class="cart-header">
            <h2>Your Cart</h2>
            <button class="close-cart" id="close-cart">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cart-items" id="cart-items">
        </div>
        <div class="cart-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span id="cart-subtotal">$0.00</span>
            </div>
            <div class="summary-row">
                <span>Delivery:</span>
                <span id="cart-delivery">$5.00</span>
            </div>
            <div class="summary-row summary-total">
                <span>Total:</span>
                <span id="cart-total">$0.00</span>
            </div>
            <button class="checkout-btn" id="checkout-btn" disabled>Proceed to Checkout</button>
        </div>
    </div>

    <div class="modal" id="checkout-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Checkout</h2>
                <button class="close-cart" id="close-modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <h3>Order Summary</h3>
                <div class="receipt" id="receipt-summary">
                </div>
                
                <form id="checkout-form" method="POST">
                    <input type="hidden" name="action" value="place_order">
                    <input type="hidden" name="cart_data" id="cart-data">
                    
                    <h3 style="margin-top: 20px;">Delivery Information</h3>
                    <div class="form-group">
                        <label for="delivery-name">Full Name *</label>
                        <input type="text" id="delivery-name" name="customer_name" class="form-control" placeholder="John Doe" required>
                    </div>
                    <div class="form-group">
                        <label for="delivery-email">Email address*</label>
                        <input type="email" id="delivery-email" name="customer_email" class="form-control" placeholder="example@gmail.com" required>
                    </div>
                    <div class="form-group">
    <label for="delivery-phone">Phone Number *</label>
    <input type="tel" id="delivery-phone" name="phone" class="form-control" placeholder="(555) 123-4567" required>
</div>
                    <div class="form-group">
                        <label for="delivery-address">Delivery Address *</label>
                        <input type="text" id="delivery-address" name="delivery_address" class="form-control" placeholder="123 Main Street" required>
                    </div>
                    
                    <div class="form-group" style="display: flex; gap: 10px;">
                        <div style="flex: 1;">
                            <label for="delivery-city">City *</label>
                            <input type="text" id="delivery-city" name="city" class="form-control" placeholder="City" required>
                        </div>
                        <div style="flex: 1;">
                            <label for="delivery-zip">ZIP Code *</label>
                            <input type="text" id="delivery-zip" name="zip_code" class="form-control" placeholder="12345" required>
                        </div>
                    </div>
                    
                    <h3 style="margin-top: 20px;">Payment Information</h3>
                    <div class="payment-methods">
                        <div class="payment-method active" data-method="credit_card">
                            <i class="fab fa-cc-visa"></i> Credit Card
                        </div>
                        <div class="payment-method" data-method="paypal">
                            <i class="fab fa-cc-paypal"></i> PayPal
                        </div>
                        <div class="payment-method" data-method="cash">
                            <i class="fas fa-money-bill-wave"></i> Cash on Delivery
                        </div>
                    </div>
                    <input type="hidden" id="payment-method" name="payment_method" value="credit_card">
                    
                    <div id="credit-card-fields">
                        <div class="form-group">
                            <label for="card-name">Name on Card</label>
                            <input type="text" id="card-name" class="form-control" placeholder="John Doe">
                        </div>
                        <div class="form-group">
                            <label for="card-number">Card Number</label>
                            <input type="text" id="card-number" class="form-control" placeholder="1234 5678 9012 3456">
                        </div>
                        <div class="form-group" style="display: flex; gap: 10px;">
                            <div style="flex: 1;">
                                <label for="card-expiry">Expiry Date</label>
                                <input type="text" id="card-expiry" class="form-control" placeholder="MM/YY">
                            </div>
                            <div style="flex: 1;">
                                <label for="card-cvc">CVC</label>
                                <input type="text" id="card-cvc" class="form-control" placeholder="123">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="checkout-btn" id="confirm-purchase" style="margin-top: 20px;">Complete Order</button>
                </form>
            </div>
        </div>
    </div>

    <div class="overlay" id="overlay"></div>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Farmers Hub</h3>
                    <p>Connecting local farmers directly with consumers for the freshest produce possible.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="farmers_dashboard.php">Farmer Portal</a>
                    <a href="#">Our Farmers</a>
                    <a href="#">Delivery Information</a>
                    <a href="#">FAQ</a>
                </div>
                <div class="footer-section">
                    <h3>Customer Service</h3>
                    <a href="#">Contact Us</a>
                    <a href="#">Returns & Refunds</a>
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
                <div class="footer-section">
                    <h3>Connect With Us</h3>
                    <a href="#"><i class="fab fa-facebook"></i> Facebook</a>
                    <a href="#"><i class="fab fa-instagram"></i> Instagram</a>
                    <a href="#"><i class="fab fa-twitter"></i> Twitter</a>
                </div>
            </div>
            <div class="copyright">
                <p>&copy; 2025 Farmers Hub. All rights reserved.</p>
            </div>
        </div>
    </footer>
    <script>
    let cart = [];
    const cartIcon = document.getElementById('cart-icon');
    const cartContainer = document.getElementById('cart');
    const closeCart = document.getElementById('close-cart');
    const cartItems = document.getElementById('cart-items');
    const cartCount = document.getElementById('cart-count');
    const cartSubtotal = document.getElementById('cart-subtotal');
    const cartDelivery = document.getElementById('cart-delivery');
    const cartTotal = document.getElementById('cart-total');
    const checkoutBtn = document.getElementById('checkout-btn');
    const checkoutModal = document.getElementById('checkout-modal');
    const closeModal = document.getElementById('close-modal');
    const overlay = document.getElementById('overlay');
    const confirmPurchase = document.getElementById('confirm-purchase');
    const receiptSummary = document.getElementById('receipt-summary');
    const checkoutForm = document.getElementById('checkout-form');
    const cartDataInput = document.getElementById('cart-data');
    const creditCardFields = document.getElementById('credit-card-fields');
    const paymentMethods = document.querySelectorAll('.payment-method');

    document.addEventListener('DOMContentLoaded', function() {
        updateCart();
        setupEventListeners();
        setupCategoryFilters();
        
        <?php if (isset($order_success)): ?>
            showNotification("<?php echo $order_message; ?>", <?php echo $order_success ? 'true' : 'false'; ?>);
            <?php if ($order_success): ?>
                cart = [];
                updateCart();
            <?php endif; ?>
        <?php endif; ?>
    });

    function setupEventListeners() {
        cartIcon.addEventListener('click', openCart);
        closeCart.addEventListener('click', closeCartFunc);
        checkoutBtn.addEventListener('click', openCheckoutModal);
        closeModal.addEventListener('click', closeCheckoutModal);
        overlay.addEventListener('click', closeAll);

        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                const productName = this.getAttribute('data-name');
                const productFarmer = this.getAttribute('data-farmer');
                const productPrice = parseFloat(this.getAttribute('data-price'));
                const productImage = this.getAttribute('data-image');
                const productUnit = this.getAttribute('data-unit');
                const productStock = parseInt(this.getAttribute('data-stock'));
                
                addToCart({
                    id: productId,
                    name: productName,
                    farmer: productFarmer,
                    price: productPrice,
                    image: productImage,
                    unit: productUnit,
                    stock: productStock
                });
            });
        });

        document.querySelectorAll('.details-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                const productName = this.getAttribute('data-name');
                const productFarmer = this.getAttribute('data-farmer');
                const productPrice = this.getAttribute('data-price');
                const productUnit = this.getAttribute('data-unit');
                const productDescription = this.getAttribute('data-description');
                
                showProductDetails(productId, productName, productFarmer, productPrice, productUnit, productDescription);
            });
        });

        paymentMethods.forEach(method => {
            method.addEventListener('click', function() {
                paymentMethods.forEach(m => m.classList.remove('active'));
                this.classList.add('active');
                
                const method = this.getAttribute('data-method');
                document.getElementById('payment-method').value = method;
                
                if (method === 'credit_card') {
                    creditCardFields.style.display = 'block';
                } else {
                    creditCardFields.style.display = 'none';
                }
            });
        });

        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            completePurchase();
        });
    }

    function setupCategoryFilters() {
        const categories = document.querySelectorAll('.category');
        categories.forEach(category => {
            category.addEventListener('click', function() {
                categories.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                
                const categoryName = this.textContent.toLowerCase();
                filterProducts(categoryName);
            });
        });
    }

    function filterProducts(category) {
        const productCards = document.querySelectorAll('.product-card');
        let visibleCount = 0;
        
        productCards.forEach(card => {
            const productText = card.textContent.toLowerCase();
            
            if (category === 'all products') {
                card.style.display = 'block';
                visibleCount++;
            } else {
                if (productText.includes(category) || 
                    (category === 'dairy & eggs' && (productText.includes('dairy') || productText.includes('egg'))) ||
                    (category === 'meat & poultry' && (productText.includes('meat') || productText.includes('beef') || productText.includes('poultry')))) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            }
        });
        
        document.getElementById('products-count').textContent = visibleCount + ' products';
    }

    function addToCart(product) {
        const existingItem = cart.find(item => item.id === product.id);

        if (existingItem) {
            if (existingItem.quantity >= product.stock) {
                showNotification(`Only ${product.stock} ${product.name} available in stock!`, false);
                return;
            }
            existingItem.quantity += 1;
        } else {
            if (product.stock < 1) {
                showNotification(`${product.name} is out of stock!`, false);
                return;
            }
            cart.push({
                id: product.id,
                name: product.name,
                farmer: product.farmer,
                price: product.price,
                image: product.image,
                unit: product.unit,
                stock: product.stock,
                quantity: 1
            });
        }

        updateCart();
        showNotification(`${product.name} added to cart!`, true);
    }

    function updateCart() {
        cartItems.innerHTML = '';
        let subtotal = 0;

        if (cart.length === 0) {
            cartItems.innerHTML = '<p style="text-align: center; padding: 20px;">Your cart is empty</p>';
            cartCount.textContent = '0';
            cartSubtotal.textContent = '$0.00';
            cartDelivery.textContent = '$5.00';
            cartTotal.textContent = '$0.00';
            checkoutBtn.disabled = true;
            return;
        }

        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;

            const cartItem = document.createElement('div');
            cartItem.className = 'cart-item';
            cartItem.innerHTML = `
                <div class="cart-item-image">
                    <img src="${item.image}" alt="${item.name}">
                </div>
                <div class="cart-item-details">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-farmer">By ${item.farmer}</div>
                    <div class="cart-item-price">$${item.price.toFixed(2)} ${item.unit}</div>
                    <div class="cart-item-quantity">
                        <button class="quantity-btn decrease-btn" data-id="${item.id}">-</button>
                        <input type="text" class="quantity-input" value="${item.quantity}" data-id="${item.id}">
                        <button class="quantity-btn increase-btn" data-id="${item.id}">+</button>
                        <button class="remove-item" data-id="${item.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            cartItems.appendChild(cartItem);
        });

        const delivery = 5.00;
        const total = subtotal + delivery;

        cartCount.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartSubtotal.textContent = `$${subtotal.toFixed(2)}`;
        cartDelivery.textContent = `$${delivery.toFixed(2)}`;
        cartTotal.textContent = `$${total.toFixed(2)}`;
        checkoutBtn.disabled = false;

        document.querySelectorAll('.decrease-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                updateQuantity(productId, -1);
            });
        });

        document.querySelectorAll('.increase-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                updateQuantity(productId, 1);
            });
        });

        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                removeFromCart(productId);
            });
        });

        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                const productId = this.getAttribute('data-id');
                const newQuantity = parseInt(this.value) || 1;
                setQuantity(productId, newQuantity);
            });
        });
    }

    function updateQuantity(productId, change) {
        const item = cart.find(item => item.id === productId);
        if (item) {
            const newQuantity = item.quantity + change;
            if (newQuantity < 1) {
                removeFromCart(productId);
                return;
            }
            if (newQuantity > item.stock) {
                showNotification(`Only ${item.stock} ${item.name} available in stock!`, false);
                return;
            }
            item.quantity = newQuantity;
            updateCart();
        }
    }

    function setQuantity(productId, quantity) {
        const item = cart.find(item => item.id === productId);
        if (item) {
            if (quantity < 1) {
                removeFromCart(productId);
                return;
            }
            if (quantity > item.stock) {
                showNotification(`Only ${item.stock} ${item.name} available in stock!`, false);
                return;
            }
            item.quantity = quantity;
            updateCart();
        }
    }

    function removeFromCart(productId) {
        cart = cart.filter(item => item.id !== productId);
        updateCart();
        showNotification('Item removed from cart', true);
    }

    function openCart() {
        cartContainer.classList.add('active');
        overlay.classList.add('active');
    }

    function closeCartFunc() {
        cartContainer.classList.remove('active');
        overlay.classList.remove('active');
    }

    function openCheckoutModal() {
        if (cart.length === 0) {
            showNotification('Your cart is empty!', false);
            return;
        }
        
        updateReceipt();
        checkoutModal.classList.add('active');
        overlay.classList.add('active');
    }

    function closeCheckoutModal() {
        checkoutModal.classList.remove('active');
        overlay.classList.remove('active');
    }

    function closeAll() {
        cartContainer.classList.remove('active');
        checkoutModal.classList.remove('active');
        overlay.classList.remove('active');
    }

    function updateReceipt() {
        let subtotal = 0;
        let receiptHTML = '';

        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            receiptHTML += `
                <div class="receipt-line">
                    <span>${item.name} x ${item.quantity}</span>
                    <span>$${itemTotal.toFixed(2)}</span>
                </div>
            `;
        });

        const delivery = 5.00;
        const total = subtotal + delivery;

        receiptHTML += `
            <div class="receipt-line">
                <span>Subtotal:</span>
                <span>$${subtotal.toFixed(2)}</span>
            </div>
            <div class="receipt-line">
                <span>Delivery:</span>
                <span>$${delivery.toFixed(2)}</span>
            </div>
            <div class="receipt-line receipt-total">
                <span>Total:</span>
                <span>$${total.toFixed(2)}</span>
            </div>
        `;

        receiptSummary.innerHTML = receiptHTML;
        cartDataInput.value = JSON.stringify(cart);
    }

    function completePurchase() {
        const form = document.getElementById('checkout-form');
        const requiredFields = form.querySelectorAll('[required]');
        let valid = true;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                valid = false;
                field.style.borderColor = '#f44336';
            } else {
                field.style.borderColor = '';
            }
        });

        if (!valid) {
            showNotification('Please fill in all required fields', false);
            return;
        }

        form.submit();
    }

    function showProductDetails(productId, productName, productFarmer, productPrice, productUnit, productDescription) {
        alert(`Product Details:\n\n${productName}\nBy: ${productFarmer}\nPrice: $${productPrice} ${productUnit}\n\n${productDescription}`);
    }

    function showNotification(message, isSuccess) {
        document.querySelectorAll('.notification').forEach(notification => {
            notification.remove();
        });

        const notification = document.createElement('div');
        notification.className = `notification ${isSuccess ? 'success' : 'error'}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 4px;
            box-shadow: var(--shadow);
            z-index: 3000;
            transition: transform 0.3s ease;
        `;
        notification.textContent = message;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 5000);
        }, 5000);
    }
</script>
   
</body>
</html>
<?php
$conn->close();
?>