<?php
// ============================================================
// Shared Top Navbar Template
// ============================================================
$user = currentUser();
?>
<nav class="ems-navbar">
    <div class="navbar-left">
        <button id="sidebarToggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
    </div>
    
    <div class="navbar-right">
        <div id="systemClock" style="font-family: monospace; font-size: 15px; font-weight: 600; color: var(--text-muted); border-right: 1px solid var(--border); padding-right: 15px;">
            --:--:--
        </div>
        <button id="themeToggle" class="theme-toggle" title="Toggle Light/Dark Theme">
            <i class="fas fa-moon"></i>
        </button>
        <div class="d-flex align-items-center gap-2">
            <div class="user-avatar" style="width: 32px; height: 32px; font-size: 14px;">
                <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
            </div>
            <span style="font-size: 14px; font-weight: 500;"><?= htmlspecialchars($user['full_name'] ?? 'User') ?></span>
        </div>
    </div>
</nav>
