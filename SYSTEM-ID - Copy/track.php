<?php
require_once 'includes/db.php';
$ref = trim($_GET['ref'] ?? '');
$req = null;

if ($ref) {
    $stmt = $pdo->prepare("SELECT r.*, p.receipt_number, p.amount AS paid_amount FROM requests r
        LEFT JOIN payments p ON p.request_id = r.id
        WHERE r.reference_number = ?");
    $stmt->execute([$ref]);
    $req = $stmt->fetch();
}

$statusFlow = [
    'Submitted', 'Waiting for Payment', 'Payment Confirmed',
    'Waiting for Admin Approval', 'Approved', 'Printing Queue',
    'Ready for Release', 'Claimed',
];
$statusIcons = [
    'Submitted'                  => 'bi-send-check',
    'Waiting for Payment'        => 'bi-cash-coin',
    'Payment Confirmed'          => 'bi-check-circle',
    'Waiting for Admin Approval' => 'bi-person-gear',
    'Approved'                   => 'bi-shield-check',
    'Printing Queue'             => 'bi-printer',
    'Ready for Release'          => 'bi-box-seam',
    'Claimed'                    => 'bi-bag-check',
    'Rejected'                   => 'bi-x-circle',
];
$currentIdx = array_search($req['status'] ?? '', $statusFlow);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Track Status – Granby Colleges ID System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="public-navbar">
  <div class="container d-flex justify-content-between align-items-center">
    <a href="index.php" class="text-decoration-none d-flex align-items-center gap-2">
      <span style="font-size:24px">🎓</span>
      <div>
        <div class="fw-black" style="font-size:15px;color:var(--gc-blue)">Granby Colleges</div>
        <div class="text-muted" style="font-size:10px;letter-spacing:1.2px;text-transform:uppercase">ID Request System</div>
      </div>
    </a>
    <div class="d-flex gap-2 align-items-center">
      <a href="request.php" class="btn btn-sm btn-gc-primary"><i class="bi bi-plus-circle me-1"></i>Request ID</a>
      <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>
</nav>

<main class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="text-center mb-4 fade-up">
        <h1 class="fw-black" style="color:var(--gc-blue)"><i class="bi bi-search me-2"></i>Track Your Request</h1>
        <p class="text-muted">Enter your Reference Number to view real-time status</p>
      </div>

      <!-- Search Form -->
      <div class="card glass-card p-4 mb-4 fade-up">
        <form method="GET" action="" class="d-flex gap-2">
          <input type="text" name="ref" class="form-control" placeholder="RID-2026-0001"
                 value="<?= htmlspecialchars($ref) ?>" required autofocus>
          <button type="submit" class="btn btn-gc-primary px-4 fw-bold">
            <i class="bi bi-search me-1"></i>Track
          </button>
        </form>
      </div>

      <?php if ($ref && !$req): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 fade-up">
        <i class="bi bi-x-circle-fill fs-5"></i>
        <div>No request found with reference number <strong><?= htmlspecialchars($ref) ?></strong>. Please check and try again.</div>
      </div>

      <?php elseif ($req): ?>
      <?php $isRejected = $req['status'] === 'Rejected'; ?>

      <!-- Status Card -->
      <div class="card glass-card p-4 mb-3 fade-up" style="border-top:4px solid <?= $isRejected ? '#dc3545' : ($req['status'] === 'Claimed' ? '#198754' : '#0b3d91') ?>">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <div class="text-muted small fw-bold text-uppercase">Reference Number</div>
            <code class="fs-5"><?= htmlspecialchars($req['reference_number']) ?></code>
            <?php if (!empty($req['queue_number'])): ?>
            <div class="mt-2">
              <div class="text-muted small fw-bold text-uppercase">Office queue</div>
              <span class="badge rounded-pill bg-secondary queue-badge mt-1"><?= htmlspecialchars($req['queue_number']) ?></span>
              <small class="text-muted d-block mt-1">Use this ticket when visiting the ID office.</small>
            </div>
            <?php endif; ?>
          </div>
          <div class="text-end">
            <?= statusBadge($req['status']) ?>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Student Name</div>
            <div class="fw-bold"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Student ID</div>
            <code><?= htmlspecialchars($req['student_id']) ?></code>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Request Type</div>
            <?= typeBadge($req['request_type']) ?>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Course</div>
            <div style="font-size:13px"><?= htmlspecialchars($req['course']) ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Submitted</div>
            <div style="font-size:13px"><?= date('M j, Y g:i A', strtotime($req['submitted_at'])) ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase">Payment</div>
            <div style="font-size:13px">
              <?php if ($req['payment_status'] === 'Paid' && $req['receipt_number']): ?>
                <span class="badge bg-success">Paid</span>
                <small class="text-muted ms-1">Rcpt: <?= htmlspecialchars($req['receipt_number']) ?></small>
              <?php elseif ($req['payment_status'] === 'Pending'): ?>
                <span class="badge bg-warning text-dark">Pending Payment</span>
              <?php else: ?>
                <span class="badge bg-secondary">Not Required</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($isRejected && $req['rejection_reason']): ?>
        <div class="alert alert-danger d-flex align-items-start gap-2">
          <i class="bi bi-x-circle-fill mt-1"></i>
          <div><strong>Request Rejected:</strong> <?= htmlspecialchars($req['rejection_reason']) ?></div>
        </div>
        <?php else: ?>

        <!-- Progress Timeline -->
        <div class="section-title">Request Progress</div>
        <div class="status-timeline">
          <?php foreach ($statusFlow as $i => $s):
            $done   = $currentIdx !== false && $i < $currentIdx;
            $active = $currentIdx !== false && $i == $currentIdx;
            $cls    = $done ? 'done' : ($active ? 'active' : 'pending');
          ?>
          <div class="timeline-step <?= $cls ?>">
            <div class="d-flex align-items-center gap-2">
              <i class="bi <?= $statusIcons[$s] ?? 'bi-circle' ?> <?= $done ? 'text-success' : ($active ? 'text-primary' : 'text-muted') ?>" style="font-size:14px"></i>
              <span style="font-size:13px;font-weight:<?= $active ? '700' : '500' ?>;color:<?= $active ? 'var(--gc-blue)' : ($done ? '#198754' : 'var(--text-muted)') ?>">
                <?= htmlspecialchars($s) ?>
              </span>
              <?php if ($active): ?><span class="badge bg-primary ms-1" style="font-size:9px">CURRENT</span><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if ($req['status'] === 'Ready for Release'): ?>
        <div class="alert alert-success mt-3 d-flex align-items-start gap-2">
          <i class="bi bi-box-seam-fill fs-5"></i>
          <div>
            <strong>Your ID is ready!</strong> Please proceed to the school Registrar's Office to claim your ID.
            Bring a valid ID and this reference number.
          </div>
        </div>
        <?php elseif ($req['payment_status'] === 'Pending'): ?>
        <div class="alert alert-warning mt-3 d-flex align-items-start gap-2">
          <i class="bi bi-cash-coin fs-5"></i>
          <div>
            <strong>Payment Required.</strong> Please go to the Cashier's window and present Reference Number
            <code><?= htmlspecialchars($req['reference_number']) ?></code> to complete your payment.
          </div>
        </div>
        <?php endif; ?>

        <?php endif; // not rejected ?>
      </div>

      <div class="text-center">
        <a href="track.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Track Another</a>
        <a href="request.php" class="btn btn-gc-primary btn-sm ms-2"><i class="bi bi-plus-circle me-1"></i>New Request</a>
      </div>

      <?php endif; ?>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<?php if ($req && $req['status'] !== 'Claimed' && $req['status'] !== 'Rejected'): ?>
<script>
// Auto-refresh every 30s
setTimeout(() => location.reload(), 30000);
</script>
<?php endif; ?>
</body>
</html>
