<?php
// ============================================================
// Admin Activity Logging Audits
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('super_admin', 'admin');

$pageTitle = 'Activity Log Audits';
$activePage = 'activity_logs';

$logs = dbQuery("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 1000");

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-list text-primary me-2"></i> Audit Logs Activity Trail</span>
                </div>
                
                <div class="table-responsive">
                    <table id="activityLogsTable" class="table table-hover align-middle" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Actor Email</th>
                                <th>Action Performed</th>
                                <th>IP Address</th>
                                <th>User Agent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $row): ?>
                                <tr>
                                    <td style="white-space: nowrap;"><strong><?= date('Y-m-d H:i:s', strtotime($row['created_at'])) ?></strong></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td><code style="font-family: inherit; font-weight: 600; color: var(--primary);"><?= htmlspecialchars($row['action']) ?></code></td>
                                    <td><?= htmlspecialchars($row['ip_address']) ?></td>
                                    <td class="text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($row['user_agent']) ?>"><?= htmlspecialchars($row['user_agent']) ?></td>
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
        $('#activityLogsTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search audit trails..."
            }
        });
    });
</script>
