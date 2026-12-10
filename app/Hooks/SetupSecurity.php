<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Logger\AccessLogReader;
use App\Services\Logger\IpBlockManager;

/**---------------------------------------------
 * セキュリティ強化フッククラス
 * ---------------------------------------------
 * - WordPress のバージョン情報・ユーザー情報の隠蔽
 * - REST API・XML-RPC の不要エンドポイント制限
 * - ログインエラーメッセージの汎用化
 * - コメント機能の完全無効化
 */
class SetupSecurity implements BootableWpHookInterface
{
  public const AUTO_BLOCK_PERIOD = '30days';
  public const AUTO_BLOCK_THRESHOLD = 10;

  public function boot(): void
  {
    // バージョン情報の隠蔽
    remove_action('wp_head', 'wp_generator');
    add_filter('the_generator', '__return_empty_string');
    add_action('template_redirect', $this->removeGeneratorMetaTag(...));

    // REST API・XML-RPC
    add_filter('rest_endpoints', $this->removeUsersEndpoint(...));
    add_filter('xmlrpc_enabled', '__return_false');
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');

    // ユーザー名隠蔽
    add_filter('login_errors', $this->obscureLoginError(...));
    add_action('template_redirect', $this->redirectAuthorArchive(...));

    // CSS/JS の ?ver= クエリパラメータを削除してバージョン推測を防ぐ
    add_filter('style_loader_src', $this->removeAssetVersion(...), 9999);
    add_filter('script_loader_src', $this->removeAssetVersion(...), 9999);

    // post タイプへのスパム投稿をブロック（新規作成のみ対象）
    add_filter('wp_insert_post_empty_content', $this->blockSpamPost(...), 10, 2);

    // ブロック済みIPからのアクセスを早期に遮断する
    add_action('init', $this->blockBannedIp(...), 1);

    // IPブロック/解除・ログ取得 Ajax ハンドラ（管理者専用）
    add_action('wp_ajax_allmanage_block_ip',    $this->ajaxBlockIp(...));
    add_action('wp_ajax_allmanage_unblock_ip',  $this->ajaxUnblockIp(...));
    add_action('wp_ajax_allmanage_get_ip_logs', $this->ajaxGetIpLogs(...));
    add_action('wp_ajax_allmanage_manage_ip', $this->ajaxManageIp(...));

    // 高リスク10件以上のIPを1時間ごとに自動ブロックする
    add_action('allmanage_auto_block_check', $this->runAutoBlock(...));
    if (!wp_next_scheduled('allmanage_auto_block_check')) {
      wp_schedule_event(time(), 'hourly', 'allmanage_auto_block_check');
    }

    // コメント機能の完全無効化
    add_action('admin_init', $this->disableComments(...));
    add_filter('comments_open', '__return_false', 20, 2);
    add_filter('pings_open', '__return_false', 20, 2);
    add_filter('comments_array', '__return_empty_array', 10, 2);
    remove_action('wp_head', 'feed_links_extra', 3);
    add_action('wp_before_admin_bar_render', $this->removeCommentsFromAdminBar(...));
  }

  /**
   * <meta name="generator"> タグをHTMLから除去する
   */
  public function removeGeneratorMetaTag(): void
  {
    ob_start(function (string $html): string {
      return preg_replace('/<meta\s+name=["\']generator["\'][^>]*>/i', '', $html) ?? $html;
    });
  }

  /**
   * REST API の /users エンドポイントを未認証アクセスから削除する
   *
   * 認証済みユーザーは引き続き利用可能にする。
   */
  public function removeUsersEndpoint(array $endpoints): array
  {
    if (! is_user_logged_in()) {
      unset($endpoints['/wp/v2/users']);
      unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }

    return $endpoints;
  }

  /**
   * ログイン失敗時のエラーメッセージを汎用化する
   *
   * デフォルトではユーザー名・パスワードのどちらが違うかを示すメッセージが返り、
   * ユーザー名の存在確認に利用される恐れがある。
   */
  public function obscureLoginError(): string
  {
    return 'ユーザー名またはパスワードが正しくありません';
  }

  /**
   * /?author=N によるユーザー名露出をトップページへリダイレクトする
   */
  public function redirectAuthorArchive(): void
  {
    if (is_author()) {
      wp_redirect(home_url('/'), 301);
      exit;
    }
  }

  /**
   * コメント機能を管理画面から無効化する
   *
   * 既存投稿のコメントステータスをクローズし、メニュー・設定画面も除去する。
   */
  public function disableComments(): void
  {
    // 全投稿タイプのコメント・トラックバックサポートを削除
    foreach (get_post_types() as $post_type) {
      if (post_type_supports($post_type, 'comments')) {
        remove_post_type_support($post_type, 'comments');
        remove_post_type_support($post_type, 'trackbacks');
      }
    }

    // 管理メニューからコメントを削除
    remove_menu_page('edit-comments.php');

    // 設定 → ディスカッションを非表示
    remove_submenu_page('options-general.php', 'options-discussion.php');
  }

  /**
   * CSS/JS URL から ?ver= クエリパラメータを除去する
   */
  public function removeAssetVersion(string $src): string
  {
    return $src ? remove_query_arg('ver', $src) : $src;
  }

  /**
   * 管理バーのコメントリンクを削除する
   */
  public function removeCommentsFromAdminBar(): void
  {
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('comments');
  }

  /**
   * post タイプへのスパム新規投稿をブロックする。
   * 既存記事の更新（ID あり）は通常通り処理させる。
   *
   * @param bool                 $maybe_empty
   * @param array<string, mixed> $postarr
   */
  public function blockSpamPost(bool $maybe_empty, array $postarr): bool
  {
    $post_type = isset($postarr['post_type']) ? (string) $postarr['post_type'] : 'post';

    if ($post_type === 'post' && empty($postarr['ID'])) {
      return true;
    }

    return $maybe_empty;
  }

