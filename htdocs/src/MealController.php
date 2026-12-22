<?php

use App\Src\Logger;
use App\Repository\MealRepository;

class MealController
{
    private const MAX_IMAGES = 3;
    public const MAX_FILE_MB = 20; //1ファイルの上限(php.iniのupload_max_filesizeと揃える)

    public function __construct(
        private MealRepository $repo,
        private ImageUploader $uploder
    ) {}

    /**
     * POST内のキーを見て処理を振り分ける
     * バリデーションエラーがあればエラー配列を返す
     */
    public function handleRequest(array $post, array $files): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [];
        }
        //他サイトから勝手に送られたPOST(CSRF)を拒否する。全フォームに csrf_field() でトークンを埋め込んでいる
        if (!Auth::verifyCsrf($post['csrf_token'] ?? null)) {
            Logger::write('CSRF', 'トークン不一致のPOSTを拒否');
            return ['form' => '画面の有効期限が切れました。もう一度お試しください'];
        }

        if (isset($post['edit_id'])) {
            $errors = $this->validate($post);
            //編集時：残す登録済み + 新規追加 で1〜3件
            $keep = $this->keptImages((int)$post['edit_id'], $post['keepImages'] ?? []);
            $mediaError = $this->validateMedia(ImageUploader::normalizeMultiple($files['inputImages'] ?? []), count($keep));
            if ($mediaError !== null) {
                $errors['inputImages'] = $mediaError;
            }
            if (!empty($errors)) {
                return $errors;
            }
            $this->edit($post, $files);
            return [];
        }
        if (isset($post['inputName']) || ($post['action'] ?? '') === 'create') {
            $errors = $this->validate($post);
            //新規登録時は写真必須(1〜3件)
            $mediaError = $this->validateMedia(ImageUploader::normalizeMultiple($files['inputImages'] ?? []), 0);
            if ($mediaError !== null) {
                $errors['inputImages'] = $mediaError;
            }
            if (!empty($errors)) {
                return $errors;
            }
            $this->create($post, $files);
            return [];
        }
        if (isset($post['budget_ym'])) {
            $budget = (string)($post['budget_amount'] ?? '');
            $ym = (string)$post['budget_ym'];
            if (!ctype_digit($budget) || strlen($budget) > 9) {
                return ['budget_amount' => '目標食費は0以上の整数にしてください'];
            }
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) {
                return ['budget_amount' => '対象月が不正です'];
            }
            $this->repo->saveBudget($ym, (int)$budget);
            Logger::write('BUDGET', "目標食費登録:{$ym}={$budget}円");
            return [];
        }
        if (isset($post['sort_order'])) {
            $this->updateSortOrder($post);
            return [];
        }
        if (isset($post['delete_id'])) {
            $this->delete($post);
            return [];
        }
        if (isset($post['restore_id'])) {
            $this->restore($post);
            return [];
        }
        return [];
    }

    //画像アップロード+食事データの登録+ログ記録
    private function create(array $post, array $files): void
    {
        //画像を保存(1枚目がサムネイル)
        $paths = [];
        foreach (ImageUploader::normalizeMultiple($files['inputImages'] ?? []) as $img) {
            $paths[] = $this->uploder->upload($img);
        }
        Logger::write('IMAGE', 'アップロード成功' . implode(',', $paths));

        //食事データの登録
        $data = $this->mealData($post, $paths[0] ?? null);
        $data['meal_date'] = trim((string)($post['inputDate'] ?? '')) ?: null;
        $id = $this->repo->create($data);
        $this->repo->addImages($id, $paths);
        $this->repo->syncTags($id, $this->normalizeTags($post['tags'] ?? []));
        Logger::write('CREATE', "食事登録: id={$id} name={$post['inputName']}");
    }

    /** POST値をDB登録用の配列へ。空欄はnull */
    private function mealData(array $post, ?string $imagePath): array
    {
        $nullIfEmpty = fn($v) => trim((string)($v ?? '')) === '' ? null : trim((string)$v);
        return [
            'name'      => trim($post['inputName']),
            'image'     => $imagePath,
            'comment'   => $nullIfEmpty($post['inputComment'] ?? null),
            'cook_time' => $nullIfEmpty($post['inputMakingTime'] ?? null),
            'food_cost' => $nullIfEmpty($post['inputMakingCost'] ?? null),
        ];
    }

    /** タグ名を整形(前後の空白・先頭#除去、重複除去、30文字・10個まで) */
    private function normalizeTags(array|string $tags): array
    {
        $result = [];
        foreach ((array)$tags as $tag) {
            $tag = trim(ltrim(trim((string)$tag), '#＃'));
            if ($tag === '' || mb_strlen($tag) > 30) {
                continue;
            }
            $result[$tag] = true;
        }
        return array_slice(array_keys($result), 0, 10);
    }

    private function validate(array $post): array
    {
        $errors = [];
        $name = trim($post['inputName'] ?? '');
        $time = (string)($post['inputMakingTime'] ?? '');
        $cost = (string)($post['inputMakingCost'] ?? '');

        if ($name === '') {
            $errors['inputName'] = '料理名は必須です';
        } elseif (mb_strlen($name) > 50) {
            $errors['inputName'] = '料理名は50文字を超えないで下さい';
        }

        //登録日(任意・未入力なら今日)。YYYY-MM-DDの実在する日付のみ
        $date = trim((string)($post['inputDate'] ?? ''));
        if ($date !== '') {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($d === false || $d->format('Y-m-d') !== $date) {
                $errors['inputDate'] = '登録日の形式が正しくありません';
            }
        }

        //調理時間・材料費は任意。入力された場合のみ整数チェック
        if ($time !== '' && !ctype_digit($time)) {
            $errors['inputMakingTime'] = '調理時間は0以上の整数にしてください';
        }

        if ($cost !== '' && !ctype_digit($cost)) {
            $errors['inputMakingCost'] = '調理費用は0以上の整数にしてください';
        }
        return $errors;
    }

    //並び順更新
    private function updateSortOrder(array $post): void
    {
        $id = (int)($post['id'] ?? 0);
        $sortOrder = (int)$post['sort_order'];

        $this->repo->updateSortOrder($id, $sortOrder);
        Logger::write('UPDATE', "並び順更新:id={$id},sort_order={$sortOrder}");
    }

    //消去(論理 or 物理)
    private function delete(array $post): void
    {
        $id = (int)$post['delete_id'];
        $type = $post['delete_type'] ?? '';

        if ($type === 'logical') {
            $this->repo->softDelete($id);
            Logger::write('DELETE', "論理削除:id={$id}");
        } elseif ($type === 'physical') {
            $this->repo->hardDelete($id);
            Logger::write('DELETE', "物理削除:id={$id}");
        }
    }

    //復元
    private function restore(array $post): void
    {
        $id = (int)$post['restore_id'];
        $this->repo->restore($id);
        Logger::write('RESTORE', "復元:id={$id}");
    }

    //編集(内容・登録日・タグ・写真/動画)
    private function edit(array $post, array $files): void
    {
        $id = (int)$post['edit_id'];
        $paths = $this->keptImages($id, $post['keepImages'] ?? []);
        foreach (ImageUploader::normalizeMultiple($files['inputImages'] ?? []) as $img) {
            $paths[] = $this->uploder->upload($img);
        }

        $data = $this->mealData($post, $paths[0] ?? null);
        $data['meal_date'] = trim((string)($post['inputDate'] ?? '')) ?: null;
        $this->repo->edit($data, $id);
        $this->repo->replaceImages($id, $paths);
        $this->repo->syncTags($id, $this->normalizeTags($post['tags'] ?? []));
        Logger::write('EDIT', "編集:id={$id} 画像=" . implode(',', $paths));
    }

    /** 送られてきた「残す画像」のうち、実際にその食事に登録されているものだけを順番通り返す */
    private function keptImages(int $id, array|string $keep): array
    {
        $current = $this->repo->getImagesByMealId($id);
        if (empty($current)) {
            //meal_images移行前のデータはmeals.image_pathを登録済みとみなす
            $meal = $this->repo->findById($id);
            if (!empty($meal['image_path'])) $current = [$meal['image_path']];
        }
        return array_values(array_unique(array_filter((array)$keep, fn($p) => in_array($p, $current, true))));
    }

    /** 写真・動画の検証。問題なければnull。$existingCountは残す登録済みの件数 */
    private function validateMedia(array $images, int $existingCount): ?string
    {
        $total = count($images) + $existingCount;
        if ($total === 0) {
            //post_max_sizeを超えると$_POST/$_FILESが空になる
            return (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
                ? 'ファイルサイズの合計が大きすぎます'
                : '写真または動画は必須です';
        }
        if ($total > self::MAX_IMAGES) {
            return '写真・動画は合わせて' . self::MAX_IMAGES . '件までです';
        }
        foreach ($images as $img) {
            if (in_array($img['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                || ($img['size'] ?? 0) > self::MAX_FILE_MB * 1024 * 1024) {
                return '1ファイル' . self::MAX_FILE_MB . 'MBまでです:' . $img['name'];
            }
            if (!$this->uploder->isMedia($img)) {
                return '画像(jpg/png/gif/webp)または動画(mp4/webm/mov)を選択してください';
            }
        }
        return null;
    }
}
