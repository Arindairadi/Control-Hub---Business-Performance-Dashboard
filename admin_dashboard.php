<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
if ($_SESSION['user_role'] !== 'admin') { header('Location: employee_dashboard.php'); exit; }

$timeout_duration = 300;
if (!isset($_SESSION['login_time']) || (time() - $_SESSION['login_time']) > $timeout_duration) {
    session_unset(); session_destroy(); header('Location: login.php?timeout=1'); exit;
}

error_reporting(0);
ini_set('display_errors', 0);
require_once __DIR__ . '/includes/db_connection.php';

$pdo = getDB();
$currentFullName = $_SESSION['full_name'] ?? 'Administrator';
$admin_id = $_SESSION['user_id'] ?? 1;

// ============ SET EAST AFRICAN TIME ============
date_default_timezone_set('Africa/Nairobi');

// ============ HANDLE ACTIONS ============

// Handle Add Manager/Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $department = trim($_POST['department']);
    $custom_password = trim($_POST['custom_password']);
    $current_time = date('Y-m-d H:i:s');
    
    if (empty($custom_password) || strlen($custom_password) < 6) {
        $error_msg = "Password must be at least 6 characters long.";
    } else {
        if ($role === 'manager') {
            $stmt = $pdo->query("SELECT unique_id FROM users WHERE role = 'manager' AND unique_id LIKE 'M%' ORDER BY id DESC LIMIT 1");
            $last = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($last) {
                $num = intval(substr($last['unique_id'], 1)) + 1;
            } else {
                $num = 1;
            }
            $unique_id = 'M' . str_pad($num, 2, '0', STR_PAD_LEFT);
        } else {
            $stmt = $pdo->query("SELECT unique_id FROM users WHERE role = 'employee' AND unique_id LIKE 'E%' ORDER BY id DESC LIMIT 1");
            $last = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($last) {
                $num = intval(substr($last['unique_id'], 1)) + 1;
            } else {
                $num = 1;
            }
            $unique_id = 'E' . str_pad($num, 3, '0', STR_PAD_LEFT);
        }
        
        $hashed_password = password_hash($custom_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (unique_id, username, email, password, full_name, role, department, password_changed, created_by, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, 'active', ?)");
        $email = strtolower(str_replace(' ', '.', $full_name)) . '@controlhub.com';
        $username = $unique_id;
        $stmt->execute([$unique_id, $username, $email, $hashed_password, $full_name, $role, $department, $admin_id, $current_time]);
        
        $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
        $log->execute(['User Added', "Added new $role: $full_name (ID: $unique_id)", 'admin', $current_time]);
        
        $success_msg = "User added successfully! Unique ID: $unique_id, Password: $custom_password";
    }
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT full_name, role FROM users WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $user = $stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->execute([$_GET['delete']]);
    
    if ($user) {
        $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
        $current_time = date('Y-m-d H:i:s');
        $log->execute(['User Deleted', "Deleted $user[role]: $user[full_name]", 'admin', $current_time]);
    }
    
    header('Location: admin_dashboard.php');
    exit;
}

// Handle Reset Password
if (isset($_GET['reset'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
        $user_id = $_POST['user_id'];
        $new_password = trim($_POST['new_password']);
        
        if (empty($new_password) || strlen($new_password) < 6) {
            $reset_error = "Password must be at least 6 characters long.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, password_changed = 1 WHERE id = ? AND role != 'admin'");
            $stmt->execute([$hashed_password, $user_id]);
            
            $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
            $current_time = date('Y-m-d H:i:s');
            $log->execute(['Password Reset', "Reset password for user ID: $user_id", 'admin', $current_time]);
            
            $reset_success = "Password reset successfully!";
        }
    }
    
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role != 'admin'");
    $stmt->execute([$_GET['reset']]);
    $reset_user = $stmt->fetch();
}

// Handle Department Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
    $dept_name = trim($_POST['dept_name']);
    $dept_head = trim($_POST['dept_head']);
    $current_time = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("INSERT INTO departments (name, head, created_by, created_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$dept_name, $dept_head, $admin_id, $current_time]);
    
    $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
    $log->execute(['Department Added', "Added department: $dept_name (Head: $dept_head)", 'admin', $current_time]);
    
    $dept_success = "Department added successfully!";
}

