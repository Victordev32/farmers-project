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


// Handle form submission
$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $stock_quantity = $_POST['stock_quantity'];
    $description = $_POST['description'];
    // Handle image upload
if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (in_array($_FILES['product_image']['type'], $allowed_types) && $_FILES['product_image']['size'] <= $max_size) {
        $upload_dir = 'uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
        $image_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $image_path)) {
            // Image uploaded successfully
        } else {
            $error_message = "Failed to upload image.";
        }
    } else {
        $error_message = "Invalid image file. Please upload JPG, PNG or GIF under 2MB.";
    }
}
    
    // Validate inputs
    if (!empty($name) && !empty($category) && !empty($price) && !empty($stock_quantity)) {
        $sql = "INSERT INTO products (farmer_id, name, category, price, stock_quantity, description, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
        $stmt=$conn->prepare($sql);
$stmt->bind_param("issdiss", $farmer_id, $name, $category, $price, $stock_quantity, $description, $image_path);

        if ($stmt->execute()) {
            $success_message = "Product added successfully!";
            // Clear form
            $_POST = array();
        } else {
            $error_message = "Error adding product: " . $conn->error;
        }
    } else {
        $error_message = "Please fill in all required fields.";
    }
    $image_path = '';



// Update your INSERT query to include image
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Farmers Dashboard</title>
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
                    <h1>Add New Product</h1>
                </div>
                <?php include "account.php"?>
            </div>
            
            <!-- Content Area -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Add Agricultural Product</div>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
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
                
                <div class="form-container">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name" class="form-label">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category" class="form-label">Category *</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="vegetables" <?php echo (isset($_POST['category']) && $_POST['category'] == 'vegetables') ? 'selected' : ''; ?>>Vegetables</option>
                                <option value="fruits" <?php echo (isset($_POST['category']) && $_POST['category'] == 'fruits') ? 'selected' : ''; ?>>Fruits</option>
                                <option value="grains" <?php echo (isset($_POST['category']) && $_POST['category'] == 'grains') ? 'selected' : ''; ?>>Grains</option>
                                <option value="dairy" <?php echo (isset($_POST['category']) && $_POST['category'] == 'dairy') ? 'selected' : ''; ?>>Dairy</option>
                                <option value="poultry" <?php echo (isset($_POST['category']) && $_POST['category'] == 'poultry') ? 'selected' : ''; ?>>Poultry</option>
                                <option value="livestock" <?php echo (isset($_POST['category']) && $_POST['category'] == 'livestock') ? 'selected' : ''; ?>>Livestock</option>
                                <option value="other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="price" class="form-label">Price (per unit) *</label>
                            <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
    <label class="form-label">Product Image</label>
    <input type="file" class="form-control" name="product_image" accept="image/*">
    <small style="color: #666; font-size: 0.875rem;">Supported formats: JPG, PNG, GIF. Max size: 2MB</small>
</div>
                        <div class="form-group">
                            <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" min="0" value="<?php echo isset($_POST['stock_quantity']) ? htmlspecialchars($_POST['stock_quantity']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" class="form-control"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Product
                            </button>
                            <a href="products.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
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
        });
    </script>
</body>
</html>