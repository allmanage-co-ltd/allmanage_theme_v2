# CHANGELOG

---

## [Unreleased] - 2026-12-15

### Added
- `app/Plugins/AioseoHook.php` を追加（AIOSEO 連携フック）
  - AIOSEO が有効な場合のみフックを登録
  - 404 ページで `title-tag` サポートを再有効化し、WordPress デフォルトの title 出力に委ねる

---

## [Unreleased] - 2026-12-10

### Added
- 不審アクセスに自動ブロック判定の進捗、即時実行と結果、解除履歴、ホワイトリストを追加
- Cookie スキャナーに開発者ツールの Cookie テーブルの取り込みを追加
- Cookie スキャナーに公開ページ別の Set-Cookie 検出と未分類フィルターを追加
- 不審アクセスタブに選択期間の検知件数・接続元IP数・最終検知を項目別に確認できるランキングを追加

### Changed
- 不審アクセス一覧の選択表示を青い枠に整理
- 登録経路の記録がないIPの状態を「ブロック中」と表示し、解除履歴のボタンと余白を整理
- 不審アクセスの閲覧中IPを強調し、自動判定件数・残り件数・解除情報を読みやすく整理
- 自動IPブロックの実行ボタンを見出し横にコンパクトに配置し、稼働概要を整理
- 自動IPブロックの稼働概要と即時実行を検知ログタブに限定
- Cookie スキャナーの操作欄と検出一覧の表示をログビューワーに揃えた
- Cookie スキャナーの一覧を実際に確認した Cookie に絞り、値の表示を廃止
- ログビューワーのリクエスト処理と不審アクセス集計を LogViewer Presenter に集約
- 投稿者が設定済みのカスタム投稿タイプで他ユーザー所有の投稿を編集できるように変更
- アクセスログとアクティビティの絞り込みを期間・入力欄・件数と操作ボタンの順に揃え、両タブにリセットを常時表示
- アクセスログとアクティビティの絞り込みと期間指定を画面上部に固定し、ラベルと入力欄の高さを調整
- アクセスログとアクティビティの絞り込みを一覧上部に揃え、全幅の表に詳細・差分の展開操作を追加
- 検知ランキングで項目別の上位接続元IPを表示し、項目とIPを絞り込んだ検知ログへ移動できるように変更
- 検出項目一覧と検知ランキングに、各ルールがどのようなアクセスを捉えるかの説明を追加
- 不審アクセスの状態フィルターの初期値を「すべて」に変更
- 不審アクセスの詳細履歴が右ペインの空き領域を使うように調整
- 不審アクセスの検索ラベルをアクセスログと揃え、接続元IPを最大リスクの罫線付きのコンパクトな一覧に変更
- 不審アクセスの接続元IP・URIの部分一致検索を追加し、詳細を縮約して最大リスクを罫線色で表示
- 不審アクセスの検知履歴をコンパクトな一覧に変更し、検知URLの表示・コピーにサイトURLを使用
- 不審アクセスの表示をアクセスログ・アクティビティと揃え、リスク一覧と設定に連動する検出項目一覧を追加
- 不審アクセスの検知画面を接続元一覧と検知履歴の2ペインに変更し、狭い画面では一覧と詳細を切り替えるようにした
- 不審アクセスタブに最終検知・ブロック状態・リスクの絞り込みを追加し、詳細ログからIPをブロックできるように変更
- `app/Services/Logger/AccessLogReader.php`: `SUSPICIOUS_PATTERNS` 定数を `config/logger.php` の `suspicious_patterns` キーに移行。`detectSuspicious()` が `config('logger.suspicious_patterns')` を参照するように変更

### Fixed
- Cookie スキャナーの WordPress 管理通知がヘッダー内に挿入される問題を修正
- アクティビティログの日付一覧を返さない旧版の Reader でも管理画面を表示できるように修正
- アクセスログのページネーションを先頭・末尾と現在ページ周辺に絞り、前後の移動と期間指定の引き継ぎに対応
- 不審アクセスのSSRF検知ルール3件で正規表現の区切り文字をエスケープし、PHPの警告を修正
- 自動ブロックが過去30日の接続元IP別の高リスク検知を集計するように修正し、手動解除以前の検知を再ブロック条件から除外
- 不審アクセスの詳細ログで取得に失敗した場合に再試行できるように修正

---

## [Unreleased] - 2026-12-07

### Fixed
- `app/Services/Csv/Actions/ImportPostSaveAction.php`: `post_date` のみ渡して `post_date_gmt` がない場合に `wp_insert_post` が整合性チェックで `draft` に落とす問題を修正。`post_date_gmt` を `get_gmt_from_date()` で自動補完するようにした
- `app/Services/Csv/Actions/ImportRunAction.php`: CSVインポート時に `post_status` が無視されて全投稿が `draft` になる問題を修正。`SavePostTaxonomyRequired` フックがタクソノミー未設定を検知して `draft` に落とすため、全アクション完了後に `post_status` を `wp_update_post` で再適用するようにした
- `app/Services/Csv/CsvReader.php`: ExcelでCSV保存した際のShift-JIS・UTF-8 BOM付きファイルをインポートできない問題を修正。`mb_detect_encoding()` で文字コードを自動検出しUTF-8に変換してからパースするようにした

