<?php
namespace App\Src;

class Logger{
public static function write(string $type,string $message):void
//第一引数ではログの種類($type)を指定 ex.[IMAGE]や[CREATE]など
//第二引数ではログ内容$messageを指定
{
  $timestamp =  date('Y-m-d H:i:s');
  //date:現在日時を指定フォーマット文字列で返す
  $line =  "[{$timestamp}][{$type}]{$message}"."\n";
  /**
   * ""内では変数が展開される/{}でここが変数名と区切っている
   * []は単なる文字列
   */
  //LOG_STDERR=1(Renderなど)ならファイルではなく標準エラーへ出す。コンテナのファイルは再起動で消え、管理画面のログで見られないため
  if (getenv('LOG_STDERR') === '1') {
    file_put_contents('php://stderr', $line);
    return;
  }
  //書き込みに失敗してもWarningを画面に出さない(出るとheader()リダイレクトが壊れる)
  if (@file_put_contents(__DIR__ . '/../app.log',$line,FILE_APPEND | LOCK_EX) === false) {
    error_log("app.logへの書き込みに失敗: {$line}");
  }
  /**
   * file_put_contents:ファイルに文字列を書き込む関数
   * 第一引数:書き込み先のファイルパス/ 第二引数:書き込む内容/第三引数：オプション。FILE_APPEND=上書きせず末尾に追記
   */
}
}