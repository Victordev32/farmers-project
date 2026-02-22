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


// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product data
$product = null;
if ($product_id > 0) {
   $sql = "SELECT * FROM products WHERE id = ? AND farmer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $product_id,$farmer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
}

// Handle form submission
$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && $product_id > 0) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $stock_quantity = $_POST['stock_quantity'];
    $description = $_POST['description'];
    $status = $_POST['status'];
    
    // Validate inputs
    
    if (!empty($name) && !empty($category) && !empty($price) && !empty($stock_quantity)) {
    
           $image_path=$product['image'];
       // Keep current image by default

// Handle image upload
if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024;
    
    if (in_array($_FILES['product_image']['type'], $allowed_types) && $_FILES['product_image']['size'] <= $max_size) {
        $upload_dir = 'uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
        $image_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $image_path)) {
            // Delete old image if exists
            if (!empty($product['image']) && file_exists($product['image'])) {
                unlink($product['image']);
            }
        }
    }
}

// Update your UPDATE query to include image
$sql = "UPDATE products SET name = ?, category = ?, price = ?, stock_quantity = ?, description = ?, image = ?, status = ? WHERE id = ? AND farmer_id = ?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("ssdissiii", $name, $category, $price, $stock_quantity, $description, $image_path, $status, $product_id, $farmer_id);
      if ($stmt->execute()) {
            $success_message = "Product updated successfully!";
            // Refresh product data
            $sql = "SELECT * FROM products WHERE id = ? AND farmer_id = ?";;
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $product_id,$farmer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
        } else {
            $error_message = "Error updating product: " . $conn->error;
        }
    } else {
        $error_message = "Please fill in all required fields.";
    }
}

$conn->close();

