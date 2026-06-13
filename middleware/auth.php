<?php
// ============================================================
// Authentication & Authorization Middleware
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

define('BASE_URL', '/EMS');
define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/helpers/db_helper.php';
require_once BASE_PATH . '/helpers/auth_helper.php';
require_once BASE_PATH . '/helpers/date_helper.php';
require_once BASE_PATH . '/helpers/response_helper.php';

function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireAuth();
    if (!hasRole(...$roles)) {
        http_response_code(403);
        echo "<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
                <h2>403 Forbidden</h2>
                <p>You do not have access to this page.</p>
                <a href='" . BASE_URL . "/dashboard.php'>Go back to Dashboard</a>
              </div>";
        exit;
    }
}
