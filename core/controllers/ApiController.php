<?php
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/Computer.php';
require_once __DIR__ . '/../models/SystemData.php';
require_once __DIR__ . '/../models/Hall.php';
require_once __DIR__ . '/../Database.php';

class ApiController extends Controller {
    private $computerModel;
    private $systemDataModel;
    private $hallModel;
    private $db;
    
    public function __construct() {
        $this->computerModel = new Computer();
        $this->systemDataModel = new SystemData();
        $this->hallModel = new Hall();
        $this->db = Database::getInstance();
    }

    private function ensureScreenshotsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS screenshots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            computer_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            filename VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
            INDEX idx_screenshots_computer (computer_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->query($sql);
    }

    private function ensureNotificationsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            computer_id INT NULL,
            type VARCHAR(50) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
            INDEX idx_notifications_computer (computer_id, type, is_read, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->query($sql);
    }

    private function createNotification($type, $message, $computerId = null) {
        $this->ensureNotificationsTable();
        $this->db->query(
            "INSERT INTO notifications (computer_id, type, message) VALUES (?, ?, ?)",
            [$computerId !== null ? (int)$computerId : null, $type, $message]
        );
    }

    private function columnExists(string $table, string $column): bool {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            [$table, $column]
        )->fetch();
        return (int)($row['total'] ?? 0) > 0;
    }

    private function ensureComputerRemoteColumns() {
        if (!$this->columnExists('computers', 'rdp_enabled')) {
            $this->db->query("ALTER TABLE computers ADD COLUMN rdp_enabled TINYINT(1) DEFAULT 0 AFTER last_seen");
        }
        if (!$this->columnExists('computers', 'rdp_port')) {
            $this->db->query("ALTER TABLE computers ADD COLUMN rdp_port INT DEFAULT 3389 AFTER rdp_enabled");
        }
        if (!$this->columnExists('computers', 'rdp_updated_at')) {
            $this->db->query("ALTER TABLE computers ADD COLUMN rdp_updated_at TIMESTAMP NULL AFTER rdp_port");
        }
    }

    private function collectRemoteAccessData(array $input): array {
        if (!array_key_exists('rdp_enabled', $input) && !array_key_exists('rdp_port', $input)) {
            return [];
        }

        $enabled = !empty($input['rdp_enabled']);
        $port = isset($input['rdp_port']) && is_numeric($input['rdp_port'])
            ? max(1, min(65535, (int)$input['rdp_port']))
            : 3389;

        return [
            'rdp_enabled' => $enabled ? 1 : 0,
            'rdp_port' => $port,
            'rdp_updated_at' => date('Y-m-d H:i:s')
        ];
    }

    private function apiSuccess(array $data = [], int $code = 200) {
        $payload = array_merge(['success' => true], $data);
        $this->json($payload, $code);
    }

    private function apiError(string $errorCode, string $message, int $code = 400, bool $retryable = false, array $meta = []) {
        $payload = array_merge([
            'success' => false,
            'error' => $message,
            'error_code' => $errorCode,
            'retryable' => $retryable
        ], $meta);
        $this->json($payload, $code);
    }

    private function getApiKeyFromHeaders(): string {
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        foreach ($headers as $name => $value) {
            if (strtolower((string)$name) === 'x-api-key') {
                return (string)$value;
            }
        }

        return (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
    }
    
    private function checkApiKey() {
        $apiKey = $this->getApiKeyFromHeaders();
        
        if ($apiKey !== API_KEY) {
            $this->apiError('INVALID_API_KEY', 'Invalid API Key', 401, false);
            return false;
        }
        return true;
    }

    /**
     * Имя ПК из hostname агента (безопасные символы, длина).
     */
    private function sanitizeHostnameAsComputerName(string $hostname, int $hallId): string {
        $h = trim($hostname);
        $h = preg_replace('/[\x00-\x1f<>"]+/u', '', $h);
        if (function_exists('mb_substr')) {
            $h = mb_substr($h, 0, 64, 'UTF-8');
        } else {
            $h = substr($h, 0, 64);
        }
        $h = trim($h);
        if ($h === '') {
            return $this->computerModel->getNextSequentialPcNameInHall($hallId);
        }
        return $h;
    }

    private function normalizeMacAddress(string $mac): string {
        $mac = strtolower(trim($mac));
        if ($mac === '' || $mac === '00:00:00:00:00:00') {
            return '';
        }

        $hex = preg_replace('/[^0-9a-f]/', '', $mac);
        if (strlen($hex) !== 12) {
            return '';
        }

        return implode(':', str_split($hex, 2));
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
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'register':
                if ($method === 'POST') {
                    $this->register();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'computer':
                if (isset($parts[2])) {
                    if ($method === 'GET') {
                        $this->getComputerData((int)$parts[2]);
                    } else {
                        $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                    }
                } else {
                    $this->apiError('MISSING_COMPUTER_ID', 'Computer ID required', 400, false);
                }
                break;

            case 'history':
                if (isset($parts[2])) {
                    if ($method === 'GET') {
                        $this->getComputerHistory((int)$parts[2]);
                    } else {
                        $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                    }
                } else {
                    $this->apiError('MISSING_COMPUTER_ID', 'Computer ID required', 400, false);
                }
                break;

            case 'halls':
                if ($method === 'GET') {
                    $this->getHallsWithComputers();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'halls-stats':
                if ($method === 'GET') {
                    $this->getHallsStats();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'stats':
                if ($method === 'GET') {
                    $this->getStats();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'health':
                if ($method === 'GET') {
                    $this->getHealth();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'ops':
                if ($method === 'GET') {
                    $this->getOpsStatus();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'commands':
                if (!$this->checkApiKey()) {
                    return;
                }
                if (isset($parts[2]) && $method === 'GET') {
                    $this->getPendingCommands((int)$parts[2]);
                } elseif (isset($parts[2], $parts[3]) && $parts[3] === 'complete' && $method === 'POST') {
                    $this->completeCommand((int)$parts[2]);
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'upload-screenshot':
                if (!$this->checkApiKey()) return;
                if ($method === 'POST') {
                    $this->uploadScreenshot();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'screenshots':
                if (isset($parts[2]) && $method === 'GET') {
                    $this->getLatestScreenshot((int)$parts[2]);
                } else {
                    $this->apiError('MISSING_COMPUTER_ID', 'Computer ID required', 400, false);
                }
                break;

            case 'notifications':
                if ($method === 'GET') {
                    $this->getNotifications();
                } elseif ($method === 'POST') {
                    $this->markNotificationRead();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            case 'update-full':
                if ($method === 'POST') {
                    $this->updateFull();
                } else {
                    $this->apiError('METHOD_NOT_ALLOWED', 'Method not allowed', 405, false);
                }
                break;

            default:
                $this->apiError('UNKNOWN_ENDPOINT', 'Unknown API endpoint', 404, false);
        }
    }

    private function getJsonInput(): array {
        $input = json_decode(file_get_contents('php://input'), true);
        return is_array($input) ? $input : [];
    }

    private function normalizeStatus($status): string {
        $allowed = ['online', 'offline', 'away', 'rebooting', 'maintenance'];
        $status = strtolower(trim((string)$status));
        return in_array($status, $allowed, true) ? $status : 'online';
    }

    private function clampNumber($value, float $min, float $max, float $fallback = 0.0): float {
        if (!is_numeric($value)) {
            return $fallback;
        }
        $number = (float)$value;
        if ($number < $min) {
            return $min;
        }
        if ($number > $max) {
            return $max;
        }
        return $number;
    }

    private function sanitizeSystemData(array $input, int $computerId): array {
        return [
            'computer_id' => $computerId,
            'cpu_load' => $this->clampNumber($input['cpu_load'] ?? 0, 0, 100),
            'cpu_temp' => isset($input['cpu_temp']) ? $this->clampNumber($input['cpu_temp'], 0, 150, 0) : null,
            'cpu_model' => !empty($input['cpu_model']) ? (string)$input['cpu_model'] : null,
            'cpu_cores' => isset($input['cpu_cores']) ? (int)$input['cpu_cores'] : null,
            'ram_used' => $this->clampNumber($input['ram_used'] ?? 0, 0, 65536),
            'ram_total' => $this->clampNumber($input['ram_total'] ?? 0, 0, 65536),
            'ram_percent' => $this->clampNumber($input['ram_percent'] ?? 0, 0, 100),
            'ram_type' => !empty($input['ram_type']) ? (string)$input['ram_type'] : null,
            'ram_speed' => isset($input['ram_speed']) ? (int)$input['ram_speed'] : null,
            'disk_used' => $this->clampNumber($input['disk_used'] ?? 0, 0, 131072),
            'disk_total' => $this->clampNumber($input['disk_total'] ?? 0, 0, 131072),
            'disk_percent' => $this->clampNumber($input['disk_percent'] ?? 0, 0, 100),
            'disk_type' => !empty($input['disk_type']) ? (string)$input['disk_type'] : null,
            'motherboard' => !empty($input['motherboard']) ? (string)$input['motherboard'] : null,
            'os' => !empty($input['os']) ? (string)$input['os'] : null,
            'gpu_name' => !empty($input['gpu_name']) ? (string)$input['gpu_name'] : null,
            'gpu_load' => isset($input['gpu_load']) ? $this->clampNumber($input['gpu_load'], 0, 100, 0) : null,
            'gpu_temp' => isset($input['gpu_temp']) ? $this->clampNumber($input['gpu_temp'], 0, 150, 0) : null,
            'gpu_memory' => !empty($input['gpu_memory']) ? (string)$input['gpu_memory'] : null,
            'activity_level' => !empty($input['activity_level']) ? (string)$input['activity_level'] : 'idle',
            'activity_text' => !empty($input['activity_text']) ? (string)$input['activity_text'] : 'Простой',
            'processes' => isset($input['processes']) ? (int)$input['processes'] : 0,
            'uptime' => isset($input['uptime']) ? max(0, (int)$input['uptime']) : 0,
            'network_speed' => $this->clampNumber($input['network_speed'] ?? 0, 0, 100000)
        ];
    }

    private function updateStatus() {
        if (!$this->checkApiKey()) {
            return;
        }

        $input = $this->getJsonInput();
        $computerId = (int)($input['computer_id'] ?? 0);
        if ($computerId <= 0) {
            $this->apiError('INVALID_COMPUTER_ID', 'Invalid computer_id', 400, false);
            return;
        }

        $computer = $this->computerModel->getById($computerId);
        if (!$computer) {
            $this->apiError('COMPUTER_NOT_FOUND', 'Computer not found', 404, false);
            return;
        }

        $incomingMac = $this->normalizeMacAddress((string)($input['mac'] ?? $input['mac_address'] ?? ''));
        $storedMac = $this->normalizeMacAddress((string)($computer['mac_address'] ?? ''));
        if ($incomingMac !== '' && $storedMac !== '' && $incomingMac !== $storedMac) {
            $this->apiError(
                'COMPUTER_ID_MISMATCH',
                'computer_id belongs to another computer; re-registration required',
                409,
                false
            );
            return;
        }

        $ipAddress = trim((string)($input['ip_address'] ?? $computer['ip_address'] ?? ''));
        $incomingStatus = $this->normalizeStatus($input['status'] ?? 'online');
        $currentStatus = $this->normalizeStatus($computer['status'] ?? 'online');
        $status = $incomingStatus;
        // Keep maintenance manual, but let a restarted agent clear rebooting once it is online again.
        if ($currentStatus === 'maintenance' && in_array($incomingStatus, ['online', 'away'], true)) {
            $status = $currentStatus;
        }
        $systemData = $this->sanitizeSystemData($input, $computerId);
        $updateData = [
            'status' => $status,
            'last_seen' => date('Y-m-d H:i:s'),
            'ip_address' => $ipAddress !== '' ? $ipAddress : ($computer['ip_address'] ?? null)
        ];
        $nameMode = strtolower(trim((string)($input['register_name_mode'] ?? '')));
        if ($nameMode === 'hostname') {
            $hostnameName = $this->sanitizeHostnameAsComputerName((string)($input['hostname'] ?? ''), (int)($computer['hall_id'] ?? 1));
            if ($hostnameName !== '') {
                $updateData['name'] = $hostnameName;
            }
        }
        $remoteAccessData = $this->collectRemoteAccessData($input);
        if ($remoteAccessData) {
            $this->ensureComputerRemoteColumns();
            $updateData = array_merge($updateData, $remoteAccessData);
        }

        try {
            $this->db->beginTransaction();
            $this->computerModel->update($computerId, $updateData);
            $this->systemDataModel->create($systemData);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->apiError('INGEST_DB_ERROR', 'Failed to save monitoring data', 500, true);
        }

        // Generate alerts for threshold breaches
        try {
            if (isset($systemData['cpu_load']) && $systemData['cpu_load'] > 90) {
                $this->createNotification('cpu_high', 'CPU load > 90% on computer ' . ($computer['name'] ?? $computerId), $computerId);
            }
            if (isset($systemData['ram_percent']) && $systemData['ram_percent'] > 90) {
                $this->createNotification('ram_high', 'RAM usage > 90% on computer ' . ($computer['name'] ?? $computerId), $computerId);
            }
            if (isset($systemData['disk_percent']) && $systemData['disk_percent'] > 90) {
                $this->createNotification('disk_low', 'Disk free <10% on computer ' . ($computer['name'] ?? $computerId), $computerId);
            }
        } catch (Throwable $e) {
            // ignore notification failures
        }

        $this->apiSuccess([
            'message' => 'Data received successfully',
            'computer_id' => $computerId
        ]);
    }

    private function uploadScreenshot() {
        $input = $this->getJsonInput();
        $computerId = (int)($input['computer_id'] ?? 0);
        $filename = trim((string)($input['filename'] ?? 'screenshot.jpg'));
        $base64 = $input['image_base64'] ?? '';

        if ($computerId <= 0 || $base64 === '') {
            $this->apiError('INVALID_PAYLOAD', 'computer_id and image_base64 required', 400, false);
            return;
        }

        $this->ensureScreenshotsTable();

        $dir = __DIR__ . '/../../public/screenshots';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $data = base64_decode($base64);
        if ($data === false) {
            $this->apiError('INVALID_IMAGE', 'Invalid base64 image', 400, false);
            return;
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        $path = $dir . DIRECTORY_SEPARATOR . $computerId . '_' . time() . '_' . $safeName;
        file_put_contents($path, $data);

        // Save record
        $this->db->query(
            "INSERT INTO screenshots (computer_id, file_path, filename) VALUES (?, ?, ?)",
            [$computerId, substr($path, strlen(__DIR__ . '/../../public/') ), $filename]
        );

        $this->createNotification('screenshot', 'New screenshot available for computer ' . $computerId, $computerId);

        $this->apiSuccess(['message' => 'Screenshot saved']);
    }

    private function getLatestScreenshot($computerId) {
        if ($computerId <= 0) {
            $this->apiError('INVALID_COMPUTER_ID', 'Invalid computer id', 400, false);
            return;
        }
        $this->ensureScreenshotsTable();
        $row = $this->db->query(
            "SELECT * FROM screenshots WHERE computer_id = ? ORDER BY created_at DESC LIMIT 1",
            [(int)$computerId]
        )->fetch();
        if (!$row) {
            $this->apiError('NOT_FOUND', 'No screenshot found', 404, false);
            return;
        }
        $filePath = __DIR__ . '/../../public/' . ltrim($row['file_path'], '/\\');
        if (!file_exists($filePath)) {
            $this->apiError('NOT_FOUND', 'File not found', 404, false);
            return;
        }
        $data = base64_encode(file_get_contents($filePath));
        $this->apiSuccess(['filename' => $row['filename'], 'image_base64' => $data, 'created_at' => $row['created_at']]);
    }

    private function getNotifications() {
        $this->ensureNotificationsTable();
        $params = [];
        $sql = "SELECT * FROM notifications WHERE 1=1";
        if (isset($_GET['computer_id']) && (int)$_GET['computer_id'] > 0) {
            $sql .= " AND computer_id = ?";
            $params[] = (int)$_GET['computer_id'];
        }
        if (isset($_GET['type']) && $_GET['type'] !== '') {
            $sql .= " AND type = ?";
            $params[] = trim((string)$_GET['type']);
        }
        $sql .= " ORDER BY created_at DESC LIMIT 200";
        $rows = $this->db->query($sql, $params)->fetchAll();
        $this->apiSuccess(['notifications' => $rows]);
    }

    private function markNotificationRead() {
        $input = $this->getJsonInput();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            $this->apiError('INVALID_ID', 'Invalid notification id', 400, false);
            return;
        }
        $this->ensureNotificationsTable();
        $this->db->query("UPDATE notifications SET is_read = 1 WHERE id = ?", [$id]);
        $this->apiSuccess(['message' => 'Marked read']);
    }

    public function register() {
        if (!$this->checkApiKey()) {
            return;
        }

        $input = $this->getJsonInput();
        $mac = $this->normalizeMacAddress((string)($input['mac'] ?? $input['mac_address'] ?? ''));
        if ($mac === '') {
            $this->apiError('MISSING_MAC_ADDRESS', 'Missing MAC address', 400, false);
            return;
        }

        $hostname = trim((string)($input['hostname'] ?? ''));
        $hallId = max(1, (int)($input['hall_id'] ?? 1));
        $ip = trim((string)($input['ip'] ?? ''));
        $nameMode = strtolower(trim((string)($input['register_name_mode'] ?? '')));
        $clientName = trim((string)($input['name'] ?? ''));
        $remoteAccessData = $this->collectRemoteAccessData($input);
        if ($remoteAccessData) {
            $this->ensureComputerRemoteColumns();
        }

        $existing = $this->computerModel->findByMac($mac);

        if (!$existing) {
            if ($nameMode === 'hostname') {
                $name = $this->sanitizeHostnameAsComputerName($hostname, $hallId);
            } elseif ($nameMode === 'sequential') {
                $name = $this->computerModel->getNextSequentialPcNameInHall($hallId);
            } else {
                $name = $clientName !== '' ? $clientName : $hostname;
                if ($name === '') {
                    $name = $this->computerModel->getNextSequentialPcNameInHall($hallId);
                }
                if ($name === '') {
                    $name = 'ПК-' . rand(100, 999);
                }
            }
        }

        if ($existing) {
            $updateData = [
                'last_seen' => date('Y-m-d H:i:s'),
                'ip_address' => $ip !== '' ? $ip : ($existing['ip_address'] ?? null),
                'status' => 'online',
                'hall_id' => $hallId
            ];
            if ($remoteAccessData) {
                $updateData = array_merge($updateData, $remoteAccessData);
            }
            if ($nameMode === 'hostname') {
                $hostnameName = $this->sanitizeHostnameAsComputerName($hostname, $hallId);
                if ($hostnameName !== '') {
                    $updateData['name'] = $hostnameName;
                }
            }
            $this->computerModel->update($existing['id'], $updateData);
            $computerId = (int)$existing['id'];
            $computer = $this->computerModel->getById($computerId);
        } else {
            $computerId = (int)$this->computerModel->create(array_merge([
                'hall_id' => $hallId,
                'name' => $name,
                'ip_address' => $ip !== '' ? $ip : null,
                'mac_address' => $mac,
                'status' => 'online',
                'last_seen' => date('Y-m-d H:i:s')
            ], $remoteAccessData));
            $computer = $this->computerModel->getById($computerId);
        }

        $this->apiSuccess([
            'computer_id' => $computerId,
            'computer' => $computer,
            'message' => 'Registered successfully'
        ]);
    }
    
    private function getComputerData($id) {
        $computer = $this->computerModel->getById($id);
        
        if (!$computer) {
            $this->apiError('COMPUTER_NOT_FOUND', 'Computer not found', 404, false);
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
        
        $this->apiSuccess([
            'computer' => $computer,
            'hall' => $hall,
            'latest' => $latestData
        ]);
    }
    
    private function getComputerHistory($id) {
        $history = $this->systemDataModel->getHistory($id, 30);
        
        $this->apiSuccess([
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
                    'online' => count(array_filter($computers, function($c) { return ($c['real_status'] ?? 'offline') === 'online'; })),
                    'offline' => count(array_filter($computers, function($c) { return ($c['real_status'] ?? 'offline') === 'offline'; })),
                    'issues' => count(array_filter($computers, function($c) { return in_array($c['status'], ['rebooting', 'maintenance']); }))
                ]
            ];
        }
        
        $this->apiSuccess([
            'halls' => $result
        ]);
    }
    
    private function getHallsStats() {
        $halls = $this->hallModel->getAll();
        $result = [];

        foreach ($halls as $hall) {
            $computers = $this->computerModel->getByHall($hall['id']);
            $total = count($computers);
            $online = 0;
            $sumCpu = 0;
            $sumRam = 0;
            $samples = 0;

            foreach ($computers as $computer) {
                $realStatus = $computer['real_status'] ?? $computer['status'];
                if ($realStatus === 'online') {
                    $online++;
                }

                if (isset($computer['current_cpu']) && is_numeric($computer['current_cpu'])) {
                    $sumCpu += (float)$computer['current_cpu'];
                    $samples++;
                }
                if (isset($computer['current_ram_percent']) && is_numeric($computer['current_ram_percent'])) {
                    $sumRam += (float)$computer['current_ram_percent'];
                }
            }

            $avgCpu = $samples > 0 ? round($sumCpu / $samples, 1) : 0;
            $avgRam = $samples > 0 ? round($sumRam / $samples, 1) : 0;
            $avgLoad = round(($avgCpu + $avgRam) / 2, 1);

            $result[] = [
                'id' => (int)$hall['id'],
                'name' => $hall['name'],
                'computers_count' => $total,
                'online_count' => $online,
                'avg_cpu_load' => $avgCpu,
                'avg_ram_load' => $avgRam,
                'avg_load' => $avgLoad
            ];
        }

        $this->apiSuccess(['halls' => $result]);
    }

    private function getStats() {
        $stats = [
            'computers' => $this->computerModel->getStats(),
            'halls' => count($this->hallModel->getAll())
        ];
        
        $this->apiSuccess([
            'stats' => $stats
        ]);
    }

    private function getHealth() {
        $this->apiSuccess([
            'service' => 'pc-monitoring-api',
            'time' => date(DATE_ATOM),
            'database' => 'ok'
        ]);
    }

    private function getOpsStatus() {
        $computers = $this->computerModel->getAll();
        $total = count($computers);
        $onlineThreshold = strtotime('-60 seconds');
        $staleThreshold = $onlineThreshold;
        $online = 0;
        $stale = 0;
        $neverSeen = 0;

        foreach ($computers as $computer) {
            if (empty($computer['last_seen'])) {
                $neverSeen++;
                continue;
            }
            $lastSeenTs = strtotime($computer['last_seen']);
            if ($lastSeenTs === false) {
                $neverSeen++;
                continue;
            }
            if ($lastSeenTs >= $onlineThreshold) {
                $online++;
            }
            if ($lastSeenTs < $staleThreshold) {
                $stale++;
            }
        }

        $lastSample = $this->db->query("SELECT MAX(created_at) AS last_sample FROM system_data")->fetch();
        $lastSampleAt = $lastSample['last_sample'] ?? null;
        $sampleAgeSec = null;
        if ($lastSampleAt) {
            $sampleTs = strtotime($lastSampleAt);
            if ($sampleTs !== false) {
                $sampleAgeSec = max(0, time() - $sampleTs);
            }
        }

        $this->apiSuccess([
            'ops' => [
                'total_agents' => $total,
                'online_agents' => $online,
                'stale_agents' => $stale,
                'never_seen_agents' => $neverSeen,
                'last_sample_at' => $lastSampleAt,
                'last_sample_age_sec' => $sampleAgeSec
            ]
        ]);
    }

    private function getPendingCommands($computerId) {
        if ($computerId <= 0) {
            $this->apiError('INVALID_COMPUTER_ID', 'Invalid computer_id', 400, false);
            return;
        }

        $computer = $this->computerModel->getById($computerId);
        if (!$computer) {
            $this->apiError('COMPUTER_NOT_FOUND', 'Computer not found', 404, false);
            return;
        }

        $commands = $this->computerModel->getPendingCommands($computerId, 5);
        $this->apiSuccess(['commands' => $commands]);
    }

    private function completeCommand($commandId) {
        $input = $this->getJsonInput();
        $computerId = (int)($input['computer_id'] ?? 0);
        if ($commandId <= 0 || $computerId <= 0) {
            $this->apiError('INVALID_COMMAND', 'Invalid command completion payload', 400, false);
            return;
        }

        $success = !empty($input['success']);
        $result = (string)($input['result'] ?? '');
        $this->computerModel->completeRemoteCommand($commandId, $computerId, $success, $result);
        $this->apiSuccess(['message' => 'Command completion saved']);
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
    $this->updateStatus();
}

}
