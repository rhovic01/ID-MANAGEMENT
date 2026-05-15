<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: requests.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM requests WHERE id=?");
$stmt->execute([$id]); $req = $stmt->fetch();
if (!$req) { header('Location: requests.php'); exit; }

// Payment info
$pay = null;
if ($req['payment_status'] === 'Paid') {
    $ps = $pdo->prepare("SELECT p.*, u.full_name AS cashier_name FROM payments p
        JOIN users u ON p.cashier_id=u.id WHERE p.request_id=?");
    $ps->execute([$id]); $pay = $ps->fetch();
}

$alertMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $u = currentUser();
    $act = $_POST['action'];

    if ($act === 'approve' && isAdminOrHigher()) {
        $pdo->prepare("UPDATE requests SET status='Approved', approved_at=NOW(), processed_by=? WHERE id=?")
            ->execute([$u['id'], $id]);
        
        // Auto-batching for priority types
        autoBatchRushScholar($pdo, $u['id']);

        // Queue notification
        $notif = "Hello {$req['first_name']} {$req['last_name']}, your ID request {$req['reference_number']} has been APPROVED and will be printed in the next batch. We will notify you when your ID is ready for release.";
        queueNotification($pdo, $id, 'Email', 'ID Request Approved', $notif, $req['email'], $req['mobile_number'], $u['id']);
        queueNotification($pdo, $id, 'SMS',   'ID Request Approved', $notif, $req['email'], $req['mobile_number'], $u['id']);
        logActivity($pdo, $u['id'], $u['name'], $u['role'], 'Approved Request', 'Admin', $id, $req['reference_number'], 'Pending batch / print queue');
        $alertMsg = ['success','Request approved. Add to a print batch from the Print Queue page when ready.'];
        $stmt->execute([$id]); $req = $stmt->fetch();

    } elseif ($act === 'reject' && isAdminOrHigher()) {
        $reason = trim($_POST['rejection_reason'] ?? 'No reason given.');
        $pdo->prepare("UPDATE requests SET status='Rejected', rejection_reason=?, processed_by=? WHERE id=?")
            ->execute([$reason, $u['id'], $id]);
        $notif = "Hello {$req['first_name']}, your ID request {$req['reference_number']} has been REJECTED. Reason: $reason";
        queueNotification($pdo, $id, 'Email', 'ID Request Rejected', $notif, $req['email'], $req['mobile_number'], $u['id']);
        logActivity($pdo, $u['id'], $u['name'], $u['role'], 'Rejected Request', 'Admin', $id, $req['reference_number'], $reason);
        $alertMsg = ['danger','Request has been rejected.'];
        $stmt->execute([$id]); $req = $stmt->fetch();

    } elseif ($act === 'mark_ready') {
        $pdo->prepare("UPDATE requests SET status='Ready for Release' WHERE id=? AND status='Printing Queue'")
            ->execute([$id]);
        $notif = "Hello {$req['first_name']} {$req['last_name']}, your School ID is now READY FOR RELEASE!\n\nRef: {$req['reference_number']}\nStudent ID: {$req['student_id']}\n\nPlease proceed to the school office to claim your ID.";
        queueNotification($pdo, $id, 'Email', 'Your ID is Ready for Release!', $notif, $req['email'], $req['mobile_number'], $u['id']);
        queueNotification($pdo, $id, 'SMS',   'Your ID is Ready for Release!', $notif, $req['email'], $req['mobile_number'], $u['id']);
        logActivity($pdo, $u['id'], $u['name'], $u['role'], 'Marked Ready for Release', 'Admin', $id, $req['reference_number']);
        $alertMsg = ['success','Status updated to Ready for Release. Notifications queued.'];
        $stmt->execute([$id]); $req = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Review Request <?= htmlspecialchars($req['reference_number']) ?> – Granby Colleges</title>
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
    <span class="fw-bold" style="color:var(--gc-blue)">View Request</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <?php if ($alertMsg): ?>
  <div class="alert alert-<?= $alertMsg[0] ?> d-flex align-items-center gap-2 mb-3 fade-up" data-auto-dismiss>
    <i class="bi bi-<?= $alertMsg[0]==='success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
    <?= htmlspecialchars($alertMsg[1]) ?>
  </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
      <h1 class="page-title">Request: <code><?= htmlspecialchars($req['reference_number']) ?></code></h1>
      <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
        <?= typeBadge($req['request_type']) ?>
        <?= statusBadge($req['status']) ?>
        <span class="text-muted small">Submitted: <?= date('M j, Y g:i A', strtotime($req['submitted_at'])) ?></span>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
      <a href="requests.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
      <?php if (in_array($req['status'], ['Approved','Printing Queue','Ready for Release'])): ?>
      <a href="print_id.php?id=<?= $id ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-printer me-1"></i>Preview ID
      </a>
      <?php endif; ?>
      <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>

  <div class="row g-4">
    <!-- Student Info -->
    <div class="col-md-6">
      <div class="card h-100 p-4 fade-up">
        <div class="section-title"><i class="bi bi-person-fill me-2"></i>Student Information</div>
        <dl class="row g-2 mb-0">
          <?php
          $fields = [
            ['Full Name', $req['first_name'].' '.($req['middle_name'] ? $req['middle_name'].' ' : '').$req['last_name']],
            ['Student ID', '<code>'.$req['student_id'].'</code>'],
            ['Course', $req['course']],
            ['Year / Section', $req['year_level'].' — Section '.$req['section']],
            ['Address', $req['address']],
            ['Email', '<a href="mailto:'.$req['email'].'">'.$req['email'].'</a>'],
            ['Mobile', $req['mobile_number']],
            ['Emergency Contact', $req['emergency_contact_person'].' &mdash; '.$req['emergency_contact_number']],
          ];
          foreach ($fields as [$label,$val]):
          ?>
          <div class="col-12">
            <div class="text-muted" style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.7px"><?= $label ?></div>
            <div style="font-size:13.5px;margin-bottom:4px"><?= $val ?></div>
          </div>
          <?php endforeach; ?>

          <div class="col-12 mt-2 pt-2 border-top">
            <div class="text-muted" style="font-size:10.5px;font-weight:700;text-transform:uppercase">Payment</div>
            <?php if ($pay): ?>
            <div class="d-flex gap-2 align-items-center mt-1">
              <span class="badge bg-success">Paid</span>
              <small>Receipt: <code><?= htmlspecialchars($pay['receipt_number']) ?></code></small>
              <small class="text-muted">₱<?= number_format($pay['paid_amount'],2) ?> by <?= htmlspecialchars($pay['cashier_name']) ?></small>
            </div>
            <?php else: ?>
            <span class="badge bg-<?= $req['payment_status']==='Pending'?'warning text-dark':'secondary' ?> mt-1"><?= $req['payment_status'] ?></span>
            <?php endif; ?>
          </div>

          <?php if ($req['rejection_reason']): ?>
          <div class="col-12 mt-2">
            <div class="alert alert-danger mb-0 small"><strong>Rejection Reason:</strong> <?= htmlspecialchars($req['rejection_reason']) ?></div>
          </div>
          <?php endif; ?>
        </dl>
      </div>
    </div>

    <!-- Documents -->
    <div class="col-md-6">
      <div class="card h-100 p-4 fade-up">
        <div class="section-title"><i class="bi bi-file-earmark-image me-2"></i>Uploaded Documents</div>

        <div class="mb-3">
          <div class="text-muted fw-bold text-uppercase mb-2" style="font-size:11px">Profile Photo</div>
          <?php if ($req['profile_picture']): ?>
          <img src="../uploads/profiles/<?= htmlspecialchars($req['profile_picture']) ?>" alt="Photo"
               style="max-height:180px;border-radius:8px;border:2px solid var(--border-color)">
          <?php else: ?>
          <div class="text-muted small"><i class="bi bi-image-alt me-1"></i>No photo uploaded.</div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <div class="text-muted fw-bold text-uppercase mb-2" style="font-size:11px">Digital Signature</div>
          <?php if ($req['signature']): ?>
          <img src="../uploads/signatures/<?= htmlspecialchars($req['signature']) ?>" alt="Signature"
               style="max-height:80px;max-width:250px;border:1px solid var(--border-color);border-radius:6px;background:#fff;padding:6px">
          <?php else: ?>
          <div class="text-muted small"><i class="bi bi-pen me-1"></i>No signature found.</div>
          <?php endif; ?>
        </div>

        <?php if ($req['request_type'] === 'Lost'): ?>
        <div>
          <div class="text-muted fw-bold text-uppercase mb-2" style="font-size:11px">Affidavit of Loss</div>
          <?php if ($req['affidavit_file']): ?>
          <a href="../uploads/affidavits/<?= htmlspecialchars($req['affidavit_file']) ?>" target="_blank"
             class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-file-earmark-pdf me-1"></i>View Affidavit
          </a>
          <?php else: ?>
          <div class="text-muted small"><i class="bi bi-exclamation-triangle me-1 text-warning"></i>No affidavit uploaded.</div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Admin Actions -->
  <?php if ($req['status'] === 'Waiting for Admin Approval' && isAdminOrHigher()): ?>
  <div class="card mt-4 p-4 fade-up" style="border-left:4px solid var(--gc-blue)">
    <div class="section-title"><i class="bi bi-shield-check me-2"></i>Admin Decision</div>
    <div class="d-flex gap-3 flex-wrap">
      <form method="POST">
        <input type="hidden" name="action" value="approve">
        <button type="submit" class="btn btn-success px-4">
          <i class="bi bi-check-circle me-2"></i>Approve Request
        </button>
      </form>
      <button class="btn btn-danger px-4" data-bs-toggle="modal" data-bs-target="#rejectModal">
        <i class="bi bi-x-circle me-2"></i>Reject Request
      </button>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($req['status'] === 'Approved' && isAdminOrHigher()): ?>
  <div class="card mt-4 p-4 fade-up workflow-card-approved">
    <div class="section-title mb-2"><i class="bi bi-collection me-2"></i>Batch & Printing</div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="queue.php" class="btn btn-gc-primary"><i class="bi bi-collection me-1"></i>Open print queue</a>
      <a href="print_id.php?id=<?= $id ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Preview ID card</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($req['status'] === 'Printing Queue' && isAdminOrHigher()): ?>
  <div class="card mt-4 p-4 fade-up" style="border-left:4px solid #6f42c1">
    <div class="fw-bold mb-2"><i class="bi bi-printer me-2"></i>This request is in the Print Queue</div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="print_id.php?id=<?= $id ?>" target="_blank" class="btn btn-gc-primary"><i class="bi bi-printer me-1"></i>Open Print View</a>
      <form method="POST" class="d-inline">
        <input type="hidden" name="action" value="mark_ready">
        <button type="submit" class="btn btn-warning"
                onclick="return confirm('Mark ID as Ready for Release? This will send notifications to the student.')">
          <i class="bi bi-box-seam me-1"></i>Mark Ready for Release
        </button>
      </form>
      <a href="queue.php" class="btn btn-outline-secondary"><i class="bi bi-list me-1"></i>View Queue</a>
    </div>
  </div>
  <?php endif; ?>

</div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-x-circle-fill text-danger me-2"></i>Reject Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="action" value="reject">
          <label class="form-label fw-semibold">Reason for Rejection *</label>
          <textarea name="rejection_reason" class="form-control" rows="4"
                    placeholder="Explain why this request is being rejected…" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Confirm Rejection</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
