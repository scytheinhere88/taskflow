<?php
/**
 * Script untuk update password user admin ke "admin88"
 *
 * Cara menggunakan:
 * 1. Upload file ini ke server
 * 2. Akses via browser: http://yourdomain.com/update_admin_password.php
 * 3. Atau jalankan via CLI: php update_admin_password.php
 * 4. HAPUS file ini setelah selesai untuk keamanan
 */

require_once 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Update Admin Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #0A192F;
            color: #E6F1FF;
        }
        .success { color: #00D991; }
        .error { color: #ff6b6b; }
        .info { color: #4ecdc4; }
        pre {
            background: #041019;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #00D99133;
        }
    </style>
</head>
<body>";

echo "<h1>🔧 Update Password Admin</h1>";

try {
    // Generate hash baru untuk password "admin88"
    $new_password = 'admin88';
    $new_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);

    echo "<div class='info'>";
    echo "<p><strong>Password baru:</strong> $new_password</p>";
    echo "<p><strong>Hash yang akan digunakan:</strong></p>";
    echo "<pre>$new_hash</pre>";
    echo "</div>";

    // Verify hash valid
    if (password_verify($new_password, $new_hash)) {
        echo "<p class='success'>✓ Hash valid, melanjutkan update...</p>";

        // Update database
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $result = $stmt->execute([$new_hash]);

        if ($result) {
            echo "<p class='success'>✓ Password berhasil diupdate!</p>";

            // Test login
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
            $stmt->execute();
            $user = $stmt->fetch();

            if ($user && password_verify('admin88', $user['password'])) {
                echo "<p class='success'>✓ Test login berhasil! Password 'admin88' sudah aktif.</p>";
                echo "<hr>";
                echo "<h3>Login Credentials:</h3>";
                echo "<pre>";
                echo "Username: admin\n";
                echo "Password: admin88\n";
                echo "Role: " . $user['role'] . "\n";
                echo "Email: " . $user['email'];
                echo "</pre>";

                echo "<p class='error'><strong>⚠️ PENTING: Hapus file ini setelah selesai untuk keamanan!</strong></p>";
                echo "<p>File yang harus dihapus: <code>update_admin_password.php</code></p>";
            } else {
                echo "<p class='error'>✗ Test login gagal. Coba jalankan script lagi.</p>";
            }
        } else {
            echo "<p class='error'>✗ Gagal update database</p>";
        }
    } else {
        echo "<p class='error'>✗ Hash tidak valid</p>";
    }

} catch (Exception $e) {
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body></html>";
