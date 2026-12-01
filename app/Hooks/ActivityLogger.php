<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Logger\Logger;
use App\Services\Config;
use App\Services\Http\Runtime;

/**---------------------------------------------
 * WP 管理画面アクティビティログ記録クラス
 * ---------------------------------------------
 * - 投稿・ページ編集（コンテンツdiff付き）
 * - メディアアップロード・削除
 * - テーマ・プラグインファイル編集
 * - ユーザーログイン・ログアウト
 * を記録する
 */
class ActivityLogger implements BootableWpHookInterface
{
  /**
   * フック登録
   */
  public function boot(): void
  {
    // 投稿保存前にコンテンツを退避（diff用）
    add_action('pre_post_update', $this->beforePostUpdate(...), 10, 2);

    // 投稿保存後にログ記録
    add_action('post_updated', $this->onPostUpdated(...), 10, 3);

    // メディアアップロード
    add_action('add_attachment', $this->onAttachmentAdded(...));

    // メディア削除
    add_action('delete_attachment', $this->onAttachmentDeleted(...), 10, 2);

    // テーマ・プラグインファイル編集（WP内エディタ経由）
    // priority 1 で編集前の内容を退避し、shutdown でログ記録する
    // （WP コアはファイル書き込み後に wp_send_json_success → wp_die するため
    //   書き込み成功の確認は shutdown タイミングまで待つ必要がある）
    add_action('wp_ajax_edit-theme-plugin-file', $this->prepareFileEdit(...), 1);

    // WordPress 設定変更（一般設定・表示設定・パーマリンク等）
    // updated_option は変更後の値が確定したタイミングで発火する
    add_action('updated_option', $this->onOptionUpdated(...), 10, 3);

    // ユーザー追加
    add_action('user_register', $this->onUserRegister(...));

    // ユーザー削除（削除前に発火する delete_user でユーザー情報を取得する）
    add_action('delete_user', $this->onUserDelete(...), 10, 2);

    // ユーザー権限変更
    add_action('set_user_role', $this->onUserRoleChanged(...), 10, 3);

    // プラグイン有効化・無効化
    add_action('activated_plugin', $this->onPluginActivated(...), 10, 2);
    add_action('deactivated_plugin', $this->onPluginDeactivated(...), 10, 2);

    // ログイン失敗
    add_action('wp_login_failed', $this->onLoginFailed(...), 10, 2);

    // パスワードリセット
    add_action('after_password_reset', $this->onPasswordReset(...), 10, 2);

    // ログイン
    add_action('wp_login', $this->onLogin(...), 10, 2);

    // ログアウト
    add_action('wp_logout', $this->onLogout(...));
  }

  /**
   * 投稿更新前にコンテンツを退避する（diff生成用）
   */
  public function beforePostUpdate(int $post_id, array $data): void
  {
    $post = get_post($post_id);
    if (!$post) {
      return;
    }

    // グローバルに退避（同一リクエスト内で post_updated フックから参照する）
    $GLOBALS['_activity_logger_before'][$post_id] = $post->post_content;
  }

  /**
   * 投稿保存後にログを記録する
   */
  public function onPostUpdated(int $post_id, \WP_Post $post_after, \WP_Post $post_before): void
  {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
      return;
    }

    // auto-draft（自動下書き）はログ不要
    if ($post_after->post_status === 'auto-draft') {
      return;
    }

    $before  = $GLOBALS['_activity_logger_before'][$post_id] ?? $post_before->post_content;
    $after   = $post_after->post_content;
    $diff    = $this->makeDiff($before, $after);

    $this->log('post_updated', [
      'post_id'    => $post_id,
      'post_type'  => $post_after->post_type,
      'post_title' => $post_after->post_title,
      'post_status'=> $post_after->post_status,
      'diff'       => $diff,
    ]);

