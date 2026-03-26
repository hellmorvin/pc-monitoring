<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../core/Database.php';

$computerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$computerId) {
    echo json_encode(['success' => false, 'error' => 'Computer ID required']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // АВТОМАТИЧЕСКОЕ ОБНОВЛЕНИЕ СТАТУСОВ
    $stmt = $db->prepare("
        UPDATE computers 
        SET status = CASE 
            WHEN last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
            ELSE 'offline'
        END
    ");
    $stmt->execute();
    
    // Получаем историю (последние 60 записей)
    $stmt = $db->prepare("
        SELECT * FROM system_data 
        WHERE computer_id = ? 
        ORDER BY created_at ASC 
        LIMIT 60
    ");
    $stmt->execute([$computerId]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'history' => $history
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>