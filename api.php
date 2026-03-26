<?php
require_once 'config/config.php';
require_once 'core/Database.php';
require_once 'core/Model.php';
require_once 'core/models/Computer.php';
require_once 'core/models/SystemData.php';

// Разрешаем CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
header("Content-Type: application/json");

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Проверяем метод
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST']);
    exit();
}

// Проверка API ключа
$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? '';
if ($apiKey !== 'pc-monitoring-secret-key-2024') {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit();
}

// Получаем данные
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON data']);
    exit();
}

// Проверяем наличие computer_id
if (!isset($input['computer_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing computer_id']);
    exit();
}

try {
    $computerModel = new Computer();
    $systemDataModel = new SystemData();
    
    // Проверяем существование компьютера
    $computer = $computerModel->getById($input['computer_id']);
    
    if (!$computer) {
        http_response_code(404);
        echo json_encode(['error' => 'Computer not found']);
        exit();
    }
    
    // Обновляем статус
    $status = $input['status'] ?? 'online';
    $computerModel->updateStatus($input['computer_id'], $status);
    
    // Сохраняем данные
    $systemData = [
        'computer_id' => $input['computer_id'],
        'cpu_load' => isset($input['cpu_load']) ? floatval($input['cpu_load']) : 0,
        'ram_used' => isset($input['ram_used']) ? floatval($input['ram_used']) : 0,
        'ram_total' => isset($input['ram_total']) ? floatval($input['ram_total']) : 0,
        'disk_used' => isset($input['disk_used']) ? floatval($input['disk_used']) : 0,
        'disk_total' => isset($input['disk_total']) ? floatval($input['disk_total']) : 0,
        'cpu_temp' => $input['cpu_temp'] ?? null,
        'processes' => $input['processes'] ?? null,
        'uptime' => $input['uptime'] ?? null,
        'network_speed' => $input['network_speed'] ?? null,
        'ram_percent' => $input['ram_percent'] ?? null,
        'disk_percent' => $input['disk_percent'] ?? null
    ];
    
    $systemDataModel->create($systemData);
    
    // Успешный ответ
    echo json_encode([
        'success' => true,
        'message' => 'Data received successfully',
        'computer_id' => $input['computer_id'],
        'status' => $status,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}