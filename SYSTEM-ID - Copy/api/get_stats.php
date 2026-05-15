<?php
// ============================================================
// API: Get Dashboard Stats (AJAX real-time refresh)
// ============================================================
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode([]); exit; }

require_once '../includes/db.php';

$stats = [];
$queries = [
    'total'            => "SELECT COUNT(*) FROM requests",
    'submitted'        => "SELECT COUNT(*) FROM requests WHERE status='Submitted'",
    'waiting_payment'  => "SELECT COUNT(*) FROM requests WHERE status='Waiting for Payment'",
    'pending_approval' => "SELECT COUNT(*) FROM requests WHERE status='Waiting for Admin Approval'",
    'printing'         => "SELECT COUNT(*) FROM requests WHERE status='Printing Queue'",
    'ready'            => "SELECT COUNT(*) FROM requests WHERE status='Ready for Release'",
    'claimed_today'    => "SELECT COUNT(*) FROM requests WHERE status='Claimed' AND DATE(claimed_at)=CURDATE()",
    'rush_active'      => "SELECT COUNT(*) FROM requests WHERE request_type='Rush' AND status NOT IN ('Claimed','Rejected')",
    'rejected'         => "SELECT COUNT(*) FROM requests WHERE status='Rejected'",
    'approved_wait'    => "SELECT COUNT(*) FROM requests WHERE " . printBatchReadyWhereSQL(),
    'total_users'      => "SELECT COUNT(*) FROM users",
];

foreach ($queries as $k => $q) {
    $stats[$k] = (int)$pdo->query($q)->fetchColumn();
}

echo json_encode($stats);
