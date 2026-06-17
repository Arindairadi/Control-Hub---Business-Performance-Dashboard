<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

require_once __DIR__ . '/includes/db_connection.php';
$pdo = getDB();

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($report_id > 0) {
    // Get feedback for the report
    $stmt = $pdo->prepare("SELECT r.*, rf.feedback_text, rf.feedback_by_name, rf.created_at as feedback_date 
                           FROM reports r 
                           LEFT JOIN report_feedback rf ON r.id = rf.report_id 
                           WHERE r.id = ? AND r.employee_id = ?");
    $stmt->execute([$report_id, $_SESSION['user_id']]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($report && $report['feedback']) {
        $statusLabels = [
            'pending' => '⏳ Pending Review',
            'reviewed' => '👀 Under Review',
            'approved' => '✅ Approved',
            'rejected' => '❌ Rejected'
        ];
        
        $statusClasses = [
            'pending' => 'pending',
            'reviewed' => 'reviewed',
            'approved' => 'approved',
            'rejected' => 'rejected'
        ];
        
        echo json_encode([
            'success' => true,
            'status' => $statusLabels[$report['status']] ?? $report['status'],
            'status_class' => $statusClasses[$report['status']] ?? 'pending',
            'feedback' => nl2br(htmlspecialchars($report['feedback'])),
            'feedback_by' => htmlspecialchars($report['feedback_by_name'] ?? 'Manager'),
            'feedback_date' => date('F d, Y h:i A', strtotime($report['feedback_date'] ?? $report['created_at']))
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No feedback found']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid report ID']);
}
exit;
?>