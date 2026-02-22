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

$farmer_id = $_SESSION['farmer_id'];
$success_message = "";
$error_message = "";

// Get current farmer data
$sql = "SELECT * FROM farmers WHERE id = $farmer_id";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $farmer = $result->fetch_assoc();
} else {
    // Handle case where farmer not found
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Farm Profile Update
    if (isset($_POST['update_profile'])) {
        $name = $conn->real_escape_string($_POST['name']);
        $farm_name = $conn->real_escape_string($_POST['farm_name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone']);
        
        $sql = "UPDATE farmers SET name = '$name', farm_name = '$farm_name', email = '$email', phone = '$phone' WHERE id = $farmer_id";
        if ($conn->query($sql)) {
            $_SESSION['farmer_name'] = $name;
            $_SESSION['farm_name'] = $farm_name;
            $_SESSION['farmer_email'] = $email;
            $success_message = "Profile updated successfully!";
            // Refresh farmer data
            $result = $conn->query("SELECT * FROM farmers WHERE id = $farmer_id");
            $farmer = $result->fetch_assoc();
        } else {
            $error_message = "Error updating profile: " . $conn->error;
        }
    }
    
    // Business Settings Update
    if (isset($_POST['update_business'])) {
        echo "<script>alert(7)<script/>";
        $currency = $conn->real_escape_string($_POST['currency']);
        $units = $conn->real_escape_string($_POST['units']);
        $tax_rate = $conn->real_escape_string($_POST['tax_rate']);
        
        // Store in a settings table or update farmers table
        $sql = "UPDATE farmers SET currency = '$currency', measurement_units = '$units', tax_rate = '$tax_rate' WHERE id = $farmer_id";
        if ($conn->query($sql)) {
            $success_message = "Business settings updated successfully!";
        } else {
            $error_message = "Error updating business settings: " . $conn->error;
        }
    }
    
    // Password Update
    if (isset($_POST['update_password'])) {
         echo "<script>alert(7)<script/>";
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (password_verify($current_password, $farmer['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE farmers SET password = '$hashed_password' WHERE id = $farmer_id";
                if ($conn->query($sql)) {
                    $success_message = "Password updated successfully!";
                } else {
                    $error_message = "Error updating password: " . $conn->error;
                }
            } else {
                $error_message = "New passwords do not match!";
            }
        } else {
            $error_message = "Current password is incorrect!";
        }
    }
    // Account Security - Password Update
  if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $farmer['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE farmers SET password = '$hashed_password' WHERE id = $farmer_id";
                if ($conn->query($sql)) {
                    $success_message = "Password updated successfully!";
                } else {
                    $error_message = "Error updating password: " . $conn->error;
                }
            } else {
                $error_message = "Password must be at least 6 characters long!";
            }
        } else {
            $error_message = "New passwords do not match!";
        }
    } else {
        $error_message = "Current password is incorrect!";
    }
}

