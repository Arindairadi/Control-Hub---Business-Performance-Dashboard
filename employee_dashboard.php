<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Check if user is employee
if ($_SESSION['user_role'] !== 'employee') {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: manager_dashboard.php');
    }
    exit;
}

// Session timeout check
$timeout_duration = 300;
if (!isset($_SESSION['login_time']) || (time() - $_SESSION['login_time']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);
require_once __DIR__ . '/includes/db_connection.php';

$pdo = getDB();
$currentFullName = $_SESSION['full_name'] ?? 'Employee';
$currentUserId = $_SESSION['user_id'] ?? 1;
$unique_id = $_SESSION['unique_id'] ?? 'N/A';
$department = $_SESSION['department'] ?? 'N/A';

// Handle success/error messages
$report_success = isset($_GET['report_success']) ? urldecode($_GET['report_success']) : '';
$report_error = isset($_GET['report_error']) ? urldecode($_GET['report_error']) : '';

// Try to get employee data from database
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'employees'");
    if ($tableCheck->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE name = ? OR id = ?");
        $stmt->execute([$currentFullName, $currentUserId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employee) {
            $stmt = $pdo->query("SELECT * FROM employees LIMIT 1");
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        $employee = null;
    }
} catch(PDOException $e) {
    $employee = null;
}

// If no employee data, use default values
if (!$employee) {
    $employee = [
        'id' => $currentUserId,
        'name' => $currentFullName,
        'department' => $department,
        'attendance' => 92,
        'task_completion' => 88,
        'productivity' => 85,
        'feedback' => 82,
        'total_score' => 86.75
    ];
}

// Get employee ranking
try {
    $stmt = $pdo->query("SELECT id, total_score FROM employees ORDER BY total_score DESC");
    $all_employees = $stmt->fetchAll();
    $rank = 1;
    $total_employees = count($all_employees);
    $found = false;
    foreach ($all_employees as $emp) {
        if ($emp['id'] == $employee['id']) {
            $found = true;
            break;
        }
        if (!$found) {
            $rank++;
        }
    }
    if (!$found) {
        $rank = '-';
        $total_employees = 0;
    }
} catch(PDOException $e) {
    $rank = '-';
    $total_employees = 0;
}

// Get notifications
try {
    $stmt = $pdo->query("SELECT * FROM notifications WHERE recipient_type = 'employee' OR recipient_type = 'all' ORDER BY created_at DESC LIMIT 5");
    $notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    $notifications = [];
}

// Get employee reports
try {
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE employee_id = ? ORDER BY created_at DESC");
    $stmt->execute([$currentUserId]);
    $myReports = $stmt->fetchAll();
} catch(PDOException $e) {
    $myReports = [];
}

// Time remaining
$time_elapsed = time() - $_SESSION['login_time'];
$remaining_time = $timeout_duration - $time_elapsed;
$remaining_minutes = floor($remaining_time / 60);
$remaining_seconds = $remaining_time % 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard | Control Hub</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: #f0fdf4; }
        .session-timer { position: fixed; bottom: 15px; right: 15px; background: #1e293b; color: #94a3b8; padding: 6px 12px; border-radius: 20px; font-size: 0.7rem; z-index: 999; }
        .sidebar { position: fixed; left: 0; top: 0; width: 280px; height: 100%; background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%); color: white; padding: 24px 0; overflow-y: auto; }
        .logo { padding: 0 24px; margin-bottom: 35px; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .logo i { color: #facc15; font-size: 1.8rem; }
        .nav-item { padding: 12px 24px; margin: 4px 16px; border-radius: 14px; display: flex; align-items: center; gap: 14px; color: #e2f3e8; text-decoration: none; transition: 0.2s; cursor: pointer; }
        .nav-item:hover { background: rgba(255,255,255,0.2); transform: translateX(5px); color: white; }
        .nav-item.active { background: #facc15; color: #064e3b; }
        .nav-item i { width: 24px; }
        .main-content { margin-left: 280px; padding: 24px 32px; }
        .top-bar { background: white; border-radius: 28px; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .role-badge { background: #3b82f6; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; margin-left: 10px; }
        .logout-btn { background: #ef4444; color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; transition: 0.2s; }
        .logout-btn:hover { background: #dc2626; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; text-align: center; transition: 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(59,130,246,0.1); }
        .stat-icon { font-size: 2rem; color: #3b82f6; margin-bottom: 12px; }
        .stat-value { font-size: 1.8rem; font-weight: 800; color: #064e3b; }
        .stat-label { color: #6b7280; font-size: 0.8rem; margin-top: 5px; }
        .welcome-banner { background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%); border-radius: 24px; padding: 24px 32px; margin-bottom: 28px; color: white; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .section-title { font-size: 1.3rem; font-weight: 700; color: #064e3b; margin: 28px 0 20px 0; display: flex; align-items: center; gap: 10px; border-left: 5px solid #facc15; padding-left: 18px; }
        .performance-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; margin-bottom: 28px; }
        .metric-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #dcfce7; align-items: center; }
        .progress-bar { flex: 1; height: 8px; background: #e5e7eb; border-radius: 10px; overflow: hidden; margin: 0 15px; max-width: 200px; }
        .progress-fill { height: 100%; background: #3b82f6; border-radius: 10px; transition: width 0.5s; }
        .table-container { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; overflow-x: auto; margin-bottom: 28px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dcfce7; }
        th { background: #f0fdf4; color: #064e3b; font-weight: 600; }
        .charts-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 28px; }
        .chart-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; }
        .chart-card h4 { margin-bottom: 16px; color: #064e3b; display: flex; align-items: center; gap: 8px; }
        canvas { max-height: 200px; }
        .btn { padding: 8px 16px; border: none; border-radius: 20px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
        .btn-success { background: #059669; color: white; }
        .btn-danger { background: #ef4444; color: white; padding: 4px 10px; font-size: 0.7rem; }
        .btn-info { background: #3b82f6; color: white; padding: 4px 10px; font-size: 0.7rem; }
        .btn-success-sm { background: #059669; color: white; padding: 4px 10px; font-size: 0.7rem; }
        .badge { padding: 2px 10px; border-radius: 12px; font-size: 0.7rem; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #059669; }
        .badge-warning { background: #fef3c7; color: #d97706; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: #dbeafe; color: #3b82f6; }
        .priority-high { color: #ef4444; font-weight: 600; }
        .priority-medium { color: #f59e0b; }
        .priority-low { color: #10b981; }
        footer { text-align: center; padding: 24px; color: #9ca3af; font-size: 0.75rem; border-top: 1px solid #dcfce7; margin-top: 20px; }
        .form-card { background: white; border-radius: 24px; padding: 24px; border: 1px solid #dcfce7; margin-bottom: 28px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #064e3b; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #d1fae5; border-radius: 12px; }
        .success-msg { background: #dcfce7; color: #059669; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .error-msg { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .feedback-modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .feedback-modal-content { background: white; border-radius: 24px; padding: 30px; max-width: 600px; width: 90%; max-height: 90%; overflow-y: auto; }
        .feedback-status-approved { color: #059669; font-weight: 700; }
        .feedback-status-rejected { color: #dc2626; font-weight: 700; }
        .feedback-status-pending { color: #f59e0b; font-weight: 700; }
        .feedback-status-reviewed { color: #3b82f6; font-weight: 700; }
        .feedback-text-box { background: #f0fdf4; padding: 15px; border-radius: 12px; margin-top: 10px; border-left: 4px solid #059669; }
        @media (max-width: 768px) { .sidebar { left: -280px; } .sidebar.open { left: 0; } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: 1fr; } .charts-row { grid-template-columns: 1fr; } .welcome-banner { flex-direction: column; text-align: center; gap: 15px; } .form-grid { grid-template-columns: 1fr; } }
        .menu-toggle { display: none; background: none; border: none; font-size: 1.5rem; color: white; cursor: pointer; }
        @media (max-width: 768px) { .menu-toggle { display: block; } }
        .section { display: none; }
        .section.active { display: block; }
    </style>
</head>
<body>
    <div class="session-timer"><i class="fas fa-clock"></i> <span id="sessionTimer"><?= sprintf("%02d:%02d", $remaining_minutes, $remaining_seconds) ?></span></div>

    <div class="sidebar" id="sidebar">
        <div class="logo"><i class="fas fa-chart-line"></i><span>Control Hub</span></div>
        <a href="#" class="nav-item active" data-section="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="#" class="nav-item" data-section="performance"><i class="fas fa-chart-simple"></i> My Performance</a>
        <a href="#" class="nav-item" data-section="profile"><i class="fas fa-user"></i> My Profile</a>
        <a href="#" class="nav-item" data-section="reports"><i class="fas fa-file-alt"></i> Reports</a>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div><button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button></div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span><i class="fas fa-user"></i> <?= htmlspecialchars($currentFullName) ?> <span class="role-badge"><?= htmlspecialchars($department) ?></span></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- ==================== DASHBOARD SECTION ==================== -->
        <div id="section-dashboard" class="section active">
            <div class="welcome-banner">
                <div>
                    <h2><i class="fas fa-user"></i> Employee Dashboard</h2>
                    <p>Track your performance and goals</p>
                    <small style="opacity:0.8;">ID: <?= htmlspecialchars($unique_id) ?></small>
                </div>
                <div>
                    <i class="fas fa-calendar"></i> <?= date('l, F j, Y') ?><br>
                    <i class="fas fa-clock"></i> <?= date('h:i A') ?> EAT
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value"><?= $employee['total_score'] ?>%</div>
                    <div class="stat-label">Overall Performance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-value"><?= $employee['attendance'] ?>%</div>
                    <div class="stat-label">Attendance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-value"><?= $employee['task_completion'] ?>%</div>
                    <div class="stat-label">Task Completion</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                    <div class="stat-value">#<?= $rank ?> / <?= $total_employees ?: '-' ?></div>
                    <div class="stat-label">Your Rank</div>
                </div>
            </div>

            <!-- Performance Chart -->
            <div class="charts-row">
                <div class="chart-card">
                    <h4><i class="fas fa-chart-line" style="color:#3b82f6"></i> My Performance Trend</h4>
                    <canvas id="performanceTrendChart"></canvas>
                </div>
                <div class="chart-card">
                    <h4><i class="fas fa-chart-bar" style="color:#3b82f6"></i> Score Breakdown</h4>
                    <canvas id="scoreBreakdownChart"></canvas>
                </div>
            </div>

            <!-- Performance Details -->
            <div class="performance-card">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-chart-simple"></i> Performance Details</h3>
                <div class="metric-row">
                    <span>Attendance</span>
                    <span><?= $employee['attendance'] ?>%</span>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $employee['attendance'] ?>%"></div></div>
                </div>
                <div class="metric-row">
                    <span>Task Completion</span>
                    <span><?= $employee['task_completion'] ?>%</span>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $employee['task_completion'] ?>%"></div></div>
                </div>
                <div class="metric-row">
                    <span>Productivity</span>
                    <span><?= $employee['productivity'] ?>/100</span>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $employee['productivity'] ?>%"></div></div>
                </div>
                <div class="metric-row">
                    <span>Peer Feedback</span>
                    <span><?= $employee['feedback'] ?>/100</span>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $employee['feedback'] ?>%"></div></div>
                </div>
                <?php if ($employee['total_score'] < 70): ?>
                    <div style="margin-top:15px; padding:10px; background:#fee2e2; border-radius:12px; color:#dc2626;">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <strong>Your performance needs attention.</strong> Please contact your manager for support.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Notifications -->
            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-bell"></i> Notifications</h3>
                <table>
                    <thead><tr><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php if (!empty($notifications)): ?>
                            <?php foreach($notifications as $notif): ?>
                            <tr>
                                <td><?= htmlspecialchars($notif['subject']) ?></td>
                                <td><?= htmlspecialchars($notif['message']) ?></td>
                                <td><?= date('M d, H:i', strtotime($notif['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align:center; padding:30px; color:#9ca3af;">No notifications</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== PERFORMANCE SECTION ==================== -->
        <div id="section-performance" class="section">
            <div class="section-title"><i class="fas fa-chart-simple"></i> My Performance</div>
            
            <div class="performance-card">
                <h3 style="color:#064e3b; margin-bottom:16px;">Performance Scorecard</h3>
                <div class="metric-row">
                    <span><strong>Overall Performance Score</strong></span>
                    <span style="font-size:1.5rem; font-weight:800; color:#3b82f6;"><?= $employee['total_score'] ?>%</span>
                </div>
                <div class="metric-row">
                    <span>Attendance Rate</span>
                    <span><?= $employee['attendance'] ?>%</span>
                    <span class="badge <?= $employee['attendance'] >= 90 ? 'badge-success' : ($employee['attendance'] >= 75 ? 'badge-warning' : 'badge-danger') ?>">
                        <?= $employee['attendance'] >= 90 ? '✅ Excellent' : ($employee['attendance'] >= 75 ? '⚠️ Good' : '❌ Needs Improvement') ?>
                    </span>
                </div>
                <div class="metric-row">
                    <span>Task Completion</span>
                    <span><?= $employee['task_completion'] ?>%</span>
                    <span class="badge <?= $employee['task_completion'] >= 85 ? 'badge-success' : ($employee['task_completion'] >= 70 ? 'badge-warning' : 'badge-danger') ?>">
                        <?= $employee['task_completion'] >= 85 ? '✅ Excellent' : ($employee['task_completion'] >= 70 ? '⚠️ Good' : '❌ Needs Improvement') ?>
                    </span>
                </div>
                <div class="metric-row">
                    <span>Productivity Score</span>
                    <span><?= $employee['productivity'] ?>/100</span>
                    <span class="badge <?= $employee['productivity'] >= 80 ? 'badge-success' : ($employee['productivity'] >= 65 ? 'badge-warning' : 'badge-danger') ?>">
                        <?= $employee['productivity'] >= 80 ? '✅ Excellent' : ($employee['productivity'] >= 65 ? '⚠️ Good' : '❌ Needs Improvement') ?>
                    </span>
                </div>
                <div class="metric-row">
                    <span>Peer Feedback</span>
                    <span><?= $employee['feedback'] ?>/100</span>
                    <span class="badge <?= $employee['feedback'] >= 75 ? 'badge-success' : ($employee['feedback'] >= 60 ? 'badge-warning' : 'badge-danger') ?>">
                        <?= $employee['feedback'] >= 75 ? '✅ Excellent' : ($employee['feedback'] >= 60 ? '⚠️ Good' : '❌ Needs Improvement') ?>
                    </span>
                </div>
                <?php if ($rank && $total_employees > 0): ?>
                <div class="metric-row">
                    <span>Company Rank</span>
                    <span>#<?= $rank ?> of <?= $total_employees ?> employees</span>
                    <span class="badge <?= $rank <= $total_employees * 0.2 ? 'badge-success' : ($rank <= $total_employees * 0.5 ? 'badge-warning' : 'badge-danger') ?>">
                        <?= $rank <= $total_employees * 0.2 ? '🏆 Top 20%' : ($rank <= $total_employees * 0.5 ? '📊 Average' : '📉 Needs Improvement') ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ==================== PROFILE SECTION ==================== -->
        <div id="section-profile" class="section">
            <div class="section-title"><i class="fas fa-user"></i> My Profile</div>
            
            <div class="performance-card">
                <h3 style="color:#064e3b; margin-bottom:16px;">Personal Information</h3>
                <div class="metric-row"><span><strong>Full Name</strong></span><span><?= htmlspecialchars($currentFullName) ?></span></div>
                <div class="metric-row"><span><strong>Unique ID</strong></span><span><strong><?= htmlspecialchars($unique_id) ?></strong></span></div>
                <div class="metric-row"><span><strong>Department</strong></span><span><?= htmlspecialchars($department) ?></span></div>
                <div class="metric-row"><span><strong>Role</strong></span><span>Employee</span></div>
                <div class="metric-row"><span><strong>Performance Score</strong></span><span><strong style="color:#3b82f6;"><?= $employee['total_score'] ?>%</strong></span></div>
            </div>

            <div class="performance-card">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-key"></i> Change Password</h3>
                <form method="POST" action="change_password.php">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="Enter new password (min 6 characters)" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Change Password</button>
                </form>
            </div>
        </div>

        <!-- ==================== REPORTS SECTION ==================== -->
        <div id="section-reports" class="section">
            <div class="section-title"><i class="fas fa-file-alt"></i> Reports</div>
            
            <!-- Success/Error Messages -->
            <?php if ($report_success): ?>
                <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($report_success) ?></div>
            <?php endif; ?>
            <?php if ($report_error): ?>
                <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($report_error) ?></div>
            <?php endif; ?>

            <!-- Upload Report Form -->
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-upload"></i> Upload Report</h3>
                <form method="POST" action="upload_report.php" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Report Title *</label>
                            <input type="text" name="title" required placeholder="Enter report title">
                        </div>
                        <div class="form-group">
                            <label>Department</label>
                            <select name="department">
                                <option value="Engineering">Engineering</option>
                                <option value="Sales">Sales</option>
                                <option value="Marketing">Marketing</option>
                                <option value="HR">HR</option>
                                <option value="Operations">Operations</option>
                                <option value="Finance">Finance</option>
                            </select>
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label>File Upload</label>
                            <input type="file" name="report_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip">
                            <small style="color:#6b7280; display:block; margin-top:5px;">Max file size: 10MB. Allowed: PDF, Word, Excel, PowerPoint, Text, ZIP</small>
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label>Description</label>
                            <textarea name="description" rows="3" placeholder="Brief description of the report" style="width:100%;padding:10px;border:1px solid #d1fae5;border-radius:12px;"></textarea>
                        </div>
                    </div>
                    <button type="submit" name="upload_report" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Report</button>
                </form>
            </div>

            <!-- My Reports List -->
            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;">
                    <i class="fas fa-list"></i> My Reports 
                    <span style="font-size:0.8rem; font-weight:400; color:#6b7280;">(<?= count($myReports) ?> total)</span>
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Department</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Uploaded</th>
                            <th>Feedback</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($myReports)): ?>
                            <?php foreach($myReports as $report): 
                                $statusColors = [
                                    'pending' => 'badge-warning',
                                    'reviewed' => 'badge-info',
                                    'approved' => 'badge-success',
                                    'rejected' => 'badge-danger'
                                ];
                                $statusLabels = [
                                    'pending' => '⏳ Pending Review',
                                    'reviewed' => '👀 Under Review',
                                    'approved' => '✅ Approved',
                                    'rejected' => '❌ Rejected'
                                ];
                                $statusColor = $statusColors[$report['status']] ?? 'badge-warning';
                                $statusLabel = $statusLabels[$report['status']] ?? 'Pending';
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($report['title']) ?></strong></td>
                                <td><?= htmlspecialchars($report['department']) ?></td>
                                <td>
                                    <?php if ($report['file_name']): ?>
                                        <a href="download_report.php?id=<?= $report['id'] ?>" class="btn btn-info" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-download"></i> <?= htmlspecialchars($report['file_name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#9ca3af; font-size:0.8rem;">No file</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $statusColor ?>"><?= $statusLabel ?></span></td>
                                <td><?= date('M d, Y', strtotime($report['created_at'])) ?></td>
                                <td>
                                    <?php if ($report['feedback']): ?>
                                        <button class="btn btn-info" onclick="openFeedbackModal(<?= $report['id'] ?>)" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-comment"></i> View Feedback
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#9ca3af; font-size:0.8rem;">No feedback yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($report['status'] == 'pending'): ?>
                                        <a href="delete_report.php?id=<?= $report['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this report?')" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#9ca3af; font-size:0.8rem;">Locked</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:30px; color:#9ca3af;">
                                    <i class="fas fa-file-alt" style="font-size:2rem; display:block; margin-bottom:10px;"></i>
                                    No reports uploaded yet. Upload your first report above!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer>
            <i class="fas fa-chart-line"></i> Employee Dashboard | 
            <i class="fas fa-user"></i> <?= htmlspecialchars($currentFullName) ?> | 
            © 2025 Control Hub
        </footer>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" class="feedback-modal">
        <div class="feedback-modal-content">
            <h3 style="color:#064e3b; margin-bottom:10px;"><i class="fas fa-comment"></i> Feedback Details</h3>
            <div id="feedbackDetails">
                <p><strong>Status:</strong> <span id="feedbackStatusDisplay"></span></p>
                <p><strong>Feedback:</strong></p>
                <div id="feedbackTextDisplay" class="feedback-text-box"></div>
                <p style="margin-top:15px; color:#6b7280; font-size:0.8rem;"><strong>Reviewed By:</strong> <span id="feedbackByDisplay"></span></p>
                <p style="color:#6b7280; font-size:0.8rem;"><strong>Date:</strong> <span id="feedbackDateDisplay"></span></p>
            </div>
            <div style="margin-top:20px;">
                <button onclick="closeFeedbackModal()" class="btn btn-primary"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('menuToggle')?.addEventListener('click', () => document.getElementById('sidebar')?.classList.toggle('open'));

        // Session timer
        let remainingSeconds = <?= $remaining_time ?>;
        setInterval(() => {
            if (remainingSeconds > 0) {
                remainingSeconds--;
                const mins = Math.floor(remainingSeconds / 60);
                const secs = remainingSeconds % 60;
                document.getElementById('sessionTimer').textContent = `${mins.toString().padStart(2,'0')}:${secs.toString().padStart(2,'0')}`;
            }
        }, 1000);

        // Navigation - Show/hide sections
        document.querySelectorAll('.nav-item[data-section]').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
                const sectionId = 'section-' + this.getAttribute('data-section');
                document.getElementById(sectionId)?.classList.add('active');
            });
        });

        // Charts
        const totalScore = <?= $employee['total_score'] ?>;
        const attendance = <?= $employee['attendance'] ?>;
        const taskCompletion = <?= $employee['task_completion'] ?>;
        const productivity = <?= $employee['productivity'] ?>;
        const feedback = <?= $employee['feedback'] ?>;

        // Performance Trend Chart
        const ctx1 = document.getElementById('performanceTrendChart')?.getContext('2d');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'This Week'],
                    datasets: [{
                        label: 'Performance Score',
                        data: [72, 74, 78, 82, totalScore],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59,130,246,0.05)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#facc15'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top' } } }
            });
        }

        // Score Breakdown Chart
        const ctx2 = document.getElementById('scoreBreakdownChart')?.getContext('2d');
        if (ctx2) {
            new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: ['Attendance', 'Tasks', 'Productivity', 'Feedback'],
                    datasets: [{
                        label: 'Your Score',
                        data: [attendance, taskCompletion, productivity, feedback],
                        backgroundColor: ['#3b82f6', '#60a5fa', '#93bbfc', '#bfdbfe'],
                        borderRadius: 8
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top' } } }
            });
        }

        // Feedback Modal Functions
        function openFeedbackModal(reportId) {
            // Fetch feedback data via AJAX
            fetch('get_feedback.php?id=' + reportId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Set status with appropriate class
                        let statusClass = 'feedback-status-pending';
                        if (data.status_class === 'approved') statusClass = 'feedback-status-approved';
                        else if (data.status_class === 'rejected') statusClass = 'feedback-status-rejected';
                        else if (data.status_class === 'reviewed') statusClass = 'feedback-status-reviewed';
                        
                        document.getElementById('feedbackStatusDisplay').innerHTML = `<span class="${statusClass}">${data.status}</span>`;
                        document.getElementById('feedbackTextDisplay').innerHTML = data.feedback || 'No feedback provided.';
                        document.getElementById('feedbackByDisplay').textContent = data.feedback_by || 'Manager';
                        document.getElementById('feedbackDateDisplay').textContent = data.feedback_date || 'N/A';
                        document.getElementById('feedbackModal').style.display = 'flex';
                    } else {
                        alert('No feedback available for this report.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading feedback. Please try again.');
                });
        }

        function closeFeedbackModal() {
            document.getElementById('feedbackModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('feedbackModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeFeedbackModal();
            }
        });
    </script>
</body>
</html>