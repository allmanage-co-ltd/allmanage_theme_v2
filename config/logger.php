<?php

/**
 * 以下で参照
 * - app/Services/Logger/Logger.php
 * - app/Hooks/AccessLog.php
 *
 * contentのEnum定義は以下で設定値に基づく値を解決している
 *  - app/Services/Logger/LogFieldResolver.php
 */
return [
  /**
   * ローカル・テストサイトでのログ記録を全チャンネルでスキップするか
   * true: 本番のみ記録 / false: ローカルでも記録
   * 判定は Runtime::isLocal()（config/app.php の runtime.local）に基づく
   */
  'skip_local' => false,

  /**
   * アプリケーションログ設定
   */
  'app'    => [
    'use'            => true,
    'dir'            => '/storage/logs/app/',
    'retention_days' => 30,
  ],

  /**
   * アクセスログ設定
   */
  'access' => [
    'use'            => true,
    'dir'            => '/storage/logs/access/',
    'retention_days' => 30,
    'channel' => 'access',
    /**
     * アクセスログを記録するフックタイミング
     */
    'hooks'   => [
      'template_redirect', // テンプレートページアクセス時
      'admin_init', // 管理画面アクセス時
    ],
    /**
     * ログを記録するコンテンツ
     */
    'content' => [
      \App\Enums\LogFieldEnum::RequestId,
      \App\Enums\LogFieldEnum::Ip,
      \App\Enums\LogFieldEnum::Xff,
      \App\Enums\LogFieldEnum::Method,
      \App\Enums\LogFieldEnum::Uri,
      \App\Enums\LogFieldEnum::Query,
      \App\Enums\LogFieldEnum::Referer,
      \App\Enums\LogFieldEnum::Ua,
      \App\Enums\LogFieldEnum::UserId,
      \App\Enums\LogFieldEnum::PostId,
      \App\Enums\LogFieldEnum::PostType,
      \App\Enums\LogFieldEnum::Status,
      \App\Enums\LogFieldEnum::Is404,
    ],
  ],

  /**
   * アクティビティログ設定（投稿編集・メディア・ファイル編集・ログイン）
   */
  'activity' => [
    'use'            => true,
    'dir'            => '/storage/logs/activity/',
    'retention_days' => 60,
  ],

  /**
   * エラーログ設定
   */
  'error'  => [
    'use'            => true,
    'dir'            => '/storage/logs/error/',
    'retention_days' => 90,
    'content'        => [
      \App\Enums\LogFieldEnum::RequestId,
      \App\Enums\LogFieldEnum::Ip,
      \App\Enums\LogFieldEnum::Ua,
      \App\Enums\LogFieldEnum::Xff,
      \App\Enums\LogFieldEnum::Status,
      \App\Enums\LogFieldEnum::Method,
      \App\Enums\LogFieldEnum::Uri,
      \App\Enums\LogFieldEnum::Query,
      \App\Enums\LogFieldEnum::Referer,
    ],
  ],
];
