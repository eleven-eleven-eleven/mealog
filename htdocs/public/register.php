<?php
require_once __DIR__ . '/../bootstrap.php';

//ログイン済みなら一覧へ
if ($auth->user() !== null) {
    header('Location: index.php');
    exit;
}

$errors = [];
$form = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = ['email' => (string)($_POST['email'] ?? '')]; //エラー時もパスワードは再表示しない
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = '画面の有効期限が切れました。もう一度お試しください';
    } else {
        $errors = $auth->register(
            $form['email'],
            (string)($_POST['password'] ?? ''),
            (string)($_POST['password_confirm'] ?? '')
        );
    }
    if (empty($errors)) {
        header('Location: index.php?registered=1');
        exit;
    }
}

$mode = 'register';
$formAction = 'register.php';
$heroTitle = '🍳 mealogをはじめよう';
$heroLead = 'メールアドレスとパスワードを登録するだけ。今日のごはんからさっそく記録できます。';
$submitLabel = 'アカウントを作成する ✨';

require __DIR__ . '/../views/auth_form.php';
