<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = currentUser();
    $act = $_POST['action'] ?? '';

    if ($act === 'add_user') {
        $fn   = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? '';
        $uname= trim($_POST['username'] ?? '');
        $pw   = $_POST['password'] ?? '';
        $em   = trim($_POST['email'] ?? '');
        $ct   = trim($_POST['contact_number'] ?? '');
        $allowedRoles = ['Admin','Cashier'];

        if ($fn && in_array($role,$allowedRoles) && $uname && $pw && $em) {
            if (strlen($pw) < 6) {
                $msg = ['warning','Password must be at least 6 characters.'];
            } else {
                try {
                    $pdo->prepare("INSERT INTO users (full_name,role,username,password,email,contact_number)
                        VALUES (?,?,?,?,?,?)")
                        ->execute([$fn,$role,$uname,password_hash($pw,PASSWORD_DEFAULT),$em,$ct]);
                    logActivity($pdo,$u['id'],$u['name'],$u['role'],"Created user account: $uname",'Users');
                    $msg = ['success',"✅ Account for <strong>$fn</strong> ($role) created successfully."];
                } catch (PDOException $e) {
                    $msg = ['danger','❌ Username or email already exists. Choose a different one.'];
                }
            }
        } else {
            $msg = ['warning','⚠️ Please fill all required fields and select a valid role.'];
        }
    }

    if ($act === 'toggle_status') {
        $uid = (int)$_POST['user_id'];
        $cur = (int)$_POST['current_status'];
        if ($uid != $_SESSION['user_id']) {
            $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([!$cur, $uid]);
            $action = $cur ? 'Deactivated' : 'Activated';
            logActivity($pdo,$u['id'],$u['name'],$u['role'],"$action user ID $uid",'Users');
            $msg = ['info',"User account status updated."];
        }
    }

    if ($act === 'reset_password') {
        $uid = (int)$_POST['user_id'];
        $npw = $_POST['new_password'] ?? '';
        if (strlen($npw) >= 6) {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($npw,PASSWORD_DEFAULT),$uid]);
            logActivity($pdo,$u['id'],$u['name'],$u['role'],"Reset password for user ID $uid",'Users');
            $msg = ['success','Password reset successfully.'];
        } else {
            $msg = ['warning','Password must be at least 6 characters.'];
        }
    }

    if ($act === 'delete_user') {
        $uid = (int)$_POST['user_id'];
        if ($uid != $_SESSION['user_id']) {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            logActivity($pdo,$u['id'],$u['name'],$u['role'],"Deleted user ID $uid",'Users');
            $msg = ['success','User account deleted.'];
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY FIELD(role,'Super Admin','Admin','Cashier'), full_name ASC")->fetchAll();
$roleMap = ['Super Admin'=>['#7c3aed','bi-crown-fill'],'Admin'=>['#0d6efd','bi-shield-fill'],'Cashier'=>['#f59e0b','bi-cash-coin']];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>User Management – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('users','Super Admin'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:#7c3aed">User Management</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h1 class="page-title">👥 User Management</h1>
    <div class="text-muted small">Manage Admin and Cashier staff accounts</div></div>
    <div class="d-flex gap-2">
      <button class="btn btn-gc-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-2"></i>Add Staff Account
      </button>
      <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?> d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
    <i class="bi bi-check-circle-fill"></i><span><?= $msg[1] ?></span>
  </div>
  <?php endif; ?>

  <!-- Users Table -->
  <div class="card fade-up">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Name</th><th>Role</th><th>Username</th><th>Email</th>
            <th>Contact</th><th>Status</th><th>Last Login</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u2):
          [$rc,$ri] = $roleMap[$u2['role']] ?? ['#adb5bd','bi-person'];
        ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar" style="background:<?= $rc ?>;width:34px;height:34px;font-size:11px">
                <?= strtoupper(substr($u2['full_name'],0,2)) ?>
              </div>
              <div class="fw-semibold"><?= htmlspecialchars($u2['full_name']) ?></div>
            </div>
          </td>
          <td>
            <span class="badge d-flex align-items-center gap-1" style="background:<?= $rc ?>;width:fit-content">
              <i class="bi <?= $ri ?>" style="font-size:9px"></i>
              <?= htmlspecialchars($u2['role']) ?>
            </span>
          </td>
          <td><code><?= htmlspecialchars($u2['username']) ?></code></td>
          <td style="font-size:12px"><?= htmlspecialchars($u2['email']) ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($u2['contact_number'] ?? '—') ?></td>
          <td>
            <span class="badge bg-<?= $u2['is_active']?'success':'secondary' ?>">
              <i class="bi bi-circle-fill me-1" style="font-size:7px"></i>
              <?= $u2['is_active']?'Active':'Inactive' ?>
            </span>
          </td>
          <td class="text-muted" style="font-size:12px">
            <?= $u2['last_login'] ? date('M j, g:i A', strtotime($u2['last_login'])) : '<span class="text-muted">Never</span>' ?>
          </td>
          <td>
            <?php if ($u2['id'] != $_SESSION['user_id']): ?>
            <div class="d-flex gap-1">
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="<?= $u2['id'] ?>">
                <input type="hidden" name="current_status" value="<?= $u2['is_active'] ?>">
                <button class="btn btn-sm btn-<?= $u2['is_active']?'outline-danger':'outline-success' ?>"
                        data-bs-toggle="tooltip" title="<?= $u2['is_active']?'Disable':'Enable' ?>">
                  <i class="bi bi-<?= $u2['is_active']?'slash-circle':'check-circle' ?>"></i>
                </button>
              </form>
              <button class="btn btn-sm btn-outline-secondary"
                      data-bs-toggle="tooltip" title="Reset Password"
                      onclick="openReset(<?= $u2['id'] ?>, '<?= htmlspecialchars(addslashes($u2['full_name'])) ?>')">
                <i class="bi bi-key"></i>
              </button>
              <?php if ($u2['role'] !== 'Super Admin'): ?>
              <form method="POST" class="d-inline"
                    onsubmit="return confirm('Delete account for <?= htmlspecialchars(addslashes($u2['full_name'])) ?>? This cannot be undone.')">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" value="<?= $u2['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Delete Account">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
            <?php else: ?>
            <span class="badge bg-light text-muted border" style="font-size:10px">You</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer text-muted small"><?= count($users) ?> staff account(s)</div>
  </div>

</div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New Staff Account</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" novalidate>
        <div class="modal-body">
          <input type="hidden" name="action" value="add_user">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name *</label>
              <input type="text" name="full_name" class="form-control" placeholder="Juan Dela Cruz" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Role *</label>
              <select name="role" class="form-select" required>
                <option value="">-- Select Role --</option>
                <option value="Admin">Admin</option>
                <option value="Cashier">Cashier</option>
              </select>
              <small class="text-muted">Super Admin accounts cannot be created here.</small>
            </div>
            <div class="col-md-6">
              <label class="form-label">Username *</label>
              <input type="text" name="username" class="form-control" placeholder="jdelacruz" required autocomplete="off">
            </div>
            <div class="col-md-6">
              <label class="form-label">Password * <small class="text-muted">(min 6 chars)</small></label>
              <input type="password" name="password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address *</label>
              <input type="email" name="email" class="form-control" placeholder="jdelacruz@school.edu.ph" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Contact Number</label>
              <input type="text" name="contact_number" class="form-control" placeholder="09XXXXXXXXX">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gc-primary"><i class="bi bi-person-plus me-1"></i>Create Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-key-fill me-2"></i>Reset Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="action" value="reset_password">
          <input type="hidden" name="user_id" id="resetUserId">
          <p class="mb-3">Reset password for: <strong id="resetUserName" class="text-primary"></strong></p>
          <label class="form-label">New Password * <small class="text-muted">(minimum 6 characters)</small></label>
          <input type="password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning"><i class="bi bi-key me-1"></i>Reset Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
function openReset(id, name) {
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetUserName').textContent = name;
  new bootstrap.Modal(document.getElementById('resetModal')).show();
}
</script>
</body>
</html>