// Redirect if product not found
if (!$product && $product_id > 0) {
    header("Location: products.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same CSS as add_product.php */
        :root {
            --primary-green: #2e7d32;
            --light-green: #4caf50;
            --dark-green: #1b5e20;
            --white: #ffffff;
            --light-gray: #f5f5f5;
            --dark-gray: #424242;
            --black: #212121;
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
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--primary-green);
            color: var(--white);
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: var(--dark-green);
            text-align: center;
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        
        .sidebar-menu {
            padding: 15px 0;
        }
        
        .sidebar-menu ul {
            list-style: none;
        }
        
        .sidebar-menu li {
            padding: 12px 20px;
            transition: background-color 0.3s;
        }
        
        .sidebar-menu li:hover {
            background-color: var(--dark-green);
            cursor: pointer;
        }
        
        .sidebar-menu li.active {
            background-color: var(--dark-green);
            border-left: 4px solid var(--white);
        }
        
        .sidebar-menu a {
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        
        .sidebar-menu i {
            margin-right: 10px;
        }
        
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            background-color: var(--white);
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-left h1 {
            color: var(--primary-green);
            font-size: 1.8rem;
        }
        
        .header-right {
            display: flex;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light-green);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: bold;
            margin-right: 10px;
        }
        
        .content {
            padding: 30px;
            flex: 1;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--primary-green);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s;
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary-green);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--dark-green);
        }
        
        .btn-secondary {
            background-color: #757575;
            color: var(--white);
        }
        
        .btn-secondary:hover {
            background-color: #616161;
        }
        
        .form-container {
            background-color: var(--white);
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #e8f5e9;
            color: var(--primary-green);
            border: 1px solid #c8e6c9;
        }
        
        .alert-error {
            background-color: #ffebee;
            color: #f44336;
            border: 1px solid #ffcdd2;
        }
        
        .product-preview {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-green);
        }
        
        .preview-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .preview-title {
            font-weight: 600;
            color: var(--primary-green);
        }
        
        .preview-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .preview-item {
            margin-bottom: 8px;
        }
        
        .preview-label {
            font-weight: 600;
            color: var(--dark-gray);
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2, .sidebar-menu span {
                display: none;
            }
            
            .sidebar-menu li {
                text-align: center;
                padding: 15px 10px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.2rem;
            }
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
                    <li class="active"><a href="products.php"><i class="fas fa-seedling"></i> <span>Products</span></a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a></li>
                    <li><a href="customers.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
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
                    <h1>Edit Product</h1>
                </div>
                 <?php include "account.php"?>
            </div>
            
            <!-- Content Area -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Edit Agricultural Product</div>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
                <?php if (!$product && $product_id > 0): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> Product not found.
                    </div>
                <?php else: ?>
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Product Preview -->
                    <div class="product-preview">
                        <div class="preview-header">
                            <div class="preview-title">Current Product Details</div>
                        </div>
                        <div class="preview-details">
                            <div class="preview-item">
                                <div class="preview-label">Name</div>
                                <div><?php echo htmlspecialchars($product['name']); ?></div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Category</div>
                                <div><?php echo ucfirst(htmlspecialchars($product['category'])); ?></div>
                            </div>
                            
                            <div class="preview-item">
                                <div class="preview-label">Price</div>
                                <div>$<?php echo number_format($product['price'], 2); ?></div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Stock</div>
                                <div><?php echo $product['stock_quantity']; ?> units</div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Status</div>
                                <div>
                                    <span style="color: <?php echo $product['status'] == 'active' ? 'var(--primary-green)' : '#f44336'; ?>; font-weight: 600;">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-container">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="name" class="form-label">Product Name *</label>
                                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="category" class="form-label">Category *</label>
                                <select id="category" name="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="vegetables" <?php echo ($product['category'] == 'vegetables') ? 'selected' : ''; ?>>Vegetables</option>
                                    <option value="fruits" <?php echo ($product['category'] == 'fruits') ? 'selected' : ''; ?>>Fruits</option>
                                    <option value="grains" <?php echo ($product['category'] == 'grains') ? 'selected' : ''; ?>>Grains</option>
                                    <option value="dairy" <?php echo ($product['category'] == 'dairy') ? 'selected' : ''; ?>>Dairy</option>
                                    <option value="poultry" <?php echo ($product['category'] == 'poultry') ? 'selected' : ''; ?>>Poultry</option>
                                    <option value="livestock" <?php echo ($product['category'] == 'livestock') ? 'selected' : ''; ?>>Livestock</option>
                                    <option value="other" <?php echo ($product['category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="form-group">
    <label class="form-label">Product Image</label>
    <?php if (!empty($product['image'])): ?>
        <div style="margin-bottom: 10px;">
            <img src="<?php echo $product['image']; ?>" alt="Current product image" style="max-width: 200px; max-height: 200px; border-radius: 4px;">
            <br>
            <small>Current image</small>
        </div>
    <?php endif; ?>
    <input type="file" class="form-control" name="product_image" accept="image/*">
    <small style="color: #666; font-size: 0.875rem;">Leave empty to keep current image</small>
</div>
                            <div class="form-group">
                                <label for="price" class="form-label">Price (per unit) *</label>
                                <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                                <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" min="0" value="<?php echo $product['stock_quantity']; ?>" required>
                                <small style="color: #666; font-size: 0.875rem;">Set to 0 to mark as out of stock</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="description" class="form-label">Description</label>
                                <textarea id="description" name="description" class="form-control"><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="status" class="form-label">Product Status</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active - Allow Orders</option>
                                    <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive - Stop Orders</option>
                                </select>
                                <small style="color: #666; font-size: 0.875rem;">
                                    "Inactive" will stop all new orders for this product
                                </small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Product
                                </button>
                                <a href="products.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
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
            
            // Auto-update status based on stock quantity
            const stockInput = document.getElementById('stock_quantity');
            const statusSelect = document.getElementById('status');
            
            stockInput.addEventListener('change', function() {
                if (this.value == 0) {
                    statusSelect.value = 'inactive';
                }
            });
        });
    </script>
</body>
</html>