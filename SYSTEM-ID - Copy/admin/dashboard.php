<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

// Stats
$s = [];
$queries = [
  'total'            => "SELECT COUNT(*) FROM requests",
  'submitted'        => "SELECT COUNT(*) FROM requests WHERE status='Submitted'",
  'waiting_payment'  => "SELECT COUNT(*) FROM requests WHERE status='Waiting for Payment'",
  'pending_approval' => "SELECT COUNT(*) FROM requests WHERE status='Waiting for Admin Approval'",
  'printing'         => "SELECT COUNT(*) FROM requests WHERE status='Printing Queue'",
  'ready'            => "SELECT COUNT(*) FROM requests WHERE status='Ready for Release'",
  'claimed_today'    => "SELECT COUNT(*) FROM requests WHERE status='Claimed' AND DATE(claimed_at)=CURDATE()",
  'rejected'         => "SELECT COUNT(*) FROM requests WHERE status='Rejected'",
  'rush_active'      => "SELECT COUNT(*) FROM requests WHERE request_type='Rush' AND status NOT IN ('Claimed','Rejected')",
  'approved_wait'   => "SELECT COUNT(*) FROM requests WHERE " . printBatchReadyWhereSQL(),
];
foreach ($queries as $k => $q) $s[$k] = $pdo->query($q)->fetchColumn();

