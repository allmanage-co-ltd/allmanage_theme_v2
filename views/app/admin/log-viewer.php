<?php

use App\Services\Config;

/**
 * アクティビティログビューワー管理画面
 *
 * - /storage/logs/activity/ の日別ログファイルを読み込んで表示する
 * - Monolog テキストフォーマット（1行1エントリ）を前提とする
 * - IP・UA・ユーザーID・ログイン状態・diff を表示する
 * - manage_options 権限チェックは RegisterOptionPage 側で行っている
 */

if (!current_user_can('manage_options')) {
  wp_die('権限がありません');
}

// ---- データ準備 ----

$log_dir      = rtrim(\App\Helpers\Path::root(), '/') . Config::get('logger.activity.dir', '/storage/logs/activity/');
$date         = sanitize_text_field($_GET['log_date'] ?? date('Y-m-d'));
$event_filter = sanitize_text_field($_GET['event'] ?? '');
$ip_filter    = sanitize_text_field($_GET['ip'] ?? '');
$page         = max(1, absint($_GET['paged'] ?? 1));
$per_page     = 50;

// Monolog の日時文字列を JST に変換するヘルパー
$to_jst = static function (string $dt): string {
  try {
    $d = new \DateTimeImmutable($dt, new \DateTimeZone('UTC'));
    return $d->setTimezone(new \DateTimeZone('Asia/Tokyo'))->format('Y-m-d H:i:s');
  } catch (\Throwable) {
    return $dt;
  }
};

// 利用可能な日付一覧（ファイル一覧から生成）
$available_dates = [];
if (is_dir($log_dir)) {
  foreach (glob($log_dir . '*.log') as $file) {
    $available_dates[] = basename($file, '.log');
  }
  rsort($available_dates);
}

// 対象ログファイルの読み込み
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

// イベント種別フィルタ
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

// 出現IP集計（全エントリから集計）
$ip_counts = [];
foreach ($filtered as $e) {
  $ip = ($e['context']['xff'] ?? '') ?: ($e['context']['ip'] ?? '');
  if ($ip) {
    $ip_counts[$ip] = ($ip_counts[$ip] ?? 0) + 1;
  }
}
arsort($ip_counts);

// イベント表示名・バッジ色マップ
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

// WP オプション名 → 日本語表示マップ
$option_labels = [
  // 一般設定
  'blogname'                  => 'サイトタイトル',
  'blogdescription'           => 'キャッチフレーズ',
  'siteurl'                   => 'WordPress アドレス (URL)',
  'home'                      => 'サイトアドレス (URL)',
  'admin_email'               => '管理者メールアドレス',
  'blogpublic'                => '検索エンジンの表示',
  'default_role'              => '新規ユーザーのデフォルト権限グループ',
  'timezone_string'           => 'タイムゾーン',
  'date_format'               => '日付フォーマット',
  'time_format'               => '時刻フォーマット',
  'start_of_week'             => '週の始まり',
  // 表示設定
  'show_on_front'             => 'ホームページの表示',
  'page_on_front'             => 'フロントページ',
  'page_for_posts'            => '投稿ページ',
  'posts_per_page'            => '1ページに表示する最大投稿数',
  'posts_per_rss'             => 'RSS/Atom フィードに表示する最新の投稿数',
  // ディスカッション設定
  'default_comment_status'    => '投稿のデフォルトコメント設定',
  'comment_moderation'        => 'コメント承認',
  'moderation_notify'         => '承認待ちコメントのメール通知',
  // パーマリンク設定
  'permalink_structure'       => 'パーマリンク構造',
  'category_base'             => 'カテゴリーベース',
  'tag_base'                  => 'タグベース',
  // メディア設定
  'thumbnail_size_w'          => 'サムネイル幅',
  'thumbnail_size_h'          => 'サムネイル高さ',
  'medium_size_w'             => '中サイズ幅',
  'medium_size_h'             => '中サイズ高さ',
  'large_size_w'              => '大サイズ幅',
  'large_size_h'              => '大サイズ高さ',
  // セキュリティ・認証
  'users_can_register'        => 'ユーザー登録',
];

