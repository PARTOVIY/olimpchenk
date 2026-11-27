<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class RegisterOlympiadApiV1 {
    public function post($params, $requestBody) {
        // ... ваша логика БЕЗ echo ...
        // Только return
        if (!defined('JWT_SECRET')) {
            return ["code" => 500, "message" => "JWT_SECRET не определён"];
        }

        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            return ["code" => 401, "message" => "Требуется авторизация"];
        }

        try {
            $payload = JWT::decode($access_token, new Key(JWT_SECRET, 'HS256'));
            $user_id = $payload->id ?? null;
            if (!$user_id || !is_numeric($user_id)) {
                return ["code" => 401, "message" => "Некорректный токен"];
            }
        } catch (Throwable $e) {
            return ["code" => 401, "message" => "Ошибка токена"];
        }

        $olympiad_id = $requestBody['olympiad_id'] ?? null;
        if (!$olympiad_id || !ctype_digit((string)$olympiad_id)) {
            return ["code" => 400, "message" => "Некорректный ID олимпиады"];
        }

        try {
            $db = new Database([]);
            $existing = $db->fetchOne(
                "SELECT id FROM olympiad_participants WHERE user_id = ? AND olympiad_id = ?",
                [(int)$user_id, (int)$olympiad_id]
            );

            if ($existing) {
                return ["code" => 200, "message" => "Уже зарегистрированы"];
            }

            $db->execute(
                "INSERT INTO olympiad_participants (olympiad_id, user_id) VALUES (?, ?)",
                [(int)$olympiad_id, (int)$user_id]
            );

            return ["code" => 200, "message" => "Успешно зарегистрированы"];
        } catch (Throwable $e) {
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }
}