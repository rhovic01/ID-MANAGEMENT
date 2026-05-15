<?php
// ============================================================
// Database Configuration & Helper Functions
// ============================================================
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'school_id_system');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
"mysql:host=" . DB_HOST . ";port=4306;dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    http_response_code(500);
    // Debug: show real PDO error so we can fix DB connection issues quickly.
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed. Contact system administrator.',
        'error' => $e->getMessage(),
    ]));
}

// ============================================================
// Lightweight schema sync (non-destructive; safe to run every request)
// Adds office queue numbers for staff workflow without changing core tables otherwise.
// ============================================================
function gcEnsureSchema(PDO $pdo): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo->exec("ALTER TABLE `requests` ADD COLUMN `queue_number` VARCHAR(20) NULL DEFAULT NULL AFTER `batch_id`");
    } catch (PDOException $e) {
        // Duplicate column — already migrated
    }
    try {
        $pdo->exec("ALTER TABLE `requests` ADD UNIQUE INDEX `uq_requests_queue_number` (`queue_number`)");
    } catch (PDOException $e) {
        // Duplicate key name
    }
    try {
        $pdo->exec("INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES ('batch_max_size', '40') ON DUPLICATE KEY UPDATE `setting_key`=`setting_key`");
    } catch (Exception $e) { /* ignore */ }
}

// Run schema sync only when PDO connection succeeded.
// (Prevents fatal error if DB connection fails and $pdo is undefined.)
if (isset($pdo) && $pdo instanceof PDO) {
    gcEnsureSchema($pdo);
}


