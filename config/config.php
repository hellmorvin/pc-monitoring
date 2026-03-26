<?php
// Убираем session_start() отсюда - перенесем в index.php
// session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'pc_monitoring');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('BASE_URL', 'http://pc-monitoring12/');
define('API_KEY', 'pc-monitoring-secret-key-2024');
define('TIMEZONE', 'Europe/Moscow');

date_default_timezone_set(TIMEZONE);

// Функция для отладки
function debug($data, $exit = false) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    if ($exit) exit();
}