<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once __DIR__ . '/../../models/Database.php';

class OlympiadsApiV1 {
    public function get($data = []) {
        try {
            $db = new Database([]);
        } catch (Exception $e) {
            http_response_code(500);
            return [
                "code" => 500,
                "message" => "Ошибка подключения к БД",
                "data" => []
            ];
        }

        try {
            $olympiads = $db->fetchAll("SELECT * FROM olympiads WHERE is_active = true");
        } catch (Exception $e) {
            http_response_code(500);
            return [
                "code" => 500,
                "message" => "Ошибка запроса к БД: " . $e->getMessage(),
                "data" => []
            ];
        }

        foreach ($olympiads as &$olympiad) {
            if (!empty($olympiad['start_time'])) {
                $olympiad['start_time'] = date('c', strtotime($olympiad['start_time']));
            }
            $olympiad['is_active'] = (bool)$olympiad['is_active'];
            $olympiad['created_by'] = (int)$olympiad['created_by'];
            $olympiad['duration_minutes'] = (int)$olympiad['duration_minutes'];
        }

        return [
            "code" => 200,
            "message" => "Активные олимпиады получены",
            "data" => $olympiads
        ];
    }

}