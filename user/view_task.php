<?php
require_once '../config.php';
require_login();

if ($_SESSION['role'] === 'admin') {
    header('Location: /admin/dashboard.php');
    exit;
}

$task_id = (int)($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT t.*, u.username as assigned_username
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    WHERE t.id = ? AND t.assigned_to = ?
");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: /user/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subtask_id'])) {
    $subtask_id = (int)$_POST['subtask_id'];
    $is_done = (int)$_POST['is_done'];

    $stmt = $pdo->prepare("UPDATE subtasks SET is_done = ?, completed_at = ? WHERE id = ? AND task_id = ?");
    $completed_at = $is_done ? date('Y-m-d H:i:s') : null;
    $stmt->execute([$is_done, $completed_at, $subtask_id, $task_id]);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(is_done) as completed FROM subtasks WHERE task_id = ?");
    $stmt->execute([$task_id]);
    $progress = $stmt->fetch();

    if ($progress['completed'] > 0 && $task['status'] === 'new') {
        $pdo->prepare("UPDATE tasks SET status = 'ongoing' WHERE id = ?")->execute([$task_id]);
        log_activity($pdo, $user_id, $task_id, 'task_started', 'User started working on task');
    }

    if ($progress['completed'] == $progress['total']) {
        $pdo->prepare("UPDATE tasks SET status = 'done' WHERE id = ?")->execute([$task_id]);
        log_activity($pdo, $user_id, $task_id, 'task_completed', 'All domains completed');
    }

    $stmt = $pdo->prepare("SELECT domain_name FROM subtasks WHERE id = ?");
    $stmt->execute([$subtask_id]);
    $domain = $stmt->fetch();

    log_activity($pdo, $user_id, $task_id, $is_done ? 'subtask_completed' : 'subtask_unchecked',
                 ($is_done ? 'Completed: ' : 'Unchecked: ') . $domain['domain_name'], $subtask_id);

    header('Location: /user/view_task.php?id=' . $task_id);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM subtasks WHERE task_id = ? ORDER BY is_done ASC, id ASC");
$stmt->execute([$task_id]);
$subtasks = $stmt->fetchAll();

$total = count($subtasks);
$completed = array_sum(array_column($subtasks, 'is_done'));
$remaining = $total - $completed;
$progress = $total > 0 ? round(($completed / $total) * 100) : 0;

$today = new DateTime();
$deadline = new DateTime($task['deadline']);
$days_left = max(1, (int)$today->diff($deadline)->format('%r%a'));

$user = $_SESSION['username'];

if ($completed == $total) {
    $insight = "Hebat banget, {$user}! Semua domain sudah selesai tepat waktu 👏🔥";
} elseif ($completed > ($total * 0.8)) {
    $insight = "Mantap, {$user}! Udah hampir selesai nih, tinggal {$remaining} lagi. Terus push dikit lagi 💪.";
} elseif ($days_left <= 2 && $remaining > 0) {
    $per_day = ceil($remaining / max(1, $days_left));
    $insight = "{$user}, sisa waktumu tinggal {$days_left} hari dan masih ada {$remaining} domain. Kejar target minimal {$per_day} domain/hari biar finish tepat waktu ⚡.";
} else {
    $per_day = ceil($remaining / max(1, $days_left));
    $insight = "{$user}, sisa domain yang belum kamu up {$remaining}. Dengan {$days_left} hari tersisa, kamu perlu selesain minimal {$per_day}/hari buat on track 🔥.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($task['title']) ?> - TaskFlow</title>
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
                <p class="text-xs text-gray-500 mt-1">Task Management</p>
            </div>

            <nav class="space-y-2">
                <a href="/user/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>My Tasks</span>
                </a>
                <a href="/user/performance.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>⚡</span><span>My Performance</span>
                </a>
                <a href="/dashboard/team-overview.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👨‍💼</span><span>Team Overview</span>
                </a>
                <a href="/chat/global.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>💬</span><span>Global Chat</span>
                </a>
                <a href="/logout.php" class="flex items-center gap-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-lg transition-all mt-8">
                    <span>🚪</span><span>Logout</span>
                </a>
            </nav>

            <div class="mt-8 p-4 bg-[#041019] border border-[#00D99133] rounded-lg">
                <p class="text-xs text-gray-500 mb-1">Logged in as</p>
                <p class="text-sm text-[#00D991] font-semibold mono"><?= htmlspecialchars($_SESSION['username']) ?></p>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8">
            <div class="max-w-5xl mx-auto">
                <div class="flex items-center justify-between mb-8">
                    <h2 class="text-3xl font-bold text-white">Task Details</h2>
                    <a href="/user/dashboard.php" class="px-4 py-2 bg-[#041019] border border-[#00D99133] text-gray-400 rounded-lg hover:bg-[#0A192F] transition-all">
                        ← Back to Dashboard
                    </a>
                </div>

                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-8 mb-6">
                    <h3 class="text-2xl font-bold text-white mb-4"><?= htmlspecialchars($task['title']) ?></h3>
                    <p class="text-gray-400 mb-6"><?= htmlspecialchars($task['description']) ?></p>

                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Deadline</div>
                            <div class="text-sm text-white font-semibold"><?= date('d M Y', strtotime($task['deadline'])) ?></div>
                        </div>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Days Left</div>
                            <div class="text-sm font-semibold <?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-[#00D991]') ?>">
                                <?= $days_left <= 0 ? 'Today' : $days_left . ' days' ?>
                            </div>
                        </div>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="text-xs text-gray-500 mb-1">Status</div>
                            <div class="text-sm text-white font-semibold"><?= strtoupper($task['status']) ?></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="flex justify-between text-sm text-gray-400 mb-2">
                            <span>Your Progress</span>
                            <span class="mono"><?= $completed ?>/<?= $total ?> domains (<?= $progress ?>%)</span>
                        </div>
                        <div class="w-full bg-[#041019] rounded-full h-3 overflow-hidden">
                            <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all duration-500"
                                 style="width: <?= $progress ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- AI Insight -->
                <div class="mt-6 mb-6 p-4 bg-[#0A192F] border border-[#00D99133] rounded-xl shadow-lg">
                    <p class="text-[#00D991] font-semibold mb-2">💡 Progress Insight</p>
                    <p class="text-gray-300"><?= htmlspecialchars($insight) ?></p>
                </div>

                <!-- Domain Checklist -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-white">Domain Checklist</h3>
                        <span class="text-sm text-gray-400"><?= $total ?> total domains</span>
                    </div>

                    <div class="space-y-2 max-h-[600px] overflow-y-auto">
                        <?php foreach ($subtasks as $subtask): ?>
                        <div class="flex items-center gap-3 p-4 bg-[#041019] border border-[#00D99133] rounded-lg hover:bg-[#0A192F]/50 transition-all">
                            <input type="checkbox"
                                   id="subtask-<?= $subtask['id'] ?>"
                                   <?= $subtask['is_done'] ? 'checked' : '' ?>
                                   onchange="toggleSubtask(<?= $subtask['id'] ?>, this.checked)"
                                   class="w-5 h-5 rounded border-[#00D991] text-[#00D991] bg-[#041019] focus:ring-[#00D991] cursor-pointer">
                            <label for="subtask-<?= $subtask['id'] ?>" class="flex-1 text-sm <?= $subtask['is_done'] ? 'text-gray-500 line-through' : 'text-white' ?> mono cursor-pointer">
                                <?= htmlspecialchars($subtask['domain_name']) ?>
                            </label>
                            <?php if ($subtask['is_done'] && $subtask['completed_at']): ?>
                            <span class="text-xs text-[#00D991]">✓ <?= date('d M, H:i', strtotime($subtask['completed_at'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSubtask(subtaskId, isDone) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="subtask_id" value="${subtaskId}">
                <input type="hidden" name="is_done" value="${isDone ? 1 : 0}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
