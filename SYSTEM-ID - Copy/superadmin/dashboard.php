<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

// Stats for super admin
$stats = [];
$qs = [
  'total_users'    => "SELECT COUNT(*) FROM users",
  'total_requests' => "SELECT COUNT(*) FROM requests",
  'total_paid'     => "SELECT SUM(amount) FROM payments",
  'claimed_total'  => "SELECT COUNT(*) FROM requests WHERE status='Claimed'",
  'pending'        => "SELECT COUNT(*) FROM requests WHERE status NOT IN ('Claimed','Rejected')",
  'rejected'       => "SELECT COUNT(*) FROM requests WHERE status='Rejected'",
  'today_requests' => "SELECT COUNT(*) FROM requests WHERE DATE(submitted_at)=CURDATE()",
  'today_revenue'  => "SELECT SUM(amount) FROM payments WHERE DATE(payment_date)=CURDATE()",
  'wait_payment'   => "SELECT COUNT(*) FROM requests WHERE status='Waiting for Payment'",
  'pending_approval'=> "SELECT COUNT(*) FROM requests WHERE status='Waiting for Admin Approval'",
];
foreach ($qs as $k => $q) $stats[$k] = $pdo->query($q)->fetchColumn();

// Recent activity
$recentLogs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 12")->fetchAll();

// By type
$byType = $pdo->query("SELECT request_type, COUNT(*) AS cnt FROM requests GROUP BY request_type")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Super Admin Dashboard – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('dashboard', 'Super Admin'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:#7c3aed">Super Admin</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="page-header-bar mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <h1 class="page-title" style="color:#7c3aed">Super Admin</h1>
        <div class="text-muted small">System overview, finance signals, and staff shortcuts · <?= date('g:i A') ?></div>
      </div>
      <div class="d-flex gap-2">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-globe2 me-1"></i>Student portal</a>
        <button type="button" class="dark-toggle d-none d-xl-flex" onclick="toggleDark()" aria-label="Toggle theme"><i class="bi bi-moon-fill"></i></button>
      </div>
    </div>
  </div>

  <div class="workflow-strip mb-4">
    <span class="workflow-strip__item done"><i class="bi bi-speedometer2"></i> Control room</span>
    <span class="workflow-strip__arrow bi bi-chevron-right"></span>
    <span class="workflow-strip__item active"><i class="bi bi-graph-up-arrow"></i> Insights</span>
    <span class="workflow-strip__arrow bi bi-chevron-right"></span>
    <span class="workflow-strip__item"><i class="bi bi-sliders"></i> Configuration</span>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard($stats['total_users'],'Staff accounts','bi-people-fill','#7c3aed','users.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up fade-up-1"><?= statCard($stats['total_requests'],'Total requests','bi-clipboard-data-fill','#0b3d91','../admin/requests.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up fade-up-2"><?= statCard($stats['claimed_total'],'Claimed IDs','bi-bag-check-fill','#198754') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up fade-up-3"><?= statCard($stats['pending'],'Pipeline (active)','bi-hourglass-split','#fd7e14') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard('₱'.number_format((float)($stats['total_paid']??0),2),'Lifetime payments','bi-cash-stack','#6f42c1','../cashier/payments.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard($stats['today_requests'],'Today — requests','bi-calendar-check','#0d6efd') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard('₱'.number_format((float)($stats['today_revenue']??0),2),'Today — revenue','bi-coin','#198754','../cashier/payments.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard($stats['wait_payment'],'Awaiting cashier','bi-cash-coin','#f59e0b','../cashier/dashboard.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard($stats['pending_approval'],'Admin approval queue','bi-person-gear','#0d6efd','../admin/processing.php') ?></div>
    <div class="col-6 col-md-4 col-xl fade-up"><?= statCard($stats['rejected'],'Rejected','bi-x-circle-fill','#dc3545','../admin/requests.php?status=Rejected') ?></div>
  </div>

  <div class="row g-4">

    <!-- Quick Actions -->
    <div class="col-lg-4">
      <div class="card p-3 mb-3 fade-up">
        <div class="fw-bold mb-3 fs-6"><i class="bi bi-lightning-charge-fill me-2" style="color:#7c3aed"></i>Shortcuts</div>
        <div class="d-grid gap-2">
          <a href="../cashier/dashboard.php" class="btn btn-outline-warning text-start"><i class="bi bi-cash-stack me-2"></i>Payment monitoring</a>
          <a href="users.php" class="btn btn-outline-primary text-start"><i class="bi bi-people me-2"></i>Staff accounts</a>
          <a href="../admin/analytics.php" class="btn btn-outline-success text-start"><i class="bi bi-graph-up-arrow me-2"></i>Reports & analytics</a>
          <a href="logs.php" class="btn btn-outline-secondary text-start"><i class="bi bi-journal-text me-2"></i>Activity logs</a>
          <a href="settings.php" class="btn btn-outline-secondary text-start"><i class="bi bi-sliders me-2"></i>System settings</a>
          <a href="../admin/requests.php" class="btn btn-outline-secondary text-start"><i class="bi bi-list-ul me-2"></i>All ID requests</a>
        </div>
      </div>

      <!-- Requests by Type -->
      <div class="card p-3 fade-up">
        <div class="fw-bold mb-3 fs-6"><i class="bi bi-pie-chart-fill me-2" style="color:#0b3d91"></i>Requests by Type</div>
        <?php
        $typeColors2 = ['Normal'=>['bg-success','#198754'],'Scholar'=>['bg-primary','#0d6efd'],'Rush'=>['bg-danger','#dc3545'],'Lost'=>['bg-warning','#fd7e14']];
        foreach ($byType as $t):
          [$cls,$color] = $typeColors2[$t['request_type']] ?? ['bg-secondary','#adb5bd'];
          $pct = $stats['total_requests'] ? round($t['cnt']/$stats['total_requests']*100) : 0;
        ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between mb-1">
            <span class="badge <?= $cls ?> <?= $t['request_type']==='Lost'?'text-dark':'' ?>"><?= $t['request_type'] ?></span>
            <span class="fw-bold" style="font-size:13px"><?= $t['cnt'] ?> <span class="text-muted fw-normal">(<?= $pct ?>%)</span></span>
          </div>
          <div class="progress" style="height:6px">
            <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Recent Activity Log -->
    <div class="col-lg-8">
      <div class="card fade-up">
        <div class="card-header d-flex justify-content-between align-items-center">
          <strong><i class="bi bi-activity me-2"></i>Recent System Activity</strong>
          <a href="logs.php" class="btn btn-sm btn-outline-secondary">View All</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead><tr><th>User</th><th>Role</th><th>Action</th><th>Module</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($recentLogs as $log): ?>
            <tr>
              <td class="fw-semibold" style="font-size:12px"><?= htmlspecialchars($log['user_name']) ?></td>
              <td><span class="badge bg-secondary" style="font-size:9px"><?= htmlspecialchars($log['user_role']) ?></span></td>
              <td style="font-size:12px;max-width:200px">
                <?= htmlspecialchars($log['action']) ?>
                <?php if ($log['details']): ?>
                <div class="text-muted" style="font-size:10px"><?= htmlspecialchars(substr($log['details'],0,60)) ?>…</div>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-light text-dark border" style="font-size:9px"><?= htmlspecialchars($log['module']??'–') ?></span></td>
              <td class="text-muted" style="font-size:11px;white-space:nowrap"><?= date('M j g:i A', strtotime($log['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$recentLogs): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No activity yet</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>startStatRefresh('../api/get_stats.php', 30000);</script>
</body>
</html>
