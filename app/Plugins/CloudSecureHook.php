<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * CloudSecure WP Security フッククラス
 * ---------------------------------------------
 * - プラグイン有効化時にデフォルト設定を自動注入する
 * - CloudSecure が未インストールの場合は何もしない
 */
class CloudSecureHook implements BootableWpHookInterface
{
    public function boot(): void
    {
        if (!CloudSecure::isActive()) {
            return;
        }

        // CloudSecure プラグイン有効化のタイミングでデフォルト設定を注入する。
        // テーマ側の注入済みフラグ（theme_defaults_applied）が立っていれば再注入しない。
        add_action('admin_init', $this->applyDefaults(...));
    }

    /**
     * CloudSecure のデフォルト設定を適用する。
     * テーマ側で注入済みフラグが立っていれば再注入しない。
     * フラグをリセットすれば再注入できる。
     */
    private function applyDefaults(): void
    {
        $config = CloudSecure::getConfig();

        if (!empty($config['theme_defaults_applied'])) {
            return;
        }

        CloudSecure::updateConfig(array_merge(
            CloudSecure::defaultConfig(),
            ['theme_defaults_applied' => '1'],
        ));
    }
}
