<?php
// Основной фронт-контроллер
require_once '../config.php';

$url = empty($_GET['url']) ? 'home' : $_GET['url'];
$url = rtrim($url, '/');
$urlSegments = explode('/', $url);

// Простой маршрутизатор
$controller = new AdminController();
$controller->handleRequest($urlSegments);
?>