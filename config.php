<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'mysqlpass');
define('DB_NAME', 'bookstore_db');

// Pagination settings
define('ITEMS_PER_PAGE', 8);
define('ORDERS_PER_PAGE', 10);

// Security settings
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_TIMEOUT', 900); // 15 minutes

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_CUSTOMER', 'customer');

// Order Status
define('ORDER_PENDING', 'pending');
define('ORDER_PROCESSING', 'processing');
define('ORDER_SHIPPED', 'shipped');
define('ORDER_DELIVERED', 'delivered');
define('ORDER_CANCELLED', 'cancelled');

// Create PDO connection
try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . htmlspecialchars($e->getMessage()));
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to check user role
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Helper function to check if user is admin
function isAdmin() {
    return hasRole(ROLE_ADMIN);
}

// Helper function to redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Helper function to sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Helper function to validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Helper function to validate password strength
function isValidPassword($password) {
    return strlen($password) >= 8 && 
           preg_match('/[A-Z]/', $password) && 
           preg_match('/[0-9]/', $password);
}

// Helper function to get password strength message
function getPasswordStrengthMessage() {
    return "Password must be at least 8 characters, contain at least one uppercase letter and one number.";
}

// Helper function to log failed login attempts
function logFailedLoginAttempt($email) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    if (!isset($_SESSION['login_attempt_time'])) {
        $_SESSION['login_attempt_time'] = [];
    }
    
    $_SESSION['login_attempts'][$email] = isset($_SESSION['login_attempts'][$email]) ? 
                                           $_SESSION['login_attempts'][$email] + 1 : 1;
    $_SESSION['login_attempt_time'][$email] = time();
}

// Helper function to check login attempt limit
function isLoginAttemptLimited($email) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        return false;
    }
    
    $attempts = $_SESSION['login_attempts'][$email];
    $time = $_SESSION['login_attempt_time'][$email];
    
    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
        if (time() - $time < LOGIN_ATTEMPT_TIMEOUT) {
            return true;
        } else {
            unset($_SESSION['login_attempts'][$email]);
            unset($_SESSION['login_attempt_time'][$email]);
            return false;
        }
    }
    
    return false;
}

// Helper function to reset login attempts
function resetLoginAttempts($email) {
    if (isset($_SESSION['login_attempts'][$email])) {
        unset($_SESSION['login_attempts'][$email]);
    }
    if (isset($_SESSION['login_attempt_time'][$email])) {
        unset($_SESSION['login_attempt_time'][$email]);
    }
}

// Helper function to format price
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

// Helper function to generate order number
function generateOrderNumber() {
    return 'ORD' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

// Helper function to get cart count
function getCartCount() {
    global $conn;
    if (!isLoggedIn()) {
        return 0;
    }
    try {
        $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    } catch (PDOException $e) {
        return 0;
    }
}

// Helper function to validate product availability
function checkProductAvailability($product_id, $quantity) {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            return false;
        }
        
        return $product['stock_quantity'] >= $quantity;
    } catch (PDOException $e) {
        return false;
    }
}
?>