<?php

declare(strict_types=1);

namespace App\Services\Xml;

/**---------------------------------------------
 * WordPress WXR (WordPress eXtended RSS) パーサー
 * ---------------------------------------------
 * WordPress エクスポートXMLを読み込み、投稿・添付ファイル情報を
 * 構造化した配列として返す。
 * 名前空間URIはファイル内の宣言から動的に取得するため、
 * WXR 1.1 / 1.2 どちらでも動作する。
 *
 * 使用例:
 *   $parser = new WxrParser('/path/to/export.xml');
 *   $items  = $parser->getItems();              // 全 item
 *   $posts  = $parser->getPostsByType('post');  // 投稿のみ
 */
class WxrParser
{
  private readonly \SimpleXMLElement $xml;

  /** @var array<string, string> ファイルから検出した名前空間マップ */
  private readonly array $ns;

  public function __construct(string $file_path)
  {
    if (!\file_exists($file_path)) {
      throw new \InvalidArgumentException("ファイルが見つかりません: {$file_path}");
    }

    $prev = \libxml_use_internal_errors(true);
    $xml  = \simplexml_load_file($file_path);
    \libxml_use_internal_errors($prev);

    if ($xml === false) {
      $errors = \libxml_get_errors();
      $msg    = !empty($errors) ? $errors[0]->message : '不明なエラー';
      throw new \RuntimeException("XMLの解析に失敗しました: {$msg}");
    }

    $this->xml = $xml;

    // ファイルに実際に宣言されている名前空間を取得する（バージョン差異を吸収）
    $all_ns   = $xml->getNamespaces(recursive: true);
    $this->ns = [
      'wp'      => $all_ns['wp']      ?? 'http://wordpress.org/export/1.2/',
      'content' => $all_ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/',
      'excerpt' => $all_ns['excerpt'] ?? 'http://wordpress.org/export/1.2/excerpt/',
      'dc'      => $all_ns['dc']      ?? 'http://purl.org/dc/elements/1.1/',
    ];
  }

  /**
   * 全 item を構造化配列で返す
   *
   * @return array<int, array<string, mixed>>
   */
  public function getItems(): array
  {
    $items = [];

    foreach ($this->xml->channel->item as $item) {
      $items[] = $this->parseItem($item);
    }

    return $items;
  }

  /**
   * 指定した投稿タイプの item のみ返す
   *
   * @return array<int, array<string, mixed>>
   */
  public function getPostsByType(string $post_type): array
  {
    return \array_values(
      \array_filter(
        $this->getItems(),
        fn(array $item): bool => $item['post_type'] === $post_type
      )
    );
  }

  /**
   * WXR に含まれる投稿タイプ一覧を返す（重複なし）
   *
   * @return string[]
   */
  public function getPostTypes(): array
  {
    $types = \array_map(
      fn(array $item): string => $item['post_type'],
      $this->getItems()
    );

    return \array_values(\array_unique($types));
  }

  /**
   * 検出された名前空間マップを返す（デバッグ用）
   *
   * @return array<string, string>
   */
  public function getDetectedNamespaces(): array
  {
    return $this->ns;
  }

  /**
   * サイトのベースURLを返す
   */
  public function getBaseUrl(): string
  {
    $wp = $this->xml->channel->children($this->ns['wp']);

    return (string) ($wp->base_site_url ?? '');
  }

  /**
   * SimpleXMLElement の item を配列に変換する
   *
   * WXR は post_status を <wp:status> として出力する（<wp:post_status> ではない）。
   *
   * @return array<string, mixed>
   */
  private function parseItem(\SimpleXMLElement $item): array
  {
    $wp      = $item->children($this->ns['wp']);
    $content = $item->children($this->ns['content']);
    $excerpt = $item->children($this->ns['excerpt']);
    $dc      = $item->children($this->ns['dc']);

    // カテゴリー・タグ
    $categories = [];
    foreach ($item->category as $cat) {
      $domain   = (string) ($cat->attributes()['domain'] ?? '');
      $nicename = (string) ($cat->attributes()['nicename'] ?? '');
      $name     = (string) $cat;

      $categories[] = [
        'domain'   => $domain,
        'nicename' => \urldecode($nicename),
        'name'     => $name,
      ];
    }

    // postmeta
    $postmeta = [];
    foreach ($wp->postmeta as $meta) {
      $key            = (string) $meta->meta_key;
      $postmeta[$key] = (string) $meta->meta_value;
    }

    return [
      'post_id'        => (int) (string) $wp->post_id,
      'post_type'      => (string) $wp->post_type,
      // WXR は wp:post_status ではなく wp:status でエクスポートする
      'post_status'    => (string) $wp->status,
      'post_name'      => \urldecode((string) $wp->post_name),
      'post_parent'    => (int) (string) $wp->post_parent,
      'menu_order'     => (int) (string) $wp->menu_order,
      'post_title'     => (string) $item->title,
      'link'           => (string) $item->link,
      'post_date'      => (string) $wp->post_date,
      'post_date_gmt'  => (string) $wp->post_date_gmt,
      'post_modified'  => (string) $wp->post_modified,
      'creator'        => (string) $dc->creator,
      'post_content'   => (string) $content->encoded,
      'excerpt'        => (string) $excerpt->encoded,
      'attachment_url' => (string) ($wp->attachment_url ?? ''),
      'categories'     => $categories,
      'postmeta'       => $postmeta,
    ];
  }
}
