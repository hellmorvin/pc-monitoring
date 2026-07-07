<?php
// Правильный путь - поднимаемся на уровень выше из папки controllers
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function login() {
        if ($this->isAuthenticated()) {
            $this->redirectBasedOnRole();
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            
            // Сначала проверяем, существует ли пользователь
            $user = $this->userModel->findByUsername($username);
            
            // Если пользователь найден, но деактивирован
            if ($user && isset($user['is_active']) && (int)$user['is_active'] !== 1) {
                $error = '❌ Ваш аккаунт деактивирован. Обратитесь к администратору для восстановления доступа.';
                $this->view('auth/login', ['error' => $error]);
                return;
            }
            
            // Пытаемся аутентифицировать пользователя
            $authenticatedUser = $this->userModel->authenticate($username, $password);
            
            if ($authenticatedUser) {
                $_SESSION['user_id'] = $authenticatedUser['id'];
                $_SESSION['user_name'] = $authenticatedUser['full_name'];
                $_SESSION['user_role'] = strtolower(trim((string)$authenticatedUser['role']));
                $_SESSION['username'] = $authenticatedUser['username'];
                
                $this->redirectBasedOnRole();
                return;
            } else {
                // Проверяем, существует ли пользователь (но пароль неверный)
                if ($user) {
                    $error = '❌ Неверный пароль. Попробуйте снова.';
                } else {
                    $error = '❌ Пользователь с таким логином не найден.';
                }
                $this->view('auth/login', ['error' => $error]);
                return;
            }
        }
        
        $this->view('auth/login');
    }
    
    public function logout() {
        session_destroy();
        $this->redirect('/auth/login');
    }
    
    private function redirectBasedOnRole() {
        switch ($_SESSION['user_role']) {
            case 'admin':
                $this->redirect('/admin/dashboard');
                break;
            case 'engineer':
                $this->redirect('/engineer/dashboard');
                break;
            default:
                $this->redirect('/operator/dashboard');
        }
    }
}