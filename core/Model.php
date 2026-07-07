<?php
require_once __DIR__ . '/Database.php';

class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getAll($orderBy = null) {
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy) {
            $sql .= " ORDER BY " . $orderBy;
        }
        return $this->db->query($sql)->fetchAll();
    }
    
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $result = $this->db->query($sql, [$id])->fetch();
        return $result ?: null;
    }
    
public function create($data) {
    // Фильтруем данные только для существующих колонок
    $columns = array_keys($data);
    $placeholders = array_fill(0, count($columns), '?');
    
    $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
            VALUES (" . implode(', ', $placeholders) . ")";
    
    return $this->db->query($sql, array_values($data));
}
    
    public function update($id, $data) {
        $set = implode(' = ?, ', array_keys($data)) . ' = ?';
        $sql = "UPDATE {$this->table} SET {$set} WHERE {$this->primaryKey} = ?";
        $params = array_values($data);
        $params[] = $id;
        return $this->db->query($sql, $params);
    }
    
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->query($sql, [$id]);
    }
    
    public function where($field, $value, $operator = '=') {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} {$operator} ?";
        return $this->db->query($sql, [$value])->fetchAll();
    }
    
    public function findOne($field, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = ? LIMIT 1";
        $result = $this->db->query($sql, [$value])->fetch();
        return $result ?: null;
    }
    
    public function count($conditions = [], $params = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $queryParams = [];
        
        if (!empty($conditions)) {
            if (is_string($conditions)) {
                // Raw WHERE clause, e.g. "last_seen > DATE_SUB(NOW(), INTERVAL 2 MINUTE)"
                $sql .= " WHERE " . $conditions;
                $queryParams = is_array($params) ? $params : [];
            } elseif (is_array($conditions)) {
                $where = [];
                foreach ($conditions as $field => $value) {
                    $where[] = "{$field} = ?";
                    $queryParams[] = $value;
                }
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(' AND ', $where);
                }
            }
        }
        
        $result = $this->db->query($sql, $queryParams)->fetch();
        return $result['total'] ?? 0;
    }
}