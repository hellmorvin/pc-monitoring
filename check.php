<?php
echo "Проверка структуры файлов:<br><br>";

$paths = [
    'core/Controller.php',
    'core/controllers/Controller.php',
    'core/controllers/../Controller.php',
    __DIR__ . '/core/Controller.php',
    __DIR__ . '/core/controllers/Controller.php'
];

foreach ($paths as $path) {
    $fullPath = __DIR__ . '/' . str_replace('../', '', $path);
    echo "Проверяем: " . $path . "<br>";
    echo "Полный путь: " . $fullPath . "<br>";
    echo "Существует: " . (file_exists($fullPath) ? 'ДА' : 'НЕТ') . "<br><br>";
}

echo "Текущая директория: " . __DIR__ . "<br>";