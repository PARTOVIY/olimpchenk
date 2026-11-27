<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class User_participationsApiV1 {
    public function get($params) {
        if (!defined('JWT_SECRET')) {
            return ["code" => 500, "message" => "JWT_SECRET не определён"];
        }
        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            return ["code" => 401, "message" => "Требуется авторизация"];
        }

        try {
            $payload = JWT::decode($access_token, new Key(JWT_SECRET, 'HS256'));
            $user_id = (int)($payload->id ?? 0);
            if (!$user_id) {
                return ["code" => 401, "message" => "Некорректный токен"];
            }
        } catch (Throwable $e) {
            return ["code" => 401, "message" => "Ошибка токена"];
        }

        try {
            $db = new Database([]);

            // Запрос с правильными полями
            $data = $db->fetchAll("
                SELECT 
                    o.id AS olympiad_id,
                    o.title,
                    o.description,
                    o.start_time,
                    o.end_time,
                    o.duration_minutes,
                    o.status AS stage,
                    op.participated_at,
                    r.rank,
                    r.total_score,
                    r.is_winner,
                    u.school AS school,
                    CASE
                        WHEN op.participated_at IS NULL THEN 'registered'
                        WHEN r.id IS NOT NULL THEN 'completed'
                        ELSE 'started'
                    END AS status
                FROM olympiad_participants op
                JOIN olympiads o ON o.id = op.olympiad_id
                LEFT JOIN results r ON r.olympiad_id = op.olympiad_id AND r.user_id = op.user_id
                JOIN users u ON u.id = op.user_id
                WHERE op.user_id = ?
                ORDER BY op.id DESC
            ", [$user_id]);

            $result = [];
            foreach ($data as $row) {
                $result[] = [
                    "olympiad_id" => (int)$row['olympiad_id'],
                    "status" => $row['status'],
                    "olympiad" => [
                        "title" => $row['title'],
                        "direction" => $row['description'] ?? '—',
                        "stage" => $row['stage'] ?? '—', 
                        "start_time" => $row['start_time'], // добавляем
                        "end_time" => $row['end_time']      // добавляем
                    ],
                    "total_score" => isset($row['total_score']) ? (int)$row['total_score'] : null,
                    "rank" => $row['rank'] ?? null,
                    "is_winner" => (bool)$row['is_winner'],
                    "participated_at" => $row['participated_at']
                ];
            }

            return ["code" => 200, "data" => $result];
        } catch (Throwable $e) {
            error_log("User participations error: " . $e->getMessage());
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }
}