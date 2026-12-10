<?php

declare(strict_types=1);

namespace App\Services\Logger;

use App\Helpers\Path;
use App\Services\Config;

/**
 * アクセスログ読み込み・フィルタリングサービス
 *
 * - /storage/logs/access/ の日別ログファイルを読み込む
 * - 期間・各種条件でフィルタリングしてページネーション結果を返す
 * - 不審アクセスの検出も担う
 */
class AccessLogReader
{
  /** 危険度の優先順位 */
  private const LEVEL_PRIORITY = [
    'low'    => 1,
    'medium' => 2,
    'high'   => 3,
  ];

  /** URLデコードの最大回数 */
  private const MAX_DECODE_DEPTH = 2;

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
   * URIを正規化して検知対象の文字列を生成する
   *
   * - 元の文字列を保持する
   * - URLデコードは最大2回まで行う
   * - クエリ文字列では + を空白として扱う
   *
   * @return list<string>
   */
  private static function normalizeUri(string $value, bool $is_query = false): array
  {
    $values = [$value];
    $current = $value;

    for ($i = 0; $i < self::MAX_DECODE_DEPTH; $i++) {
      $decoded = $is_query && $i === 0
        ? urldecode($current)
        : rawurldecode($current);

      if ($decoded === $current) {
        break;
      }

      $values[] = $decoded;
      $current = $decoded;
    }

    return array_values(array_unique($values));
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
   * 不審アクセスを検出する
   *
   * - URI・パス・クエリ文字列・User-Agentを個別に検査する
   * - 複数のパターンに一致した場合は危険度の高いものを優先する
   * - 1リクエストにつき1件の検出結果を返す
   */
  private static function detectSuspicious(string $datetime, array $ctx): ?array
  {
    $uri = (string) ($ctx['uri'] ?? '');
    $ua  = (string) ($ctx['ua'] ?? '');

    // デコード前にパスとクエリ文字列を分離する
    $parts = explode('?', $uri, 2);
    $path  = $parts[0] ?? '';
    $query = $parts[1] ?? '';

    $targets = [
      'uri'   => self::normalizeUri($uri),
      'path'  => self::normalizeUri($path),
      'query' => self::normalizeUri($query, true),
      'ua'    => [$ua],
    ];

    $matched = null;
    $highest_priority = 0;

    foreach ((array) config('logger.suspicious_patterns', []) as $sp) {
      $field    = $sp['field'] ?? 'uri';
      $subjects = $targets[$field] ?? [];
      $priority = self::LEVEL_PRIORITY[$sp['level']] ?? 0;

      // 一致済みの危険度以下のパターンは検査しない
      if ($priority <= $highest_priority) {
        continue;
      }

      foreach ($subjects as $subject) {
        if ($subject === '') {
          continue;
        }

        if (preg_match($sp['pattern'], $subject) === 1) {
          $matched = $sp;
          $highest_priority = $priority;
          break;
        }
      }

      // 最高危険度に達した場合は検査を終了する
      if ($highest_priority >= self::LEVEL_PRIORITY['high']) {
        break;
      }
    }

    if ($matched === null) {
      return null;
    }

    return [
      'datetime' => $datetime,
      'label'    => $matched['label'],
      'level'    => $matched['level'],
      'uri'      => $uri,
      'ua'       => $ua,
      // 不審アクセスの調査・遮断には接続元アドレスを使う。
      'ip'       => filter_var($ctx['ip'] ?? '', FILTER_VALIDATE_IP) ?: '',
      'status'   => $ctx['status'] ?? '',
    ];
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

        if (!preg_match('/^\[(.+?)\] \w+\.INFO: \S+ (\{.*\}) \[\]$/', $line, $m)) {
          continue;
        }

        $ctx = json_decode($m[2], true);

        if (!is_array($ctx)) {
          continue;
        }

        yield [
          'datetime' => $m[1],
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
  private static function matchesFilters(array $ctx, array $params): bool
  {
    $ip = self::getIp($ctx);

    if (!empty($params['ip']) && $ip !== $params['ip']) {
      return false;
    }

    if (!empty($params['uri']) && !str_contains((string) ($ctx['uri'] ?? ''), $params['uri'])) {
      return false;
    }

    if (!empty($params['method']) && ($ctx['method'] ?? '') !== $params['method']) {
      return false;
    }

    if (!empty($params['status']) && (string) ($ctx['status'] ?? '') !== (string) $params['status']) {
      return false;
    }

    if (!empty($params['request_id']) && !str_contains((string) ($ctx['request_id'] ?? ''), $params['request_id'])) {
      return false;
    }

    if (!empty($params['is_404']) && !($ctx['is_404'] ?? false)) {
      return false;
    }

    if (!empty($params['referer']) && !str_contains((string) ($ctx['referer'] ?? ''), $params['referer'])) {
      return false;
    }

    if (!empty($params['ua']) && !str_contains((string) ($ctx['ua'] ?? ''), $params['ua'])) {
      return false;
    }

    if (($params['user_mode'] ?? '') === 'loggedin' && !($ctx['user_id'] ?? 0)) {
      return false;
    }

    if (($params['user_mode'] ?? '') === 'guest' && ($ctx['user_id'] ?? 0)) {
      return false;
    }

    return true;
  }

  /**
   * 指定期間の検知ログを返し、指定されたIP・URI・検出項目で絞り込む。
   *
   * @return \Generator<int, array>
   */
  public static function suspiciousEntries(
    string $date_from, string $date_to, ?string $ip = null, string $uri = '', string $label = ''
  ): \Generator
  {
    $log_dir = self::getLogDirectory();
    foreach (self::getAvailableDates($log_dir) as $date) {
      if ($date < $date_from || $date > $date_to) {
        continue;
      }
      foreach (self::readEntries($log_dir . $date . '.log') as $entry) {
        $ctx = $entry['context'];
        if ($ip !== null && (filter_var($ctx['ip'] ?? '', FILTER_VALIDATE_IP) ?: '') !== $ip) {
          continue;
        }
        if (!str_contains((string) ($ctx['uri'] ?? ''), $uri)) {
          continue;
        }
        $detected = self::detectSuspicious($entry['datetime'], $ctx);
        if ($detected !== null && ($label === '' || $detected['label'] === $label)) {
          yield $detected;
        }
      }
    }
  }

  /** 設定されたアクセスログディレクトリを返す。 */
  private static function getLogDirectory(): string
  {
    return rtrim(rtrim(Path::root(), '/') . Config::get('logger.access.dir', '/storage/logs/access/'), '/') . '/';
  }

  /**
   * ログを読み込んでフィルタリング・ページネーション結果を返す
   *
   * @param array{
   *   period: string,
   *   date_from: string,
   *   date_to: string,
   *   ip: string,
   *   uri: string,
   *   method: string,
   *   status: string,
   *   request_id: string,
   *   is_404: bool,
   *   user_mode: string,
   *   ua: string,
   *   referer: string,
   *   show_admin: bool,
   *   show_favicon: bool,
   *   show_bots: bool,
   *   page: int,
   *   per_page: int,
   * } $params
   * @return array{
   *   entries: list<array>,
   *   total: int,
   *   total_pages: int,
   *   available_dates: list<string>,
   *   all_methods: array<string,true>,
   *   all_statuses: array<string,true>,
   *   suspicious_entries: list<array>,
   * }
   */
  public static function query(array $params): array
  {
    $log_dir = self::getLogDirectory();

    // 利用可能な日付一覧を取得
    $available_dates = self::getAvailableDates($log_dir);

    $date_from = $params['date_from'];
    $date_to   = $params['date_to'];

    // 対象日付を絞り込む
    $target_dates = array_values(array_filter(
      $available_dates,
      fn(string $d) => $d >= $date_from && $d <= $date_to
    ));

    $filtered       = [];
    $admin_entries  = [];
    $suspicious     = [];
    $all_methods    = [];
    $all_statuses   = [];

    foreach ($target_dates as $target_date) {
      $log_file = $log_dir . $target_date . '.log';

      foreach (self::readEntries($log_file) as $entry) {
        $ctx = $entry['context'];
        $uri = (string) ($ctx['uri'] ?? '');

        // 不審アクセス検出
        $detected = self::detectSuspicious($entry['datetime'], $ctx);

        if ($detected !== null) {
          $suspicious[] = $detected;
        }

        // /wp-admin は別バケツ
        $is_admin_path = str_starts_with($uri, '/wp-admin')
          || (bool) preg_match('#^/.+/wp-admin#', $uri);

        if ($is_admin_path) {
          if (empty($params['show_admin'])) {
            continue;
          }
        } else {
          if (empty($params['show_favicon']) && $uri === '/favicon.ico') {
            continue;
          }

          if (empty($params['show_bots']) && preg_match('#^/(robots\.txt|sitemap.*\.xml)$#i', $uri)) {
            continue;
          }
        }

        // 検索条件による絞り込み前に選択肢を集計する
        if ($ctx['method'] ?? '') {
          $all_methods[$ctx['method']] = true;
        }

        if ($ctx['status'] ?? '') {
          $all_statuses[(string) $ctx['status']] = true;
        }

        // フィルタリング
        if (!self::matchesFilters($ctx, $params)) {
          continue;
        }

        if ($is_admin_path) {
          $admin_entries[] = $entry;
        } else {
          $filtered[] = $entry;
        }
      }
    }

    // 管理画面アクセスを統合する
    if (!empty($params['show_admin'])) {
      $filtered = array_merge($filtered, $admin_entries);
    }

    ksort($all_methods);
    ksort($all_statuses);

    // 新しい順にソート
    usort($filtered, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));

    $total    = count($filtered);
    $per_page = max(1, (int) $params['per_page']);
    $page     = max(1, (int) $params['page']);

    return [
      'entries'            => array_slice($filtered, ($page - 1) * $per_page, $per_page),
      'total'              => $total,
      'total_pages'        => (int) ceil($total / $per_page),
      'available_dates'    => $available_dates,
      'all_methods'        => $all_methods,
      'all_statuses'       => $all_statuses,
      'suspicious_entries' => $suspicious,
    ];
  }
}
