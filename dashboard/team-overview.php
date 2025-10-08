<?php
require_once '../config.php';
require_login();

$user_role = $_SESSION['role'];

// Handle broadcast creation (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_role === 'admin' && isset($_POST['broadcast'])) {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $message = trim($_POST['broadcast_message']);
        if (!empty($message)) {
            $stmt = $pdo->prepare("INSERT INTO broadcasts (message, created_by) VALUES (?, ?)");
            $stmt->execute([$message, $_SESSION['user_id']]);
        }
    }
}

// Get team statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM subtasks WHERE is_done = 1");
$total_domains_done = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'done'");
$total_tasks_done = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'ongoing'");
$ongoing_tasks = $stmt->fetch()['total'];

// Calculate this week's progress
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));

$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM subtasks
    WHERE is_done = 1 AND completed_at BETWEEN ? AND ?
");
$stmt->execute([$week_start, $week_end . ' 23:59:59']);
$this_week_completed = $stmt->fetch()['total'];

// Get last week's progress for comparison
$last_week_start = date('Y-m-d', strtotime('monday last week'));
$last_week_end = date('Y-m-d', strtotime('sunday last week'));

$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM subtasks
    WHERE is_done = 1 AND completed_at BETWEEN ? AND ?
");
$stmt->execute([$last_week_start, $last_week_end . ' 23:59:59']);
$last_week_completed = $stmt->fetch()['total'];

$week_change = $last_week_completed > 0
    ? round((($this_week_completed - $last_week_completed) / $last_week_completed) * 100)
    : 0;

// Get leaderboard (top 5 users)
$stmt = $pdo->query("
    SELECT
        u.id,
        u.username,
        COUNT(DISTINCT t.id) as total_tasks,
        COUNT(st.id) as total_domains,
        SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_domains,
        ROUND((SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) / COUNT(st.id)) * 100, 1) as completion_rate
    FROM users u
    LEFT JOIN tasks t ON u.id = t.assigned_to
    LEFT JOIN subtasks st ON t.id = st.task_id
    WHERE u.role = 'user' AND u.is_active = 1
    GROUP BY u.id, u.username
    HAVING total_domains > 0
    ORDER BY completed_domains DESC, completion_rate DESC
    LIMIT 5
");
$leaderboard = $stmt->fetchAll();

