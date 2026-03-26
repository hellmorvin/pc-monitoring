<?php
require_once __DIR__ . '/../Model.php';

class Hall extends Model {
    protected $table = 'halls';
    
    public function getWithComputersCount() {
        $sql = "SELECT h.*, COUNT(c.id) as computers_count 
                FROM halls h 
                LEFT JOIN computers c ON h.id = c.hall_id 
                GROUP BY h.id";
        return $this->db->query($sql)->fetchAll();
    }
}