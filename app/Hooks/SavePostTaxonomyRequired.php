<?php

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Config;

/**---------------------------------------------
 * タクソノミー必須チェッククラス
 * ---------------------------------------------
 * - 投稿保存時にタクソノミーが選択されているか検証する
 * - 未選択の場合は投稿を下書きに戻し、エラー通知を表示する
 * - 対象の投稿タイプとタクソノミーは Config で定義する
 */
class SavePostTaxonomyRequired implements BootableWpHookInterface
{
  private array $config;

  /**
   * wp_update_post による save_post の再帰呼び出しを防ぐフラグ
   */
  private bool $checking = false;

  public function __construct()
  {
    $this->config = Config::get('cms.taxonomy_required') ?? [];
  }

  public function boot(): void
  {
    add_action('save_post',     $this->checkTaxonomy(...));
    add_action('admin_notices', $this->showErrorNotice(...));
  }

  /**
   * タクソノミー必須チェック
   *
   * - 対象投稿タイプかつタクソノミーが未選択の場合にのみ処理を行う
   * - 未選択が検出されたら投稿を下書きに戻す
   * - wp_update_post が save_post を再発火するため $checking フラグで再帰を防ぐ
   * - リダイレクト先に taxonomy_error クエリパラメータを付与してエラー通知へ繋ぐ
   */
  public function checkTaxonomy(int $post_id): void
  {
    if ($this->checking) return;

    // auto-draft・リビジョン・ゴミ箱は除外
    $post = get_post($post_id);
    if (!$post) return;
    if (in_array($post->post_status, ['auto-draft', 'trash', 'inherit'], true)) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;

    $post_type = $post->post_type;
    if (!isset($this->config[$post_type])) return;

    foreach ($this->config[$post_type] as $taxonomy => $message) {
      if (!empty(wp_get_post_terms($post_id, $taxonomy))) continue;

      $this->checking = true;

      wp_update_post([
        'ID'          => $post_id,
        'post_status' => 'draft',
      ]);

      $this->checking = false;

      add_filter('redirect_post_location', function (string $location): string {
        return add_query_arg('taxonomy_error', 1, $location);
      });

      return;
    }
  }

  /**
   * エラー通知をモーダルダイアログで表示する
   *
   * - taxonomy_error クエリパラメータが付与されている場合にのみ表示する
   * - 標準の admin_notices に埋もれないようモーダルで前面に出す
   */
  public function showErrorNotice(): void
  {
    if (!isset($_GET['taxonomy_error'])) return;

    $post_type = get_current_screen()?->post_type ?? '';
    $message   = $this->errorMessage($post_type);

    if ($message === '') return;

    $msg = esc_html($message);
    echo <<<HTML
      <div id="taxonomy-error-overlay" style="
        position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:999999;
        display:flex;align-items:center;justify-content:center;">
        <div style="
          background:#fff;border-radius:8px;padding:36px 40px;max-width:420px;width:90%;
          box-shadow:0 8px 32px rgba(0,0,0,.25);text-align:center;">
          <div style="font-size:48px;line-height:1;margin-bottom:16px;">⚠️</div>
          <p style="font-size:16px;font-weight:700;color:#cc1818;margin:0 0 8px;">保存できませんでした</p>
          <p style="font-size:14px;color:#3c434a;margin:0 0 24px;">{$msg}</p>
          <button onclick="document.getElementById('taxonomy-error-overlay').remove()"
            style="
              background:#cc1818;color:#fff;border:none;border-radius:4px;
              padding:10px 32px;font-size:14px;font-weight:700;cursor:pointer;">
            OK
          </button>
        </div>
      </div>
    HTML;
  }

  /**
   * 表示するエラーメッセージを取得する
   *
   * - 現在の post_id に対してタクソノミーの未選択状態を再検証する
   * - 最初に未選択が見つかったタクソノミーのメッセージを返す
   * - 該当なければ空文字を返す
   */
  private function errorMessage(string $post_type): string
  {
    $post_id = (int) ($_GET['post'] ?? 0);

    foreach ($this->config[$post_type] ?? [] as $taxonomy => $message) {
      if ($post_id && empty(wp_get_post_terms($post_id, $taxonomy))) {
        return $message;
      }
    }

    return '';
  }
}
