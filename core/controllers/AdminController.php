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
        $computerId = trim((string)($_POST['id'] ?? ''));
        $data = [
            'hall_id' => $_POST['hall_id'],
            'name' => $_POST['name'],
            'ip_address' => $_POST['ip_address'] ?? '',
            'mac_address' => $_POST['mac_address'] ?? null      
        ];

        if (empty($data['mac_address'])) {
            $data['mac_address'] = null;
        }
            
            if ($computerId !== '' && (int)$computerId > 0) {
                $this->computerModel->update((int)$computerId, $data);
            } else {
                $this->computerModel->create($data);
            }
        $_SESSION['success'] = 'Компьютер успешно добавлен';
        $this->redirect('/admin/computers');
        }
        
        $halls = $this->hallModel->getAll();
        $computersByHall = [];
        $stats = [
            'online' => 0,
            'away' => 0,
            'offline' => 0,
            'issues' => 0
        ];

        foreach ($halls as &$hall) {
            $computers = $this->computerModel->getByHall($hall['id']);
            $computersByHall[$hall['name']] = $computers;

            $hall['total_count'] = count($computers);
            $hall['online_count'] = 0;

            foreach ($computers as $comp) {
                $realStatus = $comp['real_status'] ?? $comp['status'];

                if ($realStatus === 'online') {
                    $stats['online']++;
                    $hall['online_count']++;
                } elseif ($realStatus === 'away') {
                    $stats['away']++;
                } elseif ($realStatus === 'offline') {
                    $stats['offline']++;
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
            $userId = $_POST['id'];
            $user = $this->userModel->getById($userId);
            
            // Запрещаем удаление главного администратора
            if ($user && $user['username'] === 'admin') {
                $_SESSION['error'] = 'Нельзя удалить учетную запись главного администратора';
                $this->redirect('/admin/users');
                return;
            }
            
            // Запрещаем удаление самого себя
            if ($userId == $_SESSION['user_id']) {
                $_SESSION['error'] = 'Вы не можете удалить свою собственную учетную запись';
                $this->redirect('/admin/users');
                return;
            }
            
            $this->userModel->delete($userId);
            $_SESSION['success'] = 'Пользователь успешно удален';
        } elseif (isset($_POST['toggle_status'])) {
            // Действие для переключения статуса
            $this->toggleUserStatus();
            return;
        } else {
            // ВАЖНО: Проверяем наличие данных перед использованием
            $data = [
                'username' => isset($_POST['username']) ? trim($_POST['username']) : '',
                'full_name' => isset($_POST['full_name']) ? trim($_POST['full_name']) : '',
                'role' => isset($_POST['role']) ? trim($_POST['role']) : ''
            ];
            
            // Валидация обязательных полей
            if (empty($data['username'])) {
                $_SESSION['error'] = 'Имя пользователя обязательно для заполнения';
                $this->redirect('/admin/users');
                return;
            }
            
            if (empty($data['role'])) {
                $_SESSION['error'] = 'Роль пользователя обязательна для заполнения';
                $this->redirect('/admin/users');
                return;
            }
            
            $userId = trim((string)($_POST['id'] ?? ''));

            // Проверка уникальности username при создании
            if ($userId === '') {
                $existingUser = $this->userModel->findByUsername($data['username']);
                if ($existingUser) {
                    $_SESSION['error'] = 'Пользователь с таким именем уже существует';
                    $this->redirect('/admin/users');
                    return;
                }
            }
            
            if (!empty($_POST['password'])) {
                $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            
            if ($userId === '') {
                // При создании новый пользователь активен по умолчанию
                $data['is_active'] = 1;
                $this->userModel->create($data);
                $_SESSION['success'] = 'Пользователь успешно добавлен';
            } else {
                $this->userModel->update((int)$userId, $data);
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

    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $computer_id = (int)($_POST['computer_id'] ?? 0);
            $status = trim((string)($_POST['status'] ?? ''));
            $validStatuses = ['online', 'offline', 'rebooting', 'maintenance'];

            if ($computer_id > 0 && in_array($status, $validStatuses, true)) {
                $this->computerModel->updateStatus($computer_id, $status);
                $_SESSION['success'] = 'Статус успешно обновлен';
            } else {
                $_SESSION['error'] = 'Ошибка при обновлении статуса';
            }
        }

        $this->redirect('/admin/computers');
    }

    public function moveComputer() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $computerId = (int)($_POST['computer_id'] ?? 0);
            $hallId = (int)($_POST['hall_id'] ?? 0);
            if ($computerId > 0 && $hallId > 0) {
                $this->computerModel->update($computerId, ['hall_id' => $hallId]);
                $_SESSION['success'] = 'Компьютер перемещен в другой зал';
            } else {
                $_SESSION['error'] = 'Ошибка при переносе компьютера';
            }
        }
        $this->redirect('/admin/computers');
    }

    public function remoteCommand() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $computerId = (int)($_POST['computer_id'] ?? 0);
            $command = trim((string)($_POST['command'] ?? ''));
            $computer = $computerId > 0 ? $this->computerModel->getById($computerId) : null;

            if ($computer && $this->computerModel->queueRemoteCommand($computerId, $command, $_SESSION['user_id'] ?? null)) {
                if ($command === 'reboot') {
                    $this->computerModel->updateStatus($computerId, 'rebooting');
                }
                $_SESSION['success'] = 'Команда отправлена агенту';
            } else {
                $_SESSION['error'] = 'Не удалось отправить команду агенту';
            }
        }
        $this->redirect('/admin/computers');
    }

    public function connectTvn() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $computerId = (int)($_POST['computer_id'] ?? 0);
            $computer = $computerId > 0 ? $this->computerModel->getById($computerId) : null;
            if ($computer) {
                $this->launchTvnViewerForComputer($computer);
            } else {
                $_SESSION['error'] = 'Компьютер не найден';
            }
        }
        $this->redirect('/admin/computers');
    }
    public function viewComputer($id) {
    $computer = $this->computerModel->getById($id);
    
    if (!$computer) {
        $_SESSION['error'] = 'Компьютер не найден';
        $this->redirect('/admin/computers');
    }
    
    $latestData = $this->computerModel->getLatestData($id);
    $history = $this->computerModel->getHistory($id, 30);
    $hall = $this->hallModel->getById($computer['hall_id']);
    
    $this->view('admin/view', [
        'computer' => $computer,
        'latest' => $latestData,
        'history' => $history,
        'hall' => $hall
    ]);
}

