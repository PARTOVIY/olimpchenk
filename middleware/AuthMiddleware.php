<?php
require dirname(__DIR__) . '/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {
    private $db;
    private $config;
    
    public function __construct($config = []) {
        $this->db = new Database([]);
        $this->config = array_merge([
            'auth_required' => false,      // Требуется ли авторизация
            'roles' => [],                // Разрешенные роли (пустой массив - все роли)
            'permissions' => [],          // Требуемые разрешения
            'redirect_to' => '/',    // Куда редиректить при ошибке
            'api_response' => false,      // Возвращать JSON для API
            'error_message' => 'Доступ запрещен', // Сообщение об ошибке
            'update_last_login' => true
        ], $config);
    }
    
    /**
     * Основной метод проверки доступа
     */
    public function checkAccess() {
        // Получаем токен из запроса
        $token = $this->getTokenFromRequest();
        
        // ОБНОВЛЯЕМ LAST_LOGIN если включено
        if ($token && $this->config['update_last_login']) {
            // Валидируем токен
            $user = $this->validateToken($token);
            $this->updateLastLogin($user['id']);
        }

        // Если авторизация не требуется - пропускаем
        if (!$this->config['auth_required']) {
            return null;
        }
        
        // Проверяем наличие токена
        if (!$token) {
            return $this->handleError('Требуется авторизация', 401);
        }
        
        if (!$user) {
            return $this->handleError('Недействительный токен', 401);
        }
        
        // Проверяем роли
        if (!empty($this->config['roles']) && !$this->checkRoles($user)) {
            return $this->handleError('Недостаточно прав (роль)', 403);
        }
        
        // Проверяем разрешения
        if (!empty($this->config['permissions']) && !$this->checkPermissions($user)) {
            return $this->handleError('Недостаточно прав (разрешение)', 403);
        }
        
        // Сохраняем пользователя в глобальный контекст
        $GLOBALS['current_user'] = $user;
        
        return $user;
    }

    private function validateToken($token) {
        $key = JWT_SECRET;
        $payload = JWT::decode($token, new Key($key, 'HS256'));
        
        if (!$payload || $payload->type !== 'access') {
            return false;
        }
        
        // Дополнительная проверка пользователя в БД
        $user = $this->db->fetchOne(
            "SELECT id, email, full_name, role, status FROM users WHERE id = ? AND status = 'active'",
            [$payload->id]
        );
        
        if (!$user) {
            return false;
        }
        
        $payload = (array) $payload; // Приравниваем Std to array
        // Объединяем данные из токена и БД
        return array_merge($payload, $user);
    }
    
    /**
     * Проверка ролей
     */
    private function checkRoles($user) {
        $userRole = $user['role'] ?? 'user';
        
        // Если roles пустой - разрешены все роли
        if (empty($this->config['roles'])) {
            return true;
        }
        
        // Проверяем совпадение роли
        return in_array($userRole, (array)$this->config['roles']);
    }
    
    /**
     * Проверка разрешений
     */
    private function checkPermissions($user) {
        if (empty($this->config['permissions'])) {
            return true;
        }
        
        $permissions = $this->getUserPermissions($user['user_id']);
        
        foreach ((array)$this->config['permissions'] as $requiredPermission) {
            if (!in_array($requiredPermission, $permissions)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Получение токена из запроса
     */
    private function getTokenFromRequest() {
        $headers = getallheaders();
        
        // 1. Из заголовка Authorization
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }
        
        // 2. Из cookie (для веб-сайта)
        if (isset($_COOKIE['access_token'])) {
            return $_COOKIE['access_token'];
        }
        
        // 3. Из GET параметра (для отладки)
        if (isset($_GET['token']) && $_SERVER['REMOTE_ADDR'] === '127.0.0.1') {
            return $_GET['token'];
        }
        
        // 4. Из POST данных
        if (isset($_POST['access_token'])) {
            return $_POST['access_token'];
        }
        
        return null;
    }
    
    /**
     * Обработка ошибок доступа
     */
    private function handleError($message, $code = 403) {
        http_response_code($code);
        
        if ($this->config['api_response'] == true) {
            // JSON ответ для API
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => $message,
                'code' => $code
            ]);
        } else {
            // HTML страница для веб-сайта
            if ($code === 401) {
                // Неавторизован - редирект на логин
                return; 
                // header('Location: ' . $this->config['redirect_to']);
            } else {
                // Доступ запрещен - показываем страницу 403
                $this->showErrorPage($message, $code);
            }
        }
        
        exit;
    }
    
    /**
     * Показать страницу ошибки
     */
    private function showErrorPage($message, $code) {
        $errorTitles = [
            401 => 'Требуется авторизация',
            403 => 'Доступ запрещен',
            404 => 'Страница не найдена'
        ];
        
        $title = $errorTitles[$code] ?? 'Ошибка';
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <title><?= $title ?></title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    background: #f8f9fa; 
                    display: flex; 
                    justify-content: center; 
                    align-items: center; 
                    height: 100vh; 
                    margin: 0; 
                }
                .error-container { 
                    text-align: center; 
                    background: white; 
                    padding: 40px; 
                    border-radius: 10px; 
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
                    max-width: 500px;
                }
                .error-code { 
                    font-size: 72px; 
                    color: #dc3545; 
                    margin: 0; 
                }
                .error-title { 
                    font-size: 24px; 
                    color: #333; 
                    margin: 20px 0 10px; 
                }
                .error-message { 
                    color: #666; 
                    margin: 20px 0; 
                }
                .back-link { 
                    color: #007bff; 
                    text-decoration: none; 
                    margin: 0 10px;
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <h1 class="error-code"><?= $code ?></h1>
                <h2 class="error-title"><?= $title ?></h2>
                <p class="error-message"><?= htmlspecialchars($message) ?></p>
                <div>
                    <?php if ($code === 401): ?>
                        <a href="/login" class="back-link">Войти</a>
                    <?php endif; ?>
                    <a href="/" class="back-link">На главную</a>
                </div>
            </div>
        </body>
        </html>
        <?php
    }

    private function getUserPermissions($userId) {
        $user = $this->db->query(
            "SELECT role FROM users WHERE id = ? AND status = 'active'",
            [$userId]
        )->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) return [];
        
        $permissions = $this->db->query(
            "SELECT permission FROM role_permissions WHERE role = ?",
            [$user['role']]
        )->fetchAll(PDO::FETCH_COLUMN);
        
        return $permissions;
    }

    public function updateLastLogin($userId) {
        try {
            // Обновляем last_login в базе данных
            $this->db->execute(
                "UPDATE users SET last_login = NOW() WHERE id = ?",
                [$userId]
            );
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to update last_login for user {$userId}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Статические методы для быстрого создания конфигураций
     */
    public static function api($roles = [], $permissions = []) {
        return new self([
            'api_response' => true,
            'roles' => $roles,
            'permissions' => $permissions
        ]);
    }
    
    public static function admin() {
        return new self([
            'roles' => ['admin'],
            'permissions' => ['access_admin_panel'],
            'error_message' => 'Требуются права администратора'
        ]);
    }
    
    public static function moderator() {
        return new self([
            'roles' => ['moderator', 'admin'],
            'permissions' => ['access_moderation'],
            'error_message' => 'Требуются права модератора'
        ]);
    }
    
    public static function auth() {
        return new self([
            'auth_required' => true,
            'error_message' => 'Требуется авторизация'
        ]);
    }
    
    public static function public() {
        return new self([
            'auth_required' => false
        ]);
    }
    
    public static function custom($roles = [], $permissions = []) {
        return new self([
            'roles' => $roles,
            'permissions' => $permissions
        ]);
    }
}