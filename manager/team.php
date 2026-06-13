<?php
// ============================================================
// Manager Team Directory
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('manager');

$pageTitle = 'My Team Directory';
$activePage = 'team';

$user = currentUser();
$deptIds = getManagerDepartments($user['user_id']);
$deptList = implode(',', $deptIds) ?: '0';

$sql = "SELECT e.*, d.name as dept_name 
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.department_id IN ($deptList)
        ORDER BY e.full_name ASC";
$team = dbQuery($sql);

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="card">
                <div class="card-title">
                    <span><i class="fas fa-users text-primary me-2"></i> Team Members List</span>
                </div>
                
                <div class="table-responsive">
                    <table id="teamTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th>Phone</th>
                                <th>Join Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($team as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['employee_id']) ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-avatar" style="width:30px; height:30px; font-size:12px;">
                                                <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['dept_name']) ?></td>
                                    <td><?= htmlspecialchars($row['designation'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['phone'] ?? 'N/A') ?></td>
                                    <td><?= formatDate($row['join_date']) ?></td>
                                    <td>
                                        <span class="badge <?= $row['status'] === 'Active' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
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
        $('#teamTable').DataTable({
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search team..."
            }
        });
    });
</script>
