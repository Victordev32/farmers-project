<?php
require_once 'session_checkup.php';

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

// Get current farmer ID from session
$farmer_id = $_SESSION['farmer_id'];


// Fetch dashboard data
$products_count = 0;
$orders_count = 0;
$customers_count = 0;
$total_balance = 0;
$recent_orders = [];
$top_products = [];

// Get counts
$sql = "SELECT 
    (SELECT COUNT(*) FROM products WHERE farmer_id = $farmer_id) as products_count,
    (SELECT COUNT(*) FROM orders WHERE farmer_id = $farmer_id) as orders_count,
    (SELECT COUNT(*) FROM customers WHERE farmer_id = $farmer_id) as customers_count,
    (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed' AND farmer_id = $farmer_id) as total_balance";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $products_count = $row['products_count'];
    $orders_count = $row['orders_count'];
    $customers_count = $row['customers_count'];
    $total_balance = $row['total_balance'];
}

// Get recent orders
$sql = "SELECT o.id, c.name as customer_name, o.total_amount, o.status, o.order_date 
        FROM orders o 
        JOIN customers c ON o.customer_id = c.id 
        WHERE o.farmer_id = $farmer_id
        ORDER BY o.order_date DESC 
        LIMIT 5";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $recent_orders[] = $row;
    }
}

// Get top products
$sql = "SELECT p.name, p.category, p.price, p.stock_quantity 
        FROM products p 
        WHERE id=$farmer_id
        ORDER BY p.stock_quantity ASC 
        LIMIT 5";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $top_products[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'?>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <h1>Farmers Dashboard</h1>
                </div>
               <?php include "account.php"?>
            </div> 
   
            <!-- Content Area -->
            <div class="content">
                <!-- Summary Cards -->
                <div class="dashboard-cards">
                    <div class="card products">
                        <div class="card-header">
                            <div class="card-title">Total Products</div>
                            <div class="card-icon">
                                <i class="fas fa-seedling"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $products_count; ?></div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 12% from last month
                        </div>
                    </div>
                    
                    <div class="card orders">
                        <div class="card-header">
                            <div class="card-title">Orders</div>
                            <div class="card-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $orders_count; ?></div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 5% from last week
                        </div>
                    </div>
                    
                    <div class="card customers">
                        <div class="card-header">
                            <div class="card-title">Customers</div>
                            <div class="card-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $customers_count; ?></div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 8% from last month
                        </div>
                    </div>
                    
                    <div class="card balance">
                        <div class="card-header">
                            <div class="card-title">Balance</div>
                            <div class="card-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                        <div class="card-value">$<?php echo number_format($total_balance, 2); ?></div>
                        <div class="card-change positive">
                            <i class="fas fa-arrow-up"></i> 15% from last quarter
                        </div>
                    </div>
                </div>
                
                <!-- Data Tables Section -->
                <div class="dashboard-data">
                    <div class="data-container">
                        <div class="data-header">
                            <div class="data-title">Recent Orders</div>
                            <div class="data-actions">
                                <select>
                                    <option>Last 7 Days</option>
                                    <option>Last 30 Days</option>
                                    <option>All Time</option>
                                </select>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recent_orders) > 0): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo $order['customer_name']; ?></td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td><span class="status <?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                            <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center;">No recent orders found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="data-container">
                        <div class="data-header">
                            <div class="data-title">Top Products</div>
                            <div class="data-actions">
                                <select>
                                    <option>This Month</option>
                                    <option>Last Month</option>
                                    <option>All Time</option>
                                </select>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($top_products) > 0): ?>
                                    <?php foreach ($top_products as $product): ?>
                                        <tr>
                                            <td><?php echo $product['name']; ?></td>
                                            <td><?php echo ucfirst($product['category']); ?></td>
                                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                                            <td><?php echo $product['stock_quantity']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center;">No products found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple JavaScript for interactivity
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar menu item click handler
            const menuItems = document.querySelectorAll('.sidebar-menu li');
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    // Remove active class from all items
                    menuItems.forEach(i => i.classList.remove('active'));
                    // Add active class to clicked item
                    this.classList.add('active');
                });
            });
            
            // Auto-refresh data every 30 seconds
            setInterval(() => {
                location.reload();
            }, 30000);
        });
    </script>
</body>
</html>