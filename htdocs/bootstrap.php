<?php
use App\Repository\MealRepository;  //useはこのファイル限定のショートカット設定
use App\Repository\UserRepository;

require_once __DIR__ . '/src/Database.php'; //DB接続クラス
require_once __DIR__ . '/src/MealRepositoryInterface.php';  //インターフェイスファイルは先に読み込み
require_once __DIR__ . '/src/MealRepository.php';   //SQL処理クラス
require_once __DIR__ . '/src/ImageUploader.php';    //画像を保存するクラス
require_once __DIR__ . '/src/Logger.php';   //ログファイルへ追記するクラス
require_once __DIR__ . '/src/MealController.php';   //POST内のキーをみて振り分ける
require_once __DIR__ . '/src/UserRepository.php';   //usersテーブルのSQL処理クラス
require_once __DIR__ . '/src/Auth.php';   //ログイン・アカウント作成
require_once __DIR__ . '/src/DemoAccount.php';   //ポートフォリオ閲覧用のデモアカウント

/**
 * 設定値の取得：環境変数(Renderのダッシュボードで設定) → .envファイル(ローカル開発用) の順に探す
 */
//.envは「KEY=値」の行だけ読む(#で始まる行はコメント。parse_ini_fileは#コメントや記号を含む値で失敗するため使わない)
$env = [];
if (is_file(__DIR__ . '/.env')) {
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $env[$key] = trim($value, "\"'");
    }
}
function config(string $key, ?string $default = null): ?string {
    global $env;
    $value = getenv($key);
    if ($value !== false && $value !== '') return $value;
    return isset($env[$key]) && $env[$key] !== '' ? (string)$env[$key] : $default;
}

//DB接続情報。DATABASE_URL(postgresql://ユーザー:パスワード@ホスト:ポート/DB名)があればそれを優先
$dbUrl = config('DATABASE_URL');
if ($dbUrl !== null) {
    $u = parse_url($dbUrl);
    $db = [
        'host' => $u['host'] ?? 'localhost',
        'port' => (string)($u['port'] ?? 5432),
        'name' => ltrim($u['path'] ?? '', '/'),
        'user' => urldecode($u['user'] ?? ''),
        'pass' => urldecode($u['pass'] ?? ''),
    ];
} else {
    $db = [
        'host' => config('DB_HOST', 'localhost'),
        'port' => config('DB_PORT', '5432'),
        'name' => config('DB_NAME', 'meal_manager'),
        'user' => config('DB_USER', ''),
        'pass' => config('DB_PASSWORD', ''),
    ];
}
//sslmode：Render外部から繋ぐ場合はrequire。未指定ならpreferで自動
$sslmode = config('DB_SSLMODE', 'prefer');
define("DB_DNS", "pgsql:host={$db['host']};port={$db['port']};dbname={$db['name']};sslmode={$sslmode}");
define("DB_USER", $db['user']);
define("DB_PASSWORD", $db['pass']);
unset($db, $u, $dbUrl);

$dbh = Database::getInstance();


//セッション開始(JSから読めない・他サイトからのPOSTで送られないCookieにする)
//HTTPS(Renderは手前でHTTPSを終端し X-Forwarded-Proto: https を付ける)ならSecure属性も付ける
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_start([
    'cookie_secure' => $isHttps,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
$auth = new Auth(new UserRepository($dbh));

//ログイン画面・アカウント作成画面以外はログイン必須
const PUBLIC_PAGES = ['login.php', 'register.php', 'demo_login.php'];
if (!in_array(basename($_SERVER['SCRIPT_NAME']), PUBLIC_PAGES, true)) {
    $auth->requireLogin();
}

//SQLの窓口。ログイン中のユーザーのデータだけを扱う(未ログインの画面では0=誰のデータも無し)
$repo = new MealRepository($dbh, (int)($auth->user()['id'] ?? 0));
$uploader = new ImageUploader ; //画像を保存する
$ctrl = new MealController($repo,$uploader);

function html(string|int|float|null $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** フォームに埋め込むCSRFトークンのhidden項目 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . html(Auth::csrfToken()) . '">';
}

function prg(string $url):void{
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sep = str_contains($url, '?') ? '&' : '?';
    header("Location: {$url}{$sep}redirect=true");
    exit;}
}


/** パスが動画ファイルかどうか(拡張子で判定) */
function is_video(?string $path): bool {
    return $path !== null && (bool)preg_match('/\.(mp4|webm|mov|m4v)$/i', $path);
}

/**
 * 画像・動画どちらでも表示できるタグを返す
 * 動画はサムネイル用途なら無音・自動再生・ループ、詳細用途ならコントロール付き
 */
function media_tag(string $path, string $attrs = '', bool $controls = false): string {
    $src = html($path);
    if (is_video($path)) {
        $opt = $controls ? 'controls playsinline preload="metadata"' : 'muted autoplay loop playsinline preload="metadata"';
        return "<video src=\"{$src}\" {$opt} {$attrs} onerror=\"mediaFallback(this)\"></video>";
    }
    return "<img src=\"{$src}\" {$attrs} onerror=\"mediaFallback(this)\">";
}
