<?php
require_once '../config.php';
require_admin();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks");
$total_tasks = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'ongoing'");
$ongoing_tasks = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'done'");
$completed_tasks = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND is_active = 1");
$total_users = $stmt->fetch()['total'];

// Get tasks by status
$base_query = "
    SELECT
        t.*,
        u.username as assigned_username,
        c.username as creator_username,
        COUNT(st.id) as total_subtasks,
        SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_subtasks
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    LEFT JOIN users c ON t.created_by = c.id
    LEFT JOIN subtasks st ON t.id = st.task_id
    WHERE t.status = ?
    GROUP BY t.id
    ORDER BY t.created_at DESC
";

$stmt = $pdo->prepare($base_query);
$stmt->execute(['new']);
$new_tasks = $stmt->fetchAll();

$stmt->execute(['ongoing']);
$ongoing_tasks_list = $stmt->fetchAll();

$stmt->execute(['done']);
$completed_tasks_list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TaskFlow</title>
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
                <h1 class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-[#00D991] to-[#004d39] mono">
                    TaskFlow
                </h1>
                <p class="text-xs text-gray-500 mt-1">Admin Panel</p>
            </div>

            <nav class="space-y-2">
                <a href="/admin/dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
                    <span>📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👥</span>
                    <span>Users</span>
                </a>
                <a href="/admin/create_task.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>➕</span>
                    <span>Create Task</span>
                </a>
                <a href="/admin/goals.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>🎯</span>
                    <span>Goals</span>
                </a>
                <a href="/admin/performance-analytics.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📈</span>
                    <span>Analytics</span>
                </a>
                <a href="/dashboard/team-overview.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👨‍💼</span>
                    <span>Team Overview</span>
                </a>
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📋</span>
                    <span>Activity Logs</span>
                </a>
                <a href="/chat/global.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>💬</span>
                    <span>Global Chat</span>
                </a>
                <a href="/logout.php" class="flex items-center gap-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-lg transition-all mt-8">
                    <span>🚪</span>
                    <span>Logout</span>
                </a>
            </nav>

            <div class="mt-8 p-4 bg-[#041019] border border-[#00D99133] rounded-lg">
                <p class="text-xs text-gray-500 mb-1">Logged in as</p>
                <p class="text-sm text-[#00D991] font-semibold mono"><?= htmlspecialchars($_SESSION['username']) ?></p>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">Dashboard Overview</h2>

                <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg mb-6">
                    <?= $_SESSION['success'] ?>
                </div>
                <?php unset($_SESSION['success']); endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6">
                    <?= $_SESSION['error'] ?>
                </div>
                <?php unset($_SESSION['error']); endif; ?>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Total Tasks</div>
                        <div class="text-3xl font-bold text-white mono"><?= $total_tasks ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Ongoing</div>
                        <div class="text-3xl font-bold text-yellow-400 mono"><?= $ongoing_tasks ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Completed</div>
                        <div class="text-3xl font-bold text-[#00D991] mono"><?= $completed_tasks ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Active Users</div>
                        <div class="text-3xl font-bold text-blue-400 mono"><?= $total_users ?></div>
                    </div>
                </div>

                <!-- New Tasks -->
                <?php if (count($new_tasks) > 0): ?>
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-6">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-1 h-6 bg-blue-500 rounded"></div>
                        <h3 class="text-xl font-bold text-white">New Tasks</h3>
                        <span class="px-2 py-1 bg-blue-500/20 text-blue-400 text-xs rounded"><?= count($new_tasks) ?></span>
                    </div>

                    <div class="space-y-4">
                        <?php foreach ($new_tasks as $task):
                            $progress = $task['total_subtasks'] > 0
                                ? round(($task['completed_subtasks'] / $task['total_subtasks']) * 100)
                                : 0;

                            $today = new DateTime();
                            $deadline = new DateTime($task['deadline']);
                            $days_left = $today->diff($deadline)->format('%r%a');

                            $status_colors = [
                                'new' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                                'ongoing' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30',
                                'done' => 'bg-green-500/20 text-green-400 border-green-500/30'
                            ];
                        ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-5 hover:shadow-[0_0_10px_#00D99133] transition-all">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                                <div class="flex-1">
                                    <h4 class="text-lg font-semibold text-white mb-2"><?= htmlspecialchars($task['title']) ?></h4>
                                    <p class="text-sm text-gray-400 mb-2"><?= htmlspecialchars($task['description']) ?></p>
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        <span class="text-gray-500">Assigned to:</span>
                                        <span class="text-[#00D991] font-semibold"><?= htmlspecialchars($task['assigned_username']) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="text-gray-500">Deadline:</span>
                                        <span class="text-white"><?= date('d M Y', strtotime($task['deadline'])) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="<?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-gray-400') ?>">
                                            <?= $days_left < 0 ? 'Overdue' : ($days_left == 0 ? 'Today' : $days_left . ' days left') ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold border <?= $status_colors[$task['status']] ?>">
                                    <?= strtoupper($task['status']) ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Progress</span>
                                    <span class="mono"><?= $task['completed_subtasks'] ?>/<?= $task['total_subtasks'] ?> domains (<?= $progress ?>%)</span>
                                </div>
                                <div class="w-full bg-[#0A192F] rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all duration-300"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <a href="/admin/view_task.php?id=<?= $task['id'] ?>"
                                   class="inline-block px-4 py-2 bg-[#00D991]/10 border border-[#00D991] text-[#00D991] rounded-lg text-sm hover:bg-[#00D991]/20 transition-all">
                                    View Details →
                                </a>
                                <a href="/admin/edit_task.php?id=<?= $task['id'] ?>"
                                   class="inline-block px-4 py-2 bg-blue-500/10 border border-blue-500/30 text-blue-400 rounded-lg text-sm hover:bg-blue-500/20 transition-all">
                                    ✏️ Edit
                                </a>
                                <button onclick="confirmDeleteTask(<?= $task['id'] ?>, '<?= htmlspecialchars($task['title'], ENT_QUOTES) ?>')"
                                        class="px-4 py-2 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm hover:bg-red-500/20 transition-all">
                                    🗑️ Delete
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Ongoing Tasks -->
                <?php if (count($ongoing_tasks_list) > 0): ?>
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-6">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-1 h-6 bg-yellow-500 rounded"></div>
                        <h3 class="text-xl font-bold text-white">Ongoing Tasks</h3>
                        <span class="px-2 py-1 bg-yellow-500/20 text-yellow-400 text-xs rounded"><?= count($ongoing_tasks_list) ?></span>
                    </div>

                    <div class="space-y-4">
                        <?php foreach ($ongoing_tasks_list as $task):
                            $progress = $task['total_subtasks'] > 0
                                ? round(($task['completed_subtasks'] / $task['total_subtasks']) * 100)
                                : 0;

                            $today = new DateTime();
                            $deadline = new DateTime($task['deadline']);
                            $days_left = $today->diff($deadline)->format('%r%a');

                            $status_colors = [
                                'new' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                                'ongoing' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30',
                                'done' => 'bg-green-500/20 text-green-400 border-green-500/30'
                            ];
                        ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-5 hover:shadow-[0_0_10px_#00D99133] transition-all">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                                <div class="flex-1">
                                    <h4 class="text-lg font-semibold text-white mb-2"><?= htmlspecialchars($task['title']) ?></h4>
                                    <p class="text-sm text-gray-400 mb-2"><?= htmlspecialchars($task['description']) ?></p>
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        <span class="text-gray-500">Assigned to:</span>
                                        <span class="text-[#00D991] font-semibold"><?= htmlspecialchars($task['assigned_username']) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="text-gray-500">Deadline:</span>
                                        <span class="text-white"><?= date('d M Y', strtotime($task['deadline'])) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="<?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-gray-400') ?>">
                                            <?= $days_left < 0 ? 'Overdue' : ($days_left == 0 ? 'Today' : $days_left . ' days left') ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold border <?= $status_colors[$task['status']] ?>">
                                    <?= strtoupper($task['status']) ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Progress</span>
                                    <span class="mono"><?= $task['completed_subtasks'] ?>/<?= $task['total_subtasks'] ?> domains (<?= $progress ?>%)</span>
                                </div>
                                <div class="w-full bg-[#0A192F] rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all duration-300"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <a href="/admin/view_task.php?id=<?= $task['id'] ?>"
                                   class="inline-block px-4 py-2 bg-[#00D991]/10 border border-[#00D991] text-[#00D991] rounded-lg text-sm hover:bg-[#00D991]/20 transition-all">
                                    View Details →
                                </a>
                                <a href="/admin/edit_task.php?id=<?= $task['id'] ?>"
                                   class="inline-block px-4 py-2 bg-blue-500/10 border border-blue-500/30 text-blue-400 rounded-lg text-sm hover:bg-blue-500/20 transition-all">
                                    ✏️ Edit
                                </a>
                                <button onclick="confirmDeleteTask(<?= $task['id'] ?>, '<?= htmlspecialchars($task['title'], ENT_QUOTES) ?>')"
                                        class="px-4 py-2 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm hover:bg-red-500/20 transition-all">
                                    🗑️ Delete
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Completed Tasks -->
                <?php if (count($completed_tasks_list) > 0): ?>
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-6">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-1 h-6 bg-green-500 rounded"></div>
                        <h3 class="text-xl font-bold text-white">Completed Tasks</h3>
                        <span class="px-2 py-1 bg-green-500/20 text-green-400 text-xs rounded"><?= count($completed_tasks_list) ?></span>
                    </div>

                    <div class="space-y-4">
                        <?php foreach ($completed_tasks_list as $task):
                            $progress = $task['total_subtasks'] > 0
                                ? round(($task['completed_subtasks'] / $task['total_subtasks']) * 100)
                                : 0;

                            $today = new DateTime();
                            $deadline = new DateTime($task['deadline']);
                            $days_left = $today->diff($deadline)->format('%r%a');

                            $status_colors = [
                                'new' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                                'ongoing' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30',
                                'done' => 'bg-green-500/20 text-green-400 border-green-500/30'
                            ];
                        ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-5 hover:shadow-[0_0_10px_#00D99133] transition-all">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                                <div class="flex-1">
                                    <h4 class="text-lg font-semibold text-white mb-2"><?= htmlspecialchars($task['title']) ?></h4>
                                    <p class="text-sm text-gray-400 mb-2"><?= htmlspecialchars($task['description']) ?></p>
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        <span class="text-gray-500">Assigned to:</span>
                                        <span class="text-[#00D991] font-semibold"><?= htmlspecialchars($task['assigned_username']) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="text-gray-500">Deadline:</span>
                                        <span class="text-white"><?= date('d M Y', strtotime($task['deadline'])) ?></span>
                                        <span class="text-gray-600">|</span>
                                        <span class="text-green-400">✓ Completed</span>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold border <?= $status_colors[$task['status']] ?>">
                                    <?= strtoupper($task['status']) ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Progress</span>
                                    <span class="mono"><?= $task['completed_subtasks'] ?>/<?= $task['total_subtasks'] ?> domains (<?= $progress ?>%)</span>
                                </div>
                                <div class="w-full bg-[#0A192F] rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-r from-green-500 to-green-600 h-full rounded-full transition-all duration-300"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <a href="/admin/view_task.php?id=<?= $task['id'] ?>"
                                   class="inline-block px-4 py-2 bg-[#00D991]/10 border border-[#00D991] text-[#00D991] rounded-lg text-sm hover:bg-[#00D991]/20 transition-all">
                                    View Details →
                                </a>
                                <button onclick="confirmDeleteTask(<?= $task['id'] ?>, '<?= htmlspecialchars($task['title'], ENT_QUOTES) ?>')"
                                        class="px-4 py-2 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm hover:bg-red-500/20 transition-all">
                                    🗑️ Delete
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- No Tasks Message -->
                <?php if (empty($new_tasks) && empty($ongoing_tasks_list) && empty($completed_tasks_list)): ?>
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                    <div class="text-center py-12 text-gray-500">
                        <p>Belum ada task yang dibuat</p>
                        <a href="/admin/create_task.php" class="inline-block mt-4 px-6 py-2 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                            Create First Task
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function confirmDeleteTask(taskId, taskTitle) {
            if (confirm('Are you sure you want to delete this task?\n\n"' + taskTitle + '"\n\nThis will also delete all subtasks and related logs!')) {
                fetch('/admin/delete_task.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'task_id=' + taskId
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('✓ Task deleted successfully!');
                        location.reload();
                    } else {
                        alert('✗ Failed to delete task: ' + data.error);
                    }
                })
                .catch(err => {
                    alert('✗ Error: ' + err.message);
                });
            }
        }
    </script>
</body>
</html>