### Fixed (追記)
- `views/app/admin/csv-in-exporter.php`: エクスポートGETフォームに `action` 属性がなかったため、サブミット時に `page=` パラメータが消えてCSVダウンロードが空レスポンスになる問題を修正。`action="admin_url('admin.php')"` を明示し、`<input type="hidden" name="page">` でページパラメータを維持するようにした
- `views/app/admin/csv-in-exporter.php`: dry run fetchのURL生成を `location.pathname` から `exportForm.action` ベースに変更し、`page` パラメータが確実に送られるようにした
- `app/Services/Csv/ImportCsvAbstract.php`: `X-Requested-With` ヘッダーがnginxや環境で除去される場合に `isAjax()` が false になりストリーミング処理に入れない問題を修正。`$_FILES` が存在する場合もストリーミングパスで処理するようにした

### Added
- `app/Hooks/PurgeDuplicatePostsHook.php` / `views/app/admin/dedup-posts.php`: 投稿一覧に「重複削除」リンクを追加。post_title + post_content が一致する重複投稿をプレビュー確認 → 完全削除できるツールを追加
- `app/Hooks/ExportCsvHook.php` / `app/Hooks/ImportCsvHook.php`: `$_GET['page']` のスラッグで config key を動的に解決するようにし、タイポのあるスラッグでも正しく動作するよう修正
- `app/Services/Xml/WxrParser.php`: WordPress WXR形式 XMLをパースして投稿・添付ファイル情報を構造化配列で返すユーティリティクラスを追加
- `app/Services/Xml/WxrToCsvConverter.php`: WxrParserの出力をCSV行配列に変換するクラスを追加。対象投稿タイプ・カテゴリー形式（name/slug）・attachment行の有無をオプションで指定可能
- `app/Hooks/ConvertXmlToCsvHook.php`: XMLファイルアップロードを受け取りCSVダウンロードを行うフッククラスを追加。nonce検証・権限チェック・拡張子バリデーション付き。旧ドメイン→新ドメインのURL一括置換オプション・画像メディアインポートオプション付き
- `app/Hooks/XmlMediaImportHook.php`: WXR→CSV変換時の画像インポートAjaxフック。画像を1枚ずつダウンロードしてWordPressメディアライブラリに登録し、新URLをCSVに反映して置換済みCSVダウンロードトークンを発行する。ロールバック機能（`xml_media_import_rollback`）を追加：インポートしたメディアの添付ID（`attachment_ids`）をdl_tokenトランジェントに保持し、まとめて削除できる。インポート履歴をwp_optionsに最大3件保持し（`xml_media_import_history`）、過去インポート分のメディアを任意のタイミングで削除できる（`xml_media_import_history_delete`）
- `views/app/admin/csv-in-exporter.php`: 「XMLからCSV変換」セクションを追加。投稿タイプ・カテゴリー形式・添付ファイル有無・出力ファイル名を設定してWXR→CSVダウンロードが可能。旧/新ドメイン入力欄、画像インポートチェックボックス、非同期プログレスバー付き。画像インポート完了後は変換ボタンを非表示にし、ダウンロードボタンをページ遷移まで表示継続、「登録メディアをまとめて削除」ロールバックボタンを追加。メディアインポート履歴テーブルを表示し各インポート分を個別削除できる

---

## [Unreleased] - 2026-12-04

### Added
- `views/app/admin/log-viewer.php`: 「不審アクセス」タブを追加。サマリーカード（高/中リスク件数・ユニークIP数・検出種別数）、IP別ヒット数ランキング（高/中リスク内訳付き）、検出種別リスト、ブロック済みIPリスト、全エントリテーブルを表示
- `views/app/admin/log-viewer.php`: アクセスタブの不審アクセス通知をミニバナー（件数チップ＋詳細リンク）に縮小し、詳細は不審アクセスタブに集約
- `app/Hooks/SetupSecurity.php`: IPブロック機能を追加。`init` フック優先度1でブロック済みIPからのアクセスを403で早期遮断。管理者専用Ajax（`allmanage_block_ip` / `allmanage_unblock_ip`）でブロックリストを wp_options に保存・更新する
- `app/Hooks/ActivityLogger.php`: WP管理画面アクティビティログ記録クラスを新規作成。投稿・ページ編集（コンテンツdiff付き）・メディアアップロード/削除・テーマ/プラグインファイル編集・ユーザーログイン/ログアウトを記録する
- `app/Hooks/LogRotation.php`: ログローテーションクラスを新規作成。各チャンネルの `retention_days` 設定に基づき古いログを自動削除する
- `app/Services/Logger/Logger.php`: `activity()` ログチャンネルを追加（`/storage/logs/activity/` に日別で出力）
- `config/logger.php`: アクティビティログ設定（`logger.activity`）を追加。全チャンネルに `retention_days` を追加。`skip_local` オプション追加（ローカル環境でのログ記録を制御）
- `config/cms.php`: 「ログビューワー」管理画面オプションページを登録
- `views/app/admin/log-viewer.php`: ログビューワーView。日付・イベント種別フィルタ、IP/UA/ログイン状態/diff表示、ページネーション対応（アクティビティタブ）
- `views/app/admin/log-viewer.php`: アクセスログタブを追加。`/storage/logs/access/` の日別ログを表示。メソッド・URI・ステータス・IP・UA表示、/wp-admin除外、IP/URIフィルタ対応
- `app/Plugins/CloudSecure.php` / `CloudSecureHook.php`: CloudSecure WP Security のデフォルト設定自動注入クラスを追加。SiteGuardHook と同様の `theme_defaults_applied` フラグで管理
- `config/app.php`: `error_mode` 設定を追加（`auto` / `admin` / `client`）。ローカル/本番のエラー表示を切り替え可能にする

