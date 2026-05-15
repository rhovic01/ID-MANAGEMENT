<?php
// ============================================================
// Shared Sidebar & UI Components (Bootstrap 5)
// ============================================================

function renderSidebar(string $activePage = '', string $role = ''): void {
    $role = $role ?: ($_SESSION['role'] ?? '');
    $name = $_SESSION['full_name'] ?? 'User';

    $menus = [];
    if ($role === 'Super Admin') {
        $menus = [
            ['heading' => 'Overview'],
            ['url' => '../superadmin/dashboard.php', 'icon' => 'bi-speedometer2',    'label' => 'Dashboard',         'key' => 'dashboard'],
            ['url' => '../admin/analytics.php',      'icon' => 'bi-graph-up-arrow',   'label' => 'Reports & analytics', 'key' => 'reports'],
            ['heading' => 'ID workflow'],
            ['url' => '../admin/requests.php',       'icon' => 'bi-list-ul',          'label' => 'All requests',      'key' => 'requests'],
            ['url' => '../admin/processing.php',     'icon' => 'bi-ui-checks-grid',   'label' => 'Approval queue',    'key' => 'processing'],
            ['url' => '../admin/queue.php',          'icon' => 'bi-collection',     'label' => 'Print & batches',   'key' => 'queue'],
            ['url' => '../admin/release.php',        'icon' => 'bi-box-seam',       'label' => 'Release desk',      'key' => 'release'],
            ['heading' => 'Finance'],
            ['url' => '../cashier/dashboard.php',    'icon' => 'bi-cash-stack',     'label' => 'Cashier window',    'key' => 'cashier'],
            ['heading' => 'System'],
            ['url' => '../superadmin/users.php',     'icon' => 'bi-people-fill',    'label' => 'Staff accounts',    'key' => 'users'],
            ['url' => '../superadmin/logs.php',      'icon' => 'bi-journal-text',   'label' => 'Activity logs',     'key' => 'logs'],
            ['url' => '../superadmin/settings.php',  'icon' => 'bi-sliders',        'label' => 'Settings',          'key' => 'settings'],
        ];
    } elseif ($role === 'Admin') {
        $menus = [
            ['heading' => 'Overview'],
            ['url' => '../admin/dashboard.php',  'icon' => 'bi-speedometer2',    'label' => 'Dashboard',       'key' => 'dashboard'],
            ['url' => '../admin/analytics.php',  'icon' => 'bi-graph-up-arrow',  'label' => 'Reports',         'key' => 'reports'],
            ['heading' => 'Operations'],
            ['url' => '../admin/requests.php',   'icon' => 'bi-list-ul',         'label' => 'All requests',    'key' => 'requests'],
            ['url' => '../admin/processing.php', 'icon' => 'bi-ui-checks-grid',  'label' => 'Approval queue',  'key' => 'processing'],
            ['url' => '../admin/queue.php',      'icon' => 'bi-collection',    'label' => 'Print & batches', 'key' => 'queue'],
            ['url' => '../admin/release.php',    'icon' => 'bi-box-seam',        'label' => 'Release desk',    'key' => 'release'],
        ];
    } elseif ($role === 'Cashier') {
        $menus = [
            ['heading' => 'Cashier'],
            ['url' => '../cashier/dashboard.php', 'icon' => 'bi-cash-coin', 'label' => 'Payment window',  'key' => 'dashboard'],
            ['url' => '../cashier/payments.php',  'icon' => 'bi-receipt',   'label' => 'Transaction log', 'key' => 'payments'],
        ];
    }
    $menus[] = ['url' => '../login.php?logout=1', 'icon' => 'bi-box-arrow-right', 'label' => 'Log out', 'key' => 'logout'];

    $roleColors = [
        'Super Admin' => ['bg' => '#7c3aed', 'label' => 'Super Admin'],
        'Admin'       => ['bg' => '#0d6efd', 'label' => 'Admin'],
        'Cashier'     => ['bg' => '#f59e0b', 'label' => 'Cashier'],
    ];
    $rc = $roleColors[$role] ?? ['bg' => '#0d6efd', 'label' => $role];
    $initials = strtoupper(substr($name, 0, 1) . (strpos($name, ' ') !== false ? substr($name, strpos($name, ' ') + 1, 1) : ''));
    ?>
    <aside class="sidebar d-flex flex-column" id="sidebar">
        <div class="sidebar-brand">
            <div class="d-flex align-items-center gap-2">
                <span class="sidebar-brand__mark" aria-hidden="true">GC</span>
                <div>
                    <div class="fw-bold text-white sidebar-brand__title">Granby Colleges</div>
                    <div class="sidebar-brand__tag">School ID System</div>
                </div>
            </div>
            <button type="button" class="btn btn-link text-white p-0 fs-5 d-xl-none" onclick="toggleSidebar()" id="sidebarClose" aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar" style="background:<?= $rc['bg'] ?>">
                <?= htmlspecialchars($initials) ?>
            </div>
            <div class="overflow-hidden">
                <div class="text-white fw-semibold text-truncate sidebar-user__name"><?= htmlspecialchars($name) ?></div>
                <span class="badge sidebar-user__role" style="background:<?= $rc['bg'] ?>"><?= htmlspecialchars($rc['label']) ?></span>
            </div>
        </div>

        <nav class="sidebar-nav flex-grow-1 overflow-auto py-2 px-2" aria-label="Main navigation">
            <?php foreach ($menus as $item): ?>
                <?php if (!empty($item['heading'])): ?>
                    <div class="nav-section-label"><?= htmlspecialchars($item['heading']) ?></div>
                <?php else: ?>
                    <?php
                    $isLogout = ($item['key'] ?? '') === 'logout';
                    $cls = 'nav-item' . ($activePage === ($item['key'] ?? '') ? ' active' : '') . ($isLogout ? ' nav-item--logout mt-2' : '');
                    ?>
                    <a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $cls ?>">
                        <i class="bi <?= htmlspecialchars($item['icon']) ?> nav-icon"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <small class="text-white-50">© <?= date('Y') ?> Granby Colleges</small>
        </div>
    </aside>
    <?php
}

// ============================================================
// Page wrapper helpers
// ============================================================
function pageHeader(string $title, string $subtitle = '', array $actions = []): void {
    echo '<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">';
    echo '<div>';
    echo '<h1 class="page-title">' . $title . '</h1>';
    if ($subtitle) {
        echo '<div class="text-muted small">' . $subtitle . '</div>';
    }
    echo '</div>';
    if ($actions) {
        echo '<div class="d-flex gap-2 flex-wrap">';
        foreach ($actions as $action) {
            echo $action;
        }
        echo '</div>';
    }
    echo '</div>';
}

// Stat card for Bootstrap 5
function statCard(string $value, string $label, string $icon, string $color, string $href = ''): string {
    $tag = $href ? "a href=\"" . htmlspecialchars($href) . "\"" : 'div';
    $end = $href ? 'a' : 'div';
    return "
    <{$tag} class=\"stat-card card glass-card\" style=\"--card-accent:{$color};text-decoration:none;\">
        <div class=\"card-body d-flex align-items-center gap-3\">
            <div class=\"stat-icon\" style=\"background:{$color}22;color:{$color}\"><i class=\"bi {$icon} fs-4\"></i></div>
            <div>
                <div class=\"stat-value\">{$value}</div>
                <div class=\"stat-label\">{$label}</div>
            </div>
        </div>
    </{$end}>";
}
