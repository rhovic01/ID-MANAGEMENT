<?php
// ============================================================
// API: Mark batch as completed (Ready for Release)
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

$u = currentUser();
$bid = (int)($_POST['batch_id'] ?? 0);

if (!$bid) {
    echo json_encode(['success' => false, 'message' => 'Invalid Batch ID.']);
    exit;
}

if (!isAdminOrHigher()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$pdo->beginTransaction();
try {
    // 1. Update batch status
    $stmt = $pdo->prepare("UPDATE batches SET status='Completed' WHERE id=?");
    $stmt->execute([$bid]);

    // 2. Update all requests in this batch
    $stmt = $pdo->prepare("UPDATE requests SET status='Ready for Release' WHERE batch_id=?");
    $stmt->execute([$bid]);

    // 3. Get student info for notifications
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE batch_id=?");
    $stmt->execute([$bid]);
    $requests = $stmt->fetchAll();

    foreach ($requests as $req) {
        $msg = "Hello {$req['first_name']} {$req['last_name']},\n\nYour School ID is READY FOR RELEASE! Ref: {$req['reference_number']} | ID: {$req['student_id']}. Please visit the school office to claim it.";
        queueNotification($pdo, $req['id'], 'System', "ID Status: Ready for Release", $msg, $req['email'], $req['mobile_number'], $u['id']);
        queueNotification($pdo, $req['id'], 'Email',  "ID Status: Ready for Release", $msg, $req['email'], $req['mobile_number'], $u['id']);
        queueNotification($pdo, $req['id'], 'SMS',    "ID Status: Ready for Release", $msg, $req['email'], $req['mobile_number'], $u['id']);
    }

    logActivity($pdo, $u['id'], $u['name'], $u['role'], "Marked Batch #$bid as Completed", 'Batch', $bid);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Batch marked as completed. All IDs are now Ready for Release.']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