### Changed
- `app/Services/Logger/AccessLogReader.php` / `ActivityLogReader.php` を新規作成し、`views/app/admin/log-viewer.php` のPHPロジック（期間解決・ログ読み込み・フィルタリング・ページネーション・不審アクセス検出）を分離。ビューファイルを206行削減
- `views/app/admin/log-viewer.php`: アクセスログタブのフィルタを改善。「UA（ユーザー種別）」を「ログイン状態」と「ユーザーエージェント（部分一致テキスト）」に分離。IP絞り込みをテキスト入力に変更。出現IP一覧パネルを削除。管理画面（/wp-admin）をデフォルト非表示にしチェックボックスで表示切り替え可能に。不審なアクセス（Bot・コアファイル攻撃試行等）を検出してページ上部に通知バナーで表示する機能を追加
- `views/app/admin/log-viewer.php`: アクセスログ日付指定を単日選択から範囲（date_from / date_to）に変更。デフォルト当日。複数日ファイルをマージして表示する。favicon.ico / robots.txt 等ノイズURIをデフォルト非表示にしチェックボックスで切り替え可能に。タブ順をアクセスログ→アクティビティに変更、デフォルトタブもアクセスログに
- `views/app/admin/log-viewer.php`: 不審アクセス通知バナーの各カテゴリ行をクリックで展開してテーブル（日時・URI・Status・IP・UA）を表示するアコーディオン機能を追加
- `views/app/admin/log-viewer.php`: ノイズURIフィルタを個別チェックボックスに分離。「favicon.ico を表示」（show_favicon）・「robots / sitemap を表示」（show_bots）をそれぞれ独立して制御可能に
- `views/app/admin/log-viewer.php`: テーブルエリア上部に件数・期間表示と絞り込み/リセット操作バーを追加。絞り込みパネルのボタンをアイコン付きレイアウトに変更（リセットはゴミ箱アイコン）。バナーの不審アクセスリストをフレックス縦並びに変更しテーブルを段落として展開するように修正
- `views/app/admin/log-viewer.php`: アクティビティタブの絞り込みを強化。日付を単日選択から範囲（act_date_from / act_date_to）に変更、IP絞り込みをテキスト部分一致入力に変更、UA（部分一致）・ユーザーIDフィルタを追加、テーブルエリア上部に件数バーとゴミ箱リセット追加、フィルタ結果空時の empty-state 表示対応
- `views/app/admin/log-viewer.php`: アクセスログ・アクティビティタブの期間絞り込みをセレクトボックス方式に変更。本日/過去7日間（デフォルト）/過去30日間/過去60日間/全て/カスタムから選択可。カスタム選択時のみ日付入力を表示。トップバーに期間セレクトを配置し絞り込みボタンを削除、件数を右側に移動
- `app/Hooks/AccessLog.php`: `skip_local` 設定を参照するよう変更（ローカル環境でのアクセスログ記録可否を設定で制御）
- `app/Hooks/ActivityLogger.php`: `delete_user` フックのパラメータ数を修正（3→2）。`auto-draft` ステータスの投稿更新ログをスキップ。`recovery_*` オプション更新をスキップ
- `app/Hooks/ActivityLogger.php`: `onOptionUpdated` で機密情報を含むオプション名（password/secret/token/key等）の値を `[REDACTED]` にマスクするよう修正（セキュリティ対応）
- `app/Error/AppError.php`: `error_mode` 設定に応じて表示切り替えを実装
- `views/app/admin/log-viewer.php`: WPオプション名を日本語ラベルで表示する `$option_labels` マップを追加
- `app/Hooks/EditAdministratorMenu.php`: 投稿メニューを完全削除し、直接URL経由のアクセスもブロック
- `app/Hooks/RegisterTaxonomy.php`: タクソノミー登録時に `default_terms` が定義されていれば自動でタームを挿入する機能を追加（冪等・未登録チェックあり）
- `config/cms.php`: `news_cat` にデフォルトターム「お知らせ / info」を追加
- `app/Hooks/SavePostTaxonomyRequired.php`: タクソノミー未選択時のエラー表示をモーダルダイアログに変更（標準通知と被って見逃しやすかったため）
- `app/Hooks/EditAdministratorMenu.php`: `blockPostPages()` でカスタム投稿の編集URL（post_typeなし）を誤ってブロックしていた問題を修正。`post_type=post` の場合のみブロックするよう変更
- `app/Hooks/EditAdministratorMenu.php`: カスタム投稿の編集ページもリダイレクトされる副作用が確認されたため `blockPostPages()` フックを完全削除
- `app/Hooks/EditClientMenu.php`: `removeMenusForEditor()` でデフォルト表示メニューを `config/menu.php` の `default` キーから取得するよう変更
- `config/menu.php`: クライアントメニューの設定を `hidden` 方式から `visible.default` ホワイトリスト方式に変更
- `config/plugin.php`: CloudSecure WP Security のプラグインスラッグを修正（`cloudsecure-wp-security.php` → `cloudsecure-wp.php`）
- `modules/cookie-consent/class-scanner.php`: HttpOnly Cookie はスキャン結果に表示されない旨の注意書きを追加
- `style.css`: テーマバージョンを 1.0.0 → 1.0.2 に更新
- `config/plugin.php`: SiteGuard をコメントアウトし CloudSecure WP Security を必須プラグインに変更
- `bootstrap/app.php`: `after_setup_theme` で例外ハンドラを再登録し、WPフック内例外を確実にキャッチ

