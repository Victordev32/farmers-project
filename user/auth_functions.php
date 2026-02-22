<?php
// auth_functions.php - Authentication functions
//session_start();
require_once 'config.php';

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hashedPassword) {
    return password_verify($password, $hashedPassword);
}

function loginUser($email, $password) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['farm_name'] = $user['farm_name'];
            
            return [
                'success' => true,
                'message' => 'Login successful!',
                'user_type' => $user['user_type']
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }
    } catch(PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

function registerUser($name, $email, $password, $farm_name = null, $phone = null) {
    global $pdo;
    
    try {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            return [
                'success' => false,
                'message' => 'Email already exists. Please use a different email.'
            ];
        }
        
        // Insert new user
        $hashedPassword = hashPassword($password);
        $user_type = 'farmer'; // Default user type
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, farm_name, phone, user_type) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword, $farm_name, $phone, $user_type]);
        
        return [
            'success' => true,
            'message' => 'Registration successful! You can now login.'
        ];
        
    } catch(PDOException $e) {
        return [
            'success' => false,
            'message' => 'Registration failed: ' . $e->getMessage()
        ];
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>