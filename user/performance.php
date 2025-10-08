<?php
require_once '../config.php';
require_once '../includes/performance_functions.php';
require_login();

if ($_SESSION['role'] === 'admin') {
    header('Location: /admin/dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Calculate current week performance
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));

// Fetch or calculate performance (optimized)
$performance = getCachedPerformance($pdo, $user_id, $week_start);

if (!$performance) {
    // Calculate directly without curl
    calculateAndCachePerformance($pdo, $user_id, $week_start, $week_end);
    $performance = getCachedPerformance($pdo, $user_id, $week_start);
}

// Get historical performance (last 4 weeks)
$stmt = $pdo->prepare("
    SELECT * FROM performance_cache
    WHERE user_id = ?
    ORDER BY week_start DESC
    LIMIT 4
");
$stmt->execute([$user_id]);
$historical = $stmt->fetchAll();

// Get current tasks
$stmt = $pdo->prepare("
    SELECT
        t.*,
        COUNT(st.id) as total_domains,
        SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_domains
    FROM tasks t
    LEFT JOIN subtasks st ON t.id = st.task_id
    WHERE t.assigned_to = ? AND t.status != 'done'
    GROUP BY t.id
    ORDER BY t.deadline ASC
");
$stmt->execute([$user_id]);
$active_tasks = $stmt->fetchAll();

// Get completed tasks this week
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count
    FROM tasks
    WHERE assigned_to = ?
        AND status = 'done'
        AND updated_at BETWEEN ? AND ?
");
$stmt->execute([$user_id, $week_start, $week_end . ' 23:59:59']);
$week_completed_tasks = $stmt->fetch()['count'];

// Get activity timeline (last 7 days)
$stmt = $pdo->prepare("
    SELECT
        DATE(completed_at) as activity_date,
        COUNT(*) as domains_completed
    FROM subtasks st
    JOIN tasks t ON st.task_id = t.id
    WHERE t.assigned_to = ?
        AND st.is_done = 1
        AND st.completed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(completed_at)
    ORDER BY activity_date
");
$stmt->execute([$user_id]);
$activity_timeline = $stmt->fetchAll();

// Prepare chart data
$timeline_dates = [];
$timeline_counts = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $timeline_dates[] = date('D', strtotime($date));
    $count = 0;
    foreach ($activity_timeline as $activity) {
        if ($activity['activity_date'] === $date) {
            $count = $activity['domains_completed'];
            break;
        }
    }
    $timeline_counts[] = $count;
}

$perf = $performance ?: [
    'efficiency' => 0,
    'avg_speed' => 0,
    'on_time_rate' => 0,
    'completed_domains' => 0,
    'total_domains' => 0,
    'ai_rank' => 'N/A',
    'ai_feedback' => 'Belum ada data performa minggu ini.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Performance - TaskFlow</title>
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
                <p class="text-xs text-gray-500 mt-1">Task Management</p>
            </div>

            <nav class="space-y-2">
                <a href="/user/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>My Tasks</span>
                </a>
                <a href="/user/performance.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
                <p class="text-sm text-[#00D991] font-semibold mono"><?= htmlspecialchars($username) ?></p>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">⚡ My Performance</h2>

                <!-- AI Feedback -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8 shadow-[0_0_20px_#00D99122]">
                    <div class="flex items-start gap-4">
                        <div class="text-4xl">🤖</div>
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="text-lg font-bold text-[#00D991]">AI Performance Feedback</h3>
                                <span class="px-3 py-1 bg-[#00D991]/20 text-[#00D991] rounded-full text-sm font-semibold">
                                    <?= htmlspecialchars($perf['ai_rank']) ?>
                                </span>
                            </div>
                            <p class="text-gray-300"><?= htmlspecialchars($perf['ai_feedback']) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Performance Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Efficiency Score</div>
                        <div class="text-3xl font-bold <?= $perf['efficiency'] >= 90 ? 'text-green-400' : ($perf['efficiency'] >= 75 ? 'text-yellow-400' : 'text-red-400') ?> mono">
                            <?= round($perf['efficiency']) ?>%
                        </div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Speed (domains/day)</div>
                        <div class="text-3xl font-bold text-[#00D991] mono"><?= $perf['avg_speed'] ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">On-time Rate</div>
                        <div class="text-3xl font-bold text-blue-400 mono"><?= round($perf['on_time_rate']) ?>%</div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">This Week</div>
                        <div class="text-3xl font-bold text-white mono"><?= $week_completed_tasks ?></div>
                        <div class="text-xs text-gray-500 mt-1">tasks completed</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Activity Timeline -->
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Activity Timeline (Last 7 Days)</h3>
                        <canvas id="activityChart"></canvas>
                    </div>

                    <!-- Weekly Trend -->
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Performance Trend</h3>
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- Active Tasks Overview -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8">
                    <h3 class="text-xl font-bold text-white mb-4">Active Tasks (<?= count($active_tasks) ?>)</h3>
                    <div class="space-y-3">
                        <?php foreach ($active_tasks as $task):
                            $progress = $task['total_domains'] > 0 ? round(($task['completed_domains'] / $task['total_domains']) * 100) : 0;
                            $today = new DateTime();
                            $deadline = new DateTime($task['deadline']);
                            $days_left = (int)$today->diff($deadline)->format('%r%a');
                        ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="flex items-start justify-between mb-2">
                                <div class="flex-1">
                                    <h4 class="font-semibold text-white"><?= htmlspecialchars($task['title']) ?></h4>
                                    <div class="text-xs text-gray-400 mt-1">
                                        Deadline: <?= date('d M Y', strtotime($task['deadline'])) ?> •
                                        <span class="<?= $days_left < 0 ? 'text-red-400' : ($days_left <= 2 ? 'text-yellow-400' : 'text-gray-400') ?>">
                                            <?= $days_left < 0 ? 'Overdue' : ($days_left == 0 ? 'Due today' : $days_left . ' days left') ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded text-xs font-semibold">
                                    <?= strtoupper($task['status']) ?>
                                </span>
                            </div>
                            <div class="mb-2">
                                <div class="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Progress</span>
                                    <span class="mono"><?= $progress ?>%</span>
                                </div>
                                <div class="w-full bg-[#0A192F] rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full"
                                         style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>
                            <a href="/user/view_task.php?id=<?= $task['id'] ?>"
                               class="text-[#00D991] text-sm hover:underline">View Details →</a>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($active_tasks)): ?>
                        <div class="text-center py-8 text-gray-500">
                            Tidak ada task aktif saat ini
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Historical Performance -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Performance History</h3>
                    <div class="space-y-3">
                        <?php foreach ($historical as $hist): ?>
                        <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-400">
                                        Week of <?= date('M d', strtotime($hist['week_start'])) ?> - <?= date('M d, Y', strtotime($hist['week_end'])) ?>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        <?= $hist['completed_domains'] ?> domains completed • <?= $hist['avg_speed'] ?> domains/day
                                    </div>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="text-center">
                                        <div class="text-xs text-gray-500">Efficiency</div>
                                        <div class="text-lg font-bold <?= $hist['efficiency'] >= 90 ? 'text-green-400' : ($hist['efficiency'] >= 75 ? 'text-yellow-400' : 'text-red-400') ?> mono">
                                            <?= round($hist['efficiency']) ?>%
                                        </div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-xs text-gray-500">Rank</div>
                                        <div class="text-sm font-bold text-[#00D991]"><?= htmlspecialchars($hist['ai_rank']) ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($historical)): ?>
                        <div class="text-center py-8 text-gray-500">
                            Belum ada riwayat performa
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Activity Timeline Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($timeline_dates) ?>,
                datasets: [{
                    label: 'Domains Completed',
                    data: <?= json_encode($timeline_counts) ?>,
                    borderColor: '#00D991',
                    backgroundColor: 'rgba(0, 217, 145, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#00D99133' },
                        ticks: { color: '#9CA3AF' }
                    },
                    x: {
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

        // Performance Trend Chart
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        const historicalWeeks = <?= json_encode(array_reverse(array_map(function($h) {
            return date('M d', strtotime($h['week_start']));
        }, $historical))) ?>;
        const efficiencyData = <?= json_encode(array_reverse(array_column($historical, 'efficiency'))) ?>;

        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: historicalWeeks,
                datasets: [{
                    label: 'Efficiency %',
                    data: efficiencyData,
                    backgroundColor: '#00D991',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: '#00D99133' },
                        ticks: { color: '#9CA3AF' }
                    },
                    x: {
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
