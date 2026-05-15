<?php
// ============================================================
// API: Approval pipeline rows (JSON — staff session)
// Same rules as admin/processing.php
// ============================================================
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'rows' => []]);
    exit;
}

require_once __DIR__ . '/../includes/auth.php';

if (!isAdminOrHigher()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'rows' => []]);
    exit;
}

$ap = approvalPipelineWhereSQL();
$sql = 'SELECT id, reference_number, queue_number, first_name, last_name, student_id, course,
        request_type, payment_status, status, submitted_at
        FROM requests WHERE ' . $ap . ' ORDER BY ' . approvalPipelineOrderSQL() . ' LIMIT 18';
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'rows' => $rows, 'fetched_at' => date('c')]);
