<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Check session timeout (5 minutes)
$timeout_duration = 300;
if (!isset($_SESSION['login_time']) || (time() - $_SESSION['login_time']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

// Update last activity
$_SESSION['last_activity'] = time();

// Redirect based on role
$role = $_SESSION['user_role'] ?? 'employee';

if ($role === 'admin') {
    header('Location: admin_dashboard.php');
} elseif ($role === 'manager') {
    header('Location: manager_dashboard.php');
} else {
    header('Location: employee_dashboard.php');
}
exit;
?>