<?php
// ============================================================
// Smart Role-Based Redirect Hub
// ============================================================

require_once __DIR__ . '/middleware/auth.php';
requireAuth();

$user = currentUser();
if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$role = $user['role_slug'];
if ($role === 'super_admin' || $role === 'admin') {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
} elseif ($role === 'manager') {
    header('Location: ' . BASE_URL . '/manager/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/employee/dashboard.php');
}
exit;
