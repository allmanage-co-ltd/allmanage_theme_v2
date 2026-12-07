<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Services\Config;
use App\Services\Csv\CsvWriter;
use App\Services\Xml\WxrParser;
use App\Services\Xml\WxrToCsvConverter;
use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * WXR → CSV 変換フッククラス
 * ---------------------------------------------
 * 管理画面から XML ファイルをアップロードし、CSV としてダウンロードする。
 *
 * POSTパラメータ:
 *   xml_to_csv_convert  : 存在すれば変換を実行
 *   xml_post_type       : 対象投稿タイプ（例: post）
 *   xml_category_format : 'name' | 'slug'
 *   xml_include_attachments : '1' で attachment 行も含める
 *   xml_filename        : 出力ファイル名（拡張子なし）
 *
 * アップロードファイル:
 *   xml_file            : .xml ファイル
 */
class ConvertXmlToCsvHook implements BootableWpHookInterface
{
  public function boot(): void
  {
    add_action('init', $this->handle(...), 20);
    // 画像置換済みCSVダウンロード用エンドポイント
    add_action('wp_ajax_xml_csv_download', $this->handleDownload(...));
  }

  private function handle(): void
  {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
      return;
    }

    if (!isset($_POST['xml_to_csv_convert'])) {
      return;
    }

    if (!current_user_can('edit_others_posts')) {
      wp_die('権限がありません', 403);
    }

