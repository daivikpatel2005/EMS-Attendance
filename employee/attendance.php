<?php
// ============================================================
// Employee Attendance History
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('employee');

$pageTitle = 'My Attendance History';
$activePage = 'my_attendance';

$user = currentUser();
$employeeId = $user['employee_id'];

$selectedMonth = $_GET['month'] ?? date('Y-m');

$sql = "SELECT * FROM attendance 
        WHERE employee_id = ? AND DATE_FORMAT(date, '%Y-%m') = ? 
        ORDER BY date DESC";
$records = dbQuery($sql, 'is', [$employeeId, $selectedMonth]);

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
                        <label for="month" class="form-label mb-0">Select Month</label>
                    </div>
                    <div class="col-auto">
                        <input type="month" class="form-control" id="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>" onchange="this.form.submit()">
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-table text-primary me-2"></i> Attendance Log</span>
                </div>
                <div class="table-responsive">
                    <table id="myAttendanceTable" class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Break Duration</th>
                                <th>Working Hours</th>
                                <th>Overtime</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $row): ?>
                                <tr>
                                    <td><?= formatDate($row['date']) ?></td>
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
                                    <td>
                                        <?php if ($row['check_out']): ?>
                                            <span class="badge badge-success">Completed</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Active Session</span>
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
        $('#myAttendanceTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            }
        });
    });
</script>
