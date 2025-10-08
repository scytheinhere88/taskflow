<?php
require_once '../config.php';
require_admin();

$message = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password, $role]);
            $message = '<div class="bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg mb-6">User berhasil ditambahkan!</div>';
        } catch (PDOException $e) {
            $message = '<div class="bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6">Error: Username sudah ada</div>';
        }
    }
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    if ($user_id !== $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $message = '<div class="bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg mb-6">User berhasil dihapus!</div>';
    }
}

// Get all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - TaskFlow</title>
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
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
            <div class="max-w-6xl mx-auto">
                <h2 class="text-3xl font-bold text-white mb-8">Manage Users</h2>

                <?= $message ?>

                <!-- Create User Form -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6 mb-8">
                    <h3 class="text-xl font-bold text-white mb-4">Add New User</h3>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                            <input type="text" name="username" required
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Email</label>
                            <input type="email" name="email" required
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                            <input type="password" name="password" required
                                   class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Role</label>
                            <select name="role" required
                                    class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#00D991]">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit"
                                    class="px-6 py-2 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                                Create User
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Users List -->
                <div class="bg-[#0A192F] border border-[#00D99133] rounded-xl p-6">
                    <h3 class="text-xl font-bold text-white mb-4">All Users</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-[#00D99133] text-left">
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Username</th>
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Email</th>
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Role</th>
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Status</th>
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Created</th>
                                    <th class="pb-3 text-sm font-semibold text-gray-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <?php foreach ($users as $user): ?>
                                <tr class="border-b border-[#00D99133]/50 hover:bg-[#041019] transition-all">
                                    <td class="py-4 text-white mono"><?= htmlspecialchars($user['username']) ?></td>
                                    <td class="py-4 text-gray-400"><?= htmlspecialchars($user['email']) ?></td>
                                    <td class="py-4">
                                        <span class="px-2 py-1 rounded text-xs font-semibold <?= $user['role'] === 'admin' ? 'bg-purple-500/20 text-purple-400' : 'bg-blue-500/20 text-blue-400' ?>">
                                            <?= strtoupper($user['role']) ?>
                                        </span>
                                    </td>
                                    <td class="py-4">
                                        <span class="px-2 py-1 rounded text-xs font-semibold <?= $user['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400' ?>">
                                            <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="py-4 text-gray-400"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                    <td class="py-4">
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= $user['id'] ?>"
                                           onclick="return confirm('Yakin ingin menghapus user ini?')"
                                           class="text-red-400 hover:text-red-300 text-xs">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
