<?php
// ============================================================
// Manager Monthly Attendance Muster Roll & CSV Export
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('manager');

$user = currentUser();
$deptIds = getManagerDepartments($user['user_id']);
$deptList = implode(',', $deptIds) ?: '0';

$selectedMonth = isset($_GET['month']) && !empty($_GET['month']) ? $_GET['month'] : date('Y-m');
$deptId = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? intval($_GET['department_id']) : null;

// Ensure selected department filter is within manager's managed departments
if ($deptId && !in_array($deptId, $deptIds)) {
    $deptId = null;
}

$year = intval(substr($selectedMonth, 0, 4));
$month = intval(substr($selectedMonth, 5, 2));
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

$startDate = $selectedMonth . '-01';
$endDate = $selectedMonth . '-' . sprintf('%02d', $daysInMonth);

// 1. Fetch departments managed by this manager for the dropdown
$departments = dbQuery("SELECT id, name FROM departments WHERE id IN ($deptList) ORDER BY name ASC");

// 2. Fetch employees under manager's departments
$sqlEmp = "SELECT e.id, e.employee_id as emp_code, e.full_name, d.name as dept_name
           FROM employees e
           LEFT JOIN departments d ON e.department_id = d.id
           WHERE e.status = 'Active' AND e.department_id IN ($deptList)";
$paramsEmp = [];
$typesEmp = '';
if ($deptId) {
    $sqlEmp .= " AND e.department_id = ?";
    $paramsEmp[] = $deptId;
    $typesEmp .= 'i';
}
$sqlEmp .= " ORDER BY e.full_name ASC";
$employees = dbQuery($sqlEmp, $typesEmp, $paramsEmp);

// 3. Fetch attendance records under manager's departments
$sqlAtt = "SELECT a.employee_id, a.date, a.check_in, a.check_out, a.working_hours, a.total_break_time,
                  (SELECT COUNT(*) FROM attendance_breaks WHERE attendance_id = a.id AND end_time IS NULL) as is_on_break
           FROM attendance a
           JOIN employees e ON a.employee_id = e.id
           WHERE e.department_id IN ($deptList) AND a.date BETWEEN ? AND ?";
$paramsAtt = [$startDate, $endDate];
$typesAtt = 'ss';
if ($deptId) {
    $sqlAtt .= " AND e.department_id = ?";
    $paramsAtt[] = $deptId;
    $typesAtt .= 'i';
}
$attRecords = dbQuery($sqlAtt, $typesAtt, $paramsAtt);

// Map attendance records
$attendanceMap = [];
foreach ($attRecords as $row) {
    $empId = $row['employee_id'];
    $day = intval(substr($row['date'], 8, 2));
    $attendanceMap[$empId][$day] = $row;
}

// ============================================================
// CSV Export Logic
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "Team_Muster_Roll_" . $selectedMonth;
    if ($deptId) {
        $deptNameStr = dbValue("SELECT name FROM departments WHERE id = ?", 'i', [$deptId]) ?? 'Dept';
        $filename .= "_" . str_replace(' ', '_', $deptNameStr);
    }
    $filename .= ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header Row
    $csvHeader = ['Employee Code', 'Employee Name', 'Department'];
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $csvHeader[] = strval($d);
    }
    $csvHeader[] = 'Present Days';
    $csvHeader[] = 'Total Work Hours (hrs)';
    fputcsv($output, $csvHeader);
    
    // Data Rows
    foreach ($employees as $emp) {
        $row = [$emp['emp_code'], $emp['full_name'], $emp['dept_name'] ?? 'N/A'];
        $presentCount = 0;
        $workHoursSum = 0.0;
        
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $status = '-';
            if (isset($attendanceMap[$emp['id']][$d])) {
                $att = $attendanceMap[$emp['id']][$d];
                if ($att['is_on_break'] > 0) {
                    $status = 'B';
                } elseif (empty($att['check_out'])) {
                    $status = 'W';
                } else {
                    $status = 'P';
                }
                $presentCount++;
                $workHoursSum += floatval($att['working_hours']);
            }
            $row[] = $status;
        }
        $row[] = strval($presentCount);
        $row[] = number_format($workHoursSum, 2);
        
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

$pageTitle = 'Team Muster Roll';
$activePage = 'muster_roll_mgr';
include BASE_PATH . '/templates/header.php';
?>
<style>
    .muster-table th {
        font-size: 11px;
        text-align: center;
        vertical-align: middle;
        padding: 6px 4px !important;
        min-width: 32px;
    }
    .muster-table td {
        font-size: 12px;
        text-align: center;
        vertical-align: middle;
        padding: 5px 3px !important;
    }
    .muster-table th.emp-col, .muster-table td.emp-col {
        text-align: left;
        min-width: 160px;
        position: sticky;
        left: 0;
        background: var(--card-bg);
        z-index: 2;
        border-right: 2px solid var(--border-color);
    }
    .muster-table th.summary-col, .muster-table td.summary-col {
        min-width: 80px;
        border-left: 2px solid var(--border-color);
    }
    .weekend-col {
        background-color: rgba(0, 0, 0, 0.03) !important;
    }
    [data-theme="dark"] .weekend-col {
        background-color: rgba(255, 255, 255, 0.04) !important;
    }
    .status-dot {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 10px;
    }
    .status-dot.status-p {
        background-color: rgba(40, 167, 69, 0.15);
        color: #28a745;
    }
    .status-dot.status-w {
        background-color: rgba(0, 123, 255, 0.15);
        color: #007bff;
    }
    .status-dot.status-b {
        background-color: rgba(255, 193, 7, 0.15);
        color: #ffc107;
    }
    .status-dot.status-a {
        color: var(--text-muted);
        font-weight: normal;
    }
