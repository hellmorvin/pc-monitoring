<?php
class Controller {
    protected function view($view, $data = []) {
        extract($data);
        require_once __DIR__ . '/views/layouts/main.php';
    }
    
    protected function redirect($url) {
        // Убираем BASE_URL, используем относительные пути
        header("Location: " . $url);
        exit();
    }
    
    protected function isAuthenticated() {
        return isset($_SESSION['user_id']);
    }
    
    protected function requireAuth() {
        if (!$this->isAuthenticated()) {
            $this->redirect('/auth/login');
        }
    }
    
    protected function requireRole($role) {
        $requiredRole = strtolower(trim((string)$role));
        $sessionRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));

        if ($sessionRole === '' || ($sessionRole !== $requiredRole && $sessionRole !== 'admin')) {
            $this->redirect('/auth/login');
        }
    }
    
    protected function json($data, $code = 200) {
        // Очищаем буфер вывода перед отправкой JSON
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
    protected function launchTvnViewerForComputer($computer) {
        $ip = trim((string)($computer['ip_address'] ?? ''));
        if ($ip === '' || !preg_match('/^[a-zA-Z0-9.\-:]+$/', $ip)) {
            $_SESSION['error'] = 'Не указан корректный IP адрес компьютера';
            return false;
        }

        $viewer = realpath(__DIR__ . '/../Release_x86_Bin/tvnviewer.exe');
        if (!$viewer || !file_exists($viewer)) {
            $_SESSION['error'] = 'tvnviewer.exe не найден в Release_x86_Bin';
            return false;
        }

        $workDir = dirname($viewer);
        $cmd = 'start "" /D "' . str_replace('"', '', $workDir) . '" "' . str_replace('"', '', $viewer) . '" -host=' . $ip . ' -port=5900';
        $handle = @popen($cmd, 'r');
        if (is_resource($handle)) {
            @pclose($handle);
            $_SESSION['success'] = 'Запуск подключения к ' . htmlspecialchars((string)($computer['name'] ?? $ip));
            return true;
        }

        $_SESSION['error'] = 'Не удалось запустить tvnviewer.exe';
        return false;
    }

    protected function redirectBackToRoleDashboard() {
        $role = $_SESSION['user_role'] ?? 'operator';
        if ($role === 'admin') {
            $this->redirect('/admin/computers');
        }
        $this->redirect('/' . $role . '/dashboard');
    }
}
