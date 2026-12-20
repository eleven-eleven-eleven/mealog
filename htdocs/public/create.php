<?php
require_once __DIR__ . '/../bootstrap.php';

$errors = [];
$old = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        //post_max_size超過時はPOSTが空で届く
        $errors = ['inputImages' => 'ファイルサイズの合計が大きすぎます(合計320MBまで)'];
    } else {
        $errors = $ctrl->handleRequest($_POST, $_FILES);
    }
    if (empty($errors)) {
        header("Location: index.php?created=1");
        exit;
    }
    $old = $_POST; //エラー時は入力値を保持(写真はブラウザの仕様上もう一度選択が必要)
}
$allTags = $repo->getAllTags();
$selectedTags = array_map('strval', (array)($old['tags'] ?? []));
//エラーで戻ったとき、新しく追加していたタグも候補に表示する
$tagNames = array_column($allTags, 'name');
foreach ($selectedTags as $t) {
    if (!in_array($t, $tagNames, true)) $tagNames[] = $t;
}

$mode = 'create';
$formAction = 'create.php';
$form = $old;
$heroTitle = '🍳 今日のごはんを記録しよう';
$heroLead = '写真とタイトルだけでOK。気が向いたら時間や費用、メモも残しておくと、あとで振り返るのが楽しくなります。';
$submitLabel = '記録する ✨';

require_once __DIR__ . '/../views/header.php';
require __DIR__ . '/../views/meal_form.php';
require_once __DIR__ . '/../views/footer.php';
