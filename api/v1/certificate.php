<?php
// Проверка GD
if (!extension_loaded('gd')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "code" => 500,
        "message" => "Сервер не поддерживает генерацию изображений (GD extension not loaded)",
        "data" => []
    ]);
    exit;
}

if (!function_exists('imagettftext')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "code" => 500,
        "message" => "Сервер не поддерживает шрифты (FreeType not enabled in GD)",
        "data" => []
    ]);
    exit;
}

require_once __DIR__ . '/../../models/Database.php';

function autoFitText($image, $text, $y, $maxWidth, $fontSize, $fontAngle, $fontPath, $color, $offset = 0) {
    $imageWidth = imagesx($image);
    $availableWidth = min($maxWidth, $imageWidth - 60); // отступы слева и справа

    $currentSize = $fontSize;
    $lines = [];
    $words = explode(' ', $text);

    // Попытка уместить текст, уменьшая шрифт
    while ($currentSize >= 8) {
        $tempLines = [];
        $currentLine = '';

        foreach ($words as $word) {
            $testLine = $currentLine ? $currentLine . ' ' . $word : $word;
            $bbox = @imagettfbbox($currentSize, $fontAngle, $fontPath, $testLine);
            if (!$bbox) continue;

            $testWidth = $bbox[2] - $bbox[0];

            if ($testWidth <= $availableWidth) {
                $currentLine = $testLine;
            } else {
                if ($currentLine) {
                    $tempLines[] = $currentLine;
                    $currentLine = $word;
                } else {
                    // Слово слишком длинное — добавляем как есть
                    $tempLines[] = $word;
                    $currentLine = '';
                }
            }
        }

        if ($currentLine) {
            $tempLines[] = $currentLine;
        }

        // Проверка: все ли строки помещаются
        $allFit = true;
        foreach ($tempLines as $line) {
            $bbox = @imagettfbbox($currentSize, $fontAngle, $fontPath, $line);
            if (!$bbox || ($bbox[2] - $bbox[0]) > $availableWidth) {
                $allFit = false;
                break;
            }
        }

        if ($allFit && !empty($tempLines)) {
            $lines = $tempLines;
            break;
        }

        $currentSize--;
    }

    if (empty($lines)) {
        $lines = [$text];
        $currentSize = max(8, $fontSize - 10);
    }

    // Рисуем строки с центрированием и смещением
    $lineY = $y;
    foreach ($lines as $line) {
        $bbox = @imagettfbbox($currentSize, $fontAngle, $fontPath, $line);
        if (!$bbox) continue;

        $textWidth = $bbox[2] - $bbox[0];
        $x = ($imageWidth - $textWidth) / 2 + $offset; // ← СМЕЩЕНИЕ ЗДЕСЬ

        imagettftext($image, $currentSize, $fontAngle, (int)$x, (int)$lineY, $color, $fontPath, $line);
        $lineY += $currentSize + 6; // интервал между строками
    }

    return $lineY;
}

class CertificateApiV1 {
    public function get($data = []) {
        // === Авторизация (через AuthMiddleware) ===
        $currentUser = $GLOBALS['current_user'] ?? null;
        if (!$currentUser || !isset($currentUser['id'])) {
            http_response_code(401);
            return [
                "code" => 401,
                "message" => "Требуется авторизация",
                "data" => []
            ];
        }
        $userId = $currentUser['id'];

        // === Параметры ===
        $params = $data['GET_PARAMS'] ?? [];
        $olympiadId = $params['olympiad_id'] ?? null;
        $year = $params['year'] ?? date('Y');

        if (!$olympiadId || !is_numeric($olympiadId)) {
            http_response_code(400);
            return [
                "code" => 400,
                "message" => "Требуется olympiad_id",
                "data" => []
            ];
        }

        // === Подключение к БД ===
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

        // === Запрос данных (БЕЗ participated_at — его нет в таблице!) ===
        $sql = "
            SELECT 
                u.full_name AS schollName,
                u.grade AS class,
                u.school AS numberSchool,
                r.rank AS place,
                o.title AS competition
            FROM results r
            JOIN users u ON r.user_id = u.id
            JOIN olympiads o ON r.olympiad_id = o.id
            WHERE r.olympiad_id = ? AND r.user_id = ?
        ";

        $result = $db->fetchOne($sql, [(int)$olympiadId, (int)$userId]);

        if (!$result) {
            http_response_code(404);
            return [
                "code" => 404,
                "message" => "Сертификат не найден",
                "data" => []
            ];
        }

        // === Пути к файлам ===
        $inputImage = __DIR__ . '/../../diplom/dipl.jpg';
        $fontPath = __DIR__ . '/../../diplom/gros_ventre_font/Gros Ventre Regular.ttf';

        if (!file_exists($inputImage)) {
            http_response_code(500);
            return [
                "code" => 500,
                "message" => "Шаблон сертификата (dipl.jpg) не найден",
                "data" => []
            ];
        }

        if (!file_exists($fontPath)) {
            http_response_code(500);
            return [
                "code" => 500,
                "message" => "Шрифт не найден",
                "data" => []
            ];
        }

        // === Загрузка шаблона ===
        $image = @imagecreatefrompng($inputImage); // ← ПРАВИЛЬНО: jpeg, не jpg!
        if (!$image) {
            http_response_code(500);
            return [
                "code" => 500,
                "message" => "Не удалось загрузить шаблон сертификата",
                "data" => []
            ];
        }

        $black = imagecolorallocate($image, 0, 0, 0);
        $red = imagecolorallocate($image, 255, 0, 0);

        // === Рендер текста с автоподбором ===
        $y = autoFitText($image, "СЕРТИФИКАТ", 230, 450, 41, 0, $fontPath, $black, -20);
        $y = autoFitText($image, "НАГРАЖДАЕТСЯ", $y + 25, 450, 33, 0, $fontPath, $black, -20);
        $y = autoFitText($image, $result['schollName'], $y + 20, 450, 32, 0, $fontPath, $black, -20);
        $y = autoFitText($image, "ученик(ца) {$result['class']} класса", $y + 15, 450, 20, 0, $fontPath, $red, -20);
        $y = autoFitText($image, $result['numberSchool'], $y + 15, 450, 20, 0, $fontPath, $black, -20);
        $y = autoFitText($image, "занявший(ая) {$result['place']} место", $y + 25, 450, 30, 0, $fontPath, $red, -20);
        $y = autoFitText($image, "в прохождении онлайн олимпиад", $y + 20, 450, 20, 0, $fontPath, $black, -20);
        $y = autoFitText($image, $result['competition'], $y + 15, 450, 22, 0, $fontPath, $black, -20);
        $y = autoFitText($image, "{$year} г.", $y + 200, 450, 16, 0, $fontPath, $black, -20); // год внизу

        // === Отправка файла ===
        header('Content-Type: image/jpeg');
        header('Content-Disposition: attachment; filename="certificate_olympiad_' . $olympiadId . '_' . $year . '.jpg"');
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        imagejpeg($image, null, 95);
        imagedestroy($image);
        exit;
    }

    public function post($data) { return ["code" => 405, "message" => "Метод не поддерживается"]; }
    public function put($id, $data) { return ["code" => 405, "message" => "Метод не поддерживается"]; }
    public function delete($id) { return ["code" => 405, "message" => "Метод не поддерживается"]; }
}