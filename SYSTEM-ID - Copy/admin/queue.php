<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$msg = '';
$batchMax = max(1, (int)getSetting($pdo, 'batch_max_size', '40'));
$currentUser = currentUser();

$fTypeParam = '';
if (!empty($_GET['type']) && in_array($_GET['type'], ['Normal', 'Scholar', 'Rush', 'Lost'], true)) {
    $fTypeParam = $_GET['type'];
}

$readyWhere = printBatchReadyWhereSQL();

/** @return array{0:string,1:string} */
$runBatchCreation = function (array $rawIds, string $name, string $btype, string $notes) use ($pdo, $currentUser, $batchMax, $fTypeParam, $readyWhere): array {
    $u = $currentUser;
    $ids = array_values(array_unique(array_map('intval', $rawIds)));
    if (!$ids) {
        return ['warning', 'No requests selected for batch.'];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id FROM requests WHERE id IN ($placeholders) AND ($readyWhere)");
    $stmt->execute($ids);
    $approvedIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
    if (!$approvedIds) {
        return ['warning', 'Ang napili ay hindi na available para sa batch (dapat Approved o nasa Print Queue na walang batch).'];
    }
    $sqlOrder = "SELECT id FROM requests WHERE ($readyWhere)";
    $paramsOrder = [];
    if ($fTypeParam !== '') {
        $sqlOrder .= ' AND request_type = ?';
        $paramsOrder[] = $fTypeParam;
    }
    $sqlOrder .= ' ORDER BY ' . requestPrioritySQL() . ', submitted_at ASC';
    $stmt = $pdo->prepare($sqlOrder);
    $stmt->execute($paramsOrder);
    $order = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $rank = array_flip(array_map('intval', $order));
    usort($approvedIds, static function (int $a, int $b) use ($rank): int {
        return ($rank[$a] ?? 0) <=> ($rank[$b] ?? 0);
    });
    $trimmed = count($approvedIds) > $batchMax ? array_slice($approvedIds, 0, $batchMax) : $approvedIds;
    $dropped = count($approvedIds) - count($trimmed);

    $pdo->beginTransaction();
    try {
        $batchName = trim($name) !== '' ? trim($name) : generateBatchName($pdo);
        $pdo->prepare("INSERT INTO batches (batch_name,batch_type,created_by,total_ids,notes) VALUES (?,?,?,?,?)")
            ->execute([$batchName, $btype, $u['id'], count($trimmed), $notes !== '' ? $notes : null]);
        $bid = (int)$pdo->lastInsertId();

        $in = implode(',', array_map('intval', $trimmed));
        $pdo->exec("UPDATE requests SET batch_id=$bid, status='Printing Queue' WHERE id IN ($in)");
        $pdo->commit();
        logActivity($pdo, $u['id'], $u['name'], $u['role'], "Created Batch: $batchName", 'Queue', $bid, '', count($trimmed) . ' IDs');
        $extra = $dropped > 0 ? " <span class=\"text-muted\">($dropped hindi kasama — limit $batchMax.)</span>" : '';
        return ['success', "Batch <strong>" . htmlspecialchars($batchName) . "</strong> — " . count($trimmed) . " ID(s) → Printing Queue.$extra"];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['danger', 'Error: ' . htmlspecialchars($e->getMessage())];
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'create_batch') {
        $name  = trim($_POST['batch_name'] ?? '');
        $btype = $_POST['batch_type'] ?? 'Mixed';
        $notes = trim($_POST['notes'] ?? '');
        $ids   = array_values(array_unique(array_map('intval', $_POST['request_ids'] ?? [])));
        $msg = $runBatchCreation($ids, $name, $btype, $notes);
    } elseif ($act === 'auto_batch') {
        $btype = $_POST['batch_type'] ?? 'Mixed';
        $notes = trim($_POST['notes'] ?? '');
        $sqlAuto = "SELECT id FROM requests WHERE ($readyWhere)";
        $paramsAuto = [];
        if ($fTypeParam !== '') {
            $sqlAuto .= ' AND request_type = ?';
            $paramsAuto[] = $fTypeParam;
        }
        $sqlAuto .= ' ORDER BY ' . requestPrioritySQL() . ', submitted_at ASC LIMIT ' . (int)$batchMax;
        $stmt = $pdo->prepare($sqlAuto);
        $stmt->execute($paramsAuto);
        $autoIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$autoIds) {
            $msg = ['info', 'Walang approved / unbatched print queue para sa filter na ito.'];
        } else {
            $msg = $runBatchCreation(array_map('intval', $autoIds), '', $btype, $notes);
        }
    } elseif ($act === 'delete_batch') {
        $bid = (int)($_POST['batch_id'] ?? 0);
        $pdo->beginTransaction();
        try {
            // Revert requests
            $pdo->prepare("UPDATE requests SET batch_id=NULL, status='Approved' WHERE batch_id=?")->execute([$bid]);
            // Delete batch
            $pdo->prepare("DELETE FROM batches WHERE id=?")->execute([$bid]);
            $pdo->commit();
            logActivity($pdo, $currentUser['id'], $currentUser['name'], $currentUser['role'], "Deleted Batch #$bid", 'Queue', $bid);
            $msg = ['success', 'Batch deleted successfully. IDs have been returned to the approval pool.'];
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = ['danger', 'Error: ' . $e->getMessage()];
        }
    }
}

