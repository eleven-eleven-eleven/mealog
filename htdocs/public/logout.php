<?php
require_once __DIR__ . '/../bootstrap.php';

//リンク踏ませによる強制ログアウトを防ぐためPOST+CSRFトークンのみ受け付ける
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: index.php');
    exit;
}

$auth->logout();
header('Location: login.php?logout=1');
exit;
