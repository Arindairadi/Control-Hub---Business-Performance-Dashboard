<?php
session_start();

// Check if already logged in - SIMPLE CHECK
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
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
}

$error = '';
$success = '';
$warning = '';
$force_password_change = false;
$temp_user_id = null;
$temp_user_data = null;

// Check for messages
if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    $success = 'You have been successfully logged out.';
}
if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    $warning = 'Your session has expired. Please login again.';
}

// ============================================================
// HANDLE LOGIN
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/db_connection.php';
    $pdo = getDB();
    
    // ========== LOGIN FORM ==========
    if (isset($_POST['login'])) {
        $unique_id = trim($_POST['unique_id']);
        $password = $_POST['password'];
        
        if (empty($unique_id) || empty($password)) {
            $error = 'Please enter both Unique ID and Password';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE UPPER(unique_id) = UPPER(?) AND status = 'active'");
                $stmt->execute([$unique_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    $password_match = password_verify($password, $user['password']);
                    
                    if (!$password_match && $user['default_password']) {
                        $password_match = password_verify($password, $user['default_password']);
                    }
                    
                    if ($password_match) {
                        if (!$user['password_changed'] && $user['role'] != 'admin') {
                            $force_password_change = true;
                            $temp_user_id = $user['id'];
                            $temp_user_data = $user;
                            $error = 'You must change your default password before continuing.';
                        } else {
                            // LOGIN SUCCESS
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['unique_id'] = $user['unique_id'];
                            $_SESSION['full_name'] = $user['full_name'];
                            $_SESSION['user_role'] = $user['role'];
                            $_SESSION['department'] = $user['department'];
                            $_SESSION['employee_id'] = $user['employee_id'];
                            $_SESSION['logged_in'] = true;
                            $_SESSION['login_time'] = time();
                            $_SESSION['last_activity'] = time();
                            
                            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                            $updateStmt->execute([$user['id']]);
                            
                            // Redirect based on role
                            if ($user['role'] === 'admin') {
                                header('Location: admin_dashboard.php');
                            } elseif ($user['role'] === 'manager') {
                                header('Location: manager_dashboard.php');
                            } else {
                                header('Location: employee_dashboard.php');
                            }
                            exit;
                        }
                    } else {
                        $error = 'Invalid Unique ID or Password';
                    }
                } else {
                    $error = 'Invalid Unique ID or Password';
                }
            } catch(PDOException $e) {
                $error = 'Login error: ' . $e->getMessage();
            }
        }
    }
    
    // ========== PASSWORD CHANGE ==========
    if (isset($_POST['change_password']) && $force_password_change && $temp_user_id) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("UPDATE users SET password = ?, password_changed = 1, default_password = NULL WHERE id = ?");
                $stmt->execute([$hashed_password, $temp_user_id]);
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$temp_user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['unique_id'] = $user['unique_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['department'] = $user['department'];
                    $_SESSION['employee_id'] = $user['employee_id'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    $_SESSION['last_activity'] = time();
                    
                    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    if ($user['role'] === 'admin') {
                        header('Location: admin_dashboard.php');
                    } elseif ($user['role'] === 'manager') {
                        header('Location: manager_dashboard.php');
                    } else {
                        header('Location: employee_dashboard.php');
                    }
                    exit;
                } else {
                    $error = 'User not found after password change.';
                }
            } catch(PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Control Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif; }
        
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image: url('images/2.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            position: relative;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 0;
        }
        
        .container {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
            color: white;
            text-shadow: 0 2px 10px rgba(0,0,0,0.5);
        }
        
        .logo i {
            font-size: 3rem;
            color: #facc15;
            margin-bottom: 10px;
        }
        
        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .logo p {
            opacity: 0.9;
            margin-top: 5px;
        }
        
        .form-container {
            background: rgba(255, 255, 255, 0.92);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            backdrop-filter: none;
            position: relative;
            overflow: hidden;
        }
        
        .role-icons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .role-icon {
            text-align: center;
        }
        
        .role-icon i {
            font-size: 1.5rem;
        }
        
        .role-icon.admin i { color: #dc2626; }
        .role-icon.manager i { color: #059669; }
        .role-icon.employee i { color: #3b82f6; }
        
        .role-icon span {
            display: block;
            font-size: 0.7rem;
            margin-top: 5px;
            color: #6b7280;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: 0.2s;
            background: white;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5,150,105,0.1);
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #059669;
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .btn-submit:hover {
            background: #047857;
            transform: translateY(-2px);
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }
        
        .success-message {
            background: #dcfce7;
            color: #059669;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            animation: fadeInUp 0.5s ease;
        }
        
        .warning-message {
            background: #fef3c7;
            color: #d97706;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }
        
        .info-box {
            background: #e0f2fe;
            color: #0369a1;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.8rem;
            text-align: center;
        }
        
        .timeout-info {
            margin-top: 15px;
            text-align: center;
            font-size: 0.75rem;
            color: #9ca3af;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
        
        .fade-out {
            animation: fadeOut 0.5s ease forwards;
        }
        
        @media (max-width: 480px) {
            .form-container {
                padding: 24px;
            }
            .role-icons {
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <i class="fas fa-chart-line"></i>
            <h1>Control Hub</h1>
            <p>Business Performance Dashboard</p>
        </div>
        <div class="form-container">
            <?php if ($error): ?>
                <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message" id="logoutMessage">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    <p style="margin-top:8px; font-size:0.8rem; color:#6b7280;">Redirecting to login page...</p>
                </div>
            <?php endif; ?>
            
            <?php if ($warning): ?>
                <div class="warning-message"><i class="fas fa-clock"></i> <?= htmlspecialchars($warning) ?></div>
            <?php endif; ?>

            <?php if ($force_password_change && $temp_user_id): ?>
                <!-- PASSWORD CHANGE FORM -->
                <form method="POST" action="">
                    <div class="info-box">
                        <i class="fas fa-shield-alt"></i> 
                        <?php if ($temp_user_data): ?>
                            Welcome <strong><?= htmlspecialchars($temp_user_data['full_name']) ?></strong>! 
                        <?php endif; ?>
                        Please change your default password to continue.
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password</label>
                        <input type="password" name="new_password" placeholder="Enter new password (min 6 characters)" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn-submit"><i class="fas fa-save"></i> Change Password & Login</button>
                </form>
            <?php else: ?>
                <!-- LOGIN FORM -->
                <form method="POST" action="">
                    <div class="info-box"><i class="fas fa-id-card"></i> Use your Unique ID (e.g., M01, E001) to login</div>
                    <div class="form-group">
                        <label><i class="fas fa-id-badge"></i> Unique ID</label>
                        <input type="text" name="unique_id" placeholder="Enter your Unique ID (M01, E001, ADMIN)" required autofocus>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" name="login" class="btn-submit"><i class="fas fa-sign-in-alt"></i> Login</button>
                </form>
            <?php endif; ?>
            
            <div class="timeout-info"><i class="fas fa-clock"></i> Session timeout: 5 minutes of inactivity</div>
        </div>
    </div>

    <script>
        // Auto-redirect after logout message (3 seconds)
        <?php if ($success): ?>
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 3000);
        <?php endif; ?>
    </script>
</body>
</html>