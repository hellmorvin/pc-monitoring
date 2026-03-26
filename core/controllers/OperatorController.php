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
        $stats = [
            'total' => 0,
            'online' => 0,
            'offline' => 0,
            'issues' => 0
        ];
        
        foreach ($halls as $hall) {
            $computers = $this->computerModel->getByHall($hall['id']);
            $computersByHall[$hall['name']] = $computers;
            
            foreach ($computers as $comp) {
                $stats['total']++;
                if ($comp['status'] === 'online') {
                    $stats['online']++;
                } elseif ($comp['status'] === 'offline') {
                    $stats['offline']++;
                } else {
                    $stats['issues']++;
                }
            }
        }
        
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
}