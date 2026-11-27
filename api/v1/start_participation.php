<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Start_ParticipationApiV1 {

    public function post($requestBody) {
        // Проверка JWT_SECRET
        if (!defined('JWT_SECRET')) {
            return ["code" => 500, "message" => "JWT_SECRET не определён"];
        }

        // Получаем токен из cookies (как в RegisterOlympiad)
        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            return ["code" => 401, "message" => "Требуется авторизация"];
        }

        // Декодируем токен
        try {
            $payload = JWT::decode($access_token, new Key(JWT_SECRET, 'HS256'));
            $user_id = $payload->id ?? null; // как в регистрации
            if (!$user_id || !is_numeric($user_id)) {
                return ["code" => 401, "message" => "Некорректный токен"];
            }
        } catch (Throwable $e) {
            return ["code" => 401, "message" => "Ошибка токена"];
        }

        // Валидация olympiad_id
        $olympiad_id = $requestBody['olympiad_id'] ?? null;
        if (!$olympiad_id || !ctype_digit((string)$olympiad_id)) {
            return ["code" => 400, "message" => "Некорректный ID олимпиады"];
        }

        $user_id = (int)$user_id;
        $olympiad_id = (int)$olympiad_id;

        try {
            $db = new Database([]);

            // Проверяем, зарегистрирован ли пользователь
            $existing = $db->fetchOne(
                "SELECT id, participated_at FROM olympiad_participants 
                 WHERE user_id = ? AND olympiad_id = ?",
                [$user_id, $olympiad_id]
            );

            if (!$existing) {
                return ["code" => 403, "message" => "Вы не зарегистрированы на эту олимпиаду"];
            }

            if (!empty($existing['participated_at'])) {
                return ["code" => 400, "message" => "Вы уже начали прохождение этой олимпиады"];
            }

            // Устанавливаем participated_at = NOW()
            $db->execute(
                "UPDATE olympiad_participants SET status = 1 WHERE id = ?",
                [$existing['id']]
            );

            return ["code" => 200, "message" => "Прохождение олимпиады успешно начато"];

        } catch (Throwable $e) {
            error_log("StartParticipation DB error: " . $e->getMessage());
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }
}