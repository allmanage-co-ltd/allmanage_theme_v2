<?php

use App\Helpers\Path;
use App\Services\Config;
use App\Services\Logger\AccessLogReader;
use App\Services\Logger\ActivityLogReader;

/**
 * ログビューワー管理画面
 *
 * - activity タブ: /storage/logs/activity/ の日別ログ（管理画面操作）
 * - access タブ:   /storage/logs/access/   の日別ログ（サイトアクセス）
 */

if (!current_user_can('manage_options')) {
  wp_die('権限がありません');
}

$today     = date('Y-m-d');
$act_today = $today;

$root           = rtrim(Path::root(), '/');
$access_log_dir = $root . Config::get('logger.access.dir', '/storage/logs/access/');
$log_dir        = $root . Config::get('logger.activity.dir', '/storage/logs/activity/');

$tab = sanitize_text_field($_GET['tab'] ?? 'access');
if (!in_array($tab, ['activity', 'access', 'suspicious'], true)) {
  $tab = 'access';
}

// IPブロックリストを取得する（suspicious タブ・ブロックボタン表示に使用）
$blocked_ips = get_option('allmanage_blocked_ips', []);
if (!is_array($blocked_ips)) {
  $blocked_ips = [];
}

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

$access_period_raw  = sanitize_text_field($_GET['period'] ?? '7days');
$access_period_data = AccessLogReader::resolvePeriod(
  $access_period_raw,
  sanitize_text_field($_GET['date_from'] ?? ''),
  sanitize_text_field($_GET['date_to']   ?? '')
);
$access_period    = $access_period_data['period'];
$access_date_from = $access_period_data['date_from'];
$access_date_to   = $access_period_data['date_to'];
$access_page      = max(1, absint($_GET['paged'] ?? 1));
$access_per_page  = 50;

$f_ip           = sanitize_text_field($_GET['ip']         ?? '');
$f_uri          = sanitize_text_field($_GET['uri']        ?? '');
$f_method       = sanitize_text_field($_GET['method']     ?? '');
$f_status       = sanitize_text_field($_GET['status']     ?? '');
$f_request_id   = sanitize_text_field($_GET['request_id'] ?? '');
$f_is_404       = isset($_GET['is_404'])       && $_GET['is_404']       === '1';
$f_user_mode    = sanitize_text_field($_GET['user_mode']  ?? '');
$f_ua           = sanitize_text_field($_GET['ua']         ?? '');
$f_referer      = sanitize_text_field($_GET['referer']    ?? '');
$f_show_admin   = isset($_GET['show_admin'])   && $_GET['show_admin']   === '1';
$f_show_favicon = isset($_GET['show_favicon']) && $_GET['show_favicon'] === '1';
$f_show_bots    = isset($_GET['show_bots'])    && $_GET['show_bots']    === '1';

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

// ================================================================
// アクティビティログ用データ準備
// ================================================================

$act_period_raw  = sanitize_text_field($_GET['act_period'] ?? '7days');
$act_period_data = ActivityLogReader::resolvePeriod(
  $act_period_raw,
  sanitize_text_field($_GET['act_date_from'] ?? ''),
  sanitize_text_field($_GET['act_date_to']   ?? '')
);
$act_period    = $act_period_data['period'];
$act_date_from = $act_period_data['date_from'];
$act_date_to   = $act_period_data['date_to'];

$event_filter   = sanitize_text_field($_GET['event']    ?? '');
$ip_filter      = sanitize_text_field($_GET['ip']       ?? '');
$ua_filter      = sanitize_text_field($_GET['act_ua']   ?? '');
$user_id_filter = sanitize_text_field($_GET['act_user'] ?? '');
$page           = max(1, absint($_GET['paged'] ?? 1));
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

$available_dates = [];
if (is_dir($log_dir)) {
  foreach (glob(rtrim($log_dir, '/') . '/*.log') ?: [] as $f) {
    $d = basename($f, '.log');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d)) {
      $available_dates[] = $d;
    }
  }
  rsort($available_dates);
}

