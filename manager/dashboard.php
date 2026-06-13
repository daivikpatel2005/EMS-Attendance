<?php
// ============================================================
// Manager Dashboard Portal
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('manager');

$pageTitle = 'Manager Dashboard';
$activePage = 'dashboard';

$user = currentUser();
$deptIds = getManagerDepartments($user['user_id']);
$deptList = implode(',', $deptIds) ?: '0';

// Team Statistics
$totalTeam = (int)dbValue("SELECT COUNT(*) FROM employees WHERE department_id IN ($deptList) AND status = 'Active'");
$presentToday = (int)dbValue(
    "SELECT COUNT(DISTINCT a.employee_id) 
     FROM attendance a
     JOIN employees e ON a.employee_id = e.id
     WHERE e.department_id IN ($deptList) AND a.date = CURRENT_DATE()"
);
$onBreakToday = (int)dbValue(
    "SELECT COUNT(DISTINCT a.employee_id) 
     FROM attendance a
     JOIN employees e ON a.employee_id = e.id
     JOIN attendance_breaks b ON b.attendance_id = a.id
     WHERE e.department_id IN ($deptList) AND a.date = CURRENT_DATE() AND b.end_time IS NULL"
);
$absentToday = max(0, $totalTeam - $presentToday);

// Department names list
$deptNamesArr = dbQuery("SELECT name FROM departments WHERE id IN ($deptList)");
$deptNames = [];
foreach ($deptNamesArr as $dn) {
    $deptNames[] = $dn['name'];
}
$managedDeptsText = implode(', ', $deptNames);

// Team status today
$teamStatus = dbQuery(
    "SELECT e.id as emp_id, e.employee_id as emp_code, e.full_name, e.designation, d.name as dept_name,
            a.check_in, a.check_out, a.total_break_time,
            (SELECT COUNT(*) FROM attendance_breaks b WHERE b.attendance_id = a.id AND b.end_time IS NULL) as is_on_break
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN attendance a ON a.employee_id = e.id AND a.date = CURRENT_DATE()
     WHERE e.department_id IN ($deptList) AND e.status = 'Active'
     ORDER BY e.full_name ASC"
);

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card d-flex flex-column justify-content-center py-4" style="background: linear-gradient(135deg, var(--surface) 0%, var(--primary-light) 100%);">
                        <h2 class="mb-2">Manager Control Panel</h2>
                        <p class="text-muted mb-0">Managing Department(s): <strong><?= htmlspecialchars($managedDeptsText) ?></strong></p>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Total Team Size</span>
                            <span class="stat-value"><?= $totalTeam ?></span>
                        </div>
                        <div class="stat-icon bg-primary text-white">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Present Today</span>
                            <span class="stat-value text-success"><?= $presentToday ?></span>
                        </div>
                        <div class="stat-icon bg-success text-white">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">On Break</span>
                            <span class="stat-value text-warning"><?= $onBreakToday ?></span>
                        </div>
                        <div class="stat-icon bg-warning text-white">
                            <i class="fas fa-coffee"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Absent</span>
                            <span class="stat-value text-danger"><?= $absentToday ?></span>
                        </div>
                        <div class="stat-icon bg-danger text-white">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-eye text-primary me-2"></i> Today's Team Activity Status</span>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th>Clock In</th>
                                <th>Clock Out</th>
                                <th>Break Duration</th>
                                <th>Current Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teamStatus as $row): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-avatar" style="width:30px; height:30px; font-size:12px;">
                                                <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600; font-size:14px;"><?= htmlspecialchars($row['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['emp_code']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['dept_name']) ?></td>
                                    <td><?= htmlspecialchars($row['designation'] ?? 'N/A') ?></td>
                                    <td><?= formatTime($row['check_in']) ?></td>
                                    <td><?= formatTime($row['check_out']) ?></td>
                                    <td><?= $row['check_in'] ? ($row['total_break_time'] . ' mins') : '-' ?></td>
                                    <td>
                                        <?php if (!$row['check_in']): ?>
                                            <span class="badge badge-danger">Absent</span>
                                        <?php elseif ($row['check_out']): ?>
                                            <span class="badge badge-secondary">Clocked Out</span>
                                        <?php elseif ($row['is_on_break'] > 0): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge badge-warning">On Break</span>
                                                <button class="btn btn-outline-warning btn-xs" onclick="forceEndBreak(this, <?= $row['emp_id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>')" title="Force End Break" style="font-size: 10px; padding: 2px 5px;">
                                                    <i class="fas fa-stop"></i> End
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge badge-success">Active / Working</span>
                                                <button class="btn btn-outline-warning btn-xs" onclick="forceStartBreak(this, <?= $row['emp_id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>')" title="Force Start Break" style="font-size: 10px; padding: 2px 5px;">
                                                    <i class="fas fa-play"></i> Start
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
<?php include BASE_PATH . '/templates/footer.php'; ?>
<script>
async function forceEndBreak(btn, empId, name) {
    if (!confirm("Are you sure you want to force end the break for '" + name + "'?")) return;
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    const response = await ajaxRequest('<?= BASE_URL ?>/ajax/breaks.php', {
        action: 'end',
        employee_id: empId
    });
    if (response.success) {
        showToast(response.message);
        setTimeout(() => window.location.reload(), 1000);
    } else {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        showToast(response.message, 'error');
    }
}

async function forceStartBreak(btn, empId, name) {
    if (!confirm("Are you sure you want to force start a break for '" + name + "'?")) return;
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    const response = await ajaxRequest('<?= BASE_URL ?>/ajax/breaks.php', {
        action: 'start',
        employee_id: empId
    });
    if (response.success) {
        showToast(response.message);
        setTimeout(() => window.location.reload(), 1000);
    } else {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        showToast(response.message, 'error');
    }
}
</script>
