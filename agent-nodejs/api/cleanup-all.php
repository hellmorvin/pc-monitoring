<?php
require_once '../config/config.php';
require_once '../core/Database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();
    
    // Получаем все компьютеры с MAC 0a:00:27:00:00:03
    $stmt = $db->prepare("SELECT id FROM computers WHERE mac_address = '0a:00:27:00:00:03'");
    $stmt->execute();
    $computers = $stmt->fetchAll();
    
    foreach ($computers as $computer) {
        // Удаляем данные этого компьютера
        $stmt2 = $db->prepare("DELETE FROM system_data WHERE computer_id = ?");
        $stmt2->execute([$computer['id']]);
        echo "✅ Удалены данные компьютера ID: {$computer['id']}\n";
    }
    
    // Удаляем компьютеры с этим MAC
    $stmt = $db->prepare("DELETE FROM computers WHERE mac_address = '0a:00:27:00:00:03'");
    $stmt->execute();
    echo "✅ Удалены компьютеры с MAC 0a:00:27:00:00:03\n";
    
    // Сбрасываем AUTO_INCREMENT
    $stmt = $db->prepare("ALTER TABLE computers AUTO_INCREMENT = 1");
    $stmt->execute();
    echo "✅ Сброшен AUTO_INCREMENT для computers\n";
    
    $stmt = $db->prepare("ALTER TABLE system_data AUTO_INCREMENT = 1");
    $stmt->execute();
    echo "✅ Сброшен AUTO_INCREMENT для system_data\n";
    
    echo json_encode(['success' => true, 'message' => 'All data cleared successfully']);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>