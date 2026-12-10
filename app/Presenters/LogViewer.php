<?php

namespace App\Presenters;

use App\Helpers\Path;
use App\Services\Config;
use App\Services\Logger\AccessLogReader;
use App\Services\Logger\ActivityLogReader;
use App\Services\Logger\IpBlockManager;

/** ログビューワーのリクエストを解釈し、管理画面のテンプレートへ表示データを渡す。 */
class LogViewer
{
  /** 選択タブに必要なデータと、全タブ共通の不審アクセス件数を準備する。 */
  public static function prepare(array $request): array
  {
    $today = date('Y-m-d');
    $tab = sanitize_text_field($request['tab'] ?? 'access');
    if (!in_array($tab, ['activity', 'access', 'suspicious'], true)) {
      $tab = 'access';
    }

    $access = self::access($request);
    $data = match ($tab) {
      'activity' => self::activity($request, $today),
      'suspicious' => self::suspicious($request, $access),
      default => [],
    };

    return $data + $access + [
      'tab' => $tab,
      'today' => $today,
      'to_jst' => self::formatDate(...),
    ];
  }

  /** アクセスログの条件を確定し、一覧と不審アクセス情報を取得する。 */
  private static function access(array $request): array
  {
    $access_log_dir = rtrim(Path::root(), '/') . Config::get('logger.access.dir', '/storage/logs/access/');

    $access_period_raw  = sanitize_text_field($request['period'] ?? '7days');
    $access_period_data = AccessLogReader::resolvePeriod(
      $access_period_raw,
      sanitize_text_field($request['date_from'] ?? ''),
      sanitize_text_field($request['date_to']   ?? '')
    );
    $access_period    = $access_period_data['period'];
    $access_date_from = $access_period_data['date_from'];
    $access_date_to   = $access_period_data['date_to'];
    $access_page      = max(1, absint($request['paged'] ?? 1));
    $access_per_page  = 50;

    $f_ip           = sanitize_text_field($request['ip']         ?? '');
    $f_uri          = sanitize_text_field($request['uri']        ?? '');
    $f_method       = sanitize_text_field($request['method']     ?? '');
    $f_status       = sanitize_text_field($request['status']     ?? '');
    $f_request_id   = sanitize_text_field($request['request_id'] ?? '');
    $f_is_404       = isset($request['is_404'])       && $request['is_404']       === '1';
    $f_user_mode    = sanitize_text_field($request['user_mode']  ?? '');
    $f_ua           = sanitize_text_field($request['ua']         ?? '');
    $f_referer      = sanitize_text_field($request['referer']    ?? '');
    $f_show_admin   = isset($request['show_admin'])   && $request['show_admin']   === '1';
    $f_show_favicon = isset($request['show_favicon']) && $request['show_favicon'] === '1';
    $f_show_bots    = isset($request['show_bots'])    && $request['show_bots']    === '1';

    $access_result = AccessLogReader::query([
      'period'       => $access_period,
      'date_from'    => $access_date_from,
      'date_to'      => $access_date_to,
      'ip'           => $f_ip,
      'uri'          => $f_uri,
      'method'       => $f_method,
      'status'       => $f_status,
      'request_id'   => $f_request_id,
      'is_404'       => $f_is_404,
      'user_mode'    => $f_user_mode,
      'ua'           => $f_ua,
      'referer'      => $f_referer,
      'show_admin'   => $f_show_admin,
      'show_favicon' => $f_show_favicon,
      'show_bots'    => $f_show_bots,
      'page'         => $access_page,
      'per_page'     => $access_per_page,
    ]);

    $access_entries         = $access_result['entries'];
    $access_total           = $access_result['total'];
    $access_total_pages     = $access_result['total_pages'];
    $access_available_dates = $access_result['available_dates'];
    $access_all_methods     = $access_result['all_methods'];
    $access_all_statuses    = $access_result['all_statuses'];
    $suspicious_entries     = $access_result['suspicious_entries'];

    return compact(
      'access_period', 'access_date_from', 'access_date_to', 'access_page',
      'f_ip', 'f_uri', 'f_method', 'f_status', 'f_request_id', 'f_is_404', 'f_user_mode', 'f_ua',
      'f_referer', 'f_show_admin', 'f_show_favicon', 'f_show_bots',
      'access_entries', 'access_total', 'access_total_pages', 'access_available_dates',
      'access_all_methods', 'access_all_statuses', 'suspicious_entries', 'access_log_dir'
    );
  }

