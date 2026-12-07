<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * 重複投稿削除機能。
 * - 管理画面の投稿一覧（edit.php）に「重複削除」リンクを追加する
 * - post_title + post_content が完全一致する投稿を重複とみなす
 * - ID が小さい方（先着）を残し、それ以降を削除する
 * - プレビュー確認 → 実行の 2 ステップ構成
 * ---------------------------------------------
 * 対象: manage_options 権限ユーザーのみ
 */
class PurgeDuplicatePostsHook implements BootableWpHookInterface
{
    private const NONCE_ACTION = 'purge_duplicate_posts';
    private const AJAX_PREVIEW = 'purge_duplicate_preview';
    private const AJAX_EXECUTE = 'purge_duplicate_execute';

    public function boot(): void
    {
        add_action('load-edit.php', function (): void {
            $screen    = get_current_screen();
            $post_type = $screen ? $screen->post_type : 'post';
            add_filter("views_edit-{$post_type}", $this->addDedupLink(...));
        });

        add_action('load-edit.php', $this->handleDedupPage(...), 1);
        add_action('wp_ajax_' . self::AJAX_PREVIEW, $this->handlePreview(...));
        add_action('wp_ajax_' . self::AJAX_EXECUTE, $this->handleExecute(...));
    }

    /**
     * 投稿一覧の絞り込みリンク行に「重複削除」リンクを追加する。
     *
     * @param array<string, string> $views
     * @return array<string, string>
     */
    public function addDedupLink(array $views): array
    {
        if (!current_user_can('manage_options')) {
            return $views;
        }

        $screen    = get_current_screen();
        $post_type = $screen ? $screen->post_type : 'post';
        $base      = $post_type === 'post' ? 'edit.php' : "edit.php?post_type={$post_type}";
        $url       = esc_url(add_query_arg('do_dedup', '1', admin_url($base)));

        $views['dedup'] = sprintf(
            '<a href="%s" style="color:#b45309;font-weight:600;">重複削除</a>',
            $url,
        );

        return $views;
    }

    /**
     * load-edit.php で edit.php?do_dedup=1 を処理する。
     */
    private function handleDedupPage(): void
    {
        if (empty($_GET['do_dedup'])) {
            return;
        }

        $post_type = sanitize_key($_GET['post_type'] ?? 'post');
        if ($post_type === '') {
            $post_type = 'post';
        }

        if (!current_user_can('manage_options')) {
            wp_die('権限がありません');
        }

        if (!post_type_exists($post_type)) {
            wp_die('不明な投稿タイプです');
        }

        $this->renderDedupPage($post_type);
        exit;
    }

    /**
     * 重複削除画面を出力する。
     */
    private function renderDedupPage(string $post_type): void
    {
        $post_type_obj = get_post_type_object($post_type);
        $label         = $post_type_obj ? $post_type_obj->labels->name : $post_type;
        $nonce         = wp_create_nonce(self::NONCE_ACTION . '_' . $post_type);
        $ajax_url      = admin_url('admin-ajax.php');
        $back_url      = admin_url($post_type === 'post' ? 'edit.php' : "edit.php?post_type={$post_type}");
        $ajax_preview  = self::AJAX_PREVIEW;
        $ajax_execute  = self::AJAX_EXECUTE;

        require_once ABSPATH . 'wp-admin/admin-header.php';
        require get_template_directory() . '/views/app/admin/dedup-posts.php';
        require_once ABSPATH . 'wp-admin/admin-footer.php';
    }

    /**
     * Ajax: 重複プレビューを返す。
     */
    private function handlePreview(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => '権限がありません'], 403);
        }

        $post_type = sanitize_key($_POST['post_type'] ?? '');
        if (!post_type_exists($post_type)) {
            wp_send_json_error(['message' => '不明な投稿タイプです'], 400);
        }

        check_ajax_referer(self::NONCE_ACTION . '_' . $post_type);

        $groups = $this->findDuplicates($post_type);
        $delete_count = array_sum(array_map(fn($g) => count($g['delete']), $groups));

        wp_send_json_success([
            'groups'       => $groups,
            'delete_count' => $delete_count,
        ]);
    }

    /**
     * Ajax: 重複削除を実行する。
     */
    private function handleExecute(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => '権限がありません'], 403);
        }

        $post_type = sanitize_key($_POST['post_type'] ?? '');
        if (!post_type_exists($post_type)) {
            wp_send_json_error(['message' => '不明な投稿タイプです'], 400);
        }

        check_ajax_referer(self::NONCE_ACTION . '_' . $post_type);

        $groups  = $this->findDuplicates($post_type);
        $deleted = 0;
        $failed  = [];

        foreach ($groups as $g) {
            foreach ($g['delete'] as $id) {
                // force_delete=true でゴミ箱を経由せず完全削除する
                if (wp_delete_post($id, true)) {
                    $deleted++;
                } else {
                    $failed[] = $id;
                }
            }
        }

        wp_send_json_success([
            'deleted' => $deleted,
            'failed'  => $failed,
        ]);
    }

    /**
     * post_title + post_date が一致する重複グループを返す。
     * ID 昇順で先頭（最小 ID）を残し、残りを削除対象とする。
     *
     * @return list<array{keep: int, delete: list<int>, title: string}>
     */
    private function findDuplicates(string $post_type): array
    {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_title, DATE_FORMAT(post_date, '%%Y-%%m-%%d %%H:%%i') AS post_minute,
                        GROUP_CONCAT(ID ORDER BY ID ASC) AS ids, COUNT(*) AS cnt
                 FROM {$wpdb->posts}
                 WHERE post_type = %s
                   AND post_status NOT IN ('auto-draft', 'trash')
                 GROUP BY post_title, DATE_FORMAT(post_date, '%%Y-%%m-%%d %%H:%%i')
                 HAVING cnt > 1",
                $post_type
            )
        );

        $groups = [];
        foreach ($rows as $row) {
            $ids      = array_map('intval', explode(',', (string) $row->ids));
            $groups[] = [
                'keep'   => $ids[0],
                'delete' => array_slice($ids, 1),
                'title'  => $row->post_title,
            ];
        }

        return $groups;
    }
}