// Approved + unbatched "Printing Queue" (legacy), priority by type
$sqlApproved = "SELECT * FROM requests WHERE ($readyWhere)";
$paramsAp = [];
if ($fTypeParam !== '') {
    $sqlApproved .= ' AND request_type = ?';
    $paramsAp[] = $fTypeParam;
}
$sqlApproved .= ' ORDER BY ' . requestPrioritySQL() . ', submitted_at ASC';
$stmt = $pdo->prepare($sqlApproved);
$stmt->execute($paramsAp);
$approved = $stmt->fetchAll();

// Active batches only (Pending/Printing)
$batches = $pdo->query("SELECT b.*, u.full_name AS creator FROM batches b
    LEFT JOIN users u ON b.created_by=u.id 
    WHERE b.status != 'Completed'
    ORDER BY b.created_at DESC LIMIT 30")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Print Queue – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('queue'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Print Queue</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h1 class="page-title">Print Queue & Batches</h1>
    </div>
    <button class="dark-toggle d-none d-xl-flex" onclick="toggleDark()" type="button" aria-label="Toggle theme"><i class="bi bi-moon-fill"></i></button>
  </div>


  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?> d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
    <?php
    $msgIcon = 'exclamation-triangle-fill';
    if ($msg[0] === 'success') {
        $msgIcon = 'check-circle-fill';
    } elseif ($msg[0] === 'info') {
        $msgIcon = 'info-circle-fill';
    } elseif ($msg[0] === 'warning') {
        $msgIcon = 'exclamation-triangle-fill';
    } elseif ($msg[0] === 'danger') {
        $msgIcon = 'x-circle-fill';
    }
    ?>
    <i class="bi bi-<?= $msgIcon ?>"></i>
    <span><?= $msg[1] ?></span>
  </div>
  <?php endif; ?>

  <form method="get" class="card mb-3 p-3 fade-up">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="fw-semibold small text-muted me-1"><i class="bi bi-funnel me-1"></i>Filter by type</span>
      <?php foreach (['Rush','Scholar','Lost','Normal'] as $t): ?>
      <a href="queue.php?type=<?= urlencode($t) ?>" class="btn btn-sm <?= $fTypeParam === $t ? 'btn-gc-primary' : 'btn-outline-secondary' ?>"><?= $t ?></a>
      <?php endforeach; ?>
    </div>
  </form>

  <div class="row g-4">
    <!-- Left: Approved IDs -->
    <div class="col-lg-7">
      <div class="card fade-up">
        <div class="card-header flex-wrap gap-2">
          <div>
            <strong><i class="bi bi-check-circle text-success me-2"></i>Ready for Batching</strong>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll(true)">Select all</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll(false)">Clear</button>
          </div>
        </div>
        <form method="POST" id="batchForm">
          <div class="table-responsive">
            <?php if (count($approved)): ?>
            <table class="table table-hover mb-0 data-table">
              <thead>
                <tr>
                  <th><input type="checkbox" id="checkAll" onchange="toggleAll(this.checked)"></th>
                  <th>Office Q</th><th>Status</th><th>Ref #</th><th>Name</th><th>Course</th><th>Type</th><th>Since</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($approved as $r): ?>
              <tr class="<?= $r['request_type']==='Rush'?'table-danger bg-opacity-25':($r['request_type']==='Scholar'?'table-primary bg-opacity-10':'') ?>">
                <td><input type="checkbox" name="request_ids[]" value="<?= $r['id'] ?>" class="req-check"></td>
                <td><?php if (!empty($r['queue_number'])): ?><span class="badge rounded-pill bg-secondary queue-badge"><?= htmlspecialchars($r['queue_number']) ?></span><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
                <td style="max-width:130px">
                  <?= statusBadge($r['status']) ?>
                  <div class="mt-1"><?= priorityIndicator($r['request_type']) ?></div>
                </td>
                <td><code><?= htmlspecialchars($r['reference_number']) ?></code></td>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
                  <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($r['student_id']) ?></div>
                </td>
                <td style="font-size:12px;max-width:120px"><?= htmlspecialchars($r['course']) ?></td>
                <td><?= typeBadge($r['request_type']) ?></td>
                <td class="text-muted" style="font-size:11px"><?= date('M j', strtotime($r['submitted_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div class="text-center py-5 text-muted px-3">
              <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
              <strong>No requests ready for batching</strong>
            </div>
            <?php endif; ?>
          </div>

          <?php if (count($approved)): ?>
          <div class="card-footer">
            <div class="d-flex gap-2 align-items-end flex-wrap">
              <div>
                <label class="form-label small fw-semibold mb-1">Batch name</label>
                <input type="text" name="batch_name" class="form-control form-control-sm"
                       value="" placeholder="Auto (Batch-001)" style="width:200px" maxlength="60">
                <div class="text-muted small" style="margin-top:2px">Leave blank for the next serial name</div>
              </div>
              <div>
                <label class="form-label small fw-semibold mb-1">Type</label>
                <select name="batch_type" class="form-select form-select-sm" style="width:120px">
                  <option value="Mixed">Mixed</option>
                  <option value="Rush">Rush</option>
                  <option value="Scholar">Scholar</option>
                  <option value="Normal">Normal</option>
                  <option value="Lost">Lost</option>
                </select>
              </div>
              <div>
                <label class="form-label small fw-semibold mb-1">Notes</label>
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional" style="width:160px">
              </div>
              <button type="submit" name="action" value="create_batch" class="btn btn-gc-primary btn-sm" id="batchBtn">
                <i class="bi bi-collection me-1"></i>Create batch
              </button>
              <button type="submit" name="action" value="auto_batch" class="btn btn-outline-primary btn-sm" title="Take up to <?= (int)$batchMax ?> by priority (Rush first)">
                <i class="bi bi-lightning-charge me-1"></i>Auto batch (<?= (int)$batchMax ?>)
              </button>
              <a href="print_id.php" id="bulkPrintBtn" class="btn btn-outline-secondary btn-sm" target="_blank"
                 onclick="return setBulkPrintIds(this)">
                <i class="bi bi-printer me-1"></i>Quick Print Selected
              </a>
            </div>
          </div>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Right: Batches -->
    <div class="col-lg-5">
      <div class="card fade-up">
        <div class="card-header"><strong><i class="bi bi-collection me-2"></i>Recent Batches</strong></div>
        <div class="table-responsive">
          <?php if (count($batches)): ?>
          <table class="table table-hover mb-0">
            <thead>
              <tr><th>Batch</th><th>Type</th><th>IDs</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
            <tr>
              <td>
                <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($b['batch_name']) ?></div>
                <div class="text-muted" style="font-size:10px"><?= date('M j, Y g:i A', strtotime($b['created_at'])) ?></div>
              </td>
              <td><span class="badge bg-secondary"><?= $b['batch_type'] ?></span></td>
              <td class="fw-bold"><?= $b['total_ids'] ?></td>
              <td>
                <span class="badge bg-<?= $b['status']==='Completed'?'success':($b['status']==='Printing'?'primary':'secondary') ?>">
                  <?= $b['status'] ?>
                </span>
              </td>
              <td>
                <div class="d-flex gap-1">
                  <a href="print_id.php?batch=<?= $b['id'] ?>" target="_blank" class="btn btn-sm btn-gc-primary" title="Print Batch">
                    <i class="bi bi-printer"></i>
                  </a>
                  <button type="button" class="btn btn-sm btn-outline-info" onclick="viewBatch(<?= $b['id'] ?>, '<?= htmlspecialchars($b['batch_name']) ?>')" title="View IDs">
                    <i class="bi bi-eye"></i>
                  </button>
                  <?php if ($b['status'] !== 'Completed'): ?>
                  <form method="POST" onsubmit="return confirm('Sigurado ka? Ang mga ID sa loob nito ay babalik sa Approval pool.')" style="display:inline">
                    <input type="hidden" name="batch_id" value="<?= $b['id'] ?>">
                    <button type="submit" name="action" value="delete_batch" class="btn btn-sm btn-outline-danger" title="Delete Batch">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="text-center py-4 text-muted small"><i class="bi bi-collection d-block fs-2 mb-1"></i>No batches yet</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- In-Queue IDs -->
      <?php
      $inQueue = $pdo->query("SELECT * FROM requests WHERE status='Printing Queue' ORDER BY " . requestPrioritySQL() . ", submitted_at ASC LIMIT 20")->fetchAll();
      ?>
      <div class="card mt-3 fade-up">
        <div class="card-header d-flex justify-content-between">
          <strong><i class="bi bi-printer me-2" style="color:#6f42c1"></i>In Printing Queue</strong>
          <span class="badge" style="background:#6f42c1"><?= count($inQueue) ?></span>
        </div>
        <div class="table-responsive">
          <?php if ($inQueue): ?>
          <table class="table table-sm mb-0">
            <tbody>
            <?php foreach ($inQueue as $r): ?>
            <tr>
              <td><code style="font-size:11px"><?= htmlspecialchars($r['reference_number']) ?></code></td>
              <td class="fw-semibold" style="font-size:12px"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
              <td><?= typeBadge($r['request_type']) ?></td>
              <td><a href="print_id.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-xs btn-gc-primary btn-sm" style="font-size:10px;padding:2px 8px"><i class="bi bi-printer"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="text-center py-3 text-muted small">No IDs in queue</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

</div>
</div>

<!-- Batch Details Modal -->
<div class="modal fade" id="batchModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="batchModalLabel">Batch Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" id="batchModalBody">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
function toggleAll(checked) {
  document.querySelectorAll('.req-check').forEach(c => c.checked = checked);
  document.getElementById('checkAll').checked = checked;
}

function setBulkPrintIds(link) {
  const ids = [...document.querySelectorAll('.req-check:checked')].map(c => c.value);
  if (!ids.length) { showToast('Select at least one ID to print.','warning'); return false; }
  link.href = '../admin/print_id.php?ids=' + ids.join(',');
  return true;
}

const bModal = new bootstrap.Modal(document.getElementById('batchModal'));
function viewBatch(bid, name) {
    document.getElementById('batchModalLabel').innerText = 'Batch: ' + name;
    document.getElementById('batchModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    bModal.show();

    fetch('../api/get_batch_details.php?id=' + bid)
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            document.getElementById('batchModalBody').innerHTML = '<div class="p-4 text-danger">' + data.message + '</div>';
            return;
        }
        let html = '<table class="table table-sm mb-0"><thead><tr><th>Ref #</th><th>Name</th><th>Course</th><th>Type</th></tr></thead><tbody>';
        data.requests.forEach(r => {
            html += `<tr>
                <td><code>${r.reference_number}</code></td>
                <td>${r.first_name} ${r.last_name}</td>
                <td>${r.course}</td>
                <td>${r.request_type}</td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('batchModalBody').innerHTML = html;
    })
    .catch(err => {
        document.getElementById('batchModalBody').innerHTML = '<div class="p-4 text-danger">Failed to load details.</div>';
    });
}
</script>
</body>
</html>
