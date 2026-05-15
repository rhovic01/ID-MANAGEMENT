<?php
// ============================================================
// API: Update request status (AJAX — authorized staff only)
// ============================================================
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once '../includes/db.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

$u       = currentUser();
$rid     = (int)($_POST['request_id'] ?? 0);
$newStat = trim($_POST['status'] ?? '');

$allowed = [
    'Submitted', 'Waiting for Payment', 'Payment Confirmed',
    'Waiting for Admin Approval', 'Approved', 'Printing Queue',
    'Ready for Release', 'Claimed', 'Rejected',
];

if (!$rid || !in_array($newStat, $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID or status.']);
    exit;
}

// Role checks
if ($newStat === 'Payment Confirmed' && !in_array($u['role'], ['Cashier','Admin','Super Admin'])) {
    echo json_encode(['success' => false, 'message' => 'Only Cashier can confirm payments.']);
    exit;
}
if (in_array($newStat, ['Approved','Rejected','Printing Queue','Ready for Release']) && !isAdminOrHigher()) {
    echo json_encode(['success' => false, 'message' => 'Only Admin or Super Admin can perform this action.']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM requests WHERE id=?");
$stmt->execute([$rid]);
$req = $stmt->fetch();

if (!$req) {
    echo json_encode(['success' => false, 'message' => 'Request not found.']);
    exit;
}

// Special timestamp fields
$extras = '';
if ($newStat === 'Approved')           $extras = ', approved_at=NOW(), processed_by=' . $u['id'];
if ($newStat === 'Claimed')            $extras = ', claimed_at=NOW()';

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE requests SET status=? $extras WHERE id=?")->execute([$newStat, $rid]);

    if ($newStat === 'Waiting for Admin Approval') {
        assignRequestQueueNumber($pdo, $rid);
    }
    
    $pdo->commit();

    // Auto-batching for priority types
    if ($newStat === 'Approved') {
        autoBatchRushScholar($pdo, $u['id']);
    }
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . $e->getMessage()]);
    exit;
}

// Notification on key transitions
$notifMap = [
    'Approved'         => "Your ID request {$req['reference_number']} has been APPROVED and is queued for batch printing. You will be notified when it is ready for release.",
    'Rejected'         => "Your ID request {$req['reference_number']} has been REJECTED.",
    'Ready for Release'=> "Your School ID is READY FOR RELEASE! Ref: {$req['reference_number']} | ID: {$req['student_id']}. Please visit the school office.",
    'Claimed'          => "Your School ID (Ref: {$req['reference_number']}) has been successfully claimed. Released by {$u['name']}.",
];

if (isset($notifMap[$newStat])) {
    $msg = "Hello {$req['first_name']} {$req['last_name']},\n\n" . $notifMap[$newStat];
    queueNotification($pdo, $rid, 'System', "ID Status: $newStat", $msg, $req['email'], $req['mobile_number'], $u['id']);
    if (in_array($newStat, ['Approved','Ready for Release'])) {
        queueNotification($pdo, $rid, 'Email', "ID Status: $newStat", $msg, $req['email'], $req['mobile_number'], $u['id']);
        queueNotification($pdo, $rid, 'SMS',   "ID Status: $newStat", $msg, $req['email'], $req['mobile_number'], $u['id']);
    }
}

logActivity($pdo, $u['id'], $u['name'], $u['role'],
    "Status updated to: $newStat", 'Admin', $rid, $req['reference_number']);

echo json_encode([
    'success'    => true,
    'message'    => "Status updated to: $newStat",
    'new_status' => $newStat,
    'request_id' => $rid,
]);
