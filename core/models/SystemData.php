<?php
require_once __DIR__ . '/../Model.php';

class SystemData extends Model {
    protected $table = 'system_data';
    
    public function getLatestByComputer($computer_id) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE computer_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1";
        return $this->db->query($sql, [$computer_id])->fetch();
    }
    
    public function getHistory($computer_id, $limit = 60) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE computer_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?";
        return $this->db->query($sql, [$computer_id, $limit])->fetchAll();
    }
    
    public function saveSystemData($data) {
        return $this->create($data);
    }
}