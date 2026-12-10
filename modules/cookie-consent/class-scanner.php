<?php

/**
 * Scanner — 既知 Cookie の定義リストと管理画面ページの提供
 *
 * - 既知 Cookie を静的定義として保持し、カテゴリ・用途・期限を管理画面に表示する
 * - 公開ページのレスポンスと現在のブラウザーで確認できる Cookie を照合する
 * - 管理メニュー直下（トップレベル）にページを追加する
 */

namespace CookieConsent;

if (!defined('ABSPATH')) {
    exit;
}

class Scanner
{
    /** メニュースラッグ */
    const MENU_SLUG = 'cookie-scanner';
    private const MAX_PATHS = 5;

    /** 既知 Cookie の定義リスト */
    const KNOWN_COOKIES = [
        // ── 必須 ──────────────────────────────────────────────
        'wordpress_logged_in_*' => [
            'category'    => 'necessary',
            'service'     => 'WordPress',
            'description' => 'ログイン状態の維持に使用します。',
            'expiry'      => 'セッション / 14日',
            'domain'      => '自ドメイン',
        ],
        'wordpress_sec_*' => [
            'category'    => 'necessary',
            'service'     => 'WordPress',
            'description' => '管理画面のセキュリティトークンです。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'wp-settings-*' => [
            'category'    => 'necessary',
            'service'     => 'WordPress',
            'description' => '管理画面の表示設定（wp-settings-1）と最終設定時刻（wp-settings-time-1）を保存します。',
            'expiry'      => '1年',
            'domain'      => '自ドメイン',
        ],
        'mw-wp-form-token' => [
            'category'    => 'necessary',
            'service'     => 'MW WP Form',
            'description' => 'フォームの二重送信防止・CSRF対策に使用するトークンです。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'mw-wp-form_session_*' => [
            'category'    => 'necessary',
            'service'     => 'MW WP Form',
            'description' => 'フォームの入力内容をセッション間で保持するために使用します（フォームIDごとに発行）。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'wordpress_test_cookie' => [
            'category'    => 'necessary',
            'service'     => 'WordPress',
            'description' => 'ブラウザが Cookie に対応しているかを確認するためのテスト用 Cookie です。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'wp_lang' => [
            'category'    => 'necessary',
            'service'     => 'WordPress',
            'description' => 'ログイン画面・管理画面の表示言語を保持します。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'PHPSESSID' => [
            'category'    => 'necessary',
            'service'     => 'PHP',
            'description' => 'セッション管理に使用されます。',
            'expiry'      => 'セッション',
            'domain'      => '自ドメイン',
        ],
        'cookie_consent' => [
            'category'    => 'necessary',
            'service'     => 'Cookie同意管理',
            'description' => 'ユーザーの Cookie 同意設定を保存します。このサイト独自の Cookie です。',
            'expiry'      => '1年',
            'domain'      => '自ドメイン',
        ],

        // ── パフォーマンス ────────────────────────────────────────
        '_ga' => [
            'category'    => 'performance',
            'service'     => 'Google Analytics 4',
            'description' => 'ユーザーを識別するための主要な識別子です。訪問者を区別するために使用します。',
            'expiry'      => '2年',
            'domain'      => '.example.com',
        ],
        '_ga_*' => [
            'category'    => 'performance',
            'service'     => 'Google Analytics 4',
            'description' => 'セッション状態を維持するために使用します（測定 ID ごとに作成）。',
            'expiry'      => '2年',
            'domain'      => '.example.com',
        ],
        '_gid' => [
            'category'    => 'performance',
            'service'     => 'Google Analytics（UA）',
            'description' => '24時間以内のユーザーを識別します。',
            'expiry'      => '24時間',
            'domain'      => '.example.com',
        ],
        '_gat' => [
            'category'    => 'performance',
            'service'     => 'Google Analytics（UA）',
            'description' => 'リクエスト数を制御するために使用します。',
            'expiry'      => '1分',
            'domain'      => '.example.com',
        ],
        '_clck' => [
            'category'    => 'performance',
            'service'     => 'Microsoft Clarity',
            'description' => 'ユーザーの Clarity セッションを識別します。',
            'expiry'      => '1年',
            'domain'      => '.example.com',
        ],
        '_clsk' => [
            'category'    => 'performance',
            'service'     => 'Microsoft Clarity',
            'description' => '複数のページビューを 1 つのセッションにまとめます。',
            'expiry'      => '1日',
            'domain'      => '.example.com',
        ],
        'CLID' => [
            'category'    => 'performance',
            'service'     => 'Microsoft Clarity',
            'description' => 'Clarity がユーザーを最初に確認した日時を記録します。',
            'expiry'      => '1年',
            'domain'      => '.clarity.ms',
        ],

        // ── 機能 ──────────────────────────────────────────────
        'YSC' => [
            'category'    => 'functional',
            'service'     => 'YouTube',
            'description' => '埋め込み YouTube 動画の視聴セッションを追跡します。',
            'expiry'      => 'セッション',
            'domain'      => '.youtube.com',
        ],
        'VISITOR_INFO1_LIVE' => [
            'category'    => 'functional',
            'service'     => 'YouTube',
            'description' => '帯域幅を推定するために YouTube が設定します。',
            'expiry'      => '6ヶ月',
            'domain'      => '.youtube.com',
        ],
        'VISITOR_PRIVACY_METADATA' => [
            'category'    => 'functional',
            'service'     => 'YouTube',
            'description' => 'YouTube のプライバシー設定を保存します。',
            'expiry'      => '6ヶ月',
            'domain'      => '.youtube.com',
        ],
        'GPS' => [
            'category'    => 'functional',
            'service'     => 'YouTube',
            'description' => 'モバイルデバイスの GPS 位置情報を登録します。',
            'expiry'      => '30分',
            'domain'      => '.youtube.com',
        ],
        'NID' => [
            'category'    => 'functional',
            'service'     => 'Google（Maps 等）',
            'description' => 'Google サービスでのユーザー設定（言語・検索結果数等）を保存します。',
            'expiry'      => '6ヶ月',
            'domain'      => '.google.com',
        ],

        // ── 広告 ──────────────────────────────────────────────
        '_fbp' => [
            'category'    => 'marketing',
            'service'     => 'Meta（Facebook）Pixel',
            'description' => 'Facebook 広告のターゲティングと計測に使用します。',
            'expiry'      => '3ヶ月',
            'domain'      => '.example.com',
        ],
        '_fbc' => [
            'category'    => 'marketing',
            'service'     => 'Meta（Facebook）Pixel',
            'description' => 'Facebook 広告のクリック識別子を保存します。',
            'expiry'      => '2年',
            'domain'      => '.example.com',
        ],
        '_gcl_au' => [
            'category'    => 'marketing',
            'service'     => 'Google Ads',
            'description' => 'Google Ads のコンバージョン計測に使用します。',
            'expiry'      => '3ヶ月',
            'domain'      => '.example.com',
        ],
        '_gcl_aw' => [
            'category'    => 'marketing',
            'service'     => 'Google Ads',
            'description' => 'Google 検索広告のクリック情報を保存します。',
            'expiry'      => '90日',
            'domain'      => '.example.com',
        ],
        'IDE' => [
            'category'    => 'marketing',
            'service'     => 'Google DoubleClick',
            'description' => 'リターゲティング広告の表示に使用します。',
            'expiry'      => '1年',
            'domain'      => '.doubleclick.net',
        ],
        'fr' => [
            'category'    => 'marketing',
            'service'     => 'Meta（Facebook）',
            'description' => 'ターゲット広告の配信に使用します。',
            'expiry'      => '3ヶ月',
            'domain'      => '.facebook.com',
        ],
    ];

