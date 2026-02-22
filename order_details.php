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

// Get order ID from URL parameter
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch order details with customer information
$order_sql = "SELECT o.*, c.name as customer_name, c.email, c.phone, c.address 
              FROM orders o 
              JOIN customers c ON o.customer_id = c.id 
              WHERE o.id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

// Fetch order items
$items_sql = "SELECT oi.*, p.name as product_name, p.category 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Farmers Hub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background-color: #2c3e50;
            color: white;
            padding: 20px;
            height: 100vh;
            position: fixed;
        }

        .sidebar h2 {
            margin-bottom: 30px;
            text-align: center;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin: 15px 0;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px;
            display: block;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: #34495e;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .card-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .card-body {
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .btn-primary {
            background-color: #3498db;
            color: white;
        }

        .btn-success {
            background-color: #27ae60;
            color: white;
        }

        .btn-warning {
            background-color: #f39c12;
            color: white;
        }

        .status-pending {
            color: #e74c3c;
            font-weight: bold;
        }

        .status-processing {
            color: #f39c12;
            font-weight: bold;
        }

        .status-completed {
            color: #27ae60;
            font-weight: bold;
        }

        .status-cancelled {
            color: #95a5a6;
            font-weight: bold;
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-group label {
            font-weight: bold;
            color: #666;
            display: block;
            margin-bottom: 5px;
        }

        .info-group span {
            color: #333;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .total-row {
            font-weight: bold;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Farmers Hub</h2>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="orders.php" class="active">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="analytics.php">Analytics</a></li>
            <li><a href="settings.php">Settings</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Order Details</h1>
            <a href="orders.php" class="btn btn-primary">← Back to Orders</a>
        </div>

        <?php if ($order): ?>
            <!-- Order Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Order Information</h3>
                </div>
                <div class="card-body">
                    <div class="order-info">
                        <div class="info-group">
                            <label>Order ID</label>
                            <span>#<?php echo $order['id']; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Order Date</label>
                            <span><?php echo date('M j, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                        <div class="info-group">
                            <label>Status</label>
                            <span class="status-<?php echo strtolower($order['status']); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="info-group">
                            <label>Total Amount</label>
                            <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Customer Information</h3>
                </div>
                <div class="card-body">
                    <div class="order-info">
                        <div class="info-group">
                            <label>Customer Name</label>
                            <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                        </div>
                        <div class="info-group">
                            <label>Email</label>
                            <span><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-group">
                            <label>Phone</label>
                            <span><?php echo htmlspecialchars($order['phone']); ?></span>
                        </div>
                        <div class="info-group">
                            <label>Delivery Address</label>
                            <span><?php echo htmlspecialchars($order['delivery_address'] ?: $order['address']); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card">
                <div class="card-header">
                    <h3>Order Items</h3>
                </div>
                <div class="card-body">
                    <?php if ($items_result->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                while ($item = $items_result->fetch_assoc()): 
                                    $subtotal += $item['total_price'];
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>$<?php echo number_format($item['unit_price'], 2); ?></td>
                                        <td>$<?php echo number_format($item['total_price'], 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="total-row">
                                    <td colspan="4" style="text-align: right;">Subtotal:</td>
                                    <td>$<?php echo number_format($subtotal, 2); ?></td>
                                </tr>
                                <?php if ($order['tax_rate'] > 0): ?>
                                    <tr class="total-row">
                                        <td colspan="4" style="text-align: right;">Tax (<?php echo $order['tax_rate']; ?>%):</td>
                                        <td>$<?php echo number_format($subtotal * ($order['tax_rate'] / 100), 2); ?></td>
                                    </tr>
                                <?php endif; ?>
                                <tr class="total-row">
                                    <td colspan="4" style="text-align: right;">Total Amount:</td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No items found for this order.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order Actions -->
            <div class="card">
                <div class="card-header">
                    <h3>Order Actions</h3>
                </div>
                <div class="card-body">
                    <div class="actions">
                        <?php if ($order['status'] == 'pending'): ?>
                            <a href="update_order.php?id=<?php echo $order['id']; ?>&status=processing" class="btn btn-warning">Mark as Processing</a>
                            <a href="update_order.php?id=<?php echo $order['id']; ?>&status=completed" class="btn btn-success">Mark as Completed</a>
                            <a href="update_order.php?id=<?php echo $order['id']; ?>&status=cancelled" class="btn btn-primary" style="background-color: #e74c3c;">Cancel Order</a>
                        <?php elseif ($order['status'] == 'processing'): ?>
                            <a href="update_order.php?id=<?php echo $order['id']; ?>&status=completed" class="btn btn-success">Mark as Completed</a>
                            <a href="update_order.php?id=<?php echo $order['id']; ?>&status=cancelled" class="btn btn-primary" style="background-color: #e74c3c;">Cancel Order</a>
                        <?php endif; ?>
                        <a href="mailto:<?php echo $order['email']; ?>?subject=Order%20#<?php echo $order['id']; ?>%20Update" class="btn btn-primary">Contact Customer</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <p>Order not found.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php $conn->close(); ?>
</body>
</html>