// Same pipeline list as Approval queue page (preview on dashboard)
$ap = approvalPipelineWhereSQL();
$priority = $pdo->query("SELECT * FROM requests WHERE $ap ORDER BY " . approvalPipelineOrderSQL() . " LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('dashboard', $_SESSION['role']); ?>
<div class="main-content">

  <!-- Topbar (mobile) -->
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Admin Dashboard</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="page-header-bar">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <h1 class="page-title">Operations dashboard</h1>
        <div class="text-muted small">
          Signed in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> · <?= date('l, F j, Y') ?>
          · <span class="live-pulse">Live counters</span>
        </div>
      </div>
      <div class="d-flex gap-2 align-items-center">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-globe2 me-1"></i>Student portal</a>
        <button type="button" class="dark-toggle d-none d-xl-flex" onclick="toggleDark()" aria-label="Toggle theme"><i class="bi bi-moon-fill"></i></button>
      </div>
    </div>
  </div>


  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl fade-up fade-up-1"><?= statCard('<span id="stat-pending_approval">'.$s['pending_approval'].'</span>','Pending Approval','bi-person-gear','#0d6efd','requests.php?status=Waiting+for+Admin+Approval') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up fade-up-2"><?= statCard('<span id="stat-waiting_payment">'.$s['waiting_payment'].'</span>','Waiting Payment','bi-cash-coin','#f59e0b','requests.php?status=Waiting+for+Payment') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up fade-up-3"><?= statCard('<span id="stat-printing">'.$s['printing'].'</span>','In Print Queue','bi-printer-fill','#6f42c1','queue.php') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up fade-up-4"><?= statCard('<span id="stat-ready">'.$s['ready'].'</span>','Ready for Release','bi-box-seam-fill','#fd7e14','release.php') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up"><?= statCard('<span id="stat-claimed_today">'.$s['claimed_today'].'</span>','Claimed Today','bi-bag-check-fill','#198754') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up"><?= statCard('<span id="stat-rush_active">'.$s['rush_active'].'</span>','Active Rush','bi-lightning-fill','#dc3545','requests.php?type=Rush') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up"><?= statCard('<span id="stat-total">'.$s['total'].'</span>','Total Requests','bi-clipboard-data-fill','#0b3d91','requests.php') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up"><?= statCard('<span id="stat-approved_wait">'.$s['approved_wait'].'</span>','Handang i-batch','bi-patch-check-fill','#6610f2','queue.php') ?></div>
    <div class="col-6 col-md-3 col-xl fade-up"><?= statCard('<span id="stat-rejected">'.$s['rejected'].'</span>','Rejected','bi-x-circle-fill','#adb5bd','requests.php?status=Rejected') ?></div>
  </div>

  <!-- Priority Queue -->
  <div class="card mb-4 fade-up">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <strong>Approval Pipeline Preview</strong>
      </div>
      <div class="d-flex gap-2">
        <span class="live-pulse">Auto-refresh</span>
        <a href="requests.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0 data-table">
        <thead>
          <tr>
            <th>Queue</th><th>Stage</th><th>Ref #</th><th>Student</th><th>Course</th>
            <th>Type</th><th>Payment</th><th>Submitted</th><th></th>
          </tr>
        </thead>
        <tbody id="priorityQueue">
        <?php if (count($priority)): ?>
        <?php foreach ($priority as $r): ?>
        <tr data-req-id="<?= (int)$r['id'] ?>">
          <td><?php if (!empty($r['queue_number'])): ?><span class="badge rounded-pill bg-secondary queue-badge"><?= htmlspecialchars($r['queue_number']) ?></span><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
          <td style="max-width:140px"><?= statusBadge($r['status']) ?></td>
          <td><code><?= htmlspecialchars($r['reference_number']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($r['student_id']) ?></div>
          </td>
          <td class="text-muted" style="font-size:12px"><?= htmlspecialchars($r['course']) ?></td>
          <td><?= typeBadge($r['request_type']) ?></td>
          <td>
            <?php if ($r['payment_status'] === 'Paid'): ?>
              <span class="badge bg-success">Paid</span>
            <?php elseif ($r['payment_status'] === 'Pending'): ?>
              <span class="badge bg-warning text-dark">Pending</span>
            <?php else: ?>
              <span class="badge bg-secondary">N/A</span>
            <?php endif; ?>
          </td>
          <td class="text-muted" style="font-size:12px"><?= date('M j, Y g:i A', strtotime($r['submitted_at'])) ?></td>
          <td><a href="view_request.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-gc-primary">Review</a></td>
        </tr>
        <?php endforeach; ?>
        <?php else: ?>
        <tr><td colspan="9" class="text-center py-5 text-muted">
          <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
          <strong>No active requests in the pipeline.</strong>
        </td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card glass-card p-3 text-center h-100">
        <i class="bi bi-printer-fill text-purple fs-1 mb-2" style="color:#6f42c1"></i>
        <div class="fw-bold mb-1">Print Queue</div>
        <p class="text-muted small mb-3"><?= $s['printing'] ?> IDs waiting to be printed</p>
        <a href="queue.php" class="btn btn-outline-secondary btn-sm">Open Queue</a>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card glass-card p-3 text-center h-100">
        <i class="bi bi-box-seam-fill fs-1 mb-2" style="color:#fd7e14"></i>
        <div class="fw-bold mb-1">Release Desk</div>
        <p class="text-muted small mb-3"><?= $s['ready'] ?> IDs ready for student pickup</p>
        <a href="release.php" class="btn btn-outline-secondary btn-sm">Open Release</a>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card glass-card p-3 text-center h-100">
        <i class="bi bi-ui-checks-grid fs-1 mb-2" style="color:#0d6efd"></i>
        <div class="fw-bold mb-1">Approval queue</div>
        <p class="text-muted small mb-3">Clear pending reviews before batching and printing.</p>
        <a href="processing.php" class="btn btn-outline-secondary btn-sm">Open approval queue</a>
      </div>
    </div>
  </div>

</div><!-- /main-content -->
</div><!-- /layout-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
startStatRefresh('../api/get_stats.php', 30000);

function esc(s) {
  const d = document.createElement('div');
  d.textContent = s ?? '';
  return d.innerHTML;
}

function stageBadgeHtml(status) {
  const s = status || '';
  if (s === 'Waiting for Payment') return '<span class="badge bg-warning text-dark">' + esc(s) + '</span>';
  if (s === 'Payment Confirmed') return '<span class="badge bg-info text-dark">' + esc(s) + '</span>';
  if (s === 'Submitted') return '<span class="badge bg-secondary">' + esc(s) + '</span>';
  if (s === 'Waiting for Admin Approval') return '<span class="badge bg-primary">' + esc(s) + '</span>';
  return '<span class="badge bg-secondary">' + esc(s) + '</span>';
}

async function refreshPriorityQueue() {
  const tb = document.getElementById('priorityQueue');
  if (!tb) return;
  try {
    const data = await ajaxGet('../api/get_priority_queue.php');
    if (!data.success || !data.rows) return;
    if (!data.rows.length) {
      tb.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No requests in pipeline.</td></tr>';
      return;
    }
    tb.innerHTML = data.rows.map(r => {
      const q = r.queue_number
        ? `<span class="badge rounded-pill bg-secondary queue-badge">${esc(r.queue_number)}</span>`
        : '<span class="text-muted small">—</span>';
      const st = stageBadgeHtml(r.status);
      const pay = r.payment_status === 'Paid'
        ? '<span class="badge bg-success">Paid</span>'
        : (r.payment_status === 'Pending'
          ? '<span class="badge bg-warning text-dark">Pending</span>'
          : '<span class="badge bg-secondary">N/A</span>');
      const typeBadgeCls = r.request_type === 'Lost' ? 'bg-warning text-dark'
        : ('bg-' + ({ Rush: 'danger', Scholar: 'primary', Normal: 'success' }[r.request_type] || 'secondary'));
      return `<tr data-req-id="${r.id}"><td>${q}</td><td style="max-width:140px">${st}</td><td><code>${esc(r.reference_number)}</code></td>
        <td><div class="fw-semibold">${esc(r.first_name + ' ' + r.last_name)}</div>
        <div class="text-muted" style="font-size:11px">${esc(r.student_id)}</div></td>
        <td class="text-muted" style="font-size:12px">${esc(r.course)}</td>
        <td><span class="badge ${typeBadgeCls}">${esc(r.request_type)}</span></td>
        <td>${pay}</td>
        <td class="text-muted" style="font-size:12px">${esc(new Date(r.submitted_at.replace(' ', 'T')).toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }))}</td>
        <td><a href="view_request.php?id=${r.id}" class="btn btn-sm btn-gc-primary">Review</a></td></tr>`;
    }).join('');
  } catch (e) {}
}
setInterval(refreshPriorityQueue, 25000);
</script>
</body>
</html>
