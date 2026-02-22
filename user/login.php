<?php
// login.php - Updated HTML file with PHP integration
session_start();
require_once 'auth_functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($_SESSION['user_type'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: ../customer.php');
    }
    exit;
}

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $action = $_POST['action']; // 'login' or 'register'
    
    if ($action === 'login') {
        $result = loginUser($email, $password);
        if ($result['success']) {
            if ($result['user_type'] === 'admin') {
                header('Location: admin_dashboard.php');
            } else {
                header('Location: customer.php');
            }
            exit;
        } else {
            $error_message = $result['message'];
        }
    } elseif ($action === 'register') {
        $name = trim($_POST['name']);
        $farm_name = trim($_POST['farm_name']);
        $phone = trim($_POST['phone']);
        
        $result = registerUser($name, $email, $password, $farm_name, $phone);
        if ($result['success']) {
            $success_message = $result['message'];
        } else {
            $error_message = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Fresh Picks - Login</title>
    <style>
        /* Your existing CSS styles remain the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            position: relative;
            padding: 20px;
        }
        
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(45, 80, 22, 0.7);
        }
        
        .container {
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
            width: 100%;
            max-width: 450px;
            border: 2px solid #4a7c2a;
        }
        
        .logo {
            margin-bottom: 20px;
        }
        
        .logo h1 {
            color: #2d5016;
            font-size: 32px;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #4a7c2a;
            font-size: 14px;
        }
        
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-error {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background-color: #efe;
            color: #363;
            border: 1px solid #cfc;
        }
        
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #2d5016;
            font-weight: 500;
        }
        
        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #4a7c2a;
            border-radius: 8px;
            background: #f9fbf7;
            color: #2d5016;
            outline: none;
            transition: all 0.3s;
        }
        
        .input-group input:focus {
            border-color: #2d5016;
            box-shadow: 0 0 0 2px rgba(45, 80, 22, 0.2);
        }
        
        .input-group input::placeholder {
            color: #8a9c7d;
        }
        
        .register-fields {
            display: none;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #4a7c2a;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn:hover {
            background: #2d5016;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 80, 22, 0.3);
        }
        
        .switch {
            margin-top: 20px;
            color: #2d5016;
        }
        
        .switch a {
            color: #e67e22;
            text-decoration: none;
            font-weight: bold;
        }
        
        .switch a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .remember-forgot label {
            color: #2d5016;
            display: flex;
            align-items: center;
        }
        
        .remember-forgot input {
            margin-right: 5px;
        }
        
        .remember-forgot a {
            color: #e67e22;
            text-decoration: none;
        }
        
        .remember-forgot a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

<div class="container" id="form-container">
    <div class="logo">
        <h1>Farmers Fresh Picks</h1>
        <p>Fresh from our farms to your table</p>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <h2 id="form-title">Login to Your Account</h2>
    
    <form method="POST" action="" id="auth-form">
        <input type="hidden" name="action" id="form-action" value="login">
        
        <div class="input-group register-fields" id="name-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" placeholder="Enter your full name">
        </div>
        
        <div class="input-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>
        
        <div class="input-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>
        
        <div class="input-group register-fields" id="confirm-password-group">
            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm_password" placeholder="Confirm your password">
        </div>
        
        <div class="input-group register-fields" id="farm-name-group">
            <label for="farm-name">Farm Name</label>
            <input type="text" id="farm-name" name="farm_name" placeholder="Enter your farm name" value="<?php echo isset($_POST['farm_name']) ? htmlspecialchars($_POST['farm_name']) : ''; ?>">
        </div>
        
        <div class="input-group register-fields" id="phone-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>
        
        <div class="remember-forgot" id="login-options">
            <label>
                <input type="checkbox" name="remember" id="remember"> Remember me
            </label>
            <a href="#" id="forgot-password">Forgot Password?</a>
        </div>
        
        <button type="submit" class="btn" id="submit-btn">Login</button>
    </form>
    
    <p class="switch">
        Don't have an account? <a href="#" id="toggle-form">Sign Up</a>
    </p>
</div>

<script>
    const formTitle = document.getElementById('form-title');
    const submitBtn = document.getElementById('submit-btn');
    const toggleForm = document.getElementById('toggle-form');
    const formAction = document.getElementById('form-action');
    const registerFields = document.querySelectorAll('.register-fields');
    const loginOptions = document.getElementById('login-options');
    const forgotPassword = document.getElementById('forgot-password');

    // Toggle between Login and Sign Up forms
    toggleForm.addEventListener('click', function(event) {
        event.preventDefault();
        if (formTitle.innerText.includes("Login")) {
            // Switch to Sign Up
            formTitle.innerText = "Create Your Account";
            submitBtn.innerText = "Sign Up";
            formAction.value = "register";
            
            // Show register fields
            registerFields.forEach(field => {
                field.style.display = "block";
            });
            
            // Hide login options
            loginOptions.style.display = "none";
            
            toggleForm.innerHTML = "Already have an account? <a href='#' id='toggle-form'>Login</a>";
        } else {
            // Switch to Login
            formTitle.innerText = "Login to Your Account";
            submitBtn.innerText = "Login";
            formAction.value = "login";
            
            // Hide register fields
            registerFields.forEach(field => {
                field.style.display = "none";
            });
            
            // Show login options
            loginOptions.style.display = "flex";
            
            toggleForm.innerHTML = "Don't have an account? <a href='#' id='toggle-form'>Sign Up</a>";
        }
    });

    // Form validation
    document.getElementById('auth-form').addEventListener('submit', function(event) {
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        let isValid = true;

        // Email validation
        if (!validateEmail(email)) {
            alert('Please enter a valid email address.');
            isValid = false;
        }

        // Password validation
        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            isValid = false;
        }

        // Additional validation for registration
        if (formAction.value === 'register') {
            const name = document.getElementById('name').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            const farmName = document.getElementById('farm-name').value;

            if (!name.trim()) {
                alert('Please enter your full name.');
                isValid = false;
            }

            if (password !== confirmPassword) {
                alert('Passwords do not match.');
                isValid = false;
            }

            if (!farmName.trim()) {
                alert('Please enter your farm name.');
                isValid = false;
            }
        }

        if (!isValid) {
            event.preventDefault();
        }
    });

    // Forgot password functionality
    forgotPassword.addEventListener('click', function(event) {
        event.preventDefault();
        const email = prompt("Please enter your email address to reset your password:");
        if (email && validateEmail(email)) {
            alert(`Password reset instructions have been sent to ${email}`);
        } else if (email) {
            alert("Please enter a valid email address.");
        }
    });

    // Validate email format
    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(String(email).toLowerCase());
    }
</script>

</body>
</html>