$act_has_filter = $event_filter || $ip_filter || $ua_filter || $user_id_filter
  || $act_period !== '7days';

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
      <a class="lv-tab <?= $tab === 'access' ? '-active' : '' ?>"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access')) ?>">
        アクセスログ
      </a>
      <a class="lv-tab <?= $tab === 'activity' ? '-active' : '' ?>"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=activity')) ?>">
        アクティビティ
      </a>
      <a class="lv-tab <?= $tab === 'suspicious' ? '-active' : '' ?> lv-tab--alert"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=suspicious')) ?>">
        不審アクセス
        <?php if (!empty($suspicious_entries)) : ?>
          <span class="lv-tab-badge"><?= count($suspicious_entries) ?></span>
        <?php endif; ?>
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

                <!-- Request ID -->
                <div class="lv-side-field">
                  <label>Request ID（部分一致）</label>
                  <input type="text" name="request_id" value="<?= esc_attr($f_request_id) ?>" placeholder="abc-123" class="lv-text-input">
                </div>

                <!-- IP -->
                <div class="lv-side-field">
                  <label>IP（部分一致）</label>
                  <input type="text" name="ip" value="<?= esc_attr($f_ip) ?>" placeholder="192.168.1.1" class="lv-text-input">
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

                <!-- Referer -->
                <div class="lv-side-field">
                  <label>Referer（部分一致）</label>
                  <input type="text" name="referer" value="<?= esc_attr($f_referer) ?>" placeholder="example.com" class="lv-text-input">
                </div>

                <!-- ユーザーエージェント -->
                <div class="lv-side-field">
                  <label>ユーザーエージェント（部分一致）</label>
                  <input type="text" name="ua" value="<?= esc_attr($f_ua) ?>" placeholder="Mozilla, bot..." class="lv-text-input">
                </div>

                <!-- ログイン状態 -->
                <div class="lv-side-field">
                  <label>ログイン状態</label>
                  <select name="user_mode" onchange="this.form.submit()">
                    <option value="" <?= selected('', $f_user_mode, false) ?>>すべて</option>
                    <option value="loggedin" <?= selected('loggedin', $f_user_mode, false) ?>>ログイン済み</option>
                    <option value="guest" <?= selected('guest', $f_user_mode, false) ?>>未ログイン</option>
                  </select>
                </div>

                <div class="lv-filter-actions">
                  <button type="submit" class="lv-btn lv-btn--primary lv-btn--filter">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                    絞り込む
                  </button>
                  <?php if ($f_ip || $f_uri || $f_method || $f_status || $f_request_id || $f_user_mode || $f_ua || $f_referer || $f_is_404 || $f_show_admin || $f_show_favicon || $f_show_bots || $access_date_from !== $today || $access_date_to !== $today) : ?>
                    <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access')) ?>" class="lv-btn lv-btn--icon-reset" title="リセット">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                        <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                    </a>
                  <?php endif; ?>
                </div>

                <div class="lv-side-meta">
                  <strong><?= number_format($access_total) ?></strong> 件
                  <?php if ($access_date_from !== $access_date_to) : ?>
                    <span>(<?= esc_html($access_date_from) ?> 〜 <?= esc_html($access_date_to) ?>)</span>
                  <?php endif; ?>
                </div>
              </form>
            </div>

          </div>

          <!-- 右：テーブル -->
          <div class="lv-layout__main">

            <!-- 上部：期間選択 + チェック類 + 件数 -->
            <div class="lv-top-bar">
              <div class="lv-top-period">
                <select name="period" form="access-filter-form" id="access-period-select" class="lv-period-select" onchange="onAccessPeriodChange(this)">
                  <option value="today" <?= selected('today', $access_period, false) ?>>本日</option>
                  <option value="7days" <?= selected('7days', $access_period, false) ?>>過去7日間</option>
                  <option value="30days" <?= selected('30days', $access_period, false) ?>>過去30日間</option>
                  <option value="60days" <?= selected('60days', $access_period, false) ?>>過去60日間</option>
                  <option value="all" <?= selected('all', $access_period, false) ?>>全て</option>
                  <option value="custom" <?= selected('custom', $access_period, false) ?>>カスタム</option>
                </select>
                <div class="lv-custom-dates" id="access-custom-dates" <?= $access_period !== 'custom' ? 'hidden' : '' ?>>
                  <input type="date" name="date_from" form="access-filter-form" value="<?= esc_attr($access_period === 'custom' ? $access_date_from : $today) ?>" max="<?= esc_attr($today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
                  <span>〜</span>
                  <input type="date" name="date_to" form="access-filter-form" value="<?= esc_attr($access_period === 'custom' ? $access_date_to : $today) ?>" max="<?= esc_attr($today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
                </div>
                <span class="lv-top-checks">
                  <label class="lv-check-label">
                    <input type="checkbox" name="is_404" value="1" form="access-filter-form" <?= checked($f_is_404, true, false) ?> onchange="this.form.submit()">
                    404
                  </label>
                  <label class="lv-check-label">
                    <input type="checkbox" name="show_favicon" value="1" form="access-filter-form" <?= checked($f_show_favicon, true, false) ?> onchange="this.form.submit()">
                    favicon
                  </label>
                  <label class="lv-check-label">
                    <input type="checkbox" name="show_bots" value="1" form="access-filter-form" <?= checked($f_show_bots, true, false) ?> onchange="this.form.submit()">
                    robots/sitemap
                  </label>
                  <label class="lv-check-label">
                    <input type="checkbox" name="show_admin" value="1" form="access-filter-form" <?= checked($f_show_admin, true, false) ?> onchange="this.form.submit()">
                    /wp-admin
                  </label>
                </span>
              </div>
              <div class="lv-top-right">
                <span class="lv-top-count">
                  <strong><?= number_format($access_total) ?></strong> 件
                </span>
              </div>
            </div>

            <?php if (!empty($suspicious_entries)) :
              $sus_high   = array_filter($suspicious_entries, fn($s) => $s['level'] === 'high');
              $sus_medium = array_filter($suspicious_entries, fn($s) => $s['level'] === 'medium');
            ?>
              <div class="lv-alert-mini">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span>不審なアクセスを検出：</span>
                <?php if ($sus_high) : ?>
                  <span class="lv-alert-chip -high"><?= count($sus_high) ?> 件 高リスク</span>
                <?php endif; ?>
                <?php if ($sus_medium) : ?>
                  <span class="lv-alert-chip -medium"><?= count($sus_medium) ?> 件 中リスク</span>
                <?php endif; ?>
                <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=suspicious')) ?>" class="lv-alert-mini-link">詳細を確認 →</a>
              </div>
            <?php endif; ?>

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
                      <th style="width:340px">URI</th>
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
                        <td class="lv-mono lv-uri-cell" title="<?= esc_attr(($ctx['uri'] ?? '') . ($ctx['query'] ? '?' . $ctx['query'] : '')) ?>">
                          <span class="lv-uri-text"><?= esc_html($ctx['uri'] ?? '') ?><?php if ($ctx['query'] ?? '') : ?><span class="lv-muted">?<?= esc_html($ctx['query']) ?></span><?php endif; ?></span>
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
                      'page'       => 'log-viewer',
                      'tab'        => 'access',
                      'date_from'  => $access_date_from,
                      'date_to'    => $access_date_to,
                      'ip'         => $f_ip,
                      'uri'        => $f_uri,
                      'method'     => $f_method,
                      'status'     => $f_status,
                      'request_id' => $f_request_id,
                      'user_mode'  => $f_user_mode,
                      'ua'         => $f_ua,
                      'referer'    => $f_referer,
                      'is_404'       => $f_is_404 ? '1' : '',
                      'show_favicon' => $f_show_favicon ? '1' : '',
                      'show_bots'    => $f_show_bots ? '1' : '',
                      'show_admin'   => $f_show_admin ? '1' : '',
                      'paged'      => $p,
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

    <?php elseif ($tab === 'activity') : /* アクティビティタブ */ ?>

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
              <form method="get" class="lv-side-filter" id="activity-filter-form">
                <input type="hidden" name="page" value="log-viewer">
                <input type="hidden" name="tab" value="activity">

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
                  <label>IP（部分一致）</label>
                  <input type="text" name="ip" value="<?= esc_attr($ip_filter) ?>" placeholder="192.168.1.1" class="lv-text-input">
                </div>

                <div class="lv-side-field">
                  <label>ユーザーエージェント（部分一致）</label>
                  <input type="text" name="act_ua" value="<?= esc_attr($ua_filter) ?>" placeholder="Mozilla, bot..." class="lv-text-input">
                </div>

                <div class="lv-side-field">
                  <label>ユーザーID</label>
                  <input type="text" name="act_user" value="<?= esc_attr($user_id_filter) ?>" placeholder="1" class="lv-text-input">
                </div>

                <div class="lv-filter-actions">
                  <button type="submit" class="lv-btn lv-btn--primary lv-btn--filter">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                    絞り込む
                  </button>
                  <?php if ($act_has_filter) : ?>
                    <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=activity')) ?>" class="lv-btn lv-btn--icon-reset" title="リセット">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                        <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                    </a>
                  <?php endif; ?>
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

            <!-- 上部：期間選択 + 件数 -->
            <div class="lv-top-bar">
              <div class="lv-top-period">
                <select name="act_period" form="activity-filter-form" id="activity-period-select" class="lv-period-select" onchange="onActivityPeriodChange(this)">
                  <option value="today" <?= selected('today', $act_period, false) ?>>本日</option>
                  <option value="7days" <?= selected('7days', $act_period, false) ?>>過去7日間</option>
                  <option value="30days" <?= selected('30days', $act_period, false) ?>>過去30日間</option>
                  <option value="60days" <?= selected('60days', $act_period, false) ?>>過去60日間</option>
                  <option value="all" <?= selected('all', $act_period, false) ?>>全て</option>
                  <option value="custom" <?= selected('custom', $act_period, false) ?>>カスタム</option>
                </select>
                <div class="lv-custom-dates" id="activity-custom-dates" <?= $act_period !== 'custom' ? 'hidden' : '' ?>>
                  <input type="date" name="act_date_from" form="activity-filter-form" value="<?= esc_attr($act_period === 'custom' ? $act_date_from : $act_today) ?>" max="<?= esc_attr($act_today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
                  <span>〜</span>
                  <input type="date" name="act_date_to" form="activity-filter-form" value="<?= esc_attr($act_period === 'custom' ? $act_date_to : $act_today) ?>" max="<?= esc_attr($act_today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
                </div>
              </div>
              <div class="lv-top-right">
                <span class="lv-top-count">
                  <strong><?= number_format($total) ?></strong> 件
                </span>
              </div>
            </div>

            <?php if (empty($entries)) : ?>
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
                      'page'          => 'log-viewer',
                      'tab'           => 'activity',
                      'act_date_from' => $act_date_from,
                      'act_date_to'   => $act_date_to,
                      'event'         => $event_filter,
                      'ip'            => $ip_filter,
                      'act_ua'        => $ua_filter,
                      'act_user'      => $user_id_filter,
                      'paged'         => $p,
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
            <?php endif; /* entries not empty */ ?>
          </div>

        </div><!-- /.lv-layout -->

      <?php endif; ?>

    <?php elseif ($tab === 'suspicious') : ?>

      <?php
      $sus_high_list   = array_values(array_filter($suspicious_entries, fn($s) => $s['level'] === 'high'));
      $sus_medium_list = array_values(array_filter($suspicious_entries, fn($s) => $s['level'] === 'medium'));

      // IPごとに集計する
      $ip_sus_counts = [];
      foreach ($suspicious_entries as $s) {
        $ip = $s['ip'] ?: '不明';
        if (!isset($ip_sus_counts[$ip])) {
          $ip_sus_counts[$ip] = ['total' => 0, 'high' => 0, 'medium' => 0];
        }
        $ip_sus_counts[$ip]['total']++;
        $ip_sus_counts[$ip][$s['level']]++;
      }
      arsort($ip_sus_counts);

      // 検出種別ごとに集計する
      $sus_by_label = [];
      foreach ($suspicious_entries as $s) {
        $key = $s['label'];
        if (!isset($sus_by_label[$key])) {
          $sus_by_label[$key] = ['level' => $s['level'], 'count' => 0];
        }
        $sus_by_label[$key]['count']++;
      }
      uasort($sus_by_label, fn($a, $b) => $b['count'] <=> $a['count']);

      // 高リスク10件以上かつ未ブロックのIPを自動ブロック候補とする
      $auto_block_candidates = array_filter(
        $ip_sus_counts,
        fn($d, $ip) => $d['high'] >= 10 && $ip !== '不明' && !in_array($ip, $blocked_ips, true),
        ARRAY_FILTER_USE_BOTH
      );

      // 自動ブロックはWP-Cronで処理済みのため、ここでは表示用候補のみ保持する
      $newly_blocked = [];

      // ページネーション
      $sus_all_sorted  = $suspicious_entries;
      usort($sus_all_sorted, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));
      $sus_per_page    = 50;
      $sus_page        = max(1, absint($_GET['sus_paged'] ?? 1));
      $sus_total       = count($sus_all_sorted);
      $sus_total_pages = (int) ceil($sus_total / $sus_per_page);
      $sus_entries     = array_slice($sus_all_sorted, ($sus_page - 1) * $sus_per_page, $sus_per_page);
      ?>

      <?php if (empty($suspicious_entries)) : ?>
        <div class="lv-empty-state">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
            <path d="M9 12l2 2 4-4" stroke="#86efac" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <p>不審なアクセスは検出されていません</p>
        </div>
      <?php else : ?>

        <?php if (!empty($newly_blocked)) : ?>
        <div class="lv-notice lv-notice--success">
          ✅ <?= count($newly_blocked) ?> 件のIPを自動ブロックしました：
          <?php foreach ($newly_blocked as $nb_ip) : ?>
            <code><?= esc_html($nb_ip) ?></code>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- サマリーカード -->
        <div class="lv-sus-summary-row">
          <div class="lv-sus-stat -high">
            <span class="lv-sus-stat__num"><?= count($sus_high_list) ?></span>
            <span class="lv-sus-stat__label">高リスク</span>
          </div>
          <div class="lv-sus-stat -medium">
            <span class="lv-sus-stat__num"><?= count($sus_medium_list) ?></span>
            <span class="lv-sus-stat__label">中リスク</span>
          </div>
          <div class="lv-sus-stat">
            <span class="lv-sus-stat__num"><?= count($ip_sus_counts) ?></span>
            <span class="lv-sus-stat__label">ユニークIP</span>
          </div>
          <div class="lv-sus-stat">
            <span class="lv-sus-stat__num"><?= count($sus_by_label) ?></span>
            <span class="lv-sus-stat__label">検出種別</span>
          </div>
        </div>

        <?php if (!empty($auto_block_candidates)) : ?>
        <div class="lv-autoblock-banner">
          <div class="lv-autoblock-banner__header">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
            <strong>自動ブロック候補 <?= count($auto_block_candidates) ?> 件</strong>
            <span class="lv-autoblock-banner__note">高リスク10件以上 / 未ブロック / IP特定済み</span>
          </div>
          <table class="lv-autoblock-table">
            <thead>
              <tr>
                <th>IPアドレス</th>
                <th>高リスク</th>
                <th>中リスク</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($auto_block_candidates as $ab_ip => $ab_data) : ?>
              <tr>
                <td><code class="lv-autoblock-ip"><?= esc_html($ab_ip) ?></code></td>
                <td class="lv-autoblock-cnt -high"><?= $ab_data['high'] ?> 件</td>
                <td class="lv-autoblock-cnt -medium"><?= $ab_data['medium'] > 0 ? $ab_data['medium'] . ' 件' : '—' ?></td>
                <td>
                  <button class="lv-btn lv-btn--sm lv-btn--block"
                    data-ip="<?= esc_attr($ab_ip) ?>"
                    data-nonce="<?= esc_attr(wp_create_nonce('allmanage_block_ip')) ?>">
                    🚫 ブロック
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>

        <div class="lv-layout">

          <div class="lv-layout__side">

            <!-- IP別ランキング -->
            <div class="lv-panel">
              <div class="lv-panel__head">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5" />
                  <path d="M12 8v4l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
                IP 別ヒット数
              </div>
              <?php
                $ip_list_all   = array_keys($ip_sus_counts);
                $ip_list_top   = array_slice($ip_list_all, 0, 10);
                $ip_list_rest  = array_slice($ip_list_all, 10);
              ?>
              <ul class="lv-ip-list">
                <?php foreach ($ip_list_top as $ip_addr) :
                  $ip_data   = $ip_sus_counts[$ip_addr];
                  $is_blocked = in_array($ip_addr, $blocked_ips, true);
                ?>
                  <li class="lv-ip-item<?= $is_blocked ? ' -blocked' : '' ?>">
                    <div class="lv-ip-bar-wrap">
                      <span class="lv-ip-addr"><?= esc_html($ip_addr) ?></span>
                      <span class="lv-ip-cnt-chips">
                        <?php if ($ip_data['high'] > 0) : ?>
                          <span class="lv-ip-cnt-chip -high"><?= $ip_data['high'] ?>H</span>
                        <?php endif; ?>
                        <?php if ($ip_data['medium'] > 0) : ?>
                          <span class="lv-ip-cnt-chip -medium"><?= $ip_data['medium'] ?>M</span>
                        <?php endif; ?>
                      </span>
                    </div>
                    <?php if ($ip_addr !== '不明') : ?>
                      <div class="lv-ip-actions">
                        <?php if ($is_blocked) : ?>
                          <button class="lv-btn lv-btn--sm lv-btn--unblock" data-ip="<?= esc_attr($ip_addr) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_unblock_ip')) ?>">✅ 解除</button>
                        <?php else : ?>
                          <button class="lv-btn lv-btn--sm lv-btn--block" data-ip="<?= esc_attr($ip_addr) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_block_ip')) ?>">🚫 ブロック</button>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
                <?php if (!empty($ip_list_rest)) : ?>
                  <li class="lv-ip-more" id="lv-ip-more-wrap" style="display:none;">
                    <?php foreach ($ip_list_rest as $ip_addr) :
                      $ip_data   = $ip_sus_counts[$ip_addr];
                      $is_blocked = in_array($ip_addr, $blocked_ips, true);
                    ?>
                      <div class="lv-ip-item<?= $is_blocked ? ' -blocked' : '' ?>">
                        <div class="lv-ip-bar-wrap">
                          <span class="lv-ip-addr"><?= esc_html($ip_addr) ?></span>
                          <span class="lv-ip-cnt-chips">
                            <?php if ($ip_data['high'] > 0) : ?>
                              <span class="lv-ip-cnt-chip -high"><?= $ip_data['high'] ?>H</span>
                            <?php endif; ?>
                            <?php if ($ip_data['medium'] > 0) : ?>
                              <span class="lv-ip-cnt-chip -medium"><?= $ip_data['medium'] ?>M</span>
                            <?php endif; ?>
                          </span>
                        </div>
                        <?php if ($ip_addr !== '不明') : ?>
                          <div class="lv-ip-actions">
                            <?php if ($is_blocked) : ?>
                              <button class="lv-btn lv-btn--sm lv-btn--unblock" data-ip="<?= esc_attr($ip_addr) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_unblock_ip')) ?>">✅ 解除</button>
                            <?php else : ?>
                              <button class="lv-btn lv-btn--sm lv-btn--block" data-ip="<?= esc_attr($ip_addr) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_block_ip')) ?>">🚫 ブロック</button>
                            <?php endif; ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </li>
                  <li>
                    <button class="lv-ip-toggle" id="lv-ip-toggle-btn" onclick="(function(btn){var w=document.getElementById('lv-ip-more-wrap');var open=w.style.display!=='none';w.style.display=open?'none':'block';btn.textContent=open?'▼ 他<?= count($ip_list_rest) ?>件を表示':'▲ 折りたたむ';})(this)">
                      ▼ 他<?= count($ip_list_rest) ?> 件を表示
                    </button>
                  </li>
                <?php endif; ?>
              </ul>
            </div>

            <!-- 検出種別 -->
            <div class="lv-panel">
              <div class="lv-panel__head">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                検出種別
              </div>
              <ul class="lv-label-list">
                <?php foreach ($sus_by_label as $label => $linfo) : ?>
                  <li class="lv-label-item -<?= esc_attr($linfo['level']) ?>">
                    <span class="lv-label-name"><?= esc_html($label) ?></span>
                    <span class="lv-label-cnt"><?= $linfo['count'] ?> 件</span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>

            <!-- ブロック済みIPリスト -->
            <?php if (!empty($blocked_ips)) : ?>
              <div class="lv-panel">
                <div class="lv-panel__head">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5" />
                    <path d="M4.93 4.93l14.14 14.14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                  ブロック中のIP
                </div>
                <ul class="lv-blocked-list">
                  <?php foreach ($blocked_ips as $bip) : ?>
                    <li class="lv-blocked-item">
                      <span class="lv-ip-addr"><?= esc_html($bip) ?></span>
                      <button class="lv-btn lv-btn--sm lv-btn--unblock" data-ip="<?= esc_attr($bip) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_unblock_ip')) ?>">✅ 解除</button>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

          </div><!-- /.lv-layout__side -->

          <div class="lv-layout__main">

            <div class="lv-top-bar">
              <div class="lv-top-period">
                <span class="lv-muted">期間：</span>
                <strong><?= esc_html($access_date_from) ?> 〜 <?= esc_html($access_date_to) ?></strong>
              </div>
              <div class="lv-top-right">
                <span class="lv-top-count"><strong><?= number_format($sus_total) ?></strong> 件</span>
              </div>
            </div>

            <div class="lv-card">
              <table class="lv-table">
                <thead>
                  <tr>
                    <th>日時 (JST)</th>
                    <th>リスク</th>
                    <th>検出種別</th>
                    <th>URI</th>
                    <th>IP</th>
                    <th>UA</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sus_entries as $idx => $entry) :
                    $row_id  = 'sus-row-' . $idx;
                    $sus_dt  = $to_jst($entry['datetime']);
                    $is_blocked_row = in_array($entry['ip'], $blocked_ips, true);
                  ?>
                    <tr class="lv-row-main<?= $is_blocked_row ? ' -blocked-row' : '' ?>" data-target="<?= $row_id ?>" role="button" tabindex="0">
                      <td class="lv-mono lv-muted"><?= esc_html($sus_dt) ?></td>
                      <td><span class="lv-badge-<?= esc_attr($entry['level']) ?>"><?= $entry['level'] === 'high' ? '高' : '中' ?></span></td>
                      <td><?= esc_html($entry['label']) ?></td>
                      <td class="lv-mono lv-uri-cell"><span class="lv-uri-text"><?= esc_html($entry['uri']) ?></span></td>
                      <td class="lv-mono"><?= esc_html($entry['ip'] ?: '—') ?></td>
                      <td class="lv-mono lv-muted lv-ua-cell"><?= esc_html($entry['ua']) ?></td>
                    </tr>
                    <tr id="<?= $row_id ?>" class="lv-row-detail" hidden>
                      <td colspan="6">
                        <div class="lv-detail-grid">
                          <div class="lv-detail-item">
                            <span class="lv-detail-key">日時 (UTC)</span>
                            <code class="lv-code"><?= esc_html($entry['datetime']) ?></code>
                          </div>
                          <div class="lv-detail-item">
                            <span class="lv-detail-key">IP</span>
                            <code class="lv-code"><?= esc_html($entry['ip'] ?: '—') ?></code>
                          </div>
                          <div class="lv-detail-item">
                            <span class="lv-detail-key">Status</span>
                            <code class="lv-code"><?= esc_html((string) $entry['status']) ?></code>
                          </div>
                          <div class="lv-detail-item lv-detail-item--full">
                            <span class="lv-detail-key">URI</span>
                            <code class="lv-code"><?= esc_html($entry['uri']) ?></code>
                          </div>
                          <div class="lv-detail-item lv-detail-item--full">
                            <span class="lv-detail-key">User-Agent</span>
                            <span class="lv-mono lv-muted"><?= esc_html($entry['ua']) ?></span>
                          </div>
                          <?php if ($entry['ip'] && $entry['ip'] !== '不明') :
                            $is_blocked_detail = in_array($entry['ip'], $blocked_ips, true);
                          ?>
                            <div class="lv-detail-item">
                              <span class="lv-detail-key">IPブロック</span>
                              <?php if ($is_blocked_detail) : ?>
                                <button class="lv-btn lv-btn--sm lv-btn--unblock" data-ip="<?= esc_attr($entry['ip']) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_unblock_ip')) ?>">✅ 解除</button>
                              <?php else : ?>
                                <button class="lv-btn lv-btn--sm lv-btn--block" data-ip="<?= esc_attr($entry['ip']) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_block_ip')) ?>">🚫 ブロック</button>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?php if ($sus_total_pages > 1) : ?>
              <div class="lv-pagination">
                <?php for ($p = 1; $p <= $sus_total_pages; $p++) : ?>
                  <?php if ($p === $sus_page) : ?>
                    <span class="lv-page-item -current"><?= $p ?></span>
                  <?php else : ?>
                    <a class="lv-page-item" href="<?= esc_url(add_query_arg(['tab' => 'suspicious', 'sus_paged' => $p], admin_url('admin.php?page=log-viewer'))) ?>"><?= $p ?></a>
                  <?php endif; ?>
                <?php endfor; ?>
              </div>
            <?php endif; ?>

          </div><!-- /.lv-layout__main -->

        </div><!-- /.lv-layout -->

      <?php endif; ?>

    <?php endif; /* /tab */ ?>

  </div>
