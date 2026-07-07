<?php
require_once __DIR__ . '/../Controller.php';

class NotificationsController extends Controller {
    public function __construct() {
        $this->requireAuth();
    }

    public function index() {
        $this->view('notifications', []);
    }

    // Compatibility: default route methodName may be 'login'
    public function login() {
        $this->index();
    }
}
?>