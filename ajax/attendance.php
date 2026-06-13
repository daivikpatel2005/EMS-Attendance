<?php
// ============================================================
// AJAX Attendance Handler
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/csrf.php';

requireAuth();
requireCsrf();

$user = currentUser();
if (!$user) {
    jsonError("Unauthorized.");
}

$action = $_POST['action'] ?? '';

if ($action === 'check_in') {
    $employeeId = $user['employee_id'];
    $today = date('Y-m-d');
    
    $existing = dbFetch("SELECT * FROM attendance WHERE employee_id = ? AND date = ?", 'is', [$employeeId, $today]);
    if ($existing) {
        jsonError("You have already checked in for today.");
    }
    
    $time = date('H:i:s');
    $attId = dbInsert("INSERT INTO attendance (employee_id, date, check_in) VALUES (?, ?, ?)", 'iss', [$employeeId, $today, $time]);
    
    if ($attId) {
        logActivity("Checked in");
        jsonSuccess("Checked in successfully at " . formatTime($time), ['check_in' => formatTime($time)]);
    } else {
        jsonError("Failed to check in.");
    }
} elseif ($action === 'check_out') {
    $employeeId = $user['employee_id'];
    $today = date('Y-m-d');
    
    $att = dbFetch("SELECT * FROM attendance WHERE employee_id = ? AND date = ?", 'is', [$employeeId, $today]);
    if (!$att) {
        jsonError("You have not checked in today.");
    }
    if ($att['check_out']) {
        jsonError("You have already checked out today.");
    }
    
    $activeBreak = dbFetch("SELECT * FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NULL", 'i', [$att['id']]);
    if ($activeBreak) {
        jsonError("Please end your active break before checking out.");
    }
    
    $checkOutTime = date('H:i:s');
    $checkInTime = $att['check_in'];
    
    $workingHours = calculateHours($checkInTime, $checkOutTime);
    $breakMinutes = $att['total_break_time'] ?? 0;
    $breakHours = round($breakMinutes / 60, 2);
    $netWorkingHours = max(0, $workingHours - $breakHours);
    $overtime = calculateOvertime($netWorkingHours);
    
    $success = dbExecute("UPDATE attendance SET check_out = ?, working_hours = ?, overtime = ? WHERE id = ?", 'sddi', [$checkOutTime, $netWorkingHours, $overtime, $att['id']]);
    
    if ($success) {
        logActivity("Checked out");
        jsonSuccess("Checked out successfully at " . formatTime($checkOutTime), [
            'check_out' => formatTime($checkOutTime),
            'working_hours' => $netWorkingHours,
            'overtime' => $overtime
        ]);
    } else {
        jsonError("Failed to check out.");
    }
} elseif ($action === 'correct') {
    requireRole('super_admin', 'admin', 'manager');
    
    $attId = intval($_POST['attendance_id'] ?? 0);
    $employeeId = intval($_POST['employee_id'] ?? 0);
    $date = trim($_POST['date'] ?? '');
    $newCheckIn = trim($_POST['check_in'] ?? '');
    $newCheckOut = trim($_POST['check_out'] ?? '');
    
    if (empty($newCheckIn)) {
        jsonError("Check-in time is required.");
    }
    
    $currentUserRole = intval($user['role_id']);
    
    if ($attId === 0) {
        if (empty($employeeId) || empty($date)) {
            jsonError("Employee ID and Date are required for new records.");
        }
        
        $emp = dbFetch("SELECT e.id, e.full_name, u.role_id as emp_role_id 
                        FROM employees e 
                        LEFT JOIN users u ON u.employee_table_id = e.id 
                        WHERE e.id = ?", 'i', [$employeeId]);
        if (!$emp) {
            jsonError("Employee not found.");
        }
        
        $targetUserRole = $emp['emp_role_id'] ? intval($emp['emp_role_id']) : 4;
        if ($currentUserRole > 1) {
            if ($targetUserRole <= $currentUserRole && $employeeId != $user['employee_id']) {
                jsonError("You do not have permission to create attendance for this user.");
            }
        }
        
        $existing = dbFetch("SELECT id FROM attendance WHERE employee_id = ? AND date = ?", 'is', [$employeeId, $date]);
        if ($existing) {
            jsonError("Attendance record already exists for this date.");
        }
        
        $formattedIn = date('H:i:s', strtotime($newCheckIn));
        $formattedOut = !empty($newCheckOut) ? date('H:i:s', strtotime($newCheckOut)) : null;
        
        $workingHours = 0.00;
        $overtime = 0.00;
        
        if ($formattedOut) {
            $workingHours = calculateHours($formattedIn, $formattedOut);
            $overtime = calculateOvertime($workingHours);
        }
        
        $insertedId = dbInsert(
            "INSERT INTO attendance (employee_id, date, check_in, check_out, working_hours, overtime) VALUES (?, ?, ?, ?, ?, ?)",
            'isssdd', [$employeeId, $date, $formattedIn, $formattedOut, $workingHours, $overtime]
        );
        
        if ($insertedId) {
            logActivity("Created attendance record for " . $emp['full_name'] . " on $date");
            jsonSuccess("Attendance record created successfully.");
        } else {
            jsonError("Failed to create attendance record.");
        }
    } else {
        $att = dbFetch("SELECT a.*, e.full_name, u.role_id as emp_role_id 
                        FROM attendance a
                        JOIN employees e ON a.employee_id = e.id
                        LEFT JOIN users u ON u.employee_table_id = e.id
                        WHERE a.id = ?", 'i', [$attId]);
        if (!$att) {
            jsonError("Attendance record not found.");
        }
        
        $targetUserRole = $att['emp_role_id'] ? intval($att['emp_role_id']) : 4;
        if ($currentUserRole > 1) {
            if ($targetUserRole <= $currentUserRole && $att['employee_id'] != $user['employee_id']) {
                jsonError("You do not have permission to modify this user's attendance.");
            }
        }
        
        $formattedIn = date('H:i:s', strtotime($newCheckIn));
        $formattedOut = !empty($newCheckOut) ? date('H:i:s', strtotime($newCheckOut)) : null;
        
        $workingHours = 0.00;
        $overtime = 0.00;
        
        if ($formattedOut) {
            $workingHours = calculateHours($formattedIn, $formattedOut);
            $breakMinutes = $att['total_break_time'] ?? 0;
            $breakHours = round($breakMinutes / 60, 2);
            $netWorkingHours = max(0, $workingHours - $breakHours);
            $overtime = calculateOvertime($netWorkingHours);
            $workingHours = $netWorkingHours;
        }
        
        $success = dbExecute(
            "UPDATE attendance SET check_in = ?, check_out = ?, working_hours = ?, overtime = ? WHERE id = ?",
            'ssddi', [$formattedIn, $formattedOut, $workingHours, $overtime, $attId]
        );
        
        if ($success) {
            logActivity("Corrected attendance for " . $att['full_name'] . " on " . $att['date']);
            jsonSuccess("Attendance corrected successfully.");
        } else {
            jsonError("Failed to correct attendance.");
        }
    }
} elseif ($action === 'bulk_check_in') {
    requireRole('super_admin', 'admin');
    $today = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
    $employees = dbQuery("SELECT id, full_name FROM employees WHERE status = 'Active' AND id NOT IN (SELECT employee_id FROM attendance WHERE date = ?)", 's', [$today]);
    
    if (empty($employees)) {
        jsonError("All active employees are already checked in today.");
    }
    
    $checkInTime = date('H:i:s', strtotime('-3 minutes'));
    $count = 0;
    
    dbBeginTransaction();
    foreach ($employees as $emp) {
        $attId = dbInsert("INSERT INTO attendance (employee_id, date, check_in) VALUES (?, ?, ?)", 'iss', [$emp['id'], $today, $checkInTime]);
        if ($attId) {
            logActivity("Bulk checked in " . $emp['full_name']);
            $count++;
        }
    }
    dbCommit();
    
    jsonSuccess("Successfully checked in $count employee(s) at " . formatTime($checkInTime));
} elseif ($action === 'bulk_check_out') {
    requireRole('super_admin', 'admin');
    $today = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
    $records = dbQuery("SELECT a.*, e.full_name FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.date = ? AND a.check_out IS NULL", 's', [$today]);
    
    if (empty($records)) {
        jsonError("No employees are currently checked in without check-out today.");
    }
    
    $checkOutTime = date('H:i:s');
    $count = 0;
    
    dbBeginTransaction();
    foreach ($records as $att) {
        // Check if employee has active break
        $activeBreak = dbFetch("SELECT * FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NULL", 'i', [$att['id']]);
        if ($activeBreak) {
            // End active break first at checkOutTime - 1 minute
            $breakEnd = date('H:i:s', strtotime('-1 minute'));
            $breakStart = $activeBreak['start_time'];
            $startTs = strtotime($breakStart);
            $endTs = strtotime($breakEnd);
            if ($endTs < $startTs) $endTs += 86400;
            $durationMinutes = round(($endTs - $startTs) / 60);
            
            dbExecute("UPDATE attendance_breaks SET end_time = ?, duration = ? WHERE id = ?", 'sii', [$breakEnd, $durationMinutes, $activeBreak['id']]);
            
            $totalBreaks = dbValue("SELECT SUM(duration) FROM attendance_breaks WHERE attendance_id = ?", 'i', [$att['id']]) ?? 0;
            dbExecute("UPDATE attendance SET total_break_time = ? WHERE id = ?", 'ii', [$totalBreaks, $att['id']]);
            $att['total_break_time'] = $totalBreaks;
        }
        
        $workingHours = calculateHours($att['check_in'], $checkOutTime);
        $breakMinutes = $att['total_break_time'] ?? 0;
        $breakHours = round($breakMinutes / 60, 2);
        $netWorkingHours = max(0, $workingHours - $breakHours);
        $overtime = calculateOvertime($netWorkingHours);
        
        $success = dbExecute("UPDATE attendance SET check_out = ?, working_hours = ?, overtime = ? WHERE id = ?", 'sddi', [$checkOutTime, $netWorkingHours, $overtime, $att['id']]);
        if ($success) {
            logActivity("Bulk checked out " . $att['full_name']);
            $count++;
        }
    }
    dbCommit();
    
    jsonSuccess("Successfully checked out $count employee(s) at " . formatTime($checkOutTime));
} else {
    jsonError("Invalid action.");
}
