<?php
error_reporting(-1);
require_once __DIR__ . '/../bootstrap.php';
$meals =[];

$ctrl->handleRequest($_POST, $_FILES);
prg('index.php');

//検索あればgetSearchedへ。無ければgetActiveへ
$keyword = trim($_GET['search']??'');
if($keyword !== ''){
  $meals = $repo->getSearched($keyword);
}
//月ごとの件数・合計食費・代表画像
$months = $repo->getMonthlySummary();

require_once __DIR__ . '/../views/header.php';
?>

<!-- 検索画面+今日の日付 -->
<div class="search-bar">
  <form class="search-box" action="" method="get" role="search">
    <span class="search-box__icon" aria-hidden="true">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    </span>
    <input type="search" name="search" class="search-box__input" value="<?= html($keyword) ?>"
           placeholder="食べたものを検索…（例：パスタ）" autocomplete="off" aria-label="食事名で検索">
    <?php if ($keyword !== ''): ?>
      <a href="index.php" class="search-box__clear" title="クリア" aria-label="検索をクリア">×</a>
    <?php endif; ?>
    <button type="submit" class="search-box__btn">検索</button>
  </form>

  <span class="today-badge">📅 <?= date('Y.m.d') ?></span>
</div>

<?php if ($keyword !== ''): ?>
<!-- 検索結果 -->
<section class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h2 class="h6 mb-3">🔍 「<?= html($keyword) ?>」の検索結果 <a href="index.php" class="small ms-2">クリア</a></h2>
    <?php $formAction = 'index.php?search=' . urlencode($keyword); require __DIR__ . '/../views/meal_grid.php'; ?>
  </div>
</section>
<?php else: ?>
<!-- 月の選択 -->
<section class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h2 class="h6 mb-3">🗓️ 月を選択</h2>
    <?php if (empty($months)): ?>
      <p class="text-muted">データはありません</p>
    <?php else: ?>
      <?php $monthLink = 'month.php?ym='; require __DIR__ . '/../views/month_grid.php'; ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>


        <?php if (isset($_GET['created']) || isset($_GET['registered'])): ?>
  <!-- 登録完了のお祝い演出 -->
  <div class="celebrate-toast" id="celebrateToast"><?= isset($_GET['registered']) ? '🎉 アカウントを作成しました！ようこそmealogへ' : '🎉 記録しました！ナイス自炊！' ?></div>
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
  <script>
    (() => {
      // 画面左右の下からクラッカーを鳴らす
      const fire = (x, angle) => confetti({ particleCount: 90, spread: 60, startVelocity: 60, angle, origin: { x, y: 0.9 } });
      fire(0.05, 60); fire(0.95, 120);
      setTimeout(() => { fire(0.1, 65); fire(0.9, 115); }, 350);
      setTimeout(() => confetti({ particleCount: 150, spread: 120, origin: { y: 0.4 } }), 700);
      setTimeout(() => document.getElementById('celebrateToast').classList.add('is-hide'), 3000);
      // 再読み込みで再度鳴らないようURLから?created=1 / ?registered=1を消す
      history.replaceState(null, '', 'index.php');
    })();
  </script>
<?php endif; ?>
<?php require_once __DIR__ . '/../views/footer.php'; ?>