</div>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

  *,
  *::before,
  *::after {
    box-sizing: border-box;
  }

  #wpwrap {
    background: #fafafa;
  }

  #wpcontent {
    padding-right: 20px;
  }

  #wpfooter {
    display: none;
  }

  .notice {
    display: none !important;
  }

  .wrap {
    max-width: none;
    margin: 0;
    padding: 0;
  }

  .lv-tool {
    padding: 40px 0 60px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    color: #18181b;
  }

  /* ヘッダー */
  .lv-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
  }

  .lv-header h1 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.375rem;
    font-weight: 700;
    color: #18181b;
    margin: 0;
    letter-spacing: -0.02em;
  }

  .lv-header h1 svg {
    color: #71717a;
    flex-shrink: 0;
  }

  /* タブ */
  .lv-tabs {
    display: flex;
    gap: 2px;
    border-bottom: 1px solid #e4e4e7;
    margin-bottom: 24px;
  }

  .lv-tab {
    padding: 8px 18px;
    font-size: .875rem;
    font-weight: 500;
    color: #71717a;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: color .15s, border-color .15s;
  }

  .lv-tab:hover {
    color: #18181b;
  }

  .lv-tab.-active {
    color: #18181b;
    border-bottom-color: #18181b;
    font-weight: 600;
  }

  .lv-muted {
    color: #a1a1aa;
  }

  /* レイアウト */
  .lv-layout {
    display: grid;
    grid-template-columns: 230px 1fr;
    gap: 16px;
    align-items: start;
  }

  @media (max-width: 1100px) {
    .lv-layout {
      grid-template-columns: 1fr;
    }
  }

  .lv-layout__side {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  /* カード・テーブル */
  .lv-card {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
  }

  .lv-table {
    border-collapse: collapse;
    width: 100%;
  }

  .lv-table thead {
    background: #fafafa;
    border-bottom: 1px solid #e4e4e7;
  }

  .lv-table th {
    padding: 10px 16px;
    text-align: left;
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .06em;
    white-space: nowrap;
  }

  .lv-table td {
    padding: 11px 16px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    vertical-align: top;
    line-height: 1.5;
  }

  .lv-table tbody tr:last-child td {
    border-bottom: none;
  }

  .lv-table tbody tr:hover td {
    background: #fafafa;
  }

  /* アコーディオン行 */
  .lv-row-main {
    cursor: pointer;
  }

  .lv-row-main:hover td {
    background: #f4f4f5 !important;
  }

  .lv-row-main td:first-child {
    border-left: 3px solid transparent;
    transition: border-color .15s;
  }

  .lv-row-main.-open td:first-child {
    border-left-color: #18181b;
  }

  .lv-row-detail td {
    background: #fafafa !important;
    padding: 12px 16px 16px;
  }

  .lv-row-detail {
    border-top: none !important;
  }

  /* 詳細グリッド */
  .lv-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 10px 20px;
  }

  .lv-detail-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .lv-detail-item--full {
    grid-column: 1 / -1;
  }

  .lv-detail-key {
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .04em;
  }

  /* 404バッジ */
  .lv-badge-404 {
    display: inline-block;
    margin-left: 6px;
    padding: 1px 6px;
    border-radius: 4px;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    font-size: .625rem;
    font-weight: 700;
  }

  /* バッジ */
  .lv-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 99px;
    border: 1px solid;
    font-size: .6875rem;
    font-weight: 600;
    white-space: nowrap;
    letter-spacing: .01em;
  }

  /* 詳細列 */
  .lv-detail-title {
    font-weight: 500;
    color: #18181b;
  }

  .lv-code {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .75rem;
    background: #f4f4f5;
    padding: 2px 7px;
    border-radius: 4px;
    color: #3f3f46;
  }

  .lv-mono {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .75rem;
  }

  .lv-user-link {
    color: #2271b1;
    text-decoration: none;
    font-weight: 500;
  }

  .lv-user-link:hover {
    text-decoration: underline;
  }

  /* diff */
  .lv-diff {
    margin-top: 8px;
    background: #18181b;
    color: #d4d4d4;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    line-height: 1.6;
    padding: 10px 12px;
    border-radius: 8px;
    max-height: 320px;
    overflow-y: auto;
    overflow-x: auto;
    word-break: break-all;
  }

  .lv-diff .del {
    color: #f87171;
    display: block;
  }

  .lv-diff .add {
    color: #86efac;
    display: block;
  }

  .lv-diff .ctx {
    color: #71717a;
    display: block;
  }

  /* ページネーション */
  .lv-pagination {
    display: flex;
    gap: 4px;
    margin-top: 16px;
    align-items: center;
    flex-wrap: wrap;
  }

  .lv-page-item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border: 1px solid #e4e4e7;
    border-radius: 7px;
    text-decoration: none;
    font-size: .8125rem;
    color: #3f3f46;
    background: #fff;
    transition: background .1s, border-color .1s;
    font-family: inherit;
  }

  .lv-page-item:hover {
    background: #f4f4f5;
    border-color: #d4d4d8;
    color: #18181b;
  }

  .lv-page-item.-current {
    background: #18181b;
    color: #fff;
    border-color: #18181b;
    font-weight: 600;
  }

  /* 空状態 */
  .lv-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 60px 0;
    color: #a1a1aa;
    font-size: .875rem;
    text-align: center;
  }

  .lv-empty-state p {
    margin: 0;
  }

  .lv-empty-state code {
    font-size: .75rem;
    background: #f4f4f5;
    padding: 3px 10px;
    border-radius: 4px;
    color: #71717a;
    font-family: 'Menlo', monospace;
  }

  /* ボタン */
  .lv-btn {
    display: block;
    width: 100%;
    text-align: center;
    padding: 7px 16px;
    font-size: .8125rem;
    font-weight: 600;
    border-radius: 7px;
    border: 1px solid #e4e4e7;
    background: #fff;
    color: #3f3f46;
    cursor: pointer;
    font-family: inherit;
    transition: background .15s;
    text-decoration: none;
  }

  .lv-btn:hover {
    background: #f4f4f5;
  }

  .lv-btn--primary {
    background: #18181b;
    color: #fff;
    border-color: #18181b;
  }

  .lv-btn--primary:hover {
    background: #3f3f46;
  }

  .lv-btn--reset {
    margin-top: 4px;
    color: #71717a;
  }

  .lv-filter-actions {
    display: flex;
    gap: 6px;
    align-items: center;
    margin-top: 8px;
  }

  .lv-btn--filter {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    width: auto;
    flex: 1;
  }

  .lv-btn--icon-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    flex-shrink: 0;
    color: #71717a;
    border-color: #e4e4e7;
  }

  .lv-btn--icon-reset:hover {
    color: #ef4444;
    border-color: #fca5a5;
    background: #fef2f2;
  }

  .lv-btn--sm {
    padding: 5px 10px;
    font-size: .75rem;
  }

  /* テーブルエリア上部バー */
  .lv-top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
  }

  .lv-top-period {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .lv-top-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
  }

  .lv-period-select {
    font-size: .8125rem;
    padding: 3px 8px;
    border: 1px solid #d4d4d8;
    border-radius: 4px;
    background: #fff;
    color: #18181b;
    cursor: pointer;
    height: 28px;
  }

  .lv-custom-dates {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .lv-custom-dates[hidden] {
    display: none;
  }

  .lv-top-checks {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-left: 8px;
    border-left: 1px solid #e4e4e7;
    margin-left: 4px;
  }

  .lv-top-checks .lv-check-label {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: .8rem;
    color: #52525b;
    white-space: nowrap;
    cursor: pointer;
  }

  .lv-text-input--sm {
    padding: 3px 6px;
    font-size: .8125rem;
    width: 130px;
    height: 28px;
  }

  .lv-top-count {
    font-size: .8125rem;
    color: #52525b;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .lv-top-count strong {
    font-size: 1rem;
    color: #18181b;
  }

  .lv-top-date {
    font-size: .75rem;
    color: #a1a1aa;
  }

  .lv-top-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }

  /* URI列 */
  .lv-uri-cell {
    max-width: 340px;
  }

  .lv-uri-text {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: .75rem;
  }

  /* UA列 */
  .lv-ua-cell {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    color: #3f3f46;
    word-break: break-all;
    min-width: 0;
  }

  /* パネル */
  .lv-panel {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
  }

  .lv-panel__head {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 12px 16px;
    font-size: .8125rem;
    font-weight: 600;
    color: #3f3f46;
    border-bottom: 1px solid #f4f4f5;
    background: #fafafa;
  }

  .lv-panel__head svg {
    color: #a1a1aa;
    flex-shrink: 0;
  }

  .lv-panel__count {
    margin-left: auto;
    font-size: .6875rem;
    font-weight: 500;
    color: #a1a1aa;
  }

  .lv-panel__empty {
    padding: 20px 16px;
    font-size: .8125rem;
    color: #a1a1aa;
    margin: 0;
    text-align: center;
  }

  /* 絞り込みフォーム */
  .lv-side-filter {
    padding: 10px 14px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .lv-side-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .lv-side-field label {
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .04em;
  }

  .lv-side-field select {
    width: 100%;
    padding: 6px 8px;
    font-size: .8125rem;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    background: #fafafa;
    color: #3f3f46;
    cursor: pointer;
  }

  .lv-side-field select:focus {
    outline: 2px solid #18181b;
    outline-offset: 1px;
  }

  .lv-text-input {
    padding: 6px 8px;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    font-size: .8125rem;
    width: 100%;
    color: #3f3f46;
    background: #fafafa;
  }

  .lv-text-input:focus {
    outline: 2px solid #18181b;
    outline-offset: 1px;
  }

  .lv-side-field--check {
    flex-direction: row;
    align-items: center;
  }

  .lv-check-label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: .8125rem;
    color: #3f3f46;
    cursor: pointer;
    text-transform: none;
    font-weight: 500;
    letter-spacing: 0;
  }

  .lv-side-meta {
    padding-top: 6px;
    font-size: .75rem;
    color: #71717a;
    border-top: 1px solid #f4f4f5;
    margin-top: 2px;
  }

  .lv-side-meta strong {
    color: #3f3f46;
    font-weight: 600;
  }

  /* 不審アクセス通知バナー */
  .lv-alert-banner {
    background: #fff;
    border: 1px solid #fca5a5;
    border-left: 4px solid #dc2626;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 16px;
  }

  .lv-alert-header {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #991b1b;
    font-size: .875rem;
    font-weight: 600;
    margin-bottom: 10px;
  }

  .lv-alert-header svg {
    color: #dc2626;
    flex-shrink: 0;
  }

  .lv-alert-counts {
    display: flex;
    gap: 6px;
    margin-left: auto;
  }

  .lv-alert-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    border-radius: 99px;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-alert-chip.-high {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }

  .lv-alert-chip.-medium {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
  }

  .lv-alert-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
  }

  .lv-alert-item {
    display: flex;
    flex-direction: column;
    gap: 0;
    font-size: .8125rem;
    padding: 6px 10px;
    border-radius: 6px;
  }

  .lv-alert-item.-high {
    background: #fef2f2;
  }

  .lv-alert-item.-medium {
    background: #fff7ed;
  }

  .lv-alert-label {
    font-weight: 600;
    color: #18181b;
    white-space: nowrap;
  }

  .lv-alert-item.-high .lv-alert-label {
    color: #991b1b;
  }

  .lv-alert-item.-medium .lv-alert-label {
    color: #9a3412;
  }

  .lv-alert-meta {
    font-size: .75rem;
    color: #71717a;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
  }

  .lv-alert-row {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
    padding: 2px 0;
  }

  .lv-alert-row:hover .lv-alert-label {
    text-decoration: underline;
  }

  .lv-alert-toggle-icon {
    margin-left: auto;
    color: #a1a1aa;
    transition: transform .15s;
    flex-shrink: 0;
  }

  .lv-alert-row[aria-expanded="true"] .lv-alert-toggle-icon {
    transform: rotate(180deg);
  }

  .lv-alert-detail {
    margin-top: 8px;
    overflow-x: auto;
  }

  .lv-alert-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .75rem;
  }

  .lv-alert-table th {
    background: #f4f4f5;
    padding: 4px 8px;
    text-align: left;
    white-space: nowrap;
    font-weight: 600;
    color: #52525b;
    border-bottom: 1px solid #e4e4e7;
  }

  .lv-alert-table td {
    padding: 4px 8px;
    vertical-align: top;
    border-bottom: 1px solid #f4f4f5;
    color: #3f3f46;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
  }

  .lv-alert-table tr:last-child td {
    border-bottom: none;
  }

  .lv-alert-table code {
    font-size: .75rem;
    word-break: break-all;
  }

  .lv-alert-ua {
    max-width: 300px;
    word-break: break-all;
    white-space: normal;
  }

  /* IP一覧 */
  .lv-ip-list {
    list-style: none;
    margin: 0;
    padding: 6px 0;
  }

  .lv-ip-item {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 12px;
    overflow: hidden;
  }

  .lv-ip-item:not(:last-child) {
    border-bottom: 1px solid #f9f9f9;
  }

  .lv-ip-bar {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    background: #f0f9ff;
    z-index: 0;
    transition: width .3s ease;
  }

  .lv-ip-addr {
    position: relative;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    color: #3f3f46;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .lv-ip-cnt {
    position: relative;
    font-size: .6875rem;
    font-weight: 600;
    color: #2271b1;
    font-variant-numeric: tabular-nums;
    flex-shrink: 0;
  }

  /* ── タブバッジ（不審アクセス件数） ── */
  .lv-tab-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    margin-left: 6px;
    border-radius: 9px;
    background: #ef4444;
    color: #fff;
    font-size: .6875rem;
    font-weight: 700;
    line-height: 1;
  }

  /* ── アクセスタブのミニ通知バー ── */
  .lv-alert-mini {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    margin-bottom: 12px;
    background: #fef9c3;
    border: 1px solid #fde047;
    border-radius: 6px;
    font-size: .8125rem;
    color: #713f12;
  }

  .lv-alert-mini svg {
    flex-shrink: 0;
    color: #ca8a04;
  }

  .lv-alert-mini-link {
    margin-left: auto;
    color: #2271b1;
    text-decoration: none;
    font-weight: 500;
  }

  .lv-alert-mini-link:hover {
    text-decoration: underline;
  }

  /* ── suspicious タブ: サマリーカード ── */
  .lv-sus-summary-row {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }

  .lv-sus-stat {
    flex: 1;
    min-width: 100px;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 14px 16px;
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    gap: 4px;
  }

  .lv-sus-stat.-high {
    border-color: #fca5a5;
    background: #fff5f5;
  }

  .lv-sus-stat.-medium {
    border-color: #fcd34d;
    background: #fffbeb;
  }

  .lv-sus-stat__num {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1;
    font-variant-numeric: tabular-nums;
  }

  .lv-sus-stat.-high .lv-sus-stat__num {
    color: #dc2626;
  }

  .lv-sus-stat.-medium .lv-sus-stat__num {
    color: #d97706;
  }

  .lv-sus-stat__label {
    font-size: .75rem;
    color: #71717a;
  }

  /* ── IP リスト強化 ── */
  .lv-ip-bar-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
  }

  .lv-ip-cnt-chips {
    display: flex;
    gap: 2px;
  }

  .lv-ip-cnt-chip {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 4px;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-ip-cnt-chip.-high {
    background: #fee2e2;
    color: #b91c1c;
  }

  .lv-ip-cnt-chip.-medium {
    background: #fef9c3;
    color: #92400e;
  }

  .lv-ip-actions {
    margin-top: 4px;
  }

  .lv-ip-item.-blocked {
    opacity: .65;
    background: #f4f4f5;
  }

  /* ── ブロック/解除ボタン ── */
  .lv-btn--block {
    background: #dc2626;
    color: #fff;
    border: 1px solid #b91c1c;
    font-weight: 700;
  }

  .lv-btn--block:hover {
    background: #b91c1c;
    border-color: #991b1b;
  }

  .lv-btn--block:disabled {
    opacity: .6;
    cursor: not-allowed;
  }

  .lv-btn--unblock {
    background: #fff;
    color: #3f3f46;
    border: 1px solid #d4d4d8;
  }

  .lv-btn--unblock:hover {
    background: #f4f4f5;
  }

  .lv-btn--unblock:disabled {
    opacity: .6;
    cursor: not-allowed;
  }

  /* ── 検出種別リスト ── */
  .lv-label-list {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .lv-label-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 12px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    gap: 8px;
  }

  .lv-label-item:last-child {
    border-bottom: none;
  }

  .lv-label-item.-high {
    border-left: 3px solid #ef4444;
  }

  .lv-label-item.-medium {
    border-left: 3px solid #f59e0b;
  }

  .lv-label-name {
    flex: 1;
  }

  .lv-label-cnt {
    font-weight: 600;
    color: #52525b;
    font-size: .75rem;
  }

  /* ── ブロック済みIPリスト ── */
  .lv-blocked-list {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .lv-blocked-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 12px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    gap: 8px;
  }

  .lv-blocked-item:last-child {
    border-bottom: none;
  }

  /* ── 通知バナー ── */
  .lv-notice {
    padding: 10px 14px;
    border-radius: 6px;
    font-size: .8125rem;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .lv-notice--success {
    background: #f0fdf4;
    border: 1px solid #86efac;
    color: #15803d;
  }

  .lv-notice code {
    background: #dcfce7;
    padding: 1px 6px;
    border-radius: 3px;
    font-family: monospace;
    font-size: .8125rem;
  }

  /* ── 自動ブロック候補バナー ── */
  .lv-autoblock-banner {
    margin-bottom: 16px;
    padding: 12px 16px;
    background: #fff7ed;
    border: 1px solid #fed7aa;
    border-radius: 6px;
  }

  .lv-autoblock-banner__header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    color: #c2410c;
  }

  .lv-autoblock-banner__note {
    margin-left: auto;
    font-size: .6875rem;
    color: #9a3412;
    opacity: .75;
  }

  .lv-autoblock-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .8125rem;
  }

  .lv-autoblock-table th {
    padding: 6px 10px;
    text-align: left;
    font-weight: 600;
    color: #6b7280;
    background: #fff7ed;
    border-bottom: 1px solid #fed7aa;
    white-space: nowrap;
  }

  .lv-autoblock-table td {
    padding: 7px 10px;
    border-bottom: 1px solid #fef3c7;
    vertical-align: middle;
  }

  .lv-autoblock-table tr:last-child td {
    border-bottom: none;
  }

  .lv-autoblock-ip {
    font-size: .8125rem;
    font-weight: 700;
    color: #1e293b;
    font-family: monospace;
    background: none;
    padding: 0;
  }

  .lv-autoblock-cnt {
    white-space: nowrap;
    font-weight: 600;
  }

  .lv-autoblock-cnt.-high  { color: #b91c1c; }
  .lv-autoblock-cnt.-medium { color: #92400e; }

  /* IP折りたたみ */
  .lv-ip-more {
    list-style: none;
    padding: 0;
    margin: 0;
  }

  .lv-ip-toggle {
    display: block;
    width: 100%;
    padding: 6px;
    margin-top: 4px;
    background: none;
    border: none;
    color: #6b7280;
    font-size: .75rem;
    cursor: pointer;
    text-align: center;
  }

  .lv-ip-toggle:hover {
    color: #374151;
    background: #f9fafb;
    border-radius: 4px;
  }

  /* ── リスクバッジ ── */
  .lv-badge-high {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    background: #fee2e2;
    color: #b91c1c;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-badge-medium {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    background: #fef9c3;
    color: #92400e;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-blocked-row td {
    opacity: .55;
  }

  /* ── Toast通知 ── */
  #lv-toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    padding: 10px 18px;
    border-radius: 6px;
    background: #18181b;
    color: #fff;
    font-size: .875rem;
    z-index: 9999;
    pointer-events: none;
    opacity: 0;
    transition: opacity .2s;
  }

  #lv-toast.visible {
    opacity: 1;
  }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // アコーディオン（アクセスログの行クリック詳細展開）
    document.querySelectorAll('.lv-row-main').forEach(function(row) {
      function toggle() {
        var targetId = row.dataset.target;
        var detail = document.getElementById(targetId);
        if (!detail) return;
        var isOpen = !detail.hidden;
        detail.hidden = isOpen;
        row.classList.toggle('-open', !isOpen);
      }
      row.addEventListener('click', toggle);
      row.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggle();
        }
      });
    });

    // アコーディオン（不審アクセスバナーの各カテゴリ展開）
    document.querySelectorAll('.lv-alert-row').forEach(function(row) {
      function toggle() {
        var targetId = row.dataset.susTarget;
        var detail = document.getElementById(targetId);
        if (!detail) return;
        var isOpen = !detail.hidden;
        detail.hidden = isOpen;
        row.setAttribute('aria-expanded', String(!isOpen));
      }
      row.addEventListener('click', toggle);
      row.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggle();
        }
      });
    });
  });

  // 期間セレクト変更時にカスタム日付入力を表示/非表示（アクセスログ）
  function onAccessPeriodChange(sel) {
    var custom = document.getElementById('access-custom-dates');
    if (sel.value === 'custom') {
      custom.hidden = false;
    } else {
      custom.hidden = true;
      sel.form.submit();
    }
  }

  // 期間セレクト変更時にカスタム日付入力を表示/非表示（アクティビティ）
  function onActivityPeriodChange(sel) {
    var custom = document.getElementById('activity-custom-dates');
    if (sel.value === 'custom') {
      custom.hidden = false;
    } else {
      custom.hidden = true;
      sel.form.submit();
    }
  }

  // IPブロック/解除 Ajax処理
  (function() {
    var toast = document.createElement('div');
    toast.id = 'lv-toast';
    document.body.appendChild(toast);

    function showToast(msg, isError) {
      toast.textContent = msg;
      toast.style.background = isError ? '#dc2626' : '#18181b';
      toast.classList.add('visible');
      setTimeout(function() {
        toast.classList.remove('visible');
      }, 3000);
    }

    document.addEventListener('click', function(e) {
      var btn = e.target.closest('.lv-btn--block, .lv-btn--unblock');
      if (!btn) return;

      var ip = btn.dataset.ip;
      var nonce = btn.dataset.nonce;
      var isBlock = btn.classList.contains('lv-btn--block');
      var action = isBlock ? 'allmanage_block_ip' : 'allmanage_unblock_ip';

      btn.disabled = true;
      btn.textContent = '処理中…';

      var fd = new FormData();
      fd.append('action', action);
      fd.append('ip', ip);
      fd.append('nonce', nonce);

      fetch(ajaxurl, {
          method: 'POST',
          body: fd
        })
        .then(function(r) {
          return r.json();
        })
        .then(function(data) {
          if (data.success) {
            showToast(isBlock ? ip + ' をブロックしました' : ip + ' のブロックを解除しました');
            setTimeout(function() {
              location.reload();
            }, 800);
          } else {
            showToast(data.data || 'エラーが発生しました', true);
            btn.disabled = false;
            btn.textContent = isBlock ? 'このIPをブロック' : 'ブロック解除';
          }
        })
        .catch(function() {
          showToast('通信エラーが発生しました', true);
          btn.disabled = false;
          btn.textContent = isBlock ? 'このIPをブロック' : 'ブロック解除';
        });
    });
  }());
</script>
