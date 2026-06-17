<?php
session_start();

echo "<h1>Session Check</h1>";

echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    echo "<p style='color:green'>✅ User is logged in</p>";
    echo "<p>User Role: <strong>" . ($_SESSION['user_role'] ?? 'N/A') . "</strong></p>";
    echo "<p>Full Name: <strong>" . ($_SESSION['full_name'] ?? 'N/A') . "</strong></p>";
    echo "<p>Unique ID: <strong>" . ($_SESSION['unique_id'] ?? 'N/A') . "</strong></p>";
    
    // Redirect links
    if ($_SESSION['user_role'] === 'admin') {
        echo "<p><a href='admin_dashboard.php'>Go to Admin Dashboard</a></p>";
    } elseif ($_SESSION['user_role'] === 'manager') {
        echo "<p><a href='manager_dashboard.php'>Go to Manager Dashboard</a></p>";
    } elseif ($_SESSION['user_role'] === 'employee') {
        echo "<p><a href='employee_dashboard.php'>Go to Employee Dashboard</a></p>";
    }
} else {
    echo "<p style='color:red'>❌ User is NOT logged in</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
}
?>