---

## [Unreleased] - 2026-11-13

### Added
- `app/Plugins/SiteGuard.php` / `SiteGuardHook.php`: SiteGuard WP Plugin のデフォルト設定を自動注入する連携クラスを追加。SiteGuard 自身がプラグイン有効化時に初期値を書くため、`theme_defaults_applied` フラグで注入済みを管理。アップデート通知（コア・プラグイン・テーマ）はすべて無効化に設定。
- `app/Hooks/PurgePostsHook.php`: 管理画面の投稿一覧に「全件削除」リンクを追加する機能を実装。標準投稿・カスタム投稿タイプに対応。100件ずつバッチ削除し進捗バーで状況確認できる。
- `app/Hooks/SetupSecurity.php`: `blockSpamPost()` を追加。post タイプへのスパム新規投稿を `wp_insert_post_empty_content` フィルタでブロックする。

---

## [Unreleased] - 2026-11-11

### Added
- `app/Hooks/SetupSecurity.php`: セキュリティ強化クラスを新規作成（バージョン情報隠蔽・REST API /users 削除・XML-RPC 無効化・ログインエラー汎用化・author アーカイブリダイレクト・?ver= 削除・コメント機能無効化）
- `app/Hooks/SetupTheme.php`: WordPress コア（メジャー含む）・プラグイン・テーマの自動更新を有効化するフィルターを追加

### Changed
- `app/Hooks/SetupTheme.php`: セキュリティ関連の処理を SetupSecurity.php に移行
- `.htaccess`: `.claude` / `.codex` / `.serena` / `.github` / `.vscode` 等の隠しディレクトリと開発用ファイルへのアクセスを禁止
- `.htaccess.txt`: ドメインルート用の `.htaccess` 設定メモをgit管理対象として追加

---

## [Unreleased] - 2026-10-15

### Added
- `config/plugin.php`: Classic Editor プラグインを管理対象に追加

### Changed
- `bootstrap/modules.php`: `cookie_consent/site_name` を固定文字列から `config('seo.name')` に変更
- `bootstrap/modules.php`: `cookie_consent/privacy_url` を固定パスから `url('privacypolicy')` に変更
- `config/permalink.php`: `privacy` キーを `privacypolicy` にリネームし `url()` 参照先を統一
- `views/layout/footer.php`: コメント内の `url('privacy')` を `url('privacypolicy')` に修正
- `docker-compose.yaml`: コンテナ名に `${name}` サフィックスを追加し複数環境での競合を防止

---

## [Unreleased] - 2026-10-14 (2)

### Added
- `app/Hooks/EnvBadge.php`: 環境バッジ機能をテーマ本体に統合。`BootableWpHookInterface` を実装しオートロードで自動起動
- `app/Hooks/QueryMonitorLite.php`: クエリモニター機能をテーマ本体に統合。同上

### Removed
- `modules/env-badge/`: `app/Hooks/EnvBadge.php` に移行したため削除
- `modules/query-monitor-lite/`: `app/Hooks/QueryMonitorLite.php` に移行したため削除

### Changed
- `modules/index.php`: env-badge・query-monitor-lite の読み込みを削除

---

## [Unreleased] - 2026-10-14

### Added
- `config/seo.php`: Microsoft Clarity の計測キーを配列で管理する `clarity` キーを追加
  - `gtags` / `gtm` と同じ構造（`['ラベル' => ['キー']]`）で複数キー対応
- `app/Presenters/Metadata.php`: `getClarity()` メソッドを追加。`clarity` 設定からスクリプトを自動生成
- `bootstrap/modules.php`: モジュール読み込みと案件別フィルター設定を `functions.php` から分離して新設
- `README.md`: `modules/` ディレクトリの説明、`bootstrap/modules.php` の説明、`config/seo.php` の計測タグ設定例を追加

### Changed
- `config/seo.php`: `gtm` の設定を生タグ貼り付け方式から計測 ID のみの配列方式に変更（`gtags` と同じ構造に統一）
- `app/Presenters/Metadata.php`: `getGtmHead()` / `getGtmBody()` を ID からスクリプトを自動生成する方式に刷新

---

## [Unreleased] - 2026-09-24