// Delete Account
if (isset($_POST['delete_account'])) {
    $confirm_email = $_POST['confirm_email'];
    $confirm_text = $_POST['confirm_text'];
    
    if ($confirm_email === $farmer['email'] && $confirm_text === 'DELETE MY ACCOUNT') {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete related records first
            $conn->query("DELETE FROM products WHERE farmer_id = $farmer_id");
            $conn->query("DELETE FROM orders WHERE farmer_id = $farmer_id");
            $conn->query("DELETE FROM customers WHERE farmer_id = $farmer_id");
            
            // Delete the farmer account
            $conn->query("DELETE FROM farmers WHERE id = $farmer_id");
            
            // Commit transaction
            $conn->commit();
            
            // Logout and redirect
            session_destroy();
            header("Location: login.php?message=account_deleted");
            exit();
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error_message = "Error deleting account: " . $e->getMessage();
        }
    } else {
        $error_message = "Confirmation failed. Please check your email and confirmation text.";
    }
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Farmers Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="style.css"><style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .settings-section {
            background-color: var(--white);
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--primary-green);
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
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
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        
        .btn-save {
            background-color: var(--primary-green);
            color: var(--white);
            border: none;
            padding: 12px 25px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn-save:hover {
            background-color: var(--dark-green);
        }
        
        .notification-item {
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 4px;
            margin-bottom: 10px;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .notification-text {
            flex: 1;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--primary-green);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        .danger-zone {
    border: 2px solid #f44336;
    border-radius: 8px;
}

.danger-zone .section-title {
    color: #f44336;
}

.warning-box {
    background: #ffebee;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border-left: 4px solid #f44336;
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
                    <li><a href="analytics.php"><i class="fas fa-chart-line"></i> <span>Analytics</span></a></li>
                    <li class="active"><a href="settings.php"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <h1>Settings</h1>
                </div>
                 <?php include "account.php"?>
            </div>
            
            <!-- Content Area -->
             <!-- Content Area -->
<div class="content">
    <div class="page-header">
        <div class="page-title">Farm Management Settings</div>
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
    
    <!-- Rest of your settings content -->
            <div class="content">
                <div class="page-header">
                    <div class="page-title">Farm Management Settings</div>
                </div>
                
                <div class="settings-grid">
                    <!-- Farm Profile -->
                    <div class="settings-section">
                        <div class="section-title">
                            <i class="fas fa-farm"></i> Farm Profile
                        </div>
                        <form method="POST">
                            <div class="form-group">
                          <label class="form-label">Your Name *</label>
                       <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($farmer['name']); ?>" required>
</div>

<div class="form-group">
    <label class="form-label">Farm Name *</label>
    <input type="text" class="form-control" name="farm_name" value="<?php echo htmlspecialchars($farmer['farm_name']); ?>" required>
</div>

<div class="form-group">
    <label class="form-label">Email Address *</label>
    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($farmer['email']); ?>" required>
</div>

<div class="form-group">
    <label class="form-label">Phone Number</label>
    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($farmer['phone'] ?? ''); ?>">
</div>

<button type="submit" name="update_profile" class="btn-save">
    <i class="fas fa-save"></i> Save Profile
</button>
                        </form>
                    </div>
                    
                    <!-- Business Settings -->
                    <div class="settings-section">
                        <div class="section-title">
                            <i class="fas fa-business-time"></i> Business Settings
                        </div>
                        
                            <form action="" method="post">
                           <div class="form-group">
    <label class="form-label">Currency</label>
    <select class="form-control" name="currency">
        <option value="USD" <?php echo ($farmer['currency'] ?? 'USD') === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
        <option value="EUR" <?php echo ($farmer['currency'] ?? 'USD') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
        <option value="GBP" <?php echo ($farmer['currency'] ?? 'USD') === 'GBP' ? 'selected' : ''; ?>>GBP (£)</option>
    </select>
</div>

<div class="form-group">
    <label class="form-label">Measurement Units</label>
    <select class="form-control" name="units">
        <option value="imperial" <?php echo ($farmer['measurement_units'] ?? 'imperial') === 'imperial' ? 'selected' : ''; ?>>Imperial (lbs, oz)</option>
        <option value="metric" <?php echo ($farmer['measurement_units'] ?? 'imperial') === 'metric' ? 'selected' : ''; ?>>Metric (kg, g)</option>
    </select>
</div>

<div class="form-group">
    <label class="form-label">Tax Rate (%)</label>
    <input type="number" class="form-control" name="tax_rate" value="<?php echo $farmer['tax_rate'] ?? 8.5; ?>" step="0.1">
</div>

<button type="submit" name="update_business" class="btn-save">
    <i class="fas fa-save"></i> Save Settings
</button>
                        </form>
                    </div>
                    
                    <!-- Notifications -->
                    <div class="settings-section">
                        <div class="section-title">
                            <i class="fas fa-bell"></i> Notifications
                        </div>
                       <div class="notification-item">
    <div class="notification-text">
        <strong>Low Stock Alerts</strong>
        <p>Get notified when products are running low</p>
    </div>
    <label class="toggle-switch">
        <input type="checkbox" name="low_stock_alerts" <?php echo ($farmer['low_stock_alerts'] ?? 1) ? 'checked' : ''; ?>>
        <span class="slider"></span>
    </label>
</div>

<div class="notification-item">
    <div class="notification-text">
        <strong>New Orders</strong>
        <p>Notifications for new customer orders</p>
    </div>
    <label class="toggle-switch">
        <input type="checkbox" name="new_order_alerts" <?php echo ($farmer['new_order_alerts'] ?? 1) ? 'checked' : ''; ?>>
        <span class="slider"></span>
    </label>
</div>

<div class="notification-item">
    <div class="notification-text">
        <strong>Weekly Reports</strong>
        <p>Receive weekly sales and performance reports</p>
    </div>
    <label class="toggle-switch">
        <input type="checkbox" name="weekly_reports" <?php echo ($farmer['weekly_reports'] ?? 0) ? 'checked' : ''; ?>>
        <span class="slider"></span>
    </label>
</div>
                    </div>
                    
                    <!-- Account Security -->
<div class="settings-section">
    <div class="section-title">
        <i class="fas fa-shield-alt"></i> Account Security
    </div>
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" class="form-control" name="current_password" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" class="form-control" name="new_password" required>
            <small style="color: #666; font-size: 0.875rem;">Minimum 6 characters</small>
        </div>
        
        <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" class="form-control" name="confirm_password" required>
        </div>
        
        <button type="submit" name="update_password" class="btn-save">
            <i class="fas fa-key"></i> Update Password
        </button>
    </form>
</div>
                        
                        <!-- Delete Account -->
<div class="settings-section" style="border: 2px solid #f44336;">
    <div class="section-title" style="color: #f44336;">
        <i class="fas fa-exclamation-triangle"></i> Danger Zone
    </div>
    <div style="background: #ffebee; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <h4 style="color: #c62828; margin-bottom: 10px;">Warning: This action cannot be undone</h4>
        <p style="color: #666; margin-bottom: 10px;">Deleting your account will permanently remove:</p>
        <ul style="color: #666; margin-left: 20px;">
            <li>All your products and inventory</li>
            <li>All order history</li>
            <li>All customer data</li>
            <li>Your farm profile and settings</li>
        </ul>
    </div>
    
    <form method="POST" onsubmit="return confirm('Are you absolutely sure? This cannot be undone!')">
        <div class="form-group">
            <label class="form-label">Enter your email to confirm</label>
            <input type="email" class="form-control" name="confirm_email" placeholder="<?php echo htmlspecialchars($farmer['email']); ?>" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Type "DELETE MY ACCOUNT" to confirm</label>
            <input type="text" class="form-control" name="confirm_text" required>
        </div>
        
        <button type="submit" name="delete_account" class="btn" style="background: #f44336; color: white; width: 100%;">
            <i class="fas fa-trash"></i> Permanently Delete Account
        </button>
    </form>
</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>