<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Interfaces\BootableWpHookInterface;

/**---------------------------------------------
 * WXR 画像インポート Ajax フック
 * ---------------------------------------------
 * XML→CSV 変換時に画像URLを1枚ずつダウンロードしてメディアライブラリに登録し、
 * 新URLを返す。フロントエンドから順番に呼ばれる非同期処理用エンドポイント。
 *
 * Transient キー: xml_csv_{token}
 *   - rows: CSV行配列
 *   - filename: 出力ファイル名
 *   - image_urls: 処理対象の画像URL配列
 *   - url_map: 旧URL → 新URL のマッピング（処理済み分が順次追記される）
 */
class XmlMediaImportHook implements BootableWpHookInterface
{
  /** Ajax アクション名 */
  public const ACTION_IMPORT          = 'xml_media_import_one';
  public const ACTION_FINISH          = 'xml_media_import_finish';
  public const ACTION_ROLLBACK        = 'xml_media_import_rollback';
  public const ACTION_HISTORY_DELETE  = 'xml_media_import_history_delete';
  public const NONCE_ACTION           = 'xml_media_import';
  public const TRANSIENT_TTL          = 3600; // 1時間
  public const HISTORY_OPTION_KEY     = 'xml_media_import_history';
  public const HISTORY_MAX            = 3; // 最大保持件数

  public function boot(): void
  {
    add_action('wp_ajax_' . self::ACTION_IMPORT,         $this->handleImportOne(...));
    add_action('wp_ajax_' . self::ACTION_FINISH,         $this->handleFinish(...));
    add_action('wp_ajax_' . self::ACTION_ROLLBACK,       $this->handleRollback(...));
    add_action('wp_ajax_' . self::ACTION_HISTORY_DELETE, $this->handleHistoryDelete(...));
  }