  /** アクティビティの表示条件を適用し、一覧とイベント表示情報を準備する。 */
  private static function activity(array $request, string $today): array
  {
    $act_today = $today;
    $log_dir = rtrim(Path::root(), '/') . Config::get('logger.activity.dir', '/storage/logs/activity/');

    $act_period_raw  = sanitize_text_field($request['act_period'] ?? '7days');
    $act_period_data = ActivityLogReader::resolvePeriod(
      $act_period_raw,
      sanitize_text_field($request['act_date_from'] ?? ''),
      sanitize_text_field($request['act_date_to']   ?? '')
    );
    $act_period    = $act_period_data['period'];
    $act_date_from = $act_period_data['date_from'];
    $act_date_to   = $act_period_data['date_to'];

    $event_filter   = sanitize_text_field($request['event']    ?? '');
    $ip_filter      = sanitize_text_field($request['ip']       ?? '');
    $ua_filter      = sanitize_text_field($request['act_ua']   ?? '');
    $user_id_filter = sanitize_text_field($request['act_user'] ?? '');
    $page           = max(1, absint($request['paged'] ?? 1));
    $per_page       = 50;

    $act_result = ActivityLogReader::query([
      'period'    => $act_period,
      'date_from' => $act_date_from,
      'date_to'   => $act_date_to,
      'event'     => $event_filter,
      'ip'        => $ip_filter,
      'ua'        => $ua_filter,
      'user_id'   => $user_id_filter,
      'page'      => $page,
      'per_page'  => $per_page,
    ]);

    $entries     = $act_result['entries'];
    $total       = $act_result['total'];
    $total_pages = $act_result['total_pages'];
    $ip_counts   = $act_result['ip_counts'];
    $event_types = $act_result['event_types'];

    $available_dates = $act_result['available_dates'] ?? null;
    if ($available_dates === null) {
      // 旧版の Reader が日付一覧を返さない場合は、日別ログのファイル名から復元する。
      $available_dates = [];
      foreach (glob(rtrim($log_dir, '/') . '/*.log') ?: [] as $file) {
        $date = basename($file, '.log');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1) {
          $available_dates[] = $date;
        }
      }
      rsort($available_dates);
    }

    $event_labels = [
      'post_updated'       => '投稿編集',
      'media_uploaded'     => 'メディア追加',
      'media_deleted'      => 'メディア削除',
      'file_edited'        => 'ファイル編集',
      'option_updated'     => '設定変更',
      'user_registered'    => 'ユーザー追加',
      'user_deleted'       => 'ユーザー削除',
      'user_role_changed'  => '権限変更',
      'plugin_activated'   => 'プラグイン有効化',
      'plugin_deactivated' => 'プラグイン無効化',
      'login_failed'       => 'ログイン失敗',
      'password_reset'     => 'PW リセット',
      'login'              => 'ログイン',
      'logout'             => 'ログアウト',
    ];

