<?php
require_once __DIR__ . '/../Model.php';

class User extends Model {
    protected $table = 'users';
    
    public function findByUsername($username) {
        $sql = "SELECT * FROM {$this->table} WHERE username = ?";
        $result = $this->db->query($sql, [$username])->fetch();
        return $result;
    }
    
    public function authenticate($username, $password) {
        $user = $this->findByUsername($username);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
    
    public function getUsersByRole($role) {
        $sql = "SELECT * FROM {$this->table} WHERE role = ?";
        return $this->db->query($sql, [$role])->fetchAll();
    }
}