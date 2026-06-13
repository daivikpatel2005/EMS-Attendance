<?php
// ============================================================
// Admin Attendance Correction Interface
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('super_admin', 'admin');

$pageTitle = 'Attendance Correction';
$activePage = 'attendance_mgmt';

$user = currentUser();
$selectedDate = $_GET['date'] ?? date('Y-m-d');

$records = dbQuery(
    "SELECT e.id as emp_id, e.employee_id as emp_code, e.full_name, e.designation, d.name as dept_name,
            a.id as att_id, a.check_in, a.check_out, a.total_break_time, a.working_hours, a.overtime,
            (SELECT COUNT(*) FROM attendance_breaks b WHERE b.attendance_id = a.id AND b.end_time IS NULL) as is_on_break,
            u.role_id
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN users u ON u.employee_table_id = e.id
     LEFT JOIN attendance a ON a.employee_id = e.id AND a.date = ?
     WHERE e.status = 'Active'
     ORDER BY e.full_name ASC",
    's', [$selectedDate]
);

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="toast-container"></div>

            <div class="card mb-4">
                <form method="GET" action="" class="row g-3 align-items-center">
                    <div class="col-auto">
                        <label for="date" class="form-label mb-0">Select Date</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" class="form-control" id="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()">
                    </div>
                </form>
            </div>

            <div class="card mb-4 border-primary">
                <div class="card-title text-primary d-flex align-items-center justify-content-between mb-3">
                    <span><i class="fas fa-tools me-2"></i> Bulk Attendance Simulator & Operations</span>
                    <span class="badge badge-primary font-weight-normal">Simulation Console</span>
                </div>
                <p class="text-muted small mb-3">
                    Use these bulk triggers to perform mass actions or test time-intervals. 
                    <strong>Simulation flow:</strong> Bulk Check-In (-3m) &rarr; Bulk Start Break (-2m) &rarr; Bulk End Break (-1m) &rarr; Bulk Check-Out (now). This generates exactly 1 min of break and 2 mins of work.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary btn-sm" onclick="runBulkAction('bulk_check_in')">
                        <i class="fas fa-sign-in-alt me-1"></i> Bulk Check-In All
                    </button>
                    <button class="btn btn-warning btn-sm text-white" onclick="runBulkBreakAction('bulk_start')">
                        <i class="fas fa-play me-1"></i> Bulk Start Break
                    </button>
                    <button class="btn btn-outline-warning btn-sm" onclick="runBulkBreakAction('bulk_end')">
                        <i class="fas fa-stop me-1"></i> Bulk End Break
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="runBulkAction('bulk_check_out')">
                        <i class="fas fa-sign-out-alt me-1"></i> Bulk Check-Out All
                    </button>
                </div>
            </div>

            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-edit text-primary me-2"></i> Attendance Log - <?= formatDate($selectedDate) ?></span>
                </div>
                
                <div class="table-responsive">
                    <table id="correctionTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Break duration</th>
                                <th>Work Hours</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $row): 
                                $canModify = true;
                                if (intval($user['role_id']) > 1) {
                                    if (intval($row['role_id']) <= intval($user['role_id']) && $row['emp_id'] != $user['employee_id']) {
                                        $canModify = false;
                                    }
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['emp_code']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($row['dept_name'] ?? 'N/A') ?></td>
                                    <td><?= formatTime($row['check_in']) ?></td>
                                    <td><?= formatTime($row['check_out']) ?></td>
                                    <td><?= $row['check_in'] ? ($row['total_break_time'] . ' mins') : '-' ?></td>
                                    <td><?= $row['check_in'] ? (number_format($row['working_hours'], 2) . ' hrs') : '-' ?></td>
                                    <td>
                                        <?php if (!$row['check_in']): ?>
                                            <span class="badge badge-danger">Absent</span>
                                        <?php elseif ($row['check_out']): ?>
                                            <span class="badge badge-secondary">Clocked Out</span>
                                        <?php elseif (isset($row['is_on_break']) && $row['is_on_break'] > 0): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge badge-warning">On Break</span>
                                                <?php if ($canModify): ?>
                                                    <button class="btn btn-outline-warning btn-xs" onclick="forceEndBreak(this, <?= $row['emp_id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>')" title="Force End Break" style="font-size: 10px; padding: 2px 5px;">
                                                        <i class="fas fa-stop"></i> End
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge badge-success">Active / Working</span>
                                                <?php if ($canModify): ?>
                                                    <button class="btn btn-outline-warning btn-xs" onclick="forceStartBreak(this, <?= $row['emp_id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>')" title="Force Start Break" style="font-size: 10px; padding: 2px 5px;">
                                                        <i class="fas fa-play"></i> Start
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($canModify): ?>
                                            <?php if ($row['att_id']): ?>
                                                <button class="btn btn-secondary btn-sm" onclick="openCorrectionModal(<?= $row['att_id'] ?>, 0, '<?= htmlspecialchars($row['full_name']) ?>', '<?= $row['check_in'] ?>', '<?= $row['check_out'] ?>')">
                                                    <i class="fas fa-edit me-1"></i> Correct
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-primary btn-sm" onclick="openCorrectionModal(0, <?= $row['emp_id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>', '', '')">
                                                    <i class="fas fa-plus me-1"></i> Add Record
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 12px;"><i class="fas fa-lock"></i> Restricted</span>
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

<!-- Modal -->
<div class="modal fade" id="correctionModal" tabindex="-1" aria-labelledby="correctionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="correctionForm" onsubmit="submitCorrection(event)">
                <input type="hidden" name="action" value="correct">
                <input type="hidden" id="corrAttId" name="attendance_id" value="">
                <input type="hidden" id="corrEmpId" name="employee_id" value="">
                <input type="hidden" id="corrDate" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="correctionModalLabel">Correct Attendance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-muted">Employee</label>
                        <input type="text" class="form-control" id="corrEmpName" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">Date</label>
                        <input type="text" class="form-control" value="<?= formatDate($selectedDate) ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="corrCheckIn" class="form-label">Check-in Time *</label>
                        <input type="time" step="1" class="form-control" id="corrCheckIn" name="check_in" required>
                    </div>

                    <div class="mb-3">
                        <label for="corrCheckOut" class="form-label">Check-out Time</label>
                        <input type="time" step="1" class="form-control" id="corrCheckOut" name="check_out">
                        <small class="text-muted">Leave blank if the employee is still clocked in.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="corrReason" class="form-label">Correction Note / Reason *</label>
                        <input type="text" class="form-control" id="corrReason" name="reason" placeholder="e.g. Forgot to punch in" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Correction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>

<script>
    let corrModal;
    
    $(document).ready(function() {
        $('#correctionTable').DataTable({
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search employee status..."
            }
        });
        
        corrModal = new bootstrap.Modal(document.getElementById('correctionModal'));
    });

    function openCorrectionModal(attId, empId, name, checkIn, checkOut) {
        document.getElementById('correctionForm').reset();
        document.getElementById('corrAttId').value = attId;
        document.getElementById('corrEmpId').value = empId;
        document.getElementById('corrEmpName').value = name;
        
        if (attId > 0) {
            document.getElementById('correctionModalLabel').textContent = 'Correct Attendance - ' + name;
            document.getElementById('corrCheckIn').value = checkIn;
            document.getElementById('corrCheckOut').value = checkOut || '';
        } else {
            document.getElementById('correctionModalLabel').textContent = 'Add Attendance Record - ' + name;
            document.getElementById('corrCheckIn').value = '';
            document.getElementById('corrCheckOut').value = '';
        }
        
        corrModal.show();
    }

    async function submitCorrection(event) {
        event.preventDefault();
        const form = document.getElementById('correctionForm');
        const formData = new FormData(form);
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/attendance.php', formData);
        if (response.success) {
            showToast(response.message);
            corrModal.hide();
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(response.message, 'error');
        }
    }

    function disableBulkButtons() {
        document.querySelectorAll('.card button[onclick^="runBulk"]').forEach(btn => {
            btn.disabled = true;
        });
    }

    function enableBulkButtons() {
        document.querySelectorAll('.card button[onclick^="runBulk"]').forEach(btn => {
            btn.disabled = false;
        });
    }

    async function forceEndBreak(btn, empId, name) {
        if (!confirm("Are you sure you want to force end the break for '" + name + "'?")) return;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/breaks.php', {
            action: 'end',
            employee_id: empId,
            date: '<?= $selectedDate ?>'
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
            employee_id: empId,
            date: '<?= $selectedDate ?>'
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

    async function runBulkAction(action) {
        if (!confirm("Are you sure you want to trigger this bulk action?")) return;
        disableBulkButtons();
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/attendance.php', {
            action: action,
            date: '<?= $selectedDate ?>'
        });
        if (response.success) {
            showToast(response.message);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            enableBulkButtons();
            showToast(response.message, 'error');
        }
    }

    async function runBulkBreakAction(action) {
        if (!confirm("Are you sure you want to trigger this bulk break action?")) return;
        disableBulkButtons();
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/breaks.php', {
            action: action,
            date: '<?= $selectedDate ?>'
        });
        if (response.success) {
            showToast(response.message);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            enableBulkButtons();
            showToast(response.message, 'error');
        }
    }
</script>
