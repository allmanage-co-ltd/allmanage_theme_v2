<?php

declare(strict_types=1);

namespace App\Services\Xml;

/**---------------------------------------------
 * WXR → CSV 変換クラス
 * ---------------------------------------------
 * WxrParser が返した item 配列を CSV 行配列（ヘッダー行 + データ行）に変換する。
 *
 * オプション:
 *   - post_type          : 対象とする投稿タイプ（'post', 'page' 等）
 *   - category_format    : 'name'（表示名）| 'slug'（スラッグ）
 *   - category_column    : CSVのカテゴリー列名（インポート側に合わせる）
 *   - include_attachments: true = attachment タイプも含める
 *   - old_domain         : 置換元ドメイン（例: https://old.example.com）
 *   - new_domain         : 置換先ドメイン（例: https://new.example.com）
 *
 * 使用例:
 *   $converter = new WxrToCsvConverter(
 *     items: $items,
 *     post_type: 'post',
 *     old_domain: 'https://old.example.com',
 *     new_domain: 'https://new.example.com',
 *   );
 *   [$header, ...$rows] = $converter->convert();
 */
class WxrToCsvConverter
{
  /** @param array<int, array<string, mixed>> $items */
  public function __construct(
    private readonly array $items,
    private readonly string $post_type = 'post',
    private readonly string $category_format = 'name',
    private readonly string $category_column = 'category',
    private readonly bool $include_attachments = false,
    private readonly string $old_domain = '',
    private readonly string $new_domain = '',
  ) {}

  /**
   * ヘッダー行 + データ行の配列を返す
   *
   * @return array<int, array<int, string>>
   */
  public function convert(): array
  {
    $rows = [$this->buildHeader()];

    // attachment の URL を post_id → url で引けるようにインデックス化する
    $attachment_map = $this->buildAttachmentMap();

    foreach ($this->items as $item) {
      if (!$this->shouldInclude($item)) {
        continue;
      }

      $rows[] = $this->buildRow($item, $attachment_map);
    }

    return $rows;
  }

  /**
   * ヘッダー行（CsvColumnEnum の値に準拠し、カテゴリーは外部から指定）
   *
   * @return string[]
   */
  private function buildHeader(): array
  {
    return [
      'post_id',
      'post_status',
      'post_title',
      'post_content',
      'post_date',
      'post_thumbnail',
      $this->category_column,
      'post_name',
      'post_parent',
      'menu_order',
    ];
  }

  /**
   * 1行分のデータ配列を返す
   *
   * @param array<string, mixed> $item
   * @param array<int, string>   $attachment_map  post_id → attachment_url
   * @return string[]
   */
  private function buildRow(array $item, array $attachment_map): array
  {
    $thumbnail = $this->resolveAttachmentUrl((int) $item['post_id'], $attachment_map);

    return [
      (string) $item['post_id'],
      (string) $item['post_status'],
      (string) $item['post_title'],
      $this->replaceDomain((string) $item['post_content']),
      (string) $item['post_date'],
      $this->replaceDomain($thumbnail),
      $this->formatCategories((array) $item['categories']),
      (string) $item['post_name'],
      (string) $item['post_parent'],
      (string) $item['menu_order'],
    ];
  }

  /**
   * 対象 item かどうかを判定する
   *
   * @param array<string, mixed> $item
   */
  private function shouldInclude(array $item): bool
  {
    $type = (string) $item['post_type'];

    // attachment を含めるオプションが有効な場合は attachment も通す
    if ($this->include_attachments && $type === 'attachment') {
      return true;
    }

    return $type === $this->post_type;
  }

  /**
   * post_id に紐づく最初の attachment URL を返す
   *
   * @param array<int, string> $attachment_map
   */
  private function resolveAttachmentUrl(int $post_id, array $attachment_map): string
  {
    return $attachment_map[$post_id] ?? '';
  }

  /**
   * 旧ドメインを新ドメインに置換する
   */
  private function replaceDomain(string $text): string
  {
    if ($this->old_domain === '' || $this->new_domain === '' || $this->old_domain === $this->new_domain) {
      return $text;
    }

    return \str_replace($this->old_domain, $this->new_domain, $text);
  }

  /**
   * カテゴリー配列を設定に従って文字列にまとめる（複数はカンマ区切り）
   *
   * @param array<int, array<string, string>> $categories
   */
  private function formatCategories(array $categories): string
  {
    $values = [];

    foreach ($categories as $cat) {
      // category ドメインのみ対象（tag 等は除外）
      if (($cat['domain'] ?? '') !== 'category') {
        continue;
      }

      $values[] = $this->category_format === 'slug'
        ? ($cat['nicename'] ?? '')
        : ($cat['name'] ?? '');
    }

    return \implode(',', \array_filter($values));
  }

  /**
   * 親 post_id → attachment_url のマップを構築する
   *
   * WXR では attachment item の post_parent が投稿の post_id に対応する。
   * 1投稿に複数の attachment がある場合は最初のものを採用する。
   *
   * @return array<int, string>
   */
  private function buildAttachmentMap(): array
  {
    $map = [];

    foreach ($this->items as $item) {
      if ((string) $item['post_type'] !== 'attachment') {
        continue;
      }

      $parent_id = (int) $item['post_parent'];
      $url       = (string) $item['attachment_url'];

      // 先に登録されたものを優先する（最初の attachment = サムネイルに近い）
      if ($parent_id > 0 && $url !== '' && !isset($map[$parent_id])) {
        $map[$parent_id] = $url;
      }
    }

    return $map;
  }
}
