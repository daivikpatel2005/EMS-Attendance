<?php
// ============================================================
// Admin Department Management Portal
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('super_admin', 'admin');

$pageTitle = 'Department Management';
$activePage = 'departments';

// Fetch departments
$departments = dbQuery(
    "SELECT d.*, e.full_name as manager_name 
     FROM departments d
     LEFT JOIN employees e ON d.manager_id = e.id
     ORDER BY d.name ASC"
);

// Fetch all active employees for selection dropdown
$employees = dbQuery("SELECT id, full_name, employee_id FROM employees WHERE status = 'Active' ORDER BY full_name ASC");

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="toast-container"></div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">Manage Departments</h4>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add Department
                </button>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table id="departmentsTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Department Name</th>
                                <th>Description</th>
                                <th>Department Head</th>
                                <th>Created Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['description'] ?? 'No description.') ?></td>
                                    <td>
                                        <?php if ($row['manager_name']): ?>
                                            <span class="badge badge-success">
                                                <i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($row['manager_name']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Not Assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= formatDate($row['created_at']) ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-secondary btn-sm me-1" onclick="openEditModal(<?= $row['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteDept(this, <?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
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
<div class="modal fade" id="deptModal" tabindex="-1" aria-labelledby="deptModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="deptForm" onsubmit="saveDept(event)">
                <input type="hidden" id="formAction" name="action" value="add">
                <input type="hidden" id="deptId" name="id" value="">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="deptModalLabel">Add Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="deptName" class="form-label">Department Name *</label>
                        <input type="text" class="form-control" id="deptName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="deptDesc" class="form-label">Description</label>
                        <textarea class="form-control" id="deptDesc" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="managerId" class="form-label">Department Head / Manager</label>
                        <select class="form-select" id="managerId" name="manager_id">
                            <option value="">Select Manager</option>
                            <?php foreach ($employees as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?> (<?= htmlspecialchars($e['employee_id']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>

<script>
    let deptModal;
    
    $(document).ready(function() {
        $('#departmentsTable').DataTable({
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search departments..."
            }
        });
        
        deptModal = new bootstrap.Modal(document.getElementById('deptModal'));
    });

    function openAddModal() {
        document.getElementById('deptForm').reset();
        document.getElementById('formAction').value = 'add';
        document.getElementById('deptId').value = '';
        document.getElementById('deptModalLabel').textContent = 'Add Department';
        deptModal.show();
    }

    async function openEditModal(id) {
        document.getElementById('deptForm').reset();
        document.getElementById('formAction').value = 'edit';
        document.getElementById('deptId').value = id;
        document.getElementById('deptModalLabel').textContent = 'Edit Department';
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/departments.php?action=get&id=' + id, {}, 'GET');
        if (response.success) {
            const dept = response.department;
            document.getElementById('deptName').value = dept.name;
            document.getElementById('deptDesc').value = dept.description || '';
            document.getElementById('managerId').value = dept.manager_id || '';
            deptModal.show();
        } else {
            showToast(response.message, 'error');
        }
    }

    async function saveDept(event) {
        event.preventDefault();
        const form = document.getElementById('deptForm');
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Saving...';
        }
        const formData = new FormData(form);
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/departments.php', formData);
        if (response.success) {
            showToast(response.message);
            deptModal.hide();
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Save Department';
            }
            showToast(response.message, 'error');
        }
    }

    async function deleteDept(btn, id, name) {
        if (!confirm("Are you sure you want to delete the department '" + name + "'?")) return;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/departments.php', {
            action: 'delete',
            id: id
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
