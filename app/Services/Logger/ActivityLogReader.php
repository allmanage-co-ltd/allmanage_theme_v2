<?php

declare(strict_types=1);

namespace App\Services\Logger;

use App\Helpers\Path;
use App\Services\Config;

/**
 * アクティビティログ読み込み・フィルタリングサービス
 *
 * - /storage/logs/activity/ の日別ログファイルを読み込む
 * - 期間・各種条件でフィルタリングしてページネーション結果を返す
 */
class ActivityLogReader
{
  /**
   * 期間文字列から date_from / date_to を解決する
   *
   * @return array{period: string, date_from: string, date_to: string}
   */
  public static function resolvePeriod(string $period, string $date_from = '', string $date_to = ''): array
  {
    $today = date('Y-m-d');

    switch ($period) {
      case 'today':
        return ['period' => 'today', 'date_from' => $today, 'date_to' => $today];

      case '30days':
        return ['period' => '30days', 'date_from' => date('Y-m-d', strtotime('-29 days')), 'date_to' => $today];

      case '60days':
        return ['period' => '60days', 'date_from' => date('Y-m-d', strtotime('-59 days')), 'date_to' => $today];

      case 'all':
        return ['period' => 'all', 'date_from' => '2000-01-01', 'date_to' => $today];

      case 'custom':
        $from = $date_from ?: $today;
        $to   = $date_to ?: $today;

        if ($from > $to) {
          [$from, $to] = [$to, $from];
        }

        return ['period' => 'custom', 'date_from' => $from, 'date_to' => $to];

      default:
        return ['period' => '7days', 'date_from' => date('Y-m-d', strtotime('-6 days')), 'date_to' => $today];
    }
  }

  /**
   * ログコンテキストからIPアドレスを取得する
   *
   * 既存のIP表示・検索仕様を維持する
   */
  private static function getIp(array $ctx): string
  {
    return (string) (($ctx['xff'] ?? '') ?: ($ctx['ip'] ?? ''));
  }

  /**
   * 利用可能なログファイルの日付一覧を取得する
   *
   * @return list<string>
   */
  private static function getAvailableDates(string $log_dir): array
  {
    $available_dates = [];

    if (!is_dir($log_dir)) {
      return $available_dates;
    }

    foreach (glob($log_dir . '*.log') ?: [] as $file) {
      $date = basename($file, '.log');

      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        continue;
      }

      $available_dates[] = $date;
    }

    rsort($available_dates);

    return $available_dates;
  }

  /**
   * ログファイルを1行ずつ読み込む
   *
   * @return \Generator
   */
  private static function readEntries(string $log_file): \Generator
  {
    if (!is_file($log_file) || !is_readable($log_file)) {
      return;
    }

    $handle = @fopen($log_file, 'rb');

    if ($handle === false) {
      return;
    }

    try {
      while (($line = fgets($handle)) !== false) {
        $line = rtrim($line, "\r\n");

        if (!preg_match('/^\[(.+?)\] \w+\.INFO: (\S+) (\{.*\}) \[\]$/', $line, $m)) {
          continue;
        }

        $ctx = json_decode($m[3], true);

        if (!is_array($ctx)) {
          continue;
        }

        yield [
          'datetime' => $m[1],
          'event'    => $m[2],
          'context'  => $ctx,
        ];
      }
    } finally {
      fclose($handle);
    }
  }

  /**
   * フィルタリング条件に一致するか判定する
   */
  private static function matchesFilters(array $entry, array $params): bool
  {
    $ctx = $entry['context'];
    $ip  = self::getIp($ctx);

    if (!empty($params['event']) && ($entry['event'] ?? '') !== $params['event']) {
      return false;
    }

    if (!empty($params['ip']) && $ip !== $params['ip']) {
      return false;
    }

    if (!empty($params['ua']) && !str_contains((string) ($ctx['ua'] ?? ''), $params['ua'])) {
      return false;
    }

    if (!empty($params['user_id']) && (string) ($ctx['user_id'] ?? '') !== (string) $params['user_id']) {
      return false;
    }

    return true;
  }

  /**
   * ログを読み込んでフィルタリング・ページネーション結果を返す
   *
   * @param array{
   *   period: string,
   *   date_from: string,
   *   date_to: string,
   *   event: string,
   *   ip: string,
   *   ua: string,
   *   user_id: string,
   *   page: int,
   *   per_page: int,
   * } $params
   * @return array{
   *   entries: list<array>,
   *   total: int,
   *   total_pages: int,
   *   available_dates: list<string>,
   *   ip_counts: array<string,int>,
   *   event_types: list<string>,
   * }
   */
  public static function query(array $params): array
  {
    $log_dir = rtrim(Path::root(), '/') . Config::get('logger.activity.dir', '/storage/logs/activity/');
    $log_dir = rtrim($log_dir, '/') . '/';

    // 利用可能な日付一覧を取得
    $available_dates = self::getAvailableDates($log_dir);

    $date_from = $params['date_from'];
    $date_to   = $params['date_to'];

    // 対象日付を絞り込む
    $target_dates = array_values(array_filter(
      $available_dates,
      fn(string $d) => $d >= $date_from && $d <= $date_to
    ));

    $filtered = [];

    foreach ($target_dates as $target_date) {
      $log_file = $log_dir . $target_date . '.log';

      foreach (self::readEntries($log_file) as $entry) {
        // フィルタリング
        if (!self::matchesFilters($entry, $params)) {
          continue;
        }

        $filtered[] = $entry;
      }
    }

    // 新しい順にソート
    usort($filtered, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));

    // IP別カウント（フィルタ後）
    $ip_counts = [];

    foreach ($filtered as $entry) {
      $ip = self::getIp($entry['context']);

      if ($ip !== '') {
        $ip_counts[$ip] = ($ip_counts[$ip] ?? 0) + 1;
      }
    }

    arsort($ip_counts);

    $total    = count($filtered);
    $per_page = max(1, (int) $params['per_page']);
    $page     = max(1, (int) $params['page']);

    // event_types はフィルタ後全件から収集する（ページネーション前）
    $event_types = array_values(array_unique(array_map(
      fn(array $e) => (string) ($e['event'] ?? ''),
      $filtered
    )));
    sort($event_types);

    return [
      'entries'     => array_slice($filtered, ($page - 1) * $per_page, $per_page),
      'total'       => $total,
      'total_pages' => (int) ceil($total / $per_page),
      'available_dates' => $available_dates,
      'ip_counts'   => $ip_counts,
      'event_types' => $event_types,
    ];
  }
}
