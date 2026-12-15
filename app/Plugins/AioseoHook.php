<?php

namespace App\Plugins;

use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * AIOSEO 連携フッククラス
 * ---------------------------------------------
 * - AIOSEO プラグインが有効な場合のみフックを登録する
 * - 404 ページで AIOSEO が <title></title> を空で出力する問題を解消する
 *   1. aioseo_disable_title_rewrites で AIOSEO の title 出力を無効化する
 *   2. wp_head 優先度 1 で <title> を直接出力する
 */
class AioseoHook implements BootableWpHookInterface
{
  public function boot(): void
  {
    if (!\class_exists('AIOSEO\Plugin\AIOSEO')) {
      return;
    }

    add_filter('aioseo_disable_title_rewrites', $this->disableTitleRewritesOn404(...));
    add_action('wp_head', $this->outputTitleOn404(...), 1);
  }

  /**
   * 404 ページのみ AIOSEO の title 出力を無効化する
   */
  public function disableTitleRewritesOn404(bool $disabled): bool
  {
    return is_404() ? true : $disabled;
  }

  /**
   * 404 ページのみ <title> タグを直接出力する
   */
  public function outputTitleOn404(): void
  {
    if (!is_404()) {
      return;
    }

    $site_name = esc_html(get_bloginfo('name'));
    echo "<title>ページが見つかりません｜{$site_name}</title>\n";
  }
}
