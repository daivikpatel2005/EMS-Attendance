<?php
// ============================================================
// Core Application Router Entry Point
// ============================================================

require_once __DIR__ . '/middleware/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
