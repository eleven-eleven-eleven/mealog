<?php

use App\Repository\MealRepository;
use App\Repository\UserRepository;
use App\Src\Logger;

class DemoAccount
//ポートフォリオを見に来た人がアカウント登録なしで試せるデモアカウント
//デモログインのたびにサンプルデータを入れ直す(前の人の編集・削除をリセットする)
{
    public const EMAIL = 'demo@mealog.example';

    //サンプル画像はイメージに含まれる img/cooking を使う(uploads はRenderの再起動で消えるため)
    //[何日前, 料理名, 画像, コメント, 調理時間(分), 食費(円), タグ, 論理削除済みか]
    private const MEALS = [
        [0,  'トマトパスタ', ['tomata_pasta.jpg', 'tomato_pasta2.jpg'], '缶トマトとにんにくだけでも十分おいしい。安くて早いので給料日前の定番。', 20, 350, ['自炊', '食費を抑えたい'], false],
        [2,  'ベリースムージー', ['smoothie.jpg'], '朝ごはん代わりに。バナナと冷凍ベリーで甘さ控えめ。', 5, 250, ['自炊', 'ダイエット'], false],
        [5,  'カツオのたたき', ['bonito.jpg', 'bonito2.jpg'], 'スーパーで半額だった柵をたたきに。薬味たっぷりが好み。', 15, 600, ['自炊', '食費を抑えたい'], false],
        [9,  '鶏むね肉のマリネ', ['chiken_marinade.jpg'], '前の日に漬けておけば焼くだけ。高たんぱく・低脂質。', 25, 450, ['自炊', 'ダイエット'], false],
        [14, 'フレンチトースト', ['frenchtoste.jpg', 'frenchtoste2.jpg'], '一晩漬けると中までふわふわ。休日の朝の楽しみ。', 30, 300, ['自炊'], false],
        [20, '彩り前菜サラダ', ['appetizer_salada.jpg', 'appetizer_salada2.jpg'], '友人を招いた日の前菜。彩り重視で盛り付けた。', 20, 800, ['自炊', 'おもてなし'], false],
        [31, '3種のパスタ食べ比べ', ['three_pasta.jpg', 'three_pasta2.jpg'], '同じ麺でソース違いを3種類。話のネタにちょうどいい。', 40, 1200, ['自炊', 'おもてなし'], false],
        [36, '窯焼きピザ', ['pizza.jpg'], '近所の窯焼きピザのお店。生地がもちもち。', null, 1800, ['外食', '流行のもの'], false],
        [42, '冷やし麺', ['coolnoodle.jpg'], '暑い日の昼に。具をのせるだけで5分。', 10, 400, ['自炊', '食費を抑えたい'], false],
        [50, 'あんこう鍋', ['monkfish_pot.jpg', 'monkfish_pot2.jpg'], '冬の贅沢。あん肝を溶かすと濃厚になる。', 45, 2500, ['自炊', 'おもてなし'], false],
        [56, 'フレンチのコース', ['normalfrench.jpg', 'normalfrench2.jpg'], '記念日のディナー。季節の食材を使ったコース。', null, 8000, ['外食'], false],
        [60, 'ミートソースパスタ', ['pasta.jpg'], '作りすぎて冷凍した分。削除済みページの表示例。', 30, 500, ['自炊'], true],
    ];
    private const BUDGET = 30000; //今月・先月の目標食費

    public function __construct(private \PDO $dbh, private UserRepository $users) {}

    /** デモユーザーを用意してサンプルデータを入れ直し、ユーザーIDを返す */
    public function reset(): int
    {
        $this->dbh->beginTransaction();
        try {
            //同時にデモログインされても1人ずつ処理する(トランザクション終了で自動解除)
            $this->dbh->exec('SELECT pg_advisory_xact_lock(20261222)');

            $user = $this->users->findByEmail(self::EMAIL);
            //パスワードは誰も知らないランダム値にして、通常のログイン画面からは入れないようにする
            $id = $user !== null
                ? (int)$user['id']
                : $this->users->create(self::EMAIL, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT));

            //前の人が作ったデータを消す(画像・タグの紐付けは外部キーのON DELETE CASCADEで消える)
            foreach (['meals', 'tags', 'monthly_budgets'] as $table) {
                $stmt = $this->dbh->prepare("DELETE FROM {$table} WHERE user_id = :uid");
                $stmt->bindValue(':uid', $id, \PDO::PARAM_INT);
                $stmt->execute();
            }
            $this->seed(new MealRepository($this->dbh, $id));
            $this->dbh->commit();
        } catch (\Throwable $e) {
            $this->dbh->rollBack();
            throw $e;
        }
        Logger::write('DEMO', "デモデータを初期化 id={$id}");
        return $id;
    }

    private function seed(MealRepository $repo): void
    {
        $today = new DateTimeImmutable('today');
        //古い順に登録して、IDの並びも日付順にする
        foreach (array_reverse(self::MEALS) as [$daysAgo, $name, $images, $comment, $cookTime, $cost, $tags, $deleted]) {
            $paths = array_map(fn($f) => 'img/cooking/' . $f, $images);
            $id = $repo->create([
                'name'      => $name,
                'meal_date' => $today->modify("-{$daysAgo} days")->format('Y-m-d'),
                'image'     => $paths[0],
                'comment'   => $comment,
                'cook_time' => $cookTime,
                'food_cost' => $cost,
            ]);
            $repo->addImages($id, $paths);
            $repo->syncTags($id, $tags);
            if ($deleted) $repo->softDelete($id);
        }
        $repo->saveBudget($today->format('Y-m'), self::BUDGET);
        $repo->saveBudget($today->modify('first day of last month')->format('Y-m'), self::BUDGET);
    }
}
