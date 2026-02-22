<?php
// process_order.php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "farmer_dashboard";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Get the POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

try {
    // Start transaction
    $conn->begin_transaction();
    
    // Insert order
    $order_sql = "INSERT INTO orders (customer_name, delivery_address, city, zip_code, payment_method, total_amount, status) 
                  VALUES (?, ?, ?, ?, ?, ?, 'pending')";
    $order_stmt = $conn->prepare($order_sql);
    
    // Calculate total
    $total = 5.00; // Delivery fee
    foreach ($input['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    $order_stmt->bind_param("sssssd", 
        $input['delivery_name'],
        $input['delivery_address'],
        $input['delivery_city'],
        $input['delivery_zip'],
        $input['payment_method'],
        $total
    );
    
    $order_stmt->execute();
    $order_id = $conn->insert_id;
    
    // Insert order items
    $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $item_stmt = $conn->prepare($item_sql);
    
    foreach ($input['cart'] as $item) {
        $item_stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
        $item_stmt->execute();
        
        // Update product inventory (optional)
        $update_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $item['quantity'], $item['id']);
        $update_stmt->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Order placed successfully', 'order_id' => $order_id]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error processing order: ' . $e->getMessage()]);
}

$conn->close();
?>