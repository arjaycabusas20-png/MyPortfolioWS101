<?php
session_start();
require_once __DIR__ . '/database.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$statement = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 1');
$statement->execute(['username' => $username]);
$account = $statement->fetch();

if ($account && password_verify($password, $account['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = $username;
    $_SESSION['user_id'] = (int) $account['id'];
    header('Location: index.php');
    exit;
}

header('Location: index.php?login=failed');
exit;
