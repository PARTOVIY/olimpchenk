<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Core\Route;

class OlympiadsApiV2
{
    // GET /api/v2/olympiads/ – список всех олимпиад
    #[Route('GET', '/')]
    public function getAllOlympiads($params, $data)
    {
        try {
            $db = new Database([]);
            $olympiads = $db->fetchAll("SELECT o.* FROM olympiads o");
            return [
                "message" => "",
                "data" => $olympiads
            ];
        } catch (Throwable $ex) {
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // GET /api/v2/olympiads/{id} – детальная информация об олимпиаде (с заданиями)
    #[Route('GET', '/{id}')]
    public function getOneOlympiad($params, $data)
    {
        $id = $params['id'] ?? null;
        if (!$id) {
            throw new Exception('Missing olympiad id', 400);
        }

        try {
            $db = new Database([]);
            $olympiad = $db->fetchOne("SELECT o.* FROM olympiads o WHERE o.id = ?", [$id]);
            if (!$olympiad) {
                throw new Exception('Olympiad not found', 404);
            }

            // Загружаем задания олимпиады
            $tasks = $db->fetchAll(
                "SELECT t.id, t.olympiad_id, t.title, t.description, t.task_type, t.max_score, t.count_answer 
                 FROM tasks t WHERE t.olympiad_id = ?",
                [$id]
            );

            foreach ($tasks as $key => $task) {
                $options = $db->fetchAll(
                    "SELECT t_o.* FROM task_options t_o WHERE t_o.task_id = ?",
                    [$task['id']]
                );
                $tasks[$key] = array_merge($task, [
                    'answers' => $options,
                    '_countAnswers' => count($options)
                ]);
            }

            $olympiad = array_merge($olympiad, [
                'tasks' => $tasks,
                '_countTasks' => count($tasks)
            ]);

            return [
                "message" => "",
                "data" => $olympiad
            ];
        } catch (Throwable $ex) {
            if ($ex instanceof Exception) throw $ex;
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // POST /api/v2/olympiads/ – создание новой олимпиады (только для авторизованных)
    #[Route('POST', '/', middleware: ['auth_required' => true])]
    public function createOlympiad($params, $data)
    {
        $title = $data['title'] ?? null;
        $description = $data['description'] ?? null;
        $start_time = $data['start_time'] ?? null;
        $duration_minutes = $data['duration_minutes'] ?? null;
        $end_time = $data['end_time'] ?? null;
        $created_by = $this->getCurrentUserId(); // из токена

        if (!$title || !$start_time || !$duration_minutes || !$created_by) {
            throw new Exception('Missing required fields', 400);
        }

        try {
            $db = new Database([]);
            $db->execute(
                "INSERT INTO olympiads (title, description, start_time, duraction_minutes, created_by, end_time) 
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$title, $description, $start_time, $duration_minutes, $created_by, $end_time]
            );
            $newId = $db->lastInsertId();

            // Возвращаем созданную олимпиаду (можно переиспользовать getOneOlympiad)
            return $this->getOneOlympiad(['id' => $newId], null);
        } catch (Throwable $ex) {
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // PUT /api/v2/olympiads/{id} – обновление олимпиады (только для авторизованных)
    #[Route('PUT', '/{id}', middleware: ['auth_required' => true])]
    public function updateOlympiad($params, $data)
    {
        $id = $params['id'] ?? null;
        if (!$id) {
            throw new Exception('Missing olympiad id', 400);
        }

        // Проверяем существование
        try {
            $db = new Database([]);
            $olympiad = $db->fetchOne("SELECT id FROM olympiads WHERE id = ?", [$id]);
            if (!$olympiad) {
                throw new Exception('Olympiad not found', 404);
            }

            // Динамически формируем запрос на обновление (только переданные поля)
            $allowedFields = ['title', 'description', 'start_time', 'duraction_minutes', 'end_time'];
            $updates = [];
            $values = [];
            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[] = "$field = ?";
                    $values[] = $data[$field];
                }
            }
            if (empty($updates)) {
                return ["message" => "Nothing to update", "data" => null];
            }
            $values[] = $id;
            $sql = "UPDATE olympiads SET " . implode(', ', $updates) . " WHERE id = ?";
            $db->execute($sql, $values);

            // Возвращаем обновлённую олимпиаду
            return $this->getOneOlympiad(['id' => $id], null);
        } catch (Throwable $ex) {
            if ($ex instanceof Exception) throw $ex;
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // DELETE /api/v2/olympiads/{id} – удаление олимпиады (только для авторизованных)
    #[Route('DELETE', '/{id}', middleware: ['auth_required' => true])]
    public function deleteOlympiad($params, $data)
    {
        $id = $params['id'] ?? null;
        if (!$id) {
            throw new Exception('Missing olympiad id', 400);
        }

        try {
            $db = new Database([]);
            // Можно добавить проверку прав (например, только создатель или админ)
            $olympiad = $db->fetchOne("SELECT id FROM olympiads WHERE id = ?", [$id]);
            if (!$olympiad) {
                throw new Exception('Olympiad not found', 404);
            }

            // Каскадное удаление? В БД, вероятно, настроены внешние ключи. 
            // Для простоты удаляем только олимпиаду (задачи и ответы удалятся каскадно, если настроено)
            $db->execute("DELETE FROM olympiads WHERE id = ?", [$id]);

            return ["message" => "Olympiad deleted", "data" => null];
        } catch (Throwable $ex) {
            if ($ex instanceof Exception) throw $ex;
            throw new Exception($ex->getMessage(), 500);
        }
    }

    // POST /api/v2/olympiads/{id}/finish – завершение олимпиады пользователем (сохраняет ответы)
    #[Route('POST', '/{id}/finish', middleware: ['auth_required' => true])]
    public function finishOlympiad($params, $data)
    {
        $olympiad_id = $params['id'] ?? null;
        $answers = $data['answers'] ?? null;
        $user_id = $this->getCurrentUserId();

        if (!$olympiad_id || !$answers) {
            throw new Exception('Missing olympiad id or answers', 400);
        }
        if (!$user_id) {
            throw new Exception('Unable to identify user', 401);
        }

        // Декодируем answers, если пришли как JSON-строка
        if (is_string($answers)) {
            $answers = json_decode($answers, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid answers format', 400);
            }
        }

        try {
            $db = new Database([]);
            // Проверяем, существует ли олимпиада
            $olympiad = $db->fetchOne("SELECT id FROM olympiads WHERE id = ?", [$olympiad_id]);
            if (!$olympiad) {
                throw new Exception('Olympiad not found', 404);
            }

            $score = 0;

            foreach ($answers as $answer){
                $task = $db->fetchOne("SELECT t.correct_answer, t.max_score, t.task_type FROM tasks t 
                WHERE olympiad_id = ? AND id = ?", [$olympiad_id, $answer['id']]);

                if($task["correct_answer"] == null){
                    continue;
                }

                if($answer['answer'] == $task["correct_answer"]){
                    $score += $task["max_score"];
                }
            }

            // Сохраняем результат
            $db->execute(
                "INSERT INTO olympiad_results (olympiad_id, user_id, answers, score) VALUES (?, ?, ?, ?)",
                [$olympiad_id, $user_id, json_encode($answers), $score]
            );

            // Изменяем статус результата
            $db->execute(
                "UPDATE olympiad_participations op SET op.status = 'FINISH' WHERE olympiad_id = ? AND user_id = ?",
                [$olympiad_id, $user_id]
            );

            return ["message" => "Finished successfully", "data" => null];
        } catch (Throwable $ex) {
            if ($ex instanceof Exception) throw $ex;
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