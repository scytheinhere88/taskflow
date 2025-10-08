# CDN JS Host TaskFlow

A futuristic internal task tracking system built with PHP 8.2, MySQL, TailwindCSS, and Vanilla JavaScript.

## Features

### For Admins
- Full user management (add/edit/delete users)
- Create tasks with automatic domain-to-subtask conversion
- Real-time progress monitoring for all users
- Detailed activity logs
- Global chat system

### For Users
- Dashboard with task tabs (New, Ongoing, Done)
- Interactive domain checklist
- Real-time progress tracking
- AI-style personalized progress insights
- Global chat communication

## Installation

### 1. Database Setup

Import the SQL schema:

```bash
mysql -u root -p < setup.sql
```

Or manually create the database:

```sql
mysql -u root -p
source setup.sql
```

### 2. Configure Database Connection

Edit `config.php` and update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'taskflow_db');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

### 3. Upload to CyberPanel

1. Upload all files to your domain's public directory (e.g., `/home/username/public_html/`)
2. Ensure proper file permissions:
   ```bash
   chmod 755 /path/to/project
   chmod 644 /path/to/project/*.php
   ```

### 4. Apache Configuration

The application works with standard Apache + PHP setup. Ensure `.htaccess` support is enabled if needed.

## Default Login Credentials

**Admin Account:**
- Username: `root`
- Password: `password123`

**User Accounts:**
- Username: `leo` | Password: `password123`
- Username: `kacuak` | Password: `password123`

## Directory Structure

```
/
├── config.php              # Database configuration
├── login.php               # Login page
├── logout.php              # Logout handler
├── setup.sql               # Database schema
│
├── /admin/                 # Admin panel
│   ├── dashboard.php       # Admin dashboard
│   ├── users.php           # User management
│   ├── create_task.php     # Task creation
│   ├── view_task.php       # Task details
│   └── logs.php            # Activity logs
│
├── /user/                  # User panel
│   ├── dashboard.php       # User dashboard
│   └── view_task.php       # Task details & checklist
│
└── /chat/                  # Chat system
    ├── global.php          # Chat interface
    ├── send_message.php    # Send message handler
    └── fetch_messages.php  # Fetch messages API
```

## Key Features Explained

### 1. Task Creation with Domain Splitting
Admin enters domains (one per line) in a textarea. Each domain automatically becomes a subtask that users can check off.

### 2. Personalized AI Insights
The system generates motivational messages based on:
- User's name
- Remaining domains
- Days until deadline
- Current progress percentage

Example:
```
"Leo, sisa domain yang belum kamu up 35.
Dengan 3 hari tersisa, kamu perlu selesain minimal 12/hari buat on track 🔥."
```

### 3. Real-time Progress Tracking
- Progress bars update instantly when users check domains
- Admin sees all updates in real-time
- Status automatically changes: New → Ongoing → Done

### 4. Global Chat System
- Sidebar-based chat accessible to all users
- Admin messages styled with green gradient
- User messages styled with dark blue
- Updates every 3 seconds via AJAX polling

## Security Features

- Session-based authentication
- Password hashing with `password_hash()`
- CSRF protection on all forms
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- Role-based access control

## Browser Support

- Chrome (recommended)
- Firefox
- Safari
- Edge

## Requirements

- PHP 8.2 or higher
- MySQL 5.7 or higher
- Apache web server
- Modern web browser with JavaScript enabled

## Troubleshooting

### Database Connection Error
Check your `config.php` credentials and ensure MySQL is running.

### Blank Page
Enable PHP error reporting:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Chat Not Updating
Ensure JavaScript is enabled and check browser console for errors.

## Support

For issues or questions, contact your system administrator.

## License

Internal use only - CDN JS Host TaskFlow
