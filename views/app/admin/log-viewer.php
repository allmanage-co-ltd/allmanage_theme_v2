<?php

use App\Services\Config;

/**
 * ログビューワー管理画面
 *
 * - activity タブ: /storage/logs/activity/ の日別ログ（管理画面操作）
 * - access タブ:   /storage/logs/access/   の日別ログ（サイトアクセス）
 * - manage_options 権限チェックは RegisterOptionPage 側で行っている
 */

if (!current_user_can('manage_options')) {
  wp_die('権限がありません');
}

// ---- タブ切り替え ----

$tab = sanitize_text_field($_GET['tab'] ?? 'activity');
if (!in_array($tab, ['activity', 'access'], true)) {
  $tab = 'activity';
}

// ---- JST変換ヘルパー ----

$to_jst = static function (string $dt): string {
  try {
    $d = new \DateTimeImmutable($dt, new \DateTimeZone('UTC'));
    return $d->setTimezone(new \DateTimeZone('Asia/Tokyo'))->format('Y-m-d H:i:s');
  } catch (\Throwable) {
    return $dt;
  }
};

// ================================================================
// アクセスログ用データ準備
// ================================================================

$access_log_dir  = rtrim(\App\Helpers\Path::root(), '/') . Config::get('logger.access.dir', '/storage/logs/access/');
$access_date     = sanitize_text_field($_GET['log_date'] ?? date('Y-m-d'));
$access_page     = max(1, absint($_GET['paged'] ?? 1));
$access_per_page = 50;

// 絞り込みパラメータ
$f_ip        = sanitize_text_field($_GET['ip'] ?? '');
$f_uri       = sanitize_text_field($_GET['uri'] ?? '');
$f_method    = sanitize_text_field($_GET['method'] ?? '');
$f_status    = sanitize_text_field($_GET['status'] ?? '');
$f_request_id = sanitize_text_field($_GET['request_id'] ?? '');
$f_is_404     = isset($_GET['is_404']) && $_GET['is_404'] === '1';
$f_user_mode  = sanitize_text_field($_GET['user_mode'] ?? '');  // '' / 'loggedin' / 'guest'
$f_referer    = sanitize_text_field($_GET['referer'] ?? '');

$access_available_dates = [];
if (is_dir($access_log_dir)) {
  foreach (glob($access_log_dir . '*.log') as $file) {
    $access_available_dates[] = basename($file, '.log');
  }
  rsort($access_available_dates);
}

// ---- ログ読み込み ----

$access_all_entries = [];
$access_log_file    = $access_log_dir . $access_date . '.log';

