<?php
/**
 * ログイン・アカウント作成フォーム(共通。サイドバー無しの1カラム画面)
 * 使う側で用意する変数:
 *   $mode('login'|'register'), $formAction, $form(入力初期値), $errors, $heroTitle, $heroLead, $submitLabel, $notice(任意)
 */
$notice = $notice ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'login' ? 'ログイン' : 'アカウント作成' ?>｜mealog</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css">
  <script>
    // 配色テーマ(描画前に適用)
    try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'sky'; } catch (e) {}
  </script>
</head>
<body>
<main class="auth-page">
  <div class="auth-wrap">
    <h1 class="logo text-center mb-3">mealog</h1>

    <div class="create-hero">
      <h2 class="create-hero__title"><?= html($heroTitle) ?></h2>
      <p class="create-hero__lead"><?= html($heroLead) ?></p>
    </div>

    <form action="<?= html($formAction) ?>" method="POST" class="create-form d-flex flex-column gap-3" novalidate>
      <input type="hidden" name="csrf_token" value="<?= html(Auth::csrfToken()) ?>">

      <?php if ($notice !== ''): ?>
        <div class="alert alert-success py-2 mb-0 small"><?= html($notice) ?></div>
      <?php endif; ?>
      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger py-2 mb-0 small"><?= html($errors['form']) ?></div>
      <?php endif; ?>

      <div>
        <label for="email" class="form-label fw-bold">📧 メールアドレス <span class="badge-required">必須</span></label>
        <input type="email" id="email" name="email" maxlength="255" required autocomplete="email" autofocus
               class="form-control form-control-lg <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= html($form['email'] ?? '') ?>" placeholder="例：mealog@example.com">
        <?php if (isset($errors['email'])): ?>
          <div class="field-error"><?= html($errors['email']) ?></div>
        <?php endif; ?>
      </div>

      <div>
        <label for="password" class="form-label fw-bold">🔑 パスワード <span class="badge-required">必須</span>
          <?php if ($mode === 'register'): ?><span class="small text-muted fw-normal"><?= Auth::PASSWORD_MIN ?>文字以上</span><?php endif; ?>
        </label>
        <div class="input-group">
          <input type="password" id="password" name="password" required
                 autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>"
                 <?= $mode === 'register' ? 'minlength="' . Auth::PASSWORD_MIN . '"' : '' ?>
                 class="form-control form-control-lg <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
          <button type="button" class="btn btn-outline-secondary js-toggle-pw" data-target="password" title="パスワードを表示">👁</button>
        </div>
        <?php if (isset($errors['password'])): ?>
          <div class="field-error"><?= html($errors['password']) ?></div>
        <?php endif; ?>
      </div>

      <?php if ($mode === 'register'): ?>
        <div>
          <label for="password_confirm" class="form-label fw-bold">🔑 パスワード(確認) <span class="badge-required">必須</span></label>
          <div class="input-group">
            <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"
                   class="form-control form-control-lg <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>">
            <button type="button" class="btn btn-outline-secondary js-toggle-pw" data-target="password_confirm" title="パスワードを表示">👁</button>
          </div>
          <?php if (isset($errors['password_confirm'])): ?>
            <div class="field-error"><?= html($errors['password_confirm']) ?></div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <button type="submit" class="btn btn-submit btn-lg mt-2"><?= html($submitLabel) ?></button>

      <p class="text-center small mb-0">
        <?php if ($mode === 'login'): ?>
          アカウントをお持ちでない方は <a href="register.php" class="auth-link">新規登録</a>
        <?php else: ?>
          既にアカウントをお持ちの方は <a href="login.php" class="auth-link">ログイン</a>
        <?php endif; ?>
      </p>
    </form>

    <?php if ($mode === 'login'): ?>
      <!-- ポートフォリオ閲覧用：登録せずにサンプルデータ入りのアカウントで試せる -->
      <form action="demo_login.php" method="POST" class="create-form text-center mt-3">
        <?= csrf_field() ?>
        <p class="small text-muted mb-2">登録せずに試したい方はこちら(サンプルデータ入り)</p>
        <button type="submit" class="btn btn-outline-secondary btn-lg w-100">🍽️ デモアカウントで試す</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<script>
  // パスワードの表示/非表示切替
  document.querySelectorAll('.js-toggle-pw').forEach(btn => btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.title = input.type === 'password' ? 'パスワードを表示' : 'パスワードを隠す';
  }));
</script>
</body>
</html>