// Handle Notification Send
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $recipient = $_POST['recipient'];
    $current_time = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("INSERT INTO notifications (subject, message, recipient_type, sent_by, status, created_at) VALUES (?, ?, ?, ?, 'sent', ?)");
    $stmt->execute([$subject, $message, $recipient, $admin_id, $current_time]);
    
    $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
    $log->execute(['Notification Sent', "Sent notification: $subject to $recipient", 'admin', $current_time]);
    
    $notify_success = "Notification sent successfully!";
}

// Handle KPI Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_kpi'])) {
    $kpi_name = trim($_POST['kpi_name']);
    $target = trim($_POST['target']);
    $weight = trim($_POST['weight']);
    $department = trim($_POST['kpi_dept']);
    $current_time = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("INSERT INTO kpis (name, target_value, weight_percent, department, created_by, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', ?)");
    $stmt->execute([$kpi_name, $target, $weight, $department, $admin_id, $current_time]);
    
    $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
    $log->execute(['KPI Added', "Added KPI: $kpi_name (Target: $target, Weight: $weight%)", 'admin', $current_time]);
    
    $kpi_success = "KPI added successfully!";
}

// ============ GET DATA FROM DATABASE ============

// User stats
$users = $pdo->query("SELECT id, unique_id, username, full_name, role, department, status, password_changed, created_at, last_login FROM users ORDER BY FIELD(role, 'admin', 'manager', 'employee'), created_at DESC")->fetchAll();
$totalEmployees = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$totalManagers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager'")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

// Login stats (last 7 days)
$loginStats = $pdo->query("SELECT DATE(last_login) as date, COUNT(*) as count FROM users WHERE last_login IS NOT NULL AND last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(last_login) ORDER BY date DESC")->fetchAll();

// Audit logs (last 20 entries)
$auditLogs = $pdo->query("SELECT action, details, user_role, created_at FROM audit_log ORDER BY created_at DESC LIMIT 20")->fetchAll();

