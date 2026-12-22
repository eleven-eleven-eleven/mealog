<?php
// 食事データの画像グリッド。$meals と $formAction(削除POST先) を渡して使う
$formAction = $formAction ?? '';
$deletedMode = $deletedMode ?? false; //trueなら削除済み表示(レイヤー+復元/物理削除ボタン)
?>
<?php if (empty($meals)): ?>
  <p class="text-muted">データはありません</p>
<?php else: ?>
  <div class="meal-grid">
    <?php foreach ($meals as $meal): ?>
      <article class="meal-card<?= $deletedMode ? ' is-deleted' : '' ?>">
        <a class="meal-card__link" href="detail.php?id=<?= html($meal['id']) ?>">
          <h3 class="meal-card__title"><?= html($meal['meal_name']) ?></h3>
          <div class="meal-card__thumb">
            <?php if (!empty($meal['image_path'])): ?>
              <?= media_tag($meal['image_path'], 'alt="' . html($meal['meal_name']) . '" loading="lazy"') ?>
            <?php else: ?>
              <div class="meal-card__noimage">No Image</div>
            <?php endif; ?>
            <?php if ($deletedMode): ?><span class="meal-card__deleted">削除済み</span><?php endif; ?>
            <span class="meal-card__date"><?= html(date('Y.m.d', strtotime($meal['meal_date']))) ?></span>
          </div>
        </a>
        <div class="meal-card__actions">
          <?php if ($deletedMode): ?>
            <form method="POST" class="m-0" action="<?= html($formAction) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="restore_id" value="<?= html($meal['id']) ?>">
              <button type="submit" class="btn btn-sm btn-outline-success" title="復元">復元🧟</button>
            </form>
            <form method="POST" class="m-0" action="<?= html($formAction) ?>" onsubmit="return confirm('完全に削除します。よろしいですか？');">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= html($meal['id']) ?>">
              <button type="submit" name="delete_type" value="physical" class="btn btn-sm btn-outline-danger" title="物理削除">🗑️</button>
            </form>
          <?php else: ?>
            <a href="edit.php?id=<?= html($meal['id']) ?>" class="btn btn-sm btn-outline-primary" title="編集">✏️</a>
            <form method="POST" class="m-0" action="<?= html($formAction) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= html($meal['id']) ?>">
              <button type="submit" name="delete_type" value="logical" class="btn btn-sm btn-outline-danger" title="削除">🗑️</button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
