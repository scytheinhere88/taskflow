<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'task_cdnjshost');
define('DB_USER', 'task_cdnjshost');
define('DB_PASS', 'Liverpool853*');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// CSRF Token Generation
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF Token Validation
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Check if user is logged in
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

// Check if user is admin
function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: /user/dashboard.php');
        exit;
    }
}

// Log activity
function log_activity($pdo, $user_id, $task_id, $action, $details = '', $subtask_id = null) {
    $stmt = $pdo->prepare("INSERT INTO logs (user_id, task_id, subtask_id, action, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $task_id, $subtask_id, $action, $details]);
}
