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
  'skip_local'          => false,

  /**
   * アプリケーションログ設定
   */
  'app'                 => [
    'use'            => true,
    'dir'            => '/storage/logs/app/',
    'retention_days' => 30,
  ],

  /**
   * アクセスログ設定
   */
  'access'              => [
    'use'            => true,
    'dir'            => '/storage/logs/access/',
    'retention_days' => 30,
    'channel'        => 'access',
    /**
     * アクセスログを記録するフックタイミング
     */
    'hooks'          => [
      'template_redirect', // テンプレートページアクセス時
      'admin_init', // 管理画面アクセス時
    ],
    /**
     * ログを記録するコンテンツ
     */
    'content'        => [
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
  'activity'            => [
    'use'            => true,
    'dir'            => '/storage/logs/activity/',
    'retention_days' => 60,
  ],

  /**
   * 不審アクセス検出パターン
   * - app/Services/Logger/AccessLogReader.php の detectSuspicious() で参照
   * - field: uri / path / query / ua のいずれかを検査対象に指定する
   * - level: high / medium で危険度を指定する（high が優先される）
   * - description: 管理画面に表示する検知内容の説明
   */
  'suspicious_patterns' => [

    // ==================================================
    // WordPress関連
    // ==================================================

    // アップロードディレクトリ内の実行可能ファイル
    ['pattern' => '#/wp-content/uploads/[^?]*\\.(?:php[0-9]*|phtml|pht|phar|phps|phtm)(?:[/.;]|$)#i', 'label' => 'uploads へのPHP実行試行', 'level' => 'high', 'field' => 'path', 'description' => '画像などの置き場にある、サーバーで実行可能なファイルへの要求。'],

    // アップグレードディレクトリ内の実行可能ファイル
    ['pattern' => '#/wp-content/upgrade/[^?]*\\.(?:php[0-9]*|phtml|pht|phar)(?:[/.;]|$)#i', 'label' => 'upgrade へのPHP実行試行', 'level' => 'high', 'field' => 'path', 'description' => 'WordPressの更新作業用フォルダーに残った実行可能ファイルへの要求。'],

    // キャッシュディレクトリ内の実行可能ファイル
    ['pattern' => '#/wp-content/cache/[^?]*\\.(?:php[0-9]*|phtml|pht|phar)(?:[/.;]|$)#i', 'label' => 'cache へのPHP実行試行', 'level' => 'medium', 'field' => 'path', 'description' => 'キャッシュ用フォルダーにあるPHPなど、サーバーで実行可能なファイルへの要求。'],

    // WordPress設定ファイル
    ['pattern' => '#/wp-config\\.php(?:[.~][^/]*)?(?:/|$)#i', 'label' => 'WP設定ファイルアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'データベース接続情報などを含み得るWordPressの設定ファイルへの要求。'],

    // WordPressデバッグログ
    ['pattern' => '#/wp-content/debug\\.log(?:[./]|$)#i', 'label' => 'WPデバッグログアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => '内部パスやエラーの詳細を含み得るWordPressのデバッグログへの要求。'],

    // WordPressインストーラー
    ['pattern' => '#/wp-admin/(?:install|setup-config)\\.php(?:/|$)#i', 'label' => 'WPインストーラー探索', 'level' => 'medium', 'field' => 'path', 'description' => 'WordPressのインストールや初期設定を行う画面へのアクセス。'],

    // WordPressバックアップディレクトリ
    ['pattern' => '#/wp-content/(?:ai1wm-backups|updraft|backup-db|backups|wpvividbackups|backwpup[^/]*)(?:/|$)#i', 'label' => 'WPバックアップディレクトリ探索', 'level' => 'medium', 'field' => 'path', 'description' => 'バックアッププラグインなどが保存したサイトの複製を探すアクセス。'],

    // WordPress REST APIユーザー列挙
    ['pattern' => '#/wp-json/wp/v2/users(?:/|$)#i', 'label' => 'WP REST APIユーザー列挙', 'level' => 'medium', 'field' => 'path', 'description' => 'WordPress REST APIを通じて、ユーザー情報の一覧を取得しようとする要求。'],

    // REST APIクエリによるユーザー列挙
    ['pattern' => '#(?:^|&)rest_route=/wp/v2/users(?:/|&|$)#i', 'label' => 'WP REST APIユーザー列挙', 'level' => 'medium', 'field' => 'query', 'description' => 'WordPress REST APIを通じて、ユーザー情報の一覧を取得しようとする要求。'],

    // 投稿者IDによるユーザー列挙
    ['pattern' => '#(?:^|&)author=[0-9]+(?:&|$)#i', 'label' => 'WP投稿者ID探索', 'level' => 'medium', 'field' => 'query', 'description' => '投稿者の番号を指定して、投稿者の公開ページやユーザー情報を確認するアクセス。'],

    // XML-RPC
    ['pattern' => '#/xmlrpc\\.php(?:/|$)#i', 'label' => 'WP XML-RPCアクセス', 'level' => 'medium', 'field' => 'path', 'description' => '外部クライアント向けのWordPress XML-RPC窓口への要求。正規の連携でも使われる。'],


    // ==================================================
    // 機密ファイル・設定ファイル
    // ==================================================

    // 環境設定ファイル
    ['pattern' => '#/\\.env(?:[._~-][^/]*)?(?:/|$)#i', 'label' => '環境設定ファイルアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'アプリの設定や、APIキーなどの接続情報を含み得る環境設定ファイルへの要求。'],

    // バージョン管理ディレクトリ
    ['pattern' => '#/\\.(?:git|svn|hg|bzr)(?:/|$)#i', 'label' => 'バージョン管理情報アクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'ソースコードの履歴や管理情報を保持するバージョン管理用フォルダーへの要求。'],

    // Git認証情報・設定情報
    ['pattern' => '#/\\.(?:git-credentials|gitconfig|gitmodules)(?:/|$)#i', 'label' => 'Git設定情報アクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'Gitの接続設定や保存された認証情報を含み得るファイルへの要求。'],

    // Webサーバー設定ファイル
    ['pattern' => '#/\\.(?:htaccess|htpasswd|user\\.ini)(?:[.~][^/]*)?(?:/|$)#i', 'label' => 'サーバー設定ファイルアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'アクセス制御や認証などを定義する、サーバー設定ファイルへの要求。'],

    // PHP・Webサーバー設定ファイル
    ['pattern' => '#/(?:php\\.ini|php-fpm\\.conf|httpd\\.conf|apache2\\.conf|nginx\\.conf|web\\.config)(?:/|$)#i', 'label' => '実行環境設定ファイル探索', 'level' => 'high', 'field' => 'path', 'description' => 'PHPやWebサーバーの動作条件を定義するファイルへの要求。'],

    // アプリケーション設定ファイルのバックアップ
    ['pattern' => '#/(?:config|configuration|settings|database|wp-config)\\.(?:php|ini|json|ya?ml|xml|conf)(?:\\.(?:bak|old|orig|save|backup|swp|tmp|dist)|~)(?:/|$)#i', 'label' => '設定バックアップファイル探索', 'level' => 'high', 'field' => 'path', 'description' => '稼働中の設定ファイルを複製した、旧版や退避ファイルへの要求。'],

    // PHPソースファイルのバックアップ
    ['pattern' => '#/[^/]+\\.php[0-9]*(?:\\.(?:bak|old|orig|save|backup|swp|tmp|txt)|~)(?:/|$)#i', 'label' => 'PHPソースバックアップ探索', 'level' => 'high', 'field' => 'path', 'description' => 'PHPの元のコードがそのまま読める状態で残った、退避ファイルへの要求。'],

    // アプリケーションバックアップ
    ['pattern' => '#/(?:backup|backups|dump|database|db|site|website|www|htdocs|public_html)(?:[-_.][^/]*)?\\.(?:zip|tar|tar\\.gz|tgz|gz|7z|rar)(?:/|$)#i', 'label' => 'アプリケーションバックアップ探索', 'level' => 'high', 'field' => 'path', 'description' => 'サイトのファイルをまとめた、バックアップ用の圧縮ファイルを探すアクセス。'],

    // データベースダンプ
    ['pattern' => '#/[^/]+\\.(?:sql|sqlite|sqlite3|mdb|dump)(?:\\.(?:gz|zip|bz2|xz|7z|bak))?(?:/|$)#i', 'label' => 'データベースファイル探索', 'level' => 'high', 'field' => 'path', 'description' => 'データベースの内容を書き出したダンプや、データを格納するファイルへの要求。'],

    // サーバーエラーログ
    ['pattern' => '#/(?:error_log|error\\.log|php_error\\.log|php_errors\\.log|php-fpm\\.log)(?:[./]|$)#i', 'label' => 'エラーログアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => '障害時の処理や内部パスが記録される、サーバーエラーログへの要求。'],

    // サーバーアクセスログ
    ['pattern' => '#/(?:access_log|access\\.log|access-log)(?:[./]|$)#i', 'label' => 'アクセスログ探索', 'level' => 'high', 'field' => 'path', 'description' => 'URLや接続元などのアクセス履歴が記録されるファイルへの要求。'],

    // アプリケーションログ
    ['pattern' => '#/(?:storage/logs|var/log|app/logs|application/logs)/[^?]*\\.log(?:[./]|$)#i', 'label' => 'アプリケーションログ探索', 'level' => 'high', 'field' => 'path', 'description' => 'アプリケーションの内部処理や例外が記録されるファイルへの要求。'],

    // SSH関連情報
    ['pattern' => '#/\\.ssh(?:/|$)|/(?:id_rsa|id_dsa|id_ecdsa|id_ed25519|authorized_keys|known_hosts)(?:/|$)#i', 'label' => 'SSH認証情報アクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'サーバーへSSH接続するための鍵や設定を保管するファイルへの要求。'],

    // クラウド認証情報
    ['pattern' => '#/(?:\\.aws/(?:credentials|config)|\\.docker/config\\.json|\\.kube/config|\\.azure)(?:/|$)#i', 'label' => 'クラウド認証情報アクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'クラウドサービスに接続するための認証情報を保管するファイルへの要求。'],

    // Composer認証情報
    ['pattern' => '#/(?:\\.composer/|composer/)?auth\\.json(?:/|$)#i', 'label' => 'Composer認証情報アクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'PHPの依存パッケージを取得する認証情報を保管するファイルへの要求。'],

    // パッケージ管理認証情報
    ['pattern' => '#/\\.(?:npmrc|pypirc|netrc|yarnrc)(?:/|$)#i', 'label' => 'パッケージ管理認証情報探索', 'level' => 'high', 'field' => 'path', 'description' => 'パッケージ配信元への接続情報や認証設定を保管するファイルへの要求。'],

    // 秘密鍵ファイル
    ['pattern' => '#/[^/]+\\.(?:pem|key|p12|pfx|ppk|jks)(?:/|$)#i', 'label' => '秘密鍵ファイル探索', 'level' => 'high', 'field' => 'path', 'description' => '通信や認証に使う秘密鍵などのファイルを探すアクセス。'],

    // シェル履歴
    ['pattern' => '#/\\.(?:bash_history|zsh_history|sh_history|mysql_history|python_history)(?:/|$)#i', 'label' => 'コマンド履歴探索', 'level' => 'high', 'field' => 'path', 'description' => '管理作業で実行されたコマンドの履歴を保管するファイルへの要求。'],

    // シェル設定ファイル
    ['pattern' => '#/\\.(?:bashrc|bash_profile|zshrc|profile)(?:/|$)#i', 'label' => 'シェル設定ファイル探索', 'level' => 'medium', 'field' => 'path', 'description' => '環境変数や起動時のコマンドを定義するシェル設定ファイルへの要求。'],

    // ディレクトリ管理情報
    ['pattern' => '#/(?:\\.DS_Store|Thumbs\\.db|desktop\\.ini)(?:/|$)#i', 'label' => 'ディレクトリ管理情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'OSがフォルダー内の表示情報などを管理する補助ファイルへの要求。'],

    // パッケージ構成情報
    ['pattern' => '#/(?:composer\\.(?:json|lock)|package(?:-lock)?\\.json|yarn\\.lock|pnpm-lock\\.yaml|Gemfile(?:\\.lock)?|requirements\\.txt|Pipfile(?:\\.lock)?|go\\.(?:mod|sum)|Cargo\\.(?:toml|lock))(?:/|$)#i', 'label' => 'パッケージ構成情報探索', 'level' => 'medium', 'field' => 'path', 'description' => '依存パッケージの名前やバージョンを確認できる構成ファイルへの要求。'],

    // コンテナ構成情報
    ['pattern' => '#/(?:Dockerfile|docker-compose\\.ya?ml|compose\\.ya?ml|\\.dockerignore)(?:/|$)#i', 'label' => 'コンテナ構成情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'アプリをコンテナで動かすためのサービス構成やビルド設定への要求。'],

    // CI/CD構成情報
    ['pattern' => '#/(?:\\.github/workflows|\\.gitlab-ci\\.yml|Jenkinsfile|\\.circleci)(?:/|$)#i', 'label' => 'CI/CD構成情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'テストやデプロイを自動化するパイプライン設定への要求。'],

    // IDE設定情報
    ['pattern' => '#/\\.(?:idea|vscode|settings)(?:/|$)#i', 'label' => '開発環境設定情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'エディターやIDEが保持するプロジェクトの開発設定への要求。'],

    // Webアプリケーション管理情報
    ['pattern' => '#/(?:WEB-INF|META-INF)(?:/|$)#i', 'label' => 'Webアプリケーション内部情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'アプリサーバーが内部で使う設定やライブラリの配置先への要求。'],


    // ==================================================
    // ディレクトリトラバーサル・ファイルインクルージョン
    // ==================================================

    // ディレクトリトラバーサル
    ['pattern' => '#(?:\\.\\.|%2e%2e|\\.%2e|%2e\\.|%252e%252e)(?:/|\\\\|%2f|%5c|%252f|%255c)#i', 'label' => 'ディレクトリトラバーサル試行', 'level' => 'high', 'field' => 'uri', 'description' => 'URLに親フォルダーへ移動する指定を含み、公開範囲の外にあるファイルを参照しようとする要求。'],

    // OS機密ファイル
    ['pattern' => '#/(?:etc/(?:passwd|shadow|sudoers|hosts|group|hostname)|proc/(?:self|[0-9]+)/(?:environ|cmdline|maps|status)|windows/(?:win\\.ini|system\\.ini))(?:[/?&]|$)#i', 'label' => 'OS機密ファイルアクセス試行', 'level' => 'high', 'field' => 'uri', 'description' => 'OSのアカウントや設定など、通常はWeb公開されないファイルへの要求。'],

    // PHPストリームラッパー
    ['pattern' => '#(?:php|phar|expect|zip|glob|data)://#i', 'label' => 'PHPストリームラッパー悪用試行', 'level' => 'high', 'field' => 'uri', 'description' => 'PHPがファイルやデータを特殊な方法で読み込む指定を含む要求。'],

    // ローカルファイル参照
    ['pattern' => '#\\bfile://#i', 'label' => 'ローカルファイル参照試行', 'level' => 'high', 'field' => 'query', 'description' => '入力値にローカルファイルの参照先を含み、サーバー内のファイルを読ませようとする要求。'],

    // ファイル読み込みパラメータ
    ['pattern' => '#(?:^|&)(?:file|filename|filepath|include|require|template|document|path|page)=/(?:etc|proc|root|home|var|tmp)(?:/|&|$)#i', 'label' => 'ローカルファイルインクルージョン試行', 'level' => 'high', 'field' => 'query', 'description' => 'ページやファイルを選ぶ入力値に、サーバー内の別ファイルの指定を含む要求。'],

    // 外部ファイル読み込みパラメータ
    ['pattern' => '#(?:^|&)(?:include|require|template|filepath)=https?://#i', 'label' => 'リモートファイルインクルージョン試行', 'level' => 'medium', 'field' => 'query', 'description' => 'ページやファイルを選ぶ入力値に、外部から読み込むファイルの指定を含む要求。'],

    // NULLバイト
    ['pattern' => '#%00|%2500|\\x00#i', 'label' => 'NULLバイトインジェクション試行', 'level' => 'high', 'field' => 'uri', 'description' => '文字列の終端として扱われることがあるヌル文字を含む要求。'],


    // ==================================================
    // SQLインジェクション
    // ==================================================

    // UNION SELECT
    ['pattern' => '#\\bunion\\s+(?:all\\s+|distinct\\s+)?select\\b#i', 'label' => 'SQLインジェクション試行（UNION）', 'level' => 'high', 'field' => 'query', 'description' => 'SQLの結果を結合する構文を入力に含み、本来の応答に別のデータを混ぜようとする要求。'],

    // 時間ベースSQLインジェクション
    ['pattern' => '#\\b(?:sleep|benchmark|pg_sleep)\\s*\\(|\\bwaitfor\\s+delay\\b#i', 'label' => 'SQLインジェクション試行（時間ベース）', 'level' => 'high', 'field' => 'query', 'description' => 'データベースの処理を待たせる関数を入力に含み、応答時間からSQLが実行されたか調べようとする要求。'],

    // データベース構成情報
    ['pattern' => '#\\b(?:information_schema|pg_catalog|sysobjects|syscolumns|sqlite_master)\\b#i', 'label' => 'SQLデータベース構成情報探索', 'level' => 'high', 'field' => 'query', 'description' => 'データベースにあるテーブルや列の構成を調べるためのSQL表現を含む要求。'],

    // SQL条件式
    ['pattern' => '#\\b(?:or|and)\\s+[0-9]+\\s*=\\s*[0-9]+\\s*(?:--|/\\*|$)#i', 'label' => 'SQLインジェクション試行（条件式）', 'level' => 'high', 'field' => 'query', 'description' => 'SQLの条件を変更して、取り出されるデータや判定結果を操作しようとする要求。'],

    // 複数SQL文
    ['pattern' => '#;\\s*(?:drop\\s+(?:table|database)|truncate\\s+table|alter\\s+table|delete\\s+from|insert\\s+into)\\b#i', 'label' => 'SQLインジェクション試行（複数文）', 'level' => 'high', 'field' => 'query', 'description' => '入力に後続のSQL文を含み、1回の処理で別の命令も実行させようとする要求。'],

    // SQLファイル操作
    ['pattern' => '#\\bload_file\\s*\\(|\\binto\\s+(?:outfile|dumpfile)\\b#i', 'label' => 'SQLファイル操作試行', 'level' => 'high', 'field' => 'query', 'description' => 'データベースからサーバー上のファイルを読み書きするSQL表現を含む要求。'],

    // MySQL実行コメント
    ['pattern' => '#/\\*![0-9]*\\s*(?:select|union|insert|update|delete|drop)\\b#i', 'label' => 'SQL実行コメント検知', 'level' => 'high', 'field' => 'query', 'description' => 'コメントの形を取りながら、特定のデータベースでは処理対象になり得る記法を含む要求。'],


    // ==================================================
    // NoSQLインジェクション
    // ==================================================

    // NoSQL演算子
    ['pattern' => '#(?:^|[\\[&])\\$(?:ne|gt|gte|lt|lte|regex|where|exists|nin|in|eq)(?:\\]|=|&|$)#i', 'label' => 'NoSQLインジェクション試行', 'level' => 'medium', 'field' => 'query', 'description' => 'NoSQLの検索演算子を入力に含み、データの絞り込み条件を変えようとする要求。'],


    // ==================================================
    // クロスサイトスクリプティング
    // ==================================================

    // script要素
    ['pattern' => '#<\\s*/?\\s*script\\b#i', 'label' => 'XSSインジェクション試行（script）', 'level' => 'high', 'field' => 'query', 'description' => '入力にスクリプト要素を含み、画面に反映された際にブラウザでの実行を狙う要求。'],

    // HTMLイベントハンドラー
    ['pattern' => '#<[^>]*\\bon(?:load|error|click|focus|blur|mouseover|mouseenter|animationstart|toggle|submit|input)\\s*=#i', 'label' => 'XSSインジェクション試行（イベント属性）', 'level' => 'high', 'field' => 'query', 'description' => 'ページの表示やクリックなどに反応して処理を起こすHTML属性を含む要求。'],

    // 危険なURIスキーム
    ['pattern' => '#(?:javascript|vbscript)\\s*:#i', 'label' => 'XSSインジェクション試行（URIスキーム）', 'level' => 'high', 'field' => 'query', 'description' => 'リンクの参照先でブラウザがコードとして扱い得る形式を含む要求。'],

    // HTML埋め込み
    ['pattern' => '#<\\s*(?:iframe|object|embed)\\b#i', 'label' => '不審なHTML埋め込み', 'level' => 'medium', 'field' => 'query', 'description' => '外部のページやオブジェクトを画面内に取り込むHTML要素を含む要求。'],

    // SVGイベントハンドラー
    ['pattern' => '#<\\s*svg\\b[^>]*\\bon[a-z]+\\s*=#i', 'label' => 'SVG経由のXSSインジェクション試行', 'level' => 'high', 'field' => 'query', 'description' => 'SVG画像に、表示や操作をきっかけに処理を起こす属性を含む要求。'],

    // HTMLデータURI
    ['pattern' => '#data\\s*:\\s*(?:text/html|application/xhtml\\+xml|image/svg\\+xml)#i', 'label' => 'データURIによるXSS試行', 'level' => 'high', 'field' => 'query', 'description' => '参照先にHTMLそのものを埋め込み、ブラウザに読み込ませようとする要求。'],


    // ==================================================
    // OSコマンドインジェクション・コードインジェクション
    // ==================================================

    // シェル実行
    ['pattern' => '#(?:;|&&|\\|\\|)\\s*(?:/bin/|/usr/bin/)?(?:bash|sh|dash|zsh|cmd\\.exe|powershell(?:\\.exe)?|pwsh)(?:\\s|$)#i', 'label' => 'OSコマンドインジェクション試行（シェル）', 'level' => 'high', 'field' => 'query', 'description' => 'シェルの起動や実行を指示する文字列を含む要求。'],

    // OSコマンド実行
    ['pattern' => '#(?:;|&&|\\|\\|)\\s*(?:/bin/|/usr/bin/)?(?:whoami|id|uname|cat|wget|curl|chmod|chown|nc|netcat)(?:\\s|$)#i', 'label' => 'OSコマンドインジェクション試行（コマンド）', 'level' => 'high', 'field' => 'query', 'description' => 'サーバーのファイル操作などを行うOSコマンドを入力に含む要求。'],

    // シェルコマンド置換
    ['pattern' => '#\\$\\(\\s*(?:whoami|id|uname|cat|curl|wget|bash|sh)\\b#i', 'label' => 'シェルコマンド置換試行', 'level' => 'high', 'field' => 'query', 'description' => 'シェルが埋め込み部分を実行し、結果で置き換える記法を含む要求。'],

    // PHPコードの直接挿入
    ['pattern' => '#<\\?php\\b|<\\?=#i', 'label' => 'PHPコードインジェクション試行', 'level' => 'high', 'field' => 'uri', 'description' => 'サーバー側で処理されるPHPの開始記法を入力に含む要求。'],

    // PHPコード実行関数
    ['pattern' => '#\\b(?:eval|assert|system|exec|shell_exec|passthru|proc_open|popen)\\s*\\(#i', 'label' => 'コード実行関数検知', 'level' => 'medium', 'field' => 'query', 'description' => '入力に含まれる文字列をコードとして実行する関数の呼び出しを含む要求。'],

    // PHPオブジェクトシリアライズ
    ['pattern' => '#(?:^|[=&])(?:O|C):[0-9]+:"[^"]{1,128}":#i', 'label' => 'PHPデシリアライゼーション試行', 'level' => 'medium', 'field' => 'query', 'description' => 'PHPがオブジェクトを復元するための形式を入力に含む要求。'],


    // ==================================================
    // SSRF・テンプレート・XMLインジェクション
    // ==================================================

    // ローカルホストへのリクエスト
    ['pattern' => '#https?://(?:localhost|127(?:\\.[0-9]{1,3}){3}|0\\.0\\.0\\.0|\\[::1\\])(?::[0-9]+)?(?:[/&?\#]|$)#i', 'label' => 'SSRF試行（ローカルホスト）', 'level' => 'high', 'field' => 'query', 'description' => 'サーバー自身にしか通常アクセスできないサービスへの接続先を含む要求。'],

    // クラウドメタデータへのリクエスト
    ['pattern' => '#https?://(?:169\\.254\\.169\\.254|metadata\\.google\\.internal)(?::[0-9]+)?(?:[/&?\#]|$)#i', 'label' => 'SSRF試行（クラウドメタデータ）', 'level' => 'high', 'field' => 'query', 'description' => 'クラウドのインスタンス情報や一時認証情報を扱うサービスへの接続先を含む要求。'],

    // 内部ネットワークへのリクエスト
    ['pattern' => '#https?://(?:10(?:\\.[0-9]{1,3}){3}|192\\.168(?:\\.[0-9]{1,3}){2}|172\\.(?:1[6-9]|2[0-9]|3[01])(?:\\.[0-9]{1,3}){2})(?::[0-9]+)?(?:[/&?\#]|$)#i', 'label' => 'SSRF試行（内部ネットワーク）', 'level' => 'medium', 'field' => 'query', 'description' => '外部から直接アクセスできない内部ネットワークの接続先を入力に含む要求。'],

    // 非HTTPプロトコル
    ['pattern' => '#(?:gopher|dict|ldap|ldaps|tftp)://#i', 'label' => '不審なプロトコル参照', 'level' => 'high', 'field' => 'query', 'description' => '通常のWeb閲覧とは異なるプロトコルの参照先を含む要求。'],

    // テンプレート式
    ['pattern' => '#(?:\\{\\{|\\$\\{|<%=)\\s*[0-9]+\\s*[-+*/]\\s*[0-9]+\\s*(?:\\}\\}|\\}|%>)#i', 'label' => 'テンプレートインジェクション探索', 'level' => 'medium', 'field' => 'query', 'description' => 'ページ生成時に評価されるテンプレートの式を入力に含む要求。'],

    // XML外部実体参照
    ['pattern' => '#<!ENTITY\\s+[^>]*\\b(?:SYSTEM|PUBLIC)\\b#i', 'label' => 'XML外部実体参照試行', 'level' => 'high', 'field' => 'query', 'description' => 'XML処理時に文書の外部にあるデータを参照させる指定を含む要求。'],

    // XML文書型宣言
    ['pattern' => '#<!DOCTYPE\\s+[^>]*\\b(?:SYSTEM|PUBLIC)\\b#i', 'label' => '不審なXML文書型宣言', 'level' => 'medium', 'field' => 'query', 'description' => 'XMLの構造や外部参照の定義に使う文書型宣言を含む要求。'],

    // JNDIインジェクション
    ['pattern' => '#\\$\\{jndi:(?:ldaps?|rmi|dns|iiop)://#i', 'label' => 'JNDIインジェクション試行', 'level' => 'high', 'field' => 'uri', 'description' => 'Javaアプリに外部のディレクトリサービスなどを参照させる記法を含む要求。'],


    // ==================================================
    // HTTPプロトコル関連
    // ==================================================

    // CRLFインジェクション
    ['pattern' => '#(?:%0d%0a|%250d%250a|\\r\\n)(?:location|set-cookie|content-type|content-length|transfer-encoding|host)\\s*(?::|%3a)#i', 'label' => 'HTTPヘッダーインジェクション試行', 'level' => 'high', 'field' => 'uri', 'description' => 'HTTPヘッダーの区切りにも使われる改行文字を含み、応答ヘッダーの操作につながり得る要求。'],

    // 不審な制御文字
    ['pattern' => '#[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]#', 'label' => '不審な制御文字検知', 'level' => 'high', 'field' => 'uri', 'description' => '読み取り処理の区切りなどに影響し得る、通常のURLに現れにくい制御文字を含む要求。'],

    // 過剰なURLエンコード
    ['pattern' => '#(?:%25){3,}#i', 'label' => '不審な多重URLエンコード', 'level' => 'medium', 'field' => 'uri', 'description' => '同じ部分を何段階もURLエンコードした要求。途中の処理によって異なる文字列に解釈され得る。'],


    // ==================================================
    // Webシェル・脆弱性探索
    // ==================================================

    // 既知のWebシェル名
    ['pattern' => '#/(?:c99(?:shell)?|r57(?:shell)?|wso(?:shell)?|b374k|webshell|backdoor|alfa(?:shell)?|mini-shell|bypass-shell)\\.(?:php[0-9]*|phtml|pht|phar)(?:/|$)#i', 'label' => '既知Webシェルアクセス試行', 'level' => 'high', 'field' => 'path', 'description' => 'サーバーを遠隔操作するために置かれるファイルで使われがちな名前への要求。'],

    // PHPUnitの開発用ファイル
    ['pattern' => '#/phpunit/[^?]*eval-stdin\\.php(?:/|$)#i', 'label' => 'PHPUnit脆弱性悪用試行', 'level' => 'high', 'field' => 'path', 'description' => '公開されると問題になる、PHPUnitの開発用ファイルへの要求。'],

    // PHP実行環境の調査
    ['pattern' => '#/(?:phpinfo|php_info|info_php|php-info|php-check|php-test)\\.php(?:/|$)#i', 'label' => 'PHP実行環境探索', 'level' => 'medium', 'field' => 'path', 'description' => 'PHPのバージョンや設定など、実行環境が分かるページへのアクセス。'],

    // PHP CGI
    ['pattern' => '#/(?:cgi-bin/)?php(?:-cgi|[0-9]+-cgi)(?:\\.exe)?(?:/|$)#i', 'label' => 'PHP CGI実行環境探索', 'level' => 'high', 'field' => 'path', 'description' => 'WebサーバーからPHPを起動するCGIの実行先を探すアクセス。'],

    // CGI実行環境
    ['pattern' => '#/cgi-bin/(?:bash|sh|test-cgi|printenv)(?:/|$)#i', 'label' => 'CGI実行環境探索', 'level' => 'high', 'field' => 'path', 'description' => 'Webサーバー上でプログラムを起動するCGIの配置先を探すアクセス。'],

    // PHPUnit・開発用ディレクトリ
    ['pattern' => '#/vendor/(?:phpunit|bin|composer)(?:/|$)#i', 'label' => 'PHP開発用ディレクトリ探索', 'level' => 'medium', 'field' => 'path', 'description' => 'PHPのテスト用ツールや、開発時の依存ファイルの配置先を探すアクセス。'],


    // ==================================================
    // 管理ツール・フレームワーク探索
    // ==================================================

    // データベース管理ツール
    ['pattern' => '#/(?:phpmyadmin|php-my-admin|pma|myadmin|adminer(?:\\.php)?)(?:/|$)#i', 'label' => 'データベース管理ツール探索', 'level' => 'medium', 'field' => 'path', 'description' => 'ブラウザからデータベースを操作する管理画面へのアクセス。'],

    // サーバー管理ツール
    ['pattern' => '#/(?:webmin|cpanel|plesk|whm|server-status|server-info)(?:/|$)#i', 'label' => 'サーバー管理ツール探索', 'level' => 'medium', 'field' => 'path', 'description' => 'サーバーの設定・稼働状況などを確認する管理画面へのアクセス。'],

    // Laravelデバッグ機能
    ['pattern' => '#/(?:_ignition|_debugbar|telescope)(?:/|$)#i', 'label' => 'Laravelデバッグ機能探索', 'level' => 'medium', 'field' => 'path', 'description' => 'エラー詳細や内部の実行状況を表示するLaravelの開発用機能へのアクセス。'],

    // Symfonyデバッグ機能
    ['pattern' => '#/(?:_profiler|_wdt)(?:/|$)#i', 'label' => 'Symfonyデバッグ機能探索', 'level' => 'medium', 'field' => 'path', 'description' => 'アプリの処理やエラーの詳細を表示するSymfonyの開発用機能へのアクセス。'],

    // Spring Boot管理エンドポイント
    ['pattern' => '#/actuator/(?:env|heapdump|configprops|beans|mappings|loggers|shutdown)(?:/|$)#i', 'label' => 'Spring Boot管理情報探索', 'level' => 'high', 'field' => 'path', 'description' => '環境情報や稼働状況を表示し得るSpring Bootの運用管理機能へのアクセス。'],

    // APIドキュメント
    ['pattern' => '#/(?:swagger-ui|swagger\\.json|openapi\\.json|v[23]/api-docs)(?:/|$)#i', 'label' => 'API構成情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'APIで使える操作や入力形式を記載したドキュメントへのアクセス。'],

    // 開発用情報ページ
    ['pattern' => '#/(?:debug/pprof|metrics|healthcheck|healthz)(?:/|$)#i', 'label' => 'アプリケーション稼働情報探索', 'level' => 'medium', 'field' => 'path', 'description' => 'アプリの状態や計測値を公開する監視用ページへのアクセス。正規監視でも使われる。'],

    // 開発用ソースマップ
    ['pattern' => '#/[^/]+\\.(?:js|css)\\.map(?:/|$)#i', 'label' => 'ソースマップアクセス', 'level' => 'medium', 'field' => 'path', 'description' => '圧縮されたJavaScriptなどを元のソースと対応付ける開発用ファイルへの要求。'],


    // ==================================================
    // User-Agent
    // ==================================================

    // 既知の脆弱性診断・スキャンツール
    ['pattern' => '#\\b(?:sqlmap|nikto|masscan|nmap|zgrab2?|dirbuster|gobuster|nuclei|havij|acunetix|netsparker|openvas|burpsuite|wpscan|feroxbuster|ffuf|dirsearch|whatweb|nessus|arachni|w3af|skipfish|jaeles|dalfox|xsstrike|joomscan|droopescan|webinspect|appscan|w3af)\\b#i', 'label' => '既知スキャンツール', 'level' => 'medium', 'field' => 'ua', 'description' => '脆弱性の診断や公開サービスの探索に使われるツール名がUser-Agentに含まれるアクセス。'],

    // スクリプト・HTTPクライアント
    ['pattern' => '#\\b(?:python-requests|python-urllib|libwww-perl|go-http-client|aiohttp|scrapy|httpx)\\b#i', 'label' => 'プログラム経由のアクセス', 'level' => 'medium', 'field' => 'ua', 'description' => 'ブラウザ以外のHTTPライブラリが識別名を送っているアクセス。正規の連携や監視でも使われる。'],

    // 空のUser-Agent
    ['pattern' => '#^\\s*$#', 'label' => 'User-Agent未指定アクセス', 'level' => 'medium', 'field' => 'ua', 'description' => 'クライアントの識別情報が送信されていないアクセス。'],

    // User-Agent内のJNDIインジェクション
    ['pattern' => '#\\$\\{jndi:(?:ldaps?|rmi|dns|iiop)://#i', 'label' => 'User-Agent内JNDIインジェクション試行', 'level' => 'high', 'field' => 'ua', 'description' => 'User-Agentに、Javaアプリへ外部サービスを参照させる記法を含むアクセス。'],

    // User-Agent内のPHPコード
    ['pattern' => '#<\\?php\\b|<\\?=#i', 'label' => 'User-Agent内PHPコードインジェクション試行', 'level' => 'high', 'field' => 'ua', 'description' => 'User-Agentに、サーバー側で処理されるPHPの開始記法を含むアクセス。'],
  ],

  /**
   * エラーログ設定
   */
  'error'               => [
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
