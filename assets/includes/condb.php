<?php
$session_lifetime = 28800;

ini_set('session.gc_maxlifetime', $session_lifetime);
session_set_cookie_params($session_lifetime);

session_start();



ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../errors/php_errors.log');
error_reporting(E_ALL);

$dsn = 'mysql:host=localhost;dbname=almanshawy_db;charset=utf8mb4';
$user = 'root';
$password = '';

try {
    $db = new PDO($dsn, $user, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $error) {
    $errorMessage = "[" . date('Y-m-d H:i:s') . "] DB Error: " . $error->getMessage() . PHP_EOL;
    $file_path = __DIR__ . "/../errors/errors.txt";
    file_put_contents($file_path, $errorMessage, FILE_APPEND);
    die("عذراً، نواجه حالياً مشكلة في الاتصال بالخادم. يرجى المحاولة لاحقاً.");
}


$path_img_logo = "../assets/img/logo.jpg";
