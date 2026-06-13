<?php
// ============================================================
// AJAX Employee Handler
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/csrf.php';

requireRole('super_admin', 'admin');
requireCsrf();

$user = currentUser();
if (!$user) {
    jsonError("Unauthorized.");
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get') {
    $empId = intval($_GET['id'] ?? 0);
    $emp = dbFetch("SELECT e.*, u.role_id, u.is_active as user_active 
                    FROM employees e
                    LEFT JOIN users u ON u.employee_table_id = e.id
                    WHERE e.id = ?", 'i', [$empId]);
    if ($emp) {
        jsonSuccess("Employee found.", ['employee' => $emp]);
    } else {
        jsonError("Employee not found.");
    }
} elseif ($action === 'add') {
    $empCode = trim($_POST['employee_code'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $deptId = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $designation = trim($_POST['designation'] ?? '');
    $joinDate = trim($_POST['join_date'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');
    $roleId = intval($_POST['role_id'] ?? 4);
    $password = $_POST['password'] ?? 'user@123';

    if (empty($empCode) || empty($fullName) || empty($email) || empty($joinDate)) {
        jsonError("All fields except phone and designation are required.");
    }

    $existCode = dbValue("SELECT COUNT(*) FROM employees WHERE employee_id = ?", 's', [$empCode]);
    if ($existCode > 0) {
        jsonError("Employee code already exists.");
    }

    $existEmail = dbValue("SELECT COUNT(*) FROM employees WHERE email = ?", 's', [$email]);
    if ($existEmail > 0) {
        jsonError("Email already exists.");
    }

    dbBeginTransaction();
    try {
        $empTableId = dbInsert(
            "INSERT INTO employees (employee_id, full_name, email, phone, department_id, designation, join_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            'ssssisss', [$empCode, $fullName, $email, $phone, $deptId, $designation, $joinDate, $status]
        );

        $pwdHash = password_hash($password, PASSWORD_BCRYPT);

        dbInsert(
            "INSERT INTO users (employee_table_id, email, password, role_id, is_active) VALUES (?, ?, ?, ?, ?)",
            'issii', [$empTableId, $email, $pwdHash, $roleId, ($status === 'Active' ? 1 : 0)]
        );

        dbCommit();
        logActivity("Added employee: $fullName ($empCode)");
        jsonSuccess("Employee added successfully.");
    } catch (Exception $e) {
        dbRollback();
        jsonError("Error adding employee: " . $e->getMessage());
    }
} elseif ($action === 'edit') {
    $empTableId = intval($_POST['employee_table_id'] ?? 0);
    $empCode = trim($_POST['employee_code'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $deptId = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $designation = trim($_POST['designation'] ?? '');
    $joinDate = trim($_POST['join_date'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');
    $roleId = intval($_POST['role_id'] ?? 4);
    $password = $_POST['password'] ?? '';

    if (empty($empCode) || empty($fullName) || empty($email) || empty($joinDate)) {
        jsonError("All fields except phone and designation are required.");
    }

    $original = dbFetch("SELECT e.*, u.role_id as emp_role_id FROM employees e LEFT JOIN users u ON u.employee_table_id = e.id WHERE e.id = ?", 'i', [$empTableId]);
    if (!$original) {
        jsonError("Employee not found.");
    }

    $currentUserRole = intval($user['role_id']);
    $targetUserRole = $original['emp_role_id'] ? intval($original['emp_role_id']) : 4;
    if ($currentUserRole > 1) {
        if ($targetUserRole <= $currentUserRole && $empTableId != $user['employee_id']) {
            jsonError("You do not have permission to modify this employee's details.");
        }
    }

    $existCode = dbValue("SELECT COUNT(*) FROM employees WHERE employee_id = ? AND id != ?", 'si', [$empCode, $empTableId]);
    if ($existCode > 0) {
        jsonError("Employee code already exists.");
    }

    $existEmail = dbValue("SELECT COUNT(*) FROM employees WHERE email = ? AND id != ?", 'si', [$email, $empTableId]);
    if ($existEmail > 0) {
        jsonError("Email already exists.");
    }

    dbBeginTransaction();
    try {
        dbExecute(
            "UPDATE employees SET employee_id = ?, full_name = ?, email = ?, phone = ?, department_id = ?, designation = ?, join_date = ?, status = ? WHERE id = ?",
            'ssssisssi', [$empCode, $fullName, $email, $phone, $deptId, $designation, $joinDate, $status, $empTableId]
        );

        dbExecute(
            "UPDATE users SET email = ?, role_id = ?, is_active = ? WHERE employee_table_id = ?",
            'siii', [$email, $roleId, ($status === 'Active' ? 1 : 0), $empTableId]
        );

        if (!empty($password)) {
            $pwdHash = password_hash($password, PASSWORD_BCRYPT);
            dbExecute("UPDATE users SET password = ? WHERE employee_table_id = ?", 'si', [$pwdHash, $empTableId]);
        }

        dbCommit();
        logActivity("Updated employee details: $fullName ($empCode)");
        jsonSuccess("Employee updated successfully.");
    } catch (Exception $e) {
        dbRollback();
        jsonError("Error updating employee: " . $e->getMessage());
    }
} elseif ($action === 'delete') {
    $empTableId = intval($_POST['id'] ?? 0);
    
    $emp = dbFetch("SELECT e.*, u.role_id FROM employees e LEFT JOIN users u ON u.employee_table_id = e.id WHERE e.id = ?", 'i', [$empTableId]);
    if (!$emp) {
        jsonError("Employee not found.");
    }
    
    $currentUserRole = intval($user['role_id']);
    $targetUserRole = $emp['role_id'] ? intval($emp['role_id']) : 4;
    if ($currentUserRole > 1) {
        if ($targetUserRole <= $currentUserRole && $empTableId != $user['employee_id']) {
            jsonError("You do not have permission to delete this employee.");
        }
    }
    
    $success = dbExecute("DELETE FROM employees WHERE id = ?", 'i', [$empTableId]);
    if ($success) {
        logActivity("Deleted employee: " . $emp['full_name'] . " (" . $emp['employee_id'] . ")");
        jsonSuccess("Employee deleted successfully.");
    } else {
        jsonError("Failed to delete employee.");
    }
} else {
    jsonError("Invalid action.");
}
