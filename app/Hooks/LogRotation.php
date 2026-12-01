<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Helpers\Path;
use App\Interfaces\BootableWpHookInterface;
use App\Services\Config;

/**---------------------------------------------
 * ログローテーションクラス
 * ---------------------------------------------
 * - WP Cron（日次）で古いログファイルを自動削除する
 * - 各ログチャンネルの retention_days を config/logger.php で設定する
 * - retention_days が未設定のチャンネルは削除対象外
 * - テーマ有効化時に cron スケジュールを登録し、無効化時に解除する
 */
class LogRotation implements BootableWpHookInterface
{
  private const CRON_HOOK = 'theme_log_rotation';
  private const SCHEDULE  = 'daily';

  /**
   * フック登録
   */
  public function boot(): void
  {
    add_action(self::CRON_HOOK, $this->rotate(...));
    add_action('after_switch_theme', $this->scheduleCron(...));
    add_action('switch_theme', $this->unscheduleCron(...));

    // スケジュールが未登録の場合は起動時に登録する（デプロイ後の初回など）
    if (!wp_next_scheduled(self::CRON_HOOK)) {
      $this->scheduleCron();
    }
  }

  /**
   * 全チャンネルのログを retention_days に従って削除する
   */
  public function rotate(): void
  {
    $channels = ['app', 'access', 'activity', 'error'];

    foreach ($channels as $channel) {
      $days = Config::get("logger.{$channel}.retention_days");
      $dir  = Config::get("logger.{$channel}.dir");

      // retention_days または dir が未設定のチャンネルはスキップ
      if (!$days || !$dir) {
        continue;
      }

      $full_dir = Path::root() . $dir;

      if (!is_dir($full_dir)) {
        continue;
      }

      $this->deleteOldLogs($full_dir, (int) $days);
    }
  }

  /**
   * 指定ディレクトリ内の retention_days より古いログファイルを削除する
   *
   * ファイル名が YYYY-MM-DD.log 形式であることを前提とする
   */
  private function deleteOldLogs(string $dir, int $retention_days): void
  {
    $threshold = strtotime("-{$retention_days} days");

    foreach (glob(rtrim($dir, '/') . '/*.log') as $file) {
      $basename = basename($file, '.log');

      // YYYY-MM-DD 形式以外は触らない
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $basename)) {
        continue;
      }

      $file_time = strtotime($basename);

      if ($file_time === false || $file_time >= $threshold) {
        continue;
      }

      @unlink($file);
    }
  }

  /**
   * WP Cron に日次スケジュールを登録する
   */
  public function scheduleCron(): void
  {
    if (!wp_next_scheduled(self::CRON_HOOK)) {
      // 毎日深夜 2:00（JST）に実行
      $start = strtotime('today 02:00:00', time());
      wp_schedule_event($start, self::SCHEDULE, self::CRON_HOOK);
    }
  }

  /**
   * WP Cron スケジュールを解除する（テーマ切り替え時）
   */
  public function unscheduleCron(): void
  {
    $timestamp = wp_next_scheduled(self::CRON_HOOK);

    if ($timestamp) {
      wp_unschedule_event($timestamp, self::CRON_HOOK);
    }
  }
}
