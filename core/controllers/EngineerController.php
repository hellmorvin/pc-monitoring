<?php
require_once __DIR__ . '/../Controller.php';
require_once __DIR__ . '/../models/Computer.php';
require_once __DIR__ . '/../models/Hall.php';

class EngineerController extends Controller {
    private $computerModel;
    private $hallModel;
    
    public function __construct() {
        $this->requireAuth();
        $this->requireRole('engineer');
        
        $this->computerModel = new Computer();
        $this->hallModel = new Hall();
    }
    
    public function dashboard() {
        $halls = $this->hallModel->getAll();
        $computersByHall = [];
        
        foreach ($halls as $hall) {
            $computersByHall[$hall['name']] = $this->computerModel->getByHall($hall['id']);
        }
        
        $this->view('engineer/dashboard', [
            'halls' => $halls,
            'computersByHall' => $computersByHall
        ]);
    }
    
    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $computer_id = $_POST['computer_id'] ?? 0;
            $status = $_POST['status'] ?? '';
            
            $validStatuses = ['online', 'offline', 'rebooting', 'maintenance'];
            
            if ($computer_id && in_array($status, $validStatuses)) {
                $this->computerModel->updateStatus($computer_id, $status);
                $_SESSION['success'] = 'Статус успешно обновлен';
            } else {
                $_SESSION['error'] = 'Ошибка при обновлении статуса';
            }
        }
        
        $this->redirect('/engineer/dashboard');
    }
}