  /**
   * アクセスログを解析して高リスク10件以上のIPを自動ブロックする。
   *
   * WP-Cron で1時間ごとに実行される。タブを開かなくてもブロックが機能する。
   */
  public function runAutoBlock(): void
  {
    try {
      IpBlockManager::run('cron');
    } catch (\RuntimeException $e) {
      error_log($e->getMessage());
    }
  }

  /**
   * ブロック済みIPからのリクエストを早期に拒否する。
   *
   * init の優先度 1 で実行し、テーマや他プラグインより先に遮断する。
   * X-Forwarded-For は信頼できないため REMOTE_ADDR のみ参照する。
   */
  public function blockBannedIp(): void
  {
    $blocked_ips = get_option('allmanage_blocked_ips', []);
    if (empty($blocked_ips)) {
      return;
    }

    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!$remote_addr || !in_array($remote_addr, (array) $blocked_ips, true)) {
      return;
    }

    status_header(403);
    nocache_headers();
    exit('Access Denied');
  }

  /**
   * Ajax: IPをブロックリストに追加する（管理者専用）
   */
  public function ajaxBlockIp(): void
  {
    $this->changeIp('block', 'allmanage_block_ip');
  }

  /** 管理者が指定したIPのブロックを解除する。 */
  public function ajaxUnblockIp(): void
  {
    $this->changeIp('unblock', 'allmanage_unblock_ip');
  }

  /** 手動実行・判定用解除時刻・ホワイトリストの操作を処理する。 */
  public function ajaxManageIp(): void
  {
    $this->verifyIpAction('allmanage_manage_ip');
    $operation = sanitize_text_field($_POST['operation'] ?? '');
    if ($operation === 'run') {
      try {
        $result = IpBlockManager::run('admin', get_current_user_id());
      } catch (\RuntimeException $e) {
        wp_send_json_error($e->getMessage(), 500);
      }
      if ($result['status'] !== 'success') {
        wp_send_json_error($result, 500);
      }
      wp_send_json_success($result);
    }
    if (!in_array($operation, ['reset_release', 'allow', 'disallow'], true)) {
      wp_send_json_error('不明な操作です', 400);
    }
    $this->changeIp($operation, 'allmanage_manage_ip');
  }

  /** 管理者操作のPOST・権限・nonceを検証する。 */
  private function verifyIpAction(string $action): void
  {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
      wp_send_json_error('POSTが必要です', 405);
    }
    if (!current_user_can('manage_options')) {
      wp_send_json_error('権限がありません', 403);
    }
    if (!wp_verify_nonce(sanitize_text_field($_POST['nonce'] ?? ''), $action)) {
      wp_send_json_error('nonceが無効です', 403);
    }
  }

  /** IPv4・IPv6を検証し、従来のAJAXレスポンス形式で返す。 */
  private function changeIp(string $action, string $nonceAction): void
  {
    $this->verifyIpAction($nonceAction);
    $ip = is_string($_POST['ip'] ?? null) ? trim(wp_unslash($_POST['ip'])) : '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
      wp_send_json_error('IPアドレスが無効です', 400);
    }

    try {
      $blocked = IpBlockManager::change($action, $ip, get_current_user_id());
    } catch (\RuntimeException $e) {
      wp_send_json_error($e->getMessage(), 500);
    }
    wp_send_json_success(['ip' => $ip, 'blocked' => $blocked]);
  }

  /**
   * Ajax: 指定IPの不審アクセスログを返す（管理者専用・遅延読み込み用）
   */
  public function ajaxGetIpLogs(): void
  {
    if (!current_user_can('manage_options')) {
      wp_send_json_error('権限がありません', 403);
    }

    $nonce = sanitize_text_field($_POST['nonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'allmanage_get_ip_logs')) {
      wp_send_json_error('nonceが無効です', 403);
    }

    $ip      = sanitize_text_field($_POST['ip'] ?? '');
    $period  = sanitize_text_field($_POST['period'] ?? '7days');
    $date_from = sanitize_text_field($_POST['date_from'] ?? '');
    $date_to   = sanitize_text_field($_POST['date_to'] ?? '');
    $uri = is_string($_POST['uri'] ?? null) ? trim(wp_unslash($_POST['uri'])) : '';
    $label = is_string($_POST['label'] ?? null) ? trim(wp_unslash($_POST['label'])) : '';

    if (!$ip) {
      wp_send_json_error('IPアドレスが指定されていません', 400);
    }

    $period_data = AccessLogReader::resolvePeriod($period, $date_from, $date_to);
    $entries = iterator_to_array(AccessLogReader::suspiciousEntries(
      $period_data['date_from'],
      $period_data['date_to'],
      $ip === '不明' ? '' : $ip,
      $uri,
      $label
    ), false);
    usort($entries, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));

    // JST変換（UTC+9）
    $to_jst = static function (string $dt): string {
      try {
        $d = new \DateTimeImmutable($dt, new \DateTimeZone('UTC'));
        return $d->setTimezone(new \DateTimeZone('Asia/Tokyo'))->format('Y-m-d H:i:s');
      } catch (\Throwable) {
        return $dt;
      }
    };

    $rows = array_map(fn($e) => [
      'datetime' => $to_jst($e['datetime']),
      'level'    => $e['level'] ?? '',
      'label'    => $e['label'] ?? '',
      'uri'      => $e['uri'] ?? '',
      'status'   => $e['status'] ?? '',
    ], $entries);

    wp_send_json_success(['ip' => $ip, 'logs' => $rows]);
  }
}
