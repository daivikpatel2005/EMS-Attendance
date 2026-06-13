<?php
// ============================================================
// Admin Employee Directory CRUD
// ============================================================

require_once __DIR__ . '/../middleware/auth.php';
requireRole('super_admin', 'admin');

$pageTitle = 'Employee Management';
$activePage = 'employees';

$user = currentUser();

// Fetch employees
$employees = dbQuery(
    "SELECT e.*, d.name as dept_name, r.name as role_name, r.id as role_id, u.is_active as user_active
     FROM employees e
     LEFT JOIN users u ON u.employee_table_id = e.id
     LEFT JOIN roles r ON u.role_id = r.id
     LEFT JOIN departments d ON e.department_id = d.id
     ORDER BY e.employee_id ASC"
);

// Departments listing
$departments = dbQuery("SELECT id, name FROM departments ORDER BY name ASC");

// Available roles based on user authorization level
$currentUserRoleId = intval($user['role_id']);
if ($currentUserRoleId === 1) {
    $rolesList = dbQuery("SELECT id, name FROM roles WHERE id IN (2, 3, 4) ORDER BY id ASC");
} else {
    $rolesList = dbQuery("SELECT id, name FROM roles WHERE id IN (3, 4) ORDER BY id ASC");
}

include BASE_PATH . '/templates/header.php';
?>
<div class="ems-wrapper">
    <?php include BASE_PATH . '/templates/sidebar.php'; ?>
    <div class="ems-main">
        <?php include BASE_PATH . '/templates/navbar.php'; ?>
        <div class="ems-content">
            
            <div class="toast-container"></div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">Manage Employees</h4>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add Employee
                </button>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table id="employeesTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Emp Code</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th>System Role</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['employee_id']) ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-avatar" style="width:32px; height:32px; font-size:13px;">
                                                <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['dept_name'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['designation'] ?? 'N/A') ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= htmlspecialchars($row['role_name'] ?? 'None') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $row['status'] === 'Active' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?php
                                        $canModify = true;
                                        if ($currentUserRoleId > 1) {
                                            if (intval($row['role_id']) <= $currentUserRoleId && $row['id'] != $user['employee_id']) {
                                                $canModify = false;
                                            }
                                        }
                                        ?>
                                        <?php if ($canModify): ?>
                                            <button class="btn btn-secondary btn-sm me-1" onclick="openEditModal(<?= $row['id'] ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="deleteEmployee(this, <?= $row['id'] ?>, '<?= htmlspecialchars($row['full_name']) ?>')" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:12px;"><i class="fas fa-lock"></i> Restricted</span>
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
<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="employeeForm" onsubmit="saveEmployee(event)">
                <input type="hidden" id="formAction" name="action" value="add">
                <input type="hidden" id="employeeTableId" name="employee_table_id" value="">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="employeeModalLabel">Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="employeeCode" class="form-label">Employee Code *</label>
                            <input type="text" class="form-control" id="employeeCode" name="employee_code" placeholder="e.g. EMS-100" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="fullName" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="fullName" name="full_name" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="departmentId" class="form-label">Department</label>
                            <select class="form-select" id="departmentId" name="department_id">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="designation" class="form-label">Designation</label>
                            <input type="text" class="form-control" id="designation" name="designation">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="joinDate" class="form-label">Join Date *</label>
                            <input type="date" class="form-control" id="joinDate" name="join_date" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="roleId" class="form-label">System Access Role *</label>
                            <select class="form-select" id="roleId" name="role_id" required>
                                <?php foreach ($rolesList as $r): ?>
                                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label" id="passwordLabel">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Leave empty to keep existing password">
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>

<script>
    let empModal;
    
    $(document).ready(function() {
        $('#employeesTable').DataTable({
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search employees..."
            }
        });
        
        empModal = new bootstrap.Modal(document.getElementById('employeeModal'));
    });

    function openAddModal() {
        document.getElementById('employeeForm').reset();
        document.getElementById('formAction').value = 'add';
        document.getElementById('employeeTableId').value = '';
        document.getElementById('employeeModalLabel').textContent = 'Add New Employee';
        document.getElementById('passwordLabel').textContent = 'Password *';
        document.getElementById('password').required = true;
        document.getElementById('password').placeholder = 'e.g. user@123';
        empModal.show();
    }

    async function openEditModal(id) {
        document.getElementById('employeeForm').reset();
        document.getElementById('formAction').value = 'edit';
        document.getElementById('employeeTableId').value = id;
        document.getElementById('employeeModalLabel').textContent = 'Edit Employee';
        document.getElementById('passwordLabel').textContent = 'Password (Reset)';
        document.getElementById('password').required = false;
        document.getElementById('password').placeholder = 'Leave blank to keep current password';
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/employees.php?action=get&id=' + id, {}, 'GET');
        if (response.success) {
            const emp = response.employee;
            document.getElementById('employeeCode').value = emp.employee_id;
            document.getElementById('fullName').value = emp.full_name;
            document.getElementById('email').value = emp.email;
            document.getElementById('phone').value = emp.phone || '';
            document.getElementById('departmentId').value = emp.department_id || '';
            document.getElementById('designation').value = emp.designation || '';
            document.getElementById('joinDate').value = emp.join_date;
            document.getElementById('status').value = emp.status;
            document.getElementById('roleId').value = emp.role_id;
            empModal.show();
        } else {
            showToast(response.message, 'error');
        }
    }

    async function saveEmployee(event) {
        event.preventDefault();
        const form = document.getElementById('employeeForm');
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Saving...';
        }
        const formData = new FormData(form);
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/employees.php', formData);
        if (response.success) {
            showToast(response.message);
            empModal.hide();
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Save Employee';
            }
            showToast(response.message, 'error');
        }
    }

    async function deleteEmployee(btn, id, name) {
        if (!confirm("Are you sure you want to delete employee '" + name + "'?")) return;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        
        const response = await ajaxRequest('<?= BASE_URL ?>/ajax/employees.php', {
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
