<?php
namespace App\Repository;

use PDOException;

Class MealRepository implements MealRepositoryInterface
//DB操作クラス(SQL担当)

{
    private \PDO $dbh;
    public  function __construct(\PDO $dbh)
    {
        $this->dbh = $dbh;
    }

    /**一覧取得（論理削除されていないもの） */
    public  function getActive():array
    {
        $stmt = $this->dbh->query('SELECT * FROM meals WHERE is_deleted IS NULL ORDER BY meal_date DESC, id DESC');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public  function getSearched(string $keyword):array
    //クエリ内では変数の直接の埋め込みは不可
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE meal_name LIKE :keyword AND is_deleted IS NULL ORDER BY meal_date DESC, id DESC');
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
        $sql = "SELECT DATE_FORMAT(m.meal_date, '%Y-%m') AS ym,
                       COUNT(*) AS cnt,
                       COALESCE(SUM(m.food_cost), 0) AS total_cost,
                       (SELECT i.image_path FROM meals i
                         WHERE i.is_deleted {$cond} AND i.image_path IS NOT NULL AND i.image_path <> ''
                           AND DATE_FORMAT(i.meal_date, '%Y-%m') = ym
                         ORDER BY i.meal_date DESC, i.id DESC LIMIT 1) AS image_path
                FROM meals m
                WHERE m.is_deleted {$cond}
                GROUP BY ym
                ORDER BY ym DESC";
        return $this->dbh->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 指定期間の論理削除済みデータ */
    public function findDeletedByDateRange(string $from, string $to): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT * FROM meals WHERE meal_date BETWEEN :from AND :to AND is_deleted IS NOT NULL
             ORDER BY meal_date DESC, id DESC');
        $stmt->bindValue(':from', $from, \PDO::PARAM_STR);
        $stmt->bindValue(':to', $to, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**論理消去済み一覧 */
    public  function    getDeleted():array
    {
        $stmt = $this->dbh->query('SELECT * FROM meals WHERE is_deleted IS NOT NULL ORDER BY is_deleted DESC');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**新規登録。登録したIDを返す */
    public function create(array $data):int
    {
        //登録日の指定がなければ今日
        $sql = 'INSERT INTO meals(meal_name,meal_date,image_path,comment,cook_time,food_cost)
                VALUES(:name,COALESCE(:meal_date, CURDATE()),:image,:comment,:cook_time,:food_cost)';
        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':name', $data['name'], \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':meal_date', $data['meal_date'] ?? null, \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':image',     $data['image'],     \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':comment',   $data['comment'],   \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':cook_time', $data['cook_time'], \PDO::PARAM_INT);
        $this->bindNullable($stmt, ':food_cost', $data['food_cost'], \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->dbh->lastInsertId();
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
        $stmt = $this->dbh->prepare('UPDATE meals SET is_deleted = NOW() WHERE id = :id');
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    /**物理削除 */
    public  function hardDelete(int $id): void
    {
        $stmt = $this->dbh->prepare('DELETE FROM meals WHERE id = :id');
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    /**復元 */
    public function restore(int $id):void
    {
        $stmt = $this->dbh->prepare('UPDATE meals SET is_deleted = NULL WHERE id =:id');
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updateSortOrder(int $id,int $sortOrder):void
    {
        $stmt = $this->dbh->prepare('UPDATE meals SET sort_order = :sort WHERE id = :id');
        $stmt->bindValue(':sort',$sortOrder,\PDO::PARAM_INT);
        $stmt->bindValue(':id',$id,\PDO::PARAM_INT);
        $stmt->execute();
    }

    public function findById(int $id):?array
    {
        $stmt = $this->dbh->prepare('SELECT * FROM meals WHERE id = :id');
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
                 WHERE meal_date BETWEEN :from AND :to
                 AND is_deleted IS NULL
                 ORDER BY meal_date DESC, id DESC');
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
        $sql .= ' WHERE id = :id';

        $stmt = $this->dbh->prepare($sql);
        $stmt->bindValue(':meal_name', $data['name'], \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':comment',   $data['comment'],   \PDO::PARAM_STR);
        $this->bindNullable($stmt, ':cook_time', $data['cook_time'], \PDO::PARAM_INT);
        $this->bindNullable($stmt, ':food_cost', $data['food_cost'], \PDO::PARAM_INT);
        if ($data['image'] !== null) $stmt->bindValue(':image', $data['image'], \PDO::PARAM_STR);
        if (!empty($data['meal_date'])) $stmt->bindValue(':meal_date', $data['meal_date'], \PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }

    /** 食事の画像を指定の並びで置き換える */
    public function replaceImages(int $mealId, array $paths): void
    {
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
        $stmt = $this->dbh->prepare('SELECT amount FROM monthly_budgets WHERE ym = :ym');
        $stmt->bindValue(':ym', $ym, \PDO::PARAM_STR);
        $stmt->execute();
        $amount = $stmt->fetchColumn();
        return $amount === false ? null : (int)$amount;
    }

    /** 目標食費の登録・更新 */
    public function saveBudget(string $ym, int $amount): void
    {
        $stmt = $this->dbh->prepare(
            'INSERT INTO monthly_budgets (ym, amount) VALUES (:ym, :amount)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)');
        $stmt->bindValue(':ym', $ym, \PDO::PARAM_STR);
        $stmt->bindValue(':amount', $amount, \PDO::PARAM_INT);
        $stmt->execute();
    }

    /** 全タグ(名前順) */
    public function getAllTags(): array
    {
        return $this->dbh->query('SELECT id, name FROM tags ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 食事に付いているタグ名の一覧 */
    public function getTagsByMealId(int $mealId): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT t.name FROM tags t JOIN meal_tags mt ON mt.tag_id = t.id
             WHERE mt.meal_id = :id ORDER BY t.id');
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** タグ名の配列で食事のタグを付け替える(未登録のタグは新規作成) */
    public function syncTags(int $mealId, array $tagNames): void
    {
        $del = $this->dbh->prepare('DELETE FROM meal_tags WHERE meal_id = :id');
        $del->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $del->execute();

        $insTag  = $this->dbh->prepare('INSERT IGNORE INTO tags (name) VALUES (:name)');
        $findTag = $this->dbh->prepare('SELECT id FROM tags WHERE name = :name');
        $link    = $this->dbh->prepare('INSERT IGNORE INTO meal_tags (meal_id, tag_id) VALUES (:meal, :tag)');
        foreach ($tagNames as $name) {
            $insTag->execute([':name' => $name]);
            $findTag->execute([':name' => $name]);
            $tagId = (int)$findTag->fetchColumn();
            $link->bindValue(':meal', $mealId, \PDO::PARAM_INT);
            $link->bindValue(':tag', $tagId, \PDO::PARAM_INT);
            $link->execute();
        }
    }

    /** 食事の画像一覧(表示順) */
    public function getImagesByMealId(int $mealId): array
    {
        $stmt = $this->dbh->prepare('SELECT image_path FROM meal_images WHERE meal_id = :id ORDER BY sort_order, id');
        $stmt->bindValue(':id', $mealId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** 食事に画像を追加(順番通り) */
    public function addImages(int $mealId, array $paths): void
    {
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
                 WHERE {$deletedCond}
                   AND meal_date BETWEEN DATE_FORMAT(:d1, '%Y-%m-01') AND LAST_DAY(:d2)";
        $newer = $base . ' AND (meal_date > :d3 OR (meal_date = :d4 AND id > :id)) ORDER BY meal_date ASC, id ASC LIMIT 1';
        $older = $base . ' AND (meal_date < :d3 OR (meal_date = :d4 AND id < :id)) ORDER BY meal_date DESC, id DESC LIMIT 1';

        $result = [];
        foreach (['prev' => $newer, 'next' => $older] as $key => $sql) {
            $stmt = $this->dbh->prepare($sql);
            foreach ([':d1', ':d2', ':d3', ':d4'] as $p) {
                $stmt->bindValue($p, $meal['meal_date'], \PDO::PARAM_STR);
            }
            $stmt->bindValue(':id', (int)$meal['id'], \PDO::PARAM_INT);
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
                GROUP BY t.id, t.name
                ORDER BY cnt DESC, t.id';
        return $this->dbh->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** 指定タグが付いた食事(論理削除済みは除く) */
    public function findByTag(string $tagName): array
    {
        $stmt = $this->dbh->prepare(
            'SELECT m.* FROM meals m
             JOIN meal_tags mt ON mt.meal_id = m.id
             JOIN tags t ON t.id = mt.tag_id
             WHERE t.name = :name AND m.is_deleted IS NULL
             ORDER BY m.meal_date DESC, m.id DESC');
        $stmt->bindValue(':name', $tagName, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
