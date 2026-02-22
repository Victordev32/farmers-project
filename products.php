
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

// Handle product status updates
if (isset($_POST['update_status'])) {
    $product_id = $_POST['product_id'];
    $status = $_POST['update_status'];
    
    $sql = "UPDATE products SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $product_id);
    
    if ($stmt->execute()) {
        $success_message = "Product status updated successfully!";
    } else {
        $error_message = "Error updating product status: " . $conn->error;
    }
}

// Handle quick stock update
if (isset($_POST['update_stock'])) {
    $product_id = $_POST['product_id'];
    $stock_quantity = $_POST['stock_quantity'];
    
    // Auto-update status based on stock
    $new_status = $stock_quantity > 0 ? 'active' : 'inactive';
    
    $sql = "UPDATE products SET stock_quantity = ?, status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isi", $stock_quantity, $new_status, $product_id);
    
    if ($stmt->execute()) {
        $success_message = "Stock quantity updated successfully!";
    } else {
        $error_message = "Error updating stock: " . $conn->error;
    }
}

// Handle product deletion
if (isset($_POST['delete_product'])) {
    $product_id = $_POST['product_id'];
    
    $sql = "DELETE FROM products WHERE id = ? AND farmer_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $product_id,$farmer_id);
    
    if ($stmt->execute()) {
        $success_message = "Product deleted successfully!";
    } else {
        $error_message = "Error deleting product: " . $conn->error;
    }
}

// Fetch all products

// Your existing $products array code stays the same
$products = [];

// Just modify the SQL query:
$sql = "SELECT * FROM products WHERE farmer_id = $farmer_id ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row; // Your existing array structure
    }
}

$conn->close();


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php' ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <h1>Products Management</h1>
                </div>
               <?php  include "account.php"?>
            </div>
            
            <!-- Content Area -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Your Agricultural Products</div>
                    <a href="add_product.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                </div>
                
                <div class="data-container">
                    <div class="data-header">
                        <div class="data-title">All Products</div>
                    </div>
                    
                    <?php if (count($products) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Image</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock Quantity</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): 
                                    $stock_class = '';
                                    if ($product['stock_quantity'] == 0) {
                                        $stock_class = 'out-of-stock';
                                    } elseif ($product['stock_quantity'] < 10) {
                                        $stock_class = 'low-stock';
                                    } else {
                                        $stock_class = 'available';
                                    }
                                    
                                    $stock_bar_class = '';
                                    $stock_percentage = 0;
                                    if ($product['stock_quantity'] == 0) {
                                        $stock_bar_class = 'stock-low';
                                        $stock_percentage = 0;
                                    } elseif ($product['stock_quantity'] < 10) {
                                        $stock_bar_class = 'stock-low';
                                        $stock_percentage = ($product['stock_quantity'] / 10) * 100;
                                    } elseif ($product['stock_quantity'] < 50) {
                                        $stock_bar_class = 'stock-medium';
                                        $stock_percentage = ($product['stock_quantity'] / 50) * 100;
                                    } else {
                                        $stock_bar_class = 'stock-full';
                                        $stock_percentage = 100;
                                    }
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td>
    <?php if (!empty($product['image'])): ?>
        <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
    <?php else: ?>
        <div style="width: 50px; height: 50px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 4px; color: #999;">
            <i class="fas fa-seedling"></i>
        </div>
    <?php endif; ?>
</td>
                                        <td><?php echo ucfirst(htmlspecialchars($product['category'])); ?></td>
                                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                                        <td>
                                            <div class="stock-indicator">
                                                <div class="stock-bar">
                                                    <div class="stock-fill <?php echo $stock_bar_class; ?>" style="width: <?php echo $stock_percentage; ?>%"></div>
                                                </div>
                                                <?php echo $product['stock_quantity']; ?> units
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status <?php echo $stock_class; ?>">
                                                <?php 
                                                    if ($product['stock_quantity'] == 0) {
                                                        echo 'Out of Stock';
                                                    } elseif ($product['stock_quantity'] < 10) {
                                                        echo 'Low Stock';
                                                    } else {
                                                        echo 'Available';
                                                    }
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <?php if ($product['status'] == 'active'): ?>
                                                        <button type="submit" name="update_status" value="inactive" class="btn btn-warning btn-sm">
                                                            <i class="fas fa-pause"></i> Stop Orders
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" name="update_status" value="active" class="btn btn-primary btn-sm">
                                                            <i class="fas fa-play"></i> Allow Orders
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" name="delete_product" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-seedling"></i>
                            <h3>No Products Found</h3>
                            <p>You haven't added any products yet. Start by adding your first agricultural product.</p>
                            <a href="add_product.php" class="btn btn-primary" style="margin-top: 15px;">
                                <i class="fas fa-plus"></i> Add Your First Product
                            </a>
                        </div>
                    <?php endif; ?>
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
        });
    </script>
</body>
</html>