<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once __DIR__ . '/../../models/Database.php';

class  Olympiad_detailApiV1  {

    /**
     * Получить одну олимпиаду по ID
     */
   public function get($params) {
    $id = $params['id'] ?? null;

    // Проверка: ID должен быть не пустым и состоять только из цифр
    if (!$id || !ctype_digit((string)$id)) {
        return [
            "code" => 400,
            "message" => "Некорректный ID олимпиады",
            "data" => []
        ];
    }

    try {
        $db = new Database([]);
    } catch (Exception $e) {
        return [
            "code" => 500,
            "message" => "Ошибка подключения к БД",
            "data" => []
        ];
    }

    try {
        $olympiads = $db->fetchAll(
            "SELECT * FROM olympiads WHERE id = ? AND status = 'ACTIVE'",
            [$id]
        );
        $olympiad = $olympiads[0] ?? null;

        if (!$olympiad) {
            return [
                "code" => 404,
                "message" => "Олимпиада не найдена или не активна",
                "data" => []
            ];
        }
    } catch (Exception $e) {
        return [
            "code" => 500,
            "message" => "Ошибка запроса к БД: " . $e->getMessage(),
            "data" => []
        ];
    }

    $startTime = $olympiad['start_time'] ? date('c', strtotime($olympiad['start_time'])) : null;
    $endTime = $olympiad['end_time'] ? date('c', strtotime($olympiad['end_time'])) : null;

    $result = [
        "id" => (int)$olympiad['id'],
        "title" => $olympiad['title'],
        "description" => $olympiad['description'],
        "start_time" => $startTime,         
        "end_time" => $endTime,              
        "duration_minutes" => (int)$olympiad['duration_minutes'] 
];

    return [
        "code" => 200,
        "message" => "Данные олимпиады получены",
        "data" => $result
    ];
}
}