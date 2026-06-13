<?php
// ============================================================
// AJAX Break Handler
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/csrf.php';

requireAuth();
requireCsrf();

$user = currentUser();
if (!$user) {
    jsonError("Unauthorized.");
}

$employeeId = $user['employee_id'];
$isForce = false;
$action = $_POST['action'] ?? '';

if ($action === 'bulk_start') {
    requireRole('super_admin', 'admin');
    $today = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
    
    $records = dbQuery(
        "SELECT a.*, e.full_name 
         FROM attendance a 
         JOIN employees e ON a.employee_id = e.id 
         WHERE a.date = ? AND a.check_out IS NULL 
           AND a.id NOT IN (SELECT attendance_id FROM attendance_breaks WHERE end_time IS NULL)",
         's', [$today]
     );
    
    if (empty($records)) {
        jsonError("No eligible employees found to start break.");
    }
    
    $startTime = date('H:i:s', strtotime('-2 minutes'));
    $count = 0;
    
    dbBeginTransaction();
    foreach ($records as $attRow) {
        $breakId = dbInsert("INSERT INTO attendance_breaks (attendance_id, start_time) VALUES (?, ?)", 'is', [$attRow['id'], $startTime]);
        if ($breakId) {
            logActivity("Bulk started break for " . $attRow['full_name']);
            $count++;
        }
    }
    dbCommit();
    
    jsonSuccess("Successfully started breaks for $count employee(s) at " . formatTime($startTime));
} elseif ($action === 'bulk_end') {
    requireRole('super_admin', 'admin');
    $today = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
    
    $breaks = dbQuery(
        "SELECT b.*, e.full_name, a.id as att_id 
         FROM attendance_breaks b 
         JOIN attendance a ON b.attendance_id = a.id 
         JOIN employees e ON a.employee_id = e.id 
         WHERE a.date = ? AND b.end_time IS NULL",
        's', [$today]
    );
    
    if (empty($breaks)) {
        jsonError("No active breaks found to end.");
    }
    
    $endTime = date('H:i:s', strtotime('-1 minute'));
    $count = 0;
    
    dbBeginTransaction();
    foreach ($breaks as $breakRow) {
        $startTimeVal = $breakRow['start_time'];
        $startTsVal = strtotime($startTimeVal);
        $endTsVal = strtotime($endTime);
        if ($endTsVal < $startTsVal) $endTsVal += 86400;
        $durationMinutesVal = round(($endTsVal - $startTsVal) / 60);
        
        dbExecute("UPDATE attendance_breaks SET end_time = ?, duration = ? WHERE id = ?", 'sii', [$endTime, $durationMinutesVal, $breakRow['id']]);
        
        $totalBreaksVal = dbValue("SELECT SUM(duration) FROM attendance_breaks WHERE attendance_id = ?", 'i', [$breakRow['att_id']]) ?? 0;
        dbExecute("UPDATE attendance SET total_break_time = ? WHERE id = ?", 'ii', [$totalBreaksVal, $breakRow['att_id']]);
        
        logActivity("Bulk ended break for " . $breakRow['full_name']);
        $count++;
    }
    dbCommit();
    
    jsonSuccess("Successfully ended breaks for $count employee(s) at " . formatTime($endTime));
}

if (isset($_POST['employee_id']) && !empty($_POST['employee_id'])) {
    $targetEmpId = intval($_POST['employee_id']);
    if ($targetEmpId !== $employeeId) {
        requireRole('super_admin', 'admin', 'manager');
        
        $currentUserRole = intval($user['role_id']);
        if ($currentUserRole === 3) { // Manager
            $deptIds = getManagerDepartments($user['user_id']);
            $targetDept = dbValue("SELECT department_id FROM employees WHERE id = ?", 'i', [$targetEmpId]);
            if (!in_array($targetDept, $deptIds)) {
                jsonError("You do not have permission to manage this employee's breaks.");
            }
        }
        
        $employeeId = $targetEmpId;
        $isForce = true;
    }
}

$today = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
$att = dbFetch("SELECT * FROM attendance WHERE employee_id = ? AND date = ?", 'is', [$employeeId, $today]);

if (!$att) {
    jsonError("The employee must check in before managing breaks.");
}

if ($att['check_out']) {
    jsonError("The employee has already checked out for today.");
}

$targetEmp = dbFetch("SELECT full_name FROM employees WHERE id = ?", 'i', [$employeeId]);
$empName = $targetEmp ? $targetEmp['full_name'] : 'Employee';

if ($action === 'start') {
    $activeBreak = dbFetch("SELECT * FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NULL", 'i', [$att['id']]);
    if ($activeBreak) {
        jsonError("An active break is already running.");
    }
    
    $startTime = date('H:i:s');
    $breakId = dbInsert("INSERT INTO attendance_breaks (attendance_id, start_time) VALUES (?, ?)", 'is', [$att['id'], $startTime]);
    
    if ($breakId) {
        if ($isForce) {
            logActivity("Force started break for $empName");
        } else {
            logActivity("Started break");
        }
        jsonSuccess("Break started successfully.", ['start_time' => formatTime($startTime)]);
    } else {
        jsonError("Failed to start break.");
    }
} elseif ($action === 'end') {
    $activeBreak = dbFetch("SELECT * FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NULL", 'i', [$att['id']]);
    if (!$activeBreak) {
        jsonError("No active break found.");
    }
    
    $endTime = date('H:i:s');
    $startTime = $activeBreak['start_time'];
    
    $startTs = strtotime($startTime);
    $endTs = strtotime($endTime);
    if ($endTs < $startTs) $endTs += 86400;
    $durationMinutes = round(($endTs - $startTs) / 60);
    
    dbExecute("UPDATE attendance_breaks SET end_time = ?, duration = ? WHERE id = ?", 'sii', [$endTime, $durationMinutes, $activeBreak['id']]);
    
    $totalBreaks = dbValue("SELECT SUM(duration) FROM attendance_breaks WHERE attendance_id = ?", 'i', [$att['id']]) ?? 0;
    dbExecute("UPDATE attendance SET total_break_time = ? WHERE id = ?", 'ii', [$totalBreaks, $att['id']]);
    
    if ($isForce) {
        logActivity("Force ended break for $empName");
    } else {
        logActivity("Ended break");
    }
    
    jsonSuccess("Break ended successfully.", [
        'end_time' => formatTime($endTime),
        'duration' => $durationMinutes,
        'total_break_time' => $totalBreaks
    ]);
} else {
    jsonError("Invalid action.");
}
