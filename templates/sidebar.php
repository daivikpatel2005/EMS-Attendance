<?php
// ============================================================
// Shared Sidebar Template
// ============================================================
$user = currentUser();
$role = $user['role_slug'] ?? 'employee';
$activePage = $activePage ?? 'dashboard';

function isPageActive(string $page, string $activePage): string {
    return $page === $activePage ? 'active' : '';
}
?>
<aside class="ems-sidebar">
    <div class="sidebar-brand">
        <a href="<?= BASE_URL ?>/dashboard.php" class="brand-text">
            <i class="fas fa-layer-group"></i> EMS Corp
        </a>
    </div>
    
    <ul class="sidebar-menu">
        <li class="menu-label">Main</li>
        <li class="menu-item">
            <a href="<?= BASE_URL ?>/dashboard.php" class="menu-link <?= isPageActive('dashboard', $activePage) ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>
        
        <?php if ($role === 'employee'): ?>
            <li class="menu-label">Employee Portal</li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/employee/attendance.php" class="menu-link <?= isPageActive('my_attendance', $activePage) ?>">
                    <i class="fas fa-calendar-check"></i> My Attendance
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/employee/profile.php" class="menu-link <?= isPageActive('profile', $activePage) ?>">
                    <i class="fas fa-user-circle"></i> My Profile
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'manager'): ?>
            <li class="menu-label">Management</li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/manager/team.php" class="menu-link <?= isPageActive('team', $activePage) ?>">
                    <i class="fas fa-users"></i> My Team
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/manager/attendance.php" class="menu-link <?= isPageActive('team_attendance', $activePage) ?>">
                    <i class="fas fa-clock"></i> Team Attendance
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/manager/muster.php" class="menu-link <?= isPageActive('muster_roll_mgr', $activePage) ?>">
                    <i class="fas fa-th"></i> Muster Roll
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'super_admin' || $role === 'admin'): ?>
            <li class="menu-label">Administration</li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/admin/employees.php" class="menu-link <?= isPageActive('employees', $activePage) ?>">
                    <i class="fas fa-user-friends"></i> Employees
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/admin/departments.php" class="menu-link <?= isPageActive('departments', $activePage) ?>">
                    <i class="fas fa-sitemap"></i> Departments
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/admin/attendance.php" class="menu-link <?= isPageActive('attendance_mgmt', $activePage) ?>">
                    <i class="fas fa-history"></i> Attendance
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/admin/muster.php" class="menu-link <?= isPageActive('muster_roll', $activePage) ?>">
                    <i class="fas fa-th"></i> Muster Roll
                </a>
            </li>
            <li class="menu-item">
                <a href="<?= BASE_URL ?>/admin/activity-logs.php" class="menu-link <?= isPageActive('activity_logs', $activePage) ?>">
                    <i class="fas fa-list-alt"></i> Audit Logs
                </a>
            </li>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <div class="user-avatar">
            <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="user-info">
            <div class="user-name" title="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
                <?= htmlspecialchars($user['full_name'] ?? 'User') ?>
            </div>
            <div class="user-role"><?= htmlspecialchars($user['role_name'] ?? '') ?></div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" title="Logout" style="color: var(--text-muted); font-size: 18px;">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>
