<?php

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;
use App\Services\Config;

/**---------------------------------------------
 * カスタム投稿タイプ登録クラス
 * ---------------------------------------------
 * - カスタム投稿タイプの定義はコードに直書きしない
 * - 設定値（Config）からまとめて登録する
 * - register_post_type を散らさない
 * - functions.php に書かない
 * - 投稿タイプ追加・削除は設定変更のみで完結させる
 */
class RegisterPostType implements BootableWpHookInterface
{
  public function boot(): void
  {
    add_action('init', $this->register(...));
    add_filter('map_meta_cap', $this->allowAuthorToEditConfiguredPost(...), 10, 4);
  }

  /**
   * 設定済みの投稿タイプに限り、投稿者の編集に必要な所有者条件を緩和する。
   */
  public function allowAuthorToEditConfiguredPost(array $caps, string $cap, int $userId, array $args): array
  {
    if ($cap !== 'edit_post' || empty($args[0])) {
      return $caps;
    }

    $post = get_post($args[0]);
    if ($post && $post->post_type === 'revision') {
      $post = $post->post_parent ? get_post($post->post_parent) : null;
    }

    $postTypes = Config::get('cms.post_types') ?? [];
    if (!$post || !array_key_exists($post->post_type, $postTypes) || (int) $post->post_author === $userId) {
      return $caps;
    }

    $postType = get_post_type_object($post->post_type);
    if (!$postType || !in_array($postType->cap->edit_others_posts, $caps, true)) {
      return $caps;
    }

    $user = get_userdata($userId);
    if (!$user || !in_array('author', $user->roles, true)) {
      return $caps;
    }

    // 公開状態など、WordPress が追加した他の権限要件は維持する。
    return array_map(
      static fn (string $required): string => $required === $postType->cap->edit_others_posts
        ? $postType->cap->edit_posts
        : $required,
      $caps
    );
  }

  /**
   * カスタム投稿タイプ登録処理
   *
   * - Config::get('cms.post_types') に定義された内容を元に
   *   register_post_type をループで実行する
   *
   * 想定される設定例：
   * [
   *   'news' => [...],
   *   'case' => [...],
   * ]
   *
   * - 管理画面構成を設定ファイル主導で管理するための仕組み
   */
  public function register(): void
  {
    foreach (Config::get('cms.post_types') ?? [] as $name => $args) {
      register_post_type($name, $args);
    }
  }
}
