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
    
    // АВТОМАТИЧЕСКОЕ ОБНОВЛЕНИЕ СТАТУСОВ - каждый раз при запросе
    $stmt = $db->prepare("
        UPDATE computers 
        SET status = CASE 
            WHEN last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
            ELSE 'offline'
        END
    ");
    $stmt->execute();
    
    // Получаем компьютер с реальным статусом
    $stmt = $db->prepare("
        SELECT c.*,
            CASE 
                WHEN c.last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
                ELSE 'offline'
            END as real_status
        FROM computers c 
        WHERE c.id = ?
    ");
    $stmt->execute([$computerId]);
    $computer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$computer) {
        echo json_encode(['success' => false, 'error' => 'Computer not found']);
        exit;
    }
    
    // Получаем последние данные
    $stmt = $db->prepare("
        SELECT 
            computer_id, cpu_load, cpu_temp, cpu_model, cpu_cores,
            ram_used, ram_total, ram_percent, ram_type, ram_speed,
            disk_used, disk_total, disk_percent, disk_type,
            motherboard, os,
            gpu_name, gpu_load, gpu_temp, gpu_memory,
            activity_level, activity_text,
            processes, uptime, network_speed,
            created_at
        FROM system_data 
        WHERE computer_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$computerId]);
    $latest = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Получаем зал
    $stmt = $db->prepare("SELECT * FROM halls WHERE id = ?");
    $stmt->execute([$computer['hall_id']]);
    $hall = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'computer' => $computer,
        'latest' => $latest,
        'hall' => $hall
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>