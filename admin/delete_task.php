<?php
require_once '../config.php';
require_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$task_id = $_POST['task_id'] ?? null;

if (!$task_id) {
    echo json_encode(['success' => false, 'error' => 'Task ID is required']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Get task info for logging
    $stmt = $pdo->prepare("SELECT title, assigned_to FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();

    if (!$task) {
        throw new Exception('Task not found');
    }

    // Delete subtasks first
    $pdo->prepare("DELETE FROM subtasks WHERE task_id = ?")->execute([$task_id]);

    // Delete logs related to this task
    $pdo->prepare("DELETE FROM logs WHERE task_id = ?")->execute([$task_id]);

    // Delete the task
    $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$task_id]);

    // Log the deletion
    $stmt = $pdo->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, 'delete_task', ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        "Deleted task: " . $task['title']
    ]);

    // Commit transaction
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);

} catch (Exception $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
