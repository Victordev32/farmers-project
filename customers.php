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

// Fetch customers with their order counts
// Your existing $customers array code stays the same  
$customers = [];

// Just modify the SQL query:
// Replace the customers query with:
$sql = "SELECT c.*, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_spent
        FROM customers c 
        LEFT JOIN orders o ON c.id = o.customer_id AND o.farmer_id = ?
        WHERE c.farmer_id = ?
        GROUP BY c.id 
        ORDER BY c.created_at DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $farmer_id, $farmer_id);
$stmt->execute();
$result = $stmt->get_result();

$customers = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}

// Your existing foreach loop stays exactly the same


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Same CSS structure as products.php */
        .customer-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: var(--white);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-green);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }
        
        .customer-actions {
            display: flex;
            gap: 5px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Farmers Hub</h2>
                <p>Dashboard</p>
            </div>
            <div class="sidebar-menu">
                <ul>
                    <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                    <li><a href="products.php"><i class="fas fa-seedling"></i> <span>Products</span></a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a></li>
                    <li class="active"><a href="customers.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
                    <li><a href="analytics.php"><i class="fas fa-chart-line"></i> <span>Analytics</span></a></li>
                    <li><a href="settings.php"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <h1>Customers Management</h1>
                </div>
                 <?php include "account.php"?>
            </div>
            
            <!-- Content Area -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Your Customers</div>
                </div>
                
                <!-- Customer Stats -->
                <div class="customer-stats">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($customers); ?></div>
                        <div class="stat-label">Total Customers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php 
                                $active_customers = array_filter($customers, function($customer) {
                                    return $customer['order_count'] > 0;
                                });
                                echo count($active_customers);
                            ?>
                        </div>
                        <div class="stat-label">Active Customers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php
                                $total_revenue = array_sum(array_column($customers, 'total_spent'));
                                echo '$' . number_format($total_revenue, 2);
                            ?>
                        </div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
                
                <div class="data-container">
                    <div class="data-header">
                        <div class="data-title">All Customers</div>
                    </div>
                    
                    <?php if (count($customers) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Contact</th>
                                    <th>Orders</th>
                                    <th>Total Spent</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($customer['name']); ?></div>
                                            <small style="color: #666;">ID: #<?php echo $customer['id']; ?></small>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($customer['email']); ?></div>
                                            <small style="color: #666;"><?php echo htmlspecialchars($customer['phone']); ?></small>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600; color: var(--primary-green);">
                                                <?php echo $customer['order_count']; ?> orders
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600;">
                                                $<?php echo number_format($customer['total_spent'], 2); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></td>
                                        <td>
                                            <div class="customer-actions">
                                                <!-- <a href="customer_details.php?id=<?php echo $customer['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View
                                                </a> -->
                                                <a href="mailto:<?php echo $customer['email']; ?>" class="btn btn-secondary btn-sm">
                                                    <i class="fas fa-envelope"></i> Email
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <h3>No Customers Found</h3>
                            <p>You haven't registered any customers yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>