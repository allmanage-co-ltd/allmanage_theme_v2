<?php

/**
 * app/Presenters/Metadata.phpで参照し、
 * app/Hooks/AddHeadMetadata.phpでフック登録
 */
return [
  // 基本情報（会社名はサイト全体、他情報は主にプラポリで使用します）
  'name'               => 'Allmanage',
  'zip'                => '〒550-0014',
  'address'            => '大阪市西区北堀江2-2-7 北堀江GATEビル5F',
  'tel'                => '0120-82-4733',
  'fax'                => '0000-000-000',
  'business_hours'     => '平日10:00～18:00（土日祝日を除く）',

  // コピーライト（フッターで使用します）
  'copy'               => 'Copyright © ALLMANAGE Co., Ltd. All Rights Reserved',

  /**
   * All In One SEOを使用するかどうか
   *
   * true   → All In One SEOを使用する場合（デフォルトメタデータを出力しない）
   * false  → テーマデフォルトのメタデータを出力する
   */
  'use_all_in_one_seo' => false,

  // use_all_in_one_seo: false の際に使用するメタデータ
  'title'              => '',
  'description'        => '',
  'keywords'           => '',
  'ogp'                => img_uri() . '/common/ogp.jpg',

  // ロゴ
  'logo'               => img_uri() . '/common/logo.svg',
  'logo_white'         => img_uri() . '/common/logo_white.svg',
  'logo_ft'            => img_uri() . '/common/logo_ft.svg',

  // ファビコン
  'favicon'            => img_uri() . '/common/favicon.png',

  /**
   * GA4タグ
   *
   * 計測キーのみでOK
   */
  'gtags'              => [
    'allmanage' => [
      // 'G-XXXXXXXX',
    ],
    'forval'    => [
      // 'G-XXXXXXXX'
    ],
  ],

  /**
   * GTM
   *
   * 計測IDのみでOK
   */
  'gtm'                => [
    'allmanage' => [
      // 'GTM-XXXXXXXX',
    ],
    'forval'    => [
      // 'GTM-XXXXXXXX',
    ],
  ],

  /**
   * Microsoft Clarity
   *
   * 計測キーのみでOK
   */
  'clarity'            => [
    'allmanage' => [
      // 'XXXXXXXXXX',
    ],
    'forval'    => [
      // 'XXXXXXXXXX',
    ],
  ],
];