### Added
- `modules/cookie-consent/`: GDPR 対応 Cookie 同意管理モジュールを新設
  - PHP 側で同意判定し、許可されたカテゴリのタグのみ HTML に出力する設計（「許可されるまで GA4 が存在しない」方式）
  - カテゴリ: necessary（必須）/ functional（機能）/ analytics（分析）/ marketing（広告）の 4 分類
  - functional 非同意時は YouTube / Google Maps 等の iframe を自動ブロックしプレースホルダーを表示
  - バナー（下部固定）→「詳細設定」モーダルでカテゴリ別トグル UI（ACF スタイルの「許可する / 拒否する」テキスト入りトグル）
  - 保存時にページリロードして PHP 側の判定を確実に反映
  - 同意後・拒否変更時に GA4 の `_ga` / `_ga_*` Cookie を削除
  - 左下の常時表示ギアアイコンからいつでも設定変更可能
  - 管理画面トップレベルメニューに「Cookie 一覧」スキャナーページを追加（既知 Cookie 定義 + ブラウザスキャン機能）
  - `cookie_consent/primary_color` フィルターでメインカラーを 1 行で変更可能
  - `cookie_consent/categories` フィルターで表示カテゴリをサイトごとに絞り込み可能
  - ファイル冒頭コメントに functions.php コピペ用テンプレートを記載

---

## [Unreleased] - 2026-09-18

### Changed
- `modules/query-monitor-lite/class-monitor.php`: 遅いクエリの視認性とコピー機能を強化
  - 遅いクエリ行の SQL テキストと時間をオレンジ色＋太字で強調表示
  - 各遅いクエリ行にコピーボタン（📋）を追加。クリックでクリップボードにコピー
  - コピー成功時は ✓ に変化しアニメーションでフィードバック

### Added
- `modules/query-monitor-lite/`: クエリモニターモジュールを新設
  - ローカル・ステージング環境限定で画面下部に固定バーを表示
  - クエリ数・合計時間・遅いクエリ（デフォルト閾値 50ms）を集計
  - クリックで全クエリ一覧・遅いクエリ詳細を展開（SAVEQUERIES=true 時）
  - `qml/enabled` フィルターで表示環境を上書き可能
- `modules/env-badge/`: 環境バッジ表示モジュールを新設
  - 管理バーにローカル（緑）・ステージング（オレンジ）バッジを表示
  - 本番環境では非表示。ホスト名の部分一致で自動判定
  - `env_badge/detect` / `env_badge/local_hosts` / `env_badge/staging_hosts` フィルターでカスタマイズ可能
- `modules/index.php`: モジュール読み込みエントリポイントを新設
  - AIで試験的に作成した便利機能モジュール集のハブファイル
  - PHP 7.4 対応・テーマ本体のアーキテクチャに依存しない include 形式
  - 不要な機能はこのファイルで1行コメントアウトするだけで無効化できる

### Changed
- `bootstrap/functions.php`: wp-manual の読み込みを `modules/index.php` 経由に変更

---

## [Unreleased] - 2026-09-02

### Fixed
- `app/Plugins/Turnstile.php`: Turnstile チェックなしで確認画面へ進める問題を修正
  - `mwform_after_send_` フックを追加し、メール送信後に `verified` → `sent` フラグへ切り替える
  - `complete_passed` フラグ（リクエストスコープ）を導入し、`blockMail` の判定を確実化
  - `sent_replay` 経由では `complete_passed` を立てないことで完了画面後の再送信を防止
  - `consumeSentFlags` を `shutdown` フックで実行し、完了画面表示後に `sent` フラグを破棄
  - `filterRedirectUrl` の条件に `error_raised` フラグを追加し、誤リダイレクトを防止

---

## [Unreleased] - 2026-08-28

### Removed
- `config/recaptcha.php`: 未使用の `back_words` / `submit_words` を削除

### Added
- `config/mwform.php`: `admin-mail-overrides` キーを追加
  - フォームIDごとに to/cc/bcc/subject を定義できる
  - `switch_field` + `cases` でフィールド値に応じた切り替えも対応

### Changed
- `app/Plugins/MwFormHook.php`: `entryAutobackMyMail` を config 駆動に変更
  - `boot()` で `admin-mail-overrides` のフォームIDに対して自動的にフックを登録
  - 定義済みフォームIDが 0 件の場合はフック自体登録しない

---

## [Unreleased] - 2026-08-27

### Added
- `mw.php`: PHP 7 対応のスニペット版 Turnstile 統合ファイルを新規作成
  - クラス版（`Turnstile.php`）で解決した問題をすべて反映
  - `MW_WP_Form_Data::connect()->set_validation_error()` で直接バリデーションエラーをセット（`view_flg` の確認画面残留を防止）
  - `mwform_redirect_url_` フィルタで入力ページへの戻りを保証（保険）
  - セッションフラッシュ方式でエラーメッセージを表示（`the_content` フック）
  - PHPSESSID 消去による complete バイパスを `set_validation_error` + `blockMail` の二重防衛で阻止
  - `wp_get_referer()` を廃止しセッションフラッシュ + `get_permalink()` に変更
  - `error_log` デバッグログをすべて削除

---

