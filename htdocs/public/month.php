<?php
require_once __DIR__ . '/../bootstrap.php';

//?ym=YYYY-MM 以外は一覧へ戻す
$ym = $_GET['ym'] ?? '';
$first = DateTimeImmutable::createFromFormat('!Y-m', $ym);
if ($first === false || $first->format('Y-m') !== $ym) {
    header('Location: index.php');
    exit;
}
$self = 'month.php?ym=' . $ym;

$ctrl->handleRequest($_POST, $_FILES);
prg($self);

$meals = $repo->findByDateRange($first->format('Y-m-01'), $first->format('Y-m-t')) ?? [];
$prev = $first->modify('-1 month')->format('Y-m');
$next = $first->modify('+1 month')->format('Y-m');

require_once __DIR__ . '/../views/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <a href="month.php?ym=<?= html($prev) ?>" class="btn btn-outline-secondary btn-sm">← 前月</a>
  <h2 class="h5 m-0"><?= html($first->format('Y年n月')) ?>の食事 <small class="text-muted fs-6">(<?= count($meals) ?>件)</small></h2>
  <a href="month.php?ym=<?= html($next) ?>" class="btn btn-outline-secondary btn-sm">翌月 →</a>
</div>

<section class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <?php $formAction = $self; require __DIR__ . '/../views/meal_grid.php'; ?>
  </div>
</section>

<a href="index.php">← 月の選択に戻る</a>
<?php require_once __DIR__ . '/../views/footer.php'; ?>
