<?php
// Этот файл нужно запускать каждую минуту через планировщик Windows
require_once '../config/config.php';
require_once '../core/Database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();
    
    // Обновляем статус всех компьютеров на основе времени последнего обновления
    // Если last_seen больше 2 минут назад - оффлайн, иначе онлайн
    $stmt = $db->prepare("
        UPDATE computers 
        SET status = CASE 
            WHEN last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
            ELSE 'offline'
        END
    ");
    $stmt->execute();
    
    $updated = $stmt->rowCount();
    
    echo json_encode([
        'success' => true, 
        'message' => "Updated $updated computers",
        'time' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>