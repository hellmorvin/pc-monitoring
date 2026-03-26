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
        if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== $role && $_SESSION['user_role'] !== 'admin')) {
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
}