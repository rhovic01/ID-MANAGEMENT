<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u   = currentUser();
    $act = $_POST['action'] ?? '';
    $rid = (int)($_POST['request_id'] ?? 0);

    if ($act === 'mark_claimed' && $rid) {
        $pdo->prepare("UPDATE requests SET status='Claimed', claimed_at=NOW() WHERE id=? AND status='Ready for Release'")
            ->execute([$rid]);
        $rq = $pdo->prepare("SELECT * FROM requests WHERE id=?"); $rq->execute([$rid]); $rq = $rq->fetch();
        if ($rq) {
            $notif = "Hello {$rq['first_name']} {$rq['last_name']}, your School ID (Ref: {$rq['reference_number']}) has been successfully CLAIMED!\n\nReleased by: {$u['name']} ({$u['role']})";
            queueNotification($pdo, $rid, 'System', 'ID Claimed', $notif, $rq['email'], $rq['mobile_number'], $u['id']);
        }
        logActivity($pdo, $u['id'], $u['name'], $u['role'], 'Marked ID as Claimed', 'Release', $rid, $rq['reference_number'] ?? '');
        $msg = ['success', '✅ ID successfully marked as Claimed!'];
    }
    if ($act === 'resend_notify' && $rid) {
        $rq = $pdo->prepare("SELECT * FROM requests WHERE id=?"); $rq->execute([$rid]); $rq = $rq->fetch();
        if ($rq) {
            $notif = "Hello {$rq['first_name']} {$rq['last_name']}, your School ID is READY FOR RELEASE!\nRef: {$rq['reference_number']}\nStudent ID: {$rq['student_id']}\nPlease proceed to the school office.";
            queueNotification($pdo, $rid, 'Email', 'ID Ready for Release', $notif, $rq['email'], $rq['mobile_number'], $u['id']);
            queueNotification($pdo, $rid, 'SMS',   'ID Ready for Release', $notif, $rq['email'], $rq['mobile_number'], $u['id']);
            logActivity($pdo, $u['id'], $u['name'], $u['role'], 'Resent Release Notification', 'Release', $rid, $rq['reference_number']);
        }
        $msg = ['info', '📨 Notification resent to student.'];
    }
}

// Fetch ready-for-release
$readyQ = $pdo->query("SELECT r.*, p.receipt_number, b.batch_name FROM requests r
    LEFT JOIN payments p ON p.request_id=r.id
    LEFT JOIN batches b ON r.batch_id=b.id
    WHERE r.status='Ready for Release'
    ORDER BY " . requestPrioritySQL() . ", b.created_at DESC, r.updated_at DESC")->fetchAll();

// Recent claimed
$claimed = $pdo->query("SELECT * FROM requests WHERE status='Claimed' ORDER BY claimed_at DESC LIMIT 15")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Release Management – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('release'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Release Desk</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="page-title">📦 Release Management</h1>
    </div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?> d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
    <i class="bi bi-check-circle-fill"></i><?= $msg[1] ?>
  </div>
  <?php endif; ?>

  <!-- Ready for Release -->
  <div class="card mb-4 fade-up" style="border-top:3px solid #fd7e14">
    <div class="card-header d-flex justify-content-between align-items-center">
      <strong><i class="bi bi-box-seam-fill me-2" style="color:#fd7e14"></i>IDs Ready for Release</strong>
      <span class="badge" style="background:#fd7e14;font-size:13px"><?= count($readyQ) ?></span>
    </div>
    <div class="table-responsive">
      <?php if (count($readyQ)): ?>
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Ref #</th><th>Student ID</th><th>Name</th><th>Course</th>
            <th>Type</th><th>Batch</th><th>Receipt</th><th>Ready Since</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($readyQ as $r): ?>
        <tr>
          <td><code><?= htmlspecialchars($r['reference_number']) ?></code></td>
          <td><code style="font-size:11px"><?= htmlspecialchars($r['student_id']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
            <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($r['email']) ?></div>
          </td>
          <td style="font-size:12px;max-width:140px"><?= htmlspecialchars($r['course']) ?><br>
            <span class="text-muted"><?= htmlspecialchars($r['year_level']) ?></span></td>
          <td><?= typeBadge($r['request_type']) ?></td>
          <td>
            <?php if ($r['batch_name']): ?>
              <span class="badge bg-light text-dark border"><?= htmlspecialchars($r['batch_name']) ?></span>
            <?php else: ?>
              <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
          <td style="font-size:12px"><?= $r['receipt_number'] ? '<code>'.htmlspecialchars($r['receipt_number']).'</code>' : '<span class="text-muted">N/A</span>' ?></td>
          <td class="text-muted" style="font-size:11px;white-space:nowrap"><?= date('M j, Y g:i A', strtotime($r['updated_at'])) ?></td>
          <td>
            <div class="d-flex gap-1 flex-wrap">
              <form method="POST" class="d-inline"
                    onsubmit="return confirm('Confirm that student <?= htmlspecialchars(addslashes($r['first_name'])) ?> has claimed their ID?')">
                <input type="hidden" name="action" value="mark_claimed">
                <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-circle me-1"></i>Claimed</button>
              </form>
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="resend_notify">
                <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Resend notification">
                  <i class="bi bi-bell"></i>
                </button>
              </form>
              <a href="view_request.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-eye"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
        <strong>No IDs ready for release</strong>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recently Claimed -->
  <?php if (count($claimed)): ?>
  <div class="card fade-up">
    <div class="card-header"><strong><i class="bi bi-bag-check-fill text-success me-2"></i>Recently Claimed (Last 15)</strong></div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead>
          <tr><th>Ref #</th><th>Student</th><th>Type</th><th>Claimed At</th></tr>
        </thead>
        <tbody>
        <?php foreach ($claimed as $r): ?>
        <tr>
          <td><code style="font-size:11px"><?= htmlspecialchars($r['reference_number']) ?></code></td>
          <td class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
          <td><?= typeBadge($r['request_type']) ?></td>
          <td class="text-muted" style="font-size:12px"><?= $r['claimed_at'] ? date('M j, Y g:i A', strtotime($r['claimed_at'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
