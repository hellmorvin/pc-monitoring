<?php
require_once '../config/config.php';
require_once '../core/Database.php';

// Включаем отображение ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-API-Key, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Проверка API Key
$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? '';

if ($apiKey !== 'pc-monitoring-secret-key-2024') {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['computer_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data - missing computer_id']);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Проверяем компьютер
    $stmt = $db->prepare("SELECT id FROM computers WHERE id = ?");
    $stmt->execute([$input['computer_id']]);
    $computer = $stmt->fetch();
    
    if (!$computer) {
        http_response_code(404);
        echo json_encode(['error' => 'Computer not found']);
        exit();
    }
    
    // Обновляем статус компьютера (обновляем last_seen)
    $stmt = $db->prepare("UPDATE computers SET last_seen = NOW(), status = 'online', ip_address = ? WHERE id = ?");
    $stmt->execute([
        $input['ip_address'] ?? null,
        $input['computer_id']
    ]);
    
    // Подготовка данных для вставки
    $data = [
        'computer_id' => $input['computer_id'],
        'cpu_load' => isset($input['cpu_load']) ? floatval($input['cpu_load']) : 0,
        'cpu_temp' => isset($input['cpu_temp']) ? $input['cpu_temp'] : null,
        'cpu_model' => $input['cpu_model'] ?? null,
        'cpu_cores' => isset($input['cpu_cores']) ? intval($input['cpu_cores']) : null,
        'ram_used' => isset($input['ram_used']) ? floatval($input['ram_used']) : 0,
        'ram_total' => isset($input['ram_total']) ? floatval($input['ram_total']) : 0,
        'ram_percent' => isset($input['ram_percent']) ? floatval($input['ram_percent']) : 0,
        'ram_type' => $input['ram_type'] ?? null,
        'ram_speed' => isset($input['ram_speed']) ? intval($input['ram_speed']) : null,
        'disk_used' => isset($input['disk_used']) ? floatval($input['disk_used']) : 0,
        'disk_total' => isset($input['disk_total']) ? floatval($input['disk_total']) : 0,
        'disk_percent' => isset($input['disk_percent']) ? floatval($input['disk_percent']) : 0,
        'disk_type' => $input['disk_type'] ?? null,
        'motherboard' => $input['motherboard'] ?? null,
        'os' => $input['os'] ?? null,
        'gpu_name' => $input['gpu_name'] ?? null,
        'gpu_load' => isset($input['gpu_load']) ? floatval($input['gpu_load']) : null,
        'gpu_temp' => isset($input['gpu_temp']) ? floatval($input['gpu_temp']) : null,
        'gpu_memory' => isset($input['gpu_memory']) ? floatval($input['gpu_memory']) : null,
        'activity_level' => $input['activity_level'] ?? 'idle',
        'activity_text' => $input['activity_text'] ?? 'Простой',
        'processes' => isset($input['processes']) ? intval($input['processes']) : 0,
        'uptime' => isset($input['uptime']) ? intval($input['uptime']) : 0,
        'network_speed' => isset($input['network_speed']) ? floatval($input['network_speed']) : 0
    ];
    
    // Сохраняем данные
    $sql = "INSERT INTO system_data (
        computer_id, cpu_load, cpu_temp, cpu_model, cpu_cores,
        ram_used, ram_total, ram_percent, ram_type, ram_speed,
        disk_used, disk_total, disk_percent, disk_type,
        motherboard, os,
        gpu_name, gpu_load, gpu_temp, gpu_memory,
        activity_level, activity_text,
        processes, uptime, network_speed
    ) VALUES (
        :computer_id, :cpu_load, :cpu_temp, :cpu_model, :cpu_cores,
        :ram_used, :ram_total, :ram_percent, :ram_type, :ram_speed,
        :disk_used, :disk_total, :disk_percent, :disk_type,
        :motherboard, :os,
        :gpu_name, :gpu_load, :gpu_temp, :gpu_memory,
        :activity_level, :activity_text,
        :processes, :uptime, :network_speed
    )";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($data);
    
    // ВАЖНО: Обновляем статус всех компьютеров на основе времени last_seen
    $stmt = $db->prepare("
        UPDATE computers 
        SET status = CASE 
            WHEN last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
            ELSE 'offline'
        END
    ");
    $stmt->execute();
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Data saved successfully',
            'computer_id' => $input['computer_id']
        ]);
    } else {
        $error = $stmt->errorInfo();
        throw new Exception("Insert failed: " . $error[2]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>