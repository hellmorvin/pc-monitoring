<?php
require_once '../config/config.php';
require_once '../core/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

$request = $_GET['url'] ?? '';
$parts = explode('/', trim($request, '/'));

if (empty($parts[0])) {
    echo json_encode(['error' => 'API endpoint required']);
    exit;
}

$endpoint = $parts[0];
$id = $parts[1] ?? null;

try {
    $db = Database::getInstance()->getConnection();
    
    switch ($endpoint) {
        case 'computer':
            if (!$id) {
                echo json_encode(['error' => 'Computer ID required']);
                exit;
            }
            
            // Получаем компьютер
            $stmt = $db->prepare("SELECT * FROM computers WHERE id = ?");
            $stmt->execute([$id]);
            $computer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$computer) {
                echo json_encode(['error' => 'Computer not found']);
                exit;
            }
            
            // Получаем последние данные
            $stmt = $db->prepare("
                SELECT * FROM system_data 
                WHERE computer_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$id]);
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
            break;
            
        case 'history':
            if (!$id) {
                echo json_encode(['error' => 'Computer ID required']);
                exit;
            }
            
            $stmt = $db->prepare("
                SELECT * FROM system_data 
                WHERE computer_id = ? 
                ORDER BY created_at ASC 
                LIMIT 60
            ");
            $stmt->execute([$id]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'history' => $history
            ]);
            break;
            
        case 'test':
            echo json_encode([
                'success' => true,
                'message' => 'API работает',
                'time' => date('Y-m-d H:i:s')
            ]);
            break;
            
        default:
            echo json_encode(['error' => 'Unknown endpoint']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}