### Changed
- `app/Plugins/Turnstile.php`: Turnstile バイパス問題を根本解決
  - 失敗時: `MW_WP_Form_Data::connect()->set_validation_error()` でバリデーションエラーを直接セット
    - MW WP Form が `is_valid() = false` と判断し入力ページへ戻す（`view_flg = 'input'` のまま）
    - `mwform_redirect_url_` フィルタは保険として残置
  - 成功時: セッションに `verified` フラグを保存して確認画面へ進む
  - `setMwFormValidationError()` メソッドを追加 — `current_filter()` から form_key を抽出し Data シングルトンにエラーをセット
  - `template_redirect` による自前リダイレクトを廃止
  - デバッグログ（`error_log`）をすべて削除

---

## [Unreleased] - 2026-07-16 (3)

### Fixed
- `config/cms.php`: `view` キーを `csv-in-exporter.php` → `csv-in-expoter.php` に戻した（実ファイル名と一致させ、管理画面の CSV ページが表示されない問題を修正）

---

## [Unreleased] - 2026-07-16 (2)

### Changed
- `app/Hooks/Core/HooksAutoLoader.php`: `cachePath()` docblock のキー名を `cms.` → `app.` に修正（コメントのみ）
- `app/Services/Query/MyWpQuery.php`: `setPostStatus()` docblock のコピペ誤りを修正（「1ページあたりの表示件数」→「投稿ステータスの指定」）
- `app/Services/Http/Curl.php`: メソッド名タイポ `excute` → `execute` に修正（呼び出し側も更新）
- `app/Hooks/EditPostColumnsAbstract.php`: `register()` に型ヒント `array $columns): array` を追加
- `app/Hooks/SetupTheme.php`: `adminNoticeRequiredPlugins()` にアクセス修飾子 `public` を明示
- `config/mwform.php`: キー名タイポ `scriput` → `script` に修正
- `app/Plugins/MwFormHook.php`: `$item['scriput']` → `$item['script']` に修正（config/mwform.php 変更に対応）
- `config/cms.php`: コメント内の `csv-in-exporter独自定義` → `csv-in-exporter独自定義` に修正（コメントのみ）
- `Makefile`: コメント内タイポ `type=icnlude` → `type=include` に修正
- `rector.php`: ターゲット PHP バージョンを `PHP_83` → `PHP_82` に統一（`composer.json` の `8.2.0` と一致）
- `.gitignore`: `storage/cache/` を追加（HooksAutoLoader キャッシュを git 管理外に）

### Added
- `storage/logs/phpstan/.gitkeep`: `make stan` のログ出力先ディレクトリを git 管理に追加
- `storage/logs/rector/.gitkeep`: `make rector` のログ出力先ディレクトリを git 管理に追加

---

## [Unreleased] - 2026-07-16

### Changed
- `README.md`: テーマ変更履歴リンクを `VERSION.md` → `CHANGELOG.md` に修正
- `README.md`: 対応 PHP バージョンを `8.0+` → `8.2+` に修正（composer.json の require と一致させた）
- `README.md`: よく使うコマンド一覧を `composer run` 形式から `make` コマンドに統一
- `bootstrap/README.md`: `hooks.php` の役割説明を追記
- `views/README.md`: コード例の配置先を `app/UseCase/` → `app/Project/` に修正（実在ディレクトリと整合）

---

## [Unreleased] - 2026-07-13

### Added
- `app/Services/Http/Runtime.php`: `isCheckUrl()` を追加。Xserver確認用URL（`.check-xserver.jp`）環境の判定メソッド
- `bootstrap/functions.php`: `is_check_url()` グローバル関数を追加（`Runtime::isCheckUrl()` のラッパー）
- `config/app.php`: `runtime.check_url` に `.check-xserver.jp` の正規表現パターンを追加

### Changed
- `config/menu.php`: 管理メニューの `post_type` 表示設定を `config('cms.post_types')` から動的生成に変更
- `config/plugin.php`: Advanced Custom Fields をプラグイン必須リストからコメントアウト（無効化）
- `config/mwform.php`: インデント・配列フォーマットを整形（動作変更なし）
- `docker-compose.yaml`: `WORDPRESS_DEBUG` をコメントアウト（開発時のみ有効化する運用に変更）
- `views/component/news/c-card_news.php`: 型ヒントコメント追加・`the_pagination()` 引数にインラインコメントを追加

## [Unreleased] - 2026-07-08 (2)

### Added
- `app/Presenters/Metadata.php`: `getGtmHead()` / `getGtmBody()` を追加。`config/seo.gtm` のラベルキー付き連想配列から head/body スニペットを出力。ローカル環境はスキップ
- `app/Hooks/AddHeadMetadata.php`: `wp_body_open` アクションに `addGtmBody()` を追加
- `views/layout/header.php`: `<body>` 直後に `wp_body_open()` 呼び出しを追加

### Changed
- `app/Presenters/Metadata.php`: `getGtags()` をラベルキー付き連想配列・複数 ID 対応に修正（`['label' => ['G-XXXX', 'G-YYYY']]` 形式）。ローカル環境スキップを追加
- `config/seo.php`: `gtags` / `gtm` をラベルキー付き連想配列に変更（例: `'allmanage' => [...]`）。GTM サンプルスニペットを追加

## [Unreleased] - 2026-07-08