if (file_exists($access_log_file)) {
  $lines = file($access_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  foreach ($lines as $line) {
    if (preg_match('/^\[(.+?)\] \w+\.INFO: \S+ (\{.*\}) \[\]$/', $line, $m)) {
      $ctx = json_decode($m[2], true) ?? [];
      // /wp-admin/ へのリクエストは除外
      if (str_starts_with($ctx['uri'] ?? '', '/wp-admin')) {
        continue;
      }
      $access_all_entries[] = ['datetime' => $m[1], 'context' => $ctx];
    }
  }
}

// ---- フィルタリング用の選択肢収集（全エントリから） ----

$access_all_methods    = [];
$access_all_statuses   = [];
$access_ip_counts = [];

foreach ($access_all_entries as $e) {
  $ctx = $e['context'];
  $ip  = ($ctx['xff'] ?? '') ?: ($ctx['ip'] ?? '');

  if ($ctx['method'] ?? '') $access_all_methods[$ctx['method']] = true;
  if ($ctx['status'] ?? '') $access_all_statuses[(string)$ctx['status']] = true;
  if ($ip) $access_ip_counts[$ip] = ($access_ip_counts[$ip] ?? 0) + 1;
}

ksort($access_all_methods);
ksort($access_all_statuses);
arsort($access_ip_counts);

// ---- 絞り込み ----

$access_filtered = array_values(array_filter($access_all_entries, function ($e) use (
  $f_ip, $f_uri, $f_method, $f_status, $f_request_id, $f_is_404, $f_user_mode, $f_referer
) {
  $ctx = $e['context'];
  $ip  = ($ctx['xff'] ?? '') ?: ($ctx['ip'] ?? '');

  if ($f_ip && $ip !== $f_ip) return false;
  if ($f_uri && !str_contains($ctx['uri'] ?? '', $f_uri)) return false;
  if ($f_method && ($ctx['method'] ?? '') !== $f_method) return false;
  if ($f_status && (string)($ctx['status'] ?? '') !== $f_status) return false;
  if ($f_request_id && !str_contains($ctx['request_id'] ?? '', $f_request_id)) return false;
  if ($f_is_404 && !($ctx['is_404'] ?? false)) return false;
  if ($f_referer && !str_contains($ctx['referer'] ?? '', $f_referer)) return false;

  if ($f_user_mode === 'loggedin' && !($ctx['user_id'] ?? 0)) return false;
  if ($f_user_mode === 'guest' && ($ctx['user_id'] ?? 0)) return false;

  return true;
}));

$access_filtered    = array_reverse($access_filtered);
$access_total       = count($access_filtered);
$access_total_pages = (int) ceil($access_total / $access_per_page);
$access_entries     = array_slice($access_filtered, ($access_page - 1) * $access_per_page, $access_per_page);

// ================================================================
// アクティビティログ用データ準備
// ================================================================

$log_dir      = rtrim(\App\Helpers\Path::root(), '/') . Config::get('logger.activity.dir', '/storage/logs/activity/');
$date         = sanitize_text_field($_GET['log_date'] ?? date('Y-m-d'));
$event_filter = sanitize_text_field($_GET['event'] ?? '');
$ip_filter    = sanitize_text_field($_GET['ip'] ?? '');
$page         = max(1, absint($_GET['paged'] ?? 1));
$per_page     = 50;

$available_dates = [];
if (is_dir($log_dir)) {
  foreach (glob($log_dir . '*.log') as $file) {
    $available_dates[] = basename($file, '.log');
  }
  rsort($available_dates);
}

$log_file    = $log_dir . $date . '.log';
$all_entries = [];

if (file_exists($log_file)) {
  $lines = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  foreach ($lines as $line) {
    if (preg_match('/^\[(.+?)\] \w+\.INFO: (\S+) (\{.*\}) \[\]$/', $line, $m)) {
      $context       = json_decode($m[3], true) ?? [];
      $all_entries[] = [
        'datetime' => $m[1],
        'event'    => $m[2],
        'context'  => $context,
      ];
    }
  }
}

$event_types = array_unique(array_column($all_entries, 'event'));
sort($event_types);

$filtered = array_values(array_filter($all_entries, function ($e) use ($event_filter, $ip_filter) {
  if ($event_filter && $e['event'] !== $event_filter) {
    return false;
  }
  if ($ip_filter) {
    $ip = ($e['context']['xff'] ?? '') ?: ($e['context']['ip'] ?? '');
    if ($ip !== $ip_filter) {
      return false;
    }
  }
  return true;
}));

$filtered    = array_reverse($filtered);
$total       = count($filtered);
$total_pages = (int) ceil($total / $per_page);
$entries     = array_slice($filtered, ($page - 1) * $per_page, $per_page);

$ip_counts = [];
foreach ($filtered as $e) {
  $ip = ($e['context']['xff'] ?? '') ?: ($e['context']['ip'] ?? '');
  if ($ip) {
    $ip_counts[$ip] = ($ip_counts[$ip] ?? 0) + 1;
  }
}
arsort($ip_counts);

$event_labels = [
  'post_updated'      => '投稿編集',
  'media_uploaded'    => 'メディア追加',
  'media_deleted'     => 'メディア削除',
  'file_edited'       => 'ファイル編集',
  'option_updated'    => '設定変更',
  'user_registered'   => 'ユーザー追加',
  'user_deleted'      => 'ユーザー削除',
  'user_role_changed' => '権限変更',
  'plugin_activated'  => 'プラグイン有効化',
  'plugin_deactivated'=> 'プラグイン無効化',
  'login_failed'      => 'ログイン失敗',
  'password_reset'    => 'PW リセット',
  'login'             => 'ログイン',
  'logout'            => 'ログアウト',
];

$event_badge = [
  'post_updated'      => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
  'media_uploaded'    => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
  'media_deleted'     => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
  'file_edited'       => ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
  'option_updated'    => ['bg' => '#fdf4ff', 'color' => '#7e22ce', 'border' => '#e9d5ff'],
  'user_registered'   => ['bg' => '#f0fdf4', 'color' => '#166534', 'border' => '#bbf7d0'],
  'user_deleted'      => ['bg' => '#fef2f2', 'color' => '#991b1b', 'border' => '#fecaca'],
  'user_role_changed' => ['bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa'],
  'plugin_activated'  => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
  'plugin_deactivated'=> ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
  'login_failed'      => ['bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fca5a5'],
  'password_reset'    => ['bg' => '#fff7ed', 'color' => '#b45309', 'border' => '#fde68a'],
  'login'             => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe'],
  'logout'            => ['bg' => '#f9fafb', 'color' => '#374151', 'border' => '#e5e7eb'],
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

?>
<div class="wrap">
  <div class="lv-tool">

    <!-- ヘッダー -->
    <div class="lv-header">
      <h1>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M9 12h6M9 16h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        </svg>
        ログビューワー
      </h1>
    </div>

    <!-- タブ -->
    <div class="lv-tabs">
      <a class="lv-tab <?= $tab === 'activity' ? '-active' : '' ?>"
         href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=activity')) ?>">
        アクティビティ
      </a>
      <a class="lv-tab <?= $tab === 'access' ? '-active' : '' ?>"
         href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access')) ?>">
        アクセスログ
      </a>
    </div>

    <?php if ($tab === 'access') : ?>

      <?php if (empty($access_available_dates)) : ?>
        <div class="lv-empty-state">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
            <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          <p>ログファイルが見つかりません</p>
          <code><?= esc_html($access_log_dir) ?></code>
        </div>
      <?php else : ?>

        <div class="lv-layout">

          <!-- 左：絞り込みパネル -->
          <div class="lv-layout__side">
            <div class="lv-panel">
              <div class="lv-panel__head">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
                絞り込み
              </div>
              <form method="get" class="lv-side-filter" id="access-filter-form">
                <input type="hidden" name="page" value="log-viewer">
                <input type="hidden" name="tab" value="access">

                <!-- 日付 -->
                <div class="lv-side-field">
                  <label>日付</label>
                  <select name="log_date" onchange="this.form.submit()">
                    <?php foreach ($access_available_dates as $d) : ?>
                      <option value="<?= esc_attr($d) ?>" <?= selected($d, $access_date, false) ?>><?= esc_html($d) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- IP -->
                <div class="lv-side-field">
                  <label>IP</label>
                  <select name="ip" onchange="this.form.submit()">
                    <option value="">すべて</option>
                    <?php foreach (array_keys($access_ip_counts) as $ip_opt) : ?>
                      <option value="<?= esc_attr($ip_opt) ?>" <?= selected($ip_opt, $f_ip, false) ?>><?= esc_html($ip_opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- URI -->
                <div class="lv-side-field">
                  <label>URI（部分一致）</label>
                  <input type="text" name="uri" value="<?= esc_attr($f_uri) ?>" placeholder="/news" class="lv-text-input">
                </div>

                <!-- Method -->
                <div class="lv-side-field">
                  <label>Method</label>
                  <select name="method" onchange="this.form.submit()">
                    <option value="">すべて</option>
                    <?php foreach (array_keys($access_all_methods) as $m_opt) : ?>
                      <option value="<?= esc_attr($m_opt) ?>" <?= selected($m_opt, $f_method, false) ?>><?= esc_html($m_opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Status -->
                <div class="lv-side-field">
                  <label>Status</label>
                  <select name="status" onchange="this.form.submit()">
                    <option value="">すべて</option>
                    <?php foreach (array_keys($access_all_statuses) as $s_opt) : ?>
                      <option value="<?= esc_attr($s_opt) ?>" <?= selected($s_opt, $f_status, false) ?>><?= esc_html($s_opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Request ID -->
                <div class="lv-side-field">
                  <label>Request ID（部分一致）</label>
                  <input type="text" name="request_id" value="<?= esc_attr($f_request_id) ?>" placeholder="abc-123" class="lv-text-input">
                </div>

                <!-- ユーザー -->
                <div class="lv-side-field">
                  <label>ユーザー</label>
                  <select name="user_mode" onchange="this.form.submit()">
                    <option value="" <?= selected('', $f_user_mode, false) ?>>すべて</option>
                    <option value="loggedin" <?= selected('loggedin', $f_user_mode, false) ?>>ログイン済み</option>
                    <option value="guest" <?= selected('guest', $f_user_mode, false) ?>>未ログイン</option>
                  </select>
                </div>

                <!-- Referer -->
                <div class="lv-side-field">
                  <label>Referer（部分一致）</label>
                  <input type="text" name="referer" value="<?= esc_attr($f_referer) ?>" placeholder="example.com" class="lv-text-input">
                </div>

                <!-- 404のみ -->
                <div class="lv-side-field lv-side-field--check">
                  <label class="lv-check-label">
                    <input type="checkbox" name="is_404" value="1" <?= checked($f_is_404, true, false) ?> onchange="this.form.submit()">
                    404 のみ表示
                  </label>
                </div>

                <button type="submit" class="lv-btn lv-btn--primary">絞り込む</button>

                <?php if ($f_ip || $f_uri || $f_method || $f_status || $f_request_id || $f_user_mode || $f_referer || $f_is_404) : ?>
                  <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access&log_date=' . $access_date)) ?>" class="lv-btn lv-btn--reset">リセット</a>
                <?php endif; ?>

                <div class="lv-side-meta">
                  <strong><?= number_format($access_total) ?></strong> 件（wp-admin除く）
                </div>
              </form>
            </div>

            <!-- IP出現一覧 -->
            <div class="lv-panel">
              <div class="lv-panel__head">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                  <circle cx="12" cy="9" r="2.5" stroke="currentColor" stroke-width="1.5" />
                </svg>
                出現IP一覧
                <span class="lv-panel__count"><?= count($access_ip_counts) ?> 件</span>
              </div>
              <?php if (empty($access_ip_counts)) : ?>
                <p class="lv-panel__empty">データなし</p>
              <?php else :
                $max_cnt = max($access_ip_counts);
              ?>
                <ul class="lv-ip-list">
                  <?php foreach ($access_ip_counts as $ip_addr => $cnt) : ?>
                    <li class="lv-ip-item">
                      <div class="lv-ip-bar" style="width:<?= (int) round($cnt / $max_cnt * 100) ?>%"></div>
                      <span class="lv-ip-addr"><?= esc_html($ip_addr) ?></span>
                      <span class="lv-ip-cnt"><?= (int) $cnt ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>

          <!-- 右：テーブル -->
          <div class="lv-layout__main">
            <?php if (empty($access_entries)) : ?>
              <div class="lv-empty-state">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
                  <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
                  <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
                </svg>
                <p>条件に一致するログがありません</p>
              </div>
            <?php else : ?>
              <div class="lv-card">
                <table class="lv-table">
                  <thead>
                    <tr>
                      <th style="width:145px">日時 (JST)</th>
                      <th style="width:55px">Method</th>
                      <th>URI</th>
                      <th style="width:55px">Status</th>
                      <th style="width:115px">IP</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($access_entries as $idx => $entry) :
                      $ctx     = $entry['context'];
                      $status  = (int) ($ctx['status'] ?? 0);
                      $is_404  = (bool) ($ctx['is_404'] ?? false);
                      $method  = $ctx['method'] ?? 'GET';
                      $ip      = ($ctx['xff'] ?? '') ?: ($ctx['ip'] ?? '');
                      $row_id  = 'ac-row-' . $idx;

                      $status_color = $is_404
                        ? '#b91c1c'
                        : ($status >= 500 ? '#c2410c' : '#18181b');
                    ?>
                      <!-- メイン行（クリックで詳細展開） -->
                      <tr class="lv-row-main" data-target="<?= $row_id ?>" role="button" tabindex="0">
                        <td class="lv-mono lv-muted"><?= esc_html($to_jst($entry['datetime'])) ?></td>
                        <td class="lv-mono" style="font-size:.6875rem;color:<?= $method === 'POST' ? '#7e22ce' : '#3f3f46' ?>"><?= esc_html($method) ?></td>
                        <td class="lv-mono" style="font-size:.75rem;word-break:break-all">
                          <?= esc_html($ctx['uri'] ?? '') ?>
                          <?php if ($ctx['query'] ?? '') : ?>
                            <span class="lv-muted">?<?= esc_html($ctx['query']) ?></span>
                          <?php endif; ?>
                          <?php if ($is_404) : ?>
                            <span class="lv-badge-404">404</span>
                          <?php endif; ?>
                        </td>
                        <td class="lv-mono" style="font-weight:600;color:<?= esc_attr($status_color) ?>"><?= $status ?></td>
                        <td class="lv-mono lv-muted"><?= esc_html($ip) ?></td>
                      </tr>
                      <!-- 詳細行（アコーディオン） -->
                      <tr class="lv-row-detail" id="<?= $row_id ?>" hidden>
                        <td colspan="5">
                          <div class="lv-detail-grid">
                            <?php if ($ctx['request_id'] ?? '') : ?>
                              <div class="lv-detail-item">
                                <span class="lv-detail-key">Request ID</span>
                                <code class="lv-code"><?= esc_html($ctx['request_id']) ?></code>
                              </div>
                            <?php endif; ?>

                            <div class="lv-detail-item">
                              <span class="lv-detail-key">IP / XFF</span>
                              <span class="lv-mono lv-muted"><?= esc_html($ctx['ip'] ?? '−') ?><?= ($ctx['xff'] ?? '') ? ' / XFF: ' . esc_html($ctx['xff']) : '' ?></span>
                            </div>

                            <?php if ($ctx['user_id'] ?? 0) : ?>
                              <div class="lv-detail-item">
                                <span class="lv-detail-key">ユーザー</span>
                                <a class="lv-user-link" href="<?= esc_url(admin_url('user-edit.php?user_id=' . absint($ctx['user_id']))) ?>">
                                  #<?= absint($ctx['user_id']) ?>
                                </a>
                              </div>
                            <?php endif; ?>

                            <?php if (($ctx['post_id'] ?? 0) || ($ctx['post_type'] ?? '')) : ?>
                              <div class="lv-detail-item">
                                <span class="lv-detail-key">投稿</span>
                                <span class="lv-mono lv-muted">
                                  <?php if ($ctx['post_id'] ?? 0) : ?>
                                    <a class="lv-user-link" href="<?= esc_url(admin_url('post.php?post=' . absint($ctx['post_id']) . '&action=edit')) ?>">
                                      ID:<?= absint($ctx['post_id']) ?>
                                    </a>
                                  <?php endif; ?>
                                  <?= ($ctx['post_type'] ?? '') ? ' / ' . esc_html($ctx['post_type']) : '' ?>
                                </span>
                              </div>
                            <?php endif; ?>

                            <?php if ($ctx['referer'] ?? '') : ?>
                              <div class="lv-detail-item">
                                <span class="lv-detail-key">Referer</span>
                                <span class="lv-mono lv-muted" style="word-break:break-all"><?= esc_html($ctx['referer']) ?></span>
                              </div>
                            <?php endif; ?>

                            <div class="lv-detail-item lv-detail-item--full">
                              <span class="lv-detail-key">UA</span>
                              <span class="lv-mono lv-muted" style="word-break:break-all"><?= esc_html($ctx['ua'] ?? '−') ?></span>
                            </div>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- ページネーション -->
              <?php if ($access_total_pages > 1) : ?>
                <div class="lv-pagination">
                  <?php for ($p = 1; $p <= $access_total_pages; $p++) :
                    $url = add_query_arg([
                      'page'      => 'log-viewer',
                      'tab'       => 'access',
                      'log_date'  => $access_date,
                      'ip'        => $f_ip,
                      'uri'       => $f_uri,
                      'method'    => $f_method,
                      'status'     => $f_status,
                      'request_id' => $f_request_id,
                      'user_mode'  => $f_user_mode,
                      'referer'   => $f_referer,
                      'is_404'    => $f_is_404 ? '1' : '',
                      'paged'     => $p,
                    ], admin_url('admin.php'));
                  ?>
                    <?php if ($p === $access_page) : ?>
                      <span class="lv-page-item -current"><?= $p ?></span>
                    <?php else : ?>
                      <a class="lv-page-item" href="<?= esc_url($url) ?>"><?= $p ?></a>
                    <?php endif; ?>
                  <?php endfor; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

        </div><!-- /.lv-layout -->

      <?php endif; ?>

    <?php else : /* アクティビティタブ */ ?>

      <?php if (empty($available_dates)) : ?>

        <div class="lv-empty-state">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
            <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          <p>ログファイルが見つかりません</p>
          <code><?= esc_html($log_dir) ?></code>
        </div>

      <?php else : ?>

        <?php if (empty($entries)) : ?>

          <div class="lv-empty-state">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
              <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
              <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
            </svg>
            <p>この日のログはありません</p>
          </div>

        <?php else : ?>

          <div class="lv-layout">

            <!-- 左：絞り込み＋IP一覧パネル -->
            <div class="lv-layout__side">

              <!-- 絞り込みフォーム -->
              <div class="lv-panel">
                <div class="lv-panel__head">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                  絞り込み
                </div>
                <form method="get" class="lv-side-filter">
                  <input type="hidden" name="page" value="log-viewer">
                  <input type="hidden" name="tab" value="activity">

                  <div class="lv-side-field">
                    <label>日付</label>
                    <select name="log_date" onchange="this.form.submit()">
                      <?php foreach ($available_dates as $d) : ?>
                        <option value="<?= esc_attr($d) ?>" <?= selected($d, $date, false) ?>>
                          <?= esc_html($d) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="lv-side-field">
                    <label>イベント</label>
                    <select name="event" onchange="this.form.submit()">
                      <option value="">すべて</option>
                      <?php foreach ($event_types as $evt) : ?>
                        <option value="<?= esc_attr($evt) ?>" <?= selected($evt, $event_filter, false) ?>>
                          <?= esc_html($event_labels[$evt] ?? $evt) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="lv-side-field">
                    <label>IP</label>
                    <select name="ip" onchange="this.form.submit()">
                      <option value="">すべて</option>
                      <?php foreach (array_keys($ip_counts) as $ip_opt) : ?>
                        <option value="<?= esc_attr($ip_opt) ?>" <?= selected($ip_opt, $ip_filter, false) ?>>
                          <?= esc_html($ip_opt) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <noscript><button type="submit" class="lv-btn">絞り込み</button></noscript>

                  <div class="lv-side-meta">
                    <strong><?= number_format($total) ?></strong> 件
                  </div>
                </form>
              </div>

              <!-- IP一覧パネル -->
              <div class="lv-panel">
                <div class="lv-panel__head">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    <circle cx="12" cy="9" r="2.5" stroke="currentColor" stroke-width="1.5" />
                  </svg>
                  出現IP一覧
                  <span class="lv-panel__count"><?= count($ip_counts) ?> 件</span>
                </div>
                <?php if (empty($ip_counts)) : ?>
                  <p class="lv-panel__empty">データなし</p>
                <?php else :
                  $max_count = max($ip_counts);
                ?>
                  <ul class="lv-ip-list">
                    <?php foreach ($ip_counts as $ip_addr => $cnt) : ?>
                      <li class="lv-ip-item">
                        <div class="lv-ip-bar" style="width:<?= (int) round($cnt / $max_count * 100) ?>%"></div>
                        <span class="lv-ip-addr"><?= esc_html($ip_addr) ?></span>
                        <span class="lv-ip-cnt"><?= (int) $cnt ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </div>

            <!-- 右：ログテーブル -->
            <div class="lv-layout__main">
              <div class="lv-card">
                <table class="lv-table">
                  <thead>
                    <tr>
                      <th style="width:145px">日時 (JST)</th>
                      <th style="width:110px">イベント</th>
                      <th style="width:115px">IP</th>
                      <th style="width:200px">UA</th>
                      <th style="width:75px">ユーザー</th>
                      <th>詳細 / diff</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($entries as $entry) :
                      $ctx        = $entry['context'];
                      $event      = $entry['event'];
                      $badge      = $event_badge[$event] ?? $event_badge['logout'];
                      $label      = $event_labels[$event] ?? $event;
                      $ip         = $ctx['ip'] ?? '';
                      $xff        = $ctx['xff'] ?? '';
                      $display_ip = $xff ?: $ip;
                      $user_id    = $ctx['user_id'] ?? 0;
                      $diff       = $ctx['diff'] ?? '';
                      $ua         = $ctx['ua'] ?? '';
                    ?>
                      <tr>
                        <td class="lv-mono lv-muted"><?= esc_html($to_jst($entry['datetime'])) ?></td>
                        <td>
                          <span class="lv-badge" style="background:<?= esc_attr($badge['bg']) ?>;color:<?= esc_attr($badge['color']) ?>;border-color:<?= esc_attr($badge['border']) ?>">
                            <?= esc_html($label) ?>
                          </span>
                        </td>
                        <td class="lv-mono lv-muted">
                          <?= esc_html($display_ip) ?>
                          <?php if ($xff && $ip && $xff !== $ip) : ?>
                            <br><small class="lv-muted">(ADDR: <?= esc_html($ip) ?>)</small>
                          <?php endif; ?>
                        </td>
                        <td class="lv-ua-cell">
                          <?= esc_html($ua ?: '−') ?>
                        </td>
                        <td class="lv-mono lv-muted">
                          <?php if ($user_id) : ?>
                            <a class="lv-user-link" href="<?= esc_url(admin_url('user-edit.php?user_id=' . absint($user_id))) ?>">
                              #<?= absint($user_id) ?>
                            </a>
                          <?php else : ?>
                            <span class="lv-muted">−</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php
                          switch ($event) {
                            case 'post_updated':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">ID:%d &middot; %s &middot; %s</span>',
                                esc_html($ctx['post_title'] ?? ''),
                                absint($ctx['post_id'] ?? 0),
                                esc_html($ctx['post_type'] ?? ''),
                                esc_html($ctx['post_status'] ?? '')
                              );
                              break;
                            case 'media_uploaded':
                              $media_url = $ctx['url'] ?? '';
                              if ($media_url) {
                                printf(
                                  '<a class="lv-user-link" href="%s" target="_blank" rel="noopener">%s</a>',
                                  esc_url($media_url),
                                  esc_html($media_url)
                                );
                              } else {
                                echo '<span class="lv-detail-title">' . esc_html($ctx['filename'] ?? '') . '</span>';
                              }
                              break;
                            case 'media_deleted':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">ID:%d</span>',
                                esc_html($ctx['filename'] ?? $ctx['title'] ?? ''),
                                absint($ctx['attachment_id'] ?? 0)
                              );
                              break;
                            case 'file_edited':
                              printf('<code class="lv-code">%s</code>', esc_html($ctx['file'] ?? ''));
                              break;
                            case 'option_updated':
                              $opt_key   = $ctx['option'] ?? '';
                              $opt_label = $option_labels[$opt_key] ?? $opt_key;
                              echo '<code class="lv-code">' . esc_html($opt_label) . '</code>';
                              echo '<div class="lv-diff">';
                              echo '<span class="del">- ' . esc_html((string) ($ctx['old_value'] ?? '')) . '</span>' . "\n";
                              echo '<span class="add">+ ' . esc_html((string) ($ctx['new_value'] ?? '')) . '</span>' . "\n";
                              echo '</div>';
                              break;
                            case 'user_registered':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s &middot; %s</span>',
                                esc_html($ctx['user_login'] ?? ''),
                                esc_html($ctx['user_email'] ?? ''),
                                esc_html(implode(', ', (array) ($ctx['roles'] ?? [])))
                              );
                              break;
                            case 'user_deleted':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                                esc_html($ctx['user_login'] ?? ''),
                                esc_html($ctx['user_email'] ?? '')
                              );
                              break;
                            case 'user_role_changed':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span> <span style="color:#15803d">→ %s</span>',
                                esc_html($ctx['user_login'] ?? ''),
                                esc_html(implode(', ', (array) ($ctx['old_roles'] ?? []))),
                                esc_html($ctx['new_role'] ?? '')
                              );
                              break;
                            case 'plugin_activated':
                            case 'plugin_deactivated':
                              echo '<code class="lv-code">' . esc_html($ctx['plugin'] ?? '') . '</code>';
                              break;
                            case 'login_failed':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                                esc_html($ctx['username'] ?? ''),
                                esc_html($ctx['error_code'] ?? '')
                              );
                              break;
                            case 'password_reset':
                            case 'login':
                            case 'logout':
                              printf(
                                '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                                esc_html($ctx['user_login'] ?? ''),
                                esc_html($ctx['user_email'] ?? '')
                              );
                              break;
                          }
                          ?>
                          <?php if ($diff) : ?>
                            <div class="lv-diff"><?php
                              $diff_lines = explode("\n", trim($diff));
                              foreach ($diff_lines as $dl) {
                                if (str_starts_with($dl, '+ ')) {
                                  echo '<span class="add">' . esc_html($dl) . '</span>' . "\n";
                                } elseif (str_starts_with($dl, '- ')) {
                                  echo '<span class="del">' . esc_html($dl) . '</span>' . "\n";
                                } else {
                                  echo '<span class="ctx">' . esc_html($dl) . '</span>' . "\n";
                                }
                              }
                            ?></div>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- ページネーション -->
              <?php if ($total_pages > 1) : ?>
                <div class="lv-pagination">
                  <?php for ($p = 1; $p <= $total_pages; $p++) : ?>
                    <?php
                    $url = add_query_arg([
                      'page'     => 'log-viewer',
                      'tab'      => 'activity',
                      'log_date' => $date,
                      'event'    => $event_filter,
                      'paged'    => $p,
                    ], admin_url('admin.php'));
                    ?>
                    <?php if ($p === $page) : ?>
                      <span class="lv-page-item -current"><?= $p ?></span>
                    <?php else : ?>
                      <a class="lv-page-item" href="<?= esc_url($url) ?>"><?= $p ?></a>
                    <?php endif; ?>
                  <?php endfor; ?>
                </div>
              <?php endif; ?>
            </div>

          </div><!-- /.lv-layout -->

        <?php endif; ?>
      <?php endif; ?>

    <?php endif; /* /tab */ ?>

  </div>
