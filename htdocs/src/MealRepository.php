<?php
namespace App\Repository;

use PDOException;

Class MealRepository implements MealRepositoryInterface
//DB操作クラス(SQL担当)

{
    private \PDO $dbh;
    private int $userId;
    /** $userId:ログイン中のユーザー。全ての処理はこのユーザーのデータだけを対象にする */
    public  function __construct(\PDO $dbh, int $userId)
    {
        $this->dbh = $dbh;
        $this->userId = $userId;
    }

    /** 自分の食事かどうか(画像・タグなど子テーブルを操作する前の確認用) */
    private function ownsMeal(int $mealId): bool
    {
        $stmt = $this->dbh->prepare('SELECT 1 FROM meals WHERE id = :id AND user_id = :uid');
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    /**一覧取得（論理削除されていないもの） */
    public  function getActive():array
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE user_id = :uid AND is_deleted IS NULL ORDER BY meal_date DESC, id DESC');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public  function getSearched(string $keyword):array
    //クエリ内では変数の直接の埋め込みは不可
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE user_id = :uid AND meal_name ILIKE :keyword AND is_deleted IS NULL ORDER BY meal_date DESC, id DESC');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        //LIKEのワイルドカード(% _)はエスケープして文字として検索する
        $escaped = addcslashes($keyword, '\\%_');
        $stmt->bindValue(':keyword', '%' . $escaped . '%', \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 月ごとの件数・合計食費・代表画像(その月で最新の画像) */
    public function getMonthlySummary(bool $deleted = false): array
    {
        //$deleted=trueなら論理削除済みデータで集計
        $cond = $deleted ? 'IS NOT NULL' : 'IS NULL';
        //base:対象データ / agg:月ごとの件数・合計 / cover:月ごとの最新画像(DISTINCT ONで1件)
        $sql = "WITH base AS (
                    SELECT id, meal_date, food_cost, image_path, to_char(meal_date, 'YYYY-MM') AS ym
                    FROM meals WHERE user_id = :uid AND is_deleted {$cond}
                ),
                agg AS (
                    SELECT ym, COUNT(*) AS cnt, COALESCE(SUM(food_cost), 0) AS total_cost FROM base GROUP BY ym
                ),
                cover AS (
                    SELECT DISTINCT ON (ym) ym, image_path FROM base
                    WHERE image_path IS NOT NULL AND image_path <> ''
                    ORDER BY ym, meal_date DESC, id DESC
                )
                SELECT a.ym, a.cnt, a.total_cost, c.image_path
                FROM agg a LEFT JOIN cover c ON c.ym = a.ym
                ORDER BY a.ym DESC";
        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 指定期間の論理削除済みデータ */
    public function findDeletedByDateRange(string $from, string $to): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT * FROM meals WHERE user_id = :uid AND meal_date BETWEEN :from AND :to AND is_deleted IS NOT NULL
             ORDER BY meal_date DESC, id DESC');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':from', $from, \PDO::PARAM_STR);
        $stmt->bindValue(':to', $to, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**論理消去済み一覧 */
    public  function    getDeleted():array
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE user_id = :uid AND is_deleted IS NOT NULL ORDER BY is_deleted DESC');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**新規登録。登録したIDを返す */
    public function create(array $data):int
    {
        //登録日の指定がなければ今日
        $sql = 'INSERT INTO meals(user_id,meal_name,meal_date,image_path,comment,cook_time,food_cost)
                VALUES(:uid,:name,COALESCE(CAST(:meal_date AS date), CURRENT_DATE),:image,:comment,:cook_time,:food_cost)
                RETURNING id';
        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':name', $data['name'], \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':meal_date', $data['meal_date'] ?? null, \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':image',     $data['image'],     \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':comment',   $data['comment'],   \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':cook_time', $data['cook_time'], \PDO::PARAM_INT);
        $this->bindNullable($stmt, ':food_cost', $data['food_cost'], \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn(); //RETURNING idで登録したIDを受け取る
    }

    /** 値がnullならNULLとしてバインドする */
    private function bindNullable(\PDOStatement $stmt, string $key, mixed $value, int $type): void
    {
        if ($value === null) {
            $stmt->bindValue($key, null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($key, $type === \PDO::PARAM_INT ? (int)$value : $value, $type);
        }
    }

    /**論理削除 */
    public function softDelete(int $id): void
    {
        $stmt = $this->dbh->prepare('UPDATE meals SET is_deleted = NOW() WHERE id = :id AND user_id = :uid');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    /**物理削除 */
    public  function hardDelete(int $id): void
    {
        $stmt = $this->dbh->prepare('DELETE FROM meals WHERE id = :id AND user_id = :uid');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    /**復元 */
    public function restore(int $id):void
    {
        $stmt = $this->dbh->prepare('UPDATE meals SET is_deleted = NULL WHERE id =:id AND user_id = :uid');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updateSortOrder(int $id,int $sortOrder):void
    {
        $stmt = $this->dbh->prepare('UPDATE meals SET sort_order = :sort WHERE id = :id AND user_id = :uid');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':sort',$sortOrder,\PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    public function findById(int $id):?array
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE id = :id AND user_id = :uid');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /** $from〜$to(両端を含む)の記録を取得。データが無ければnull */
    public function findByDateRange(string $from,string $to):?array
    {
        try{
            $stmt = $this->dbh->prepare(
                'SELECT * FROM meals
                 WHERE user_id = :uid
                 AND meal_date BETWEEN :from AND :to
                 AND is_deleted IS NULL
                 ORDER BY meal_date DESC, id DESC');
            $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
            //日付は文字列としてバインドする(PARAM_INTだと"2026-12-14"→2026になる)
            $stmt->bindValue(':from',$from,\PDO::PARAM_STR);
            $stmt->bindValue(':to',$to,\PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: null;
        }catch(PDOException $e){
            error_log($e->getMessage());
            return null;
        }
    }

    /** 編集。$data['image']がnullなら画像は変更しない */
    public function edit(array $data,int $id):void
    {
        //登録日・画像は指定があるときだけ更新
        $sql = 'UPDATE meals SET meal_name = :meal_name, comment = :comment, cook_time = :cook_time, food_cost = :food_cost';
        if ($data['image'] !== null) $sql .= ', image_path = :image';
        if (!empty($data['meal_date'])) $sql .= ', meal_date = :meal_date';
        $sql .= ' WHERE id = :id AND user_id = :uid';

        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':meal_name', $data['name'], \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':comment',   $data['comment'],   \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':cook_time', $data['cook_time'], \PDO::PARAM_INT);
        $this->bindNullable($stmt, ':food_cost', $data['food_cost'], \PDO::PARAM_INT);
        if ($data['image'] !== null) $stmt->bindValue(':image', $data['image'], \PDO::PARAM_STR);
        if (!empty($data['meal_date'])) $stmt->bindValue(':meal_date', $data['meal_date'], \PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
    }

    /** 食事の画像を指定の並びで置き換える */
    public function replaceImages(int $mealId, array $paths): void
    {
        if (!$this->ownsMeal($mealId)) return;
        $this->dbh->beginTransaction();
        try {
            $del = $this->dbh->prepare('DELETE FROM meal_images WHERE meal_id = :id');
            $del->bindValue(':id', $mealId, \PDO::PARAM_INT);
            $del->execute();
            $this->addImages($mealId, $paths);
            $this->dbh->commit();
        } catch (\Throwable $e) {
            $this->dbh->rollBack();
            throw $e;
        }
    }

    /** 指定月(YYYY-MM)の目標食費。未登録ならnull */
    public function getBudget(string $ym): ?int
    {
        $stmt = $this->dbh->prepare('SELECT amount FROM monthly_budgets WHERE user_id = :uid AND ym = :ym');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':ym', $ym, \PDO::PARAM_STR);
        $stmt->execute();
        $amount = $stmt->fetchColumn();
        return $amount === false ? null : (int)$amount;
    }

    /** 目標食費の登録・更新 */
    public function saveBudget(string $ym, int $amount): void
    {
        $stmt = $this->dbh->prepare(
            'INSERT INTO monthly_budgets (user_id, ym, amount) VALUES (:uid, :ym, :amount)
             ON CONFLICT (user_id, ym) DO UPDATE SET amount = EXCLUDED.amount');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':ym', $ym, \PDO::PARAM_STR);
        $stmt->bindValue(':amount', $amount, \PDO::PARAM_INT);
        $stmt->execute();
    }

    /** 全タグ(名前順) */
    public function getAllTags(): array
    {
        $stmt = $this->dbh->prepare('SELECT id, name FROM tags WHERE user_id = :uid ORDER BY id');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 食事に付いているタグ名の一覧 */
    public function getTagsByMealId(int $mealId): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT t.name FROM tags t JOIN meal_tags mt ON mt.tag_id = t.id
             WHERE mt.meal_id = :id AND t.user_id = :uid ORDER BY t.id');
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** タグ名の配列で食事のタグを付け替える(未登録のタグは新規作成) */
    public function syncTags(int $mealId, array $tagNames): void
    {
        if (!$this->ownsMeal($mealId)) return;
        $del = $this->dbh->prepare('DELETE FROM meal_tags WHERE meal_id = :id');
        $del->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $del->execute();

        $insTag  = $this->dbh->prepare('INSERT INTO tags (user_id, name) VALUES (:uid, :name) ON CONFLICT (user_id, name) DO NOTHING');
        $findTag = $this->dbh->prepare('SELECT id FROM tags WHERE user_id = :uid AND name = :name');
        $link    = $this->dbh->prepare('INSERT INTO meal_tags (meal_id, tag_id) VALUES (:meal, :tag) ON CONFLICT DO NOTHING');
        foreach ($tagNames as $name) {
            $insTag->execute([':uid' => $this->userId, ':name' => $name]);
            $findTag->execute([':uid' => $this->userId, ':name' => $name]);
            $tagId = (int)$findTag->fetchColumn();
            $link->bindValue(':meal', $mealId, \PDO::PARAM_INT);
            $link->bindValue(':tag', $tagId, \PDO::PARAM_INT);
            $link->execute();
        }
    }

    /** 食事の画像一覧(表示順) */
    public function getImagesByMealId(int $mealId): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT i.image_path FROM meal_images i JOIN meals m ON m.id = i.meal_id
             WHERE i.meal_id = :id AND m.user_id = :uid ORDER BY i.sort_order, i.id');
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** 食事に画像を追加(順番通り) */
    public function addImages(int $mealId, array $paths): void
    {
        if (!$this->ownsMeal($mealId)) return;
        $stmt = $this->dbh->prepare('INSERT INTO meal_images (meal_id, image_path, sort_order) VALUES (:id, :path, :sort)');
        foreach (array_values($paths) as $i => $path) {
            $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
            $stmt->bindValue(':path', $path, \PDO::PARAM_STR);
            $stmt->bindValue(':sort', $i, \PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    /** 1枚目(サムネイル)の画像を差し替え。無ければ追加 */
    public function replaceCoverImage(int $mealId, string $path): void
    {
        if (!$this->ownsMeal($mealId)) return;
        $stmt = $this->dbh->prepare('UPDATE meal_images SET image_path = :path WHERE meal_id = :id AND sort_order = 0');
        $stmt->bindValue(':path', $path, \PDO::PARAM_STR);
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() === 0) {
            $this->addImages($mealId, [$path]);
        }
    }

    /**
     * 同じ月の前後データ(月一覧と同じ 日付降順→ID降順 の並び)
     * prev=一覧で1つ前(新しい側) / next=1つ後(古い側)。論理削除の状態が同じものだけ対象
     */
    public function getMonthNeighbors(array $meal): array
    {
        $deletedCond = $meal['is_deleted'] === null ? 'is_deleted IS NULL' : 'is_deleted IS NOT NULL';
        $base = "SELECT id, meal_name FROM meals
                 WHERE user_id = :uid AND {$deletedCond}
                   AND meal_date BETWEEN date_trunc('month', CAST(:d1 AS date))::date
                                     AND (date_trunc('month', CAST(:d2 AS date)) + interval '1 month - 1 day')::date";
        $newer = $base . ' AND (meal_date > CAST(:d3 AS date) OR (meal_date = CAST(:d4 AS date) AND id > :id)) ORDER BY meal_date ASC, id ASC LIMIT 1';
        $older = $base . ' AND (meal_date < CAST(:d3 AS date) OR (meal_date = CAST(:d4 AS date) AND id < :id)) ORDER BY meal_date DESC, id DESC LIMIT 1';

        $result = [];
        foreach (['prev' => $newer, 'next' => $older] as $key => $sql) {
            $stmt = $this->dbh->prepare($sql);
            foreach ([':d1', ':d2', ':d3', ':d4'] as $p) {
                $stmt->bindValue($p, $meal['meal_date'], \PDO::PARAM_STR);
            }
            $stmt->bindValue(':id', (int)$meal['id'], \PDO::PARAM_INT);
            $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
            $stmt->execute();
            $result[$key] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        }
        return $result;
    }

    /** タグごとの件数(論理削除済みは除く)。件数0のタグも含む */
    public function getTagCounts(): array
    {
        $sql = 'SELECT t.id, t.name, COUNT(m.id) AS cnt
                FROM tags t
                LEFT JOIN meal_tags mt ON mt.tag_id = t.id
                LEFT JOIN meals m ON m.id = mt.meal_id AND m.is_deleted IS NULL
                WHERE t.user_id = :uid
                GROUP BY t.id, t.name
                ORDER BY cnt DESC, t.id';
        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 指定タグが付いた食事(論理削除済みは除く) */
    public function findByTag(string $tagName): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT m.* FROM meals m
             JOIN meal_tags mt ON mt.meal_id = m.id
             JOIN tags t ON t.id = mt.tag_id
             WHERE m.user_id = :uid AND t.user_id = :uid2 AND t.name = :name AND m.is_deleted IS NULL
             ORDER BY m.meal_date DESC, m.id DESC');
        $stmt->bindValue(':uid', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':uid2', $this->userId, \PDO::PARAM_INT);
        $stmt->bindValue(':name', $tagName, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
