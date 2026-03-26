<?php
// Запускаем сессию ТОЛЬКО здесь, в самом начале
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Автозагрузка классов
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/core/',
        __DIR__ . '/core/controllers/',
        __DIR__ . '/core/models/',
        __DIR__ . '/config/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Загрузка конфигурации
require_once __DIR__ . '/config/config.php';

// Маршрутизация
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$urlParts = explode('/', $url);

// Обработка API запросов
if ($urlParts[0] === 'api') {
    require_once __DIR__ . '/core/controllers/ApiController.php';
    $apiController = new ApiController();
    $apiController->handleRequest();
    exit();
}

// Определяем контроллер и метод для веб-интерфейса
$controllerName = !empty($urlParts[0]) ? ucfirst($urlParts[0]) . 'Controller' : 'AuthController';
$methodName = isset($urlParts[1]) && !empty($urlParts[1]) ? $urlParts[1] : 'login';
$params = array_slice($urlParts, 2);

// Путь к файлу контроллера
$controllerFile = __DIR__ . '/core/controllers/' . $controllerName . '.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    
    if (class_exists($controllerName)) {
        $controller = new $controllerName();
        
        if (method_exists($controller, $methodName)) {
            call_user_func_array([$controller, $methodName], $params);
        } else {
            http_response_code(404);
            echo "404 - Method not found";
        }
    } else {
        http_response_code(404);
        echo "404 - Controller class not found";
    }
} else {
    http_response_code(404);
    echo "404 - Controller file not found";
}