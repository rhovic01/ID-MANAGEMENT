<?php
// ============================================================
// API: Get batch details (list of requests)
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

$bid = (int)($_GET['id'] ?? 0);

if (!$bid) {
    echo json_encode(['success' => false, 'message' => 'Invalid Batch ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT reference_number, first_name, last_name, course, request_type FROM requests WHERE batch_id=? ORDER BY id ASC");
    $stmt->execute([$bid]);
    $requests = $stmt->fetchAll();

    echo json_encode([
        'success'  => true,
        'requests' => $requests
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
