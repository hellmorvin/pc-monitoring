<?php
require_once __DIR__ . '/../Model.php';

class Computer extends Model {
    protected $table = 'computers';
    
public function getByHall($hall_id) {
    $sql = "SELECT c.*, 
            sd.cpu_load as current_cpu,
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
            CASE 
                WHEN c.last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'online'
                WHEN c.last_seen > DATE_SUB(NOW(), INTERVAL 30 MINUTE) THEN 'away'
                ELSE 'offline'
            END as real_status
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
            'status' => $status,
            'last_seen' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function findByMac($mac) {
        return $this->findOne('mac_address', $mac);
    }
    
    public function findByIp($ip) {
        return $this->findOne('ip_address', $ip);
    }
    
    public function getOnlineComputers() {
        $sql = "SELECT * FROM computers WHERE last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE)";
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
    
    public function getStats() {
        $total = $this->count();
        $online = $this->count("last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
        $offline = $this->count("last_seen <= DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
        $issues = $this->count("status IN ('rebooting', 'maintenance')");
        
        return [
            'total' => $total,
            'online' => $online,
            'offline' => $offline,
            'issues' => $issues
        ];
    }
}
?>