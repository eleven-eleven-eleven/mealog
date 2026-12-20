<?php
// 月カード一覧。$months と $monthLink(リンク先。末尾にYYYY-MMを付ける) を渡して使う
$monthLink = $monthLink ?? 'month.php?ym=';
?>
<div class="month-grid">
  <?php foreach ($months as $m): ?>
    <a class="month-card" href="<?= html($monthLink . $m['ym']) ?>">
      <div class="month-card__thumb">
        <?php if (!empty($m['image_path'])): ?>
          <?= media_tag($m['image_path'], 'alt="" loading="lazy"') ?>
        <?php endif; ?>
        <span class="month-card__label"><?= html(date('Y年n月', strtotime($m['ym'] . '-01'))) ?></span>
      </div>
      <div class="month-card__meta">
        <span><?= html($m['cnt']) ?>件</span>
        <span><?= number_format((int)$m['total_cost']) ?>円</span>
      </div>
    </a>
  <?php endforeach; ?>
</div>