    $event_badge = [
      'post_updated'       => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
      'media_uploaded'     => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
      'media_deleted'      => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
      'file_edited'        => ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
      'option_updated'     => ['bg' => '#fdf4ff', 'color' => '#7e22ce', 'border' => '#e9d5ff'],
      'user_registered'    => ['bg' => '#f0fdf4', 'color' => '#166534', 'border' => '#bbf7d0'],
      'user_deleted'       => ['bg' => '#fef2f2', 'color' => '#991b1b', 'border' => '#fecaca'],
      'user_role_changed'  => ['bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa'],
      'plugin_activated'   => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
      'plugin_deactivated' => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
      'login_failed'       => ['bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fca5a5'],
      'password_reset'     => ['bg' => '#fff7ed', 'color' => '#b45309', 'border' => '#fde68a'],
      'login'              => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe'],
      'logout'             => ['bg' => '#f9fafb', 'color' => '#374151', 'border' => '#e5e7eb'],
    ];

    $option_labels = [
      'blogname'               => 'サイトタイトル',
      'blogdescription'        => 'キャッチフレーズ',
      'siteurl'                => 'WordPress アドレス (URL)',
      'home'                   => 'サイトアドレス (URL)',
      'admin_email'            => '管理者メールアドレス',
      'blogpublic'             => '検索エンジンの表示',
      'default_role'           => '新規ユーザーのデフォルト権限グループ',
      'timezone_string'        => 'タイムゾーン',
      'date_format'            => '日付フォーマット',
      'time_format'            => '時刻フォーマット',
      'start_of_week'          => '週の始まり',
      'show_on_front'          => 'ホームページの表示',
      'page_on_front'          => 'フロントページ',
      'page_for_posts'         => '投稿ページ',
      'posts_per_page'         => '1ページに表示する最大投稿数',
      'posts_per_rss'          => 'RSS/Atom フィードに表示する最新の投稿数',
      'default_comment_status' => '投稿のデフォルトコメント設定',
      'comment_moderation'     => 'コメント承認',
      'moderation_notify'      => '承認待ちコメントのメール通知',
      'permalink_structure'    => 'パーマリンク構造',
      'category_base'          => 'カテゴリーベース',
      'tag_base'               => 'タグベース',
      'thumbnail_size_w'       => 'サムネイル幅',
      'thumbnail_size_h'       => 'サムネイル高さ',
      'medium_size_w'          => '中サイズ幅',
      'medium_size_h'          => '中サイズ高さ',
      'large_size_w'           => '大サイズ幅',
      'large_size_h'           => '大サイズ高さ',
      'users_can_register'     => 'ユーザー登録',
    ];

