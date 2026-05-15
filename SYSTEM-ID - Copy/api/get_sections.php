<?php
// ============================================================
// API: Get Sections — DB-backed, falls back to defaults
// ============================================================
header('Content-Type: application/json');

$course = trim($_GET['course'] ?? '');
$year   = trim($_GET['year']   ?? '');

if (!$course || !$year) {
    echo json_encode(['sections' => []]);
    exit;
}

require_once '../includes/db.php';

try {
    $stmt = $pdo->prepare(
        "SELECT section FROM sections
         WHERE course = ? AND year_level = ?
         ORDER BY section ASC"
    );
    $stmt->execute([$course, $year]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $rows = [];
}

// Fallback: generate defaults if the DB returned nothing
if (empty($rows)) {
    $largeCourses = [
        'Bachelor of Science in Criminology',
        'Bachelor of Science in Business Administration',
        'Bachelor of Science in Information Technology',
    ];
    $rows = in_array($course, $largeCourses)
        ? ['A','B','C','D','E','F']
        : ['A','B','C','D'];
}

echo json_encode([
    'sections' => $rows,
    'course'   => $course,
    'year'     => $year,
    'count'    => count($rows),
]);
