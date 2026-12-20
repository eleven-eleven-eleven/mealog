<?php

Class ImageUploader
{
    private string $uploadDir;  //サーバ上の絶対パス(OSから見たファイルの実際の場所)
    private string $publicPath; //Web公開用の相対パス(ブラウザからアクセスする際のURL用)

    public function __construct(
        string $uploadDir = __DIR__ . '/../public/uploads',
        string $publicPath = 'uploads/'
    ){
        $this->uploadDir = $uploadDir;
        $this->publicPath = $publicPath;
    }

    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    public const VIDEO_MIMES = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'];

    /** アップロードされたファイルが画像または動画かどうか(中身のMIMEで判定) */
    public function isMedia(array $file): bool
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        return in_array($mime, array_merge(self::IMAGE_MIMES, self::VIDEO_MIMES), true);
    }

    /** アップロードされたファイルが画像かどうか */
    public function isImage(array $file): bool
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        return in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
    }

    /**
     * $_FILES['xxx'](name="xxx[]"の複数ファイル)を1ファイルずつの配列に変換
     * 未選択の枠は除外する
     */
    public static function normalizeMultiple(array $files): array
    {
        if (!isset($files['name']) || !is_array($files['name'])) {
            return (isset($files['error']) && $files['error'] !== UPLOAD_ERR_NO_FILE) ? [$files] : [];
        }
        $result = [];
        foreach ($files['name'] as $i => $name) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $result[] = [
                'name' => $name, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i], 'size' => $files['size'][$i],
            ];
        }
        return $result;
    }

    public function upload(array $file):?string
    {
        //ファイル未選択の場合は何もしない
        if(empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE){
            return null;
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException("ファイルサイズが大きすぎます:{$file['name']}");
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("画像のアップロードに失敗しました(code:{$file['error']})");
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }

        //同名ファイルの上書きを防ぐため、日時+ランダム文字列を先頭に付ける
        //basename()：ファイルパスからファイル名だけを取り出す関数
        //拡張子は中身(MIME)から決める(表示時に拡張子で画像/動画を判定するため)
        $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
                 'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/x-m4v' => 'm4v'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $base = pathinfo(basename($file['name']), PATHINFO_FILENAME);
        $ext  = $exts[$mime] ?? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '_' . $base . '.' . $ext;
        $savePath = $this ->uploadDir . '/' .$fileName;

        if (!move_uploaded_file($file['tmp_name'],$savePath)){
            //move_uploaded_file：HTTPアップロードで受け取った一時ファイルを指定場所へ移動
            throw new RuntimeException("画像の保存に失敗しました:{$fileName}");
        }

        return $this->publicPath . $fileName;
        //Web用の相対パスを返す　例: uploads/photo.jpg
    }
}