### Added
- `app/Services/Csv/ImportCsvAbstract.php`: Ajax リクエスト時に ndjson ストリームで進捗を逐次返す `handleStreaming()` を追加。1行処理ごとに `{"processed":N,"total":M,...}` を出力し、完了時に `{"done":true,...}` を送信
- `app/Services/Csv/ExportCsvAbstract.php`: `filenameParam()` を追加。エクスポートファイル名を GET パラメータで指定できるように変更
- `views/app/admin/csv-in-exporter.php`: インポート進捗バー UI（`#csv-progress`）を追加。Ajax ストリームを受信してリアルタイムに進捗表示するスクリプトを追加
- `views/app/admin/csv-in-exporter.php`: エクスポートフォームにファイル名入力欄を追加。投稿タイプ切替時にデフォルト値を自動更新
- `config/recaptcha.php`: Turnstile 設定ファイルを新規追加

### Changed
- `app/Services/Csv/ImportCsvAbstract.php`: `handle()` を Ajax 対応に拡張。`X-Requested-With: XMLHttpRequest` ヘッダーがあればストリーミングモードで処理
- `app/Services/Csv/ExportCsvAbstract.php`: `handle()` でファイル名を `filenameParam()` の GET 値から取得するよう変更。インデントを4スペースに統一
- `app/Services/Csv/CsvWriter.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/CsvReader.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/Actions/ImportRunAction.php`: `onProgress` コールバックを受け取れるよう拡張。各行処理後にコールバックを呼び出す
- `app/Services/Csv/Actions/ImportPostSaveAction.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/Actions/ImportValueConvertAction.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/Actions/ImportAttachmentResolveAction.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/Actions/ImportColumnAction.php`: インデントを4スペースに統一（動作変更なし）
- `app/Services/Csv/Actions/ExportGetTermSlugsAction.php`: インデントを4スペースに統一（動作変更なし）
- `app/Plugins/MwFormHook.php`: `use_add_turnstile` が `true` のとき Cloudflare Turnstile ウィジェットをフォーム末尾に挿入する処理を追加。郵便番号フィールドに `〒` プレフィックスを追加
- `app/Project/ExportNewsCsv.php`: `get_fields()` を `get_post_meta()` に変更（ACF 依存を除去）。`setPostStatus('any')` を追加して全ステータスの投稿を対象に
- `app/Services/Query/MyWpQuery.php`: `setPostStatus()` メソッドを追加
- `app/Hooks/ImportCsvHook.php`: Ajax リクエスト時は `handle()` 内で `exit` するため到達しない旨のコメントを追加
- `views/app/admin/csv-in-exporter.php`: エクスポートの `<option>` に `esc_attr` / `esc_html` を適用

## [Unreleased] - 2026-06-25

### Added
- `app/Services/Query/MyWpQuery.php`: `setPostNotIn` / `setDateAfter` / `setDateBefore` / `setDateBetween` / `setTaxRelation` / `setMetaRelation` メソッドを追加
- `app/Services/Query/MyWpQuery.php`: `forArchive` / `forTaxArchive` ファクトリメソッドを追加
- `bootstrap/functions.php`: `wpquery_archive` / `wpquery_tax` / `get_post_term` グローバル関数を追加
- `views/taxonomy/news_tag.php`: タグアーカイブテンプレートを新規追加

### Changed
- `bootstrap/hooks.php`: サンプルをタイトル省略フィルター（`the_title`）のコメント例に更新
- `views/archive/news.php`: `wpquery_archive` ショートハンドに移行、変数名を `$news_query` に統一
- `views/taxonomy/news_cat.php`: `wpquery_tax` ショートハンドに移行、変数名を `$news_query` に統一
- `views/component/news/c-card_news.php`: `$query` → `$news_query` に変数名統一、`get_post_term` ヘルパーを使うよう簡略化
- `views/single/news.php`: `get_post_term` ヘルパーを使うよう簡略化
- `views/page/search.php`: `wpquery_archive` ショートハンドに移行
- `CLAUDE.md`: CHANGELOG 記録ルールを追記

## [Unreleased] - 2026-06-24

### Added
- `bootstrap/hooks.php`: クラス化するほどでもない小さな Hook の仮置き場を新規追加。`bootstrap/app.php` から自動読み込み
- `config/plugin.php`: 必須プラグイン一覧設定ファイルを新規追加（SiteGuard / WPvivid / AIOSEO / MW WP Form / ACF / Post Types Order / Taxonomy Terms Order）
- `app/Hooks/SetupTheme.php`: `adminNoticeRequiredPlugins` フックを追加（未インストールの必須プラグインを管理画面に通知）

