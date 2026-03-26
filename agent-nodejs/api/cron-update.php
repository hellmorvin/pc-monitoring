<?php
require_once '../config/config.php';
require_once '../core/Database.php';

// Этот скрипт можно запускать по крону каждую минуту
try {
    $db = Database::getInstance()->getConnection();
    
    // Обновляем статус всех компьютеров на основе last_seen
    $stmt = $db->prepare("
        UPDATE computers 
        SET status = CASE 
            WHEN last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
            ELSE 'offline'
        END
    ");
    $stmt->execute();
    
    echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>