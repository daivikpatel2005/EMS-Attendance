<?php
// ============================================================
// Employee Profile & Security Panel
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('employee');

$pageTitle = 'My Profile';
$activePage = 'profile';

$user = currentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../middleware/csrf.php';
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF validation failed.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'All password fields are required.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            $pwdHash = dbValue("SELECT password FROM users WHERE id = ?", 'i', [$user['user_id']]);
            if ($pwdHash && password_verify($currentPassword, $pwdHash)) {
                $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $updated = dbExecute("UPDATE users SET password = ? WHERE id = ?", 'si', [$newHash, $user['user_id']]);
                if ($updated) {
                    $success = 'Password updated successfully!';
                    logActivity("Changed own password");
                } else {
                    $error = 'Failed to update password. Please try again.';
                }
            } else {
                $error = 'Incorrect current password.';
            }
        }
    }
}

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger mb-4"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-id-card text-primary me-2"></i> Profile Details</span>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted">Employee Code</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['employee_code']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Full Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Email Address</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Phone Number</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? 'N/A') ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Department</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['department_name'] ?? 'N/A') ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Designation</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['designation'] ?? 'N/A') ?>" readonly>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-key text-primary me-2"></i> Change Password</span>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                Update Password <i class="fas fa-save ms-2"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php include BASE_PATH . '/templates/footer.php'; ?>
