<?php

use App\Presenters\LogViewer;

if (!current_user_can('manage_options')) {
  wp_die('権限がありません');
}

// 部分テンプレートが使う変数は Presenter が固定キーで返す。
extract(LogViewer::prepare($_GET), EXTR_SKIP);

?>
<div class="wrap">
  <div class="lv-tool">

    <!-- ヘッダー -->
    <div class="lv-header">
      <h1>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M9 12h6M9 16h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        </svg>
        ログビューワー
      </h1>
    </div>

    <!-- タブ -->
    <div class="lv-tabs">
      <a class="lv-tab <?= $tab === 'access' ? '-active' : '' ?>"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access')) ?>">
        アクセスログ
      </a>
      <a class="lv-tab <?= $tab === 'activity' ? '-active' : '' ?>"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=activity')) ?>">
        アクティビティ
      </a>
      <a class="lv-tab <?= $tab === 'suspicious' ? '-active' : '' ?> lv-tab--alert"
        href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=suspicious')) ?>">
        不審アクセス
        <?php if (!empty($suspicious_entries)) : ?>
          <span class="lv-tab-badge"><?= count($suspicious_entries) ?></span>
        <?php endif; ?>
      </a>
    </div>

    <?php if ($tab === 'access') : ?>
      <?php include __DIR__ . '/log-viewer/_access.php'; ?>
    <?php elseif ($tab === 'activity') : ?>
      <?php include __DIR__ . '/log-viewer/_activity.php'; ?>
    <?php elseif ($tab === 'suspicious') : ?>
      <?php include __DIR__ . '/log-viewer/_suspicious.php'; ?>
    <?php endif; ?>

  </div>
</div>

<?php include __DIR__ . '/log-viewer/_style.php'; ?>
<?php include __DIR__ . '/log-viewer/_script.php'; ?>