    return compact(
      'act_today', 'log_dir', 'act_period', 'act_date_from', 'act_date_to',
      'event_filter', 'ip_filter', 'ua_filter', 'user_id_filter', 'page', 'entries',
      'total', 'total_pages', 'ip_counts', 'event_types', 'available_dates',
      'event_labels', 'event_badge', 'option_labels'
    );
  }

  /** 不審アクセスの期間とサブタブを確定し、必要な集計を準備する。 */
  private static function suspicious(array $request, array $access): array
  {
    $access_period = $access['access_period'];
    $access_date_from = $access['access_date_from'];
    $access_date_to = $access['access_date_to'];
    $suspicious_entries = $access['suspicious_entries'];

    $sus_period_raw  = sanitize_text_field($request['sus_period'] ?? '7days');
    $sus_period_data = AccessLogReader::resolvePeriod(
      $sus_period_raw,
      sanitize_text_field($request['sus_date_from'] ?? ''),
      sanitize_text_field($request['sus_date_to']   ?? '')
    );
    $sus_period_resolved   = $sus_period_data['period'];
    $sus_period_date_from  = $sus_period_data['date_from'];
    $sus_period_date_to    = $sus_period_data['date_to'];

    // 期間が変わっていたら再クエリする（デフォルト7daysはaccess_resultと同じなので再利用）
    if (
      $sus_period_resolved !== $access_period
      || $sus_period_date_from !== $access_date_from
      || $sus_period_date_to   !== $access_date_to
    ) {
      $suspicious_entries = iterator_to_array(
        AccessLogReader::suspiciousEntries($sus_period_date_from, $sus_period_date_to),
        false
      );
    }

    $block_state = IpBlockManager::snapshot();
    $auto_block = IpBlockManager::evaluate($block_state);
    $blocked_ips = $block_state['blocked'];
    $last_run = $block_state['last_run'];
    $release_history = $block_state['history']['releases'];
    uasort($release_history, static fn (array $a, array $b): int => $b['time'] <=> $a['time']);

    // サブタブ
    $sus_subtab = sanitize_text_field($request['sus_subtab'] ?? 'log');
    $sus_tabs = ['log' => '検知ログ', 'ranking' => '検知ランキング', 'blocklist' => 'ブロックリスト', 'releases' => '解除履歴', 'risks' => 'リスク一覧', 'rules' => '検出項目一覧'];
    if (!isset($sus_tabs[$sus_subtab])) {
      $sus_subtab = 'log';
    }

    $sus_filters = [
      'sus_status' => ['all' => 'すべて', 'open' => '未ブロック', 'blocked' => 'ブロック済み'],
      'sus_risk'   => ['all' => 'すべて', 'high' => '高リスクあり', 'medium' => '中リスクあり'],
      'sus_sort'   => ['recent' => '最終検知が新しい順', 'high' => '高リスク件数順'],
    ];
    $sus_selected = [];
    foreach ($sus_filters as $name => $options) {
      $value = sanitize_text_field($request[$name] ?? '');
      $sus_selected[$name] = isset($options[$value]) ? $value : array_key_first($options);
    }
    $sus_ip = sanitize_text_field($request['sus_ip'] ?? '');
    // URLエンコードを含むログも検索できるよう、URIの検索文字列はそのまま比較する。
    $sus_uri = is_string($request['sus_uri'] ?? null) ? trim(wp_unslash($request['sus_uri'])) : '';
    $sus_label = is_string($request['sus_label'] ?? null) ? trim(wp_unslash($request['sus_label'])) : '';
    $summary = [];
    $ip_sus_map = [];
    if ($sus_subtab === 'log') {
      $summary = self::summarizeSuspiciousAccess(
        $suspicious_entries, $blocked_ips, $sus_selected['sus_status'], $sus_selected['sus_risk'], $sus_selected['sus_sort'],
        $sus_ip, $sus_uri, $sus_label
      );
      $ip_sus_map = $summary['rows'];
    }
    $rule_descriptions = [];
    $suspicious_rules = [];
    $ranked_detections = $sus_subtab === 'ranking' ? self::rankDetections($suspicious_entries) : [];
    if (in_array($sus_subtab, ['rules', 'ranking'], true)) {
      $suspicious_rules = (array) Config::get('logger.suspicious_patterns', []);
      foreach ($suspicious_rules as $rule) {
        if (!empty($rule['label']) && !empty($rule['description'])) {
          $rule_descriptions[$rule['label']][$rule['description']] = true;
        }
      }
    }

    // サブタブURL生成用ベースパラメータ
    $sus_base_params = $sus_selected + [
      'sus_ip'        => $sus_ip,
      'sus_uri'       => $sus_uri,
      'sus_label'     => $sus_label,
      'page'          => 'log-viewer',
      'tab'           => 'suspicious',
      'sus_period'    => $sus_period_resolved,
      'sus_date_from' => $sus_period_resolved === 'custom' ? $sus_period_date_from : '',
      'sus_date_to'   => $sus_period_resolved === 'custom' ? $sus_period_date_to   : '',
    ];

    return compact(
      'sus_period_resolved', 'sus_period_date_from', 'sus_period_date_to', 'suspicious_entries',
      'sus_subtab', 'sus_tabs', 'sus_filters', 'sus_selected', 'sus_ip', 'sus_uri', 'sus_label',
      'summary', 'ip_sus_map', 'last_run', 'rule_descriptions', 'suspicious_rules',
      'ranked_detections', 'sus_base_params', 'blocked_ips', 'block_state', 'auto_block', 'release_history'
    );
  }

  /**
   * リスク件数・検出種別・最終検知日時を集計して、画面の絞り込みと並び順を適用する。
   *
   * @return array{rows: array, counts: array, ip_count: int}
   */
  private static function summarizeSuspiciousAccess(
    array $entries, array $blocked_ips, string $status, string $risk, string $sort,
    string $ip_filter = '', string $uri_filter = '', string $label_filter = ''
  ): array
  {
    $rows = [];
    $counts = ['high' => 0, 'medium' => 0, 'low' => 0];
    foreach ($entries as $entry) {
      $ip = $entry['ip'] ?: '不明';
      if (stripos($ip, $ip_filter) === false || !str_contains($entry['uri'] ?? '', $uri_filter)
        || ($label_filter !== '' && $entry['label'] !== $label_filter)) {
        continue;
      }
      $level = $entry['level'];
      $rows[$ip] ??= [
        'high' => 0,
        'medium' => 0,
        'low' => 0,
        'labels' => [],
        'last_seen' => '',
        'blocked' => in_array($ip, $blocked_ips, true),
      ];
      $counts[$level]++;
      $rows[$ip][$level]++;
      $rows[$ip]['labels'][$entry['label']] = true;
      $rows[$ip]['last_seen'] = max($rows[$ip]['last_seen'], $entry['datetime']);
    }

    $visible = array_filter($rows, static function (array $row) use ($status, $risk): bool {
      return ($status === 'all' || $row['blocked'] === ($status === 'blocked'))
        && ($risk === 'all' || $row[$risk] > 0);
    });
    uasort($visible, static function (array $a, array $b) use ($sort): int {
      if ($sort === 'high' && $a['high'] !== $b['high']) {
        return $b['high'] <=> $a['high'];
      }
      return strcmp($b['last_seen'], $a['last_seen']);
    });

    return ['rows' => $visible, 'counts' => $counts, 'ip_count' => count($rows)];
  }

  /**
   * 読み込み済みの検知を検出項目名で集計し、件数が多い順に返す。
   *
   * @return list<array{label: string, count: int, ip_count: int, top_ips: array<string,int>, level: string, last_seen: string}>
   */
  private static function rankDetections(array $entries): array
  {
    $rows = [];
    $priority = ['low' => 1, 'medium' => 2, 'high' => 3];
    foreach ($entries as $entry) {
      $label = $entry['label'];
      $level = $entry['level'];
      $rows[$label] ??= ['label' => $label, 'count' => 0, 'ips' => [], 'level' => $level, 'last_seen' => ''];
      $row = &$rows[$label];
      $row['count']++;
      if ($entry['ip'] !== '') {
        $ip = $entry['ip'];
        $row['ips'][$ip] = ($row['ips'][$ip] ?? 0) + 1;
      }
      if ($priority[$level] > $priority[$row['level']]) {
        $row['level'] = $level;
      }
      $row['last_seen'] = max($row['last_seen'], $entry['datetime']);
      unset($row);
    }

    foreach ($rows as &$row) {
      $row['ip_count'] = count($row['ips']);
      arsort($row['ips'], SORT_NUMERIC);
      $row['top_ips'] = array_slice($row['ips'], 0, 5, true);
      unset($row['ips']);
    }
    unset($row);

    usort($rows, static fn(array $a, array $b): int =>
      ($b['count'] <=> $a['count']) ?: strcmp($b['last_seen'], $a['last_seen']) ?: strcmp($a['label'], $b['label'])
    );
    return $rows;
  }

  /** ログの日時を管理画面の表示タイムゾーンに変換する。 */
  private static function formatDate(string $dt): string
  {
    try {
      $d = new \DateTimeImmutable($dt, new \DateTimeZone('UTC'));
      return $d->setTimezone(new \DateTimeZone('Asia/Tokyo'))->format('Y-m-d H:i:s');
    } catch (\Throwable) {
      return $dt;
    }
  }
}
