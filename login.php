<?php
require_once 'config.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            $redirect = $user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Username atau password salah';
        }
    } else {
        $error = 'Silakan isi username dan password';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CDN JS Host TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-gradient-to-br from-[#030712] via-[#0A192F] to-[#041019] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-[#0A192F] border border-[#00D99133] rounded-2xl shadow-2xl p-8 backdrop-blur-lg">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-[#00D991] to-[#004d39] mb-2 mono">
                    TaskFlow
                </h1>
                <p class="text-gray-400 text-sm">CDN JS Host Task Management</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6 text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                    <input type="text" name="username" required
                           class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991] focus:border-transparent transition-all"
                           placeholder="Masukkan username">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991] focus:border-transparent transition-all"
                           placeholder="Masukkan password">
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-[#00D991] to-[#004d39] text-white font-semibold py-3 rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all duration-300 transform hover:scale-[1.02]">
                    Login
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-gray-500">
                <p class="mb-2">For More Info? @Zephyper</p>
            </div>
        </div>
    </div>
</body>
</html>
