<?php
// Database configuration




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



// Fetch analytics data
$monthly_revenue = [];
$top_products = [];
$category_stats = [];

// Monthly revenue
$sql = "SELECT 
    DATE_FORMAT(order_date, '%Y-%m') as month,
    SUM(total_amount) as revenue
    FROM orders 
    WHERE status = 'completed' AND farmer_id = $farmer_id
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY month ASC
    LIMIT 6";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $monthly_revenue[] = $row;
    }
}

// Top products
$sql = "SELECT p.name, p.category, COUNT(oi.id) as sales_count
        FROM products p
        WHERE farmer_id=$farmer_id
        LEFT JOIN order_items oi ON p.id = oi.product_id
        GROUP BY p.id
        ORDER BY sales_count DESC
        LIMIT 5";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $top_products[] = $row;
    }
}

// Category stats
$sql = "SELECT category, COUNT(*) as product_count 
        FROM products 
        WHERE farmer_id = $farmer_id
        GROUP BY category 
        ORDER BY product_count DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $category_stats[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   
   <link rel="stylesheet" href="style.css"><style>
        .analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-placeholder {
            background-color: #f9f9f9;
            border: 2px dashed #ddd;
            border-radius: 8px;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            font-size: 1.1rem;
        }
        
        .stats-grid {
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
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background-color: #e0e0e0;
            border-radius: 4px;
            margin: 10px 0;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background-color: var(--primary-green);
            border-radius: 4px;
        }
    
.chart-container {
    background-color: var(--white);
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
                    <li><a href="customers.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
                    <li class="active"><a href="analytics.php"><i class="fas fa-chart-line"></i> <span>Analytics</span></a></li>
                    <li><a href="settings.php"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
             
            
            <!-- Content Area -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Farm Performance Analytics</div>
                
                <?php include "account.php"?>
            
                </div>
                
                <!-- Stats Overview -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php
                                $total_revenue = array_sum(array_column($monthly_revenue, 'revenue'));
                                echo '$' . number_format($total_revenue, 2);
                            ?>
                        </div>
                        <div class="stat-label">Total Revenue (6 months)</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($top_products); ?></div>
                        <div class="stat-label">Top Performing Products</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($category_stats); ?></div>
                        <div class="stat-label">Product Categories</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php
                                $avg_monthly = $total_revenue / max(1, count($monthly_revenue));
                                echo '$' . number_format($avg_monthly, 2);
                            ?>
                        </div>
                        <div class="stat-label">Avg Monthly Revenue</div>
                    </div>
                </div>
                
                <!-- Charts Section -->
                <div class="analytics-grid">
                    <div class="data-container">
                        <div class="data-header">
                            <div class="data-title">Revenue Trend (Last 6 Months)</div>
                        </div>
            <div style="height: 300px; padding: 10px;">
    <canvas id="revenueChart"></canvas>
</div>
<div style="height: 300px; padding: 10px; margin-top: 20px;">
    <canvas id="categoryChart"></canvas>
</div>
                    </div>
                    
                    <div class="data-container">
                        <div class="data-header">
                            <div class="data-title">Top Products</div>
                        </div>
                        <div style="padding: 10px 0;">
                            <?php foreach ($top_products as $product): ?>
                                <div style="margin-bottom: 15px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div style="font-size: 0.9rem; color: #666;"><?php echo ucfirst($product['category']); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--primary-green); margin-top: 5px;">
                                        <?php echo $product['sales_count']; ?> sales
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Category Distribution -->
                <div class="data-container">
                    <div class="data-header">
                        <div class="data-title">Product Categories Distribution</div>
                    </div>
                    <div style="padding: 20px 0;">
                        <?php foreach ($category_stats as $category): ?>
                            <div style="margin-bottom: 15px;">
                                <div style="display: flex; justify-content: between; margin-bottom: 5px;">
                                    <span style="font-weight: 600; text-transform: capitalize;"><?php echo $category['category']; ?></span>
                                    <span><?php echo $category['product_count']; ?> products</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($category['product_count'] / max(1, array_sum(array_column($category_stats, 'product_count'))) * 100); ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Add this in the head section after font-awesome -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    
    // Prepare chart data from PHP
    const months = <?php echo json_encode(array_map(function($item) { 
        return date('M Y', strtotime($item['month'])); 
    }, $monthly_revenue)); ?>;
    
    const revenues = <?php echo json_encode(array_map(function($item) { 
        return floatval($item['revenue']); 
    }, $monthly_revenue)); ?>;
    
    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: months.reverse(), // Show oldest to newest
            datasets: [{
                label: 'Monthly Revenue ($)',
                data: revenues.reverse(),
                borderColor: '#2e7d32',
                backgroundColor: 'rgba(46, 125, 50, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Revenue Trend'
                },
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
});
</script>
<script>
// Category Distribution Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');

// Prepare category data from PHP
const categories = <?php echo json_encode(array_map(function($item) { 
    return ucfirst($item['category']); 
}, $category_stats)); ?>;

const productCounts = <?php echo json_encode(array_map(function($item) { 
    return intval($item['product_count']); 
}, $category_stats)); ?>;

const categoryChart = new Chart(categoryCtx, {
    type: 'bar',
    data: {
        labels: categories,
        datasets: [{
            label: 'Number of Products',
            data: productCounts,
            backgroundColor: [
                '#2e7d32', '#4caf50', '#81c784', '#a5d6a7', '#c8e6c9',
                '#1b5e20', '#388e3c', '#66bb6a', '#43a047'
            ],
            borderColor: '#1b5e20',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            title: {
                display: true,
                text: 'Products by Category'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
</script>
</body>
</html>