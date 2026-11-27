<?php

// Базовые настройки
define('BASE_URL', 'https://yourdomain.com');
define('CONTROLLERS_PATH', __DIR__ . '/controllers');
define('MODELS_PATH', __DIR__ . '/models');
define('VIEWS_PATH', __DIR__ . '/views');
define('ADMIN_VIEWS_PATH', __DIR__ . '/admin/views');
define('API_PATH', __DIR__ . '/api');

// Настройки базы данных
define('DB_HOST', 'server178.hosting.reg.ru');
define('DB_NAME', 'u1618216_olimp');
define('DB_USER', 'u1618216_olimpuser');
define('DB_PASS', 'Chenk-_-452');

// JWT Secret для аутентификации
define('JWT_SECRET', '442dde2ad7744172ba60e65ad88dbd92');

// Автозагрузка классов
spl_autoload_register(function ($class) {
    $paths = [CONTROLLERS_PATH, MODELS_PATH];
    
    foreach ($paths as $path) {
        $file = $path . "/{$class}.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

?>