    /**
     * カテゴリ定義（ラベル・色）
     */
    const CATEGORIES = [
        'necessary'   => ['label' => '必須',             'color' => '#198754'],
        'functional'  => ['label' => '機能',             'color' => '#0d6efd'],
        'performance' => ['label' => '分析',             'color' => '#fd7e14'],
        'marketing'   => ['label' => '広告',             'color' => '#dc3545'],
        'unknown'     => ['label' => '不明',             'color' => '#6c757d'],
    ];

    public function boot(): void
    {
        add_action('admin_menu', [$this, 'addMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_ajax_cc_scan_cookies', [$this, 'ajaxScan']);
    }

    /**
     * 管理メニュー直下にページを追加
     */
    public function addMenu(): void
    {
        add_menu_page(
            'Cookie 一覧',
            'Cookie 一覧',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render'],
            'dashicons-shield',
            81
        );
    }

    /**
     * アセット登録
     */
    public function enqueue(string $hook): void
    {
        if ($hook !== 'toplevel_page_' . self::MENU_SLUG) {
            return;
        }

        wp_enqueue_script('jquery');

        // 既知 Cookie の定義とスキャン設定を JS に渡す
        wp_add_inline_script(
            'jquery',
            'window.CookieScannerData = ' . wp_json_encode([
                'knownCookies' => self::KNOWN_COOKIES,
                'categories'   => self::CATEGORIES,
                'ajaxUrl'      => admin_url('admin-ajax.php'),
                'nonce'        => wp_create_nonce('cc_scan_cookies'),
                'maxPaths'     => self::MAX_PATHS,
            ]) . ';',
            'before'
        );
    }

    /**
     * 管理画面ページを描画
     */
    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap cc-scanner">
            <header class="cc-header">
                <h1>Cookie スキャナー</h1>
                <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener noreferrer" class="cc-button">公開サイトを開く ↗</a>
            </header>
            <hr class="wp-header-end">
            <section class="cc-panel" aria-labelledby="cc-settings-heading">
                <div class="cc-panel-head">
                    <h2 id="cc-settings-heading">スキャン設定</h2>
                </div>
                <form id="cc-scan-form">
                    <div class="cc-fields">
                        <label for="cc-scan-paths">公開ページのパス</label>
                        <textarea id="cc-scan-paths" rows="3" maxlength="2048" aria-describedby="cc-path-help" placeholder="/&#10;/contact/">/</textarea>
                        <p id="cc-path-help" class="cc-help">トップは <code>/</code>。調べたいパスを1行ずつ入力（最大<?php echo esc_html(self::MAX_PATHS); ?>件）</p>
                    </div>
                    <div class="cc-form-footer">
                        <details class="cc-scan-help">
                            <summary>確認できる範囲</summary>
                            <p>公開ページでは、ログインせずに取得したレスポンスの <code>Set-Cookie</code> を調べます。ページ内の JavaScript は実行しません。ブラウザーの確認では、この管理画面から参照できる Cookie を調べます。</p>
                        </details>
                        <div class="cc-actions">
                            <button type="button" id="cc-browser-scan" class="cc-button">現在のブラウザーを確認</button>
                            <button type="submit" class="cc-button cc-button-primary">公開ページをスキャン</button>
                        </div>
                    </div>
                </form>
            </section>
            <details class="cc-panel cc-import">
                <summary class="cc-panel-head">開発者ツールの Cookie 一覧を取り込む</summary>
                <form id="cc-import-form" class="cc-fields">
                    <label for="cc-import-cookies">Chrome の Cookie テーブル</label>
                    <textarea id="cc-import-cookies" class="cc-textarea" rows="3" maxlength="1000000" aria-describedby="cc-import-help" required></textarea>
                    <p id="cc-import-help" class="cc-help">Application → Cookies でコピーした行を貼り付けてください。値は一覧に含めず、サーバーにも送信しません。</p>
                    <div class="cc-actions">
                        <button type="submit" class="cc-button cc-button-primary">一覧に取り込む</button>
                    </div>
                    <p id="cc-import-status" class="cc-help" role="status"></p>
                </form>
            </details>
            <div class="cc-feedback">
                <p id="cc-scan-status" role="status"></p>
                <ul id="cc-scan-pages"></ul>
            </div>

            <section id="cc-scan-results" class="cc-panel" aria-labelledby="cc-results-heading" hidden>
                <div class="cc-panel-head">
                    <h2 id="cc-results-heading">実際に確認した Cookie</h2>
                    <label class="cc-filter"><input type="checkbox" id="cc-unclassified"> 未分類のみ</label>
                </div>
                <p id="cc-empty-results" hidden></p>
                <div id="cc-result-table" class="cc-table-wrap" hidden>
                    <table class="cc-table">
                        <thead><tr>
                            <th scope="col">Cookie 名</th>
                            <th scope="col">カテゴリ・用途（参考）</th>
                            <th scope="col">確認元</th>
                            <th scope="col">期限・属性</th>
                        </tr></thead>
                        <tbody id="cc-scan-rows"></tbody>
                    </table>
                </div>
            </section>

        </div>

        <style>
        .cc-scanner { max-width: 1240px; margin: 0 20px 0 0; padding: 40px 0 60px; color: #18181b; }
        .cc-scanner *, .cc-scanner *::before, .cc-scanner *::after { box-sizing: border-box; }
        .cc-header, .cc-panel-head, .cc-form-footer, .cc-actions {
            display: flex; align-items: center; flex-wrap: wrap; justify-content: space-between; gap: 8px 12px;
        }
        .cc-header { margin-bottom: 20px; }
        .cc-scanner > .notice { margin: 0 0 16px; }
        .cc-scanner .cc-header h1 { margin: 0; padding: 0; color: inherit; font-size: 1.375rem; font-weight: 700; }
        .cc-panel { background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; overflow: hidden; }
        .cc-panel-head { padding: 12px 16px; background: #fafafa; border-bottom: 1px solid #e4e4e7; }
        .cc-scanner .cc-panel-head h2 { margin: 0; font-size: .875rem; color: #3f3f46; font-weight: 650; }
        .cc-fields { padding: 14px 16px; }
        .cc-fields label { display: block; font-size: .75rem; font-weight: 600; color: #3f3f46; }
        .cc-scanner :is(#cc-scan-paths, .cc-textarea) {
            display: block; width: 100%; margin: 6px 0; padding: 8px 10px; resize: vertical;
            border: 1px solid #d4d4d8; border-radius: 7px; background: #fafafa; color: #18181b;
            font: .8125rem/1.5 ui-monospace, monospace;
        }
        .cc-scanner :is(#cc-scan-paths, .cc-textarea):focus { border-color: #52525b; box-shadow: 0 0 0 1px #52525b; outline: 0; }
        .cc-import { margin-top: 12px; }
        .cc-import summary.cc-panel-head { display: list-item; cursor: pointer; font-size: .875rem; font-weight: 600; }
        .cc-import:not([open]) summary { border-bottom: 0; }
        .cc-import .cc-actions { margin-top: 8px; }
        .cc-help, .cc-scan-help { margin: 0; color: #52525b; font-size: .75rem; line-height: 1.55; }
        .cc-form-footer { padding: 10px 16px; border-top: 1px solid #f4f4f5; }
        .cc-scan-help { max-width: 28rem; }
        .cc-scan-help summary { cursor: pointer; }
        .cc-scan-help p { margin: 6px 0 0; font-size: inherit; }
        .cc-actions { justify-content: flex-end; margin-inline-start: auto; }
        .cc-scanner .cc-button {
            display: inline-flex; align-items: center; justify-content: center; min-height: 32px;
            padding: 5px 11px; border: 1px solid #d4d4d8; border-radius: 7px; background: #fff;
            color: #3f3f46; font: inherit; font-size: .75rem; font-weight: 600; text-decoration: none; cursor: pointer;
        }
        .cc-scanner .cc-button:hover { background: #f4f4f5; color: #18181b; }
        .cc-scanner .cc-button-primary { background: #18181b; border-color: #18181b; color: #fff; }
        .cc-scanner .cc-button-primary:hover { background: #3f3f46; color: #fff; }
        .cc-scanner .cc-button:focus-visible, .cc-scan-help summary:focus-visible { outline: 2px solid #52525b; outline-offset: 2px; }
        .cc-scanner .cc-button:disabled { opacity: .55; cursor: wait; }
        .cc-feedback { margin: 16px 0; font-size: .8125rem; }
        .cc-feedback p, #cc-scan-pages { margin: 0; }
        #cc-scan-status { font-weight: 600; }
        #cc-scan-pages { list-style: none; padding: 0; }
        #cc-scan-pages:not(:empty) { margin-top: 8px; }
        #cc-scan-pages li { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: baseline; color: #52525b; overflow-wrap: anywhere; }
        .cc-page-failed { color: #9f1239; }
        .cc-filter { display: inline-flex; align-items: center; gap: 6px; font-size: .75rem; color: #3f3f46; }
        .cc-filter input { margin: 0; }
        #cc-empty-results { margin: 0; padding: 28px 16px; text-align: center; color: #52525b; }
        .cc-table-wrap { overflow-x: auto; }
        .cc-table { width: 100%; min-width: 620px; border-collapse: collapse; }
        .cc-table th {
            padding: 9px 16px; border-bottom: 1px solid #e4e4e7; background: #fafafa;
            color: #52525b; text-align: left; font-size: .6875rem; font-weight: 600; white-space: nowrap;
        }
        .cc-table td { padding: 10px 16px; border-bottom: 1px solid #f4f4f5; vertical-align: top; font-size: .8125rem; overflow-wrap: anywhere; }
        .cc-table td:first-child { width: 18%; }
        .cc-table td:nth-child(2) { width: 34%; }
        .cc-table td:nth-child(3) { width: 24%; }
        .cc-table tr:last-child td { border-bottom: 0; }
        .cc-table tbody tr:hover { background: #fafafa; }
        .cc-table code { font-size: .75rem; }
        .cc-category {
            display: inline-block; margin-inline-end: 6px; padding: 2px 6px;
            border-radius: 5px; background: #f4f4f5; color: #3f3f46; font-size: .6875rem; font-weight: 600;
        }
        .cc-category-unknown { background: #fffbeb; color: #854d0e; }
        .cc-purpose { display: block; margin-top: 4px; color: #52525b; font-size: .75rem; }
        .cc-attribute { display: inline-block; margin: 0 4px 4px 0; padding: 2px 5px; border-radius: 4px; background: #f4f4f5; font-size: .75rem; }
        @media (max-width: 782px) {
            .cc-scanner { margin-inline: 0 12px; padding-top: 24px; }
            .cc-fields, .cc-panel-head, .cc-form-footer { padding-inline: 12px; }
        }
        </style>

        <script>
        (function ($) {
            const data = window.CookieScannerData;
            if (!data) return;
            const patterns = Object.entries(data.knownCookies).map(([pattern, definition]) => [
                new RegExp('^' + pattern.split('*').map(part => part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('.*') + '$'),
                definition
            ]);
            const status = $('#cc-scan-status');
            const pages = $('#cc-scan-pages');
            const results = $('#cc-scan-results');
            const filter = $('#cc-unclassified');
            let cookies = [];

            function renderResults() {
                const rows = $('#cc-scan-rows').empty();
                const visible = cookies.filter(cookie => !filter.prop('checked') || !cookie.definition);
                for (const cookie of visible) {
                    const definition = cookie.definition;
                    const category = definition ? data.categories[definition.category].label : '未分類';
                    const purpose = $('<td>').append($('<span>', { class: 'cc-category' }).text(category));
                    if (definition) {
                        purpose.append($('<strong>').text(definition.service), $('<span>', { class: 'cc-purpose' }).text(definition.description));
                    } else {
                        purpose.find('.cc-category').addClass('cc-category-unknown');
                    }
                    const attributes = $('<td>');
                    if (cookie.attributes) {
                        for (const attribute of cookie.attributes) {
                            attributes.append($('<span>', { class: 'cc-attribute' }).text(attribute));
                        }
                    } else {
                        attributes.text('確認対象外');
                    }
                    $('<tr>').append(
                        $('<td>').append($('<code>').text(cookie.name)),
                        purpose,
                        $('<td>').append($('<code>').text(cookie.url)),
                        attributes
                    ).appendTo(rows);
                }

                $('#cc-result-table').prop('hidden', visible.length === 0);
                $('#cc-empty-results').prop('hidden', visible.length > 0).text(
                    cookies.length ? '未分類の Cookie はありません。' : 'Cookie は検出されませんでした。'
                );
                results.prop('hidden', false);
            }

            function showCookies(found) {
                cookies = found.map(cookie => ({
                    ...cookie,
                    definition: patterns.find(([pattern]) => pattern.test(cookie.name))?.[1]
                }));
                const unknown = cookies.filter(cookie => !cookie.definition).length;
                filter.prop('checked', false);
                renderResults();
                return cookies.length + '件検出（未分類 ' + unknown + '件）';
            }

            filter.on('change', renderResults);

            $('#cc-scan-form').on('submit', async function (event) {
                event.preventDefault();
                const paths = [...new Set($('#cc-scan-paths').val().split(/\r?\n/).map(path => path.trim()).filter(Boolean))];
                if (!paths.length || paths.length > data.maxPaths) {
                    status.text('公開ページのパスを1〜' + data.maxPaths + '件入力してください。');
                    return;
                }

                const buttons = $(this).find('button').add('#cc-import-form button').prop('disabled', true);
                pages.empty();
                results.prop('hidden', true);
                status.text('公開ページをスキャン中…');
                try {
                    const response = await $.post(data.ajaxUrl, {
                        action: 'cc_scan_cookies',
                        nonce: data.nonce,
                        paths: paths.join('\n')
                    });
                    if (!response.success) {
                        status.text('スキャンに失敗しました。');
                        return;
                    }

                    const scanned = response.data.pages;
                    for (const page of scanned) {
                        $('<li>').append(
                            $('<code>').text(page.url),
                            $('<span>', { class: page.ok ? '' : 'cc-page-failed' }).text(page.status)
                        ).appendTo(pages);
                    }
                    const successful = scanned.filter(page => page.ok).length;
                    if (!successful) {
                        status.text('公開ページを確認できませんでした。各ページの結果を確認してください。');
                        return;
                    }
                    status.text(successful + '/' + scanned.length + 'ページを確認。' + showCookies(scanned.flatMap(page => page.cookies)));
                } catch (error) {
                    status.text(error.responseJSON?.data?.message || '通信に失敗しました。画面を再読み込みしてから再実行してください。');
                } finally {
                    buttons.prop('disabled', false);
                }
            });

            $('#cc-browser-scan').on('click', function () {
                pages.empty();
                const names = new Set(document.cookie.split(';').map(pair => pair.split('=', 1)[0].trim()).filter(Boolean));
                status.text('現在のブラウザー — ' + showCookies([...names].map(name => ({
                    name,
                    url: window.location.pathname
                }))));
            });

            $('#cc-import-form').on('submit', function (event) {
                event.preventDefault();
                const input = $('#cc-import-cookies');
                const lines = input.val().split(/\r?\n/);
                input.val('');
                const imported = [];
                for (const line of lines) {
                    const [rawName, , rawDomain, rawPath, rawExpiry, , httpOnly, secure, sameSite] = line.split('\t');
                    const name = rawName.trim();
                    const domain = rawDomain?.trim() || '';
                    const path = rawPath?.trim() || '';
                    if (!/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/.test(name)
                        || !/^\.?[a-z0-9][a-z0-9.:-]*$/i.test(domain) || !path.startsWith('/')) {
                        continue;
                    }
                    const attributes = [];
                    const expiry = rawExpiry?.trim();
                    if (expiry) attributes.push(expiry === 'Session' || expiry === 'セッション' ? 'セッション' : 'Expires=' + expiry);
                    if (httpOnly?.trim() === '✓') attributes.push('HttpOnly');
                    if (secure?.trim() === '✓') attributes.push('Secure');
                    const policy = sameSite?.trim();
                    if (policy && /^(None|Lax|Strict)$/i.test(policy)) attributes.push('SameSite=' + policy);
                    imported.push({ name, url: domain + path, attributes });
                }

                const feedback = $('#cc-import-status');
                if (!imported.length) {
                    feedback.text('Cookie の行を読み取れませんでした。Chrome の Cookie テーブルから行をコピーしてください。');
                    return;
                }
                feedback.empty();
                pages.empty();
                status.text('開発者ツールの一覧 — ' + showCookies(imported));
            });
        })(jQuery);
        </script>
        <?php
    }

    /**
     * ログイン情報を使わず、自サイトの公開ページが返す Cookie を確認する。
     */
    public function ajaxScan(): void
    {
        check_ajax_referer('cc_scan_cookies', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => '権限がありません。'], 403);
        }

        $input = $_POST['paths'] ?? '';
        if (!is_string($input) || strlen($input) > 2048) {
            wp_send_json_error(['message' => '公開ページのパスを確認してください。'], 400);
        }

        $paths = array_unique(array_filter(
            array_map('trim', preg_split('/\R/', wp_unslash($input))),
            static fn(string $path): bool => $path !== ''
        ));
        if (!$paths || count($paths) > self::MAX_PATHS) {
            wp_send_json_error(['message' => '公開ページのパスを1〜' . self::MAX_PATHS . '件入力してください。'], 400);
        }

        $pages = [];
        foreach ($paths as $path) {
            $decoded = rawurldecode($path);
            if (!preg_match('~^/(?!/)[^?#\\\\\x00-\x20\x7f]*$~D', $path)
                || !preg_match('~^/(?!/)[^?#%\\\\\x00-\x1f\x7f]*$~D', $decoded)
                || preg_match('~(?:^|/)\.{1,2}(?:/|$)|^/(?:wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-cron\.php)(?:/|$)~i', $decoded)) {
                $pages[] = ['url' => $path, 'status' => '公開ページのパスを指定してください。', 'ok' => false, 'cookies' => []];
                continue;
            }

            $pages[] = $this->scanPage(home_url($path));
        }

        wp_send_json_success(['pages' => $pages]);
    }

    /**
     * 指定ページのレスポンスだけを確認し、転送先へのアクセスは行わない。
     */
    private function scanPage(string $url): array
    {
        $response = wp_safe_remote_get($url, [
            'timeout' => 4,
            'redirection' => 0,
            'limit_response_size' => 65536,
        ]);
        if (is_wp_error($response)) {
            return ['url' => $url, 'status' => 'ページを取得できませんでした。', 'ok' => false, 'cookies' => []];
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $ok = $code >= 200 && $code < 300;
        $cookies = [];
        if ($ok) {
            foreach ((array) wp_remote_retrieve_header($response, 'set-cookie') as $header) {
                $cookie = $this->describeCookie($header, $url);
                if ($cookie !== null) {
                    $cookies[] = $cookie;
                }
            }
        }

        $status = 'HTTP ' . $code;
        if ($ok) {
            $status .= ' / Cookie ' . count($cookies) . '件';
        } elseif ($code >= 300 && $code < 400) {
            $status .= ' / リダイレクト先のパスを指定してください。';
        }

        return compact('url', 'status', 'ok', 'cookies');
    }

    /**
     * Set-Cookie の値を破棄し、Cookie 名と確認用の属性だけを返す。
     */
    private function describeCookie(string $header, string $url): ?array
    {
        $parts = explode(';', $header);
        $pair = explode('=', trim(array_shift($parts)), 2);
        $name = $pair[0];
        if (count($pair) !== 2 || !preg_match('/^[!#$%&\x27*+.^_`|~0-9A-Za-z-]+$/D', $name)) {
            return null;
        }

        $attributes = [];
        $labels = ['expires' => 'Expires', 'max-age' => 'Max-Age', 'domain' => 'Domain', 'path' => 'Path', 'samesite' => 'SameSite'];
        $hasExpiry = false;
        foreach ($parts as $part) {
            [$attribute, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            $attribute = strtolower(trim($attribute));
            if ($value !== null && isset($labels[$attribute])) {
                $attributes[] = $labels[$attribute] . '=' . trim($value);
                $hasExpiry = $hasExpiry || in_array($attribute, ['expires', 'max-age'], true);
            } elseif (in_array($attribute, ['secure', 'httponly', 'partitioned'], true)) {
                $attributes[] = ['secure' => 'Secure', 'httponly' => 'HttpOnly', 'partitioned' => 'Partitioned'][$attribute];
            }
        }
        if (!$hasExpiry) {
            array_unshift($attributes, 'セッション');
        }

        return compact('name', 'url', 'attributes');
    }
}
