<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$port = 3306;
$user = 'root';
$pass = '';
$db = 'e_pustaka';

$conn = new mysqli($host, $user, $pass, $db, $port);
$conn->set_charset('utf8mb4');

define('APP_NAME', 'SI Perpus');
define('BASE_PATH', __DIR__);

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function require_login()
{
    if (empty($_SESSION['admin_id'])) {
        $login = str_contains($_SERVER['SCRIPT_NAME'], '/pages/')
            ? '../../login.php'
            : 'login.php';

        header('Location: ' . $login);
        exit;
    }
}

function flash($type, $message)
{
    $_SESSION['flash'] = [$type, $message];
}

function get_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}
