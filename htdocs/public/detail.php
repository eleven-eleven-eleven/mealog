<?php
require_once __DIR__.'/../bootstrap.php';

// IDはデータからではなくURLから取得
$id = (int)($_GET['id'] ?? 0);
$meal = $repo->findById($id);
if($meal === null){
    require_once __DIR__.'/../views/header.php';
    echo "そのデータは存在しません<br><br>";
    echo '<a href="index.php">一覧に戻る</a>';
    exit;
}

$imageUrl = !empty($meal['image_path']) ? $meal['image_path'] : null;
$cost     = $meal['food_cost'] ?? null;
$cookTime = $meal['cook_time'] ?? null;
$comment  = $meal['comment'] ?? '';
$date     = $meal['meal_date'] ?? null;
$tags     = $repo->getTagsByMealId($id);
$images   = $repo->getImagesByMealId($id);
if (empty($images) && $imageUrl !== null) $images = [$imageUrl];
$neighbors = $repo->getMonthNeighbors($meal);
$monthUrl  = ($meal['is_deleted'] === null ? 'month.php' : 'deleted.php') . '?ym=' . substr($meal['meal_date'], 0, 7);

require_once __DIR__.'/../views/header.php';

?>

<!-- 同じ月の前後データへ移動 -->
<nav class="detail-nav">
    <?php if ($neighbors['prev']): ?>
        <a class="detail-nav__btn" href="detail.php?id=<?= html($neighbors['prev']['id']) ?>" title="<?= html($neighbors['prev']['meal_name']) ?>">
            <span class="detail-nav__arrow detail-nav__arrow--left">➤</span><span class="detail-nav__name"><?= html($neighbors['prev']['meal_name']) ?></span>
        </a>
    <?php else: ?><span class="detail-nav__btn is-disabled"><span class="detail-nav__arrow detail-nav__arrow--left">➤</span></span><?php endif; ?>

    <a class="detail-nav__month" href="<?= html($monthUrl) ?>"><?= html(date('Y年n月', strtotime($meal['meal_date']))) ?>の一覧</a>

    <?php if ($neighbors['next']): ?>
        <a class="detail-nav__btn" href="detail.php?id=<?= html($neighbors['next']['id']) ?>" title="<?= html($neighbors['next']['meal_name']) ?>">
            <span class="detail-nav__name"><?= html($neighbors['next']['meal_name']) ?></span><span class="detail-nav__arrow">➤</span>
        </a>
    <?php else: ?><span class="detail-nav__btn is-disabled"><span class="detail-nav__arrow">➤</span></span><?php endif; ?>
