<?php
session_start();

echo "<h1>Session Check After Login</h1>";

echo "<h2>Session Variables:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    echo "<p style='color:green'>✅ User is logged in</p>";
    echo "<p>Role: <strong>" . ($_SESSION['user_role'] ?? 'Not set') . "</strong></p>";
    echo "<p>Name: <strong>" . ($_SESSION['full_name'] ?? 'Not set') . "</strong></p>";
    echo "<p>Unique ID: <strong>" . ($_SESSION['unique_id'] ?? 'Not set') . "</strong></p>";
    
    if (isset($_SESSION['user_role'])) {
        if ($_SESSION['user_role'] === 'manager') {
            echo "<p><a href='manager_dashboard.php' style='background:#059669;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Manager Dashboard</a></p>";
        } elseif ($_SESSION['user_role'] === 'employee') {
            echo "<p><a href='employee_dashboard.php' style='background:#3b82f6;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Employee Dashboard</a></p>";
        } elseif ($_SESSION['user_role'] === 'admin') {
            echo "<p><a href='admin_dashboard.php' style='background:#dc2626;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Admin Dashboard</a></p>";
        }
    }
} else {
    echo "<p style='color:red'>❌ User is NOT logged in</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
}
?>