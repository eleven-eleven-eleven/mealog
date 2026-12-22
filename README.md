# mealog(ミーログ)

🔗 **公開URL：https://mealog-q47l.onrender.com**

- ログイン画面の「**デモアカウントで試す**」から、登録なしでサンプルデータ入りの画面を見られます(デモのデータはデモログインのたびに初期化)
- メールアドレスとパスワードでアカウントを作成して使うこともできます
- 無料プランで公開しているため、しばらくアクセスが無いとスリープします。最初の表示に50秒ほどかかることがあります
- デプロイ・再起動のたびにアップロード画像は消えます(ポートフォリオ用のため外部ストレージは未使用)。消えた画像は「No Image」と表示されます

# このアプリは何のためのアプリか

・名前：mealog(ミーログ)

・名前の由来

1.食事を記録するアプリなのでmeal+logでmealog

2.このアプリを火種に食事に関する会話を盛り上げて欲しいのでmeal+logue(logueは「話」を意味する接尾辞)

・アプリ概要・目的：
1.食事や自炊を記録してアイスブレイクや雑談時に話を盛り上げるために活用するためのコミュニケーションアプリ

# 誰向けのアプリか

・ペルソナ：自分
- 飲み会や1on1などで話していい話題が分からない
- 自炊も外食も好き
- 料理力を向上させたい
- 可能な範囲で月にかかる食費も意識したい

# UI

- TOP(一覧)ページ
![alt text](README_picture/mealog_top.png)

- データ登録ページ
![alt text](README_picture/mealog_create.png)

- 1か月内ごとのデータ表示ページ
![alt text](README_picture/mealog_foramonth.png)

- データごとの詳細ページ
![alt text](README_picture/mealog_detail1.png)
![alt text](README_picture/mealog_detail2.png)
![alt text](README_picture/mealog_detail3.png)

- 削除済みデータの表示ページ(復元・物理削除機能あり)
![alt text](README_picture/mealog_delete.png)

- タグごとのデータ表示ページ
![alt text](README_picture/mealog_tag.png)

## 工夫したポイント

1.自分が直観的に良いなと思ったWebサイトからカラーコードやフォントを参考にしてUI作成

参考：https://umao.co.jp/

2.画像があった方が相手も話を広げやすいと思うので、データ登録時に画像はNULL不可にした

3.[ダイエット] [食費を抑えたい] [流行のものを知りたい]など相手によって盛り上がる話題ネタは変わるため、それらでデータを振り分けるタグ機能を実装

### 実装機能

- 食事情報の登録・編集・削除機能(論理削除・物理削除)
- タグの追加・付与機能
- 名前・月ごとのデータ・タグごとのデータでの絞り込み機能
- メールアドレス・パスワードでのアカウント作成・ログイン・ログアウト機能(未ログイン時はログイン画面へ遷移。食事・タグ・目標食費はアカウントごとに表示)
- 登録なしで試せるデモアカウント機能(ログインのたびにサンプルデータへリセット)
- セキュリティ対策：CSRFトークン、パスワードのハッシュ化、ログイン試行回数の制限、セッション固定攻撃対策、アップロードファイルの形式チェック、セキュリティヘッダー

## 実装予定

- 普段の軽い雑談でも使用しやすくするためスマホでのアプリ化

## 環境構築(ローカル)

- PHP 8.3 + Apache / PostgreSQL 16(Docker)
- 接続情報(`.env`)はGitに含めていないため、各環境で用意する

```bash
cp docker/.env.example docker/.env   # docker compose用(DBのユーザー名・パスワードなど)
cp htdocs/.env.example htdocs/.env   # アプリからDBへの接続情報(docker/.envと同じ値にする)
# それぞれ値を記入してから
cd docker && docker compose up -d --build
```

- アプリ：http://127.0.0.1:8001/
- DB管理画面(Adminer)：http://127.0.0.1:8888/ (システム：PostgreSQL / サーバ：postgres)
- テーブルはDBコンテナの初回起動時に `docker/docker/db/pgsql/schema.sql` で自動作成される

## Render へのデプロイ

1. Render で **PostgreSQL** を作成し、`Internal Database URL` を控える
2. テーブルを作成(手元から `External Database URL` で接続)
   ```bash
   psql "<External Database URL>" -f docker/docker/db/pgsql/schema.sql
   # 手元にpsqlが無い場合はローカルのDBコンテナのpsqlを使う
   docker exec -i training-postgres psql "<External Database URL>" < docker/docker/db/pgsql/schema.sql
   ```
   - `schema.sql` は何度実行しても既存のテーブル・データは消えない(`IF NOT EXISTS`)。テーブルを追加したときは再実行する
3. **Web Service** を作成(Language: Docker / リポジトリ直下の `Dockerfile` を使用 / RegionはDBと同じにする)
4. Web Service の Environment に以下を設定

   | Key | Value |
   |---|---|
   | `DATABASE_URL` | 1.の Internal Database URL |
   | `LOG_STDERR` | `1`(ログをRenderのLogs画面に出す) |

5. Health Check Path を `/login.php` にする(`/` は未ログインだとログイン画面へリダイレクトするため)

> 注意
> - Renderのファイルはデプロイ・再起動・スリープ復帰で消えるため、アップロード画像(`public/uploads`)を残すには Persistent Disk を `/var/www/html/public/uploads` に付けるか、外部ストレージへの保存が必要
> - 無料のPostgreSQLは作成から30日で期限切れになり、14日の猶予後にデータごと削除される。期限が来たら新しく作成し、`schema.sql` を流して `DATABASE_URL` を差し替える
