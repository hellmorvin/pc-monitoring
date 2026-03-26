<?php
require_once '../config/config.php';
require_once '../core/Database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();
    
    // Удаляем данные компьютера с MAC 0a:00:27:00:00:03
    $stmt = $db->prepare("DELETE FROM system_data WHERE computer_id IN (SELECT id FROM computers WHERE mac_address = '0a:00:27:00:00:03')");
    $stmt->execute();
    
    $stmt = $db->prepare("DELETE FROM computers WHERE mac_address = '0a:00:27:00:00:03'");
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Computer deleted successfully']);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>