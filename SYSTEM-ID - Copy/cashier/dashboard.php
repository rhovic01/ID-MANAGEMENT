<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Cashier']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$rushFee = (float)getSetting($pdo,'rush_fee','250');
$lostFee = (float)getSetting($pdo,'lost_fee','300');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_payment') {
    $u      = currentUser();
    $rid    = (int)$_POST['request_id'];
    $amount = (float)$_POST['amount'];
    $receipt = 'OR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), 6));

    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare("SELECT * FROM requests WHERE id=? AND payment_status='Pending' AND request_type IN ('Rush','Lost')");
        $chk->execute([$rid]); $rq = $chk->fetch();
        if (!$rq) throw new Exception('Request not found, already paid, or not eligible for cashier payment.');

        $pdo->prepare("UPDATE requests SET status='Waiting for Admin Approval', payment_status='Paid' WHERE id=?")
            ->execute([$rid]);
        $pdo->prepare("INSERT INTO payments (request_id,receipt_number,amount,cashier_id) VALUES (?,?,?,?)")
            ->execute([$rid, $receipt, $amount, $_SESSION['user_id']]);

        assignRequestQueueNumber($pdo, $rid);

        // Notify
        $notif = "Hello {$rq['first_name']} {$rq['last_name']}, payment of ₱" . number_format($amount,2) .
                 " for your ID request {$rq['reference_number']} has been CONFIRMED!\nReceipt: $receipt\nForwarded to Admin for processing.";
        queueNotification($pdo, $rid, 'System', 'Payment Confirmed', $notif, $rq['email'], $rq['mobile_number'], $u['id']);

        logActivity($pdo, $u['id'], $u['name'], $u['role'],
            "Payment Confirmed: $receipt (₱".number_format($amount,2).")", 'Cashier', $rid, $rq['reference_number']);
        $pdo->commit();
        $msg = ['success', "✅ Payment confirmed! Receipt: <strong>$receipt</strong> — Request forwarded to Admin."];
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = ['danger', '❌ ' . $e->getMessage()];
    }
}

// Search
$searchRef    = trim($_GET['search'] ?? '');
$searchResult = null;
if ($searchRef) {
    $s = $pdo->prepare("SELECT * FROM requests WHERE reference_number=?");
    $s->execute([$searchRef]); $searchResult = $s->fetch();
}

