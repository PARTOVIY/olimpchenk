<?php
require '../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Core\Route;

class AuthApiV2 { 
    // POST /api/v2/auth/login – авторизоваться
    #[Route('POST', '/login')]
    public function login($params, $data) {

        $key = JWT_SECRET;

        // Получаем данные из POST
        $email = $data["email"] ?? null;
        $password = $data["password"] ?? null;
        $access_token = $data["access_token"] ?? null;

        if($access_token){
            try {
                $decoded = JWT::decode($access_token, new Key($key, 'HS256'));

                return json_encode($decoded);
            }
            catch(Exception $error) {
                return 'Signature verification failed';
            }

            return;
        }

        // Проверка наличия данных
        if (!$email || !$password) {
            http_response_code(400);
            return [
                "message" => "Email и пароль обязательны",
                "data" => []
            ];
            exit;
        }

        // Подключаемся к БД
        try {
            $db = new Database([]);
        } catch (Exception $e) {
            http_response_code(500);
            return [
                "message" => "Ошибка подключения к базе данных",
                "data" => []
            ];
            exit;
        }

        // Ищем пользователя по email
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ?", [$email]);

        // Проверяем, существует ли пользователь и верен ли пароль
        if (!$user || !password_verify($password, $user['password_hash'])) {
            http_response_code(401); // Unauthorized
            return [
                "message" => "Email или пароль неверные",
                "data" => []
            ];
        } else {
            // Убираем хеш пароля из ответа (безопасность!)
            unset($user['password_hash']);
            $payload = [
                'type' => "access",
                'id' => $user["id"],
            ];

            $jwt = JWT::encode($payload, $key, 'HS256');

            $cookie_options = [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'domain' => $_SERVER['HTTP_HOST'],
                'secure' => true,     // Только HTTPS
                'httponly' => true,   // HTTP-only - JS не получит доступ
                'samesite' => 'Strict' // Защита от CSRF
            ];
            setcookie("access_token", $jwt, $cookie_options);


            return [
                "message" => "Успешная авторизация",
                "data" => $user,
                "access_token" => $jwt
            ];
        }
    }
    
    // POST /api/v2/auth/register – зарегистрироваться
    #[Route('POST', '/register')]
    public function register($params, $data) {
        $email = $data["email"] ?? null;
        $password = $data["password"] ?? null;
        $full_name = $data["full_name"] ?? null;
        $school = $data["school"] ?? null;
        $grade = $data["grade"] ?? null;

        // Валидация: все основные поля обязательны
        if (!$email || !$password || !$full_name || !$school || !$grade) {
            http_response_code(400);
            return [
                "message" => "Все поля обязательны для заполнения",
                "data" => []
            ];
            exit;
        }

        try {
            $db = new Database([]);
        } catch (Exception $e) {
            http_response_code(500);
            return [
                "message" => "Ошибка подключения к БД",
                "data" => []
            ];
            exit;
        }

        // Проверка уникальности email
        $existingUser = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existingUser) {
            http_response_code(409);
            return [
                "message" => "Пользователь с таким email уже существует",
                "data" => []
            ];
            exit;
        }

        // Хешируем пароль
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $db->beginTransaction();

            $sql = "INSERT INTO users (email, password_hash, full_name, school, grade) 
                    VALUES (?, ?, ?, ?, ?)";
            $rowsAffected = $db->execute($sql, [
                $email,
                $hashedPassword,
                $full_name,  
                $school,
                $grade
            ]);

            if ($rowsAffected !== 1) {
                throw new Exception("Не удалось создать пользователя");
            }

            $userId = $db->lastInsertId('users_id_seq');
            $db->commit();

            http_response_code(201);
            return [
                "message" => "Регистрация успешна"
            ];

        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500);
            return [
                "message" => "Ошибка при регистрации: " . $e->getMessage(),
                "data" => []
            ];
        }
    }

    // GET /api/v2/auth/me - профиль
    #[Route('GET', '/me', middleware: ['auth_required' => true])]
    public function profile($params, $data){
        $key = JWT_SECRET;
        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            return null;
        }
        
        if(isset($access_token)){
            $payload = JWT::decode($access_token, new Key($key, 'HS256'));
        }
        
        $db = new Database([]);
        $user = $db->fetchOne("SELECT u.id, u.email, u.full_name, u.school, u.grade, u.role, u.status, u.last_login, u.created_at 
                               FROM users u 
                               WHERE id = ?", [$payload->id]);
        return $user;
    }
}