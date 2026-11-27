<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Core\Route;

class ParticipationsApiV2 {
    // GET /api/v2/participations/ – список всех участников (только для админов)
    #[Route('GET', '/', middleware: ['auth_required' => true, 'roles' => ['admin'], 'api_response' => true])]
    public function getAllParticipations($params, $data){
        $db = new Database([]);
        $participants = $db->fetchAll("SELECT p.id, p.olympiad_id, p.user_id, p.status, p.created_at, p.updated_at
            FROM olympiad_participations p");

        return [
            "message" => "",
            "data" => $participants
        ];
    }
    // GET /api/v2/participations/{id} – участие конкретного пользователя
    #[Route('GET', '/{id}', middleware: ['auth_required' => true])] // middleware будет взято из глобальной конфигурации
    public function getUserParticipations($params, $data){
        $db = new Database([]);
        $tasks = $db->fetchAll(
            "SELECT t.id, t.olympiad_id, t.title, t.description, t.task_type, t.max_score, t.count_answer 
                FROM tasks t WHERE t.olympiad_id = ?",
            [$params['id']]
        );
        return [
            "message" => "",
            "data" => $tasks
        ];
    }
    // GET /api/v2/participations/me – участия текущего пользователя
    #[Route('GET', '/me', middleware: ['auth_required' => true, 'api_response' => true])]
    public function getMyParticipations($params, $data){
        try {
            $db = new Database([]);
            $participants = $db->fetchAll("SELECT p.id, p.olympiad_id, p.user_id, p.status, p.created_at, p.updated_at
            FROM olympiad_participations p
            WHERE p.user_id = ?", 
            [$this->getCurrentUserId()]);
            return [
                "message" => "",
                "data" => $participants
            ];
        } catch (Throwable $ex) {
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // GET /api/v2/participations/{id}/me – конкретное участие текущего пользователя
    #[Route('GET', '/{id}/me', middleware: ['auth_required' => true, 'api_response' => true])]
    public function getMyParticipation($params, $data){
        try {
            $db = new Database([]);
            $participants = $db->fetchOne("SELECT p.id, p.olympiad_id, p.user_id, p.status, p.created_at, p.updated_at
            FROM olympiad_participations p
            WHERE p.user_id = ? AND p.olympiad_id = ?", 
            [$this->getCurrentUserId(), $params['id']]);

            if (!$participants) {
                return [
                    "message" => "",
                    "data" => ["status" => "not_registered"]
                ];
            }
            return [
                "message" => "",
                "data" => $participants
            ];
        } catch (Throwable $ex) {
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // POST /api/v2/participations/ – регистрация
    #[Route('POST', '/', middleware: ['auth_required' => true, 'api_response' => true])]
    public function registerParticipation($params, $data){
        $user_id = $this->getCurrentUserId();

        $olympiad_id = $data['olympiad_id'] ?? null;
        if (!$olympiad_id || !ctype_digit((string)$olympiad_id)) {
            return ["code" => 400, "message" => "Некорректный ID олимпиады"];
        }

        try {
            $db = new Database([]);
            $existing = $db->fetchOne(
                "SELECT id FROM olympiad_participations WHERE status = 'REGISTER' AND user_id = ? AND olympiad_id = ?",
                [(int)$user_id, (int)$olympiad_id]
            );

            if ($existing) {
                return ["code" => 200, "message" => "Уже зарегистрированы"];
            }

            $db->execute(
                "INSERT INTO olympiad_participations (olympiad_id, user_id) VALUES (?, ?)",
                [(int)$olympiad_id, (int)$user_id]
            );

            return ["code" => 200, "message" => "Успешно зарегистрированы"];
        } catch (Throwable $e) {
            error_log("RegisterOlympiad DB error: " . $e->getMessage());
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }

    // PUT /api/v2/participations/ – обновление
    #[Route('PUT', '/', middleware: ['auth_required' => true, 'api_response' => true])]
    public function updateParticipation($params, $data)
    {
        // Валидация olympiad_id
        $olympiad_id = $data['olympiad_id'] ?? null;
        if (!$olympiad_id || !ctype_digit((string)$olympiad_id)) {
            return ["code" => 400, "message" => "Некорректный ID олимпиады"];
        }

        $user_id = (int)$this->getCurrentUserId();
        $olympiad_id = (int)$olympiad_id;

        try {
            $db = new Database([]);

            // Проверяем, зарегистрирован ли пользователь
            $existing = $db->fetchOne(
                "SELECT id, status FROM olympiad_participations 
                 WHERE user_id = ? AND olympiad_id = ?",
                [$user_id, $olympiad_id]
            );

            if (!$existing) {
                return ["code" => 403, "message" => "Вы не зарегистрированы на эту олимпиаду"];
            }

            if ($existing['status'] == "START") {
                return ["code" => 400, "message" => "Вы уже начали прохождение этой олимпиады"];
            }

            // Устанавливаем participated_at = NOW()
            $db->execute(
                "UPDATE olympiad_participations SET status = 'START' WHERE id = ?",
                [$existing['id']]
            );

            return ["code" => 200, "message" => "Прохождение олимпиады успешно начато"];

        } catch (Throwable $e) {
            error_log("StartParticipation DB error: " . $e->getMessage());
            return ["code" => 500, "message" => "Ошибка БД"];
        }
    }

    // DELETE /api/v2/participations/{id} – удаление (только админ)
    #[Route('DELETE', '/{id}', middleware: ['auth_required' => true, 'roles' => ['admin'], 'api_response' => true])]
    public function deleteParticipation($params, $data)
    {
        $id = $params['id'] ?? null;
        if (!$id) {
            return ["code" => 400, "message" => "Missing participation id"];
        }
        // логика удаления
        return ["code" => 200, "message" => "Удалено"];
    }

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

?>