// Pending payment queue (Rush + Lost only, cashier handles)
$pending = $pdo->query("SELECT * FROM requests WHERE payment_status='Pending'
    AND status='Waiting for Payment' AND request_type IN ('Rush','Lost')
    ORDER BY CASE request_type WHEN 'Rush' THEN 1 ELSE 2 END, submitted_at ASC")->fetchAll();

// Today's confirmed payments
$todayPaid = $pdo->query("SELECT p.*, r.first_name, r.last_name, r.reference_number, r.request_type
    FROM payments p JOIN requests r ON p.request_id=r.id
    WHERE DATE(p.payment_date)=CURDATE() ORDER BY p.payment_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Cashier Window – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('dashboard', $_SESSION['role']); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Cashier Window</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="page-header-bar mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <h1 class="page-title">Cashier desk</h1>
        <div class="text-muted small">Rush and Lost ID payments · Receipts are generated automatically</div>
      </div>
      <div class="d-flex gap-2 align-items-center">
        <div class="d-none d-md-flex gap-2">
          <div class="card px-3 py-2 text-center border-0 shadow-sm" style="min-width:88px;border-top:3px solid #dc3545 !important">
            <div class="fw-bold text-danger">₱<?= number_format($rushFee,0) ?></div>
            <div class="text-muted" style="font-size:10px">Rush</div>
          </div>
          <div class="card px-3 py-2 text-center border-0 shadow-sm" style="min-width:88px;border-top:3px solid #fd7e14 !important">
            <div class="fw-bold" style="color:#fd7e14">₱<?= number_format($lostFee,0) ?></div>
            <div class="text-muted" style="font-size:10px">Lost</div>
          </div>
        </div>
        <button type="button" class="dark-toggle d-none d-xl-flex" onclick="toggleDark()" aria-label="Toggle theme"><i class="bi bi-moon-fill"></i></button>
      </div>
    </div>
  </div>

  <div class="workflow-strip mb-4">
    <span class="workflow-strip__item done"><i class="bi bi-person-plus"></i> Application</span>
    <span class="workflow-strip__arrow bi bi-chevron-right"></span>
    <span class="workflow-strip__item active"><i class="bi bi-cash"></i> Payment desk</span>
    <span class="workflow-strip__arrow bi bi-chevron-right"></span>
    <span class="workflow-strip__item"><i class="bi bi-person-gear"></i> Admin approval</span>
    <span class="workflow-strip__arrow bi bi-chevron-right"></span>
    <span class="workflow-strip__item"><i class="bi bi-printer"></i> Print & release</span>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?> d-flex align-items-center gap-2 mb-3 fade-up" data-auto-dismiss>
    <i class="bi bi-<?= $msg[0]==='success'?'check-circle-fill':'x-circle-fill' ?>"></i>
    <span><?= $msg[1] ?></span>
  </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Left: Search & Confirm -->
    <div class="col-lg-7">

      <!-- Search Box -->
      <div class="card glass-card p-4 mb-4 fade-up">
        <div class="fw-bold mb-3 fs-6"><i class="bi bi-search me-2"></i>Search by Reference Number</div>
        <form method="GET" action="" class="d-flex gap-2 mb-0">
          <input type="text" name="search" class="form-control" id="refInput"
                 placeholder="e.g. RID-2026-0001" value="<?= htmlspecialchars($searchRef) ?>" required
                 style="font-family:monospace;font-size:15px;font-weight:700;letter-spacing:1px">
          <button type="submit" class="btn btn-gc-primary px-4"><i class="bi bi-search me-1"></i>Search</button>
          <?php if ($searchRef): ?>
          <a href="dashboard.php" class="btn btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Search Result -->
      <?php if ($searchRef): ?>
      <?php if ($searchResult): ?>
      <div class="card fade-up mb-4" style="border-top:3px solid <?= $searchResult['payment_status']==='Paid'?'#198754':'#fd7e14' ?>">
        <div class="card-header d-flex align-items-center gap-2">
          <i class="bi bi-<?= $searchResult['payment_status']==='Paid'?'check-circle-fill text-success':'person-fill text-warning' ?> fs-5"></i>
          <strong>Request Found</strong>
          <?= statusBadge($searchResult['status']) ?>
        </div>
        <div class="card-body">
          <div class="row g-3 mb-3">
            <div class="col-6">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Student Name</div>
              <div class="fw-bold fs-6"><?= htmlspecialchars($searchResult['first_name'].' '.$searchResult['last_name']) ?></div>
            </div>
            <div class="col-6">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Student ID</div>
              <code class="fs-6"><?= htmlspecialchars($searchResult['student_id']) ?></code>
            </div>
            <div class="col-6">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Request Type</div>
              <?= typeBadge($searchResult['request_type']) ?>
            </div>
            <div class="col-6">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Payment Status</div>
              <span class="badge bg-<?= $searchResult['payment_status']==='Paid'?'success':($searchResult['payment_status']==='Pending'?'warning text-dark':'secondary') ?>">
                <?= $searchResult['payment_status'] ?>
              </span>
            </div>
            <div class="col-12">
              <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Course / Year</div>
              <div style="font-size:13px"><?= htmlspecialchars($searchResult['course']) ?> — <?= htmlspecialchars($searchResult['year_level']) ?></div>
            </div>
          </div>

          <?php if (!in_array($searchResult['request_type'], ['Rush','Lost'])): ?>
          <div class="alert alert-warning d-flex align-items-center gap-2 mb-0">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><strong><?= $searchResult['request_type'] ?> requests</strong> do not require cashier payment and are not handled here.</div>
          </div>

          <?php elseif ($searchResult['payment_status'] === 'Paid'): ?>
          <div class="alert alert-success d-flex align-items-center gap-2 mb-0">
            <i class="bi bi-check-circle-fill"></i>
            <div>This request has <strong>already been paid</strong>. No further action needed.</div>
          </div>

          <?php elseif ($searchResult['payment_status'] === 'Pending'): ?>
          <div class="border-top pt-3 mt-2">
            <div class="fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-success"></i>Confirm Cash Payment</div>
            <form method="POST">
              <input type="hidden" name="action" value="confirm_payment">
              <input type="hidden" name="request_id" value="<?= $searchResult['id'] ?>">
              <div class="row g-3 align-items-end">
                <div class="col-md-5">
                  <label class="form-label fw-semibold">Amount to Collect (₱)</label>
                  <input type="number" name="amount" class="form-control form-control-lg fw-bold"
                         value="<?= $searchResult['request_type']==='Lost'?$lostFee:$rushFee ?>"
                         step="0.01" min="0" required style="font-size:20px;color:var(--gc-blue)">
                  <small class="text-muted">Standard: Rush=₱<?= number_format($rushFee,2) ?> / Lost=₱<?= number_format($lostFee,2) ?></small>
                </div>
                <div class="col-md-7">
                  <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                    <i class="bi bi-check-circle-fill me-2"></i>Confirm payment & send to admin
                  </button>
                </div>
              </div>
              <small class="text-muted d-block mt-2">
                <i class="bi bi-info-circle me-1"></i>Receipt number will be auto-generated. Request will move to Admin queue.
              </small>
            </form>
          </div>
          <?php endif; ?>

        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 fade-up">
        <i class="bi bi-x-circle-fill fs-5"></i>
        <div>No request found with Reference Number <strong><?= htmlspecialchars($searchRef) ?></strong>.</div>
      </div>
      <?php endif; ?>
      <?php endif; ?>

    </div>

    <!-- Right: Pending Queue + Today's Payments -->
    <div class="col-lg-5">
      <!-- Pending Queue -->
      <div class="card mb-4 fade-up">
        <div class="card-header d-flex justify-content-between align-items-center">
          <strong><i class="bi bi-hourglass-split me-2 text-warning"></i>Pending Payment Queue</strong>
          <span class="badge bg-warning text-dark"><?= count($pending) ?></span>
        </div>
        <div class="table-responsive" style="max-height:380px;overflow-y:auto">
          <?php if ($pending): ?>
          <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Ref #</th><th>Student</th><th>Type</th><th>Fee</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pending as $r): ?>
            <tr>
              <td><code style="font-size:11px"><?= htmlspecialchars($r['reference_number']) ?></code></td>
              <td class="fw-semibold" style="font-size:12px"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
              <td><?= typeBadge($r['request_type']) ?></td>
              <td class="fw-bold text-danger">₱<?= $r['request_type']==='Rush'?number_format($rushFee,0):number_format($lostFee,0) ?></td>
              <td>
                <a href="?search=<?= urlencode($r['reference_number']) ?>" class="btn btn-gc-primary btn-sm">Pay →</a>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="text-center py-4 text-muted small">
            <i class="bi bi-check-all fs-2 d-block mb-1 text-success"></i>No pending payments
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Today's Payments -->
      <div class="card fade-up">
        <div class="card-header d-flex justify-content-between align-items-center">
          <strong><i class="bi bi-receipt me-2 text-success"></i>Today's Payments</strong>
          <span class="badge bg-success"><?= count($todayPaid) ?></span>
        </div>
        <?php if ($todayPaid): ?>
        <div class="table-responsive" style="max-height:300px;overflow-y:auto">
          <table class="table table-sm mb-0">
            <thead><tr><th>Receipt</th><th>Student</th><th>Amount</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($todayPaid as $p): ?>
            <tr>
              <td><code style="font-size:10px"><?= htmlspecialchars($p['receipt_number']) ?></code></td>
              <td style="font-size:12px"><?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?></td>
              <td class="fw-bold text-success">₱<?= number_format($p['amount'],2) ?></td>
              <td class="text-muted" style="font-size:11px"><?= date('g:i A', strtotime($p['payment_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="card-footer text-end fw-bold text-success">
          Total: ₱<?= number_format(array_sum(array_column($todayPaid,'amount')),2) ?>
        </div>
        <?php else: ?>
        <div class="text-center py-3 text-muted small"><i class="bi bi-receipt d-block fs-2 mb-1"></i>No payments today yet</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// Auto-focus search on page load
document.getElementById('refInput')?.focus();
</script>
</body>
</html>
