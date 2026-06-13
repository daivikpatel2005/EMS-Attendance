<?php
// ============================================================
// Login Page & Authentication Handler
// ============================================================

require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/middleware/csrf.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrf($token)) {
        $error = 'CSRF verification failed. Please try again.';
    } else {
        $loginInput = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($loginInput) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            // Find user by email or employee_id code
            $sql = "SELECT u.*, e.full_name 
                    FROM users u
                    JOIN employees e ON u.employee_table_id = e.id
                    WHERE u.email = ? OR e.employee_id = ?";
            $user = dbFetch($sql, 'ss', [$loginInput, $loginInput]);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['is_active'] == 1) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    logActivity("User logged in successfully");
                    
                    header('Location: ' . BASE_URL . '/dashboard.php');
                    exit;
                } else {
                    $error = 'Your account has been deactivated.';
                    logActivity("Deactivated login attempt for: " . $loginInput);
                }
            } else {
                $error = 'Invalid credentials.';
                logActivity("Failed login attempt for: " . $loginInput);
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
    <title>Login - EMS Corp</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS variables from main.css -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        body {
            background: radial-gradient(circle at 10% 20%, rgb(15, 23, 42) 0%, rgb(9, 13, 22) 90.1%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #f8fafc;
        }
        .login-card {
            background: rgba(17, 24, 39, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-brand {
            font-size: 28px;
            font-weight: 700;
            color: #6366f1;
            margin-bottom: 8px;
        }
        .login-brand i {
            margin-right: 8px;
        }
        .form-label {
            font-size: 13px;
            font-weight: 500;
            color: #9ca3af;
        }
        .form-control {
            background-color: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid #374151 !important;
            color: #f9fafb !important;
        }
        .form-control:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25) !important;
        }
        .btn-primary {
            background-color: #6366f1;
            border-color: #6366f1;
            font-weight: 600;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background-color: #4f46e5;
            border-color: #4f46e5;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <div class="login-brand">
                <i class="fas fa-layer-group"></i> EMS Corp
            </div>
            <p style="color: #9ca3af; font-size: 14px;">Sign in to access your portal</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="font-size: 14px; border-radius: 8px; padding: 10px 14px;">
                <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            
            <div class="mb-3">
                <label for="username" class="form-label">Email or Employee ID</label>
                <div class="input-group">
                    <span class="input-group-text" style="background: rgba(15,23,42,0.6); border: 1px solid #374151; color: #9ca3af;">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="e.g. dev1@123 or EMS-004" required autocomplete="username">
                </div>
            </div>
            
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text" style="background: rgba(15,23,42,0.6); border: 1px solid #374151; color: #9ca3af;">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                Sign In <i class="fas fa-sign-in-alt ms-2"></i>
            </button>
        </form>
    </div>
</body>
</html>
