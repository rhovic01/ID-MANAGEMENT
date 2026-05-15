<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$page    = max(1,(int)($_GET['page']??1));
$perPage = 50;
$offset  = ($page-1)*$perPage;
$filter  = trim($_GET['filter']??'');
$fRole   = $_GET['role']??'';
$fMod    = $_GET['module']??'';

$where=['1=1']; $params=[];
if ($filter) {
    $f="%$filter%";
    $where[]="(user_name LIKE ? OR action LIKE ? OR module LIKE ? OR target_ref LIKE ?)";
    $params=[$f,$f,$f,$f];
}
if ($fRole) { $where[]="user_role=?"; $params[]=$fRole; }
if ($fMod)  { $where[]="module=?";    $params[]=$fMod; }

$wc = implode(' AND ', $where);
$total = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE $wc");
$total->execute($params); $total=$total->fetchColumn();

$logs = $pdo->prepare("SELECT * FROM activity_logs WHERE $wc ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$logs->execute($params); $logs=$logs->fetchAll();

$pages = max(1,ceil($total/$perPage));

// Get unique roles and modules for filter dropdowns
$roles   = $pdo->query("SELECT DISTINCT user_role FROM activity_logs ORDER BY user_role")->fetchAll(PDO::FETCH_COLUMN);
$modules = $pdo->query("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Audit Logs – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('logs','Super Admin'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:#7c3aed">Audit Logs</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div><h1 class="page-title">📜 System Audit Logs</h1>
    <div class="text-muted small"><?= number_format($total) ?> total log entries · All staff actions are recorded</div></div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <!-- Filters -->
  <div class="card mb-4 fade-up">
    <div class="card-body">
      <form method="GET" class="filter-bar">
        <input type="text" name="filter" class="form-control" placeholder="🔍 Search user, action, reference…"
               value="<?= htmlspecialchars($filter) ?>" style="flex:2;min-width:200px">
        <select name="role" class="form-select" style="max-width:150px">
          <option value="">All Roles</option>
          <?php foreach ($roles as $r): ?>
          <option <?= $fRole===$r?'selected':'' ?> value="<?= htmlspecialchars($r) ?>"><?= $r ?></option>
          <?php endforeach; ?>
        </select>
        <select name="module" class="form-select" style="max-width:160px">
          <option value="">All Modules</option>
          <?php foreach ($modules as $m): ?>
          <option <?= $fMod===$m?'selected':'' ?> value="<?= htmlspecialchars($m) ?>"><?= $m ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-gc-primary"><i class="bi bi-filter me-1"></i>Filter</button>
        <a href="logs.php" class="btn btn-outline-secondary">Clear</a>
      </form>
    </div>
  </div>

  <!-- Logs Table -->
  <div class="card fade-up">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0">
        <thead>
          <tr>
            <th style="width:40px">#</th><th>User</th><th>Role</th>
            <th>Action</th><th>Module</th><th>Ref</th><th>IP</th><th>Time</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $i => $log):
          $roleColors = ['Super Admin'=>'#7c3aed','Admin'=>'#0d6efd','Cashier'=>'#f59e0b'];
          $rc = $roleColors[$log['user_role']] ?? '#6c757d';
        ?>
        <tr>
          <td class="text-muted" style="font-size:11px"><?= ($offset+$i+1) ?></td>
          <td class="fw-semibold" style="font-size:12px"><?= htmlspecialchars($log['user_name']) ?></td>
          <td>
            <span class="badge" style="background:<?= $rc ?>;font-size:9px">
              <?= htmlspecialchars($log['user_role']) ?>
            </span>
          </td>
          <td style="font-size:12px;max-width:220px">
            <?= htmlspecialchars($log['action']) ?>
            <?php if ($log['details']): ?>
            <div class="text-muted" style="font-size:10px;margin-top:2px">
              <?= htmlspecialchars(substr($log['details'],0,80)) ?><?= strlen($log['details'])>80?'…':'' ?>
            </div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($log['module']): ?>
            <span class="badge bg-light text-dark border" style="font-size:9px"><?= htmlspecialchars($log['module']) ?></span>
            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
          </td>
          <td>
            <?php if ($log['target_ref']): ?>
            <code style="font-size:10px"><?= htmlspecialchars($log['target_ref']) ?></code>
            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
          </td>
          <td class="text-muted" style="font-size:11px"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
          <td class="text-muted" style="font-size:11px;white-space:nowrap">
            <?= date('M j, Y', strtotime($log['created_at'])) ?><br>
            <span style="font-size:10px"><?= date('g:i:s A', strtotime($log['created_at'])) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
        <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-journal-x d-block fs-1 mb-2"></i>No logs found</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-center gap-1 flex-wrap">
      <?php for ($p=1;$p<=$pages;$p++): ?>
      <a href="?page=<?= $p ?><?= $filter?"&filter=".urlencode($filter):'' ?><?= $fRole?"&role=".urlencode($fRole):'' ?><?= $fMod?"&module=".urlencode($fMod):'' ?>"
         class="btn btn-sm <?= $p===$page?'btn-gc-primary':'btn-outline-secondary' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
