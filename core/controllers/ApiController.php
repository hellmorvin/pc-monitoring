<?php
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/Computer.php';
require_once __DIR__ . '/../models/SystemData.php';
require_once __DIR__ . '/../models/Hall.php';

class ApiController extends Controller {
    private $computerModel;
    private $systemDataModel;
    private $hallModel;
    
    public function __construct() {
        $this->computerModel = new Computer();
        $this->systemDataModel = new SystemData();
        $this->hallModel = new Hall();
    }
    
    private function checkApiKey() {
        $headers = getallheaders();
        $apiKey = $headers['X-API-Key'] ?? '';
        
        if ($apiKey !== API_KEY) {
            $this->json(['error' => 'Invalid API Key'], 401);
            return false;
        }
        return true;
    }
    
    public function handleRequest() {
    $method = $_SERVER['REQUEST_METHOD'];
    $path = $_GET['url'] ?? '';
    
    $parts = explode('/', trim($path, '/'));
    $action = $parts[1] ?? '';
    
    if ($method === 'OPTIONS') {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
        exit();
    }
    
    switch ($action) {
        case 'update-status':
            if ($method === 'POST') {
                $this->updateStatus();
            } else {
                $this->json(['error' => 'Method not allowed'], 405);
            }
            break;
            
        case 'register':  // Это должно быть здесь!
            if ($method === 'POST') {
                $this->register();
            } else {
                $this->json(['error' => 'Method not allowed'], 405);
            }
            break;
                
            case 'computer':
                if (isset($parts[2])) {
                    if ($method === 'GET') {
                        $this->getComputerData($parts[2]);
                    } else {
                        $this->json(['error' => 'Method not allowed'], 405);
                    }
                } else {
                    $this->json(['error' => 'Computer ID required'], 400);
                }
                break;
                
            case 'history':
                if (isset($parts[2])) {
                    if ($method === 'GET') {
                        $this->getComputerHistory($parts[2]);
                    } else {
                        $this->json(['error' => 'Method not allowed'], 405);
                    }
                } else {
                    $this->json(['error' => 'Computer ID required'], 400);
                }
                break;
                
            case 'halls':
                if ($method === 'GET') {
                    $this->getHallsWithComputers();
                } else {
                    $this->json(['error' => 'Method not allowed'], 405);
                }
                break;
                
            case 'stats':
                if ($method === 'GET') {
                    $this->getStats();
                } else {
                    $this->json(['error' => 'Method not allowed'], 405);
                }
                break;
                
            default:
                $this->json(['error' => 'Unknown API endpoint'], 404);

                case 'update-full':
    if ($method === 'POST') {
        $this->updateFull();
    } else {
        $this->json(['error' => 'Method not allowed'], 405);
    }
    break;
        }
    }
    
private function updateStatus() {
    if (!$this->checkApiKey()) return;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['computer_id'])) {
        $this->json(['error' => 'Invalid data'], 400);
    }
    
    $computer = $this->computerModel->getById($input['computer_id']);
    if (!$computer) {
        $this->json(['error' => 'Computer not found'], 404);
    }
    
    // Обновляем статус компьютера
    $this->computerModel->update($input['computer_id'], [
        'status' => $input['status'] ?? 'online',
        'last_seen' => date('Y-m-d H:i:s'),
        'ip_address' => $input['ip_address'] ?? $computer['ip_address']
    ]);
    
    // Сохраняем ВСЕ данные
    $systemData = [
        'computer_id' => $input['computer_id'],
        'cpu_load' => $input['cpu_load'] ?? 0,
        'cpu_temp' => $input['cpu_temp'] ?? null,
        'cpu_model' => $input['cpu_model'] ?? null,
        'cpu_cores' => $input['cpu_cores'] ?? null,
        'ram_used' => $input['ram_used'] ?? 0,
        'ram_total' => $input['ram_total'] ?? 0,
        'ram_percent' => $input['ram_percent'] ?? 0,
        'ram_type' => $input['ram_type'] ?? null,
        'ram_speed' => $input['ram_speed'] ?? null,
        'disk_used' => $input['disk_used'] ?? 0,
        'disk_total' => $input['disk_total'] ?? 0,
        'disk_percent' => $input['disk_percent'] ?? 0,
        'disk_type' => $input['disk_type'] ?? null,
        'motherboard' => $input['motherboard'] ?? null,
        'os' => $input['os'] ?? null,
        'gpu_name' => $input['gpu_name'] ?? null,
        'gpu_load' => $input['gpu_load'] ?? null,
        'gpu_temp' => $input['gpu_temp'] ?? null,
        'gpu_memory' => $input['gpu_memory'] ?? null,
        'activity_level' => $input['activity_level'] ?? 'idle',
        'activity_text' => $input['activity_text'] ?? 'Простой',
        'processes' => $input['processes'] ?? 0,
        'uptime' => $input['uptime'] ?? 0,
        'network_speed' => $input['network_speed'] ?? 0
    ];
    
    $this->systemDataModel->create($systemData);
    
    $this->json([
        'success' => true,
        'message' => 'Data received successfully',
        'computer_id' => $input['computer_id']
    ]);
}
    
