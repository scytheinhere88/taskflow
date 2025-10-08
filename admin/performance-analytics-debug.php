<?php
// DEBUG VERSION - Super Simple Test
// This file will show EXACT error location

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<!-- DEBUG START -->\n";
echo "<h1>DEBUG MODE - Testing Admin Performance Analytics</h1>";
echo "<pre>";

// Step 1: Test config.php
echo "\n=== STEP 1: Testing config.php ===\n";
try {
    require_once '../config.php';
    echo "✅ config.php loaded successfully\n";
    echo "✅ PDO connection: " . (isset($pdo) ? "EXISTS" : "NOT FOUND") . "\n";
} catch (Exception $e) {
    echo "❌ ERROR loading config.php: " . $e->getMessage() . "\n";
    die("STOP: Cannot proceed without config.php\n");
}

// Step 2: Test admin check
echo "\n=== STEP 2: Testing admin authentication ===\n";
try {
    if (function_exists('require_admin')) {
        echo "✅ require_admin() function exists\n";
        // Don't call it yet, just check existence
    } else {
        echo "❌ require_admin() function NOT FOUND in config.php\n";
    }

    // Check session
    if (session_status() === PHP_SESSION_ACTIVE) {
        echo "✅ Session is active\n";
        echo "   Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
        echo "   Session role: " . ($_SESSION['role'] ?? 'NOT SET') . "\n";
    } else {
        echo "⚠️  Session not started\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR with session: " . $e->getMessage() . "\n";
}

// Step 3: Test database connection
echo "\n=== STEP 3: Testing database connection ===\n";
try {
    $test = $pdo->query("SELECT 1 as test");
    $result = $test->fetch();
    echo "✅ Database connection: WORKING\n";
    echo "✅ Query test result: " . $result['test'] . "\n";
} catch (Exception $e) {
    echo "❌ ERROR with database: " . $e->getMessage() . "\n";
    die("STOP: Cannot proceed without database\n");
}

// Step 4: Test tables exist
echo "\n=== STEP 4: Testing required tables ===\n";
$required_tables = ['users', 'tasks', 'subtasks', 'performance_cache'];
foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table LIMIT 1");
        $count = $stmt->fetch()['count'];
        echo "✅ Table '$table': EXISTS (rows: $count)\n";
    } catch (Exception $e) {
        echo "❌ Table '$table': NOT FOUND or ERROR\n";
        echo "   Error: " . $e->getMessage() . "\n";
    }
}

// Step 5: Test performance_cache structure
echo "\n=== STEP 5: Testing performance_cache structure ===\n";
try {
    $stmt = $pdo->query("DESCRIBE performance_cache");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ performance_cache columns:\n";
    foreach ($columns as $col) {
        echo "   - $col\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR getting table structure: " . $e->getMessage() . "\n";
}

// Step 6: Test indexes
echo "\n=== STEP 6: Testing database indexes ===\n";
try {
    $stmt = $pdo->query("SHOW INDEX FROM performance_cache");
    $indexes = $stmt->fetchAll();
    echo "✅ Indexes found: " . count($indexes) . "\n";
    foreach ($indexes as $idx) {
        echo "   - {$idx['Key_name']} on {$idx['Column_name']}\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR getting indexes: " . $e->getMessage() . "\n";
}

// Step 7: Test simple performance calculation
echo "\n=== STEP 7: Testing simple query ===\n";
try {
    $week_start = date('Y-m-d', strtotime('monday this week'));
    echo "Current week_start: $week_start\n";

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND is_active = 1");
    $user_count = $stmt->fetch()['count'];
    echo "✅ Active users found: $user_count\n";

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM performance_cache WHERE week_start = ?");
    $stmt->execute([$week_start]);
    $cache_count = $stmt->fetch()['count'];
    echo "✅ Cached performance entries for this week: $cache_count\n";

} catch (Exception $e) {
    echo "❌ ERROR with queries: " . $e->getMessage() . "\n";
}

// Step 8: Test function definition
echo "\n=== STEP 8: Testing function availability ===\n";

// Try to define simple test function
try {
    if (!function_exists('testCalculatePerformance')) {
        function testCalculatePerformance($pdo, $user_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tasks WHERE assigned_to = ?");
            $stmt->execute([$user_id]);
            return $stmt->fetch()['count'];
        }
    }
    echo "✅ Test function defined successfully\n";

    // Test it
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'user' LIMIT 1");
    $test_user = $stmt->fetch();
    if ($test_user) {
        $task_count = testCalculatePerformance($pdo, $test_user['id']);
        echo "✅ Test function executed: User {$test_user['id']} has $task_count tasks\n";
    } else {
        echo "⚠️  No test user found\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR with function: " . $e->getMessage() . "\n";
}

// Step 9: Memory and execution time
echo "\n=== STEP 9: System resources ===\n";
echo "Memory usage: " . round(memory_get_usage() / 1024 / 1024, 2) . " MB\n";
echo "Memory limit: " . ini_get('memory_limit') . "\n";
echo "Max execution time: " . ini_get('max_execution_time') . " seconds\n";
echo "PHP version: " . PHP_VERSION . "\n";

// Final summary
echo "\n=== SUMMARY ===\n";
echo "✅ If you see this, basic setup is WORKING!\n";
echo "❌ Check above for any errors marked with ❌\n";
echo "\nNext step: Copy any error messages and send to developer\n";

echo "</pre>";
echo "<!-- DEBUG END -->\n";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Complete</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f0f0f0; }
        pre { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; }
    </style>
</head>
<body>
    <h2>Debug Test Complete</h2>
    <p>If you see errors above, screenshot and send to developer.</p>
    <p>If all green checkmarks, the issue is in the main performance-analytics.php file.</p>
    <p><a href="dashboard.php">← Back to Dashboard</a></p>
</body>
</html>
