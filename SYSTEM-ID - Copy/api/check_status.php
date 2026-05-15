<?php
// ============================================================
// API: Check Request Status (public, for tracker)
// ============================================================
header('Content-Type: application/json');

$ref = trim($_GET['ref'] ?? '');
if (!$ref) { echo json_encode(['found' => false]); exit; }

require_once '../includes/db.php';

$stmt = $pdo->prepare("SELECT reference_number, student_id, first_name, last_name,
    status, payment_status, request_type, updated_at FROM requests WHERE reference_number=?");
$stmt->execute([$ref]);
$r = $stmt->fetch();

if (!$r) {
    echo json_encode(['found' => false]);
} else {
    echo json_encode([
        'found'            => true,
        'reference_number' => $r['reference_number'],
        'student_id'       => $r['student_id'],
        'name'             => $r['first_name'] . ' ' . $r['last_name'],
        'status'           => $r['status'],
        'payment_status'   => $r['payment_status'],
        'request_type'     => $r['request_type'],
        'updated_at'       => $r['updated_at'],
    ]);
}
