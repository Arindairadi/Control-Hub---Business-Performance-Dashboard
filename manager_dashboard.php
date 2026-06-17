<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Check if user is manager
if ($_SESSION['user_role'] !== 'manager') {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: employee_dashboard.php');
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
$currentFullName = $_SESSION['full_name'] ?? 'Manager';
$currentUserId = $_SESSION['user_id'] ?? 1;
$currentDepartment = $_SESSION['department'] ?? 'Engineering';
$unique_id = $_SESSION['unique_id'] ?? 'N/A';

// ============ SET EAST AFRICAN TIME ============
date_default_timezone_set('Africa/Nairobi');

// ============ HANDLE FEEDBACK SUBMISSION ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $report_id = $_POST['report_id'];
    $status = $_POST['status'];
    $feedback = trim($_POST['feedback']);
    $current_time = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("UPDATE reports SET status = ?, feedback = ?, feedback_by = ?, feedback_date = NOW() WHERE id = ?");
    $stmt->execute([$status, $feedback, $currentUserId, $report_id]);
    
    // Insert into feedback table
    $stmt = $pdo->prepare("INSERT INTO report_feedback (report_id, feedback_by, feedback_by_name, feedback_text, created_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$report_id, $currentUserId, $currentFullName, $feedback, $current_time]);
    
    // Log the action
    $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
    $log->execute(['Report Feedback', "Manager: $currentFullName provided feedback on report ID: $report_id", 'manager', $current_time]);
    
    $feedback_success = "Feedback submitted successfully!";
}

// ============ GET TEAM MEMBERS ============
try {
    $stmt = $pdo->prepare("SELECT id, name, department, attendance, task_completion, productivity, feedback, total_score FROM employees WHERE department = ? ORDER BY total_score DESC");
    $stmt->execute([$currentDepartment]);
    $teamMembers = $stmt->fetchAll();
    $teamCount = count($teamMembers);
} catch(PDOException $e) {
    $teamMembers = [];
    $teamCount = 0;
}

// ============ GET TEAM PERFORMANCE STATS ============
$avgPerformance = 0;
if ($teamCount > 0) {
    $totalScore = 0;
    foreach ($teamMembers as $member) {
        $totalScore += $member['total_score'];
    }
    $avgPerformance = round($totalScore / $teamCount, 1);
}

// ============ GET REPORTS ============
try {
    // Get reports from team members
    $stmt = $pdo->prepare("SELECT r.*, u.full_name as employee_name FROM reports r 
                           LEFT JOIN users u ON r.employee_id = u.id 
                           WHERE r.department = ? OR r.department = 'All' 
                           ORDER BY r.created_at DESC");
    $stmt->execute([$currentDepartment]);
    $reports = $stmt->fetchAll();
} catch(PDOException $e) {
    $reports = [];
}

// Report statistics
$pendingCount = 0;
$reviewedCount = 0;
$approvedCount = 0;
$rejectedCount = 0;
foreach ($reports as $report) {
    switch($report['status']) {
        case 'pending': $pendingCount++; break;
        case 'reviewed': $reviewedCount++; break;
        case 'approved': $approvedCount++; break;
        case 'rejected': $rejectedCount++; break;
    }
}

// ============ GET NOTIFICATIONS ============
try {
    $stmt = $pdo->query("SELECT * FROM notifications WHERE recipient_type IN ('manager', 'all') ORDER BY created_at DESC LIMIT 5");
    $notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    $notifications = [];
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
    <title>Manager Dashboard | Control Hub</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: #f0fdf4; }
        .session-timer { position: fixed; bottom: 15px; right: 15px; background: #1e293b; color: #94a3b8; padding: 6px 12px; border-radius: 20px; font-size: 0.7rem; z-index: 999; }
        .sidebar { position: fixed; left: 0; top: 0; width: 280px; height: 100%; background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%); color: white; padding: 24px 0; overflow-y: auto; }
        .logo { padding: 0 24px; margin-bottom: 35px; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .logo i { color: #facc15; font-size: 1.8rem; }
        .nav-item { padding: 12px 24px; margin: 4px 16px; border-radius: 14px; display: flex; align-items: center; gap: 14px; color: #fef3c7; text-decoration: none; transition: 0.2s; cursor: pointer; }
        .nav-item:hover { background: rgba(255,255,255,0.2); transform: translateX(5px); color: white; }
        .nav-item.active { background: #facc15; color: #064e3b; }
        .nav-item i { width: 24px; }
        .nav-item .badge { margin-left: auto; background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; }
        .main-content { margin-left: 280px; padding: 24px 32px; }
        .top-bar { background: white; border-radius: 28px; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .role-badge { background: #f59e0b; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; margin-left: 10px; }
        .logout-btn { background: #ef4444; color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; transition: 0.2s; }
        .logout-btn:hover { background: #dc2626; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; text-align: center; transition: 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(245,158,11,0.1); }
        .stat-icon { font-size: 2rem; color: #f59e0b; margin-bottom: 12px; }
        .stat-value { font-size: 1.8rem; font-weight: 800; color: #064e3b; }
        .stat-label { color: #6b7280; font-size: 0.8rem; margin-top: 5px; }
        .welcome-banner { background: linear-gradient(135deg, #92400e 0%, #d97706 100%); border-radius: 24px; padding: 24px 32px; margin-bottom: 28px; color: white; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .section-title { font-size: 1.3rem; font-weight: 700; color: #064e3b; margin: 28px 0 20px 0; display: flex; align-items: center; gap: 10px; border-left: 5px solid #facc15; padding-left: 18px; }
        .form-card, .table-container { background: white; border-radius: 24px; padding: 24px; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #064e3b; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #d1fae5; border-radius: 12px; }
        .btn { padding: 10px 24px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-primary { background: #f59e0b; color: white; }
        .btn-primary:hover { background: #d97706; }
        .btn-danger { background: #ef4444; color: white; padding: 4px 10px; font-size: 0.75rem; }
        .btn-warning { background: #facc15; color: #064e3b; padding: 4px 10px; font-size: 0.75rem; }
        .btn-info { background: #3b82f6; color: white; padding: 4px 10px; font-size: 0.75rem; }
        .btn-success { background: #10b981; color: white; padding: 4px 10px; font-size: 0.75rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dcfce7; }
        th { background: #f0fdf4; color: #064e3b; font-weight: 600; }
        .success-msg { background: #dcfce7; color: #059669; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .badge { padding: 2px 10px; border-radius: 12px; font-size: 0.7rem; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #059669; }
        .badge-warning { background: #fef3c7; color: #d97706; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: #dbeafe; color: #3b82f6; }
        .charts-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 28px; }
        .chart-card { background: white; border-radius: 24px; padding: 20px; border: 1px solid #dcfce7; }
        .chart-card h4 { margin-bottom: 16px; color: #064e3b; display: flex; align-items: center; gap: 8px; }
        canvas { max-height: 200px; }
        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; border-radius: 24px; padding: 30px; max-width: 600px; width: 90%; max-height: 90%; overflow-y: auto; }
        .progress-bar { height: 6px; background: #e5e7eb; border-radius: 10px; overflow: hidden; margin-top: 8px; }
        .progress-fill { height: 100%; background: #f59e0b; border-radius: 10px; transition: width 0.5s; }
        footer { text-align: center; padding: 24px; color: #9ca3af; font-size: 0.75rem; border-top: 1px solid #dcfce7; margin-top: 20px; }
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
        <a href="#" class="nav-item active" data-section="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="#" class="nav-item" data-section="team"><i class="fas fa-users"></i> My Team</a>
        <a href="#" class="nav-item" data-section="reports"><i class="fas fa-file-alt"></i> Reports <span class="badge"><?= $pendingCount ?></span></a>
        <a href="#" class="nav-item" data-section="feedback"><i class="fas fa-comment"></i> Feedback</a>
        <a href="#" class="nav-item" data-section="profile"><i class="fas fa-user"></i> Profile</a>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div><button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button></div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span><i class="fas fa-user-tie"></i> <?= htmlspecialchars($currentFullName) ?> <span class="role-badge"><?= htmlspecialchars($currentDepartment) ?></span></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- ==================== DASHBOARD SECTION ==================== -->
        <div id="section-dashboard" class="section active">
            <div class="welcome-banner">
                <div>
                    <h2><i class="fas fa-chalkboard-user"></i> Manager Dashboard</h2>
                    <p><?= htmlspecialchars($currentDepartment) ?> Department</p>
                    <small style="opacity:0.8;">ID: <?= htmlspecialchars($unique_id) ?></small>
                </div>
                <div>
                    <i class="fas fa-calendar"></i> <?= date('l, F j, Y') ?><br>
                    <i class="fas fa-clock"></i> <?= date('h:i A') ?> EAT
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?= $teamCount ?></div>
                    <div class="stat-label">Team Members</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value"><?= $avgPerformance ?>%</div>
                    <div class="stat-label">Team Performance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-value"><?= count($reports) ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-value"><?= $pendingCount ?></div>
                    <div class="stat-label">Pending Reviews</div>
                </div>
            </div>

            <div class="charts-row">
                <div class="chart-card">
                    <h4><i class="fas fa-chart-bar" style="color:#f59e0b"></i> Team Performance Distribution</h4>
                    <canvas id="teamPerformanceChart"></canvas>
                </div>
                <div class="chart-card">
                    <h4><i class="fas fa-chart-pie" style="color:#f59e0b"></i> Report Status</h4>
                    <canvas id="reportStatusChart"></canvas>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-clock"></i> Recent Reports</h3>
                <table>
                    <thead><tr><th>Employee</th><th>Title</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php if (!empty($reports)): ?>
                            <?php foreach(array_slice($reports, 0, 5) as $report): ?>
                            <tr>
                                <td><?= htmlspecialchars($report['employee_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($report['title']) ?></td>
                                <td><span class="badge <?= $report['status'] == 'pending' ? 'badge-warning' : ($report['status'] == 'approved' ? 'badge-success' : ($report['status'] == 'rejected' ? 'badge-danger' : 'badge-info')) ?>">
                                    <?= ucfirst($report['status']) ?>
                                </span></td>
                                <td><?= date('M d, Y', strtotime($report['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; padding:30px; color:#9ca3af;">No reports found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TEAM SECTION ==================== -->
        <div id="section-team" class="section">
            <div class="section-title"><i class="fas fa-users"></i> My Team</div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;">Team Members (<?= $teamCount ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Attendance</th>
                            <th>Task Completion</th>
                            <th>Productivity</th>
                            <th>Feedback</th>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($teamMembers)): ?>
                            <?php foreach($teamMembers as $member): ?>
                            <tr>
                                <td><?= htmlspecialchars($member['name']) ?></td>
                                <td><?= $member['attendance'] ?>%</td>
                                <td><?= $member['task_completion'] ?>%</td>
                                <td><?= $member['productivity'] ?></td>
                                <td><?= $member['feedback'] ?></td>
                                <td><strong><?= $member['total_score'] ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; padding:30px; color:#9ca3af;">No team members found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== REPORTS SECTION ==================== -->
        <div id="section-reports" class="section">
            <div class="section-title"><i class="fas fa-file-alt"></i> Reports Management</div>

            <!-- Report Statistics -->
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

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;">All Reports</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Title</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Uploaded</th>
                            <th>Feedback</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reports)): ?>
                            <?php foreach($reports as $report): 
                                $statusColors = [
                                    'pending' => 'badge-warning',
                                    'reviewed' => 'badge-info',
                                    'approved' => 'badge-success',
                                    'rejected' => 'badge-danger'
                                ];
                                $statusColor = $statusColors[$report['status']] ?? 'badge-warning';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($report['employee_name'] ?? 'Unknown') ?></td>
                                <td><strong><?= htmlspecialchars($report['title']) ?></strong></td>
                                <td>
                                    <?php if ($report['file_name']): ?>
                                        <a href="download_report.php?id=<?= $report['id'] ?>" class="btn btn-info" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">No file</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $statusColor ?>"><?= ucfirst($report['status']) ?></span></td>
                                <td><?= date('M d, Y', strtotime($report['created_at'])) ?></td>
                                <td>
                                    <?php if ($report['feedback']): ?>
                                        <button class="btn btn-info" onclick="viewFeedback(<?= $report['id'] ?>)" style="padding:4px 10px; font-size:0.7rem;">
                                            <i class="fas fa-comment"></i> View
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-primary" onclick="openFeedbackModal(<?= $report['id'] ?>, '<?= htmlspecialchars($report['employee_name'] ?? 'Unknown') ?>', '<?= htmlspecialchars($report['title']) ?>')" style="padding:4px 10px; font-size:0.7rem;">
                                        <i class="fas fa-reply"></i> Feedback
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center; padding:30px; color:#9ca3af;">No reports found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== FEEDBACK SECTION ==================== -->
        <div id="section-feedback" class="section">
            <div class="section-title"><i class="fas fa-comment"></i> Feedback Management</div>

            <div class="table-container">
                <h3 style="color:#064e3b; margin-bottom:16px;">Feedback History</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Report</th>
                            <th>Employee</th>
                            <th>Feedback</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        try {
                            $stmt = $pdo->prepare("SELECT rf.*, r.title, r.employee_name FROM report_feedback rf 
                                                   LEFT JOIN reports r ON rf.report_id = r.id 
                                                   ORDER BY rf.created_at DESC LIMIT 20");
                            $stmt->execute();
                            $feedbackHistory = $stmt->fetchAll();
                        } catch(PDOException $e) {
                            $feedbackHistory = [];
                        }
                        ?>
                        <?php if (!empty($feedbackHistory)): ?>
                            <?php foreach($feedbackHistory as $fb): ?>
                            <tr>
                                <td><?= htmlspecialchars($fb['title'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($fb['employee_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars(substr($fb['feedback_text'], 0, 50)) . (strlen($fb['feedback_text']) > 50 ? '...' : '') ?></td>
                                <td><span class="badge badge-success">Delivered</span></td>
                                <td><?= date('M d, Y H:i', strtotime($fb['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:30px; color:#9ca3af;">No feedback history</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== PROFILE SECTION ==================== -->
        <div id="section-profile" class="section">
            <div class="section-title"><i class="fas fa-user"></i> My Profile</div>

            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:16px;">Personal Information</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div><strong>Full Name:</strong> <?= htmlspecialchars($currentFullName) ?></div>
                    <div><strong>Unique ID:</strong> <?= htmlspecialchars($unique_id) ?></div>
                    <div><strong>Department:</strong> <?= htmlspecialchars($currentDepartment) ?></div>
                    <div><strong>Role:</strong> Manager</div>
                    <div><strong>Team Size:</strong> <?= $teamCount ?> members</div>
                    <div><strong>Avg Team Performance:</strong> <?= $avgPerformance ?>%</div>
                </div>
            </div>

            <div class="form-card">
                <h3 style="color:#064e3b; margin-bottom:16px;"><i class="fas fa-key"></i> Change Password</h3>
                <form method="POST" action="change_password.php">
                    <div class="form-grid">
                        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" placeholder="Enter current password" required></div>
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" placeholder="Enter new password (min 6 chars)" required></div>
                        <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" placeholder="Confirm new password" required></div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Change Password</button>
                </form>
            </div>
        </div>

        <footer>
            <i class="fas fa-chart-line"></i> Manager Dashboard | 
            <i class="fas fa-user-tie"></i> <?= htmlspecialchars($currentFullName) ?> | 
            <?= date('F d, Y H:i:s') ?> EAT | 
            © 2025 Control Hub
        </footer>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
        <div class="modal-content">
            <h3 style="color:#064e3b; margin-bottom:10px;"><i class="fas fa-comment"></i> Provide Feedback</h3>
            <p style="color:#6b7280; margin-bottom:5px;">Report: <span id="feedbackReportTitle"></span></p>
            <p style="color:#6b7280; margin-bottom:20px;">Employee: <span id="feedbackEmployeeName"></span></p>
            
            <form method="POST" action="">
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
                    <textarea name="feedback" id="feedbackText" rows="5" placeholder="Enter your feedback here..." style="width:100%; padding:10px; border:1px solid #d1fae5; border-radius:12px;" required></textarea>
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
            item.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
                const sectionId = 'section-' + this.getAttribute('data-section');
                document.getElementById(sectionId)?.classList.add('active');
            });
        });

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

        function viewFeedback(reportId) {
            window.location.href = 'view_feedback.php?id=' + reportId;
        }

        // Close modal when clicking outside
        document.getElementById('feedbackModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeFeedbackModal();
            }
        });

        // Charts
        <?php
        $memberNames = array_column($teamMembers, 'name');
        $memberScores = array_column($teamMembers, 'total_score');
        ?>
        const ctx1 = document.getElementById('teamPerformanceChart')?.getContext('2d');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($memberNames ?: ['No Data']) ?>,
                    datasets: [{
                        label: 'Performance Score',
                        data: <?= json_encode($memberScores ?: [0]) ?>,
                        backgroundColor: ['#f59e0b', '#fbbf24', '#fcd34d', '#fde68a', '#fef3c7'],
                        borderRadius: 8
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top' } } }
            });
        }

        const ctx2 = document.getElementById('reportStatusChart')?.getContext('2d');
        if (ctx2) {
            new Chart(ctx2, {
                type: 'pie',
                data: {
                    labels: ['Pending', 'Reviewed', 'Approved', 'Rejected'],
                    datasets: [{
                        data: [<?= $pendingCount ?>, <?= $reviewedCount ?>, <?= $approvedCount ?>, <?= $rejectedCount ?>],
                        backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444']
                    }]
                },
                options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } }
            });
        }
    </script>
</body>
</html>