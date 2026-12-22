<?php

use App\Src\Logger;
use App\Repository\UserRepository;

class Auth
//ログイン・アカウント作成・ログアウトとCSRF対策を担当するクラス
{
    public const PASSWORD_MIN = 8;
    //ログイン試行の制限：LOCK_MINUTES分以内に メール1件あたりMAX_FAILS_EMAIL回 / IP1つあたりMAX_FAILS_IP回 失敗したら一時停止
    public const LOCK_MINUTES = 15;
    private const MAX_FAILS_EMAIL = 5;
    private const MAX_FAILS_IP = 20;

    public function __construct(private UserRepository $users) {}

    /** ログイン中のユーザー(id, email)。未ログインならnull */
    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /** 未ログインならログイン画面へリダイレクト(元のURLは戻り先として保持) */
    public function requireLogin(): void
    {
        if ($this->user() !== null) return;
        $next = $_SERVER['REQUEST_METHOD'] === 'GET' ? ($_SERVER['REQUEST_URI'] ?? '') : '';
        header('Location: /login.php' . ($next !== '' ? '?' . http_build_query(['next' => $next]) : ''));
        exit;
    }

    /**
     * アカウント作成。エラーがあればエラー配列を返し、成功時はそのままログイン状態にする
     */
    public function register(string $email, string $password, string $passwordConfirm): array
    {
        $email = self::normalizeEmail($email);
        $errors = [];
        if ($email === '') {
            $errors['email'] = 'メールアドレスを入力してください';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $errors['email'] = 'メールアドレスの形式が正しくありません';
        }
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'パスワードは' . self::PASSWORD_MIN . '文字以上で入力してください';
        } elseif (strlen($password) > 72) {
            //password_hash(bcrypt)は72バイトを超えた分を無視するため上限を設ける
            $errors['password'] = 'パスワードが長すぎます(72文字以内)';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = '確認用パスワードが一致しません';
        }
        if (empty($errors) && $email === DemoAccount::EMAIL) {
            $errors['email'] = 'このメールアドレスは使用できません';
        }
        if (empty($errors) && $this->users->findByEmail($email) !== null) {
            $errors['email'] = 'このメールアドレスは既に登録されています';
        }
        if (!empty($errors)) return $errors;

        try {
            $id = $this->users->create($email, password_hash($password, PASSWORD_DEFAULT));
        } catch (\PDOException $e) {
            //同時登録などでUNIQUE制約に引っかかった場合
            Logger::write('REGISTER', 'ユーザー登録に失敗: ' . $e->getMessage());
            return ['email' => 'アカウントを作成できませんでした。時間をおいて再度お試しください'];
        }
        Logger::write('REGISTER', "ユーザー登録 id={$id}");
        $this->startSession($id, $email);
        return [];
    }

    /** ログイン失敗が多すぎて一時的にログインを止めているか */
    public function isLocked(string $email): bool
    {
        $fails = $this->users->countRecentFailures(self::normalizeEmail($email), self::clientIp(), self::LOCK_MINUTES);
        return $fails['email'] >= self::MAX_FAILS_EMAIL || $fails['ip'] >= self::MAX_FAILS_IP;
    }

    /** ログイン。成功したらtrue */
    public function login(string $email, string $password): bool
    {
        $email = self::normalizeEmail($email);
        $user = $this->users->findByEmail($email);
        //ユーザーが居なくても同じ処理時間になるようダミーで照合する(存在確認されにくくする)
        $hash = $user['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
        if (!password_verify($password, $hash) || $user === null) {
            $this->users->recordFailure($email, self::clientIp());
            Logger::write('LOGIN', 'ログイン失敗 ip=' . self::clientIp());
            return false;
        }
        $this->users->clearFailures($email);
        $this->startSession((int)$user['id'], $user['email']);
        return true;
    }

    /** パスワード確認済み、またはデモアカウントとして指定ユーザーでログイン状態にする */
    public function loginAs(int $id, string $email): void
    {
        $this->startSession($id, $email);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /**
     * アクセス元IP。Renderはプロキシ経由なので X-Forwarded-For の先頭(元のクライアント)を使う
     * (偽装もできるため、IP制限は補助。メールアドレス単位の制限が本命)
     */
    private static function clientIp(): string
    {
        $forwarded = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0]);
        $ip = filter_var($forwarded, FILTER_VALIDATE_IP) ? $forwarded : ($_SERVER['REMOTE_ADDR'] ?? '');
        return substr($ip, 0, 45);
    }

    /** メールアドレスは前後の空白を除き小文字で扱う(PostgreSQLは大文字小文字を区別するため) */
    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** ログイン状態にする(セッション固定攻撃対策でIDを振り直す) */
    private function startSession(int $id, string $email): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $id, 'email' => $email];
    }

    /** フォームに埋め込むCSRFトークン */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /** ログイン後の戻り先。外部サイトへ飛ばされないよう同じサイト内のパス(/xxx)のみ許可 */
    public static function safeNext(?string $next): string
    {
        $next = (string)$next;
        if (str_starts_with($next, '/') && !str_contains($next, '//') && !str_contains($next, '\\')) {
            return $next;
        }
        return '/index.php';
    }
}
