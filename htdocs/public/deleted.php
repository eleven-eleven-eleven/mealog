<?php
require_once __DIR__ . '/../bootstrap.php';

//?ym=YYYY-MM があればその月の削除済み一覧、無ければ月の選択
$ym = $_GET['ym'] ?? '';
$first = $ym !== '' ? DateTimeImmutable::createFromFormat('!Y-m', $ym) : null;
if ($ym !== '' && ($first === false || $first->format('Y-m') !== $ym)) {
    header('Location: deleted.php');
    exit;
}
$self = $first ? 'deleted.php?ym=' . $ym : 'deleted.php';

$ctrl->handleRequest($_POST, $_FILES);
prg($self);

if ($first) {
    $meals = $repo->findDeletedByDateRange($first->format('Y-m-01'), $first->format('Y-m-t'));
} else {
    $months = $repo->getMonthlySummary(true);
}

require_once __DIR__ . '/../views/header.php';
?>

<?php if ($first): ?>
  <div class="d-flex justify-content-between align-items-center mb-4">
    <a href="deleted.php" class="btn btn-outline-secondary btn-sm">← 月の選択に戻る</a>
    <h2 class="h5 m-0">🗑️ <?= html($first->format('Y年n月')) ?>の削除済みデータ <small class="text-muted fs-6">(<?= count($meals) ?>件)</small></h2>
    <span></span>
  </div>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <?php $formAction = $self; $deletedMode = true; require __DIR__ . '/../views/meal_grid.php'; ?>
    </div>
  </section>
<?php else: ?>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <h2 class="h6 mb-3">🗑️ 削除済みデータ：月を選択</h2>
      <?php if (empty($months)): ?>
        <p class="text-muted">削除済みデータはありません</p>
      <?php else: ?>
        <div class="is-deleted-area">
          <?php $monthLink = 'deleted.php?ym='; require __DIR__ . '/../views/month_grid.php'; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
<?php require_once __DIR__ . '/../views/footer.php'; ?>