### Changed
- `bootstrap/functions.php`: コメントブロックの閉じタグ修正（`/` → `*/`）。案件ごとの追加関数セクションに「上から追加してください」の説明を追記
- `views/component/searchform.php`: `post_type` を `$args['post_type']` から取得できるよう対応（呼び出し元から上書き可能に）
- `views/layout/sidebar.php`: サイドバーカテゴリーの見出しテキストを「経営課題から探す」→「カテゴリー」に変更
- `app/Hooks/SetupTheme.php`: インデントを4スペースから2スペースに統一
- `config/cms.php`: `csv-in-exporter` オプションページのコメントブロック追加・プロパティ順序を整理。`news` 投稿タイプの `show_in_rest` を `true` に変更。インデントを2スペースに統一
- `config/searchform.php`: `news` フィルターに `acf_is_public` / `acf_check` / `acf_price` のカスタムフィールドキーを追加。インデントを2スペースに統一
- `views/layout/footer.php`: HTML 構造をリファクタリング（会社情報・住所・電話番号ブロックを追加）。クッキーモーダルをコメントアウト。コンタクトページ判定ロジックを修正（否定条件に変更）
- `views/page/search.php`: 投稿タイプ別の `switch` 文でコンポーネントを切り替える対応を追加
- `assets/img/common/symbol-defs.svg`: `icon-arrow` SVG パスを更新
- `.vscode/settings.json`: インデントを4スペースから2スペースに統一。ファイルネストパターンを調整
- `assets/img/home/.keep`: `.gitkeep` にリネーム

### Changed（2026-06-17）
- `MwFormHook.php`: フッタースクリプトのページ判定ロジックを `config/mwform.php` の設定値へ委譲（`Config::get('mwform.foot-script')` 経由）。ハードコードを廃止
- `MwFormHook.php`: バリデーション・自動返信メールのサンプルコードをコメントアウト（案件実装前の誤発火防止）
- `MwFormHook.php`: 自動返信メール本文に「ご来社日時 `{your_date}`」フィールドを追加
- `bootstrap/functions.php`: 案件ごとの追加関数セクションを明示するコメントブロックを追加
- `views/component/searchform.php`: 検索ボタンの `<img>` タグをインライン SVG に置き換え（外部ファイル参照を廃止）
- `.claude/settings.json`: 末尾カンマ（trailing comma）を2か所修正し、JSON として valid な状態に修正

---

## [2026-06-17] - ec3516c

### Changed
- `assets/scss/layout/_breadcrumb.scss`: パンくずのスタイルを調整
- `assets/scss/object/_wp.scss`: WP エディタ向けスタイルを大幅リファクタリング
- `config/searchform.php`: 検索フォーム設定を更新
- `views/component/searchform.php`: 検索フォームコンポーネントを更新
- `views/layout/footer-navi.php`: フッターナビを新規追加
- `views/layout/footer.php`: フッターレイアウトを更新
- `views/layout/header-navi.php`: ヘッダーナビを更新
- `views/layout/sidebar.php`: サイドバーテンプレートを追加
- `views/page/404.php`: 404ページを更新
- `views/page/search.php`: 検索結果ページを更新
- `views/taxonomy/news_cat.php`: ニュースカテゴリーアーカイブを更新
- `app/Plugins/MwFormHook.php`: MW WP Form 関連フックを更新

---

## [2026-06-10] - a8c564b

### Added
- `.claude/rules/` 以下に各種ルールファイルを追加（persona, output-format, security, session-start, token-efficiency, git-workflow, codex, gemini, code-styles）
- `.claude/settings.json` を新規追加（パーミッション設定・フック・プラグイン設定）
- `CLAUDE.md` を更新（ルールファイルを `@` インポート形式に変更）

### Changed
- `app/Hooks/ExportCsvHook.php` / `ImportCsvHook.php`: 軽微な修正
- `README.md`: 内容を更新

---

## [2026-04-27] - ac25a8d

### Fixed
- `app/Presenters/Metadata.php`: GA4 トラッキングコードが複数出力されるバグを修正

---

## [2026-04-24] - dd8a798

### Added
- `CLAUDE.md`: Claude Code 向けの作業ルール・アーキテクチャ概要ドキュメントを追加

---

## [2026-04-24] - 812febc

### Removed
- `Pest` / `PHPUnit` を依存から削除（テストフレームワーク一式を除去）

---

### 2026.4.24

- `config/menu.php` に AIOSEO ダッシュボードウィジェット非表示設定を追加
- `RegisterOptionPage.php` に `redirect` / `icon` / `position` 設定を追加
- `SavePostTaxonomyRequired.php` のエラー処理を修正（auto-draft・リビジョン・ゴミ箱時はスキップ）

---

### 2026.3.24

- `app` ディレクトリの構造を大幅変更（WP依存を整理、保守性重視の設計に移行）
- `config` に新設定項目を追加（`acf`, `cms.taxonomy_required`, `logger.*`, `searchform.filter`）
- `views` 内を整理（NEWSカードコンポーネント化）
- `get_acf_action` を `get_acf_fields` にリネーム・仕様変更

---

### 2026.3.15

- `views/` ドキュメントを追加
- `scss` 記載ルールの文言を修正
- `img_dir` 関数を `img_uri` にリネーム
- `MwWpForm.php` の複数バグ修正（フック・JS タイポ・自動返信初期値）
- `views/contact/index.php` に reCAPTCHA 対応コメントを追加
- `config/menu.php` を `cms.php` から分割
- `seo.php` に `use_all_in_one_seo` 項目を追加
- `the_breadcrumb` 関数の出力 HTML を変更（`l-breadcrumb` クラス追加）
- `the_postnavi` 関数を追加（前後記事・一覧ナビ出力）
- `get_acf_action` 関数を追加（ACF一括取得・DBアクセス最小化）
