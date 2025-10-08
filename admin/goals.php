<?php
require_once '../config.php';
require_admin();

$message = '';

// Handle goal creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $target_value = (int)$_POST['target_value'];
        $deadline = $_POST['deadline'];

        try {
            $stmt = $pdo->prepare("INSERT INTO goals (title, description, target_value, deadline, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $target_value, $deadline, $_SESSION['user_id']]);
            $message = '<div class="bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg mb-6">Goal berhasil dibuat!</div>';
        } catch (PDOException $e) {
            $message = '<div class="bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Handle goal deletion
if (isset($_GET['delete'])) {
    $goal_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM goals WHERE id = ?");
    $stmt->execute([$goal_id]);
    $message = '<div class="bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg mb-6">Goal berhasil dihapus!</div>';
}

// Update goal progress based on completed subtasks
$pdo->query("
    UPDATE goals g
    SET g.progress_value = (
        SELECT COUNT(*) FROM subtasks WHERE is_done = 1
    )
");

// Update goal status based on deadline and progress
$pdo->query("
    UPDATE goals
    SET status = CASE
        WHEN progress_value >= target_value THEN 'achieved'
        WHEN deadline < CURDATE() AND progress_value < target_value THEN 'failed'
        ELSE 'active'
    END
    WHERE status = 'active' OR (status = 'failed' AND progress_value >= target_value)
");

// Get all goals
$stmt = $pdo->query("
    SELECT g.*, u.username as creator_name
    FROM goals g
    LEFT JOIN users u ON g.created_by = u.id
    ORDER BY
        CASE g.status
            WHEN 'active' THEN 1
            WHEN 'achieved' THEN 2
            WHEN 'failed' THEN 3
        END,
        g.deadline ASC
");
$goals = $stmt->fetchAll();

// Calculate AI summary
$stmt = $pdo->query("SELECT COUNT(*) as total FROM subtasks WHERE is_done = 1");
$total_completed = $stmt->fetch()['total'];

$active_goal = null;
foreach ($goals as $goal) {
    if ($goal['status'] === 'active') {
        $active_goal = $goal;
        break;
    }
}

$ai_summary = '';
if ($active_goal) {
    $progress_pct = $active_goal['target_value'] > 0 ? round(($active_goal['progress_value'] / $active_goal['target_value']) * 100) : 0;
    $remaining = $active_goal['target_value'] - $active_goal['progress_value'];

    $today = new DateTime();
    $deadline = new DateTime($active_goal['deadline']);
    $days_left = max(1, (int)$today->diff($deadline)->format('%r%a'));

    if ($progress_pct >= 100) {
        $ai_summary = "🎉 Luar biasa! Tim sudah mencapai target \"{$active_goal['title']}\" dengan sempurna!";
    } elseif ($progress_pct >= 80) {
        $ai_summary = "Team sudah mencapai {$progress_pct}% dari target \"{$active_goal['title']}\". Tinggal {$remaining} lagi, push terus! 💪";
    } else {
        $per_day = ceil($remaining / max(1, $days_left));
        $ai_summary = "Team sudah mencapai {$progress_pct}% dari target \"{$active_goal['title']}\". Perlu +{$per_day} domain/hari untuk mencapai target tepat waktu 💪.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Goals - TaskFlow</title>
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
                <a href="/admin/goals.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
                    <span>🎯</span><span>Goals</span>
                </a>
                <a href="/admin/performance-analytics.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📈</span><span>Analytics</span>
                </a>
                <a href="/dashboard/team-overview.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👨‍💼</span><span>Team Overview</span>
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
            <div class="max-w-7xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">🎯 Goal Tracker</h2>

                <?= $message ?>

                <!-- AI Summary -->
                <?php if ($ai_summary): ?>
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8 shadow-[0_0_20px_#00D99122]">
                    <div class="flex items-start gap-4">
                        <div class="text-4xl">🤖</div>
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-[#00D991] mb-2">AI Assistant</h3>
                            <p class="text-gray-300"><?= htmlspecialchars($ai_summary) ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Create Goal Form -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8">
                    <h3 class="text-xl font-bold text-white mb-4">Create New Goal</h3>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Goal Title</label>
                            <input type="text" name="title" required
                                   placeholder="e.g., Upload 500 domains this month"
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Description</label>
                            <textarea name="description" rows="2" required
                                      placeholder="Describe the goal..."
                                      class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Target Value (domains)</label>
                            <input type="number" name="target_value" required min="1"
                                   placeholder="500"
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Deadline</label>
                            <input type="date" name="deadline" required
                                   min="<?= date('Y-m-d') ?>"
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit"
                                    class="px-6 py-2 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                                Create Goal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Goals Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($goals as $goal):
                        $progress = $goal['target_value'] > 0 ? round(($goal['progress_value'] / $goal['target_value']) * 100) : 0;
                        $remaining = $goal['target_value'] - $goal['progress_value'];

                        $today = new DateTime();
                        $deadline = new DateTime($goal['deadline']);
                        $days_left = (int)$today->diff($deadline)->format('%r%a');

                        $status_colors = [
                            'active' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                            'achieved' => 'bg-green-500/20 text-green-400 border-green-500/30',
                            'failed' => 'bg-red-500/20 text-red-400 border-red-500/30'
                        ];
                    ?>
                    <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 hover:shadow-[0_0_15px_#00D99155] transition-all">
                        <div class="flex items-start justify-between mb-4">
                            <h3 class="text-lg font-bold text-white flex-1"><?= htmlspecialchars($goal['title']) ?></h3>
                            <span class="px-2 py-1 rounded text-xs font-semibold border <?= $status_colors[$goal['status']] ?>">
                                <?= strtoupper($goal['status']) ?>
                            </span>
                        </div>

                        <p class="text-sm text-gray-400 mb-4"><?= htmlspecialchars($goal['description']) ?></p>

                        <div class="mb-4">
                            <div class="flex justify-between text-xs text-gray-400 mb-1">
                                <span>Progress</span>
                                <span class="mono"><?= $goal['progress_value'] ?>/<?= $goal['target_value'] ?> (<?= $progress ?>%)</span>
                            </div>
                            <div class="w-full bg-[#041019] rounded-full h-2 overflow-hidden">
                                <div class="<?= $goal['status'] === 'achieved' ? 'bg-gradient-to-r from-green-500 to-green-700' : ($goal['status'] === 'failed' ? 'bg-gradient-to-r from-red-500 to-red-700' : 'bg-gradient-to-r from-[#00D991] to-[#004d39]') ?> h-full rounded-full transition-all duration-300"
                                     style="width: <?= min(100, $progress) ?>%"></div>
                            </div>
                        </div>

                        <div class="space-y-2 text-sm mb-4">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Deadline:</span>
                                <span class="text-white"><?= date('d M Y', strtotime($goal['deadline'])) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Days Left:</span>
                                <span class="<?= $days_left < 0 ? 'text-red-400' : ($days_left <= 3 ? 'text-yellow-400' : 'text-[#00D991]') ?> font-semibold">
                                    <?= $days_left < 0 ? 'Expired' : ($days_left == 0 ? 'Today' : $days_left . ' days') ?>
                                </span>
                            </div>
                            <?php if ($goal['status'] === 'active' && $remaining > 0 && $days_left > 0): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Target/day:</span>
                                <span class="text-[#00D991] font-semibold mono"><?= ceil($remaining / max(1, $days_left)) ?> domains</span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($goal['status'] === 'active'): ?>
                        <a href="?delete=<?= $goal['id'] ?>"
                           onclick="return confirm('Yakin ingin menghapus goal ini?')"
                           class="block w-full text-center px-4 py-2 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm hover:bg-red-500/20 transition-all">
                            Delete Goal
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($goals)): ?>
                    <div class="col-span-full text-center py-12 text-gray-500">
                        Belum ada goal yang dibuat
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