public function register() {
    if (!$this->checkApiKey()) return;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['mac'])) {
        $this->json(['error' => 'Missing MAC address'], 400);
    }
    
    // Проверяем существование
    $existing = $this->computerModel->findByMac($input['mac']);
    
    if ($existing) {
        // Обновляем существующий
        $this->computerModel->update($existing['id'], [
            'last_seen' => date('Y-m-d H:i:s'),
            'ip_address' => $input['ip'] ?? null,
            'status' => 'online'
        ]);
        $computerId = $existing['id'];
    } else {
        // Создаем новый
        $computerId = $this->computerModel->create([
            'hall_id' => $input['hall_id'] ?? 1,
            'name' => $input['hostname'] ?? 'ПК-' . rand(100, 999),
            'ip_address' => $input['ip'] ?? null,
            'mac_address' => $input['mac'],
            'status' => 'online',
            'last_seen' => date('Y-m-d H:i:s')
        ]);
    }
    
    $this->json([
        'success' => true,
        'computer_id' => $computerId,
        'message' => 'Registered successfully'
    ]);
}
    
    private function getComputerData($id) {
    $computer = $this->computerModel->getById($id);
    
    if (!$computer) {
        $this->json(['error' => 'Computer not found'], 404);
    }
    
    $latestData = $this->systemDataModel->getLatestByComputer($id);
    $hall = $this->hallModel->getById($computer['hall_id']);
    
    // Получаем дополнительные данные
    $networkStats = $this->getNetworkStats($id);
    $temperatureData = $this->getTemperatureData($id);
    
    // Обогащаем latestData дополнительной информацией
    if ($latestData) {
        $latestData['network_stats'] = $networkStats;
        $latestData['temperature_data'] = $temperatureData;
    }
    
    $this->json([
        'success' => true,
        'computer' => $computer,
        'hall' => $hall,
        'latest' => $latestData
    ]);
}
    
    private function getComputerHistory($id) {
        $history = $this->systemDataModel->getHistory($id, 30);
        
        $this->json([
            'success' => true,
            'history' => $history
        ]);
    }
    
    private function getHallsWithComputers() {
        $halls = $this->hallModel->getAll();
        $result = [];
        
        foreach ($halls as $hall) {
            $computers = $this->computerModel->getByHall($hall['id']);
            $result[] = [
                'id' => $hall['id'],
                'name' => $hall['name'],
                'description' => $hall['description'],
                'computers' => $computers,
                'stats' => [
                    'total' => count($computers),
                    'online' => count(array_filter($computers, function($c) { return $c['status'] === 'online'; })),
                    'offline' => count(array_filter($computers, function($c) { return $c['status'] === 'offline'; })),
                    'issues' => count(array_filter($computers, function($c) { return in_array($c['status'], ['rebooting', 'maintenance']); }))
                ]
            ];
        }
        
        $this->json([
            'success' => true,
            'halls' => $result
        ]);
    }
    
    private function getStats() {
        $stats = [
            'computers' => $this->computerModel->getStats(),
            'halls' => count($this->hallModel->getAll())
        ];
        
        $this->json([
            'success' => true,
            'stats' => $stats
        ]);
    }
    
    protected function json($data, $code = 200) {
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        http_response_code($code);
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function getNetworkStats($computerId) {
    try {
        // Здесь должен быть запрос к реальным данным сети
        // Пока возвращаем тестовые данные
        return [
            'download_speed' => rand(10, 100) . ' MB/s',
            'upload_speed' => rand(5, 50) . ' MB/s',
            'ping' => rand(1, 30) . ' ms',
            'packets_sent' => rand(1000, 10000),
            'packets_received' => rand(1000, 10000),
            'packets_lost' => rand(0, 5)
        ];
    } catch (Exception $e) {
        return null;
    }
}

private function getTemperatureData($computerId) {
    try {
        // Здесь должен быть запрос к реальным датчикам температуры
        // Пока возвращаем тестовые данные
        return [
            'cpu' => rand(35, 65) . '°C',
            'gpu' => rand(30, 70) . '°C',
            'motherboard' => rand(25, 45) . '°C',
            'hdd' => rand(25, 40) . '°C'
        ];
    } catch (Exception $e) {
        return null;
    }
}

public function updateFull() {
    if (!$this->checkApiKey()) return;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['computer_id'])) {
        $this->json(['error' => 'Invalid data'], 400);
    }
    
    // Проверяем существование компьютера
    $computer = $this->computerModel->getById($input['computer_id']);
    if (!$computer) {
        $this->json(['error' => 'Computer not found'], 404);
    }
    
    // Обновляем компьютер
    $this->computerModel->update($input['computer_id'], [
        'status' => $input['status'] ?? 'online',
        'last_seen' => date('Y-m-d H:i:s'),
        'ip_address' => $input['ip_address'] ?? $computer['ip_address']
    ]);
    
    // Сохраняем данные
    $systemData = [
        'computer_id' => $input['computer_id'],
        'cpu_load' => $input['cpu_load'] ?? 0,
        'cpu_temp' => $input['cpu_temp'] ?? null,
        'cpu_model' => $input['cpu_model'] ?? null,
        'cpu_cores' => $input['cpu_cores'] ?? null,
        'ram_used' => $input['ram_used'] ?? 0,
        'ram_total' => $input['ram_total'] ?? 0,
        'ram_percent' => $input['ram_percent'] ?? 0,
        'ram_type' => $input['ram_type'] ?? null,
        'ram_speed' => $input['ram_speed'] ?? null,
        'disk_used' => $input['disk_used'] ?? 0,
        'disk_total' => $input['disk_total'] ?? 0,
        'disk_percent' => $input['disk_percent'] ?? 0,
        'disk_type' => $input['disk_type'] ?? null,
        'motherboard' => $input['motherboard'] ?? null,
        'os' => $input['os'] ?? null,
        'gpu_name' => $input['gpu_name'] ?? null,
        'gpu_load' => $input['gpu_load'] ?? null,
        'gpu_temp' => $input['gpu_temp'] ?? null,
        'activity_level' => $input['activity_level'] ?? 'idle',
        'activity_text' => $input['activity_text'] ?? 'Простой',
        'processes' => $input['processes'] ?? 0,
        'uptime' => $input['uptime'] ?? 0,
        'network_speed' => $input['network_speed'] ?? 0
    ];
    
    $this->systemDataModel->create($systemData);
    
    $this->json([
        'success' => true,
        'message' => 'Data saved successfully',
        'computer_id' => $input['computer_id']
    ]);
}

}