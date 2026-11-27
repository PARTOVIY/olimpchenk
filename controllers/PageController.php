<?php
require_once 'middleware/AuthMiddleware.php';
class PageController {
    private $pages = [];

    public function __construct() {
        $this->pages = [
            'home' => [
                'title' => 'Главная страница',
                'template' => 'home.php',
                'middleware' => []
            ],
            'olympiads' => [
                'title' => 'Олимпиады', 
                'template' => 'olympiads.php',
                'middleware' => []
            ],
            'olympiad' => [
                'title' => 'Олимпиада', 
                'template' => 'olympiad.php',
                'middleware' => []
            ],
            'participation' => [
                'title' => 'Участие в олимпиаде',
                'template' => 'participation.php',
                'middleware' => [
                    'auth_required' => true,      // ← теперь страница доступна ТОЛЬКО авторизованным
                    'redirect_to' => '/',
                    'error_message' => 'Необходимо войти для участия в олимпиаде'
                ]
            ],
            'solution' => [
                'title' => 'Решение',
                'template' => 'solution.php',
                'middleware' => [
                    'auth_required' => true,      // ← теперь страница доступна ТОЛЬКО авторизованным
                    'redirect_to' => '/',
                    'error_message' => 'Необходимо войти для участия в олимпиаде'
                ]
            ],
            'profile' => [
                'title' => 'Профиль',
                'template' => 'profile.php',
                'middleware' => [
                    'auth_required' => true,      // Требуется ли авторизация
                    'roles' => [],                // Разрешенные роли (пустой массив - все роли)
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
                    'roles' => [],                // Разрешенные роли (пустой массив - все роли)
                    'permissions' => [],          // Требуемые разрешения
                    'redirect_to' => '/',    // Куда редиректить при ошибке
                    'api_response' => false,      // Возвращать JSON для API
                    'error_message' => 'Доступ запрещен' // Сообщение об ошибке
                ]
            ]
        ];
    }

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
        $contentTemplate = VIEWS_PATH . '/pages/' . $pageConfig['template'];
        
        require VIEWS_PATH . '/layout.php';
    }
    
    private function show404() {
        header("HTTP/1.0 404 Not Found");
        $title = 'Страница не найдена';
        $contentTemplate = VIEWS_PATH . '/pages/404.php';
        require VIEWS_PATH . '/layout.php';
        exit;
    }
}
?>