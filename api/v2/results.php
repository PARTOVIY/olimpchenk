<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Core\Route;

class ResultsApiV2
{
    // GET /api/v2/results/{id}/me – результаты конкретного пользователя по конкретной олимпиаде
    #[Route('GET', '/{id}/me')]
    public function getMyResults($params, $data)
    {
        try {
            $db = new Database([]);
            $olympiads = $db->fetchOne("SELECT o.* 
            FROM olympiad_results o 
            WHERE o.olympiad_id = ? AND o.user_id = ?", [$params["id"], $this->getCurrentUserId()]);
            $olympiads["answers"] = json_decode($olympiads["answers"], true);

            // Счетчик максимального количество баллов со всех задач radio and checkbox
            $max_score = 0;

            foreach($olympiads["answers"] as $key => $answer){

                $olympiads["answers"][$key]["my_answer"] = $olympiads["answers"][$key]["answer"];
                unset($olympiads["answers"][$key]["answer"]);

                $task_data = $db->fetchOne("SELECT t.title, t.description, t.correct_answer, t.max_score
                                        FROM tasks t
                                        WHERE t.id = ? AND t.olympiad_id = ?", [$answer["id"], $olympiads["olympiad_id"]]);

                $olympiads["answers"][$key]["task_title"] = $task_data["title"];
                $olympiads["answers"][$key]["task_description"] = $task_data["description"];

                if($answer["type"] == "radio" || $answer["type"] == "checkbox"){
                    // Изменяем счетчик
                    $max_score += $task_data["max_score"];
                
                    $task_answer_data = $db->fetchOne("SELECT t_o.id, t_o.option_text, to1.option_text myAnswer
                                        FROM task_options t_o
                                        JOIN task_options to1 ON to1.id = ? 
                                        WHERE t_o.id = ?", [$task_data["correct_answer"], $olympiads["answers"][$key]["my_answer"]]);

                    $olympiads["answers"][$key]["my_answer"] = $task_answer_data["option_text"];
                    $olympiads["answers"][$key]["correctAnswerText"] = $task_answer_data["myAnswer"];
                    $olympiads["answers"][$key]["isCorrectAnswer"] = (int)$task_answer_data["id"] == (int)$task_data["correct_answer"] ? true : false;
                }
            }

            $olympiads["max_score"] = $max_score;

            return [
                "message" => "",
                "data" => $olympiads
            ];
        } catch (Throwable $ex) {
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // Вспомогательный метод для получения ID текущего пользователя из JWT
    private function getCurrentUserId()
    {
        if (!defined('JWT_SECRET')) {
            return null;
        }
        $access_token = $_COOKIE['access_token'] ?? null;
        if (!$access_token) {
            return null;
        }
        try {
            $payload = JWT::decode($access_token, new Key(JWT_SECRET, 'HS256'));
            $user_id = $payload->id ?? null;
            return ($user_id && is_numeric($user_id)) ? (int)$user_id : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}