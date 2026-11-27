<?php
$inputImage = 'dipl.png';
$outputImage = 'dipl_output.png';

// Данные
$schollName = "Ягудин Денис";
$class = "2Б";
$numberSchool = "МБОУ СОШ №116";
$place = "1 место";
$competition = "«Самый активный читатель»";
$year = "2024 г.";

// Загружаем как JPEG (а не PNG!)
$image = imagecreatefrompng($inputImage); // ← ВАЖНО: dipl.jpg — это JPEG!

$black = imagecolorallocate($image, 0, 0, 0);
$red = imagecolorallocate($image, 255, 0, 0);

$fontPath = 'C:/Windows/Fonts/arial.ttf';
$fontPath1 = 'C:\Users\user452.CHENK\AppData\Local\Temp\scp53638\диплом_сертиф\Pravoslavnaya.otf'; // ← Относительный путь

// === Вспомогательная функция для центрирования ===
function centerTextX($image, $text, $y, $fontSize, $fontAngle, $fontPath, $color) {
    $bbox = imagettfbbox($fontSize, $fontAngle, $fontPath, $text);
    if (!$bbox) {
        // Безопасность: если шрифт не загружен
        return;
    }
    $textWidth = $bbox[2] - $bbox[0];
    $imageWidth = imagesx($image);
    $x = ($imageWidth - $textWidth) / 2;
    // imagettftext требует целые числа
    imagettftext($image, $fontSize, $fontAngle, (int)$x, (int)$y, $color, $fontPath, $text);
}

// === Текст ===
centerTextX($image, "СЕРТИФИКАТ", 230, 72, 0, $fontPath1, $black);
centerTextX($image, "НАГРАЖДАЕТСЯ", 300, 48, 0, $fontPath1, $black);
centerTextX($image, $schollName, 350, 32, 0, $fontPath1, $black);
centerTextX($image, "ученик $class класса", 400, 20, 0, $fontPath1, $red);
centerTextX($image, $numberSchool, 450, 20, 0, $fontPath1, $black);
centerTextX($image, "занявший $place", 520, 30, 0, $fontPath1, $red);
centerTextX($image, "в прохождении онлайн олимпиад", 570, 20, 0, $fontPath1, $black);
centerTextX($image, $competition, 620, 22, 0, $fontPath1, $black);
centerTextX($image, $year, 850, 20, 0, $fontPath1, $black);

// Сохраняем как JPEG
imagejpeg($image, $outputImage, 95);

// Освобождаем память


echo "✅ Готово: <a href='$outputImage'>Скачать</a>";
?>