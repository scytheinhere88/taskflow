<?php
require_once '../config.php';
require_once '../includes/performance_functions.php';
require_login();

header('Content-Type: application/json');

// Get current week
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));

if (isset($_GET['user_id']) && $_SESSION['role'] === 'admin') {
    $user_id = (int)$_GET['user_id'];
} else {
    $user_id = $_SESSION['user_id'];
}

// Calculate and cache performance
$performance = calculateAndCachePerformance($pdo, $user_id, $week_start, $week_end);

echo json_encode(['success' => true, 'data' => $performance]);
