<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    $prefix = (basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'views') ? '../' : '';
    header('Location: ' . $prefix . 'index.php');
    exit;
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}