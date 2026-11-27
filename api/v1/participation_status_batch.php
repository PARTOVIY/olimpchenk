<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Participation_status_batchApiV1 {
    public function post($requestBody) {
        $olympiad_ids = $requestBody['olympiad_ids'] ?? [];

        // Валидация: должен быть массив, и все элементы — цифры
        if (!is_array($olympiad_ids) || empty($olympiad_ids)) {
            return ["code" => 400, "message" => "Требуется непустой массив olympiad_ids"];
        }

        $valid_ids = [];
        foreach ($olympiad_ids as $id) {
            if (is_numeric($id) && ctype_digit((string)$id) && $id > 0) {
                $valid_ids[] = (int)$id;
            }
        }

        if (empty($valid_ids)) {
            return ["code" => 400, "message" => "Нет корректных ID олимпиад"];
        }

        // Проверка авторизации
        if (!defined('JWT_SECRET')) {
            return ["code" => 500, "message" => "JWT_SECRET не определён"];
        }

        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            // Не авторизован — возвращаем пустой статус для всех
            $result = [];
            foreach ($valid_ids as $id) {
                $result[(string)$id] = 'not_authorized';
            }
            return ["code" => 200, "data" => $result];
        }

        try {
            $payload = JWT::decode($access_token, new Key(JWT_SECRET, 'HS256'));
            $user_id = $payload->id ?? null;
            if (!$user_id || !is_numeric($user_id)) {
                $result = [];
                foreach ($valid_ids as $id) {
                    $result[(string)$id] = 'not_authorized';
                }
                return ["code" => 200, "data" => $result];
            }
        } catch (Throwable $e) {
            $result = [];
            foreach ($valid_ids as $id) {
                $result[(string)$id] = 'not_authorized';
            }
            return ["code" => 200, "data" => $result];
        }

        // Запрашиваем все записи пользователя по списку олимпиад
        try {
            $db = new Database([]);

            // Генерируем плейсхолдеры для IN (?)
            $placeholders = str_repeat('?,', count($valid_ids) - 1) . '?';
            $sql = "
                SELECT olympiad_id, status, created_at 
                FROM olympiad_participants 
                WHERE user_id = ? AND olympiad_id IN ($placeholders)
            ";
            $params = array_merge([(int)$user_id], $valid_ids);

            $records = $db->fetchAll($sql, $params);

            // Строим маппинг: olympiad_id → статус
            $status_map = [];
            foreach ($valid_ids as $id) {
                $status_map[(string)$id] = 'not_registered';
            }

            foreach ($records as $row) {
                $oid = (string)$row['olympiad_id'];
                if (!empty($row['participated_at'])) {
                    $status_map[$oid] = 'started';
                } else {
                    $status_map[$oid] = 'registered';
                }
            }

            return ["code" => 200, "data" => $status_map];
        } catch (Throwable $e) {
            error_log("Batch participation status error: " . $e->getMessage());
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }
}