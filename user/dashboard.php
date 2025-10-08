<?php
require_once '../config.php';
require_login();

if ($_SESSION['role'] === 'admin') {
    header('Location: /admin/dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        t.*,
        COUNT(st.id) as total_subtasks,
        SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_subtasks
    FROM tasks t
    LEFT JOIN subtasks st ON t.id = st.task_id
    WHERE t.assigned_to = ?
    GROUP BY t.id
    ORDER BY
        CASE t.status
            WHEN 'ongoing' THEN 1
            WHEN 'new' THEN 2
            WHEN 'done' THEN 3
        END,
        t.deadline ASC
");
$stmt->execute([$user_id]);
$all_tasks = $stmt->fetchAll();

$tasks_by_status = [
    'new' => [],
    'ongoing' => [],
    'done' => []
];

foreach ($all_tasks as $task) {
    $tasks_by_status[$task['status']][] = $task;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TaskFlow</title>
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
                <a href="/user/dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
            <div class="max-w-7xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">My Tasks</h2>

                <!-- Tabs -->
                <div class="flex gap-2 mb-6 border-b border-[#00D99133]">
                    <button onclick="showTab('new')" id="tab-new" class="tab-btn px-6 py-3 text-white font-semibold border-b-2 border-[#00D991]">
                        New <span class="ml-2 px-2 py-1 bg-blue-500/20 text-blue-400 rounded text-xs"><?= count($tasks_by_status['new']) ?></span>
                    </button>
                    <button onclick="showTab('ongoing')" id="tab-ongoing" class="tab-btn px-6 py-3 text-gray-400 hover:text-white transition-all">
                        Ongoing <span class="ml-2 px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded text-xs"><?= count($tasks_by_status['ongoing']) ?></span>
                    </button>
                    <button onclick="showTab('done')" id="tab-done" class="tab-btn px-6 py-3 text-gray-400 hover:text-white transition-all">
                        Done <span class="ml-2 px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs"><?= count($tasks_by_status['done']) ?></span>
                    </button>
                </div>

                <!-- Tab Content -->
                <?php foreach (['new', 'ongoing', 'done'] as $status): ?>
                <div id="content-<?= $status ?>" class="tab-content <?= $status !== 'new' ? 'hidden' : '' ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($tasks_by_status[$status] as $task):
                            $progress = $task['total_subtasks'] > 0
                                ? round(($task['completed_subtasks'] / $task['total_subtasks']) * 100)
                                : 0;

                            $today = new DateTime();
                            $deadline = new DateTime($task['deadline']);
                            $days_left = $today->diff($deadline)->format('%r%a');
                        ?>
                        <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                            <h3 class="text-lg font-bold text-white mb-2"><?= htmlspecialchars($task['title']) ?></h3>
                            <p class="text-sm text-gray-400 mb-4 line-clamp-2"><?= htmlspecialchars($task['description']) ?></p>

                            <div class="mb-4">
                                <div class="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Progress</span>
                                    <span class="mono"><?= $progress ?>%</span>
                                </div>
                                <div class="w-full bg-[#041019] rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between mb-4">
                                <span class="text-xs text-gray-500">Deadline:</span>
                                <span class="text-sm text-white"><?= date('d M Y', strtotime($task['deadline'])) ?></span>
                            </div>

                            <div class="flex items-center justify-between mb-4">
                                <span class="text-xs text-gray-500">Days Left:</span>
                                <span class="text-sm font-semibold <?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-[#00D991]') ?>">
                                    <?= $days_left < 0 ? 'Overdue!' : ($days_left == 0 ? 'Today' : $days_left . ' days') ?>
                                </span>
                            </div>

                            <a href="/user/view_task.php?id=<?= $task['id'] ?>"
                               class="block w-full text-center px-4 py-2 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                                View Task
                            </a>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($tasks_by_status[$status])): ?>
                        <div class="col-span-full text-center py-12 text-gray-500">
                            Tidak ada task dengan status <?= $status ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <script>
        function showTab(status) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('border-[#00D991]', 'text-white');
                el.classList.add('text-gray-400');
            });

            document.getElementById('content-' + status).classList.remove('hidden');
            document.getElementById('tab-' + status).classList.add('border-[#00D991]', 'text-white');
            document.getElementById('tab-' + status).classList.remove('text-gray-400');
        }
    </script>
</body>
</html>
