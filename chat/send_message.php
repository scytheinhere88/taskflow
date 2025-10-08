<?php
require_once '../config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');

    if (empty($message)) {
        echo json_encode(['success' => false, 'error' => 'Message is empty']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO messages (from_user, message) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $message]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
