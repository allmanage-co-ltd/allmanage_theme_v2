<?php

declare(strict_types=1);

namespace App\Plugins;

/**---------------------------------------------
 * CloudSecure WP Security 連携クラス
 * ---------------------------------------------
 * - プラグインの存在確認・設定値の取得・更新を提供する
 * - デフォルト設定値はこのクラスで一元管理する
 */
class CloudSecure
{
    private const OPTION_KEY = 'cloudsecurewp_config';

    /**
     * CloudSecure がインストール済みかつ有効か確認する
     */
    public static function isActive(): bool
    {
        return class_exists('CloudSecureWP_Config');
    }

    /**
     * 現在の設定値を取得する
     *
     * @return array<string, mixed>
     */
    public static function getConfig(): array
    {
        $config = get_option(self::OPTION_KEY, []);
        return is_array($config) ? $config : [];
    }

    /**
     * 設定値を部分的に上書きする（指定キーのみ更新）
     *
     * @param array<string, mixed> $values
     */
    public static function updateConfig(array $values): void
    {
        $config = self::getConfig();
        update_option(self::OPTION_KEY, array_merge($config, $values));
    }

    /**
     * テーマで管理するデフォルト設定。
     * CloudSecure インストール直後に適用する値をここで定義する。
     *
     * ブール値は 't'（有効）/ 'f'（無効）の文字列形式。
     * CAPTCHA 各フォームは 2=有効 / 1=無効 の整数形式。
     *
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            // ログイン失敗ロック：有効・5秒間で5回失敗で60秒ロック
            'disable_login'          => 't',
            'disable_login_interval' => '5',
            'disable_login_limit'    => '5',
            'disable_login_duration' => '60',

            // 画像CAPTCHA：ログイン・コメント・パスワードリセット・ユーザー登録で有効
            'captcha'                => 't',
            'captcha_login'          => 2,
            'captcha_comment'        => 2,
            'captcha_lost_password'  => 2,
            'captcha_register'       => 2,

            // ログインエラーメッセージを統一する
            'unify_messages'         => 't',

            // ピンバック無効（type=1: ピンバックのみ無効、XML-RPC は SetupSecurity で制御）
            'disable_xmlrpc'         => 't',
            'disable_xmlrpc_type'    => '1',

            // author クエリのブロック
            'disable_author_query'   => 't',

            // ログイン通知はメール設定が不定のため無効
            'login_notification'     => 'f',

            // アップデート通知は管理画面で確認するため無効
            'update_notice'          => 'f',

            // システムファイルへの直接アクセスをブロック（.env 等）
            'disable_access_system_file' => 't',
        ];
    }
}
