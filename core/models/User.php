<?php
require_once __DIR__ . '/../Model.php';

class User extends Model {
    protected $table = 'users';
    private const DEFAULT_PASSWORD = '123456';
    private const DEFAULT_USERS = [
        'admin' => [
            'full_name' => 'Главный администратор',
            'role' => 'admin',
            'is_active' => 1
        ],
        'engineer' => [
            'full_name' => 'Инженер Иванов',
            'role' => 'engineer',
            'is_active' => 1
        ],
        'operator' => [
            'full_name' => 'Оператор Петров',
            'role' => 'operator',
            'is_active' => 1
        ]
    ];
    
    public function findByUsername($username) {
        $normalized = strtolower(trim((string)$username));
        $sql = "SELECT * FROM {$this->table} WHERE LOWER(username) = ? LIMIT 1";
        $result = $this->db->query($sql, [$normalized])->fetch();
        return $result;
    }
    
    public function authenticate($username, $password) {
        $username = strtolower(trim((string)$username));
        $password = (string)$password;

        if ($username === '') {
            return false;
        }

        $user = $this->findByUsername($username);
        
        // Проверка на активность аккаунта
        if ($user && isset($user['is_active']) && (int)$user['is_active'] !== 1) {
            return false; // Аккаунт деактивирован
        }

        // Self-heal default accounts if they were deleted or broken.
        if (!$user && $this->isDefaultCredentials($username, $password)) {
            $this->upsertDefaultUser($username);
            $user = $this->findByUsername($username);
            
            // Проверка активности после восстановления
            if ($user && isset($user['is_active']) && (int)$user['is_active'] !== 1) {
                return false;
            }
        }

        if (!$user) {
            return false;
        }

        $storedPassword = $user['password'] ?? '';
        $isValid = false;

        // Main path: modern password hashes (password_hash/password_verify).
        if ($storedPassword !== '' && password_verify($password, $storedPassword)) {
            $isValid = true;
        }

        // Backward compatibility for legacy databases:
        // plain text, md5, sha1. If matched, rehash immediately.
        if (!$isValid && $storedPassword !== '') {
            $isValid = (
                hash_equals($storedPassword, $password) ||
                hash_equals($storedPassword, md5($password)) ||
                hash_equals($storedPassword, sha1($password))
            );

            if ($isValid) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $this->update($user['id'], ['password' => $newHash]);
                $user['password'] = $newHash;
            }
        }

        // If a default account exists but has wrong hash, restore it on known credentials.
        if (!$isValid && $this->isDefaultCredentials($username, $password)) {
            $this->upsertDefaultUser($username);
            $user = $this->findByUsername($username);
            if ($user && password_verify($password, $user['password'])) {
                // Проверка активности после восстановления
                if ($user && isset($user['is_active']) && (int)$user['is_active'] !== 1) {
                    return false;
                }
                $isValid = true;
            }
        }

        if ($isValid && isset($user['role'])) {
            $user['role'] = strtolower(trim((string)$user['role']));
        }

        return $isValid ? $user : false;
    }

    private function isDefaultCredentials($username, $password) {
        return isset(self::DEFAULT_USERS[$username]) && $password === self::DEFAULT_PASSWORD;
    }

    private function upsertDefaultUser($username) {
        if (!isset(self::DEFAULT_USERS[$username])) {
            return;
        }

        $profile = self::DEFAULT_USERS[$username];
        $hashed = password_hash(self::DEFAULT_PASSWORD, PASSWORD_DEFAULT);
        $existing = $this->findByUsername($username);

        if ($existing) {
            $this->update($existing['id'], [
                'password' => $hashed,
                'full_name' => $profile['full_name'],
                'role' => $profile['role'],
                'is_active' => $profile['is_active'] ?? 1
            ]);
            return;
        }

        $this->create([
            'username' => $username,
            'password' => $hashed,
            'full_name' => $profile['full_name'],
            'role' => $profile['role'],
            'is_active' => $profile['is_active'] ?? 1
        ]);
    }
    
    public function getUsersByRole($role) {
        $sql = "SELECT * FROM {$this->table} WHERE role = ?";
        return $this->db->query($sql, [$role])->fetchAll();
    }
    
    // Новые методы для работы со статусом пользователя
    
    public function updateStatus($id, $isActive) {
        $sql = "UPDATE {$this->table} SET is_active = ? WHERE id = ?";
        return $this->db->query($sql, [$isActive, $id]);
    }
    
    public function toggleActive($id) {
        $user = $this->getById($id);
        if ($user) {
            $newStatus = ((int)$user['is_active'] === 1) ? 0 : 1;
            return $this->updateStatus($id, $newStatus);
        }
        return false;
    }
    
    public function getActiveUsers() {
        $sql = "SELECT * FROM {$this->table} WHERE is_active = 1";
        return $this->db->query($sql)->fetchAll();
    }
    
    public function getInactiveUsers() {
        $sql = "SELECT * FROM {$this->table} WHERE is_active = 0";
        return $this->db->query($sql)->fetchAll();
    }
    
// Замените существующий метод getAll() на этот:
public function getAll($orderBy = null) {
    $sql = "SELECT * FROM {$this->table}";
    if ($orderBy) {
        $sql .= " ORDER BY " . $orderBy;
    } else {
        $sql .= " ORDER BY created_at DESC";
    }
    return $this->db->query($sql)->fetchAll();
}
}