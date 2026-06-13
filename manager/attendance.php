<?php
// ============================================================
// Manager Team Attendance History
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('manager');

$pageTitle = 'Team Attendance History';
$activePage = 'team_attendance';

$user = currentUser();
$deptIds = getManagerDepartments($user['user_id']);
$deptList = implode(',', $deptIds) ?: '0';

$selectedMonth = $_GET['month'] ?? date('Y-m');

$sql = "SELECT a.*, e.employee_id as emp_code, e.full_name, e.designation, d.name as dept_name
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.department_id IN ($deptList) AND DATE_FORMAT(a.date, '%Y-%m') = ?
        ORDER BY a.date DESC, e.full_name ASC";
$records = dbQuery($sql, 's', [$selectedMonth]);

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="card mb-4">
                <form method="GET" action="" class="row g-3 align-items-center">
                    <div class="col-auto">
                        <label for="month" class="form-label mb-0">Filter Month</label>
                    </div>
                    <div class="col-auto">
                        <input type="month" class="form-control" id="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>" onchange="this.form.submit()">
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-history text-primary me-2"></i> Team Attendance Log</span>
                </div>
                
                <div class="table-responsive">
                    <table id="teamAttendanceTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Break Time</th>
                                <th>Work Hours</th>
                                <th>Overtime</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $row): ?>
                                <tr>
                                    <td><?= formatDate($row['date']) ?></td>
                                    <td>
                                        <div style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['emp_code']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($row['dept_name']) ?></td>
                                    <td><?= formatTime($row['check_in']) ?></td>
                                    <td><?= formatTime($row['check_out']) ?></td>
                                    <td><?= $row['total_break_time'] ?> mins</td>
                                    <td><strong><?= number_format($row['working_hours'], 2) ?> hrs</strong></td>
                                    <td>
                                        <?php if ($row['overtime'] > 0): ?>
                                            <span class="badge badge-success">+<?= number_format($row['overtime'], 2) ?> hrs</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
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
    $(document).ready(function() {
        $('#teamAttendanceTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search logs..."
            }
        });
    });
</script>
