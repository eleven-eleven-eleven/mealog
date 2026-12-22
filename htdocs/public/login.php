<?php
require_once __DIR__ . '/../bootstrap.php';

$next = Auth::safeNext($_GET['next'] ?? $_POST['next'] ?? null);

//ログイン済みならそのまま戻り先へ
if ($auth->user() !== null) {
    header("Location: {$next}");
    exit;
}

$errors = [];
$form = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = ['email' => (string)($_POST['email'] ?? '')];
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = '画面の有効期限が切れました。もう一度お試しください';
    } elseif ($auth->isLocked($form['email'])) {
        $errors['form'] = 'ログインの失敗が続いたため、一時的にログインを制限しています。' . Auth::LOCK_MINUTES . '分ほど待ってから再度お試しください';
    } elseif ($auth->login($form['email'], (string)($_POST['password'] ?? ''))) {
        header("Location: {$next}");
        exit;
    } else {
        $errors['form'] = 'メールアドレスまたはパスワードが正しくありません';
    }
}

$mode = 'login';
$formAction = 'login.php?' . http_build_query(['next' => $next]);
$notice = isset($_GET['logout']) ? 'ログアウトしました' : '';
$heroTitle = '👋 おかえりなさい';
$heroLead = 'メールアドレスとパスワードでログインして、ごはんの記録を続けましょう。';
$submitLabel = 'ログイン';

require __DIR__ . '/../views/auth_form.php';
