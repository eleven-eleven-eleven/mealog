<?php
require_once __DIR__ . '/../bootstrap.php';

//デモアカウントでログイン(ログイン画面のボタンからPOSTのみ受け付ける)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: login.php');
    exit;
}

$id = (new DemoAccount($dbh, new App\Repository\UserRepository($dbh)))->reset();
$auth->loginAs($id, DemoAccount::EMAIL);
header('Location: index.php');
exit;
