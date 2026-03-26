<?php
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/Computer.php';
require_once __DIR__ . '/../models/Hall.php';
require_once __DIR__ . '/../models/User.php';

class AdminController extends Controller {
    private $computerModel;
    private $hallModel;
    private $userModel;
    
    public function __construct() {
        $this->requireAuth();
        $this->requireRole('admin');
        
        $this->computerModel = new Computer();
        $this->hallModel = new Hall();
        $this->userModel = new User();
    }
    
    public function dashboard() {
        $stats = [
            'total_computers' => count($this->computerModel->getAll()),
            'online_computers' => count($this->computerModel->getOnlineComputers()),
            'total_halls' => count($this->hallModel->getAll()),
            'total_users' => count($this->userModel->getAll())
        ];
        
        $this->view('admin/dashboard', ['stats' => $stats]);
    }
    
    public function computers() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'hall_id' => $_POST['hall_id'],
                'name' => $_POST['name'],
                'ip_address' => $_POST['ip_address'] ?? '',
                'mac_address' => $_POST['mac_address'] ?? ''
            ];
            
            $this->computerModel->create($data);
            $_SESSION['success'] = 'Компьютер успешно добавлен';
            $this->redirect('/admin/computers');
        }
        
        $halls = $this->hallModel->getAll();
        $computersByHall = [];
        $stats = [
    'online' => 0,
    'offline' => 0,
    'issues' => 0
];

foreach ($halls as &$hall) {
    $computers = $this->computerModel->getByHall($hall['id']);
    $computersByHall[$hall['name']] = $computers;
    
    $hall['total_count'] = count($computers);
    $hall['online_count'] = 0;
    
    foreach ($computers as $comp) {
        if ($comp['status'] === 'online') {
            $stats['online']++;
            $hall['online_count']++;
        } elseif ($comp['status'] === 'offline') {
            $stats['offline']++;
        } elseif ($comp['status'] === 'away') {
            $stats['issues']++;  // Считаем "away" как проблемы
        } else {
            $stats['issues']++;
        }
    }
}
        
        $this->view('admin/computers', [
            'halls' => $halls,
            'computersByHall' => $computersByHall,
            'stats' => $stats,
            'computers' => $this->computerModel->getAll()
        ]);
    }
    
    public function halls() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['delete'])) {
                $this->hallModel->delete($_POST['id']);
                $_SESSION['success'] = 'Зал успешно удален';
            } else {
                $data = [
                    'name' => $_POST['name'],
                    'description' => $_POST['description'] ?? ''
                ];
                
                if (empty($_POST['id'])) {
                    $this->hallModel->create($data);
                    $_SESSION['success'] = 'Зал успешно добавлен';
                } else {
                    $this->hallModel->update($_POST['id'], $data);
                    $_SESSION['success'] = 'Зал успешно обновлен';
                }
            }
            $this->redirect('/admin/halls');
        }
        
        $halls = $this->hallModel->getWithComputersCount();
        $this->view('admin/halls', ['halls' => $halls]);
    }
    
    public function users() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['delete'])) {
                $this->userModel->delete($_POST['id']);
                $_SESSION['success'] = 'Пользователь успешно удален';
            } else {
                $data = [
                    'username' => $_POST['username'],
                    'full_name' => $_POST['full_name'],
                    'role' => $_POST['role']
                ];
                
                if (!empty($_POST['password'])) {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                }
                
                if (empty($_POST['id'])) {
                    $this->userModel->create($data);
                    $_SESSION['success'] = 'Пользователь успешно добавлен';
                } else {
                    $this->userModel->update($_POST['id'], $data);
                    $_SESSION['success'] = 'Пользователь успешно обновлен';
                }
            }
            $this->redirect('/admin/users');
        }
        
        $users = $this->userModel->getAll();
        $this->view('admin/users', ['users' => $users]);
    }
    
    public function deleteComputer($id) {
        $this->computerModel->delete($id);
        $_SESSION['success'] = 'Компьютер успешно удален';
        $this->redirect('/admin/computers');
    }
}