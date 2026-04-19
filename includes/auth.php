<?php
session_start();
require_once 'config/database.php';

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to check if user has admin privileges
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Function to require login
function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit();
    }
}

// Function to handle user login
function login($username, $password) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            return true;
        }
        return false;
    } catch(PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return false;
    }
}

// Function to handle user registration
function register($username, $password, $email, $full_name, $role = 'staff') {
    global $conn;
    
    try {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            return false;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$username, $hashed_password, $email, $full_name, $role]);
    } catch(PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return false;
    }
}

// Function to handle user logout
function logout() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}

// Function to get current user data
function get_current_user() {
    global $conn;
    
    if (!is_logged_in()) {
        return null;
    }
    
    try {
        $stmt = $conn->prepare("SELECT id, username, email, full_name, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get user error: " . $e->getMessage());
        return null;
    }
}

// Function to update user profile
function update_profile($user_id, $email, $full_name) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("UPDATE users SET email = ?, full_name = ? WHERE id = ?");
        return $stmt->execute([$email, $full_name, $user_id]);
    } catch(PDOException $e) {
        error_log("Profile update error: " . $e->getMessage());
        return false;
    }
}

// Function to change password
function change_password($user_id, $current_password, $new_password) {
    global $conn;
    
    try {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($current_password, $user['password'])) {
            return false;
        }
        
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashed_password, $user_id]);
    } catch(PDOException $e) {
        error_log("Password change error: " . $e->getMessage());
        return false;
    }
} 