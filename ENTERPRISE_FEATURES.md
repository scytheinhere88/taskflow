# CDN JS Host TaskFlow - Enterprise Features

## Overview
This document covers the enterprise-grade analytics, goal tracking, and AI-powered performance evaluation modules added to TaskFlow.

## New Modules

### 1. AI Goal Tracker (`/admin/goals.php`)

**Purpose:** Define, monitor, and evaluate team or individual performance goals with AI-powered progress summaries.

**Features:**
- Create goals with title, description, target value, and deadline
- Auto-update progress based on completed domains
- AI-generated progress summaries with motivational messages
- Visual progress tracking with color-coded status
- Automatic status changes (active → achieved/failed)

**Access:** Admin only

**AI Summary Examples:**
- "Team sudah mencapai 63% dari target bulan ini. Perlu +18 domain/hari untuk mencapai target tepat waktu 💪."
- "🎉 Luar biasa! Tim sudah mencapai target dengan sempurna!"

### 2. Team Overview Dashboard (`/dashboard/team-overview.php`)

**Purpose:** Shared dashboard displaying collective team performance and leaderboards.

**Features:**
- Team-wide statistics (progress %, domains completed, weekly performance)
- Top 5 performers leaderboard with completion rates
- Weekly highlights with AI-generated summaries
- Admin broadcast messaging system
- Team workload visualization with Chart.js

**Access:** All users (admin and regular users)

**Components:**
- Stats cards showing overall progress
- AI weekly summary comparing current vs previous week
- Admin broadcast box for team announcements
- Leaderboard with rankings
- Stacked bar chart showing completed vs remaining work per user

### 3. Performance Analytics Center (`/admin/performance-analytics.php`)

**Purpose:** Root-level analytics dashboard with comprehensive performance metrics and AI insights.

**Features:**
- Performance overview cards (total tasks, avg duration, domains done, team efficiency)
- Interactive filters (user, date range)
- User performance ranking table with AI feedback
- Activity heatmap showing daily user activity (last 7 days)
- AI weekly summary analyzing top performers and trends
- Export functionality (CSV & PDF)

**Access:** Admin only

**Metrics Tracked:**
- Efficiency Score = (on-time rate × completion rate) / 100
- Average Speed = domains completed per day
- On-time Rate = percentage of tasks completed before deadline
- AI Rank categories: Outstanding (90%+), Reliable (75-89%), Good (60-74%), Needs Improvement (<60%)

### 4. Personal Performance Dashboard (`/user/performance.php`)

**Purpose:** Individual performance tracking with AI feedback and historical trends.

**Features:**
- AI-powered performance feedback addressing user by name
- Performance stats cards (efficiency, speed, on-time rate, weekly completions)
- Activity timeline chart (last 7 days)
- Performance trend chart (last 4 weeks)
- Active tasks overview with progress bars
- Performance history with weekly breakdowns

**Access:** Regular users only

**Charts:**
- Line chart: Daily domain completions
- Bar chart: Weekly efficiency trend

### 5. AI-Assisted Performance Evaluation

**Purpose:** Automatic weekly ranking system with personalized feedback.

**Algorithm:**
```php
$efficiency = ($on_time_rate * $completion_rate) / 100;

if ($efficiency >= 90) {
    $rank = "🏆 Outstanding";
    $feedback = "Luar biasa, {$user}! Kamu selalu konsisten dan cepat.";
} elseif ($efficiency >= 75) {
    $rank = "⚡ Reliable";
    $feedback = "Bagus, {$user}. Coba pertahankan ritme biar makin solid.";
} elseif ($efficiency >= 60) {
    $rank = "✅ Good";
    $feedback = "{$user}, kamu on track tapi masih ada ruang untuk improvement.";
} else {
    $rank = "🧩 Needs Improvement";
    $feedback = "{$user}, perlu perbaikan dalam stabilitas dan manajemen waktu.";
}
```

**Performance Caching:**
Results are cached in `performance_cache` table for quick retrieval and historical tracking.

## Database Schema Updates

### New Tables

#### `goals`
```sql
CREATE TABLE goals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  target_value INT NOT NULL,
  progress_value INT DEFAULT 0,
  deadline DATE NOT NULL,
  status ENUM('active','achieved','failed') DEFAULT 'active',
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
);
```

#### `performance_cache`
```sql
CREATE TABLE performance_cache (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  week_start DATE NOT NULL,
  week_end DATE NOT NULL,
  total_tasks INT DEFAULT 0,
  completed_tasks INT DEFAULT 0,
  total_domains INT DEFAULT 0,
  completed_domains INT DEFAULT 0,
  avg_speed FLOAT DEFAULT 0,
  efficiency FLOAT DEFAULT 0,
  on_time_rate FLOAT DEFAULT 0,
  ai_rank VARCHAR(50),
  ai_feedback TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### `broadcasts`
```sql
CREATE TABLE broadcasts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message TEXT NOT NULL,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## API Endpoints

