<?php
require_once '../config.php';
require_admin();

header('Content-Type: application/json');

try {
    $pdo->exec("DELETE FROM messages WHERE to_user IS NULL");
    echo json_encode(['success' => true, 'message' => 'All messages cleared']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
