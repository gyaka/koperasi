<?php
require_once dirname(__DIR__) . '/config/database.php';

// Authentication function
function authenticate_user($username, $password, $user_type) {
    $pdo = getDB();
    
    $sql = "SELECT * FROM users WHERE username = ? AND role = ? AND status = 'active'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $user_type]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check user role
function check_role($required_role) {
    if (!is_logged_in()) {
        return false;
    }
    
    if (is_array($required_role)) {
        return in_array($_SESSION['user_role'], $required_role);
    }
    
    return $_SESSION['user_role'] === $required_role;
}

// Redirect if not authorized
function require_auth($required_role) {
    if (!check_role($required_role)) {
        header('Location: ../index.php');
        exit();
    }
}

// Get current user info
function get_logged_in_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    $pdo = getDB();
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Format currency
function format_currency($amount) {
    return 'MYR ' . number_format($amount, 2, '.', ',');
}

// Generate barcode
function generate_barcode($product_id) {
    return 'KP' . str_pad($product_id, 6, '0', STR_PAD_LEFT);
}

// Get product by barcode
function get_product_by_barcode($barcode) {
    $pdo = getDB();
    $sql = "SELECT * FROM products WHERE barcode = ? AND status = 'active'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$barcode]);
    return $stmt->fetch();
}

// Get all products
function get_all_products() {
    $pdo = getDB();
    $sql = "SELECT * FROM products WHERE status = 'active' ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Get sales records
function get_sales_records($date_from = null, $date_to = null) {
    $pdo = getDB();
    
    if ($date_from && $date_to) {
        $sql = "SELECT sr.*, u.full_name as cashier_name 
                FROM sales_records sr 
                JOIN users u ON sr.cashier_id = u.id 
                WHERE DATE(sr.created_at) BETWEEN ? AND ? 
                ORDER BY sr.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$date_from, $date_to]);
    } else {
        $sql = "SELECT sr.*, u.full_name as cashier_name 
                FROM sales_records sr 
                JOIN users u ON sr.cashier_id = u.id 
                ORDER BY sr.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }
    
    return $stmt->fetchAll();
}

// Get sales summary
function get_sales_summary($date_from = null, $date_to = null) {
    $pdo = getDB();
    
    if ($date_from && $date_to) {
        $sql = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(total_amount) as total_sales,
                    DATE(created_at) as sale_date
                FROM sales_records 
                WHERE DATE(created_at) BETWEEN ? AND ? 
                GROUP BY DATE(created_at)
                ORDER BY sale_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$date_from, $date_to]);
    } else {
        $sql = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(total_amount) as total_sales,
                    DATE(created_at) as sale_date
                FROM sales_records 
                GROUP BY DATE(created_at)
                ORDER BY sale_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }
    
    return $stmt->fetchAll();
}

// Log activity
function log_activity($user_id, $action, $details = '') {
    $pdo = getDB();
    $sql = "INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $action, $details, $_SERVER['REMOTE_ADDR']]);
}

// Sanitize input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?> 