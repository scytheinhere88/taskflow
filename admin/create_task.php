<?php
require_once '../config.php';
require_admin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $assigned_to = (int)$_POST['assigned_to'];
        $deadline = $_POST['deadline'];
        $domains = trim($_POST['domains']);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO tasks (title, description, assigned_to, deadline, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $assigned_to, $deadline, $_SESSION['user_id']]);
            $task_id = $pdo->lastInsertId();

            $domain_list = array_filter(array_map('trim', explode("\n", $domains)));

            $stmt = $pdo->prepare("INSERT INTO subtasks (task_id, domain_name) VALUES (?, ?)");
            foreach ($domain_list as $domain) {
                if (!empty($domain)) {
                    $stmt->execute([$task_id, $domain]);
                }
            }

            log_activity($pdo, $_SESSION['user_id'], $task_id, 'task_created', "Task '$title' created with " . count($domain_list) . " domains");

            $pdo->commit();

            header('Location: /admin/dashboard.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = '<div class="bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

$stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'user' AND is_active = 1 ORDER BY username");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Task - TaskFlow</title>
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
                <a href="/admin/create_task.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
            <div class="max-w-4xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">Create New Task</h2>

                <?= $message ?>

                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-8">
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Task Title</label>
                            <input type="text" name="title" required
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]"
                                   placeholder="e.g., Upload CDN JS Files - Batch 1">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Description</label>
                            <textarea name="description" rows="4" required
                                      class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]"
                                      placeholder="Describe the task details..."></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Assign To</label>
                                <select name="assigned_to" required
                                        class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                                    <option value="">Select User</option>
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['username']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Deadline</label>
                                <input type="date" name="deadline" required
                                       min="<?= date('Y-m-d') ?>"
                                       class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Domain List</label>
                            <p class="text-xs text-gray-500 mb-2">Enter one domain per line. Each domain will become a subtask.</p>
                            <textarea name="domains" rows="12" required
                                      class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991] mono text-sm"
                                      placeholder="example1.com&#10;example2.com&#10;example3.com"></textarea>
                        </div>

                        <div class="flex gap-4">
                            <button type="submit"
                                    class="px-6 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white font-semibold rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                                Create Task
                            </button>
                            <a href="/admin/dashboard.php"
                               class="px-6 py-3 bg-[#041019] border border-[#00D99133] text-gray-400 rounded-lg hover:bg-[#0A192F] transition-all">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
