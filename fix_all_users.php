<?php
require_once __DIR__ . '/includes/db_connection.php';

$pdo = getDB();

echo "<h1>Complete User Fix</h1>";

// Step 1: Fix empty unique IDs
echo "<h2>Step 1: Fixing Empty Unique IDs</h2>";

// Fix Sarah Manager
$pdo->exec("UPDATE users SET unique_id = 'M01' WHERE id = 2 AND unique_id = ''");
echo "✅ Fixed Sarah Manager (ID: 2)<br>";

// Fix John Employee
$pdo->exec("UPDATE users SET unique_id = 'E001' WHERE id = 3 AND unique_id = ''");
echo "✅ Fixed John Employee (ID: 3)<br>";

// Fix any other empty unique IDs
$pdo->exec("UPDATE users SET unique_id = CONCAT('M', LPAD(id, 2, '0')) WHERE unique_id = '' AND role = 'manager'");
$pdo->exec("UPDATE users SET unique_id = CONCAT('E', LPAD(id, 3, '0')) WHERE unique_id = '' AND role = 'employee'");
echo "✅ Fixed any other empty unique IDs<br>";

// Step 2: Reset all passwords to Welcome123
echo "<h2>Step 2: Resetting All Passwords to 'Welcome123'</h2>";

$default_hash = password_hash('Welcome123', PASSWORD_DEFAULT);

$pdo->exec("UPDATE users SET 
    password = '$default_hash', 
    default_password = '$default_hash', 
    password_changed = 0 
    WHERE role IN ('manager', 'employee')");

echo "✅ All manager and employee passwords reset to 'Welcome123'<br>";

// Step 3: Show updated users
echo "<h2>Step 3: Updated Users</h2>";
$users = $pdo->query("SELECT id, unique_id, full_name, role, password_changed FROM users ORDER BY id")->fetchAll();

echo "<table border='1' cellpadding='8'>";
echo "<tr><th>ID</th><th>Unique ID</th><th>Name</th><th>Role</th><th>Password Changed</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>{$user['id']}</td>";
    echo "<td><strong>{$user['unique_id']}</strong></td>";
    echo "<td>{$user['full_name']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td>" . ($user['password_changed'] ? '✅ Yes' : '❌ No (needs change)') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Login Instructions:</h2>";
echo "<ul>";
echo "<li><strong>Admin:</strong> ADMIN / Admin123</li>";
echo "<li><strong>Manager M01:</strong> M01 / Welcome123 (then change password)</li>";
echo "<li><strong>Manager M02:</strong> M02 / Welcome123 (then change password)</li>";
echo "<li><strong>Employee E001:</strong> E001 / Welcome123 (then change password)</li>";
echo "<li><strong>Employee E002:</strong> E002 / Welcome123 (then change password)</li>";
echo "</ul>";
echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>