<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

// Optional filter: Normal | Scholar | Rush | Lost
$fTypeParam = '';
if (!empty($_GET['type']) && in_array($_GET['type'], ['Normal', 'Scholar', 'Rush', 'Lost'], true)) {
    $fTypeParam = $_GET['type'];
}

// Lahat ng request na papasok sa approval pipeline (may priority pa rin by type)
$apWhere = approvalPipelineWhereSQL();
$sqlPending = "SELECT * FROM requests WHERE $apWhere";
$paramsPending = [];
if ($fTypeParam !== '') {
    $sqlPending .= ' AND request_type = ?';
    $paramsPending[] = $fTypeParam;
}
$sqlPending .= ' ORDER BY ' . approvalPipelineOrderSQL();
$stmt = $pdo->prepare($sqlPending);
$stmt->execute($paramsPending);
$pending = $stmt->fetchAll();

// Bilang per type (sa buong pipeline, hindi lang "Waiting for Admin Approval")
$sqlCounts = "SELECT request_type, COUNT(*) AS cnt FROM requests WHERE $apWhere GROUP BY request_type";
$counts = $pdo->query($sqlCounts)->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Processing Queue – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('processing'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Processing Queue</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
      <h1 class="page-title">Approval Queue</h1>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <span class="live-pulse">30s refresh</span>
      <button type="button" class="dark-toggle d-none d-xl-flex" onclick="toggleDark()" aria-label="Toggle theme"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>


  <!-- Filter by request type -->
  <form method="get" class="card mb-3 p-3 fade-up">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="fw-semibold small text-muted me-1"><i class="bi bi-funnel me-1"></i>Filter by type</span>
      <?php
      $types = ['' => 'All types', 'Rush' => 'Rush', 'Scholar' => 'Scholar', 'Lost' => 'Lost', 'Normal' => 'Normal'];
      foreach ($types as $val => $lab):
      ?>
      <?php if ($val === ''): ?>
      <a href="processing.php" class="btn btn-sm <?= $fTypeParam === '' ? 'btn-gc-primary' : 'btn-outline-secondary' ?>"><?= $lab ?></a>
      <?php else: ?>
      <a href="processing.php?type=<?= urlencode($val) ?>" class="btn btn-sm <?= $fTypeParam === $val ? 'btn-gc-primary' : 'btn-outline-secondary' ?>"><?= $lab ?></a>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </form>

  <!-- Priority Counters -->
  <div class="row g-3 mb-4">
    <?php
    $pTypes = [
      ['Rush',   'bi-lightning-fill','#dc3545'],
      ['Scholar','bi-mortarboard-fill','#0d6efd'],
      ['Lost',   'bi-question-circle-fill','#fd7e14'],
      ['Normal', 'bi-file-earmark-fill','#198754'],
    ];
    foreach ($pTypes as [$t,$icon,$color]):
    ?>
    <div class="col-6 col-md-3 fade-up">
      <?= statCard('<span class="fw-black">' . ($counts[$t] ?? 0) . '</span>', "$t Pending", $icon, $color) ?>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Processing Table (single source of truth) -->
  <div class="card fade-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <strong><i class="bi bi-inboxes me-2"></i>Approval Pipeline</strong>
      </div>
      <span class="badge bg-primary"><?= count($pending) ?> in pipeline</span>
    </div>
    <div class="table-responsive">
      <?php if (count($pending)): ?>
      <table class="table table-hover mb-0 data-table" id="processingTable">
        <thead>
          <tr>
            <th>Queue</th><th>Priority</th><th>Stage</th><th>Ref #</th><th>Student</th><th>Course</th>
            <th>Type</th><th>Payment</th><th>Submitted</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($pending as $i => $r): ?>
        <tr class="<?= $r['request_type']==='Rush'?'table-danger bg-opacity-10':($r['request_type']==='Scholar'?'table-primary bg-opacity-10':'') ?>">
          <td><?php if (!empty($r['queue_number'])): ?><span class="badge rounded-pill bg-secondary queue-badge"><?= htmlspecialchars($r['queue_number']) ?></span><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
          <td>
            <div class="fw-black" style="font-size:18px;color:<?= $r['request_type']==='Rush'?'#dc3545':($r['request_type']==='Scholar'?'#0d6efd':'#adb5bd') ?>">
              #<?= $i+1 ?>
            </div>
            <?= priorityIndicator($r['request_type']) ?>
          </td>
          <td style="max-width:140px"><?= statusBadge($r['status']) ?></td>
          <td><code><?= htmlspecialchars($r['reference_number']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($r['student_id']) ?></div>
          </td>
          <td style="font-size:12px;max-width:150px"><?= htmlspecialchars($r['course']) ?><br>
            <span class="text-muted"><?= htmlspecialchars($r['year_level'].' – Sec '.$r['section']) ?></span></td>
          <td><?= typeBadge($r['request_type']) ?></td>
          <td>
            <?php if ($r['payment_status'] === 'Paid'): ?>
            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Paid</span>
            <?php elseif ($r['payment_status'] === 'Pending'): ?>
            <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Pending</span>
            <?php else: ?>
            <span class="badge bg-secondary">N/A</span>
            <?php endif; ?>
          </td>
          <td class="text-muted" style="font-size:12px;white-space:nowrap">
            <?= date('M j, Y', strtotime($r['submitted_at'])) ?><br>
            <span style="font-size:10px"><?= date('g:i A', strtotime($r['submitted_at'])) ?></span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <a href="view_request.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-gc-primary">
                <i class="bi bi-eye me-1"></i>Review
              </a>
              <?php if ($r['profile_picture']): ?>
              <a href="../uploads/profiles/<?= htmlspecialchars($r['profile_picture']) ?>"
                 target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="View Photo">
                <i class="bi bi-camera"></i>
              </a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="text-center py-5 text-muted px-3">
        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
        <h5 class="fw-bold">No requests in pipeline</h5>
        <a href="requests.php" class="btn btn-sm btn-outline-primary me-1">All Requests</a>
        <a href="../cashier/dashboard.php" class="btn btn-sm btn-outline-secondary">Cashier Window</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// Auto-refresh every 30 seconds
setTimeout(() => location.reload(), 30000);
</script>
</body>
</html>
