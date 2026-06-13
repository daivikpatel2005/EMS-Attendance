<?php
// ============================================================
// Admin Dashboard Portal
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('super_admin', 'admin');

$pageTitle = 'Admin Dashboard';
$activePage = 'dashboard';

$user = currentUser();

// Global Stats
$totalEmployees = (int)dbValue("SELECT COUNT(*) FROM employees WHERE status = 'Active'");
$totalDepts = (int)dbValue("SELECT COUNT(*) FROM departments");
$presentToday = (int)dbValue("SELECT COUNT(*) FROM attendance WHERE date = CURRENT_DATE()");
$onBreakToday = (int)dbValue(
    "SELECT COUNT(DISTINCT a.employee_id) 
     FROM attendance a
     JOIN attendance_breaks b ON b.attendance_id = a.id
     WHERE a.date = CURRENT_DATE() AND b.end_time IS NULL"
);

// Recent activity logs
$recentLogs = dbQuery("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5");

// Chart data: Check-ins for the last 7 days
$chartRecords = dbQuery(
    "SELECT date, COUNT(*) as count 
     FROM attendance 
     WHERE date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 DAY) 
     GROUP BY date 
     ORDER BY date ASC"
);

$chartLabels = [];
$chartData = [];
// Pre-populate last 7 days with 0 to make chart continuous
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[$d] = date('M d', strtotime($d));
    $chartData[$d] = 0;
}
foreach ($chartRecords as $r) {
    if (isset($chartData[$r['date']])) {
        $chartData[$r['date']] = (int)$r['count'];
    }
}

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <!-- Welcome banner -->
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card py-4" style="background: linear-gradient(135deg, var(--surface) 0%, var(--primary-light) 100%);">
                        <h2 class="mb-2">Admin Control Dashboard</h2>
                        <p class="text-muted mb-0">System status overview and global metrics controller</p>
                    </div>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Active Employees</span>
                            <span class="stat-value"><?= $totalEmployees ?></span>
                        </div>
                        <div class="stat-icon bg-primary text-white">
                            <i class="fas fa-user-friends"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card stat-card">
                        <div class="stat-info">
                            <span class="stat-label">Total Departments</span>
                            <span class="stat-value"><?= $totalDepts ?></span>
                        </div>
                        <div class="stat-icon bg-info text-white">
                            <i class="fas fa-sitemap"></i>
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
                            <span class="stat-label">On Break Right Now</span>
                            <span class="stat-value text-warning"><?= $onBreakToday ?></span>
                        </div>
                        <div class="stat-icon bg-warning text-white">
                            <i class="fas fa-coffee"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts and Activity Layout -->
            <div class="row g-4">
                <!-- Weekly Attendance Chart -->
                <div class="col-12 col-lg-8">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-chart-line text-primary me-2"></i> Weekly Attendance Activity</span>
                        </div>
                        <div style="height: 300px; position: relative;">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Feed -->
                <div class="col-12 col-lg-4">
                    <div class="card h-100">
                        <div class="card-title">
                            <span><i class="fas fa-list text-primary me-2"></i> Recent Audit Log</span>
                        </div>
                        
                        <div class="d-flex flex-column gap-3 py-2">
                            <?php if (empty($recentLogs)): ?>
                                <div class="text-muted text-center py-4">No recent activity logged.</div>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <div class="border-bottom pb-2">
                                        <div class="d-flex justify-content-between">
                                            <span style="font-weight: 600; font-size: 13px;"><?= htmlspecialchars($log['username']) ?></span>
                                            <small class="text-muted" style="font-size: 11px;"><?= timeAgo($log['created_at']) ?></small>
                                        </div>
                                        <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                                            <?= htmlspecialchars($log['action']) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php include BASE_PATH . '/templates/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        const data = {
            labels: <?= json_encode(array_values($chartLabels)) ?>,
            datasets: [{
                label: 'Employee Check-ins',
                data: <?= json_encode(array_values($chartData)) ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        };

        new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    });
</script>
