<?php
session_start();
if (isset($_SESSION['farmer_id'])) {
    header("Location: index.php");
    exit();
}

// Database config
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "farmers_dashboard";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($_POST) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($email && $password) {
        $stmt = $conn->prepare("SELECT * FROM farmers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $farmer = $result->fetch_assoc();
            if (password_verify($password, $farmer['password'])) {
                $_SESSION['farmer_id'] = $farmer['id'];
                $_SESSION['farmer_name'] = $farmer['name'];
                $_SESSION['farm_name'] = $farmer['farm_name'];
                $_SESSION['farmer_email'] = $farmer['email'];
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            $error = "Invalid email or password!";
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Farmers Hub</title>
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
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .logo {
            font-size: 3rem;
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        h1 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 600;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        input:focus {
            border-color: #2e7d32;
            outline: none;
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
        }
        
        .btn:hover {
            background: #1b5e20;
        }
        
        .demo-info {
            background: #e8f5e9;
            border: 1px solid #4caf50;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
        }
        
        .demo-info h3 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ffcdd2;
        }
        
        .register-link {
            margin-top: 20px;
            color: #666;
        }
        
        .register-link a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo">🌱</div>
        <h1>Farmers Hub</h1>
        <p class="subtitle">Sign in to your farm dashboard</p>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="demo-info">
            <h3>Demo Login:</h3>
            <p><strong>Email:</strong> farmer@example.com</p>
            <p><strong>Password:</strong> password</p>
        </div>
        
        <form method="POST">
           <?php if (isset($_GET['message']) && $_GET['message'] === 'account_deleted') {
    echo '<div class="alert alert-success">Your account has been successfully deleted.</div>';
}?>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" value="farmer@example.com" required>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" value="password" required>
            </div>
            
            <button type="submit" class="btn">Sign In</button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Join Farmers Hub</a>
        </div>
    </div>
</body>
</html>