</style>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="card mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-12 col-md-3">
                        <label for="month" class="form-label">Month</label>
                        <input type="month" class="form-control" id="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>">
                    </div>
                    <?php if (count($departments) > 1): ?>
                        <div class="col-12 col-md-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Managed Departments</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $deptId === intval($d['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-2"></i> Filter</button>
                    </div>
                    <div class="col-auto">
                        <a href="?month=<?= $selectedMonth ?>&department_id=<?= $deptId ?>&export=csv" class="btn btn-success">
                            <i class="fas fa-file-csv me-2"></i> Export CSV
                        </a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title d-flex justify-content-between align-items-center mb-3">
                    <span>
                        <i class="fas fa-th text-primary me-2"></i> Team Muster Roll - <?= date('F Y', strtotime($startDate)) ?>
                    </span>
                    <span class="badge badge-info" style="font-size: 12px;">
                        Team Members: <?= count($employees) ?>
                    </span>
                </div>

                <div class="mb-3 d-flex gap-4 flex-wrap" style="font-size: 12px; color: var(--text-muted);">
                    <div class="d-flex align-items-center gap-1">
                        <span class="status-dot status-p">P</span> Present / Clocked Out
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <span class="status-dot status-w">W</span> Working / Checked In
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <span class="status-dot status-b">B</span> On Break
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <span class="status-dot status-a">-</span> Absent
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 600px; overflow-x: auto; overflow-y: auto;">
                    <table class="table table-bordered align-middle muster-table">
                        <thead class="table-light">
                            <tr>
                                <th class="emp-col">Employee Name</th>
                                <?php 
                                for ($d = 1; $d <= $daysInMonth; $d++) {
                                    $dateStr = $selectedMonth . '-' . sprintf('%02d', $d);
                                    $dayOfWeek = date('N', strtotime($dateStr));
                                    $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 7);
                                    $weekendClass = $isWeekend ? 'weekend-col' : '';
                                    $dayName = date('D', strtotime($dateStr));
                                    echo "<th class='{$weekendClass}'>{$d}<br><small class='text-muted'>{$dayName[0]}</small></th>";
                                }
                                ?>
                                <th class="summary-col">Present</th>
                                <th class="summary-col">Work Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($employees)): ?>
                                <tr>
                                    <td colspan="<?= $daysInMonth + 3 ?>" class="text-center text-muted py-4">
                                        No team members found matching the filters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td class="emp-col">
                                            <div style="font-weight: 600;"><?= htmlspecialchars($emp['full_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($emp['emp_code']) ?> | <?= htmlspecialchars($emp['dept_name'] ?? 'N/A') ?></small>
                                        </td>
                                        <?php 
                                        $presentCount = 0;
                                        $workHoursSum = 0.0;
                                        for ($d = 1; $d <= $daysInMonth; $d++) {
                                            $dateStr = $selectedMonth . '-' . sprintf('%02d', $d);
                                            $dayOfWeek = date('N', strtotime($dateStr));
                                            $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 7);
                                            $weekendClass = $isWeekend ? 'weekend-col' : '';
                                            
                                            if (isset($attendanceMap[$emp['id']][$d])) {
                                                $att = $attendanceMap[$emp['id']][$d];
                                                $presentCount++;
                                                $workHoursSum += floatval($att['working_hours']);
                                                
                                                $in = formatTime($att['check_in']);
                                                $out = !empty($att['check_out']) ? formatTime($att['check_out']) : 'N/A';
                                                $brk = $att['total_break_time'] ?? 0;
                                                $hrs = number_format($att['working_hours'], 2);
                                                $tooltip = "Check-In: {$in}\nCheck-Out: {$out}\nBreaks: {$brk} mins\nNet Hours: {$hrs} hrs";
                                                
                                                if ($att['is_on_break'] > 0) {
                                                    echo "<td class='{$weekendClass}' title='" . htmlspecialchars($tooltip) . "'><span class='status-dot status-b'>B</span></td>";
                                                } elseif (empty($att['check_out'])) {
                                                    echo "<td class='{$weekendClass}' title='" . htmlspecialchars($tooltip) . "'><span class='status-dot status-w'>W</span></td>";
                                                } else {
                                                    echo "<td class='{$weekendClass}' title='" . htmlspecialchars($tooltip) . "'><span class='status-dot status-p'>P</span></td>";
                                                }
                                            } else {
                                                echo "<td class='{$weekendClass}'><span class='status-dot status-a'>-</span></td>";
                                            }
                                        }
                                        ?>
                                        <td class="summary-col"><strong><?= $presentCount ?></strong> / <?= $daysInMonth ?></td>
                                        <td class="summary-col"><strong><?= number_format($workHoursSum, 2) ?> hrs</strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
    </div>
</div>
<?php include BASE_PATH . '/templates/footer.php'; ?>
