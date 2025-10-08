<?php
require_once '../config.php';
require_login();

header('Content-Type: application/json');

$last_id = (int)($_GET['last_id'] ?? 0);

try {
    $stmt = $pdo->prepare("
        SELECT
            m.id,
            m.from_user,
            m.message,
            m.created_at,
            u.username,
            u.role
        FROM messages m
        LEFT JOIN users u ON m.from_user = u.id
        WHERE m.id > ?
        ORDER BY m.id ASC
        LIMIT 50
    ");
    $stmt->execute([$last_id]);
    $messages = $stmt->fetchAll();

    $formatted = [];
    foreach ($messages as $msg) {
        $formatted[] = [
            'id' => $msg['id'],
            'from_user' => $msg['from_user'],
            'username' => $msg['username'],
            'role' => $msg['role'],
            'message' => $msg['message'],
            'time' => date('H:i', strtotime($msg['created_at']))
        ];
    }

    echo json_encode(['success' => true, 'messages' => $formatted]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
