<?php
require_once '../config.php';
require_admin();

// Handle clear logs
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    try {
        $pdo->exec("DELETE FROM logs");
        header('Location: logs.php?cleared=1');
        exit;
    } catch (Exception $e) {
        $error = "Failed to clear logs: " . $e->getMessage();
    }
}

$stmt = $pdo->query("
    SELECT
        l.*,
        u.username,
        t.title as task_title
    FROM logs l
    LEFT JOIN users u ON l.user_id = u.id
    LEFT JOIN tasks t ON l.task_id = t.id
    ORDER BY l.created_at DESC
    LIMIT 100
");
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-gradient-to-br from-[#030712] via-[#0A192F] to-[#041019] min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-[#0A192F] border-r border-[#00D99133] min-h-screen p-6 fixed left-0 top-0">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-[#00D991] to-[#004d39] mono">TaskFlow</h1>
                <p class="text-xs text-gray-500 mt-1">Admin Panel</p>
            </div>

            <nav class="space-y-2">
                <a href="/admin/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>Dashboard</span>
                </a>
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👥</span><span>Users</span>
                </a>
                <a href="/admin/create_task.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>➕</span><span>Create Task</span>
                </a>
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
                    <span>📋</span><span>Activity Logs</span>
                </a>
                <a href="/chat/global.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>💬</span><span>Global Chat</span>
                </a>
                <a href="/logout.php" class="flex items-center gap-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-lg transition-all mt-8">
                    <span>🚪</span><span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8">
            <div class="max-w-6xl mx-auto">
                <div class="flex items-center justify-between mb-8">
                    <h2 class="text-3xl font-bold text-white">Activity Logs</h2>
                    <button onclick="confirmClearLogs()" class="px-4 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all border border-red-500/30 hover:border-red-500/50 flex items-center gap-2">
                        <span>🗑️</span>
                        <span>Clear All Logs</span>
                    </button>
                </div>

                <?php if (isset($_GET['cleared'])): ?>
                <div class="mb-4 p-4 bg-green-500/20 border border-green-500/30 rounded-lg text-green-400">
                    ✓ All logs cleared successfully!
                </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                <div class="mb-4 p-4 bg-red-500/20 border border-red-500/30 rounded-lg text-red-400">
                    ✗ <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                    <div class="space-y-3">
                        <?php foreach ($logs as $log): ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4 hover:bg-[#0A192F]/50 transition-all">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-sm text-[#00D991] font-semibold mono"><?= htmlspecialchars($log['username']) ?></span>
                                        <span class="text-xs text-gray-600">•</span>
                                        <span class="px-2 py-1 bg-blue-500/20 text-blue-400 text-xs rounded"><?= htmlspecialchars($log['action']) ?></span>
                                    </div>
                                    <p class="text-sm text-gray-400"><?= htmlspecialchars($log['task_title']) ?></p>
                                    <?php if ($log['details']): ?>
                                    <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($log['details']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs text-gray-600 whitespace-nowrap">
                                    <?= date('d M Y, H:i', strtotime($log['created_at'])) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($logs)): ?>
                        <div class="text-center py-12 text-gray-500">
                            Belum ada aktivitas
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function confirmClearLogs() {
            if (confirm('Are you sure you want to clear ALL logs?\nThis action cannot be undone!')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="clear_logs" value="1">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
