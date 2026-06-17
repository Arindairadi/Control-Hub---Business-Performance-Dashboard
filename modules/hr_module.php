<?php
// Include database connection
require_once __DIR__ . '/../includes/db_connection.php';

$pdo = getDB();

// Handle add employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $department = $_POST['department'];
    $attendance = $_POST['attendance'];
    $tasks = $_POST['tasks'];
    $productivity = $_POST['productivity'];
    $feedback = $_POST['feedback'];
    $total_score = ($attendance * 0.20) + ($tasks * 0.25) + ($productivity * 0.30) + ($feedback * 0.25);
    
    $stmt = $pdo->prepare("INSERT INTO employees (name, department, attendance, task_completion, productivity, feedback, total_score) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $department, $attendance, $tasks, $productivity, $feedback, $total_score]);
    header('Location: hr_module.php');
    exit;
}

// Handle delete employee
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: hr_module.php');
    exit;
}

// Get all employees
$employees = $pdo->query("SELECT * FROM employees ORDER BY total_score DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Evaluation Module | Control Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: #f0fdf4; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #059669 0%, #047857 100%); border-radius: 24px; padding: 24px; margin-bottom: 28px; color: white; }
        .form-card, .table-container { background: white; border-radius: 24px; padding: 24px; margin-bottom: 28px; border: 1px solid #dcfce7; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #064e3b; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #d1fae5; border-radius: 12px; }
        .btn { padding: 10px 24px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #059669; color: white; }
        .btn-danger { background: #ef4444; color: white; padding: 6px 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dcfce7; }
        th { background: #f0fdf4; color: #064e3b; }
        .back-link { display: inline-block; margin-top: 20px; color: #059669; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-users"></i> HR Evaluation Module</h1>
            <p>Employee performance management system</p>
        </div>

        <!-- Add Employee Form -->
        <div class="form-card">
            <h2 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-user-plus"></i> Add New Employee</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group"><label>Full Name</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Department</label><select name="department"><option>Engineering</option><option>Sales</option><option>Marketing</option><option>HR</option><option>Operations</option></select></div>
                    <div class="form-group"><label>Attendance %</label><input type="number" name="attendance" step="0.01" required></div>
                    <div class="form-group"><label>Task Completion %</label><input type="number" name="tasks" step="0.01" required></div>
                    <div class="form-group"><label>Productivity</label><input type="number" name="productivity" step="0.01" required></div>
                    <div class="form-group"><label>Peer Feedback</label><input type="number" name="feedback" step="0.01" required></div>
                </div>
                <button type="submit" name="add_employee" class="btn btn-primary"><i class="fas fa-save"></i> Add Employee</button>
            </form>
        </div>

        <!-- Employees Table -->
        <div class="table-container">
            <h2 style="color:#064e3b; margin-bottom:20px;"><i class="fas fa-list"></i> Employee List</h2>
            <table>
                <thead><tr><th>Name</th><th>Dept</th><th>Attendance</th><th>Tasks</th><th>Productivity</th><th>Feedback</th><th>Total Score</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($employees as $emp): ?>
                    <tr>
                        <td><?= htmlspecialchars($emp['name']) ?></td>
                        <td><?= htmlspecialchars($emp['department']) ?></td>
                        <td><?= $emp['attendance'] ?>%</td>
                        <td><?= $emp['task_completion'] ?>%</td>
                        <td><?= $emp['productivity'] ?></td>
                        <td><?= $emp['feedback'] ?></td>
                        <td><strong><?= $emp['total_score'] ?></strong></td>
                        <td><a href="?delete=<?= $emp['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete employee?')"><i class="fas fa-trash"></i> Delete</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <a href="../index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</body>
</html>