<?php
require_once '../config/config.php';
require_once '../core/Database.php';

// Включаем отображение ошибок для отладки
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-API-Key, Content-Type');

// Логирование для отладки
function debug_log($message, $data = null) {
    $log = date('Y-m-d H:i:s') . " - " . $message;
    if ($data !== null) {
        $log .= ": " . json_encode($data);
    }
    $log .= "\n";
    file_put_contents(__DIR__ . '/api_debug.log', $log, FILE_APPEND);
}

debug_log("Request received", $_SERVER['REQUEST_URI']);
debug_log("Headers", getallheaders());
debug_log("POST data", json_decode(file_get_contents('php://input'), true));

debug_log("=== START REQUEST ===");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    debug_log("OPTIONS request");
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    debug_log("METHOD NOT ALLOWED: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? '';
debug_log("API Key received", $apiKey);

if ($apiKey !== 'pc-monitoring-secret-key-2024') {
    debug_log("Invalid API Key");
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
debug_log("Input data", $input);

if (!$input || !isset($input['computer_id'])) {
    debug_log("Invalid data - missing computer_id");
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data - missing computer_id']);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    debug_log("Database connected");
    
    // Проверяем компьютер
    $stmt = $db->prepare("SELECT id FROM computers WHERE id = ?");
    $stmt->execute([$input['computer_id']]);
    $computer = $stmt->fetch();
    
    if (!$computer) {
        debug_log("Computer not found: " . $input['computer_id']);
        http_response_code(404);
        echo json_encode(['error' => 'Computer not found']);
        exit();
    }
    debug_log("Computer found: " . $input['computer_id']);
    
    // Обновляем статус компьютера
    $stmt = $db->prepare("UPDATE computers SET last_seen = NOW(), status = ?, ip_address = ? WHERE id = ?");
    $stmt->execute([
        $input['status'] ?? 'online',
        $input['ip_address'] ?? null,
        $input['computer_id']
    ]);
    debug_log("Computer status updated");
    
    // Подготовка данных
    $data = [
        'computer_id' => $input['computer_id'],
        'cpu_load' => isset($input['cpu_load']) ? floatval($input['cpu_load']) : 0,
        'cpu_temp' => $input['cpu_temp'] ?? null,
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
    
    debug_log("Prepared data for insert", $data);
    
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
    
    debug_log("Insert result", $result);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Data saved successfully',
            'computer_id' => $input['computer_id']
        ]);
        debug_log("SUCCESS - Data saved");
    } else {
        $error = $stmt->errorInfo();
        debug_log("ERROR - Insert failed", $error);
        throw new Exception("Insert failed: " . $error[2]);
    }
    
} catch (Exception $e) {
    debug_log("EXCEPTION", $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

debug_log("=== END REQUEST ===");
?>