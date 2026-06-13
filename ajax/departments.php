<?php
// ============================================================
// AJAX Department Handler
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/csrf.php';

requireRole('super_admin', 'admin');
requireCsrf();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $dept = dbFetch("SELECT * FROM departments WHERE id = ?", 'i', [$id]);
    if ($dept) {
        jsonSuccess("Department found.", ['department' => $dept]);
    } else {
        jsonError("Department not found.");
    }
} elseif ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $managerId = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;

    if (empty($name)) {
        jsonError("Department name is required.");
    }

    $exists = dbValue("SELECT COUNT(*) FROM departments WHERE name = ?", 's', [$name]);
    if ($exists > 0) {
        jsonError("Department name already exists.");
    }

    $deptId = dbInsert(
        "INSERT INTO departments (name, description, manager_id) VALUES (?, ?, ?)",
        'ssi', [$name, $description, $managerId]
    );

    if ($deptId) {
        logActivity("Created department: $name");
        jsonSuccess("Department created successfully.");
    } else {
        jsonError("Failed to create department.");
    }
} elseif ($action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $managerId = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;

    if (empty($name)) {
        jsonError("Department name is required.");
    }

    $exists = dbValue("SELECT COUNT(*) FROM departments WHERE name = ? AND id != ?", 'si', [$name, $id]);
    if ($exists > 0) {
        jsonError("Department name already exists.");
    }

    $success = dbExecute(
        "UPDATE departments SET name = ?, description = ?, manager_id = ? WHERE id = ?",
        'ssii', [$name, $description, $managerId, $id]
    );

    if ($success) {
        logActivity("Updated department details: $name");
        jsonSuccess("Department updated successfully.");
    } else {
        jsonError("Failed to update department.");
    }
} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    
    $dept = dbFetch("SELECT name FROM departments WHERE id = ?", 'i', [$id]);
    if (!$dept) {
        jsonError("Department not found.");
    }

    $success = dbExecute("DELETE FROM departments WHERE id = ?", 'i', [$id]);
    if ($success) {
        logActivity("Deleted department: " . $dept['name']);
        jsonSuccess("Department deleted successfully.");
    } else {
        jsonError("Failed to delete department.");
    }
} else {
    jsonError("Invalid action.");
}
