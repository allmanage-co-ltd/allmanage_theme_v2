<?php

/**
 * app/Hooks/EditClientMenu.phpで参照
 */
return [
  /**
   * お客様用管理画面の設定
   */
  'client_menu' => [

    /**
     * 表示したいメニューを記載
     */
    'visible'        => [
      // WordPress標準メニュー
      'default' => [
        // 'index.php',    // ダッシュボード
        // 'edit.php',     // 投稿
        // 'edit.php?post_type=page', // 固定ページ
        'upload.php',   // メディア
        // 'themes.php',              // 外観
        // 'plugins.php',             // プラグイン
        // 'users.php',               // ユーザー
        // 'profile.php',             // プロフィール
        // 'tools.php',               // ツール
        // 'options-general.php',     // 設定
      ],

      // edit.php?post_type={post_type}
      'post_type' => array_keys(config('cms.post_types') ?? []),

      // admin.php?page={option}
      'option'    => [
        'usc-e-shop/usc-e-shop.php', // ウェルカート
        'usces_orderlist',           // ウェルカート
        // 'csv-in-exporter',           // CSVダウンロード
        'inquiry-history',           // お問い合わせ履歴（mw form）
        'wp-manual',
      ],
    ],

    /**
     * その他の表示オプション、非表示はfalse
     */
    'default_option' => [
      'health'      => false, // サイトヘルスステータス
      'activity'    => false, // アクティビティ
      'quick_press' => false, // クイックドラフト
      'primary'     => false, // WordPressイベントとニュース
      'panel'       => false, // ようこそパネル
      'right_now'   => false, // 概要
      'new-content' => false, // WordPressロゴ/コメント/新規追加
      'notices'     => false, // 更新通知
      'aioseo'      => false, // AIOSEOの概要
    ],
  ],
];
