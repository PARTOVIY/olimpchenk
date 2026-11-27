<?php
require_once '../middleware/AuthMiddleware.php';
class AdminController {
    public $pages = [
        'home' => [
            'title' => 'Главная страница',
            'template' => 'home.php',
            'middleware' => [
                'auth_required' => true,      // Требуется ли авторизация
                'roles' => ['admin'],                // Разрешенные роли (пустой массив - все роли)
                'permissions' => [],          // Требуемые разрешения
                'redirect_to' => '/',    // Куда редиректить при ошибке
                'api_response' => false,      // Возвращать JSON для API
                'error_message' => 'Доступ запрещен' // Сообщение об ошибке
            ]
        ],
        'olympiads' => [
            'title' => 'Олимпиады', 
            'template' => 'olympiads.php',
            'middleware' => [
                'auth_required' => true,      // Требуется ли авторизация
                'roles' => ['admin'],                // Разрешенные роли (пустой массив - все роли)
                'permissions' => [],          // Требуемые разрешения
                'redirect_to' => '/',    // Куда редиректить при ошибке
                'api_response' => false,      // Возвращать JSON для API
                'error_message' => 'Доступ запрещен' // Сообщение об ошибке
            ]
        ],
        'users' => [
            'title' => 'Пользователи', 
            'template' => 'users.php',
            'middleware' => [
                'auth_required' => true,      // Требуется ли авторизация
                'roles' => ['admin'],                // Разрешенные роли (пустой массив - все роли)
                'permissions' => [],          // Требуемые разрешения
                'redirect_to' => '/',    // Куда редиректить при ошибке
                'api_response' => false,      // Возвращать JSON для API
                'error_message' => 'Доступ запрещен' // Сообщение об ошибке
            ]
        ],
        'results' => [
            'title' => 'Результаты', 
            'template' => 'results.php',
            'middleware' => [
                'auth_required' => true,      // Требуется ли авторизация
                'roles' => ['admin'],                // Разрешенные роли (пустой массив - все роли)
                'permissions' => [],          // Требуемые разрешения
                'redirect_to' => '/',    // Куда редиректить при ошибке
                'api_response' => false,      // Возвращать JSON для API
                'error_message' => 'Доступ запрещен' // Сообщение об ошибке
            ]
        ],
        'settings' => [
            'title' => 'Настройки', 
            'template' => 'settings.php',
            'middleware' => [
                'auth_required' => true,      // Требуется ли авторизация
                'roles' => ['admin'],                // Разрешенные роли (пустой массив - все роли)
                'permissions' => [],          // Требуемые разрешения
                'redirect_to' => '/',    // Куда редиректить при ошибке
                'api_response' => false,      // Возвращать JSON для API
                'error_message' => 'Доступ запрещен' // Сообщение об ошибке
            ]
        ],
    ];
    public function handleRequest($segments) {
        $pageSlug = $segments[0] ?? 'home';

        //print_r($this->pages[$pageSlug]['middleware']);
        
        if (array_key_exists($pageSlug, $this->pages)) {
            if(isset($this->pages[$pageSlug]['middleware'])){
                $middleware = new AuthMiddleware($this->pages[$pageSlug]['middleware']);
                $middleware->checkAccess();
            }
            $this->showPage($pageSlug);
        } else {
            $this->show404();
        }
    }
    
    private function showPage($slug) {
        $pageConfig = $this->pages[$slug];
        $title = $pageConfig['title'];
        $contentTemplate = ADMIN_VIEWS_PATH . '/pages/' . $pageConfig['template'];
        
        require ADMIN_VIEWS_PATH . '/layout.php';
    }
    
    private function show404() {
        header("HTTP/1.0 404 Not Found");
        $title = 'Страница не найдена';
        $contentTemplate = ADMIN_VIEWS_PATH . '/pages/404.php';
        require ADMIN_VIEWS_PATH . '/layout.php';
        exit;
    }
}
?>