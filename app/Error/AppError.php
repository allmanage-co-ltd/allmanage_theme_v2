<?php

namespace App\Error;

use App\Services\Logger\LogFieldResolver;
use App\Interfaces\AbortAppErrorInterface;
use App\Services\Config;
use App\Services\Logger\Logger;
use App\Services\Http\Runtime;

/**
 * テーマ内で処理を止めたい時の共通窓口
 *
 * - すべてのエラー終了処理をここに集約する
 * - wp_die / exit を直接呼ばないためのラッパー
 */
final class AppError implements AbortAppErrorInterface
{
  /**
   * エラーを受け取り処理を停止する
   */
  public static function abort(\Throwable $throwable): never
  {
    // error_mode: 'admin' または auto かつローカルの場合は生メッセージを表示
    $mode = Config::get('app.error_mode', 'auto');
    $show_raw = $mode === 'admin' || ($mode === 'auto' && Runtime::isLocal());

    if ($show_raw) {
      self::exiter($throwable->getMessage());
    }

    // 本番環境の場合はスタックトレースを出力せず処理を止める
    $error_id = Runtime::errorId();

    // エラーログを記録する
    // - クライアントから提供されるエラーコードをキーに検索できるように
    Logger::error()->error($throwable->getMessage(), [
      'error_id' => $error_id,
      'trace'    => $throwable->getTraceAsString(),
      ...LogFieldResolver::handle(Config::get('logger.error.content')),
    ]);

    self::exiter(self::clientMessage($error_id));
  }

  /**
   * ユーザー向けメッセージ（内部情報は出さない）
   */
  private static function clientMessage(string $error_id): string
  {
    return "処理中にエラーが発生しました、管理者へエラーコードをお知らせください。<br>エラーコード: {$error_id}";
  }

  /**
   * 実際に処理を終了する
   *
   * - WordPress環境では wp_die を使用
   * - それ以外は exit を使用
   */
  public static function exiter(string $message): never
  {
    if (\function_exists('wp_die')) {
      \wp_die($message, '', ['response' => 500]);
    }

    \exit($message);
  }
}
