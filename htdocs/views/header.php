<?php
require_once __DIR__ . '/../bootstrap.php';
$current = basename($_SERVER['SCRIPT_NAME']); // 今のファイル名（例：index.php）
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>mealog|食事管理アプリ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css">
  <script>
    // サイドバーの表示/非表示を記憶(描画前に適用してチラつき防止)
    try { if (localStorage.getItem('sidebarHidden') === '1') document.documentElement.classList.add('sidebar-hidden'); } catch (e) {}
    // 配色テーマ(描画前に適用)
    try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'sky'; } catch (e) {}
    // 画像・動画が読み込めない(Renderの再起動でアップロード画像が消えた等)ときは「No Image」表示に差し替える
    function mediaFallback(el) {
      const box = document.createElement('div');
      const isDetail = el.classList.contains('meal-detail__image');
      box.className = isDetail ? 'meal-detail__noimage' : 'meal-card__noimage';
      box.textContent = isDetail ? '画像を読み込めませんでした' : 'No Image';
      el.replaceWith(box);
    }
  </script>
</head>
<body>
<!-- 非表示中だけ左上に出す表示ボタン -->
<button type="button" class="sidebar-toggle sidebar-toggle--float js-sidebar-toggle" aria-label="メニューを表示" title="メニューを表示">☰</button>
<div class="d-flex min-vh-100">
  <header class="sidebar p-4">
    <h1 class="logo mb-4 ps-4">mealog</h1>
    <nav>
      <ul class="nav nav-pills flex-column gap-2">
        <li class="nav-item"><a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="/index.php">🏠 一覧</a></li>
        <li class="nav-item"><a class="nav-link <?= $current === 'create.php' ? 'active' : '' ?>" href="/create.php">📝 登録</a></li>
        <li class="nav-item"><a class="nav-link <?= $current === 'tags.php' ? 'active' : '' ?>" href="/tags.php">🏷️ タグ</a></li>
        <li class="nav-item"><a class="nav-link <?= $current === 'deleted.php' ? 'active' : '' ?>" href="/deleted.php">🗑️ 消去済み</a></li>
      </ul>
    </nav>

    <!-- 配色テーマ切替 -->
    <div class="theme-picker">
      <div class="theme-picker__label">🎨 テーマカラー</div>
      <div class="theme-picker__list">
        <?php foreach ([
          'sky'    => ['水色',     '#0E3E8F', '#B3DBEA'],
          'red'    => ['赤',       '#9B1C1C', '#F4CACA'],
          'orange' => ['オレンジ', '#A8460A', '#FAD8B4'],
          'green'  => ['緑',       '#1E6B34', '#C4E3C6'],
          'purple' => ['紫',       '#4B2A8C', '#D9CCF0'],
        ] as $key => [$label, $accent, $bg]): ?>
          <button type="button" class="theme-dot" data-theme-key="<?= $key ?>" title="<?= $label ?>" aria-label="テーマ：<?= $label ?>"
                  style="--dot-accent:<?= $accent ?>;--dot-bg:<?= $bg ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ログイン中のユーザーとログアウト -->
    <?php if ($u = $auth->user()): ?>
      <div class="sidebar-user">
        <div class="sidebar-user__email" title="<?= html($u['email']) ?>">👤 <?= html($u['email']) ?></div>
        <?php if ($u['email'] === DemoAccount::EMAIL): ?>
          <div class="small text-muted mb-2">デモ用アカウントです。データはデモログインのたびに初期化されます</div>
        <?php endif; ?>
        <form action="/logout.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= html(Auth::csrfToken()) ?>">
          <button type="submit" class="btn btn-outline-secondary btn-sm w-100">ログアウト</button>
        </form>
      </div>
    <?php endif; ?>

    <!-- メニューを隠すボタン(テーマカラーの下) -->
    <button type="button" class="sidebar-toggle sidebar-toggle--inside js-sidebar-toggle" aria-label="メニューを隠す" title="メニューを隠す">☰</button>
  </header>

  <script>
    // テーマ切替：クリックで即反映し、ブラウザに記憶
    (() => {
      const dots = document.querySelectorAll('.theme-dot');
      const mark = () => dots.forEach(d => d.classList.toggle('is-active', d.dataset.themeKey === document.documentElement.dataset.theme));
      dots.forEach(d => d.addEventListener('click', () => {
        document.documentElement.dataset.theme = d.dataset.themeKey;
        try { localStorage.setItem('theme', d.dataset.themeKey); } catch (e) {}
        mark();
      }));
      mark();
    })();
    document.querySelectorAll('.js-sidebar-toggle').forEach(b => b.addEventListener('click', () => {
      const hidden = document.documentElement.classList.toggle('sidebar-hidden');
      try { localStorage.setItem('sidebarHidden', hidden ? '1' : '0'); } catch (e) {}
    }));
  </script>

  <main class="flex-grow-1 p-4">