### `/api/calculate_performance.php`

**Purpose:** Calculate and cache user performance metrics for current week.

**Parameters:**
- `user_id` (optional, admin only) - Calculate for specific user

**Response:**
```json
{
  "success": true,
  "data": {
    "total_tasks": 10,
    "completed_tasks": 8,
    "total_domains": 150,
    "completed_domains": 120,
    "avg_speed": 17.14,
    "efficiency": 85.5,
    "on_time_rate": 87.5,
    "ai_rank": "⚡ Reliable",
    "ai_feedback": "Bagus, Leo. Performa solid! Coba pertahankan ritme ini biar makin stabil."
  }
}
```

## Navigation Updates

### Admin Navigation
- Dashboard
- Users
- Create Task
- **🎯 Goals** (NEW)
- **📈 Analytics** (NEW)
- **👨‍💼 Team Overview** (NEW)
- Activity Logs
- Global Chat

### User Navigation
- **My Tasks** (renamed from Dashboard)
- **⚡ My Performance** (NEW)
- **👨‍💼 Team Overview** (NEW)
- Global Chat

## AI Insight Examples

### Goal Tracker
- "Team sudah mencapai 63% dari target 'Upload 500 domains'. Perlu +18 domain/hari untuk mencapai target tepat waktu 💪."
- "Mantap! Tinggal 35 lagi, push terus!"

### Team Overview
- "🔥 Tim CDN JS Host menyelesaikan 412 domain minggu ini — 14% lebih cepat dari minggu lalu!"
- "Tim CDN JS Host menyelesaikan 380 domain minggu ini — perlu lebih fokus, turun 8% dari minggu lalu."

### Performance Analytics
- "Kacuak dan Leo menunjukkan peningkatan signifikan (+12% speed). Namun aktivitas tim menurun 8% di hari Sabtu dan Minggu."

### Personal Performance
- "Luar biasa, Kacuak! Kamu selalu konsisten dan cepat dalam menyelesaikan task."
- "Leo, kamu on track tapi masih ada ruang untuk improvement di kecepatan dan konsistensi."

## Visualization with Chart.js

All modules use Chart.js 4.x for data visualization:

**Charts Included:**
- Stacked bar chart (Team Overview - workload distribution)
- Line chart (Personal Performance - activity timeline)
- Bar chart (Personal Performance - efficiency trend)

**Styling:**
- Background colors use TaskFlow theme (#00D991, #0F2D46)
- Dark grid lines (#00D99133)
- Light text color (#9CA3AF, #E5E7EB)

## Export Functionality

### CSV Export
Available in Performance Analytics page. Exports full ranking table with all metrics.

### PDF Export
Uses browser print functionality (window.print()) with optimized print styles.

## Performance Optimization

1. **Caching:** Performance data cached weekly in `performance_cache` table
2. **AJAX Updates:** Team overview uses 3-second polling for real-time updates
3. **Indexed Queries:** All performance queries use indexed columns
4. **Batch Calculation:** API calculates all users in one request cycle

## Security Considerations

- All performance endpoints require authentication
- Admin-only access enforced for analytics and goals
- CSRF protection on all forms
- SQL injection prevention via prepared statements
- XSS protection with htmlspecialchars()

## Usage Recommendations

### For Admins
1. Set monthly goals at the start of each month
2. Review analytics weekly to identify bottlenecks
3. Use broadcasts for team motivation and announcements
4. Export reports for stakeholder meetings

### For Users
1. Check personal performance weekly to track progress
2. Review AI feedback for improvement suggestions
3. Compare with team overview to see relative standing
4. Focus on efficiency metrics to improve ranking

## Future Enhancements

Potential additions:
- Email notifications for goal achievements
- Predictive analytics for deadline risk
- Custom goal types (time-based, quality-based)
- Integration with external reporting tools
- Mobile-responsive chart interactions
- Advanced filtering (department, project type)

## Troubleshooting

### Performance data not showing
- Ensure `performance_cache` table exists
- Manually trigger calculation via `/api/calculate_performance.php`
- Check user has completed at least one task

### Charts not rendering
- Verify Chart.js CDN is accessible
- Check browser console for JavaScript errors
- Ensure PHP data arrays are properly JSON encoded

### Goals not updating progress
- Verify subtasks table has completed domains
- Check goal status update query runs on page load
- Ensure goals table has proper foreign keys

## Support

For issues or feature requests, contact your system administrator.

---

**Version:** 2.0 Enterprise Edition
**Last Updated:** October 2025
