<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connection.php';
$pdo = getDB();

$report_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    die('Report not found.');
}

// Check permission: employee can only download their own reports
$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

if ($user_role == 'employee' && $report['employee_id'] != $user_id) {
    die('You do not have permission to download this report.');
}

$file_path = __DIR__ . '/' . $report['file_path'];

if (!file_exists($file_path)) {
    die('File not found.');
}

// Force download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($report['file_name']) . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit;
?>