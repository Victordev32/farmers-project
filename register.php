<?php
session_start();
if (isset($_SESSION['farmer_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Database config
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "farmers_dashboard";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($_POST) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $farm_name = $_POST['farm_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $farm_type = $_POST['farm_type'] ?? '';
    
    if ($name && $email && $password && $farm_name) {
        // Check if email exists
        $check_stmt = $conn->prepare("SELECT id FROM farmers WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO farmers (name, email, password, farm_name, phone, farm_type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name, $email, $hashed_password, $farm_name, $phone, $farm_type);
            
            if ($stmt->execute()) {
                // Auto login after registration
                $_SESSION['farmer_id'] = $stmt->insert_id;
                $_SESSION['farmer_name'] = $name;
                $_SESSION['farm_name'] = $farm_name;
                $_SESSION['farmer_email'] = $email;
                header("Location: index.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    } else {
        $error = "Please fill in all required fields!";
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Farmers Hub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 500px;
        }
        
        .logo {
            font-size: 3rem;
            color: #2e7d32;
            text-align: center;
            margin-bottom: 10px;
        }
        
        h1 {
            color: #2e7d32;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 600;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        input:focus, select:focus {
            border-color: #2e7d32;
            outline: none;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .btn {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        .btn:hover {
            background: #1b5e20;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ffcdd2;
            text-align: center;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        
        .login-link a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="register-box">
        <div class="logo">🚜</div>
        <h1>Join Farmers Hub</h1>
        <p class="subtitle">Start managing your farm today</p>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Your Name *</label>
                <input type="text" name="name" placeholder="John Doe" required>
            </div>
            
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" placeholder="you@yourfarm.com" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" placeholder="Choose a password" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="+1 (555) 123-4567">
                </div>
            </div>
            
            <div class="form-group">
                <label>Farm Name *</label>
                <input type="text" name="farm_name" placeholder="Green Valley Farm" required>
            </div>
            
            <div class="form-group">
                <label>Farm Type</label>
                <select name="farm_type">
                    <option value="">Select farm type</option>
                    <option value="vegetable">Vegetable Farm</option>
                    <option value="fruit">Fruit Orchard</option>
                    <option value="dairy">Dairy Farm</option>
                    <option value="poultry">Poultry Farm</option>
                    <option value="livestock">Livestock Farm</option>
                    <option value="mixed">Mixed Farming</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Create My Farm Account</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Sign in here</a>
        </div>
    </div>
</body>
</html>