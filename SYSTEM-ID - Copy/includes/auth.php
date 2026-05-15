<?php
// ============================================================
// Authentication Helper
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Require login + optional role check. Redirects on failure.
 */
function checkAuth(array $allowedRoles = [], string $redirectTo = ''): void {
    if (!isset($_SESSION['user_id'])) {
        $login = '../login.php';
        // Detect depth
        $self = $_SERVER['PHP_SELF'] ?? '';
        if (substr_count($self, '/') <= 2) $login = 'login.php';
        header("Location: $login");
        exit();
    }
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles, true)) {
        header('Location: ' . dashboardUrl($_SESSION['role']));
        exit();
    }
}

function dashboardUrl(string $role): string {
    $self = $_SERVER['PHP_SELF'] ?? '';
    // If called from a subdirectory (like /admin/ or /cashier/), we need '../'
    // If called from the root (like /login.php), we don't need '../'
    $prefix = (substr_count($self, '/') > 2) ? '../' : '';
    return match($role) {
        'Cashier'     => $prefix . 'cashier/dashboard.php',
        'Admin'       => $prefix . 'admin/dashboard.php',
        'Super Admin' => $prefix . 'superadmin/dashboard.php',
        default       => $prefix . 'login.php',
    };
}

function updateLastLogin(PDO $pdo, int $userId): void {
    try {
        $pdo->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$userId]);
    } catch (Exception $e) {}
}

function isSuperAdmin(): bool {
    return ($_SESSION['role'] ?? '') === 'Super Admin';
}

function isAdminOrHigher(): bool {
    return in_array($_SESSION['role'] ?? '', ['Super Admin', 'Admin'], true);
}

function currentUser(): array {
    return [
        'id'       => $_SESSION['user_id']   ?? 0,
        'name'     => $_SESSION['full_name'] ?? 'Unknown',
        'role'     => $_SESSION['role']      ?? 'Guest',
        'username' => $_SESSION['username']  ?? '',
        'email'    => $_SESSION['email']     ?? '',
    ];
}