  /**
   * 画像を1枚ダウンロードしてメディア登録し、新URLを返す
   */
  private function handleImportOne(): never
  {
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['nonce'] ?? '')), self::NONCE_ACTION)) {
      \wp_send_json_error(['message' => 'nonce エラー'], 403);
    }

    if (!current_user_can('upload_files')) {
      \wp_send_json_error(['message' => '権限がありません'], 403);
    }

    $token   = \sanitize_text_field(\wp_unslash($_POST['token'] ?? ''));
    $old_url = \esc_url_raw(\wp_unslash($_POST['url'] ?? ''));

    if ($token === '' || $old_url === '') {
      \wp_send_json_error(['message' => 'パラメータが不正です']);
    }

    $data = \get_transient('xml_csv_' . $token);
    if ($data === false) {
      \wp_send_json_error(['message' => 'セッションが切れています。再度変換してください。']);
    }

    // SSRF対策: image_map からダウンロードURLを照合し、対応するcsv_urlを取得する
    // フロントから任意URLを送れないよう、process() 時点で確定したURLのみ許可する
    $image_map = $data['image_map'] ?? [];
    $csv_url   = null;
    foreach ($image_map as $pair) {
      if (($pair['download_url'] ?? '') === $old_url) {
        $csv_url = $pair['csv_url'];
        break;
      }
    }
    if ($csv_url === null) {
      \wp_send_json_error(['message' => '許可されていないURLです。']);
    }

    // 既に処理済みならスキップ（csv_url をキーに確認）
    if (isset($data['url_map'][$csv_url])) {
      \wp_send_json_success(['new_url' => $data['url_map'][$csv_url], 'skipped' => true]);
    }

    // wp_safe_remote_get はループバック・プライベート・リンクローカルアドレスを拒否する
    $response = \wp_safe_remote_get($old_url, ['timeout' => 30, 'redirection' => 0]);

    if (\is_wp_error($response)) {
      \wp_send_json_error(['message' => 'ダウンロード失敗: ' . $response->get_error_message()]);
    }

    $body = \wp_remote_retrieve_body($response);
    if ($body === '') {
      \wp_send_json_error(['message' => 'ダウンロード失敗: 空レスポンス']);
    }

    // 一時ファイルに書き込む
    $tmp = \wp_tempnam(\basename($old_url));
    \file_put_contents($tmp, $body);

    // require_once で必要な WP 関数を読み込む
    require_once \ABSPATH . 'wp-admin/includes/image.php';
    require_once \ABSPATH . 'wp-admin/includes/file.php';
    require_once \ABSPATH . 'wp-admin/includes/media.php';

    $file_array = [
      'name'     => \basename(\parse_url($old_url, \PHP_URL_PATH) ?: \basename($old_url)),
      'tmp_name' => $tmp,
    ];

    $attachment_id = \media_handle_sideload($file_array, 0);

    if (\is_wp_error($attachment_id)) {
      @\unlink($tmp);
      \wp_send_json_error(['message' => 'メディア登録失敗: ' . $attachment_id->get_error_message()]);
    }

    $new_url = \wp_get_attachment_url($attachment_id);
    if ($new_url === false) {
      \wp_send_json_error(['message' => 'URL取得失敗']);
    }

    // url_map を更新して保存する
    // キーはCSV内に存在するcsv_url（新ドメイン置換済み）、エンコード・デコード両形式を登録する
    $data['url_map'][$this->normalizeUrl($csv_url, false)] = $new_url;
    $data['url_map'][$this->normalizeUrl($csv_url, true)]  = $new_url;
    // ロールバック用に attachment_id を蓄積する
    $data['attachment_ids'][] = $attachment_id;
    \set_transient('xml_csv_' . $token, $data, self::TRANSIENT_TTL);

    \wp_send_json_success(['new_url' => $new_url]);
  }

  /**
   * 全画像処理完了後、url_map を使ってCSVを更新しダウンロードURLを返す
   */
  private function handleFinish(): never
  {
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['nonce'] ?? '')), self::NONCE_ACTION)) {
      \wp_send_json_error(['message' => 'nonce エラー'], 403);
    }

    if (!current_user_can('upload_files')) {
      \wp_send_json_error(['message' => '権限がありません'], 403);
    }

    $token = \sanitize_text_field(\wp_unslash($_POST['token'] ?? ''));
    if ($token === '') {
      \wp_send_json_error(['message' => 'パラメータが不正です']);
    }

    $data = \get_transient('xml_csv_' . $token);
    if ($data === false) {
      \wp_send_json_error(['message' => 'セッションが切れています。']);
    }

    $rows    = $data['rows'] ?? [];
    $url_map = $data['url_map'] ?? [];

    // url_map を使って全行のURLを置換する
    $updated_rows = [];
    foreach ($rows as $i => $row) {
      if ($i === 0) {
        $updated_rows[] = $row; // ヘッダー行はそのまま
        continue;
      }
      $updated_rows[] = \array_map(
        fn(string $cell): string => \strtr($cell, $url_map),
        $row
      );
    }

    // 更新済みCSVと attachment_ids を Transient に保存してダウンロードトークンを返す
    $dl_token       = \wp_generate_uuid4();
    $filename       = $data['filename'] ?? 'wxr_converted';
    $attachment_ids = $data['attachment_ids'] ?? [];

    \set_transient('xml_csv_dl_' . $dl_token, [
      'rows'           => $updated_rows,
      'filename'       => $filename,
      'attachment_ids' => $attachment_ids,
    ], 3600); // 1時間有効（ロールバック期間を確保するため）

    // インポート履歴に追記する（最大3件、超えたら古いものを削除）
    $this->appendHistory($dl_token, $filename, $attachment_ids);

    \wp_send_json_success(['dl_token' => $dl_token]);
  }

  /**
   * 今回インポートしたメディアを一括削除してインポート前の状態に戻す
   */
  private function handleRollback(): never
  {
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['nonce'] ?? '')), self::NONCE_ACTION)) {
      \wp_send_json_error(['message' => 'nonce エラー'], 403);
    }

    if (!current_user_can('delete_posts')) {
      \wp_send_json_error(['message' => '権限がありません'], 403);
    }

    $dl_token = \sanitize_text_field(\wp_unslash($_POST['dl_token'] ?? ''));
    if ($dl_token === '') {
      \wp_send_json_error(['message' => 'パラメータが不正です']);
    }

    $data = \get_transient('xml_csv_dl_' . $dl_token);
    if ($data === false) {
      \wp_send_json_error(['message' => 'ロールバック期限が切れています。']);
    }

    $attachment_ids = $data['attachment_ids'] ?? [];
    $deleted = 0;
    $failed  = 0;

    foreach ($attachment_ids as $id) {
      $result = \wp_delete_attachment((int) $id, true); // true = 物理ファイルも削除
      $result !== false ? $deleted++ : $failed++;
    }

    \delete_transient('xml_csv_dl_' . $dl_token);

    \wp_send_json_success([
      'deleted' => $deleted,
      'failed'  => $failed,
    ]);
  }

  /**
   * 履歴の指定エントリのメディアを一括削除して履歴からも除去する
   */
  private function handleHistoryDelete(): never
  {
    if (!\wp_verify_nonce(\sanitize_text_field(\wp_unslash($_POST['nonce'] ?? '')), self::NONCE_ACTION)) {
      \wp_send_json_error(['message' => 'nonce エラー'], 403);
    }

    if (!current_user_can('delete_posts')) {
      \wp_send_json_error(['message' => '権限がありません'], 403);
    }

    $history_id = \sanitize_text_field(\wp_unslash($_POST['history_id'] ?? ''));
    if ($history_id === '') {
      \wp_send_json_error(['message' => 'パラメータが不正です']);
    }

    $history = \get_option(self::HISTORY_OPTION_KEY, []);
    $entry   = null;
    $index   = null;

    foreach ($history as $i => $h) {
      if (($h['id'] ?? '') === $history_id) {
        $entry = $h;
        $index = $i;
        break;
      }
    }

    if ($entry === null) {
      \wp_send_json_error(['message' => '履歴が見つかりません']);
    }

    $deleted = 0;
    $failed  = 0;

    foreach ($entry['attachment_ids'] ?? [] as $id) {
      $result = \wp_delete_attachment((int) $id, true);
      $result !== false ? $deleted++ : $failed++;
    }

    // 履歴から除去して保存する
    \array_splice($history, $index, 1);
    \update_option(self::HISTORY_OPTION_KEY, $history, false);

    \wp_send_json_success([
      'deleted' => $deleted,
      'failed'  => $failed,
    ]);
  }

  /**
   * インポート履歴に追記する（最大件数を超えたら古いものを削除）
   *
   * @param string   $dl_token
   * @param string   $filename
   * @param int[]    $attachment_ids
   */
  private function appendHistory(string $dl_token, string $filename, array $attachment_ids): void
  {
    $history = \get_option(self::HISTORY_OPTION_KEY, []);

    $history[] = [
      'id'             => $dl_token,
      'label'          => $filename . ' (' . \date('Y/m/d H:i') . ')',
      'attachment_ids' => $attachment_ids,
      'imported_at'    => \time(),
    ];

    // 最大件数を超えた古いエントリを削除する
    while (\count($history) > self::HISTORY_MAX) {
      \array_shift($history);
    }

    \update_option(self::HISTORY_OPTION_KEY, $history, false);
  }

  /**
   * URLのパス部分だけエンコード・デコードを統一して返す
   * スキーム・ホスト・クエリはそのまま保持し、パスのみ正規化する
   */
  private function normalizeUrl(string $url, bool $encode): string
  {
    $parts = \parse_url($url);
    if ($parts === false || !isset($parts['path'])) {
      return $url;
    }

    // まず一度デコードして二重エンコードを防ぐ
    $decoded_path = \rawurldecode($parts['path']);
    $path         = $encode
      ? \implode('/', \array_map('\rawurlencode', \explode('/', $decoded_path)))
      : $decoded_path;

    $normalized  = ($parts['scheme'] ?? 'https') . '://';
    $normalized .= $parts['host'] ?? '';
    if (isset($parts['port'])) {
      $normalized .= ':' . $parts['port'];
    }
    $normalized .= $path;
    if (isset($parts['query'])) {
      $normalized .= '?' . $parts['query'];
    }

    return $normalized;
  }

  public static function nonceAction(): string
  {
    return self::NONCE_ACTION;
  }
}