    // nonce 検証
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['_xml_to_csv_nonce'] ?? '')), 'xml_to_csv_convert')) {
      wp_die('セキュリティトークンが無効です', 403);
    }

    $this->process();
  }

  /**
   * ファイルを受け取り、変換してCSVダウンロードを行う
   */
  private function process(): never
  {
    try {
      $upload = $_FILES['xml_file'] ?? null;

      if (
        $upload === null ||
        !isset($upload['tmp_name'], $upload['name']) ||
        ($upload['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK
      ) {
        throw new \RuntimeException('ファイルのアップロードに失敗しました');
      }

      // 拡張子を検証する
      // wp_check_filetype_and_ext は finfo 未インストール環境で ext: false を返すため
      // ファイル名から直接取得したスラッグをフォールバックとして使う
      $check   = \wp_check_filetype_and_ext($upload['tmp_name'], $upload['name']);
      $ext_raw = ($check['ext'] !== false && $check['ext'] !== '')
        ? $check['ext']
        : \pathinfo($upload['name'], \PATHINFO_EXTENSION);
      $ext     = \strtolower((string) $ext_raw);

      if ($ext !== 'xml') {
        throw new \RuntimeException('XML ファイル（.xml）をアップロードしてください');
      }

      // sanitize_key でサニタイズした値を使う
      // ホワイトリストにない投稿タイプ（post / page 等）も受け入れるため
      $allowed_types = $this->getAllowedPostTypes();
      $post_type     = \sanitize_key(\sanitize_text_field(\wp_unslash($_POST['xml_post_type'] ?? '')));
      if ($post_type === '') {
        $post_type = $allowed_types[0] ?? 'post';
      }

      $cat_raw    = \sanitize_text_field(\wp_unslash($_POST['xml_category_format'] ?? 'name'));
      $cat_format = \in_array($cat_raw, ['name', 'slug'], true) ? $cat_raw : 'name';

      $include_att = ($_POST['xml_include_attachments'] ?? '0') === '1';

      $raw_name = \sanitize_file_name(\trim($_POST['xml_filename'] ?? ''));
      $filename = $raw_name !== '' ? $raw_name : 'wxr_' . \date('YmdHis');

      // ドメイン置換パラメータ
      $old_domain   = \esc_url_raw(\trim(\wp_unslash($_POST['xml_old_domain'] ?? '')));
      $new_domain   = \esc_url_raw(\trim(\wp_unslash($_POST['xml_new_domain'] ?? '')));
      $import_media = ($_POST['xml_import_media'] ?? '0') === '1';

      // ドメイン末尾スラッシュを統一する
      $old_domain = \rtrim($old_domain, '/');
      $new_domain = \rtrim($new_domain, '/');

      $parser = new WxrParser($upload['tmp_name']);

      $items     = $parser->getItems();

      // 画像インポートモードの場合、旧URLと置換後URLのペアを事前に作る
      // - download_url: 旧ドメインURL（実際にダウンロードする）
      // - csv_url: 新ドメイン置換済みURL（CSV内に存在するキー、url_mapのキーになる）
      if ($import_media && $old_domain !== '' && $new_domain !== '') {
        $rows_orig = (new WxrToCsvConverter(
          items: $items,
          post_type: $post_type,
          category_format: $cat_format,
          include_attachments: $include_att,
        ))->convert();
        $old_urls   = $this->extractImageUrls($rows_orig, $old_domain);
        $image_urls = \array_map(fn(string $u): array => [
          'download_url' => $u,
          'csv_url'      => \str_replace($old_domain, $new_domain, $u),
        ], $old_urls);
      }

      $converter = new WxrToCsvConverter(
        items: $items,
        post_type: $post_type,
        category_format: $cat_format,
        include_attachments: $include_att,
        old_domain: $old_domain,
        new_domain: $new_domain,
      );

      $rows = $converter->convert();

      // 画像インポートが必要な場合は Transient に保存してトークンを返す
      if ($import_media && $old_domain !== '' && $new_domain !== '') {
        $token = \wp_generate_uuid4();

        $image_map = $image_urls ?? [];

        \set_transient('xml_csv_' . $token, [
          'rows'      => $rows,
          'filename'  => $filename,
          'url_map'   => [],
          'image_map' => $image_map,  // {download_url, csv_url} ペア配列（SSRFホワイトリスト兼用）
        ], XmlMediaImportHook::TRANSIENT_TTL);

        // JSON でトークンとダウンロードURL配列を返す（フロントで受け取る）
        while (\ob_get_level() > 0) {
          \ob_end_clean();
        }
        \header('Content-Type: application/json; charset=UTF-8');
        echo \json_encode([
          'mode'       => 'media_import',
          'token'      => $token,
          'image_urls' => \array_column($image_map, 'download_url'),
          'filename'   => $filename,
        ]);
        exit;
      }

      // 画像インポートなし：そのままCSVダウンロード
      while (\ob_get_level() > 0) {
        \ob_end_clean();
      }

      \header('Content-Type: text/csv; charset=UTF-8');
      \header("Content-Disposition: attachment; filename={$filename}.csv");

      (new CsvWriter(withBom: true))->execute(
        (static function () use ($rows): \Generator {
          yield from $rows;
        })()
      );

      exit;
    } catch (\Throwable $e) {
      wp_die(\esc_html($e->getMessage()), 'XML変換エラー', ['back_link' => true]);
      exit;
    }
  }

  /**
   * exporter + importer に登録された投稿タイプ一覧を重複排除して返す
   *
   * @return string[]
   */
  private function getAllowedPostTypes(): array
  {
    $types = [];

    foreach (\array_merge(
      Config::get('cms.option_pages.csv-in-exporter.exporter', []),
      Config::get('cms.option_pages.csv-in-exporter.importer', [])
    ) as $class) {
      if (\is_string($class) && \method_exists($class, 'postType')) {
        $types[] = $class::postType();
      }
    }

    return \array_values(\array_unique($types));
  }


  /**
   * CSV行配列から画像URLを抽出して返す（重複排除）
   *
   * post_thumbnail 列と post_content 列内の img src を対象とする。
   *
   * @param  array<int, array<int, string>> $rows
   * @param  string $domain このドメインを含むURLのみ対象
   * @return string[]
   */
  private function extractImageUrls(array $rows, string $domain): array
  {
    $image_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    $urls      = [];

    // str_contains による部分一致は evil-new.example.com のようなホスト名でバイパスできるため
    // wp_parse_url でホスト名を正規化して完全一致で比較する
    $allowed_host = \strtolower(\rtrim(\wp_parse_url($domain, \PHP_URL_HOST) ?? '', '.'));
    if ($allowed_host === '') {
      return [];
    }

    // ヘッダー行のカラム位置を取得する
    $header        = $rows[0] ?? [];
    $thumbnail_col = \array_search('post_thumbnail', $header, true);
    $content_col   = \array_search('post_content', $header, true);

    foreach (\array_slice($rows, 1) as $row) {
      // post_thumbnail
      if ($thumbnail_col !== false) {
        $url = $row[$thumbnail_col] ?? '';
        if ($url !== '' && $this->isSameHost($url, $allowed_host)) {
          $urls[] = $url;
        }
      }

      // post_content 内の URL を正規表現で抽出する
      if ($content_col !== false) {
        $content = $row[$content_col] ?? '';
        \preg_match_all('/https?:\/\/[^\s"\'<>]+/i', $content, $matches);
        foreach ($matches[0] as $url) {
          $ext = \strtolower(\pathinfo(\wp_parse_url($url, \PHP_URL_PATH) ?? '', \PATHINFO_EXTENSION));
          if (\in_array($ext, $image_ext, true) && $this->isSameHost($url, $allowed_host)) {
            $urls[] = $url;
          }
        }
      }
    }

    return \array_values(\array_unique($urls));
  }

  /**
   * URLのホスト名を正規化して $allowed_host と完全一致するか検証する
   */
  private function isSameHost(string $url, string $allowed_host): bool
  {
    $host = \strtolower(\rtrim(\wp_parse_url($url, \PHP_URL_HOST) ?? '', '.'));
    return $host !== '' && $host === $allowed_host;
  }

  /**
   * 画像置換済みCSVをダウンロードする Ajax ハンドラ
   */
  private function handleDownload(): never
  {
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['nonce'] ?? '')), XmlMediaImportHook::NONCE_ACTION)) {
      \wp_send_json_error(['message' => 'nonce エラー'], 403);
    }

    if (!current_user_can('edit_others_posts')) {
      \wp_send_json_error(['message' => '権限がありません'], 403);
    }

    $dl_token = \sanitize_text_field(\wp_unslash($_POST['dl_token'] ?? ''));
    if ($dl_token === '') {
      \wp_send_json_error(['message' => 'パラメータが不正です']);
    }

    $data = \get_transient('xml_csv_dl_' . $dl_token);
    if ($data === false) {
      \wp_send_json_error(['message' => 'ダウンロードリンクの有効期限が切れています。再度変換してください。']);
    }

    $rows     = $data['rows'] ?? [];
    $filename = $data['filename'] ?? 'wxr_converted';

    // ダウンロード後もトランジェントを残す（ページ遷移まで再DL・ロールバック可能にするため）
    // トランジェントの削除はロールバック時か自然期限切れに任せる

    while (\ob_get_level() > 0) {
      \ob_end_clean();
    }

    \header('Content-Type: text/csv; charset=UTF-8');
    \header("Content-Disposition: attachment; filename={$filename}_media.csv");

    (new CsvWriter(withBom: true))->execute(
      (static function () use ($rows): \Generator {
        yield from $rows;
      })()
    );

    exit;
  }

  /** リクエストパラメータ名 */
  public static function convertParam(): string
  {
    return 'xml_to_csv_convert';
  }

  public static function nonceAction(): string
  {
    return 'xml_to_csv_convert';
  }

  public static function nonceName(): string
  {
    return '_xml_to_csv_nonce';
  }
}
