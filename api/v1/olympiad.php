<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class OlympiadApiV1 {
    public function get($params) {
        // GET /api/v1/olympiad/
        if ($params["GET_PARAMS"]['action'] == 'olympiad_info') {
            return $this->olympiad_info($params);
        }
        
        if ($params["GET_PARAMS"]['action'] == 'register') {
            return $this->register($params);
        }
        
        throw new Exception('Invalid action');
    }
    public function post($data){
        // POST /api/v1/olympiad
        if($data["action"] == "finish"){
            return $this->finishOlympiad($data);
        }

        throw new Exception('Invalid action');
    }
    
    private function olympiad_info($params){
        $result = [
            "message" => "",
            "data" => []
        ];
        try{
            $db = new Database([]);
            $olympiad_info = $db->fetchOne("SELECT o.* FROM olympiads o WHERE o.id = ?", [$params["id"]]);
            if(!isset($olympiad_info)){
                $result["message"] = "Olympiad not found!";
                http_response_code(404);
                return $result;
            }
            $tasks = $db->fetchAll("SELECT t.id, t.olympiad_id, t.title, t.description, t.task_type, t.max_score, t.count_answer FROM tasks t WHERE t.olympiad_id = ?", [$olympiad_info["id"]]);

            foreach($tasks as $key => $value){
                $answersTask = $db->fetchAll("SELECT t_o.* FROM task_options t_o WHERE t_o.task_id = ?", [$value["id"]]);
                $tasks[$key] += [
                    "answers" => $answersTask,
                    "_countAnswers" => count($answersTask)
                ];
            }

            $olympiad_info += [
                "tasks" => $tasks,
                "_countTasks" => count($tasks)
            ];
            $result["message"] = "GOOD";
            $result["data"] = $olympiad_info;
            http_response_code(200);
        }
        catch(Throwable $ex){
            $result["message"] = $ex->getMessage();
            http_response_code(500);
        }
        return $result;
        exit;
    }

    private function finishOlympiad($data){
        $olympiad_id = $data["olympiad_id"] ?? null;
        $answers = isset($data["answers"]) ? json_decode($data["answers"]) : null;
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

        $result = [
            "message" => "",
            "data" => []
        ];

        // ОДНА СТРОКА проверки
        if (!$olympiad_id || !$user_id || !$answers) {
            $result["message"] = "Missing required parameters";
            http_response_code(400);
            return $result;
        }

        try{
            $db = new Database([]);
            $olympiad_info = $db->execute("INSERT INTO olympiad_results (olympiad_id, user_id, answers) VALUES (?, ?, ?)", [$olympiad_id, $user_id, json_encode($answers)]);
        }
        catch(Throwable $ex){
            $result["message"] = $ex->getMessage();
            http_response_code(500);
        }
        return $result;
        exit;
    }
}