    unset($GLOBALS['_activity_logger_before'][$post_id]);
  }

  /**
   * メディア追加時にログを記録する
   */
  public function onAttachmentAdded(int $post_id): void
  {
    $post = get_post($post_id);
    $url  = $post ? wp_get_attachment_url($post_id) : '';

    $this->log('media_uploaded', [
      'attachment_id' => $post_id,
      'filename'      => $post ? basename(get_attached_file($post_id) ?: '') : '',
      'url'           => $url,
    ]);
  }

  /**
   * メディア削除時にログを記録する
   */
  public function onAttachmentDeleted(int $post_id, \WP_Post $post): void
  {
    $this->log('media_deleted', [
      'attachment_id' => $post_id,
      'filename'      => basename(get_attached_file($post_id) ?: ''),
      'title'         => $post->post_title,
    ]);
  }

  /**
   * ファイル編集前に内容を退避し、shutdown でログ記録を予約する
   *
   * WP コアはファイル書き込み後に wp_send_json_success() → exit するため、
   * do_action() でフックを発火しない。shutdown タイミングで記録することで
   * 書き込み成功後のみログを残せる。
   */
  public function prepareFileEdit(): void
  {
    $file       = sanitize_text_field($_POST['file'] ?? '');
    $theme      = sanitize_text_field($_POST['theme'] ?? '');
    $plugin     = sanitize_text_field($_POST['plugin'] ?? '');
    $newcontent = $_POST['newcontent'] ?? '';

    if (!$file) {
      return;
    }

    $full_path = '';
    if ($theme) {
      $full_path = get_theme_root() . '/' . $theme . '/' . $file;
    } elseif ($plugin) {
      $full_path = WP_PLUGIN_DIR . '/' . $file;
    }

    if (!$full_path || !file_exists($full_path)) {
      return;
    }

    $before = (string) file_get_contents($full_path);

    // shutdown 時点でファイルは書き込み済みなので diff を生成してログ記録
    add_action('shutdown', function () use ($file, $theme, $plugin, $full_path, $before, $newcontent): void {
      // ファイルが実際に変更されているか確認（書き込み失敗時はスキップ）
      $written = file_exists($full_path) ? (string) file_get_contents($full_path) : $before;
      if ($written === $before) {
        return;
      }

      $this->log('file_edited', [
        'file'   => $file,
        'theme'  => $theme,
        'plugin' => $plugin,
        'diff'   => $this->makeDiff($before, $newcontent),
      ]);
    });
  }

  /**
   * ログイン時にログを記録する
   */
  public function onLogin(string $user_login, \WP_User $user): void
  {
    $this->log('login', [
      'user_id'    => $user->ID,
      'user_login' => $user_login,
      'user_email' => $user->user_email,
    ]);
  }

  /**
   * WordPress 設定変更時にログを記録する
   *
   * WP コアが内部で頻繁に更新するオプション（_transient_* 等）はスキップし、
   * 管理者が意図的に変更した設定のみを記録する
   */
  public function onOptionUpdated(string $option, mixed $old_value, mixed $new_value): void
  {
    // 内部オプション・一時キャッシュ・ノンスはスキップ
    if (
      str_starts_with($option, '_transient_') ||
      str_starts_with($option, '_site_transient_') ||
      str_starts_with($option, 'cron') ||
      str_starts_with($option, 'recovery_') ||
      in_array($option, ['active_plugins', 'recently_activated', 'widget_', 'sidebars_widgets', 'user_count'], true)
    ) {
      return;
    }

    // 値が実質的に変わっていない場合はスキップ
    // （シリアライズして比較することで配列・オブジェクトにも対応）
    if (maybe_serialize($old_value) === maybe_serialize($new_value)) {
      return;
    }

    // 機密情報を含む可能性があるオプション名の場合は値をマスクする
    $is_sensitive = (bool) preg_match('/password|secret|token|key|auth|api_key|nonce/i', $option);
    $mask         = fn(mixed $v): string => $is_sensitive ? '[REDACTED]' : (is_scalar($v) ? (string) $v : wp_json_encode($v));

    $this->log('option_updated', [
      'option'    => $option,
      'old_value' => $mask($old_value),
      'new_value' => $mask($new_value),
    ]);
  }

  /**
   * ログアウト時にログを記録する
   */
  public function onLogout(int $user_id): void
  {
    $user = get_userdata($user_id);

    $this->log('logout', [
      'user_id'    => $user_id,
      'user_login' => $user ? $user->user_login : '',
    ]);
  }

  /**
   * ユーザー登録時にログを記録する
   */
  public function onUserRegister(int $user_id): void
  {
    $user = get_userdata($user_id);

    $this->log('user_registered', [
      'user_id'    => $user_id,
      'user_login' => $user ? $user->user_login : '',
      'user_email' => $user ? $user->user_email : '',
      'roles'      => $user ? $user->roles : [],
    ]);
  }

  /**
   * ユーザー削除時にログを記録する
   *
   * delete_user フックの第3引数（WP_User）は WP 5.5 以降だが実際には渡されないため
   * get_userdata で自前取得する
   */
  public function onUserDelete(int $user_id, ?int $reassign): void
  {
    $user = get_userdata($user_id);

    $this->log('user_deleted', [
      'user_id'    => $user_id,
      'user_login' => $user ? $user->user_login : '',
      'user_email' => $user ? $user->user_email : '',
      'reassign'   => $reassign,
    ]);
  }

  /**
   * ユーザー権限変更時にログを記録する
   */
  public function onUserRoleChanged(int $user_id, string $role, array $old_roles): void
  {
    $user = get_userdata($user_id);

    $this->log('user_role_changed', [
      'user_id'    => $user_id,
      'user_login' => $user ? $user->user_login : '',
      'old_roles'  => $old_roles,
      'new_role'   => $role,
    ]);
  }

  /**
   * プラグイン有効化時にログを記録する
   */
  public function onPluginActivated(string $plugin, bool $network_wide): void
  {
    $this->log('plugin_activated', [
      'plugin'       => $plugin,
      'network_wide' => $network_wide,
    ]);
  }

  /**
   * プラグイン無効化時にログを記録する
   */
  public function onPluginDeactivated(string $plugin, bool $network_wide): void
  {
    $this->log('plugin_deactivated', [
      'plugin'       => $plugin,
      'network_wide' => $network_wide,
    ]);
  }

  /**
   * ログイン失敗時にログを記録する
   */
  public function onLoginFailed(string $username, \WP_Error $error): void
  {
    $this->log('login_failed', [
      'username'   => $username,
      'error_code' => $error->get_error_code(),
    ]);
  }

  /**
   * パスワードリセット時にログを記録する
   */
  public function onPasswordReset(\WP_User $user, string $new_pass): void
  {
    $this->log('password_reset', [
      'user_id'    => $user->ID,
      'user_login' => $user->user_login,
    ]);
  }

  /**
   * 共通ログフィールドを付加してログ記録する
   *
   * - skip_local が true のときはローカル・テストサイトではスキップする
   */
  private function log(string $event, array $context): void
  {
    if (Config::get('logger.skip_local', true) && Runtime::isLocal()) {
      return;
    }

    $logger = Logger::activity();
    if (!$logger) {
      return;
    }

    $logger->info($event, array_merge($this->commonFields(), $context));
  }

  /**
   * 全イベント共通のフィールドを返す
   */
  private function commonFields(): array
  {
    return [
      'ip'         => $_SERVER['REMOTE_ADDR'] ?? '',
      'xff'        => $this->xForwardedFor(),
      'ua'         => $_SERVER['HTTP_USER_AGENT'] ?? '',
      'user_id'    => get_current_user_id(),
      'is_logged_in' => is_user_logged_in(),
      'uri'        => $_SERVER['REQUEST_URI'] ?? '',
    ];
  }

  /**
   * X-Forwarded-For の最初の IP を返す
   */
  private function xForwardedFor(): string
  {
    $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!$xff) {
      return '';
    }

    return trim(explode(',', $xff)[0]);
  }

  /**
   * 2つのテキストの unified diff を生成する
   * 差分がない場合は空文字を返す
   */
  private function makeDiff(string $before, string $after): string
  {
    if ($before === $after) {
      return '';
    }

    $before_lines = explode("\n", $before);
    $after_lines  = explode("\n", $after);

    // LCS（最長共通部分列）ベースの unified diff を生成する
    // 変更のあった行とその前後1行のコンテキストのみ出力する
    $lcs    = $this->computeLcs($before_lines, $after_lines);
    $output = $this->renderUnifiedDiff($before_lines, $after_lines, $lcs);

    // ログサイズ抑制のため最大 200 行に制限
    if (count($output) > 200) {
      $output   = array_slice($output, 0, 200);
      $output[] = '... (truncated)';
    }

    return implode("\n", $output);
  }

  /**
   * 2つの行配列の LCS テーブルを計算する（DP法）
   */
  private function computeLcs(array $a, array $b): array
  {
    $m   = count($a);
    $n   = count($b);
    $dp  = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));

    for ($i = 1; $i <= $m; $i++) {
      for ($j = 1; $j <= $n; $j++) {
        $dp[$i][$j] = $a[$i - 1] === $b[$j - 1]
          ? $dp[$i - 1][$j - 1] + 1
          : max($dp[$i - 1][$j], $dp[$i][$j - 1]);
      }
    }

    return $dp;
  }

  /**
   * LCS テーブルをもとに unified diff 行を生成する（コンテキスト1行）
   *
   * @param array<string> $a      変更前行配列
   * @param array<string> $b      変更後行配列
   * @param array<array<int>> $dp LCS テーブル
   * @return array<string>        diff 行の配列
   */
  private function renderUnifiedDiff(array $a, array $b, array $dp): array
  {
    // LCS から編集スクリプト（操作リスト）を逆引きする
    $edits = [];
    $i     = count($a);
    $j     = count($b);

    while ($i > 0 || $j > 0) {
      if ($i > 0 && $j > 0 && $a[$i - 1] === $b[$j - 1]) {
        $edits[] = ['=', $a[$i - 1]];
        $i--;
        $j--;
      } elseif ($j > 0 && ($i === 0 || $dp[$i][$j - 1] >= $dp[$i - 1][$j])) {
        $edits[] = ['+', $b[$j - 1]];
        $j--;
      } else {
        $edits[] = ['-', $a[$i - 1]];
        $i--;
      }
    }

    $edits = array_reverse($edits);

    // 変更行インデックスを収集し、その前後1行をコンテキストとして含める
    $changed = [];
    foreach ($edits as $idx => $edit) {
      if ($edit[0] !== '=') {
        $changed[$idx] = true;
      }
    }

    $context    = 1;
    $visible    = [];
    $total      = count($edits);

    for ($k = 0; $k < $total; $k++) {
      $in_context = false;
      for ($d = -$context; $d <= $context; $d++) {
        if (isset($changed[$k + $d])) {
          $in_context = true;
          break;
        }
      }
      if ($in_context) {
        $visible[$k] = true;
      }
    }

    $output  = [];
    $skipped = false;

    foreach ($edits as $idx => $edit) {
      if (!isset($visible[$idx])) {
        if (!$skipped) {
          $output[]  = '  ...';
          $skipped   = true;
        }
        continue;
      }
      $skipped = false;
      $prefix  = match ($edit[0]) {
        '+'     => '+ ',
        '-'     => '- ',
        default => '  ',
      };
      $output[] = $prefix . $edit[1];
    }

    // 先頭・末尾の省略行を除去する
    while (!empty($output) && $output[0] === '  ...') {
      array_shift($output);
    }
    while (!empty($output) && end($output) === '  ...') {
      array_pop($output);
    }

    return $output;
  }
}
