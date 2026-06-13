<?php
// ============================================================
// Authentication & Activity Logging Helpers
// ============================================================

require_once __DIR__ . '/db_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentUser(): ?array {
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    if (!isLoggedIn()) {
        return null;
    }
    $sql = "SELECT u.id as user_id, u.email, u.role_id, r.name as role_name, r.slug as role_slug,
                   e.id as employee_id, e.employee_id as employee_code, e.full_name, e.phone, e.designation, e.join_date, e.status, e.department_id, d.name as department_name
            FROM users u
            JOIN employees e ON u.employee_table_id = e.id
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE u.id = ? AND u.is_active = 1";
    $user = dbFetch($sql, 'i', [$_SESSION['user_id']]);
    return $user;
}

function logActivity(string $action): void {
    $username = 'Guest';
    if (isLoggedIn()) {
        $user = currentUser();
        $username = $user ? $user['email'] : ($_SESSION['user_email'] ?? 'System');
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    dbInsert("INSERT INTO activity_logs (username, action, ip_address, user_agent) VALUES (?, ?, ?, ?)", 'ssss', [$username, $action, $ip, $ua]);
}

function hasRole(string ...$roles): bool {
    $user = currentUser();
    if (!$user) {
        return false;
    }
    return in_array($user['role_slug'], $roles);
}

function getManagerDepartments(int $userId): array {
    $emp = dbFetch("SELECT id, department_id FROM employees WHERE id = (SELECT employee_table_id FROM users WHERE id = ?)", 'i', [$userId]);
    if (!$emp) {
        return [];
    }
    $empId = $emp['id'];
    $myDeptId = $emp['department_id'];
    
    $deptRows = dbQuery("SELECT id FROM departments WHERE manager_id = ?", 'i', [$empId]);
    $deptIds = [];
    foreach ($deptRows as $row) {
        $deptIds[] = (int)$row['id'];
    }
    
    if (empty($deptIds) && $myDeptId) {
        $deptIds[] = (int)$myDeptId;
    }
    
    return $deptIds;
}
