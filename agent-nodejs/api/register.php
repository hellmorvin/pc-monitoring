<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/config.php';
require_once '../core/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? '';
if ($apiKey !== API_KEY) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API Key']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['mac'])) {
    http_response_code(400);
    echo json_encode(['error' => 'MAC address required']);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Логируем для отладки
    file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - MAC: " . $input['mac'] . "\n", FILE_APPEND);
    
    // Проверяем существует ли компьютер с таким MAC
    $stmt = $db->prepare("SELECT id, name FROM computers WHERE mac_address = ?");
    $stmt->execute([$input['mac']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Если существует - обновляем
        $computerId = $existing['id'];
        $computerName = $existing['name'];
        
        file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - Computer exists: ID={$computerId}, Name={$computerName}\n", FILE_APPEND);
        
        $stmt = $db->prepare("
            UPDATE computers 
            SET last_seen = NOW(), 
                status = 'online',
                ip_address = ?,
                hostname = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $input['ip'] ?? null,
            $input['hostname'] ?? null,
            $computerId
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Computer updated successfully',
            'computer_id' => $computerId,
            'computer' => ['id' => $computerId, 'name' => $computerName]
        ]);
        exit();
    }
    
    // Создаем новый компьютер
    file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - Creating new computer\n", FILE_APPEND);
    
    // Получаем количество компьютеров
    $stmt = $db->query("SELECT COUNT(*) as count FROM computers");
    $count = $stmt->fetch()['count'];
    $nextNumber = $count + 1;
    
    // Формируем имя ПК-01, ПК-02 и т.д.
    $computerName = 'ПК-' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
    
    file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - New name: {$computerName}\n", FILE_APPEND);
    
    $stmt = $db->prepare("
        INSERT INTO computers (
            name, hall_id, ip_address, mac_address, status, last_seen, hostname
        ) VALUES (?, ?, ?, ?, 'online', NOW(), ?)
    ");
    $stmt->execute([
        $computerName,
        $input['hall_id'] ?? 1,
        $input['ip'] ?? null,
        $input['mac'],
        $input['hostname'] ?? null
    ]);
    $computerId = $db->lastInsertId();
    
    file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - Created ID: {$computerId}\n", FILE_APPEND);
    
    echo json_encode([
        'success' => true,
        'message' => 'Computer registered successfully',
        'computer_id' => $computerId,
        'computer' => ['id' => $computerId, 'name' => $computerName]
    ]);
    
} catch (Exception $e) {
    file_put_contents('register_debug.log', date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>