// Departments
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// KPIs
$kpis = $pdo->query("SELECT * FROM kpis WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();

// Notifications
$notifications = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Backup history
$backups = $pdo->query("SELECT * FROM backup_history ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Failed login attempts
$failedAttempts = 0;

// ============ REPORTS DATA ============
$allReports = $pdo->query("SELECT * FROM reports ORDER BY created_at DESC")->fetchAll();
$pendingCount = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
$reviewedCount = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'reviewed'")->fetchColumn();
$approvedCount = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'approved'")->fetchColumn();
$rejectedCount = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'rejected'")->fetchColumn();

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
    <title>Admin Dashboard | Control Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: #f0fdf4; }
        .session-timer { position: fixed; bottom: 15px; right: 15px; background: #1e293b; color: #94a3b8; padding: 6px 12px; border-radius: 20px; font-size: 0.7rem; z-index: 999; }
        .sidebar { position: fixed; left: 0; top: 0; width: 280px; height: 100%; background: linear-gradient(180deg, #059669 0%, #047857 100%); color: white; padding: 24px 0; overflow-y: auto; }
        .logo { padding: 0 24px; margin-bottom: 35px; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .logo i { color: #facc15; font-size: 1.8rem; }
        .nav-item { padding: 12px 24px; margin: 4px 16px; border-radius: 14px; display: flex; align-items: center; gap: 14px; color: #e2f3e8; text-decoration: none; transition: 0.2s; cursor: pointer; }
        .nav-item:hover { background: rgba(255,255,255,0.2); transform: translateX(5px); color: white; }
        .nav-item.active { background: #facc15; color: #064e3b; }
        .nav-item i { width: 24px; }
        .nav-item .badge { margin-left: auto; background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .main-content { margin-left: 280px; padding: 24px 32px; }
        .top-bar { background: white; border-radius: 28px; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .role-badge { background: #dc2626; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; margin-left: 10px; }
        .logout-btn { background: #ef4444; color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; transition: 0.2s; }
        .logout-btn:hover { background: #dc2626; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; text-align: center; transition: 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(5,150,105,0.1); }
        .stat-icon { font-size: 2rem; color: #059669; margin-bottom: 12px; }
        .stat-value { font-size: 1.8rem; font-weight: 800; color: #064e3b; }
        .stat-label { color: #6b7280; font-size: 0.8rem; margin-top: 5px; }
        .welcome-banner { background: linear-gradient(135deg, #064e3b 0%, #065f46 100%); border-radius: 24px; padding: 24px 32px; margin-bottom: 28px; color: white; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .section-title { font-size: 1.3rem; font-weight: 700; color: #064e3b; margin: 28px 0 20px 0; display: flex; align-items: center; gap: 10px; border-left: 5px solid #facc15; padding-left: 18px; }
        .form-card, .table-container { background: white; border-radius: 24px; padding: 24px; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #064e3b; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #d1fae5; border-radius: 12px; }
        .btn { padding: 10px 24px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-primary { background: #059669; color: white; }
        .btn-primary:hover { background: #047857; }
        .btn-danger { background: #ef4444; color: white; padding: 4px 10px; font-size: 0.75rem; }
        .btn-warning { background: #facc15; color: #064e3b; padding: 4px 10px; font-size: 0.75rem; }
        .btn-info { background: #3b82f6; color: white; padding: 4px 10px; font-size: 0.75rem; }
        .btn-success { background: #10b981; color: white; padding: 4px 10px; font-size: 0.75rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dcfce7; }
        th { background: #f0fdf4; color: #064e3b; font-weight: 600; }
        .success-msg { background: #dcfce7; color: #059669; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .error-msg { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .badge-admin { background: #dc2626; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-manager { background: #f59e0b; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-employee { background: #3b82f6; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-success { background: #059669; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-warning { background: #fef3c7; color: #d97706; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-danger { background: #fee2e2; color: #dc2626; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .badge-info { background: #dbeafe; color: #3b82f6; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        footer { text-align: center; padding: 24px; color: #9ca3af; font-size: 0.75rem; border-top: 1px solid #dcfce7; margin-top: 20px; }
        .charts-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 28px; }
        .chart-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; }
        .chart-card h4 { margin-bottom: 16px; color: #064e3b; display: flex; align-items: center; gap: 8px; }
        canvas { max-height: 200px; }
        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; border-radius: 24px; padding: 30px; max-width: 500px; width: 90%; max-height: 90%; overflow-y: auto; }
        @media (max-width: 768px) { .sidebar { left: -280px; } .sidebar.open { left: 0; } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: 1fr; } .form-grid { grid-template-columns: 1fr; } .charts-row { grid-template-columns: 1fr; } }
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
        
        <div class="nav-item active" data-section="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard Analytics</div>
        <div class="nav-item" data-section="users"><i class="fas fa-users"></i> User Management <span class="badge"><?= $totalUsers ?></span></div>
        <div class="nav-item" data-section="departments"><i class="fas fa-building"></i> Department Management</div>
        <div class="nav-item" data-section="audit"><i class="fas fa-history"></i> Audit Logs</div>
        <div class="nav-item" data-section="login-monitor"><i class="fas fa-sign-in-alt"></i> Login Monitoring</div>
        <div class="nav-item" data-section="reports"><i class="fas fa-file-alt"></i> Reports & Exports</div>
        <div class="nav-item" data-section="reports-management"><i class="fas fa-file-upload"></i> Reports Management <span class="badge"><?= $pendingCount ?></span></div>
        <div class="nav-item" data-section="notifications"><i class="fas fa-bell"></i> Notifications <span class="badge"><?= count($notifications) ?></span></div>
        <div class="nav-item" data-section="settings"><i class="fas fa-cog"></i> System Settings</div>
        <div class="nav-item" data-section="backup"><i class="fas fa-database"></i> Database Backup</div>
        <div class="nav-item" data-section="kpi"><i class="fas fa-sliders-h"></i> KPI Administration</div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div><button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button></div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span><i class="fas fa-user-cog"></i> <?= htmlspecialchars($currentFullName) ?> <span class="role-badge">Admin</span></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- ==================== SECTION: DASHBOARD ==================== -->
        <div id="section-dashboard" class="section active">
            <div class="welcome-banner">
                <div><h2><i class="fas fa-crown"></i> Admin Dashboard</h2><p>Complete system overview and analytics</p></div>
                <div><i class="fas fa-calendar"></i> <?= date('l, F j, Y') ?><br><i class="fas fa-clock"></i> <?= date('h:i A') ?> EAT</div>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Users</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-user-tie"></i></div><div class="stat-value"><?= $totalManagers ?></div><div class="stat-label">Managers</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-user"></i></div><div class="stat-value"><?= $totalEmployees ?></div><div class="stat-label">Employees</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-building"></i></div><div class="stat-value"><?= count($departments) ?></div><div class="stat-label">Departments</div></div>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>
            <?php if (isset($error_msg)): ?>
                <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>
            <?php if (isset($reset_success)): ?>
                <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($reset_success) ?></div>
            <?php endif; ?>

            <div class="charts-row">
                <div class="chart-card">
                    <h4><i class="fas fa-chart-line" style="color:#059669"></i> User Growth (Last 7 Days)</h4>
                    <canvas id="userGrowthChart"></canvas>
                </div>
                <div class="chart-card">
                    <h4><i class="fas fa-chart-pie" style="color:#059669"></i> User Distribution</h4>
                    <canvas id="userDistributionChart"></canvas>
                </div>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-clock"></i> Recent Activity</h3>
                <table>
                    <thead><tr><th>Action</th><th>Details</th><th>User</th><th>Time (EAT)</th></tr></thead>
                    <tbody>
                        <?php foreach($auditLogs as $log): ?>
                        <tr>
                            <td><?= htmlspecialchars($log['action']) ?></td>
                            <td><?= htmlspecialchars($log['details']) ?></td>
                            <td><?= htmlspecialchars($log['user_role'] ?? 'System') ?></td>
                            <td><?= date('M d, H:i', strtotime($log['created_at'])) ?> EAT</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: USER MANAGEMENT ==================== -->
        <div id="section-users" class="section">
            <div class="section-title"><i class="fas fa-users"></i> User Management</div>

            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-user-plus"></i> Add New User</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required placeholder="Enter full name"></div>
                        <div class="form-group"><label>Role</label>
                            <select name="role" required>
                                <option value="manager">Manager</option>
                                <option value="employee">Employee</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Department</label>
                            <select name="department" required>
                                <option value="Engineering">Engineering</option>
                                <option value="Sales">Sales</option>
                                <option value="Marketing">Marketing</option>
                                <option value="HR">HR</option>
                                <option value="Operations">Operations</option>
                                <option value="Finance">Finance</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Set Password</label>
                            <input type="text" name="custom_password" required placeholder="Enter password (min 6 characters)">
                        </div>
                    </div>
                    <button type="submit" name="add_user" class="btn btn-primary"><i class="fas fa-save"></i> Add User</button>
                </form>
                <div class="info-note" style="margin-top: 15px; padding: 10px; background: #f0fdf4; border-radius: 12px; font-size: 0.8rem;">
                    <i class="fas fa-info-circle"></i> <strong>Note:</strong> 
                    <ul style="margin-left: 20px; margin-top: 5px;">
                        <li>Managers get ID format: <strong>M01, M02, M03...</strong></li>
                        <li>Employees get ID format: <strong>E001, E002, E003...</strong></li>
                        <li>Set a custom password for the user (minimum 6 characters)</li>
                        <li>Users can login immediately with their Unique ID and the password you set</li>
                    </ul>
                </div>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> All Users (<?= $totalUsers ?>)</h3>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Unique ID</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Last Login (EAT)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><strong><?= htmlspecialchars($user['unique_id']) ?></strong></td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td>
                                    <?php if($user['role'] == 'admin'): ?>
                                        <span class="badge-admin">Admin</span>
                                    <?php elseif($user['role'] == 'manager'): ?>
                                        <span class="badge-manager">Manager</span>
                                    <?php else: ?>
                                        <span class="badge-employee">Employee</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($user['department'] ?? '-') ?></td>
                                <td><span style="color: <?= $user['status'] == 'active' ? '#059669' : '#ef4444' ?>">● <?= ucfirst($user['status'] ?? 'active') ?></span></td>
                                <td><?= $user['last_login'] ? date('M d, H:i', strtotime($user['last_login'])) . ' EAT' : 'Never' ?></td>
                                <td>
                                    <?php if($user['role'] != 'admin'): ?>
                                        <a href="?reset=<?= $user['id'] ?>" class="btn btn-warning"><i class="fas fa-key"></i></a>
                                        <a href="?delete=<?= $user['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this user?')"><i class="fas fa-trash"></i></a>
                                    <?php else: ?>
                                        <span style="color:#9ca3af">System</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Password Reset Modal -->
        <?php if (isset($_GET['reset']) && isset($reset_user)): ?>
        <div class="modal" style="display:flex;">
            <div class="modal-content">
                <h3 style="color:#064e3b; margin-bottom:20px;">Reset Password for <?= htmlspecialchars($reset_user['full_name']) ?></h3>
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?= $reset_user['id'] ?>">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="text" name="new_password" required placeholder="Enter new password (min 6 characters)" style="width:100%;padding:10px;border:1px solid #d1fae5;border-radius:12px;">
                    </div>
                    <?php if (isset($reset_error)): ?>
                        <div class="error-msg"><?= htmlspecialchars($reset_error) ?></div>
                    <?php endif; ?>
                    <div style="display:flex; gap:10px; margin-top:15px;">
                        <button type="submit" name="reset_password" class="btn btn-primary">Reset Password</button>
                        <a href="admin_dashboard.php" class="btn btn-danger">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- ==================== SECTION: DEPARTMENT MANAGEMENT ==================== -->
        <div id="section-departments" class="section">
            <div class="section-title"><i class="fas fa-building"></i> Department Management</div>

            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-plus-circle"></i> Add Department</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>Department Name</label><input type="text" name="dept_name" required placeholder="Enter department name"></div>
                        <div class="form-group"><label>Department Head</label><input type="text" name="dept_head" placeholder="Enter head's name"></div>
                    </div>
                    <button type="submit" name="add_department" class="btn btn-primary"><i class="fas fa-save"></i> Add Department</button>
                </form>
                <?php if (isset($dept_success)): ?>
                    <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($dept_success) ?></div>
                <?php endif; ?>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> Departments (<?= count($departments) ?>)</h3>
                <table>
                    <thead><tr><th>ID</th><th>Department Name</th><th>Head</th><th>Created (EAT)</th></tr></thead>
                    <tbody>
                        <?php foreach($departments as $dept): ?>
                        <tr>
                            <td><?= $dept['id'] ?></td>
                            <td><?= htmlspecialchars($dept['name']) ?></td>
                            <td><?= htmlspecialchars($dept['head'] ?? '-') ?></td>
                            <td><?= date('M d, Y H:i', strtotime($dept['created_at'])) ?> EAT</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: AUDIT LOGS ==================== -->
        <div id="section-audit" class="section">
            <div class="section-title"><i class="fas fa-history"></i> Audit Logs</div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Action</th><th>Details</th><th>User</th><th>Date & Time (EAT)</th></tr></thead>
                    <tbody>
                        <?php foreach($auditLogs as $log): ?>
                        <tr>
                            <td><?= htmlspecialchars($log['action']) ?></td>
                            <td><?= htmlspecialchars($log['details']) ?></td>
                            <td><?= htmlspecialchars($log['user_role'] ?? 'System') ?></td>
                            <td><?= date('F d, Y H:i:s', strtotime($log['created_at'])) ?> EAT</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: LOGIN MONITORING ==================== -->
        <div id="section-login-monitor" class="section">
            <div class="section-title"><i class="fas fa-sign-in-alt"></i> Login Monitoring</div>
            
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-user-check"></i></div><div class="stat-value"><?= $activeUsers ?></div><div class="stat-label">Active (7 days)</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Users</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-user-slash"></i></div><div class="stat-value"><?= $totalUsers - $activeUsers ?></div><div class="stat-label">Inactive</div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-value"><?= $failedAttempts ?></div><div class="stat-label">Failed Attempts</div></div>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> User Login Status</h3>
                <table>
                    <thead><tr><th>User</th><th>Role</th><th>Last Login (EAT)</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['full_name']) ?></td>
                            <td><?= ucfirst($user['role']) ?></td>
                            <td><?= $user['last_login'] ? date('F d, Y H:i:s', strtotime($user['last_login'])) . ' EAT' : 'Never' ?></td>
                            <td><span class="badge-success"><?= $user['status'] ?? 'Active' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: REPORTS & EXPORTS ==================== -->
        <div id="section-reports" class="section">
            <div class="section-title"><i class="fas fa-file-alt"></i> Reports & Exports</div>
            
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-download"></i> Generate Reports</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <button class="btn btn-primary" onclick="alert('Generating user report with <?= $totalUsers ?> users...')"><i class="fas fa-users"></i> User Report</button>
                    <button class="btn btn-primary" onclick="alert('Generating performance report...')"><i class="fas fa-chart-line"></i> Performance Report</button>
                    <button class="btn btn-primary" onclick="alert('Generating audit report with <?= count($auditLogs) ?> entries...')"><i class="fas fa-history"></i> Audit Report</button>
                    <button class="btn btn-primary" onclick="alert('Exporting <?= $totalUsers ?> users to Excel...')"><i class="fas fa-file-excel"></i> Export to Excel</button>
                    <button class="btn btn-primary" onclick="alert('Exporting report to PDF...')"><i class="fas fa-file-pdf"></i> Export to PDF</button>
                    <button class="btn btn-primary" onclick="alert('Generating summary report...')"><i class="fas fa-file-alt"></i> Generate Summary</button>
                </div>
            </div>
        </div>

        <!-- ==================== SECTION: REPORTS MANAGEMENT ==================== -->
        <div id="section-reports-management" class="section">
            <div class="section-title"><i class="fas fa-file-upload"></i> Reports Management</div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></div>
                    <div class="stat-value" style="color:#f59e0b;"><?= $pendingCount ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-eye" style="color:#3b82f6;"></i></div>
                    <div class="stat-value" style="color:#3b82f6;"><?= $reviewedCount ?></div>
                    <div class="stat-label">Reviewed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle" style="color:#059669;"></i></div>
                    <div class="stat-value" style="color:#059669;"><?= $approvedCount ?></div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-times-circle" style="color:#dc2626;"></i></div>
                    <div class="stat-value" style="color:#dc2626;"><?= $rejectedCount ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>

            <!-- All Reports Table -->
            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> All Reports (<?= count($allReports) ?>)</h3>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Title</th>
                                <th>File</th>
                                <th>Status</th>
                                <th>Uploaded</th>
                                <th>Feedback</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($allReports)): ?>
                                <?php foreach($allReports as $report): 
                                    $statusColors = [
                                        'pending' => 'badge-warning',
                                        'reviewed' => 'badge-info',
                                        'approved' => 'badge-success',
                                        'rejected' => 'badge-danger'
                                    ];
                                    $statusLabels = [
                                        'pending' => '⏳ Pending',
                                        'reviewed' => '👀 Reviewed',
                                        'approved' => '✅ Approved',
                                        'rejected' => '❌ Rejected'
                                    ];
                                    $statusColor = $statusColors[$report['status']] ?? 'badge-warning';
                                    $statusLabel = $statusLabels[$report['status']] ?? 'Pending';
                                ?>
                                <tr>
                                    <td><?= $report['id'] ?></td>
                                    <td><?= htmlspecialchars($report['employee_name']) ?></td>
                                    <td><?= htmlspecialchars($report['department']) ?></td>
                                    <td><strong><?= htmlspecialchars($report['title']) ?></strong></td>
                                    <td>
                                        <?php if ($report['file_name']): ?>
                                            <a href="download_report.php?id=<?= $report['id'] ?>" class="btn btn-info" style="padding:4px 10px; font-size:0.7rem;">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#9ca3af; font-size:0.8rem;">No file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $statusColor ?>"><?= $statusLabel ?></span></td>
                                    <td><?= date('M d, Y H:i', strtotime($report['created_at'])) ?> EAT</td>
                                    <td>
                                        <?php if ($report['feedback']): ?>
                                            <button class="btn btn-info" onclick="viewAdminFeedback(<?= $report['id'] ?>)" style="padding:4px 10px; font-size:0.7rem;">
                                                <i class="fas fa-comment"></i> View
                                            </button>
                                        <?php else: ?>
                                            <span style="color:#9ca3af; font-size:0.8rem;">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-primary" onclick="openFeedbackModal(<?= $report['id'] ?>, '<?= htmlspecialchars($report['employee_name']) ?>', '<?= htmlspecialchars($report['title']) ?>')" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-reply"></i> Feedback
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding:30px; color:#9ca3af;">
                                        <i class="fas fa-file-alt" style="font-size:2rem; display:block; margin-bottom:10px;"></i>
                                        No reports uploaded yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== SECTION: NOTIFICATIONS ==================== -->
        <div id="section-notifications" class="section">
            <div class="section-title"><i class="fas fa-bell"></i> Notifications</div>
            
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-envelope"></i> Send Notification</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>Recipient</label>
                            <select name="recipient">
                                <option value="all">All Users</option>
                                <option value="admin">Admins Only</option>
                                <option value="manager">Managers Only</option>
                                <option value="employee">Employees Only</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Subject</label><input type="text" name="subject" placeholder="Notification subject" required></div>
                        <div class="form-group" style="grid-column: 1 / -1;"><label>Message</label>
                            <textarea name="message" rows="3" placeholder="Enter notification message" required style="width:100%;padding:10px;border:1px solid #d1fae5;border-radius:12px;"></textarea>
                        </div>
                    </div>
                    <button type="submit" name="send_notification" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
                </form>
                <?php if (isset($notify_success)): ?>
                    <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($notify_success) ?></div>
                <?php endif; ?>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> Recent Notifications</h3>
                <table>
                    <thead><tr><th>Subject</th><th>Recipient</th><th>Sent (EAT)</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach($notifications as $notif): ?>
                        <tr>
                            <td><?= htmlspecialchars($notif['subject']) ?></td>
                            <td><?= ucfirst($notif['recipient_type']) ?></td>
                            <td><?= date('M d, H:i', strtotime($notif['created_at'])) ?> EAT</td>
                            <td><span class="badge-success"><?= ucfirst($notif['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: SYSTEM SETTINGS ==================== -->
        <div id="section-settings" class="section">
            <div class="section-title"><i class="fas fa-cog"></i> System Settings</div>
            
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-sliders-h"></i> General Settings</h3>
                <form>
                    <div class="form-grid">
                        <div class="form-group"><label>System Name</label><input type="text" value="Control Hub"></div>
                        <div class="form-group"><label>Session Timeout (minutes)</label><input type="number" value="5"></div>
                        <div class="form-group"><label>Default Password</label><input type="text" value="Welcome123"></div>
                        <div class="form-group"><label>Allow Registration</label><select><option>Yes</option><option>No</option></select></div>
                        <div class="form-group"><label>Email Notifications</label><select><option>Enabled</option><option>Disabled</option></select></div>
                        <div class="form-group"><label>Maintenance Mode</label><select><option>Off</option><option>On</option></select></div>
                        <div class="form-group"><label>Timezone</label><select><option selected>Africa/Nairobi (EAT)</option><option>UTC</option></select></div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
                </form>
            </div>
        </div>

        <!-- ==================== SECTION: DATABASE BACKUP ==================== -->
        <div id="section-backup" class="section">
            <div class="section-title"><i class="fas fa-database"></i> Database Backup</div>
            
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-cloud-upload-alt"></i> Backup Management</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <button class="btn btn-primary" onclick="alert('Creating database backup with <?= $totalUsers ?> users...')"><i class="fas fa-download"></i> Create Backup</button>
                    <button class="btn btn-primary" onclick="alert('Scheduling daily backup at 02:00 EAT...')"><i class="fas fa-clock"></i> Schedule Backup</button>
                    <button class="btn btn-primary" onclick="alert('Restoring from backup...')"><i class="fas fa-undo-alt"></i> Restore Backup</button>
                </div>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> Backup History</h3>
                <table>
                    <thead><tr><th>File Name</th><th>Size</th><th>Date (EAT)</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach($backups as $backup): ?>
                        <tr>
                            <td><?= htmlspecialchars($backup['file_name']) ?></td>
                            <td><?= htmlspecialchars($backup['file_size']) ?></td>
                            <td><?= date('F d, Y H:i', strtotime($backup['created_at'])) ?> EAT</td>
                            <td><button class="btn btn-info">Download</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SECTION: KPI ADMINISTRATION ==================== -->
        <div id="section-kpi" class="section">
            <div class="section-title"><i class="fas fa-sliders-h"></i> KPI Administration</div>
            
            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-plus-circle"></i> Create New KPI</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>KPI Name</label><input type="text" name="kpi_name" required placeholder="e.g., Monthly Revenue"></div>
                        <div class="form-group"><label>Target Value</label><input type="number" name="target" required placeholder="e.g., 100000"></div>
                        <div class="form-group"><label>Weight (%)</label><input type="number" name="weight" required placeholder="e.g., 25"></div>
                        <div class="form-group"><label>Department</label>
                            <select name="kpi_dept">
                                <option value="All">All</option>
                                <option value="Sales">Sales</option>
                                <option value="Engineering">Engineering</option>
                                <option value="Marketing">Marketing</option>
                                <option value="HR">HR</option>
                                <option value="Operations">Operations</option>
                                <option value="Finance">Finance</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="add_kpi" class="btn btn-primary"><i class="fas fa-save"></i> Create KPI</button>
                </form>
                <?php if (isset($kpi_success)): ?>
                    <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($kpi_success) ?></div>
                <?php endif; ?>
            </div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-list"></i> Active KPIs</h3>
                <table>
                    <thead><tr><th>KPI Name</th><th>Target</th><th>Current</th><th>Weight</th><th>Department</th><th>Status</th><th>Created (EAT)</th></tr></thead>
                    <tbody>
                        <?php foreach($kpis as $kpi): ?>
                        <tr>
                            <td><?= htmlspecialchars($kpi['name']) ?></td>
                            <td><?= number_format($kpi['target_value']) ?></td>
                            <td><?= number_format($kpi['current_value'] ?? $kpi['target_value'] * 0.9) ?></td>
                            <td><?= $kpi['weight_percent'] ?>%</td>
                            <td><?= htmlspecialchars($kpi['department']) ?></td>
                            <td><span class="badge-success">Active</span></td>
                            <td><?= date('M d, Y H:i', strtotime($kpi['created_at'])) ?> EAT</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer>
            <i class="fas fa-chart-line"></i> Admin Dashboard | 
            <i class="fas fa-globe-africa"></i> East African Time (EAT - UTC+3) | 
            <?= date('F d, Y H:i:s') ?> EAT | 
            © 2025 Control Hub
        </footer>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
        <div class="modal-content">
            <h3 style="color:#064e3b; margin-bottom:10px;"><i class="fas fa-comment"></i> Provide Feedback</h3>
            <p style="color:#6b7280; margin-bottom:20px;">Report: <span id="feedbackReportTitle"></span></p>
            <p style="color:#6b7280; margin-bottom:20px;">Employee: <span id="feedbackEmployeeName"></span></p>
            
            <form method="POST" action="submit_feedback.php">
                <input type="hidden" name="report_id" id="feedbackReportId">
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Status</label>
                    <select name="status" id="feedbackStatus" style="width:100%; padding:10px; border:1px solid #d1fae5; border-radius:12px;">
                        <option value="pending">⏳ Pending</option>
                        <option value="reviewed">👀 Reviewed</option>
                        <option value="approved">✅ Approved</option>
                        <option value="rejected">❌ Rejected</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Feedback</label>
                    <textarea name="feedback" id="feedbackText" rows="5" placeholder="Enter your feedback here..." style="width:100%; padding:10px; border:1px solid #d1fae5; border-radius:12px;"></textarea>
                </div>
                
                <div style="display:flex; gap:10px;">
                    <button type="submit" name="submit_feedback" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
                    <button type="button" onclick="closeFeedbackModal()" class="btn btn-danger"><i class="fas fa-times"></i> Cancel</button>
                </div>
            </form>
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
            item.addEventListener('click', function() {
                document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
                const sectionId = 'section-' + this.getAttribute('data-section');
                document.getElementById(sectionId)?.classList.add('active');
            });
        });

        // Charts
        <?php
        $chart_dates = [];
        $chart_counts = [];
        foreach($loginStats as $stat) {
            $chart_dates[] = date('M d', strtotime($stat['date']));
            $chart_counts[] = $stat['count'];
        }
        if (empty($chart_dates)) {
            $chart_dates = [date('M d')];
            $chart_counts = [0];
        }
        ?>
        
        const ctx1 = document.getElementById('userGrowthChart')?.getContext('2d');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_reverse($chart_dates)) ?>,
                    datasets: [{
                        label: 'New Users',
                        data: <?= json_encode(array_reverse($chart_counts)) ?>,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5,150,105,0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true }
            });
        }

        const ctx2 = document.getElementById('userDistributionChart')?.getContext('2d');
        if (ctx2) {
            new Chart(ctx2, {
                type: 'pie',
                data: {
                    labels: ['Admin', 'Managers', 'Employees'],
                    datasets: [{
                        data: [1, <?= $totalManagers ?>, <?= $totalEmployees ?>],
                        backgroundColor: ['#dc2626', '#f59e0b', '#3b82f6']
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true }
            });
        }

        // Feedback Modal Functions
        function openFeedbackModal(reportId, employeeName, reportTitle) {
            document.getElementById('feedbackModal').style.display = 'flex';
            document.getElementById('feedbackReportId').value = reportId;
            document.getElementById('feedbackEmployeeName').textContent = employeeName;
            document.getElementById('feedbackReportTitle').textContent = reportTitle;
        }

        function closeFeedbackModal() {
            document.getElementById('feedbackModal').style.display = 'none';
        }

        function viewAdminFeedback(reportId) {
            window.location.href = 'view_feedback.php?id=' + reportId;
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