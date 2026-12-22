<?php
/**
 * 食事の登録・編集フォーム(共通)
 * 使う側で用意する変数:
 *   $mode('create'|'edit'), $formAction, $form(入力初期値), $errors, $tagNames, $selectedTags,
 *   $existingMedia(編集時の登録済み画像パス), $editId(編集時), $heroTitle, $heroLead, $submitLabel
 */
$existingMedia = $existingMedia ?? [];
?>
<div class="create-wrap">
  <div class="create-hero">
    <h2 class="create-hero__title"><?= html($heroTitle) ?></h2>
    <p class="create-hero__lead"><?= html($heroLead) ?></p>
  </div>

  <form action="<?= html($formAction) ?>" method="POST" enctype="multipart/form-data" class="create-form" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?>
      <div class="alert alert-danger py-2 small"><?= html($errors['form']) ?></div>
    <?php endif; ?>
    <?php if ($mode === 'edit'): ?>
      <input type="hidden" name="edit_id" value="<?= html($editId) ?>">
    <?php else: ?>
      <input type="hidden" name="action" value="create">
    <?php endif; ?>
    <div class="create-grid">

      <!-- 左：写真 -->
      <div>
        <label class="form-label fw-bold">写真・動画 <span class="badge-required">必須</span> <span class="small text-muted fw-normal">合わせて最大3件（1件目が一覧のサムネイル）</span></label>
        <label for="inputImages" class="photo-drop <?= isset($errors['inputImages']) ? 'is-invalid' : '' ?>" id="photoDrop">
          <img id="photoPreview" alt="" hidden>
          <video id="videoPreview" muted autoplay loop playsinline hidden></video>
          <span class="photo-drop__placeholder" id="photoPlaceholder">
            <span class="photo-drop__icon">📷</span>
            クリック or ドラッグ＆ドロップで<br>写真・動画を選択（3件まで）<br><small>1ファイル<?= MealController::MAX_FILE_MB ?>MBまで</small>
          </span>
        </label>
        <div class="photo-thumbs" id="photoThumbs"></div>
        <div id="keepInputs"></div>
        <input type="file" id="inputImages" name="inputImages[]" accept="image/*,video/mp4,video/webm,video/quicktime" multiple class="visually-hidden">
        <div class="field-error" id="photoError"><?= html($errors['inputImages'] ?? '') ?></div>
      </div>

      <!-- 右：入力項目 -->
      <div class="d-flex flex-column gap-3">
        <div>
          <label for="inputName" class="form-label fw-bold">タイトル <span class="badge-required">必須</span></label>
          <input type="text" id="inputName" name="inputName" maxlength="50" required
                 class="form-control form-control-lg <?= isset($errors['inputName']) ? 'is-invalid' : '' ?>"
                 value="<?= html($form['inputName'] ?? '') ?>" placeholder="例：鯖の味噌煮定食">
          <?php if (isset($errors['inputName'])): ?>
            <div class="field-error"><?= html($errors['inputName']) ?></div>
          <?php endif; ?>
        </div>

        <div>
          <div class="d-flex justify-content-between align-items-end mb-1">
            <label for="inputComment" class="form-label m-0">💬 コメント <span class="badge-optional">任意</span> <span class="small text-muted">Markdown対応</span></label>
            <div class="md-tabs" role="tablist">
              <button type="button" class="md-tab is-active" data-mode="write">書く</button>
              <button type="button" class="md-tab" data-mode="preview">プレビュー</button>
            </div>
          </div>
          <div class="md-toolbar">
            <button type="button" data-md="**|**" title="太字"><b>B</b></button>
            <button type="button" data-md="*|*" title="斜体"><i>I</i></button>
            <button type="button" data-md="## |" title="見出し">H</button>
            <button type="button" data-md="- |" title="箇条書き">・</button>
            <button type="button" data-md="1. |" title="番号付きリスト">1.</button>
            <button type="button" data-md="> |" title="引用">❝</button>
            <button type="button" data-md="[|](https://)" title="リンク">🔗</button>
            <button type="button" data-md="`|`" title="コード">&lt;/&gt;</button>
          </div>
          <textarea id="inputComment" name="inputComment" rows="8" class="form-control comment-area"
                    placeholder="## 感想&#10;- 味噌は少なめでちょうど良い&#10;- **次回**は生姜を多めに"><?= html($form['inputComment'] ?? '') ?></textarea>
          <div id="commentPreview" class="form-control comment-area markdown-body" hidden></div>
        </div>

        <div>
          <label for="inputDate" class="form-label">📅 登録日</label>
          <input type="date" id="inputDate" name="inputDate" style="max-width:220px"
                 class="form-control <?= isset($errors['inputDate']) ? 'is-invalid' : '' ?>"
                 value="<?= html($form['inputDate'] ?? date('Y-m-d')) ?>">
          <?php if (isset($errors['inputDate'])): ?>
            <div class="field-error"><?= html($errors['inputDate']) ?></div>
          <?php endif; ?>
        </div>

        <div class="row g-3">
          <div class="col-6">
            <label for="inputMakingTime" class="form-label">⏱ 調理時間 <span class="badge-optional">任意</span></label>
            <div class="input-group">
              <input type="number" id="inputMakingTime" name="inputMakingTime" min="0"
                     class="form-control <?= isset($errors['inputMakingTime']) ? 'is-invalid' : '' ?>"
                     value="<?= html($form['inputMakingTime'] ?? '') ?>" placeholder="30">
              <span class="input-group-text">分</span>
            </div>
            <?php if (isset($errors['inputMakingTime'])): ?>
              <div class="field-error"><?= html($errors['inputMakingTime']) ?></div>
            <?php endif; ?>
          </div>
          <div class="col-6">
            <label for="inputMakingCost" class="form-label">💰 材料費 <span class="badge-optional">任意</span></label>
            <div class="input-group">
              <input type="number" id="inputMakingCost" name="inputMakingCost" min="0"
                     class="form-control <?= isset($errors['inputMakingCost']) ? 'is-invalid' : '' ?>"
                     value="<?= html($form['inputMakingCost'] ?? '') ?>" placeholder="500">
              <span class="input-group-text">円</span>
            </div>
            <?php if (isset($errors['inputMakingCost'])): ?>
              <div class="field-error"><?= html($errors['inputMakingCost']) ?></div>
            <?php endif; ?>
          </div>
        </div>


        <!-- タグ -->
        <div>
          <label class="form-label">🏷 タグ <span class="badge-optional">任意</span></label>
          <div class="tag-list" id="tagList">
            <?php foreach ($tagNames as $name): ?>
              <label class="tag-chip">
                <input type="checkbox" name="tags[]" value="<?= html($name) ?>" <?= in_array($name, $selectedTags, true) ? 'checked' : '' ?>>
                <span>#<?= html($name) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="input-group input-group-sm mt-2 tag-add">
            <input type="text" id="newTag" class="form-control" maxlength="30" placeholder="新しいタグ（例：作り置き）">
            <button type="button" id="addTagBtn" class="btn btn-outline-secondary">＋ 追加</button>
          </div>
        </div>

        <div class="d-flex gap-2 mt-2">
          <?php if ($mode === 'edit'): ?>
            <a href="detail.php?id=<?= html($editId) ?>" class="btn btn-outline-secondary btn-lg flex-shrink-0">キャンセル</a>
          <?php endif; ?>
          <button type="submit" class="btn btn-submit btn-lg flex-grow-1"><?= html($submitLabel) ?></button>
        </div>
      </div>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>
