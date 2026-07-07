<?php
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/Computer.php';
require_once __DIR__ . '/../models/Hall.php';

class OperatorController extends Controller {
    private $computerModel;
    private $hallModel;
    
    public function __construct() {
        $this->requireAuth();
        $this->requireRole('operator');
        
        $this->computerModel = new Computer();
        $this->hallModel = new Hall();
    }
    
    public function dashboard() {
        $halls = $this->hallModel->getAll();
        $computersByHall = [];
        
        // Добавляем подсчет статистики для каждого зала
        foreach ($halls as &$hall) {
            $computers = $this->computerModel->getByHall($hall['id']);
            $computersByHall[$hall['name']] = $computers;
            
            // Подсчет количества компьютеров в зале
            $hall['computers_count'] = count($computers);
            $hall['online_count'] = 0;
            
            // Подсчет онлайн компьютеров в зале
            foreach ($computers as $computer) {
                $realStatus = $computer['real_status'] ?? $computer['status'];
                if ($realStatus === 'online') {
                    $hall['online_count']++;
                }
            }
        }
        
        $stats = $this->computerModel->getStats();
        
        $this->view('operator/dashboard', [
            'halls' => $halls,
            'computersByHall' => $computersByHall,
            'stats' => $stats
        ]);
    }
    
    public function viewComputer($id) {
        $computer = $this->computerModel->getById($id);
        
        if (!$computer) {
            $_SESSION['error'] = 'Компьютер не найден';
            $this->redirect('/operator/dashboard');
        }
        
        $latestData = $this->computerModel->getLatestData($id);
        $history = $this->computerModel->getHistory($id, 10);
        
        $this->view('operator/view', [
            'computer' => $computer,
            'latest' => $latestData,
            'history' => $history
        ]);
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

        $this->redirect('/operator/dashboard');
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

        $this->redirect('/operator/dashboard');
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

        $this->redirect('/operator/dashboard');
    }
}