</div>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

  *, *::before, *::after { box-sizing: border-box; }

  #wpwrap { background: #fafafa; }
  #wpcontent { padding-right: 20px; }
  #wpfooter { display: none; }
  .notice { display: none !important; }
  .wrap { max-width: none; margin: 0; padding: 0; }

  .lv-tool {
    padding: 40px 0 60px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    color: #18181b;
  }

  /* ヘッダー */
  .lv-header { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
  .lv-header h1 {
    display: flex; align-items: center; gap: 10px;
    font-size: 1.375rem; font-weight: 700; color: #18181b;
    margin: 0; letter-spacing: -0.02em;
  }
  .lv-header h1 svg { color: #71717a; flex-shrink: 0; }

  /* タブ */
  .lv-tabs {
    display: flex; gap: 2px;
    border-bottom: 1px solid #e4e4e7;
    margin-bottom: 24px;
  }
  .lv-tab {
    padding: 8px 18px; font-size: .875rem; font-weight: 500;
    color: #71717a; text-decoration: none;
    border-bottom: 2px solid transparent; margin-bottom: -1px;
    transition: color .15s, border-color .15s;
  }
  .lv-tab:hover { color: #18181b; }
  .lv-tab.-active { color: #18181b; border-bottom-color: #18181b; font-weight: 600; }

  .lv-muted { color: #a1a1aa; }

  /* レイアウト */
  .lv-layout { display: grid; grid-template-columns: 230px 1fr; gap: 16px; align-items: start; }
  @media (max-width: 1100px) { .lv-layout { grid-template-columns: 1fr; } }
  .lv-layout__side { display: flex; flex-direction: column; gap: 12px; }

  /* カード・テーブル */
  .lv-card { background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; overflow: hidden; }
  .lv-table { border-collapse: collapse; width: 100%; }
  .lv-table thead { background: #fafafa; border-bottom: 1px solid #e4e4e7; }
  .lv-table th {
    padding: 10px 16px; text-align: left;
    font-size: .6875rem; font-weight: 600; color: #71717a;
    text-transform: uppercase; letter-spacing: .06em; white-space: nowrap;
  }
  .lv-table td {
    padding: 11px 16px; border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem; vertical-align: top; line-height: 1.5;
  }
  .lv-table tbody tr:last-child td { border-bottom: none; }
  .lv-table tbody tr:hover td { background: #fafafa; }

  /* アコーディオン行 */
  .lv-row-main { cursor: pointer; }
  .lv-row-main:hover td { background: #f4f4f5 !important; }
  .lv-row-main td:first-child { border-left: 3px solid transparent; transition: border-color .15s; }
  .lv-row-main.-open td:first-child { border-left-color: #18181b; }
  .lv-row-detail td { background: #fafafa !important; padding: 12px 16px 16px; }
  .lv-row-detail { border-top: none !important; }

  /* 詳細グリッド */
  .lv-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 10px 20px;
  }
  .lv-detail-item { display: flex; flex-direction: column; gap: 2px; }
  .lv-detail-item--full { grid-column: 1 / -1; }
  .lv-detail-key {
    font-size: .6875rem; font-weight: 600; color: #71717a;
    text-transform: uppercase; letter-spacing: .04em;
  }

  /* 404バッジ */
  .lv-badge-404 {
    display: inline-block; margin-left: 6px;
    padding: 1px 6px; border-radius: 4px;
    background: #fef2f2; color: #b91c1c;
    border: 1px solid #fecaca; font-size: .625rem; font-weight: 700;
  }

  /* バッジ */
  .lv-badge {
    display: inline-block; padding: 2px 9px; border-radius: 99px;
    border: 1px solid; font-size: .6875rem; font-weight: 600;
    white-space: nowrap; letter-spacing: .01em;
  }

  /* 詳細列 */
  .lv-detail-title { font-weight: 500; color: #18181b; }
  .lv-code {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .75rem; background: #f4f4f5;
    padding: 2px 7px; border-radius: 4px; color: #3f3f46;
  }
  .lv-mono { font-family: 'Menlo', 'Monaco', 'Consolas', monospace; font-size: .75rem; }
  .lv-user-link { color: #2271b1; text-decoration: none; font-weight: 500; }
  .lv-user-link:hover { text-decoration: underline; }

  /* diff */
  .lv-diff {
    margin-top: 8px; background: #18181b; color: #d4d4d4;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem; line-height: 1.6;
    padding: 10px 12px; border-radius: 8px;
    max-height: 320px; overflow-y: auto; overflow-x: auto; word-break: break-all;
  }
  .lv-diff .del { color: #f87171; display: block; }
  .lv-diff .add { color: #86efac; display: block; }
  .lv-diff .ctx { color: #71717a; display: block; }

  /* ページネーション */
  .lv-pagination { display: flex; gap: 4px; margin-top: 16px; align-items: center; flex-wrap: wrap; }
  .lv-page-item {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 32px; height: 32px; padding: 0 8px;
    border: 1px solid #e4e4e7; border-radius: 7px;
    text-decoration: none; font-size: .8125rem;
    color: #3f3f46; background: #fff;
    transition: background .1s, border-color .1s; font-family: inherit;
  }
  .lv-page-item:hover { background: #f4f4f5; border-color: #d4d4d8; color: #18181b; }
  .lv-page-item.-current { background: #18181b; color: #fff; border-color: #18181b; font-weight: 600; }

  /* 空状態 */
  .lv-empty-state {
    display: flex; flex-direction: column; align-items: center;
    gap: 10px; padding: 60px 0; color: #a1a1aa;
    font-size: .875rem; text-align: center;
  }
  .lv-empty-state p { margin: 0; }
  .lv-empty-state code {
    font-size: .75rem; background: #f4f4f5;
    padding: 3px 10px; border-radius: 4px;
    color: #71717a; font-family: 'Menlo', monospace;
  }

  /* ボタン */
  .lv-btn {
    display: block; width: 100%; text-align: center;
    padding: 7px 16px; font-size: .8125rem; font-weight: 600;
    border-radius: 7px; border: 1px solid #e4e4e7;
    background: #fff; color: #3f3f46;
    cursor: pointer; font-family: inherit;
    transition: background .15s; text-decoration: none;
  }
  .lv-btn:hover { background: #f4f4f5; }
  .lv-btn--primary { background: #18181b; color: #fff; border-color: #18181b; }
  .lv-btn--primary:hover { background: #3f3f46; }
  .lv-btn--reset { margin-top: 4px; color: #71717a; }

  /* UA列 */
  .lv-ua-cell {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem; color: #3f3f46; word-break: break-all; min-width: 0;
  }

  /* パネル */
  .lv-panel { background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; overflow: hidden; }
  .lv-panel__head {
    display: flex; align-items: center; gap: 6px;
    padding: 12px 16px; font-size: .8125rem; font-weight: 600; color: #3f3f46;
    border-bottom: 1px solid #f4f4f5; background: #fafafa;
  }
  .lv-panel__head svg { color: #a1a1aa; flex-shrink: 0; }
  .lv-panel__count { margin-left: auto; font-size: .6875rem; font-weight: 500; color: #a1a1aa; }
  .lv-panel__empty { padding: 20px 16px; font-size: .8125rem; color: #a1a1aa; margin: 0; text-align: center; }

  /* 絞り込みフォーム */
  .lv-side-filter { padding: 10px 14px 14px; display: flex; flex-direction: column; gap: 10px; }
  .lv-side-field { display: flex; flex-direction: column; gap: 4px; }
  .lv-side-field label {
    font-size: .6875rem; font-weight: 600; color: #71717a;
    text-transform: uppercase; letter-spacing: .04em;
  }
  .lv-side-field select {
    width: 100%; padding: 6px 8px; font-size: .8125rem;
    border: 1px solid #e4e4e7; border-radius: 8px;
    background: #fafafa; color: #3f3f46; cursor: pointer;
  }
  .lv-side-field select:focus { outline: 2px solid #18181b; outline-offset: 1px; }
  .lv-text-input {
    padding: 6px 8px; border: 1px solid #e4e4e7; border-radius: 8px;
    font-size: .8125rem; width: 100%; color: #3f3f46; background: #fafafa;
  }
  .lv-text-input:focus { outline: 2px solid #18181b; outline-offset: 1px; }
  .lv-side-field--check { flex-direction: row; align-items: center; }
  .lv-check-label {
    display: flex; align-items: center; gap: 7px;
    font-size: .8125rem; color: #3f3f46; cursor: pointer;
    text-transform: none; font-weight: 500; letter-spacing: 0;
  }
  .lv-side-meta {
    padding-top: 6px; font-size: .75rem; color: #71717a;
    border-top: 1px solid #f4f4f5; margin-top: 2px;
  }
  .lv-side-meta strong { color: #3f3f46; font-weight: 600; }

  /* IP一覧 */
  .lv-ip-list { list-style: none; margin: 0; padding: 6px 0; }
  .lv-ip-item {
    position: relative; display: flex; align-items: center; gap: 8px;
    padding: 6px 16px; overflow: hidden;
  }
  .lv-ip-item:not(:last-child) { border-bottom: 1px solid #f9f9f9; }
  .lv-ip-bar {
    position: absolute; left: 0; top: 0; bottom: 0;
    background: #f0f9ff; z-index: 0; transition: width .3s ease;
  }
  .lv-ip-addr {
    position: relative; font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem; color: #3f3f46;
    flex: 1; min-width: 0; overflow: hidden;
    text-overflow: ellipsis; white-space: nowrap;
  }
  .lv-ip-cnt {
    position: relative; font-size: .6875rem; font-weight: 600;
    color: #2271b1; font-variant-numeric: tabular-nums; flex-shrink: 0;
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // アコーディオン（アクセスログの行クリック詳細展開）
  document.querySelectorAll('.lv-row-main').forEach(function (row) {
    function toggle() {
      var targetId = row.dataset.target;
      var detail   = document.getElementById(targetId);
      if (!detail) return;
      var isOpen = !detail.hidden;
      detail.hidden = isOpen;
      row.classList.toggle('-open', !isOpen);
    }
    row.addEventListener('click', toggle);
    row.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
  });
});
</script>