</nav>
<script>
  // キーボードの←→でも移動
  document.addEventListener('keydown', e => {
    if (['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;
    const links = document.querySelectorAll('.detail-nav a.detail-nav__btn');
    const prev = <?= $neighbors['prev'] ? "'detail.php?id=" . (int)$neighbors['prev']['id'] . "'" : 'null' ?>;
    const next = <?= $neighbors['next'] ? "'detail.php?id=" . (int)$neighbors['next']['id'] . "'" : 'null' ?>;
    if (e.key === 'ArrowLeft' && prev) location.href = prev;
    if (e.key === 'ArrowRight' && next) location.href = next;
  });
</script>

<article class="meal-detail">
    <?php if (!empty($images)): ?>
        <div class="meal-detail__gallery">
            <div id="detailMain">
                <?= media_tag($images[0], 'class="meal-detail__image" alt="' . html($meal['meal_name']) . '"', true) ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="photo-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                        <div class="photo-thumb<?= $i === 0 ? ' is-active' : '' ?><?= is_video($img) ? ' is-video' : '' ?>"
                             data-main="<?= html(media_tag($img, 'class="meal-detail__image" alt=""', true)) ?>">
                            <?= is_video($img) ? '<video src="' . html($img) . '" muted preload="metadata" onerror="mediaFallback(this)"></video>' : '<img src="' . html($img) . '" alt="" onerror="mediaFallback(this)">' ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <script>
                  // サムネイルクリックでメイン表示を切り替え
                  document.querySelectorAll('.meal-detail__gallery .photo-thumb').forEach(t => t.addEventListener('click', () => {
                    document.getElementById('detailMain').innerHTML = t.dataset.main;
                    document.querySelectorAll('.meal-detail__gallery .photo-thumb').forEach(x => x.classList.toggle('is-active', x === t));
                  }));
                </script>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="meal-detail__noimage">画像は登録されていません</div>
    <?php endif; ?>

    <div class="meal-detail__body">
        <?php if (!empty($date)): ?>
            <p class="meal-detail__date"><?= htmlspecialchars($date) ?></p>
        <?php endif; ?>

        <h2 class="meal-detail__title"><?= htmlspecialchars($meal['meal_name']) ?></h2>

        <?php if (!empty($tags)): ?>
            <div class="meal-detail__tags">
                <?php foreach ($tags as $t): ?><a class="meal-detail__tag" href="tags.php?<?= html(http_build_query(['tag' => $t])) ?>">#<?= html($t) ?></a><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 調理費用・調理時間・メモは「詳細」で開閉 -->
        <details class="meal-detail__more">
            <summary>詳細</summary>
            <div class="meal-detail__more-body">
        <div class="meal-detail__badges">
            <span class="meal-detail__badge meal-detail__badge--cost">
                <small>調理費用</small><?= ($cost !== null && $cost !== '') ? htmlspecialchars((string)$cost) . '円' : '(記載なし)' ?>
            </span>
            <span class="meal-detail__badge meal-detail__badge--time">
                <small>調理時間</small><?= ($cookTime !== null && $cookTime !== '') ? htmlspecialchars((string)$cookTime) . '分' : '(記載なし)' ?>
            </span>
        </div>

        <?php if ($comment !== ''): ?>
            <!-- Markdownはブラウザ側で変換(DOMPurifyで無害化)。JS無効時はそのまま表示 -->
            <div class="meal-detail__comment markdown-body js-markdown" style="white-space:pre-wrap"><?= html($comment) ?></div>
            <script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>
            <script>
              document.querySelectorAll('.js-markdown').forEach(el => {
                el.innerHTML = DOMPurify.sanitize(marked.parse(el.textContent, { breaks: true }));
                el.style.whiteSpace = 'normal';
              });
            </script>
        <?php endif; ?>
            </div>
        </details>

        <div>
            <a class="meal-detail__back" href="index.php">← 一覧に戻る</a>
            <a class="meal-detail__back" href="edit.php?id=<?= html($meal['id']) ?>">✏️ 編集する</a>
        </div>
    </div>
</article>


<?php if (!empty($images)): ?>
<!-- 画像の拡大表示(ライトボックス) -->
<div class="lightbox" id="lightbox" hidden>
    <button type="button" class="lightbox__close" aria-label="閉じる">×</button>
    <?php if (count($images) > 1): ?>
        <button type="button" class="lightbox__nav lightbox__nav--prev" aria-label="前へ">‹</button>
        <button type="button" class="lightbox__nav lightbox__nav--next" aria-label="次へ">›</button>
    <?php endif; ?>
    <div class="lightbox__stage" id="lightboxStage"></div>
    <div class="lightbox__counter" id="lightboxCounter"></div>
</div>
<script>
(() => {
  const media = <?= json_encode(array_map(fn($p) => ['src' => $p, 'video' => is_video($p)], $images), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const box = document.getElementById('lightbox');
  const stage = document.getElementById('lightboxStage');
  const counter = document.getElementById('lightboxCounter');
  let index = 0;

  const show = (i) => {
    index = (i + media.length) % media.length;
    const m = media[index];
    const el = document.createElement(m.video ? 'video' : 'img');
    el.src = m.src;
    if (m.video) { el.controls = true; el.autoplay = true; el.playsInline = true; }
    stage.replaceChildren(el);
    counter.textContent = media.length > 1 ? `${index + 1} / ${media.length}` : '';
  };
  const open = (i) => { show(i); box.hidden = false; document.body.style.overflow = 'hidden'; };
  const close = () => { box.hidden = true; stage.replaceChildren(); document.body.style.overflow = ''; };

  // メイン画像クリックで開く(サムネイル切替でimgが差し替わるので委譲で拾う)
  document.getElementById('detailMain').addEventListener('click', e => {
    if (e.target.tagName !== 'IMG') return; // 動画はクリックで再生操作するため対象外
    const src = e.target.getAttribute('src');
    open(Math.max(0, media.findIndex(m => m.src === src)));
  });

  box.addEventListener('click', e => { if (e.target === box || e.target === stage) close(); });
  box.querySelector('.lightbox__close').addEventListener('click', close);
  box.querySelector('.lightbox__nav--prev')?.addEventListener('click', () => show(index - 1));
  box.querySelector('.lightbox__nav--next')?.addEventListener('click', () => show(index + 1));
  // 開いている間はキー操作をライトボックス優先(←→で詳細ページ移動しないように)
  document.addEventListener('keydown', e => {
    if (box.hidden) return;
    e.stopImmediatePropagation();
    if (e.key === 'Escape') close();
    if (media.length > 1 && e.key === 'ArrowLeft') show(index - 1);
    if (media.length > 1 && e.key === 'ArrowRight') show(index + 1);
  }, true);
})();
</script>
<?php endif; ?>
<?php require_once __DIR__.'/../views/footer.php';?>