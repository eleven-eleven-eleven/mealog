# このアプリは何のためのアプリか

・名前：mealog(ミーログ)

・名前の由来

1.食事を記録するアプリなのでmeat+logでmealog

2.このアプリを火種に食事に関する会話を盛り上げて欲しいのでmeal+logue(logueは「話」を意味する接尾辞)

・アプリ概要・目的：
1.食事や自炊を記録してアイスブレイクや雑談時に話を盛り上げるために活用するためのコミニケーションアプリ

<!--
別タブプレビュー
・Ctrl+Shift+V
リアルタイムプレビュー
・Ctrl+K →　V
 -->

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

## 実装予定

- 普段の軽い雑談でも使用しやすくするためスマホでのアプリ化
