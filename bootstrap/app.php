<?php

use App\Error\AppError;
use App\Hooks\Core\HooksAutoLoader;

// WP コアが set_exception_handler を上書きするため、after_setup_theme で再登録する
// これによりフックコールバック内の未捕捉例外も AppError に流れる
add_action('after_setup_theme', static function (): void {
  set_exception_handler(static function (\Throwable $e): void {
    AppError::abort($e);
  });
});

/**---------------------------------------------
 * アプリケーション起動クラス
 * ---------------------------------------------
 * - テーマ内の起動処理をまとめる入口
 * - WordPressの実行に必要な初期処理を束ねる
 * - 処理は書かない
 * - 登録と起動のみを行う
 */
class App
{
  /**
   * 各 WordPress 起動クラスを初期化
   *
   * app/ 配下でBootableWpHookInterface を実装したクラスが
   * HooksAutoLoader::handle() により自動 Boot される
   *
   * HooksAutoLoader::handle() 内で起きた例外をAppError::abort() で一括して安全停止する
   */
  public function boot(): void
  {
    try {
      HooksAutoLoader::handle();
      require_once __DIR__ . '/hooks.php';
      require_once __DIR__ . '/modules.php';
    } catch (\Throwable $throwable) {
      AppError::abort($throwable);
    }
  }
}
