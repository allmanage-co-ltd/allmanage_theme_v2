<?php

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * 管理者向け管理画面表示制御クラス
 * ---------------------------------------------
 * - administrator ロールのみを対象に処理を行う
 * - 管理バーの表示を制御する
 * - 表示制御ロジックを functions.php に書かない
 */
class EditAdministratorMenu implements BootableWpHookInterface
{
  public function boot(): void
  {
    if (!$this->role()) {
      return;
    }

    $this->hiddenAdminBar();
    add_action('admin_menu', $this->removePostMenu(...), 9999);
    add_action('admin_init', $this->blockPostPages(...));
  }

  /**
   * 対象ユーザー判定
   */
  public function role(): bool
  {
    return current_user_can('administrator');
  }

  /**
   * 管理バー非表示処理
   */
  public function hiddenAdminBar(): void
  {
    show_admin_bar(false);
  }

  /**
   * 投稿メニューを管理画面から完全に除去する
   */
  public function removePostMenu(): void
  {
    remove_menu_page('edit.php');
  }

  /**
   * 投稿関連ページへの直接アクセスをブロックしてダッシュボードにリダイレクトする
   *
   * メニューを消しても URL 直打ちで開けてしまうため、admin_init で遮断する
   */
  public function blockPostPages(): void
  {
    $screen = $_GET['post_type'] ?? null;
    $page   = $GLOBALS['pagenow'] ?? '';

    // $screen === null だとカスタム投稿の編集URL（post.php?post=9&action=edit）も巻き込むため
    // post_type が明示的に 'post' の場合のみブロックする
    $is_post_page = in_array($page, ['edit.php', 'post-new.php', 'post.php'], true)
      && $screen === 'post';

    if ($is_post_page) {
      wp_redirect(admin_url());
      exit;
    }
  }
}