public function toggleUserStatus() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $userId = (int)($_POST['user_id'] ?? 0);
        
        if ($userId <= 0) {
            $_SESSION['error'] = 'Неверный идентификатор пользователя';
            $this->redirect('/admin/users');
            return;
        }
        
        $user = $this->userModel->getById($userId);
        
        if (!$user) {
            $_SESSION['error'] = 'Пользователь не найден';
            $this->redirect('/admin/users');
            return;
        }
        
        // Запрещаем деактивацию самого себя
        if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
            $_SESSION['error'] = 'Вы не можете деактивировать свою собственную учетную запись';
            $this->redirect('/admin/users');
            return;
        }
        
        // Запрещаем деактивацию главного администратора 'admin'
        if ($user['username'] === 'admin') {
            $_SESSION['error'] = 'Нельзя деактивировать учетную запись главного администратора';
            $this->redirect('/admin/users');
            return;
        }
        
        if ($this->userModel->toggleActive($userId)) {
            $updatedUser = $this->userModel->getById($userId);
            $newStatus = $updatedUser['is_active'];
            $_SESSION['success'] = $newStatus ? 'Пользователь активирован' : 'Пользователь деактивирован';
        } else {
            $_SESSION['error'] = 'Ошибка при изменении статуса пользователя';
        }
    }
    $this->redirect('/admin/users');
}
}
