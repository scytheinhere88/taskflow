<?php
// Performance calculation functions
// Shared across multiple pages for efficiency

function calculateUserPerformance($pdo, $user_id, $week_start, $week_end) {
    // Get tasks assigned in this period
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT t.id) as total_tasks,
            COUNT(st.id) as total_domains,
            SUM(CASE WHEN st.is_done = 1 THEN 1 ELSE 0 END) as completed_domains,
            SUM(CASE WHEN st.is_done = 1 AND st.completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as week_completed,
            SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN t.status = 'done' AND t.deadline >= t.updated_at THEN 1 ELSE 0 END) as on_time_tasks
        FROM tasks t
        LEFT JOIN subtasks st ON t.id = st.task_id
        WHERE t.assigned_to = ?
    ");
    $stmt->execute([$week_start, $week_end . ' 23:59:59', $user_id]);
    $stats = $stmt->fetch();

    // Calculate metrics
    $total_tasks = max(1, $stats['total_tasks']);
    $completed_tasks = $stats['completed_tasks'] ?? 0;
    $on_time_rate = round((($stats['on_time_tasks'] ?? 0) / $total_tasks) * 100, 1);

    $total_domains = max(1, $stats['total_domains']);
    $completed_domains = $stats['completed_domains'] ?? 0;
    $completion_rate = round(($completed_domains / $total_domains) * 100, 1);

    // Calculate average speed (domains per day) for the week
    $days = 7;
    $avg_speed = round(($stats['week_completed'] ?? 0) / $days, 2);

    // Calculate efficiency score
    $efficiency = round(($on_time_rate * $completion_rate) / 100, 1);

    // Determine AI rank and feedback
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    $username = $user_data['username'] ?? 'User';

    if ($efficiency >= 90) {
        $ai_rank = "🏆 Outstanding";
        $ai_feedback = "Luar biasa, {$username}! Kamu selalu konsisten dan cepat dalam menyelesaikan task.";
    } elseif ($efficiency >= 75) {
        $ai_rank = "⚡ Reliable";
        $ai_feedback = "Bagus, {$username}. Performa solid! Coba pertahankan ritme ini biar makin stabil.";
    } elseif ($efficiency >= 60) {
        $ai_rank = "✅ Good";
        $ai_feedback = "{$username}, kamu on track tapi masih ada ruang untuk improvement di kecepatan dan konsistensi.";
    } else {
        $ai_rank = "🧩 Needs Improvement";
        $ai_feedback = "{$username}, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.";
    }

    return [
        'total_tasks' => $total_tasks,
        'completed_tasks' => $completed_tasks,
        'total_domains' => $total_domains,
        'completed_domains' => $completed_domains,
        'avg_speed' => $avg_speed,
        'efficiency' => $efficiency,
        'on_time_rate' => $on_time_rate,
        'ai_rank' => $ai_rank,
        'ai_feedback' => $ai_feedback
    ];
}

function cacheUserPerformance($pdo, $user_id, $week_start, $week_end, $performance) {
    // Cache the result in database
    $stmt = $pdo->prepare("
        INSERT INTO performance_cache
        (user_id, week_start, week_end, total_tasks, completed_tasks, total_domains, completed_domains, avg_speed, efficiency, on_time_rate, ai_rank, ai_feedback)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        total_tasks = VALUES(total_tasks),
        completed_tasks = VALUES(completed_tasks),
        total_domains = VALUES(total_domains),
        completed_domains = VALUES(completed_domains),
        avg_speed = VALUES(avg_speed),
        efficiency = VALUES(efficiency),
        on_time_rate = VALUES(on_time_rate),
        ai_rank = VALUES(ai_rank),
        ai_feedback = VALUES(ai_feedback)
    ");

    $stmt->execute([
        $user_id,
        $week_start,
        $week_end,
        $performance['total_tasks'],
        $performance['completed_tasks'],
        $performance['total_domains'],
        $performance['completed_domains'],
        $performance['avg_speed'],
        $performance['efficiency'],
        $performance['on_time_rate'],
        $performance['ai_rank'],
        $performance['ai_feedback']
    ]);
}

function getCachedPerformance($pdo, $user_id, $week_start) {
    $stmt = $pdo->prepare("SELECT * FROM performance_cache WHERE user_id = ? AND week_start = ?");
    $stmt->execute([$user_id, $week_start]);
    return $stmt->fetch();
}

function calculateAndCachePerformance($pdo, $user_id, $week_start, $week_end) {
    $performance = calculateUserPerformance($pdo, $user_id, $week_start, $week_end);
    cacheUserPerformance($pdo, $user_id, $week_start, $week_end, $performance);
    return $performance;
}