$base_url = admin_url('admin.php?page=log-viewer');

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
        アクティビティログ
      </h1>
    </div>

    <?php if (empty($available_dates)) : ?>

      <!-- ログなし -->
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

                <div class="lv-side-field">
                  <label for="lv-s-date">日付</label>
                  <select id="lv-s-date" name="log_date" onchange="this.form.submit()">
                    <?php foreach ($available_dates as $d) : ?>
                      <option value="<?= esc_attr($d) ?>" <?= selected($d, $date, false) ?>>
                        <?= esc_html($d) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="lv-side-field">
                  <label for="lv-s-event">イベント</label>
                  <select id="lv-s-event" name="event" onchange="this.form.submit()">
                    <option value="">すべて</option>
                    <?php foreach ($event_types as $evt) : ?>
                      <option value="<?= esc_attr($evt) ?>" <?= selected($evt, $event_filter, false) ?>>
                        <?= esc_html($event_labels[$evt] ?? $evt) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="lv-side-field">
                  <label for="lv-s-ip">IP</label>
                  <select id="lv-s-ip" name="ip" onchange="this.form.submit()">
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
                    $is_logged  = $ctx['is_logged_in'] ?? false;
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
                            printf(
                              '<code class="lv-code">%s</code>',
                              esc_html($ctx['file'] ?? '')
                            );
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
                              '<span class="lv-detail-title">%s</span>'
                              . ' <span class="lv-muted">%s</span>'
                              . ' <span style="color:#15803d">→ %s</span>',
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
    margin-bottom: 28px;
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

  .lv-header__sub {
    font-size: 0.875rem;
    color: #a1a1aa;
    font-variant-numeric: tabular-nums;
  }

  /* フィルターバー */
  .lv-filterbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }

  .lv-filterbar__form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }

  .lv-field {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .lv-field label {
    font-size: 0.8125rem;
    font-weight: 500;
    color: #52525b;
    white-space: nowrap;
  }

  .lv-field select {
    font-family: inherit;
    font-size: 0.8125rem;
    padding: 6px 10px;
    border: 1px solid #e4e4e7;
    border-radius: 7px;
    background: #fff;
    color: #18181b;
    cursor: pointer;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
  }

  .lv-field select:focus {
    border-color: #a1a1aa;
    box-shadow: 0 0 0 3px rgba(0, 0, 0, .06);
  }

  .lv-filterbar__meta {
    font-size: 0.8125rem;
    color: #52525b;
    white-space: nowrap;
  }

  .lv-filterbar__meta strong {
    color: #18181b;
    font-variant-numeric: tabular-nums;
  }

  .lv-muted {
    color: #a1a1aa;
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
    font-size: 0.6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    white-space: nowrap;
  }

  .lv-table td {
    padding: 11px 16px;
    border-bottom: 1px solid #f4f4f5;
    font-size: 0.8125rem;
    vertical-align: top;
    line-height: 1.5;
  }

  .lv-table tbody tr:last-child td {
    border-bottom: none;
  }

  .lv-table tbody tr:hover td {
    background: #fafafa;
  }

  /* バッジ */
  .lv-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 99px;
    border: 1px solid;
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
    letter-spacing: 0.01em;
  }

  /* ドット */
  .lv-center {
    text-align: center;
  }

  .lv-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }

  .lv-dot.-on {
    background: #22c55e;
  }

  .lv-dot.-off {
    background: #d4d4d8;
  }

  /* 詳細列 */
  .lv-detail-title {
    font-weight: 500;
    color: #18181b;
  }

  .lv-code {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: 0.75rem;
    background: #f4f4f5;
    padding: 2px 7px;
    border-radius: 4px;
    color: #3f3f46;
  }

  .lv-mono {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: 0.75rem;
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
    font-size: 0.6875rem;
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
    font-size: 0.8125rem;
    color: #3f3f46;
    background: #fff;
    transition: background 0.1s, border-color 0.1s;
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
    font-size: 0.875rem;
    text-align: center;
  }

  .lv-empty-state p {
    margin: 0;
  }

  .lv-empty-state code {
    font-size: 0.75rem;
    background: #f4f4f5;
    padding: 3px 10px;
    border-radius: 4px;
    color: #71717a;
    font-family: 'Menlo', monospace;
  }

  /* ボタン */
  .lv-btn {
    padding: 7px 16px;
    font-size: 0.8125rem;
    font-weight: 600;
    border-radius: 7px;
    border: 1px solid #e4e4e7;
    background: #fff;
    color: #3f3f46;
    cursor: pointer;
    font-family: inherit;
    transition: background 0.15s;
  }

  .lv-btn:hover {
    background: #f4f4f5;
  }

  /* 2カラムレイアウト（左:IPパネル / 右:テーブル） */
  .lv-layout {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 16px;
    align-items: start;
  }

  @media (max-width: 1100px) {
    .lv-layout {
      grid-template-columns: 1fr;
    }
  }

  /* UA列 */
  .lv-ua-cell {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: 0.6875rem;
    color: #3f3f46;
    word-break: break-all;
    min-width: 0;
  }

  /* IPパネル */
  .lv-layout__side {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .lv-panel {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
  }

  /* サイドパネル内の絞り込みフォーム */
  .lv-side-filter {
    padding: 8px 16px 14px;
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
    font-size: 0.6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .lv-side-field select {
    width: 100%;
    padding: 6px 8px;
    font-size: 0.8125rem;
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

  .lv-side-meta {
    padding-top: 4px;
    font-size: 0.75rem;
    color: #71717a;
    border-top: 1px solid #f4f4f5;
    margin-top: 2px;
  }

  .lv-side-meta strong {
    color: #3f3f46;
    font-weight: 600;
  }

  .lv-panel__head {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 12px 16px;
    font-size: 0.8125rem;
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
    font-size: 0.6875rem;
    font-weight: 500;
    color: #a1a1aa;
  }

  .lv-panel__empty {
    padding: 20px 16px;
    font-size: 0.8125rem;
    color: #a1a1aa;
    margin: 0;
    text-align: center;
  }

  .lv-ip-list {
    list-style: none;
    margin: 0;
    padding: 6px 0;
  }

  .lv-ip-item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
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
    transition: width 0.3s ease;
  }

  .lv-ip-addr {
    position: relative;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: 0.6875rem;
    color: #3f3f46;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .lv-ip-cnt {
    position: relative;
    font-size: 0.6875rem;
    font-weight: 600;
    color: #2271b1;
    font-variant-numeric: tabular-nums;
    flex-shrink: 0;
  }
</style>
