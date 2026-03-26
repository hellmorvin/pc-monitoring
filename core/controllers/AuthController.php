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
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            
            $user = $this->userModel->authenticate($username, $password);
            
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                
                $this->redirectBasedOnRole();
                return;
            } else {
                $error = 'Неверный логин или пароль';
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