<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

// Filters
$where = ['1=1']; $params = [];
$search = trim($_GET['search'] ?? '');
$fType  = $_GET['type']   ?? '';
$fStat  = $_GET['status'] ?? '';
$fDate  = $_GET['date']   ?? '';

if ($search !== '') {
    $s = "%$search%";
    $where[] = "(reference_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR student_id LIKE ? OR email LIKE ?)";
    $params = array_merge($params, [$s,$s,$s,$s,$s]);
}
if ($fType) { $where[] = "request_type=?"; $params[] = $fType; }
if ($fStat) { $where[] = "status=?"; $params[] = $fStat; }
if ($fDate) { $where[] = "DATE(submitted_at)=?"; $params[] = $fDate; }

$wc = implode(' AND ', $where);
$stmt = $pdo->prepare("SELECT * FROM requests WHERE $wc ORDER BY " . requestPrioritySQL() . ", submitted_at DESC");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$statuses = ['Submitted','Waiting for Payment','Payment Confirmed','Waiting for Admin Approval','Approved','Printing Queue','Ready for Release','Claimed','Rejected'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>All Requests – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('requests'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">All Requests</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
      <h1 class="page-title">📄 All Requests</h1>
      <div class="text-muted small"><?= count($requests) ?> result(s) found</div>
    </div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <!-- Filters -->
  <div class="card mb-4 fade-up">
    <div class="card-body">
      <form method="GET" action="" class="filter-bar">
        <input type="text" name="search" class="form-control" placeholder="🔍 Name, Ref #, Student ID, Email…" value="<?= htmlspecialchars($search) ?>" style="min-width:200px;flex:2">
        <select name="type" class="form-select" style="max-width:160px">
          <option value="">All Types</option>
          <?php foreach (['Normal','Scholar','Rush','Lost'] as $t): ?>
          <option <?= $fType===$t?'selected':'' ?> value="<?= $t ?>"><?= $t ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="form-select" style="max-width:220px">
          <option value="">All Statuses</option>
          <?php foreach ($statuses as $st): ?>
          <option <?= $fStat===$st?'selected':'' ?> value="<?= htmlspecialchars($st) ?>"><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($fDate) ?>" style="max-width:170px">
        <button type="submit" class="btn btn-gc-primary"><i class="bi bi-filter me-1"></i>Filter</button>
        <a href="requests.php" class="btn btn-outline-secondary">Clear</a>
      </form>
    </div>
  </div>

  <!-- Table -->
  <div class="card fade-up">
    <div class="table-responsive">
      <?php if (count($requests)): ?>
      <table class="table table-hover mb-0 data-table" id="requestsTable">
        <thead>
          <tr>
            <th>Queue</th><th>Ref #</th><th>Student ID</th><th>Name</th><th>Course</th>
            <th>Type</th><th>Status</th><th>Submitted</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
        <tr>
          <td><?php if (!empty($r['queue_number'])): ?><span class="badge rounded-pill bg-secondary queue-badge"><?= htmlspecialchars($r['queue_number']) ?></span><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
          <td><code><?= htmlspecialchars($r['reference_number']) ?></code></td>
          <td><code style="font-size:11px"><?= htmlspecialchars($r['student_id']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($r['email']) ?></div>
          </td>
          <td style="font-size:12px;max-width:160px"><?= htmlspecialchars($r['course']) ?><br>
            <span class="text-muted"><?= htmlspecialchars($r['year_level'].' – Sec '.$r['section']) ?></span></td>
          <td><?= typeBadge($r['request_type']) ?></td>
          <td><?= statusBadge($r['status']) ?></td>
          <td class="text-muted" style="font-size:12px;white-space:nowrap"><?= date('M j, Y', strtotime($r['submitted_at'])) ?></td>
          <td>
            <div class="d-flex gap-1">
              <a href="view_request.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-gc-primary" data-bs-toggle="tooltip" title="View & Action"><i class="bi bi-eye"></i></a>
              <?php if (in_array($r['status'], ['Approved','Printing Queue'])): ?>
              <a href="print_id.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Print ID"><i class="bi bi-printer"></i></a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-search fs-1 d-block mb-2"></i>
        <strong>No requests found</strong><br>
        <small>Try adjusting your filters</small>
      </div>
      <?php endif; ?>
    </div>
    <?php if (count($requests)): ?>
    <div class="card-footer text-muted small d-flex justify-content-between">
      <span><?= count($requests) ?> request(s) shown</span>
      <span>Export: <a href="#" onclick="exportTable()" class="text-decoration-none"><i class="bi bi-download me-1"></i>CSV</a></span>
    </div>
    <?php endif; ?>
  </div>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
function exportTable() {
  const rows = document.querySelectorAll('#requestsTable tbody tr');
  const heads = [...document.querySelectorAll('#requestsTable thead th')].map(h => h.textContent.trim()).slice(0,-1);
  let csv = heads.join(',') + '\n';
  rows.forEach(r => {
    const cells = [...r.querySelectorAll('td')].slice(0,-1).map(c => '"' + c.textContent.replace(/"/g,'""').trim() + '"');
    csv += cells.join(',') + '\n';
  });
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download = 'requests_' + new Date().toISOString().slice(0,10) + '.csv';
  a.click();
}
</script>
</body>
</html>