// ============================================================
// Next sequence from id_counters (must run inside a transaction)
// ============================================================
function nextCounterSequence(PDO $pdo, int $namespaceYear): int {
    $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ? FOR UPDATE")->execute([$namespaceYear]);
    $pdo->prepare("INSERT INTO id_counters (counter_year, last_sequence) VALUES (?, 1)
                   ON DUPLICATE KEY UPDATE last_sequence = last_sequence + 1")->execute([$namespaceYear]);
    $stmt = $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ?");
    $stmt->execute([$namespaceYear]);
    return (int)$stmt->fetchColumn();
}

// ============================================================
// Office queue label (Q-001) — assigned when request enters admin queue
// ============================================================
function assignRequestQueueNumber(PDO $pdo, int $requestId): ?string {
    $year = (int)date('Y');
    $namespace = 400000 + $year;

    $stmt = $pdo->prepare("SELECT id, queue_number, status FROM requests WHERE id = ? FOR UPDATE");
    $stmt->execute([$requestId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if (!empty($row['queue_number'])) {
        return $row['queue_number'];
    }
    // Office queue starts once the request is in the admin approval line
    if ($row['status'] !== 'Waiting for Admin Approval') {
        return null;
    }

    $seq = nextCounterSequence($pdo, $namespace);
    $label = 'Q-' . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);

    $up = $pdo->prepare("UPDATE requests SET queue_number = ? WHERE id = ? AND queue_number IS NULL");
    $up->execute([$label, $requestId]);
    if ($up->rowCount() === 0) {
        $stmt2 = $pdo->prepare("SELECT queue_number FROM requests WHERE id = ?");
        $stmt2->execute([$requestId]);
        $existing = $stmt2->fetchColumn();
        return $existing ?: null;
    }
    return $label;
}

// ============================================================
// Auto batch name (Batch-001) — sequential per calendar year
// ============================================================
function generateBatchName(PDO $pdo): string {
    $year = (int)date('Y');
    $namespace = 410000 + $year;
    $seq = nextCounterSequence($pdo, $namespace);
    return 'Batch-' . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
}

// ============================================================
// Generate Student ID (thread-safe)
// ============================================================
function generateStudentId(PDO $pdo): string {
    // NOTE: Must be called from within an outer transaction (no nested beginTransaction).
    $year = date('Y');
    // Lock the counter row, then increment
    $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ? FOR UPDATE")->execute([$year]);
    $stmt = $pdo->prepare("INSERT INTO id_counters (counter_year, last_sequence) VALUES (?, 1)
                           ON DUPLICATE KEY UPDATE last_sequence = last_sequence + 1");
    $stmt->execute([$year]);
    $stmt = $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ?");
    $stmt->execute([$year]);
    $seq = $stmt->fetchColumn();
    $prefix = getSetting($pdo, 'id_prefix', 'GC');
    return $prefix . '-' . $year . '-' . str_pad($seq, 6, '0', STR_PAD_LEFT);
}

// ============================================================
// Generate Reference Number
// ============================================================
function generateReferenceNumber(PDO $pdo): string {
    // NOTE: Must be called from within an outer transaction (no nested beginTransaction).
    $year = (int)date('Y');
    $namespaceYear = $year + 10000;
    // Lock the counter row, then increment
    $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ? FOR UPDATE")->execute([$namespaceYear]);
    $stmt = $pdo->prepare("INSERT INTO id_counters (counter_year, last_sequence) VALUES (?, 1)
                           ON DUPLICATE KEY UPDATE last_sequence = last_sequence + 1");
    $stmt->execute([$namespaceYear]);
    $stmt = $pdo->prepare("SELECT last_sequence FROM id_counters WHERE counter_year = ?");
    $stmt->execute([$namespaceYear]);
    $seq = (int)$stmt->fetchColumn();
    $prefix = getSetting($pdo, 'ref_prefix', 'RID');
    return $prefix . '-' . $year . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
}

// ============================================================
// Get System Setting
// ============================================================
function getSetting(PDO $pdo, string $key, string $default = ''): string {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// ============================================================
// Log Activity
// ============================================================
function logActivity(PDO $pdo, int $userId, string $userName, string $userRole,
                     string $action, string $module = '', int $targetId = 0,
                     string $targetRef = '', string $details = ''): void {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs
            (user_id, user_name, user_role, action, module, target_id, target_ref, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId, $userName, $userRole, $action, $module,
            $targetId ?: null, $targetRef ?: null, $details ?: null,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Exception $e) { /* Silent fail */ }
}

// ============================================================
// Queue Notification
// ============================================================
function queueNotification(PDO $pdo, int $requestId, string $type, string $subject,
                            string $message, string $email = '', string $phone = '',
                            int $triggeredBy = 0): void {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications
            (request_id, type, subject, message, recipient_email, recipient_phone, triggered_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $requestId, $type, $subject, $message,
            $email ?: null, $phone ?: null,
            $triggeredBy ?: null
        ]);
    } catch (Exception $e) { /* Silent fail */ }
}

// ============================================================
// Status Bootstrap Badge
// ============================================================
function statusBadge(string $status): string {
    $map = [
        'Submitted'                   => 'secondary',
        'Waiting for Payment'         => 'warning text-dark',
        'Payment Confirmed'           => 'info text-dark',
        'Waiting for Admin Approval'  => 'primary',
        'Approved'                    => 'success',
        'Printing Queue'              => 'purple',
        'Ready for Release'           => 'orange',
        'Claimed'                     => 'success',
        'Rejected'                    => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    // Custom colors for purple/orange
    if ($cls === 'purple') return "<span class=\"badge\" style=\"background:#6f42c1\">" . htmlspecialchars($status) . "</span>";
    if ($cls === 'orange')  return "<span class=\"badge\" style=\"background:#fd7e14\">" . htmlspecialchars($status) . "</span>";
    return "<span class=\"badge bg-{$cls}\">" . htmlspecialchars($status) . "</span>";
}

// ============================================================
// Type Bootstrap Badge
// ============================================================
function typeBadge(string $type): string {
    $map = [
        'Rush'    => 'danger',
        'Lost'    => 'warning text-dark',
        'Scholar' => 'primary',
        'Normal'  => 'success',
    ];
    $cls = $map[$type] ?? 'secondary';
    return "<span class=\"badge bg-{$cls}\">" . htmlspecialchars($type) . "</span>";
}

function priorityIndicator(string $type): string {
    if ($type === 'Rush') {
        return '<span class="badge bg-danger rounded-pill px-2" style="font-size:10px"><i class="bi bi-lightning-fill me-1"></i>PRIORITY</span>';
    }
    if ($type === 'Scholar') {
        return '<span class="badge bg-primary rounded-pill px-2" style="font-size:10px"><i class="bi bi-mortarboard-fill me-1"></i>PRIORITY</span>';
    }
    return '';
}

// ============================================================
// Status Priority for sorting
// ============================================================
function requestPrioritySQL(): string {
    return "CASE request_type
        WHEN 'Rush'    THEN 1
        WHEN 'Scholar' THEN 2
        WHEN 'Lost'    THEN 3
        ELSE 4
    END";
}

// ============================================================
// Approval pipeline (list before ID is approved for printing)
// ============================================================
function approvalPipelineWhereSQL(): string {
    return "status IN ('Waiting for Payment','Payment Confirmed','Submitted','Waiting for Admin Approval')";
}

function approvalPipelineOrderSQL(): string {
    return "CASE status
        WHEN 'Waiting for Admin Approval' THEN 1
        WHEN 'Payment Confirmed' THEN 2
        WHEN 'Submitted' THEN 3
        WHEN 'Waiting for Payment' THEN 4
        ELSE 5
    END, " . requestPrioritySQL() . ", submitted_at ASC";
}

// ============================================================
// Rows ready to be placed in a print batch (approved or unbatched print queue)
// ============================================================
function printBatchReadyWhereSQL(): string {
    return "(status='Approved' OR (status='Printing Queue' AND (batch_id IS NULL OR batch_id=0)))";
}

// ============================================================
// Auto-batch Rush and Scholar IDs (triggered on approval)
// ============================================================
function autoBatchRushScholar(PDO $pdo, int $adminId): void {
    foreach (['Rush', 'Scholar'] as $type) {
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE request_type=? AND (status='Approved' OR (status='Printing Queue' AND batch_id IS NULL))");
        $stmt->execute([$type]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!$ids) continue;

        try {
            $pdo->beginTransaction();
            
            // Check for existing "Auto" batch for today that is still Pending
            $datePrefix = "Auto-" . $type . "-" . date('md');
            $stmt = $pdo->prepare("SELECT id, total_ids FROM batches WHERE batch_name LIKE ? AND status='Pending' AND batch_type=? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$datePrefix . '%', $type]);
            $existing = $stmt->fetch();

            if ($existing) {
                $bid = (int)$existing['id'];
                $newTotal = (int)$existing['total_ids'] + count($ids);
                $pdo->prepare("UPDATE batches SET total_ids=? WHERE id=?")->execute([$newTotal, $bid]);
            } else {
                $batchName = $datePrefix . "-" . substr(uniqid(), -3);
                $pdo->prepare("INSERT INTO batches (batch_name, batch_type, created_by, total_ids, status) VALUES (?, ?, ?, ?, 'Pending')")
                    ->execute([$batchName, $type, $adminId, count($ids)]);
                $bid = (int)$pdo->lastInsertId();
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("UPDATE requests SET batch_id=?, status='Printing Queue' WHERE id IN ($placeholders)")
                ->execute(array_merge([$bid], $ids));

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}
