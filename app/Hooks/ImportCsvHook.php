<?php

namespace App\Hooks;

use App\Error\AppError;
use App\Interfaces\BootableWpHookInterface;
use App\Services\Csv\ImportCsvAbstract;
use App\Services\Config;

/**---------------------------------------------
 * CSV インポートの入口。
 * ---------------------------------------------
 * 設定に登録された importer を ImportCsvAbstract のサブクラスとして検証する。
 */
class ImportCsvHook implements BootableWpHookInterface
{
  public function boot(): void
  {
    add_action('init', $this->register(...), 20);
  }

  private function register(): void
  {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
      return;
    }

    // $page でconfig keyを動的に解決し、タイポのあるスラッグにも対応する
    $page = $_GET['page'] ?? '';
    $importers = Config::get("cms.option_pages.{$page}.importer", []);

    // pageパラメータがconfig keyと一致しない場合は全option_pagesからslugで検索する
    if (empty($importers)) {
      foreach (Config::get('cms.option_pages', []) as $config) {
        if (isset($config['slug']) && $config['slug'] === $page) {
          $importers = $config['importer'] ?? [];
          break;
        }
      }
    }

    foreach ($importers as $class) {
      if (!\is_string($class) || !\is_subclass_of($class, ImportCsvAbstract::class)) {
        continue;
      }

      $param = $class::importParam();

      if (!isset($_POST[$param]) || $_POST[$param] !== $class::postType()) {
        continue;
      }

      // パラメータが一致したがアクセス権限がない場合はエラーで停止する
      if (!$class::isAllowed()) {
        AppError::abort(new \RuntimeException('CSVインポートの権限がありません'));
      }

      /** @var ImportCsvAbstract $importer */
      $importer = new $class();
      $importer->handle();

      // Ajax リクエスト時は handle() 内で exit するためここには到達しない
      $redirectUrl = add_query_arg($class::successParam(), 1, $class::redirectUrl());
      wp_redirect($redirectUrl);
      exit;
    }
  }
}
