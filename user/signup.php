<?php
// signup.php
session_start();
require_once 'config.php';

// Database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=farmers_dashboard", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $farm_name = trim($_POST['farm_name']);
    $phone = trim($_POST['phone']);
    
    // Validation
    $errors = [];
    
    // Name validation
    if (empty($name)) {
        $errors[] = "Full name is required.";
    } elseif (strlen($name) < 2) {
        $errors[] = "Full name must be at least 2 characters long.";
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Password validation
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    // Confirm password
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    // Farm name validation
    if (empty($farm_name)) {
        $errors[] = "Farm name is required.";
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error_message = "Email already exists. Please use a different email or <a href='login.php'>login here</a>.";
            } else {
                // Insert new user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $user_type = 'farmer'; // Default user type
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, farm_name, phone, user_type) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashedPassword, $farm_name, $phone, $user_type]);
                
                $success_message = "Registration successful! Welcome to Farmers Fresh Picks. You can now <a href='login.php'>login to your account</a>.";
                
                // Clear form fields
                $name = $email = $farm_name = $phone = '';
            }
            
        } catch(PDOException $e) {
            $error_message = "Registration failed: " . $e->getMessage();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers Fresh Picks - Sign Up</title>
    <style>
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
            max-width: 500px;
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
            text-align: left;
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
        
        .form-title {
            color: #2d5016;
            margin-bottom: 25px;
            font-size: 24px;
            text-align: center;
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
            font-size: 16px;
        }
        
        .input-group input:focus {
            border-color: #2d5016;
            box-shadow: 0 0 0 2px rgba(45, 80, 22, 0.2);
        }
        
        .input-group input::placeholder {
            color: #8a9c7d;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
            display: none;
        }
        
        .strength-weak {
            color: #e74c3c;
        }
        
        .strength-medium {
            color: #f39c12;
        }
        
        .strength-strong {
            color: #27ae60;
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
        
        .btn:disabled {
            background: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .switch {
            margin-top: 20px;
            color: #2d5016;
            text-align: center;
        }
        
        .switch a {
            color: #e67e22;
            text-decoration: none;
            font-weight: bold;
        }
        
        .switch a:hover {
            text-decoration: underline;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .input-group {
            flex: 1;
        }
        
        .terms {
            margin: 20px 0;
            text-align: left;
            font-size: 14px;
            color: #2d5016;
        }
        
        .terms label {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
        }
        
        .terms input {
            margin-top: 3px;
        }
        
        .terms a {
            color: #e67e22;
            text-decoration: none;
        }
        
        .terms a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="logo">
        <h1>Farmers Fresh Picks</h1>
        <p>Fresh from our farms to your table</p>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <h2 class="form-title">Create Your Farmer Account</h2>
    
    <form method="POST" action="" id="signup-form">
        <div class="form-row">
            <div class="input-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>
        </div>
        
        <div class="input-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>
        
        <div class="form-row">
            <div class="input-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
                <div class="password-strength" id="password-strength"></div>
            </div>
            
            <div class="input-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                <div class="password-match" id="password-match" style="display: none; color: #e74c3c; font-size: 12px; margin-top: 5px;">Passwords do not match</div>
            </div>
        </div>
        
        <div class="input-group">
            <label for="farm_name">Farm Name *</label>
            <input type="text" id="farm_name" name="farm_name" placeholder="Enter your farm name" required value="<?php echo isset($_POST['farm_name']) ? htmlspecialchars($_POST['farm_name']) : ''; ?>">
        </div>
        
        <div class="input-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>
        
        <div class="terms">
            <label>
                <input type="checkbox" id="terms" name="terms" required>
                I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and <a href="privacy.php" target="_blank">Privacy Policy</a> *
            </label>
        </div>
        
        <button type="submit" class="btn" id="submit-btn">Create Account</button>
    </form>
    
    <p class="switch">
        Already have an account? <a href="login.php">Login here</a>
    </p>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordStrength = document.getElementById('password-strength');
        const passwordMatch = document.getElementById('password-match');
        const submitBtn = document.getElementById('submit-btn');
        const form = document.getElementById('signup-form');
        
        // Password strength indicator
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = '';
            let strengthClass = '';
            
            if (password.length === 0) {
                passwordStrength.style.display = 'none';
                return;
            }
            
            if (password.length < 6) {
                strength = 'Weak - at least 6 characters required';
                strengthClass = 'strength-weak';
            } else if (password.length < 8) {
                strength = 'Medium';
                strengthClass = 'strength-medium';
            } else {
                // Check for complexity
                const hasUpperCase = /[A-Z]/.test(password);
                const hasLowerCase = /[a-z]/.test(password);
                const hasNumbers = /\d/.test(password);
                const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);
                
                const complexityScore = [hasUpperCase, hasLowerCase, hasNumbers, hasSpecialChar].filter(Boolean).length;
                
                if (complexityScore >= 3) {
                    strength = 'Strong';
                    strengthClass = 'strength-strong';
                } else if (complexityScore >= 2) {
                    strength = 'Medium';
                    strengthClass = 'strength-medium';
                } else {
                    strength = 'Weak - add uppercase, numbers, or special characters';
                    strengthClass = 'strength-weak';
                }
            }
            
            passwordStrength.textContent = strength;
            passwordStrength.className = 'password-strength ' + strengthClass;
            passwordStrength.style.display = 'block';
        });
        
        // Password match validation
        confirmPasswordInput.addEventListener('input', function() {
            if (passwordInput.value !== confirmPasswordInput.value) {
                passwordMatch.style.display = 'block';
            } else {
                passwordMatch.style.display = 'none';
            }
        });
        
        // Real-time form validation
        form.addEventListener('input', function() {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const farmName = document.getElementById('farm_name').value.trim();
            const terms = document.getElementById('terms').checked;
            
            const isEmailValid = validateEmail(email);
            const isPasswordValid = password.length >= 6;
            const isPasswordMatch = password === confirmPassword;
            const isFormValid = name && isEmailValid && isPasswordValid && isPasswordMatch && farmName && terms;
            
            submitBtn.disabled = !isFormValid;
        });
        
        // Email validation
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(String(email).toLowerCase());
        }
        
        // Show/hide password functionality
        function togglePasswordVisibility(inputId) {
            const input = document.getElementById(inputId);
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
        }
        
        // Add show/hide password buttons (optional enhancement)
        passwordInput.insertAdjacentHTML('afterend', '<span style="position: absolute; right: 15px; top: 38px; cursor: pointer; color: #4a7c2a;" onclick="togglePasswordVisibility(\'password\')">👁️</span>');
        confirmPasswordInput.insertAdjacentHTML('afterend', '<span style="position: absolute; right: 15px; top: 38px; cursor: pointer; color: #4a7c2a;" onclick="togglePasswordVisibility(\'confirm_password\')">👁️</span>');
    });
    
    // Global function for password visibility
    function togglePasswordVisibility(inputId) {
        const input = document.getElementById(inputId);
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
    }
</script>

</body>
</html>