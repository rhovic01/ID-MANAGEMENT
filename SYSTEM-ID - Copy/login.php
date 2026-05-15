<?php
// ============================================================
// Login & Logout Handler
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Logout
if (isset($_GET['logout'])) {
    $name = $_SESSION['full_name'] ?? 'Unknown';
    $role = $_SESSION['role']      ?? 'Guest';
    $uid  = $_SESSION['user_id']   ?? 0;
    if ($uid) logActivity($pdo, $uid, $name, $role, 'Logged Out', 'Auth');
    session_destroy();
    header('Location: login.php?bye=1');
    exit();
}

// Already logged in → redirect
if (isset($_SESSION['user_id'])) {
    header('Location: ' . dashboardUrl($_SESSION['role']));
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        // Accept either username or email
        $stmt = $pdo->prepare(
            "SELECT * FROM users 
             WHERE (username = ? OR email = ?) 
               AND is_active = 1 
             LIMIT 1"
        );
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        // Detect stored password format
        $stored = $user['password'] ?? '';
        $storedIsString = is_string($stored);
        $storedPrefix = $storedIsString ? substr($stored, 0, 4) : '';
        $storedIsBcrypt = $storedIsString && (
            str_starts_with($stored, '$2y$') ||
            str_starts_with($stored, '$2a$') ||
            str_starts_with($stored, '$2b$')
        );

        // Try bcrypt first (secure path)
        $authOk = false;
        if ($user && $storedIsBcrypt) {
            $authOk = password_verify($password, $stored);
        }

        // Backward-compatible fallback (only if NOT bcrypt)
        if ($user && !$authOk && !$storedIsBcrypt) {
            // plaintext fallback
            if (hash_equals((string)$stored, (string)$password)) {
                $authOk = true;
            } else {
                // legacy hashes (only if stored looks like hex)
                $s = (string)$stored;
                if (preg_match('/^[a-f0-9]{32}$/i', $s)) {
                    if (hash_equals($s, md5($password))) $authOk = true;
                }
                if (!$authOk && preg_match('/^[a-f0-9]{40}$/i', $s)) {
                    if (hash_equals($s, sha1($password))) $authOk = true;
                }
                if (!$authOk && preg_match('/^[a-f0-9]{64}$/i', $s)) {
                    if (hash_equals($s, hash('sha256', $password))) $authOk = true;
                }
            }
        }

        if ($user && !$authOk) {
            // Safe debug: do NOT reveal password
            $isActive = (int)($user['is_active'] ?? 0);
            $error = 'Invalid username/email or password.';
            $debug = ' (Debug: storedPrefix=' . htmlspecialchars($storedPrefix) . ', storedIsBcrypt=' . ($storedIsBcrypt ? 'yes' : 'no') . ', is_active=' . $isActive . ')';
            // Only show debug when explicitly enabled
            if (isset($_GET['debug']) && $_GET['debug'] === '1') {
                $error .= $debug;
            }
        }

        if ($user && $authOk) {
            session_regenerate_id(true);



            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['email']     = $user['email'];
            updateLastLogin($pdo, $user['id']);
            logActivity($pdo, $user['id'], $user['full_name'], $user['role'], 'Logged In', 'Auth');
            header('Location: ' . dashboardUrl($user['role']));
            exit();
        } else {
            $error = 'Invalid username/email or password.';
        }


    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Staff Login – Granby Colleges ID System</title>
<meta name="description" content="Staff login portal for the Granby Colleges School ID Request Management System.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .login-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: radial-gradient(ellipse at 30% 20%, rgba(11,61,145,.18) 0%, transparent 55%), radial-gradient(ellipse at 80% 80%, rgba(21,101,192,.15) 0%, transparent 55%), var(--bg-body); }
  .login-card { width: 100%; max-width: 440px; }
  .login-logo { text-align: center; margin-bottom: 24px; }
  .login-logo .logo-icon { font-size: 52px; display: block; margin-bottom: 8px; }
  .login-logo h1 { font-size: 22px; font-weight: 900; color: var(--gc-blue); margin: 0; }
  .login-logo p { font-size: 12px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1.5px; margin: 4px 0 0; }
  .pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted); background: none; border: none; padding: 4px 6px; transition: color .2s; }
  .pw-toggle:hover { color: var(--gc-blue); }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card fade-up">
    <div class="login-logo">
      <span class="logo-icon">🎓</span>
      <h1>Granby Colleges</h1>
      <p>ID Management System — Staff Portal</p>
    </div>

    <div class="card glass-card p-4">
      <div class="card-body p-0">
        <h2 class="fw-bold mb-1" style="font-size:20px">Welcome Back</h2>
        <p class="text-muted small mb-4">Sign in to access your dashboard</p>

        <?php if (isset($_GET['bye'])): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
          <i class="bi bi-check-circle-fill"></i> You have been logged out successfully.
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
          <i class="bi bi-x-circle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="loginForm" novalidate>
          <div class="mb-3">
            <label class="form-label" for="username">
              <i class="bi bi-person-fill me-1"></i>Username
            </label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" id="username" name="username" class="form-control"
                     placeholder="Enter username" autocomplete="username"
                     value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">
              <i class="bi bi-lock-fill me-1"></i>Password
            </label>
            <div class="input-group position-relative">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="Enter password" autocomplete="current-password" required>
              <button type="button" class="pw-toggle" onclick="togglePw()">
                <i class="bi bi-eye" id="pwEye"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-gc-primary w-100 py-2 fw-bold" id="loginBtn">
            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
          </button>
        </form>

        <hr class="my-4">
        <div class="text-center">
          <a href="index.php" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i>Back to Student Portal
          </a>
        </div>
      </div>
    </div>

    <p class="text-center text-muted mt-3" style="font-size:11px">
      © <?= date('Y') ?> Granby Colleges — School ID Management System v3.0
    </p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
function togglePw() {
  const pw = document.getElementById('password');
  const eye = document.getElementById('pwEye');
  if (pw.type === 'password') { pw.type = 'text'; eye.className = 'bi bi-eye-slash'; }
  else { pw.type = 'password'; eye.className = 'bi bi-eye'; }
}
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing in…';
});
</script>
</body>
</html>
