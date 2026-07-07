<?php
require_once __DIR__ . '/../Model.php';

class Computer extends Model {
    protected $table = 'computers';

    private function realStatusSql(): string {
        return "CASE
                WHEN c.last_seen IS NOT NULL AND TIMESTAMPDIFF(SECOND, c.last_seen, NOW()) >= 0 AND TIMESTAMPDIFF(SECOND, c.last_seen, NOW()) < 60 THEN 'online'
                ELSE 'offline'
            END";
    }

    public function getAll($orderBy = null) {
        $sql = "SELECT c.*, " . $this->realStatusSql() . " as real_status FROM computers c";
        if ($orderBy) {
            $sql .= " ORDER BY " . $orderBy;
        }
        return $this->db->query($sql)->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT c.*, " . $this->realStatusSql() . " as real_status FROM computers c WHERE c.id = ? LIMIT 1";
        $result = $this->db->query($sql, [$id])->fetch();
        return $result ?: null;
    }
    
public function getByHall($hall_id) {
    $sql = "SELECT c.*,
            sd.cpu_load as current_cpu,
            sd.cpu_temp,
            sd.ram_used as current_ram,
            sd.disk_used as current_disk,
            sd.ram_total,
            sd.disk_total,
            sd.ram_percent as current_ram_percent,
            sd.disk_percent as current_disk_percent,
            sd.cpu_model,
            sd.cpu_cores,
            sd.ram_type,
            sd.ram_speed,
            sd.disk_type,
            sd.gpu_name,
            sd.gpu_load,
            sd.gpu_temp,
            sd.motherboard,
            sd.os,
            sd.processes,
            sd.uptime,
            sd.created_at as data_updated_at,
            " . $this->realStatusSql() . " as real_status
            FROM computers c
            LEFT JOIN (
                SELECT * FROM system_data s1
                WHERE created_at = (
                    SELECT MAX(created_at)
                    FROM system_data s2
                    WHERE s2.computer_id = s1.computer_id
                )
            ) sd ON c.id = sd.computer_id
            WHERE c.hall_id = ?
            ORDER BY c.name";

    return $this->db->query($sql, [$hall_id])->fetchAll();
}
    
    public function updateStatus($id, $status) {
        $validStatuses = ['online', 'offline', 'rebooting', 'maintenance'];
        if (!in_array($status, $validStatuses)) {
            $status = 'online';
        }
        
        return $this->update($id, [
            'status' => $status
        ]);
    }

    private function ensureCommandsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS agent_commands (
            id INT AUTO_INCREMENT PRIMARY KEY,
            computer_id INT NOT NULL,
            command VARCHAR(32) NOT NULL,
            status ENUM('pending', 'running', 'done', 'failed') DEFAULT 'pending',
            payload JSON NULL,
            result TEXT NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            picked_at TIMESTAMP NULL,
            completed_at TIMESTAMP NULL,
            FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
            INDEX idx_agent_commands_pending (computer_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->query($sql);
    }

    public function queueRemoteCommand($computerId, $command, $createdBy = null, array $payload = []) {
        $this->ensureCommandsTable();
        // Allow additional agent commands such as screenshots
        $validCommands = ['reboot', 'shutdown', 'screenshot', 'enable-rdp'];
        if (!in_array($command, $validCommands, true)) {
            return false;
        }

        $this->db->query(
            "INSERT INTO agent_commands (computer_id, command, payload, created_by) VALUES (?, ?, ?, ?)",
            [(int)$computerId, $command, json_encode($payload, JSON_UNESCAPED_UNICODE), $createdBy ? (int)$createdBy : null]
        );

        return (int)$this->db->lastInsertId();
    }

    public function getPendingCommands($computerId, $limit = 5) {
        $this->ensureCommandsTable();
        $limit = max(1, min(20, (int)$limit));
        $rows = $this->db->query(
            "SELECT id, computer_id, command, payload, created_at
             FROM agent_commands
             WHERE computer_id = ? AND status = 'pending'
             ORDER BY created_at ASC
             LIMIT {$limit}",
            [(int)$computerId]
        )->fetchAll();

        if ($rows) {
            $ids = array_map('intval', array_column($rows, 'id'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $this->db->query(
                "UPDATE agent_commands SET status = 'running', picked_at = NOW() WHERE id IN ({$placeholders})",
                $ids
            );
        }

        return $rows;
    }

    public function completeRemoteCommand($commandId, $computerId, $success, $result = '') {
        $this->ensureCommandsTable();
        $status = $success ? 'done' : 'failed';
        return $this->db->query(
            "UPDATE agent_commands
             SET status = ?, result = ?, completed_at = NOW()
             WHERE id = ? AND computer_id = ?",
            [$status, (string)$result, (int)$commandId, (int)$computerId]
        );
    }
    
    public function findByMac($mac) {
        return $this->findOne('mac_address', $mac);
    }
    
    public function findByIp($ip) {
        return $this->findOne('ip_address', $ip);
    }
    
    public function getOnlineComputers() {
        $sql = "SELECT * FROM computers 
                WHERE last_seen IS NOT NULL
                AND TIMESTAMPDIFF(SECOND, last_seen, NOW()) >= 0
                AND TIMESTAMPDIFF(SECOND, last_seen, NOW()) < 60";
        return $this->db->query($sql)->fetchAll();
    }
    
    public function getLatestData($id) {
        $sql = "SELECT * FROM system_data WHERE computer_id = ? ORDER BY created_at DESC LIMIT 1";
        return $this->db->query($sql, [$id])->fetch();
    }
    
    public function getHistory($id, $limit = 20) {
        $sql = "SELECT * FROM system_data WHERE computer_id = ? ORDER BY created_at DESC LIMIT ?";
        return $this->db->query($sql, [$id, $limit])->fetchAll();
    }
    
    public function register($data) {
        $existing = $this->findByMac($data['mac_address']);
        if ($existing) {
            return $existing['id'];
        }
        
        return $this->create([
            'hall_id' => $data['hall_id'] ?? 1,
            'name' => $data['name'] ?? $data['hostname'],
            'ip_address' => $data['ip_address'] ?? null,
            'mac_address' => $data['mac_address'],
            'status' => 'online'
        ]);
    }
    
    /**
     * Следующее имя вида PC-01, PC-02 … в зале (по максимальному номеру среди имён PC-123).
     */
    public function getNextSequentialPcNameInHall(int $hallId): string {
        $sql = 'SELECT name FROM computers WHERE hall_id = ?';
        $names = $this->db->query($sql, [$hallId])->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($names as $rowName) {
            if (preg_match('/^PC-(\d+)$/i', trim((string)$rowName), $m)) {
                $max = max($max, (int)$m[1]);
            }
        }
        $next = $max + 1;
        return $next < 100 ? sprintf('PC-%02d', $next) : 'PC-' . $next;
    }

    public function getStats() {
        $total = $this->count();
        $online = $this->count("last_seen IS NOT NULL AND TIMESTAMPDIFF(SECOND, last_seen, NOW()) >= 0 AND TIMESTAMPDIFF(SECOND, last_seen, NOW()) < 60");
        $away = 0;
        $offline = max(0, $total - $online);
        $issues = $this->count("status IN ('rebooting', 'maintenance')");

        return [
            'total' => $total,
            'online' => $online,
            'away' => $away,
            'offline' => $offline,
            'issues' => $issues
        ];
    }
}
?>
