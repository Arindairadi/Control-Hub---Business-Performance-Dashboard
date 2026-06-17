<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['role'])) {
    $_SESSION['user_role'] = $_POST['role'];
    
    // For demo purposes, also set a demo user ID and department
    if ($_POST['role'] == 'employee') {
        $_SESSION['user_id'] = 1;
        $_SESSION['department'] = 'Engineering';
    } elseif ($_POST['role'] == 'manager') {
        $_SESSION['user_id'] = 2;
        $_SESSION['department'] = 'Engineering';
    } else {
        $_SESSION['user_id'] = 0;
        $_SESSION['department'] = 'All';
    }
    
    echo json_encode(['success' => true]);
}
?>