// Get all users for chart
$stmt = $pdo->query("
    SELECT
        u.username,
        COUNT(st.id) as total_domains,
        SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_domains
    FROM users u
    LEFT JOIN tasks t ON u.id = t.assigned_to
    LEFT JOIN subtasks st ON t.id = st.task_id
    WHERE u.role = 'user' AND u.is_active = 1
    GROUP BY u.id, u.username
    HAVING total_domains > 0
    ORDER BY completed_domains DESC
");
$user_stats = $stmt->fetchAll();

// Generate AI Weekly Summary
$ai_summary = "🔥 Tim CDN JS Host menyelesaikan {$this_week_completed} domain minggu ini";
if ($week_change > 0) {
    $ai_summary .= " — {$week_change}% lebih cepat dari minggu lalu!";
} elseif ($week_change < 0) {
    $ai_summary .= " — perlu lebih fokus, turun " . abs($week_change) . "% dari minggu lalu.";
} else {
    $ai_summary .= " — konsisten dengan performa minggu lalu.";
}

// Get latest broadcast
$stmt = $pdo->query("
    SELECT b.*, u.username
    FROM broadcasts b
    LEFT JOIN users u ON b.created_by = u.id
    ORDER BY b.created_at DESC
    LIMIT 1
");
$latest_broadcast = $stmt->fetch();

// Team overall progress percentage
$stmt = $pdo->query("
    SELECT
        COUNT(*) as total_domains,
        SUM(CASE WHEN is_done = 1 THEN 1 ELSE 0 END) as completed_domains
    FROM subtasks
");
$team_progress = $stmt->fetch();
$team_progress_pct = $team_progress['total_domains'] > 0
    ? round(($team_progress['completed_domains'] / $team_progress['total_domains']) * 100, 1)
    : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Overview - TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <p class="text-xs text-gray-500 mt-1"><?= $user_role === 'admin' ? 'Admin Panel' : 'Task Management' ?></p>
            </div>

            <nav class="space-y-2">
                <?php if ($user_role === 'admin'): ?>
                <a href="/admin/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>Dashboard</span>
                </a>
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👥</span><span>Users</span>
                </a>
                <a href="/admin/create_task.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>➕</span><span>Create Task</span>
                </a>
                <a href="/admin/goals.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>🎯</span><span>Goals</span>
                </a>
                <a href="/admin/performance-analytics.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📈</span><span>Analytics</span>
                </a>
                <?php else: ?>
                <a href="/user/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>My Tasks</span>
                </a>
                <a href="/user/performance.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>⚡</span><span>My Performance</span>
                </a>
                <?php endif; ?>
                <a href="/dashboard/team-overview.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
                    <span>👨‍💼</span><span>Team Overview</span>
                </a>
                <?php if ($user_role === 'admin'): ?>
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📋</span><span>Logs</span>
                </a>
                <?php endif; ?>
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
            <div class="max-w-7xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">👨‍💼 Team Overview</h2>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Team Progress</div>
                        <div class="text-3xl font-bold text-[#00D991] mono"><?= $team_progress_pct ?>%</div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Domains Done</div>
                        <div class="text-3xl font-bold text-white mono"><?= $total_domains_done ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">This Week</div>
                        <div class="text-3xl font-bold text-yellow-400 mono"><?= $this_week_completed ?></div>
                        <?php if ($week_change != 0): ?>
                        <div class="text-xs mt-1 <?= $week_change > 0 ? 'text-green-400' : 'text-red-400' ?>">
                            <?= $week_change > 0 ? '↑' : '↓' ?> <?= abs($week_change) ?>% vs last week
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Ongoing Tasks</div>
                        <div class="text-3xl font-bold text-blue-400 mono"><?= $ongoing_tasks ?></div>
                    </div>
                </div>

                <!-- AI Weekly Summary -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8 shadow-[0_0_20px_#00D99122]">
                    <h3 class="text-lg font-bold text-[#00D991] mb-3">📊 This Week's Highlights</h3>
                    <p class="text-gray-300 text-lg"><?= htmlspecialchars($ai_summary) ?></p>
                </div>

                <!-- Admin Broadcast -->
                <?php if ($latest_broadcast): ?>
                <div class="bg-gradient-to-r from-[#00D991]/10 to-[#004d39]/10 border border-[#00D991] rounded-xl p-6 mb-8">
                    <div class="flex items-start gap-3">
                        <div class="text-2xl">📢</div>
                        <div class="flex-1">
                            <div class="text-xs text-[#00D991] font-semibold mb-1">Admin Broadcast</div>
                            <p class="text-white mb-2"><?= htmlspecialchars($latest_broadcast['message']) ?></p>
                            <div class="text-xs text-gray-500">
                                by <?= htmlspecialchars($latest_broadcast['username']) ?> • <?= date('d M Y, H:i', strtotime($latest_broadcast['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user_role === 'admin'): ?>
                <!-- Create Broadcast (Admin Only) -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8">
                    <h3 class="text-lg font-bold text-white mb-4">Post Weekly Message</h3>
                    <form method="POST" class="flex gap-3">
                        <input type="hidden" name="broadcast" value="1">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <input type="text"
                               name="broadcast_message"
                               required
                               placeholder="e.g., 🎯 Fokus minggu ini: rampungkan semua restore PBN batch 12 sebelum Jumat."
                               class="flex-1 bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        <button type="submit"
                                class="px-6 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white font-semibold rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                            Post
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Leaderboard -->
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">🏆 Top Performers</h3>
                        <div class="space-y-3">
                            <?php foreach ($leaderboard as $idx => $user): ?>
                            <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4 hover:bg-[#0A192F]/50 transition-all">
                                <div class="flex items-center gap-3">
                                    <div class="text-2xl font-bold mono <?= $idx === 0 ? 'text-yellow-400' : ($idx === 1 ? 'text-gray-400' : ($idx === 2 ? 'text-orange-400' : 'text-gray-600')) ?>">
                                        #<?= $idx + 1 ?>
                                    </div>
                                    <div class="flex-1">
                                        <div class="font-semibold text-white"><?= htmlspecialchars($user['username']) ?></div>
                                        <div class="text-xs text-gray-400">
                                            <?= $user['completed_domains'] ?> domains completed • <?= $user['completion_rate'] ?>% rate
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[#00D991] font-bold mono"><?= $user['completion_rate'] ?>%</div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <?php if (empty($leaderboard)): ?>
                            <div class="text-center py-8 text-gray-500">
                                Belum ada data performa
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Team Progress Chart -->
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Team Workload</h3>
                        <canvas id="teamChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const userLabels = <?= json_encode(array_column($user_stats, 'username')) ?>;
        const completedData = <?= json_encode(array_column($user_stats, 'completed_domains')) ?>;
        const totalData = <?= json_encode(array_map(function($u) {
            return $u['total_domains'] - $u['completed_domains'];
        }, $user_stats)) ?>;

        const ctx = document.getElementById('teamChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: userLabels,
                datasets: [
                    {
                        label: 'Completed',
                        data: completedData,
                        backgroundColor: '#00D991',
                    },
                    {
                        label: 'Remaining',
                        data: totalData,
                        backgroundColor: '#0F2D46',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    x: {
                        stacked: true,
                        grid: { color: '#00D99133' },
                        ticks: { color: '#9CA3AF' }
                    },
                    y: {
                        stacked: true,
                        grid: { color: '#00D99133' },
                        ticks: { color: '#9CA3AF' }
                    }
                },
                plugins: {
                    legend: {
                        labels: { color: '#E5E7EB' }
                    }
                }
            }
        });
    </script>
</body>
</html>
