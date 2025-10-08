<?php
require_once '../config.php';
require_admin();

$task_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        t.*,
        u.username as assigned_username,
        c.username as creator_username
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    LEFT JOIN users c ON t.created_by = c.id
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: /admin/dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM subtasks WHERE task_id = ? ORDER BY id");
$stmt->execute([$task_id]);
$subtasks = $stmt->fetchAll();

$total = count($subtasks);
$completed = array_sum(array_column($subtasks, 'is_done'));
$progress = $total > 0 ? round(($completed / $total) * 100) : 0;

$today = new DateTime();
$deadline = new DateTime($task['deadline']);
$days_left = $today->diff($deadline)->format('%r%a');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Task - TaskFlow</title>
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
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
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
            <div class="max-w-5xl mx-auto">
                <div class="flex items-center justify-between mb-8">
                    <h2 class="text-3xl font-bold text-white">Task Details</h2>
                    <a href="/admin/dashboard.php" class="px-4 py-2 bg-[#041019] border border-[#00D99133] text-gray-400 rounded-lg hover:bg-[#0A192F] transition-all">
                        ← Back
                    </a>
                </div>

                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-8 mb-6">
                    <h3 class="text-2xl font-bold text-white mb-4"><?= htmlspecialchars($task['title']) ?></h3>
                    <p class="text-gray-400 mb-6"><?= htmlspecialchars($task['description']) ?></p>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Assigned To</div>
                            <div class="text-sm text-[#00D991] font-semibold mono"><?= htmlspecialchars($task['assigned_username']) ?></div>
                        </div>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Deadline</div>
                            <div class="text-sm text-white"><?= date('d M Y', strtotime($task['deadline'])) ?></div>
                        </div>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Days Left</div>
                            <div class="text-sm <?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-white') ?>">
                                <?= $days_left < 0 ? 'Overdue' : ($days_left == 0 ? 'Today' : $days_left . ' days') ?>
                            </div>
                        </div>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Status</div>
                            <div class="text-sm text-white font-semibold"><?= strtoupper($task['status']) ?></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="flex justify-between text-sm text-gray-400 mb-2">
                            <span>Overall Progress</span>
                            <span class="mono"><?= $completed ?>/<?= $total ?> domains (<?= $progress ?>%)</span>
                        </div>
                        <div class="w-full bg-[#041019] rounded-full h-3 overflow-hidden">
                            <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all duration-300"
                                 style="width: <?= $progress ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-8">
                    <h3 class="text-xl font-bold text-white mb-4">Domain Checklist (<?= $total ?> domains)</h3>

                    <div class="space-y-2 max-h-[500px] overflow-y-auto">
                        <?php foreach ($subtasks as $subtask): ?>
                        <div class="flex items-center gap-3 p-3 bg-[#041019] border border-[#00D99133] rounded-lg hover:bg-[#0A192F]/50 transition-all">
                            <input type="checkbox"
                                   disabled
                                   <?= $subtask['is_done'] ? 'checked' : '' ?>
                                   class="w-5 h-5 rounded border-[#00D991] text-[#00D991] bg-[#041019] focus:ring-[#00D991]">
                            <span class="flex-1 text-sm <?= $subtask['is_done'] ? 'text-gray-500 line-through' : 'text-white' ?> mono">
                                <?= htmlspecialchars($subtask['domain_name']) ?>
                            </span>
                            <?php if ($subtask['is_done'] && $subtask['completed_at']): ?>
                            <span class="text-xs text-gray-500"><?= date('d M, H:i', strtotime($subtask['completed_at'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
