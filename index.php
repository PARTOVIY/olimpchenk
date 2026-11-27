<?php

// Основной фронт-контроллер
if(isset($_GET["logout"])){
    setcookie("access_token", "", [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => false,  // ← ВАЖНО: false, а не true!
        'samesite' => 'Lax'
    ]); /// Нужно найти другое место 
    unset($_COOKIE['access_token']);
    header("Location: /");
    exit();
}

require_once 'config.php';


$url = !empty($_GET['url']) ? $_GET['url'] : 'home';
$url = rtrim($url, '/');
$urlSegments = explode('/', $url);

// Простой маршрутизатор
$controller = new PageController();
$controller->handleRequest($urlSegments);
?>