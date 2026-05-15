<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Cashier']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$page    = max(1,(int)($_GET['page']??1));
$perPage = 25;
$offset  = ($page-1)*$perPage;
$search  = trim($_GET['search']??'');
$fDate   = $_GET['date']??'';

$where = ['1=1']; $params = [];
if ($search) {
    $s = "%$search%";
    $where[] = "(p.receipt_number LIKE ? OR r.first_name LIKE ? OR r.last_name LIKE ? OR r.reference_number LIKE ?)";
    $params = [$s,$s,$s,$s];
}
if ($fDate) { $where[] = "DATE(p.payment_date)=?"; $params[] = $fDate; }
$wc = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM payments p JOIN requests r ON p.request_id=r.id WHERE $wc");
$total->execute($params); $total = $total->fetchColumn();

$payments = $pdo->prepare("SELECT p.*, r.first_name, r.last_name, r.reference_number,
    r.student_id, r.request_type, r.course, u.full_name AS cashier_name
    FROM payments p
    JOIN requests r ON p.request_id=r.id
    JOIN users u ON p.cashier_id=u.id
    WHERE $wc ORDER BY p.payment_date DESC LIMIT $perPage OFFSET $offset");
$payments->execute($params); $payments = $payments->fetchAll();

$pages = max(1, ceil($total/$perPage));

// Summary stats
$todayTotal  = $pdo->query("SELECT SUM(amount) FROM payments WHERE DATE(payment_date)=CURDATE()")->fetchColumn();
$monthTotal  = $pdo->query("SELECT SUM(amount) FROM payments WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetchColumn();
$allTotal    = $pdo->query("SELECT SUM(amount) FROM payments")->fetchColumn();
$todayCount  = $pdo->query("SELECT COUNT(*) FROM payments WHERE DATE(payment_date)=CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payment History – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('payments', $_SESSION['role']); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Payment History</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="page-title">🧾 Payment History</h1>
    <div class="text-muted small"><?= number_format($total) ?> total payment record(s)</div></div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-3 fade-up"><?= statCard('₱'.number_format($todayTotal??0,2),'Today\'s Collection','bi-cash-coin','#198754') ?></div>
    <div class="col-md-3 fade-up fade-up-1"><?= statCard($todayCount,'Today\'s Count','bi-receipt','#0d6efd') ?></div>
    <div class="col-md-3 fade-up fade-up-2"><?= statCard('₱'.number_format($monthTotal??0,2),'This Month','bi-calendar-month','#fd7e14') ?></div>
    <div class="col-md-3 fade-up fade-up-3"><?= statCard('₱'.number_format($allTotal??0,2),'All Time','bi-bank','#6f42c1') ?></div>
  </div>

  <!-- Filters -->
  <div class="card mb-4 fade-up">
    <div class="card-body">
      <form method="GET" class="filter-bar">
        <input type="text" name="search" class="form-control" placeholder="🔍 Receipt, student name, reference #…"
               value="<?= htmlspecialchars($search) ?>" style="flex:2;min-width:200px">
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($fDate) ?>" style="max-width:180px">
        <button type="submit" class="btn btn-gc-primary"><i class="bi bi-filter me-1"></i>Filter</button>
        <a href="payments.php" class="btn btn-outline-secondary">Clear</a>
      </form>
    </div>
  </div>

  <!-- Payments Table -->
  <div class="card fade-up">
    <div class="table-responsive">
      <?php if (count($payments)): ?>
      <table class="table table-hover mb-0" id="paymentsTable">
        <thead>
          <tr>
            <th>Receipt #</th><th>Ref #</th><th>Student</th>
            <th>Type</th><th>Amount</th><th>Cashier</th><th>Date & Time</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
        <tr>
          <td><code><?= htmlspecialchars($p['receipt_number']) ?></code></td>
          <td><code style="font-size:11px"><?= htmlspecialchars($p['reference_number']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?></div>
            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($p['student_id']) ?></div>
          </td>
          <td><?= typeBadge($p['request_type']) ?></td>
          <td class="fw-bold text-success">₱<?= number_format($p['amount'],2) ?></td>
          <td class="text-muted" style="font-size:13px"><?= htmlspecialchars($p['cashier_name']) ?></td>
          <td class="text-muted" style="font-size:12px;white-space:nowrap">
            <?= date('M j, Y', strtotime($p['payment_date'])) ?><br>
            <span style="font-size:11px"><?= date('g:i A', strtotime($p['payment_date'])) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-receipt fs-1 d-block mb-2"></i>
        <strong>No payments found</strong>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-center gap-1 flex-wrap">
      <?php for ($p=1; $p<=$pages; $p++): ?>
      <a href="?page=<?= $p ?><?= $search?"&search=".urlencode($search):'' ?><?= $fDate?"&date=$fDate":'' ?>"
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
