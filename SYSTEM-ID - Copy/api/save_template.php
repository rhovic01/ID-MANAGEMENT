<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin', 'Admin']);
require_once '../includes/db.php';

header('Content-Type: application/json');

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if ($data) {
    try {
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('id_template_config', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$json, $json]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
}
