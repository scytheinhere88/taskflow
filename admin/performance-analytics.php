<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config.php';
require_admin();

$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks");
    $total_tasks = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'done'");
    $completed_tasks = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND is_active = 1");
    $total_users = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("
        SELECT
            u.id,
            u.username,
            COALESCE(pc.efficiency, 0) as efficiency,
            COALESCE(pc.avg_speed, 0) as avg_speed,
            COALESCE(pc.completed_domains, 0) as completed_domains,
            COALESCE(pc.total_domains, 0) as total_domains,
            COALESCE(pc.ai_rank, 'No Data') as ai_rank,
            COALESCE(pc.ai_feedback, 'Belum ada data performance') as ai_feedback
        FROM users u
        LEFT JOIN performance_cache pc ON u.id = pc.user_id AND pc.week_start = '$week_start'
        WHERE u.role = 'user' AND u.is_active = 1
        ORDER BY pc.efficiency DESC
        LIMIT 50
    ");
    $users = $stmt->fetchAll();

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Analytics - TaskFlow</title>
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
                <a href="/admin/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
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
                <a href="/admin/performance-analytics.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
                <div class="mb-8">
                    <h2 class="text-3xl font-bold text-white mb-2">Performance Analytics</h2>
                    <p class="text-gray-400 text-sm">Week: <?= date('M d', strtotime($week_start)) ?> - <?= date('M d, Y', strtotime($week_end)) ?></p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Total Tasks</div>
                        <div class="text-3xl font-bold text-white mono"><?= number_format($total_tasks) ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Completed</div>
                        <div class="text-3xl font-bold text-[#00D991] mono"><?= number_format($completed_tasks) ?></div>
                    </div>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="text-gray-400 text-sm mb-2">Active Users</div>
                        <div class="text-3xl font-bold text-blue-400 mono"><?= number_format($total_users) ?></div>
                    </div>
                </div>

                <!-- User Performance Table -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                    <div class="mb-6">
                        <h3 class="text-xl font-bold text-white">Team Performance</h3>
                    </div>

                    <?php if (count($users) > 0): ?>
                        <div class="space-y-4">
                            <?php foreach ($users as $user):
                                $efficiency = round($user['efficiency']);
                                $rank_colors = [
                                    '🏆 Outstanding' => 'from-yellow-500 to-orange-500',
                                    '⚡ Reliable' => 'from-[#00D991] to-[#004d39]',
                                    '✅ Good' => 'from-blue-500 to-blue-600',
                                    '🧩 Needs Improvement' => 'from-gray-500 to-gray-600'
                                ];
                                $gradient = $rank_colors[$user['ai_rank']] ?? 'from-gray-500 to-gray-600';
                            ?>
                            <div class="bg-[#041019] border border-[#00D99133] rounded-lg p-5 hover:shadow-[0_0_10px_#00D99133] transition-all">
                                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 mb-2">
                                            <h4 class="text-lg font-semibold text-white"><?= htmlspecialchars($user['username']) ?></h4>
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gradient-to-r <?= $gradient ?> text-white">
                                                <?= htmlspecialchars($user['ai_rank']) ?>
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-400"><?= htmlspecialchars($user['ai_feedback']) ?></p>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-3xl font-bold text-[#00D991] mono"><?= $efficiency ?>%</div>
                                        <div class="text-xs text-gray-500">Efficiency</div>
                                    </div>
                                </div>

                                <!-- Progress Bar -->
                                <div class="mb-3">
                                    <div class="flex justify-between text-xs text-gray-400 mb-1">
                                        <span>Task Progress</span>
                                        <span class="mono"><?= $user['completed_domains'] ?>/<?= $user['total_domains'] ?> domains</span>
                                    </div>
                                    <div class="w-full bg-[#0A192F] rounded-full h-2 overflow-hidden">
                                        <div class="bg-gradient-to-r from-[#00D991] to-[#004d39] h-full rounded-full transition-all duration-300"
                                             style="width: <?= $efficiency ?>%"></div>
                                    </div>
                                </div>

                                <!-- Stats Grid -->
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-4 pt-4 border-t border-[#00D99133]">
                                    <div>
                                        <div class="text-xs text-gray-500 mb-1">Avg Speed</div>
                                        <div class="text-sm font-semibold text-white mono"><?= number_format($user['avg_speed'], 1) ?> <span class="text-xs text-gray-400">domains/day</span></div>
                                    </div>
                                    <div>
                                        <div class="text-xs text-gray-500 mb-1">Completed</div>
                                        <div class="text-sm font-semibold text-[#00D991] mono"><?= number_format($user['completed_domains']) ?> <span class="text-xs text-gray-400">domains</span></div>
                                    </div>
                                    <div>
                                        <div class="text-xs text-gray-500 mb-1">Total Tasks</div>
                                        <div class="text-sm font-semibold text-blue-400 mono"><?= number_format($user['total_domains']) ?> <span class="text-xs text-gray-400">domains</span></div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <div class="text-6xl mb-4">📊</div>
                            <div class="text-lg text-gray-400 mb-2">No performance data yet</div>
                            <div class="text-sm text-gray-500">Data will appear after users complete tasks</div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Debug Info -->
                <div class="mt-6 bg-[#0A192F] border border-[#00D99133] rounded-xl p-4">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <div>
                            <span class="text-[#00D991]">✓</span> Optimized Performance
                            <span class="mx-2">•</span>
                            Using cached data
                        </div>
                        <div>
                            <span class="mono">Page loaded in <?= number_format(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 3) ?>s</span>
                            <span class="mx-2">•</span>
                            <a href="performance-analytics-debug.php" class="text-orange-400 hover:text-orange-300">🔧 Debug</a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