<script>
(() => {
  // コメント：Markdownツールバー + プレビュー
  const ta = document.getElementById('inputComment');
  const pv = document.getElementById('commentPreview');
  document.querySelectorAll('.md-toolbar button').forEach(btn => btn.addEventListener('click', () => {
    const [before, after] = btn.dataset.md.split('|');
    const { selectionStart: s, selectionEnd: e, value: v } = ta;
    const sel = v.slice(s, e);
    // 行頭に付ける記法(見出し・リスト・引用)は行の先頭に挿入
    const lineStart = !after && before.trim() !== '' ? v.lastIndexOf('\n', s - 1) + 1 : s;
    if (lineStart !== s) {
      ta.value = v.slice(0, lineStart) + before + v.slice(lineStart);
      ta.setSelectionRange(s + before.length, e + before.length);
    } else {
      ta.value = v.slice(0, s) + before + sel + after + v.slice(e);
      ta.setSelectionRange(s + before.length, s + before.length + sel.length);
    }
    ta.focus();
  }));
  document.querySelectorAll('.md-tab').forEach(tab => tab.addEventListener('click', () => {
    document.querySelectorAll('.md-tab').forEach(t => t.classList.toggle('is-active', t === tab));
    const preview = tab.dataset.mode === 'preview';
    if (preview) {
      pv.innerHTML = ta.value.trim()
        ? DOMPurify.sanitize(marked.parse(ta.value, { breaks: true }))
        : '<span class="text-muted">プレビューする内容がありません</span>';
    }
    pv.hidden = !preview; ta.hidden = preview;
    document.querySelector('.md-toolbar').classList.toggle('invisible', preview);
  }));

  // 写真(最大3枚)：選択・ドラッグ＆ドロップで追加、×で削除、サムネクリックでメイン表示
  const MAX = 3;
  const input = document.getElementById('inputImages');
  const drop = document.getElementById('photoDrop');
  const preview = document.getElementById('photoPreview');
  const vpreview = document.getElementById('videoPreview');
  const isVideo = f => f.type.startsWith('video/');
  const MAX_SIZE = <?= MealController::MAX_FILE_MB ?> * 1024 * 1024;
  const placeholder = document.getElementById('photoPlaceholder');
  const thumbs = document.getElementById('photoThumbs');
  const errorBox = document.getElementById('photoError');
  let files = [];
  // 編集時：登録済みの写真・動画(×で外せる。残したものはkeepImages[]で送信)
  let existing = <?= json_encode(array_map(fn($p) => ['src' => $p, 'video' => is_video($p)], $existingMedia), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const keepInputs = document.getElementById('keepInputs');

  const sync = () => {
    const dt = new DataTransfer();
    files.forEach(f => dt.items.add(f));
    input.files = dt.files;
  };
  // 表示用リスト：登録済み → 新規追加 の順(1件目がサムネイル)
  const items = () => [
    ...existing.map((m, i) => ({ src: m.src, video: m.video, remove: () => existing.splice(i, 1) })),
    ...files.map((f, i) => ({ src: URL.createObjectURL(f), video: isVideo(f), remove: () => { files.splice(i, 1); sync(); } })),
  ];
  const render = (mainIndex = 0) => {
    thumbs.innerHTML = '';
    keepInputs.innerHTML = '';
    existing.forEach(m => keepInputs.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'keepImages[]', value: m.src })));
    const list = items();
    if (list.length === 0) {
      preview.hidden = true; vpreview.hidden = true; placeholder.hidden = false;
    } else {
      const main = list[mainIndex] || list[0];
      const target = main.video ? vpreview : preview;
      target.src = main.src;
      preview.hidden = target !== preview; vpreview.hidden = target !== vpreview; placeholder.hidden = true;
      drop.classList.remove('is-invalid');
    }
    list.forEach((m, i) => {
      const box = document.createElement('div');
      box.className = 'photo-thumb' + (i === 0 ? ' is-cover' : '');
      const img = document.createElement(m.video ? 'video' : 'img');
      img.src = m.src;
      if (m.video) { img.muted = true; img.preload = 'metadata'; box.classList.add('is-video'); }
      img.addEventListener('click', () => render(i));
      const del = document.createElement('button');
      del.type = 'button'; del.className = 'photo-thumb__del'; del.textContent = '×'; del.title = '削除';
      del.addEventListener('click', () => { m.remove(); render(); });
      box.append(img, del);
      thumbs.append(box);
    });
    if (list.length > 0 && list.length < MAX) {
      const add = document.createElement('label');
      add.htmlFor = 'inputImages'; add.className = 'photo-thumb photo-thumb--add'; add.textContent = '＋';
      thumbs.append(add);
    }
  };
  const addFiles = (list) => {
    const all = [...list].filter(f => f.type.startsWith('image/') || isVideo(f));
    const imgs = all.filter(f => f.size <= MAX_SIZE);
    const room = MAX - files.length - existing.length;
    errorBox.textContent = all.length !== imgs.length ? `${MAX_SIZE / 1024 / 1024}MBを超えるファイルは追加できません`
      : imgs.length > room ? `写真・動画は${MAX}件までです（${Math.max(room, 0)}件だけ追加しました）` : '';
    files = files.concat(imgs.slice(0, Math.max(room, 0)));
    sync(); render();
  };
  input.addEventListener('change', () => {
    const picked = [...input.files];
    // input.filesは選び直すと上書きされるので、保持している分に追加する
    if (picked.length && !(picked.length === files.length && picked.every((f, i) => f === files[i]))) {
      addFiles(picked);
    }
  });
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-dragover'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-dragover'); }));
  drop.addEventListener('drop', e => addFiles(e.dataTransfer.files));
  render();

  // タグ追加
  const tagList = document.getElementById('tagList');
  const newTag = document.getElementById('newTag');
  const addTag = () => {
    const name = newTag.value.trim().replace(/^[#＃]+/, '');
    if (!name) return;
    const exists = [...tagList.querySelectorAll('input')].find(i => i.value === name);
    if (exists) { exists.checked = true; newTag.value = ''; return; }
    const label = document.createElement('label');
    label.className = 'tag-chip';
    const cb = Object.assign(document.createElement('input'), { type: 'checkbox', name: 'tags[]', value: name, checked: true });
    const span = document.createElement('span');
    span.textContent = '#' + name;
    label.append(cb, span);
    tagList.append(label);
    newTag.value = '';
  };
  document.getElementById('addTagBtn').addEventListener('click', addTag);
  newTag.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); addTag(); } });
})();
</script>
