<?php
// ============================================================
// Employee Dashboard Portal
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('employee');

$pageTitle = 'Employee Dashboard';
$activePage = 'dashboard';

$user = currentUser();
$employeeId = $user['employee_id'];

$today = date('Y-m-d');
$todayAtt = dbFetch("SELECT * FROM attendance WHERE employee_id = ? AND date = ?", 'is', [$employeeId, $today]);

$activeBreak = null;
if ($todayAtt) {
    $activeBreak = dbFetch("SELECT * FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NULL", 'i', [$todayAtt['id']]);
}

$completedBreakSeconds = 0;
if ($todayAtt) {
    $breaks = dbQuery("SELECT start_time, end_time FROM attendance_breaks WHERE attendance_id = ? AND end_time IS NOT NULL", 'i', [$todayAtt['id']]);
    foreach ($breaks as $b) {
        $completedBreakSeconds += (strtotime($b['end_time']) - strtotime($b['start_time']));
    }
}

$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$monthlyStats = dbFetch(
    "SELECT COUNT(*) as days_worked, SUM(working_hours) as total_hours, SUM(overtime) as total_ot, SUM(total_break_time) as total_break_mins
     FROM attendance 
     WHERE employee_id = ? AND date BETWEEN ? AND ?",
    'iss', [$employeeId, $monthStart, $monthEnd]
);

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            <div class="toast-container"></div>
            
            <div class="row g-4 mb-4">
                <div class="col-12 col-lg-8">
                    <div class="card h-100 d-flex flex-column justify-content-center" style="background: linear-gradient(135deg, var(--surface) 0%, var(--primary-light) 100%);">
                        <h2 class="mb-2">Welcome Back, <?= htmlspecialchars($user['full_name']) ?>!</h2>
                        <p class="text-muted mb-0">Department: <strong><?= htmlspecialchars($user['department_name'] ?? 'N/A') ?></strong> | Designation: <strong><?= htmlspecialchars($user['designation'] ?? 'N/A') ?></strong></p>
                    </div>
                </div>
                
                <div class="col-12 col-lg-4">
                    <div class="card h-100 text-center d-flex flex-column align-items-center justify-content-center">
                        <div style="font-size: 14px; font-weight: 500; color: var(--text-muted); margin-bottom: 8px;">TODAY'S DATE</div>
                        <div style="font-size: 20px; font-weight: 700; color: var(--primary);"><?= date('l, M d, Y') ?></div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-user-clock text-primary me-2"></i> Attendance Console</span>
                            <span class="badge <?= $todayAtt ? ($todayAtt['check_out'] ? 'badge-danger' : ($activeBreak ? 'badge-warning' : 'badge-success')) : 'badge-secondary' ?>">
                                <?= $todayAtt ? ($todayAtt['check_out'] ? 'Checked Out' : ($activeBreak ? 'On Break' : 'Checked In')) : 'Not Clocked In' ?>
                            </span>
                        </div>
                        
                        <div class="d-flex flex-column align-items-center my-3">
                            <div style="font-size: 13px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Today's Working Time</div>
                            <div id="workingTimer" style="font-size: 42px; font-weight: 700; font-family: monospace; margin: 10px 0; color: var(--text);">00:00:00</div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-6">
                                <?php if (!$todayAtt): ?>
                                    <button id="btnCheckIn" class="btn btn-success w-100 py-3" onclick="handleCheckIn()">
                                        <i class="fas fa-sign-in-alt me-2"></i> Check In
                                    </button>
                                <?php else: ?>
                                    <button id="btnCheckIn" class="btn btn-secondary w-100 py-3" disabled>
                                        <i class="fas fa-sign-in-alt me-2"></i> Checked In
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-6">
                                <?php if ($todayAtt && !$todayAtt['check_out']): ?>
                                    <button id="btnCheckOut" class="btn btn-danger w-100 py-3" onclick="handleCheckOut()">
                                        <i class="fas fa-sign-out-alt me-2"></i> Check Out
                                    </button>
                                <?php else: ?>
                                    <button id="btnCheckOut" class="btn btn-secondary w-100 py-3" disabled>
                                        <i class="fas fa-sign-out-alt me-2"></i> Check Out
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-12">
                                <?php if ($todayAtt && !$todayAtt['check_out']): ?>
                                    <?php if ($activeBreak): ?>
                                        <button id="btnBreak" class="btn btn-primary w-100 py-3" onclick="handleBreak('end')">
                                            <i class="fas fa-mug-hot me-2"></i> End Break
                                        </button>
                                    <?php else: ?>
                                        <button id="btnBreak" class="btn btn-warning w-100 py-3 text-white" onclick="handleBreak('start')">
                                            <i class="fas fa-mug-hot me-2"></i> Start Break
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button id="btnBreak" class="btn btn-secondary w-100 py-3" disabled>
                                        <i class="fas fa-mug-hot me-2"></i> Break Control
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-history text-primary me-2"></i> Today's Activity Details</span>
                        </div>
                        <div class="d-flex flex-column gap-3 py-2">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted"><i class="fas fa-sign-in-alt me-2"></i> Check In:</span>
                                <strong id="lblCheckIn"><?= $todayAtt ? formatTime($todayAtt['check_in']) : 'N/A' ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted"><i class="fas fa-mug-hot me-2"></i> Break Duration:</span>
                                <strong id="lblBreak"><?= $todayAtt ? ($todayAtt['total_break_time'] . ' mins') : 'N/A' ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted"><i class="fas fa-sign-out-alt me-2"></i> Check Out:</span>
                                <strong id="lblCheckOut"><?= $todayAtt ? formatTime($todayAtt['check_out']) : 'N/A' ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted"><i class="fas fa-business-time me-2"></i> Working Hours:</span>
                                <strong id="lblWorkHours"><?= $todayAtt ? ($todayAtt['working_hours'] . ' hours') : 'N/A' ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mb-3">Monthly Summary (<?= date('F Y') ?>)</h4>
            <div class="row g-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Days Worked</span>
                            <span class="stat-value"><?= intval($monthlyStats['days_worked'] ?? 0) ?></span>
                        </div>
                        <div class="stat-icon bg-primary text-white">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Total Work Hours</span>
                            <span class="stat-value"><?= number_format($monthlyStats['total_hours'] ?? 0, 1) ?>h</span>
                        </div>
                        <div class="stat-icon bg-success text-white">
                            <i class="fas fa-user-clock"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Total Overtime</span>
                            <span class="stat-value"><?= number_format($monthlyStats['total_ot'] ?? 0, 1) ?>h</span>
                        </div>
                        <div class="stat-icon bg-info text-white">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Total Break Time</span>
                            <span class="stat-value"><?= intval($monthlyStats['total_break_mins'] ?? 0) ?>m</span>
                        </div>
                        <div class="stat-icon bg-warning text-white">
                            <i class="fas fa-coffee"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const hasTodayAtt = <?= $todayAtt ? 'true' : 'false' ?>;
    const isCheckedOut = <?= ($todayAtt && $todayAtt['check_out']) ? 'true' : 'false' ?>;
    const isOnBreak = <?= $activeBreak ? 'true' : 'false' ?>;
    
    let checkInTimestamp = <?= ($todayAtt && $todayAtt['check_in']) ? strtotime($todayAtt['date'] . ' ' . $todayAtt['check_in']) : '0' ?>;
    let completedBreakSeconds = <?= $completedBreakSeconds ?>;
    let activeBreakStartTimestamp = <?= $activeBreak ? strtotime($todayAtt['date'] . ' ' . $activeBreak['start_time']) : '0' ?>;
    
    let timerInterval = null;

    function formatDuration(totalSeconds) {
        const h = Math.floor(totalSeconds / 3600).toString().padStart(2, '0');
        const m = Math.floor((totalSeconds % 3600) / 60).toString().padStart(2, '0');
        const s = (totalSeconds % 60).toString().padStart(2, '0');
        return `${h}:${m}:${s}`;
    }

    function updateTimer() {
        if (!hasTodayAtt || isCheckedOut) return;
        
        let elapsedSeconds = 0;
        const currentTimestamp = Math.floor(Date.now() / 1000);
        
        if (isOnBreak) {
            elapsedSeconds = activeBreakStartTimestamp - checkInTimestamp - completedBreakSeconds;
        } else {
            elapsedSeconds = currentTimestamp - checkInTimestamp - completedBreakSeconds;
        }
        
        if (elapsedSeconds < 0) elapsedSeconds = 0;
        document.getElementById('workingTimer').textContent = formatDuration(elapsedSeconds);
    }

    if (hasTodayAtt && !isCheckedOut) {
        updateTimer();
        if (!isOnBreak) {
            timerInterval = setInterval(updateTimer, 1000);
        }
    } else if (isCheckedOut) {
        const finalHours = <?= $todayAtt ? $todayAtt['working_hours'] : '0.00' ?>;
        const finalSeconds = Math.round(finalHours * 3600);
        document.getElementById('workingTimer').textContent = formatDuration(finalSeconds);
    }

    async function handleCheckIn() {
        const btn = document.getElementById('btnCheckIn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Checking In...';
        }
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/attendance.php', { action: 'check_in' });
        if (response.success) {
            showToast(response.message);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-sign-in-alt me-2"></i> Check In';
            }
            showToast(response.message, 'error');
        }
    }

    async function handleCheckOut() {
        if (!confirm("Are you sure you want to Check Out? You cannot clock back in today.")) return;
        const btn = document.getElementById('btnCheckOut');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Checking Out...';
        }
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/attendance.php', { action: 'check_out' });
        if (response.success) {
            showToast(response.message);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-sign-out-alt me-2"></i> Check Out';
            }
            showToast(response.message, 'error');
        }
    }

    async function handleBreak(breakAction) {
        const btn = document.getElementById('btnBreak');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
        }
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/breaks.php', { action: breakAction });
        if (response.success) {
            showToast(response.message);
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
            showToast(response.message, 'error');
        }
    }
</script>
<?php include BASE_PATH . '/templates/footer.php'; ?>
