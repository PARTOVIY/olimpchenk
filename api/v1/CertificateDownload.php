<?php
// Включаем отладку для dev-режима
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../models/Database.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;


// === ГЕНЕРАЦИЯ СЕРТИФИКАТА ===

$test = __DIR__ . "/../../";
echo $test;
$inputImage = __DIR__ . '/../../diplom/dipl.jpg';
$fontPath = __DIR__ . '/../../diplom/pravoslavnaya/Pravoslavnaya/Pravoslavnaya.otf';

if (!file_exists($inputImage)) {
    http_response_code(500);
    echo json_encode([
        "code" => 500,
        "message" => "Шаблон сертификата (dipl.png) не найден",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!file_exists($fontPath)) {
    http_response_code(500);
    echo json_encode([
        "code" => 500,
        "message" => "Шрифт (Pravoslavnaya.otf) не найден",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$image = @imagecreatefrompng($inputImage);
if (!$image) {
    http_response_code(500);
    echo json_encode([
        "code" => 500,
        "message" => "Не удалось загрузить шаблон сертификата",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$black = imagecolorallocate($image, 0, 0, 0);
$red = imagecolorallocate($image, 255, 0, 0);

// Функция центрирования текста
function centerTextX($image, $text, $y, $fontSize, $fontAngle, $fontPath, $color) {
    $bbox = imagettfbbox($fontSize, $fontAngle, $fontPath, $text);
    if (!$bbox) return;
    $textWidth = $bbox[2] - $bbox[0];
    $imageWidth = imagesx($image);
    $x = ($imageWidth - $textWidth) / 2;
    imagettftext($image, $fontSize, $fontAngle, (int)$x, (int)$y, $color, $fontPath, $text);
}

// Рендер текста
centerTextX($image, "СЕРТИФИКАТ", 230, 72, 0, $fontPath, $black);
centerTextX($image, "НАГРАЖДАЕТСЯ", 300, 48, 0, $fontPath, $black);
centerTextX($image, "чэнк", 350, 32, 0, $fontPath, $black);
centerTextX($image, "ученик 6 класса", 400, 20, 0, $fontPath, $red);
centerTextX($image, "test", 450, 20, 0, $fontPath, $black);
centerTextX($image, "занявший", 520, 30, 0, $fontPath, $red);
centerTextX($image, "в прохождении онлайн олимпиад", 570, 20, 0, $fontPath, $black);
centerTextX($image, "python", 620, 22, 0, $fontPath, $black);
centerTextX($image, "2026 г.", 850, 20, 0, $fontPath, $black);

// === ОТПРАВКА ФАЙЛА ===
header('Content-Type: image/jpeg');
header('Content-Disposition: attachment; filename="certificate_olympiad_' . 6 . '_' . 2026 . '.jpg"');
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

imagejpeg($image, null, 95);
imagedestroy($image);
exit;