<?php
require_once __DIR__ . '/../bootstrap.php';

//?tag=タグ名 があればそのタグの食事一覧、無ければタグの選択
$tag = trim((string)($_GET['tag'] ?? ''));
$self = $tag !== '' ? 'tags.php?' . http_build_query(['tag' => $tag]) : 'tags.php';

$ctrl->handleRequest($_POST, $_FILES);
prg($self);

$tagCounts = $repo->getTagCounts();
$meals = $tag !== '' ? $repo->findByTag($tag) : [];

require_once __DIR__ . '/../views/header.php';
?>

<section class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h2 class="h6 mb-3">🏷️ タグで絞り込み</h2>
    <?php if (empty($tagCounts)): ?>
      <p class="text-muted">タグはまだありません。登録画面で追加できます。</p>
    <?php else: ?>
      <div class="tag-filter">
        <a href="tags.php" class="tag-filter__chip <?= $tag === '' ? 'is-active' : '' ?>">すべてのタグ</a>
        <?php foreach ($tagCounts as $t): ?>
          <a href="tags.php?<?= html(http_build_query(['tag' => $t['name']])) ?>"
             class="tag-filter__chip <?= $tag === $t['name'] ? 'is-active' : '' ?> <?= (int)$t['cnt'] === 0 ? 'is-empty' : '' ?>">
            #<?= html($t['name']) ?> <span class="tag-filter__count"><?= (int)$t['cnt'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($tag !== ''): ?>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <h2 class="h6 mb-3">#<?= html($tag) ?> の食事 <small class="text-muted">(<?= count($meals) ?>件)</small></h2>
      <?php $formAction = $self; require __DIR__ . '/../views/meal_grid.php'; ?>
    </div>
  </section>
<?php endif; ?>
<?php require_once __DIR__ . '/../views/footer.php'; ?>
