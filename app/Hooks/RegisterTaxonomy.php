<?php

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Config;

/**---------------------------------------------
 * カスタムタクソノミー登録クラス
 * ---------------------------------------------
 * - タクソノミー定義はコードに直書きしない
 * - 設定値（Config）からまとめて登録する
 * - register_taxonomy を散らさない
 * - 投稿タイプとの紐付けを設定ファイル側に寄せる
 * - functions.php に一切書かない
 * - タクソノミー追加・削除を設定変更だけで完結させる
 */
class RegisterTaxonomy implements BootableWpHookInterface
{
  public function boot(): void
  {
    add_action('init', $this->register(...));
  }

  /**
   * カスタムタクソノミー登録処理
   *
   * - Config::get('cms.taxonomies') に定義された設定を元に
   *   register_taxonomy をループで実行する
   * - 登録後に default_terms が定義されていればデフォルトタームを挿入する
   *
   * 想定される設定例：
   * [
   *   'news_cat' => [
   *     'post_type'     => ['news'],
   *     'hierarchical'  => true,
   *     'default_terms' => [
   *       ['name' => 'お知らせ', 'slug' => 'info'],
   *     ],
   *     ...
   *   ],
   * ]
   *
   * - post_type / default_terms は register_taxonomy の引数から除外する
   */
  public function register(): void
  {
    foreach (Config::get('cms.taxonomies') ?? [] as $name => $args) {
      $post_type     = $args['post_type'];
      $default_terms = $args['default_terms'] ?? [];
      unset($args['post_type'], $args['default_terms']);

      register_taxonomy($name, $post_type, $args);

      // 未登録のタームのみ挿入する（冪等）
      foreach ($default_terms as $term) {
        if (!term_exists($term['slug'], $name)) {
          wp_insert_term($term['name'], $name, ['slug' => $term['slug']]);
        }
      }
    }
  }
}
