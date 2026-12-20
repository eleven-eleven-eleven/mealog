<?php
require_once __DIR__ . '/../bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$old = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        //post_max_size超過時はPOSTが空で届く
        $errors = ['inputImages' => 'ファイルサイズの合計が大きすぎます(合計320MBまで)'];
    } else {
        $errors = $ctrl->handleRequest($_POST, $_FILES);
    }
    if (empty($errors)) {
        header("Location: detail.php?id={$id}");
        exit;
    }
    $old = $_POST; //エラー時は入力値を保持
}

$meal = $repo->findById($id);
if ($meal === null) {
    require_once __DIR__ . '/../views/header.php';
    echo "そのデータは存在しません<br><br>";
    echo '<a href="index.php">一覧に戻る</a>';
    exit;
}

//フォーム初期値：エラー時は入力値、それ以外は登録済みの値
$form = $old ?? [
    'inputName'       => $meal['meal_name'],
    'inputComment'    => $meal['comment'],
    'inputDate'       => $meal['meal_date'],
    'inputMakingTime' => $meal['cook_time'],
    'inputMakingCost' => $meal['food_cost'],
];
$selectedTags = $old !== null ? array_map('strval', (array)($old['tags'] ?? [])) : $repo->getTagsByMealId($id);
$tagNames = array_column($repo->getAllTags(), 'name');
foreach ($selectedTags as $t) {
    if (!in_array($t, $tagNames, true)) $tagNames[] = $t;
}
//登録済みの写真・動画(エラー時は「残す」と送られたものだけ)
$existingMedia = $repo->getImagesByMealId($id);
if (empty($existingMedia) && !empty($meal['image_path'])) $existingMedia = [$meal['image_path']];
if ($old !== null) {
    $existingMedia = array_values(array_intersect($existingMedia, (array)($old['keepImages'] ?? [])));
}

$mode = 'edit';
$editId = $id;
$formAction = 'edit.php?id=' . $id;
$heroTitle = '✏️ 記録を編集';
$heroLead = '「' . $meal['meal_name'] . '」の内容を更新します。写真・動画は×で外したり、追加したりできます。';
$submitLabel = '更新する ✨';

require_once __DIR__ . '/../views/header.php';
require __DIR__ . '/../views/meal_form.php';
require_once __DIR__ . '/../views/footer.php';
