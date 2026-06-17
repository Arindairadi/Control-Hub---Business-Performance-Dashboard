<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db_connection.php';
$pdo = getDB();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_report'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $department = trim($_POST['department']);
    $employee_id = $_SESSION['user_id'];
    $employee_name = $_SESSION['full_name'];
    
    if (empty($title)) {
        $error = 'Please enter a report title';
    } else {
        // Handle file upload
        $file_name = '';
        $file_path = '';
        $file_type = '';
        $file_size = '';
        
        if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] == 0) {
            $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 
                            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'text/plain', 'application/zip'];
            
            $file_type = $_FILES['report_file']['type'];
            $file_size = $_FILES['report_file']['size'];
            
            if (!in_array($file_type, $allowed_types)) {
                $error = 'File type not allowed. Please upload PDF, Word, Excel, PowerPoint, or text files.';
            } elseif ($file_size > 10 * 1024 * 1024) { // 10MB limit
                $error = 'File size exceeds 10MB limit.';
            } else {
                // Create uploads directory if it doesn't exist
                $upload_dir = __DIR__ . '/uploads/reports/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique file name
                $file_extension = pathinfo($_FILES['report_file']['name'], PATHINFO_EXTENSION);
                $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $_FILES['report_file']['name']);
                $file_path = 'uploads/reports/' . $file_name;
                $full_path = $upload_dir . $file_name;
                
                // Move uploaded file
                if (move_uploaded_file($_FILES['report_file']['tmp_name'], $full_path)) {
                    // Insert into database
                    $stmt = $pdo->prepare("INSERT INTO reports (employee_id, employee_name, department, title, description, file_name, file_path, file_type, file_size, status) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$employee_id, $employee_name, $department, $title, $description, $_FILES['report_file']['name'], $file_path, $file_type, $file_size]);
                    
                    // Log the action
                    $log = $pdo->prepare("INSERT INTO audit_log (action, details, user_role, created_at) VALUES (?, ?, ?, ?)");
                    $current_time = date('Y-m-d H:i:s');
                    $log->execute(['Report Uploaded', "Employee: $employee_name uploaded report: $title", $_SESSION['user_role'], $current_time]);
                    
                    $success = 'Report uploaded successfully!';
                } else {
                    $error = 'Failed to upload file. Please try again.';
                }
            }
        } else {
            // Insert without file
            $stmt = $pdo->prepare("INSERT INTO reports (employee_id, employee_name, department, title, description, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$employee_id, $employee_name, $department, $title, $description]);
            $success = 'Report uploaded successfully!';
        }
    }
}

// Redirect back with message
if ($success) {
    header('Location: employee_dashboard.php?report_success=' . urlencode($success));
} else {
    header('Location: employee_dashboard.php?report_error=' . urlencode($error));
}
exit;
?>