<?php
require_once '../config.php';
require_login();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Chat - TaskFlow</title>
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
                <p class="text-xs text-gray-500 mt-1"><?= $role === 'admin' ? 'Admin Panel' : 'Task Management' ?></p>
            </div>

            <nav class="space-y-2">
                <?php if ($role === 'admin'): ?>
                <a href="/admin/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>Dashboard</span>
                </a>
                <a href="/admin/users.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>👥</span><span>Users</span>
                </a>
                <a href="/admin/create_task.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>➕</span><span>Create Task</span>
                </a>
                <a href="/admin/logs.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📋</span><span>Activity Logs</span>
                </a>
                <?php else: ?>
                <a href="/user/dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#041019] rounded-lg transition-all">
                    <span>📊</span><span>Dashboard</span>
                </a>
                <?php endif; ?>

                <a href="/chat/global.php" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white rounded-lg">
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
        <main class="ml-64 flex-1 flex flex-col h-screen">
            <div class="p-8 pb-0">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-3xl font-bold text-white mb-1">💬 Global Chat</h2>
                        <p class="text-sm text-gray-400">Ruang komunikasi untuk semua user dan admin</p>
                    </div>
                    <?php if ($role === 'admin'): ?>
                    <button onclick="confirmClearChat()" class="px-4 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all border border-red-500/30 hover:border-red-500/50 flex items-center gap-2">
                        <span>🗑️</span>
                        <span>Clear Chat</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex-1 flex flex-col p-8 pt-0 overflow-hidden">
                <div class="flex-1 bg-[#0A192F] border border-[#00D99133] rounded-t-xl p-6 overflow-y-auto" id="messages-container">
                    <div id="messages" class="space-y-4">
                        <!-- Messages will be loaded here -->
                    </div>
                </div>

                <div class="bg-[#0A192F] border border-[#00D99133] border-t-0 rounded-b-xl p-4">
                    <form id="chat-form" class="flex gap-3">
                        <input type="text"
                               id="message-input"
                               placeholder="Ketik pesan..."
                               class="flex-1 bg-[#041019] border border-[#00D99133] text-white rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#00D991]"
                               autocomplete="off">
                        <button type="submit"
                                class="px-6 py-3 bg-gradient-to-r from-[#00D991] to-[#004d39] text-white font-semibold rounded-lg hover:shadow-[0_0_15px_#00D99155] transition-all">
                            Send
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        const userId = <?= $user_id ?>;
        const username = <?= json_encode($username) ?>;
        const userRole = <?= json_encode($role) ?>;
        let lastMessageId = 0;

        function loadMessages() {
            fetch('/chat/fetch_messages.php?last_id=' + lastMessageId)
                .then(res => res.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        data.messages.forEach(msg => {
                            appendMessage(msg);
                            lastMessageId = Math.max(lastMessageId, msg.id);
                        });
                        scrollToBottom();
                    }
                });
        }

        function appendMessage(msg) {
            const messagesDiv = document.getElementById('messages');
            const isAdmin = msg.role === 'admin';
            const isOwn = msg.from_user == userId;

            const messageDiv = document.createElement('div');
            messageDiv.className = `flex ${isOwn ? 'justify-end' : 'justify-start'}`;

            messageDiv.innerHTML = `
                <div class="max-w-[70%]">
                    <div class="flex items-center gap-2 mb-1 ${isOwn ? 'justify-end' : 'justify-start'}">
                        <span class="text-xs ${isAdmin ? 'text-[#00D991]' : 'text-blue-400'} font-semibold mono">${msg.username}</span>
                        ${isAdmin ? '<span class="text-xs bg-[#00D991]/20 text-[#00D991] px-2 py-0.5 rounded">Admin</span>' : ''}
                        <span class="text-xs text-gray-600">${msg.time}</span>
                    </div>
                    <div class="p-3 rounded-lg ${isAdmin ? 'bg-gradient-to-r from-[#00D991] to-[#004d39] text-white' : 'bg-[#0F2D46] text-gray-200'} break-words">
                        ${escapeHtml(msg.message)}
                    </div>
                </div>
            `;

            messagesDiv.appendChild(messageDiv);
        }

        function scrollToBottom() {
            const container = document.getElementById('messages-container');
            container.scrollTop = container.scrollHeight;
        }

        function escapeHtml(text) {
            const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        document.getElementById('chat-form').addEventListener('submit', function(e) {
            e.preventDefault();

            const input = document.getElementById('message-input');
            const message = input.value.trim();

            if (message === '') return;

            fetch('/chat/send_message.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'message=' + encodeURIComponent(message)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    loadMessages();
                }
            });
        });

        // Load messages on page load
        loadMessages();

        // Poll for new messages every 3 seconds
        setInterval(loadMessages, 3000);

        function confirmClearChat() {
            if (confirm('Are you sure you want to clear ALL messages?\nThis action cannot be undone!')) {
                fetch('/chat/clear_chat.php', {
                    method: 'POST'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('messages').innerHTML = '';
                        lastMessageId = 0;
                        alert('✓ All messages cleared successfully!');
                    } else {
                        alert('✗ Failed to clear messages: ' + data.error);
                    }
                });
            }
        }
    </script>
</body>
</html>
