<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Logger\AccessLogReader;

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

    // IPブロック/解除 Ajax ハンドラ（管理者専用）
    add_action('wp_ajax_allmanage_block_ip',   $this->ajaxBlockIp(...));
    add_action('wp_ajax_allmanage_unblock_ip', $this->ajaxUnblockIp(...));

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
    $result = AccessLogReader::query(['period' => 'month']);

    /** @var list<array{ip: string, level: string}> $suspicious */
    $suspicious = $result['suspicious_entries'] ?? [];
    if (empty($suspicious)) {
      return;
    }

    // IP別の高リスク件数を集計する
    $ip_high_counts = [];
    foreach ($suspicious as $entry) {
      $ip = (string) ($entry['ip'] ?? '');
      if ($ip === '' || $ip === '不明') {
        continue;
      }
      if (($entry['level'] ?? '') === 'high') {
        $ip_high_counts[$ip] = ($ip_high_counts[$ip] ?? 0) + 1;
      }
    }

    $blocked_ips = get_option('allmanage_blocked_ips', []);
    if (!is_array($blocked_ips)) {
      $blocked_ips = [];
    }

    $newly_blocked = [];
    foreach ($ip_high_counts as $ip => $count) {
      if ($count >= 10 && !in_array($ip, $blocked_ips, true)) {
        $blocked_ips[]   = $ip;
        $newly_blocked[] = $ip;
      }
    }

    if (!empty($newly_blocked)) {
      update_option('allmanage_blocked_ips', $blocked_ips, false);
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
    if (!current_user_can('manage_options')) {
      wp_send_json_error('権限がありません', 403);
    }

    $nonce = sanitize_text_field($_POST['nonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'allmanage_block_ip')) {
      wp_send_json_error('nonceが無効です', 403);
    }

    $ip = sanitize_text_field($_POST['ip'] ?? '');
    if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP)) {
      wp_send_json_error('IPアドレスが無効です', 400);
    }

    $blocked = get_option('allmanage_blocked_ips', []);
    if (!is_array($blocked)) {
      $blocked = [];
    }

    if (!in_array($ip, $blocked, true)) {
      $blocked[] = $ip;
      update_option('allmanage_blocked_ips', $blocked, false);
    }

    wp_send_json_success(['ip' => $ip, 'blocked' => $blocked]);
  }

  /**
   * Ajax: IPをブロックリストから削除する（管理者専用）
   */
  public function ajaxUnblockIp(): void
  {
    if (!current_user_can('manage_options')) {
      wp_send_json_error('権限がありません', 403);
    }

    $nonce = sanitize_text_field($_POST['nonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'allmanage_unblock_ip')) {
      wp_send_json_error('nonceが無効です', 403);
    }

    $ip = sanitize_text_field($_POST['ip'] ?? '');
    if (!$ip) {
      wp_send_json_error('IPアドレスが無効です', 400);
    }

    $blocked = get_option('allmanage_blocked_ips', []);
    if (!is_array($blocked)) {
      $blocked = [];
    }

    $blocked = array_values(array_filter($blocked, fn($b) => $b !== $ip));
    update_option('allmanage_blocked_ips', $blocked, false);

    wp_send_json_success(['ip' => $ip, 'blocked' => $blocked]);
  }
}
