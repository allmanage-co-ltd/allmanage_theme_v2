<?php
/** 自動ブロックの稼働状況と直近の試行結果を表示する。 */
$execution = $block_state['result'];
$execution_label = match ($execution['status'] ?? '') {
  'success' => '正常終了',
  'partial' => '一部失敗',
  'failed' => '失敗',
  default => '結果記録なし',
};
?>
<section class="lv-card sus-reference sus-auto-overview" aria-labelledby="sus-auto-heading">
  <div class="sus-auto-heading">
    <h3 id="sus-auto-heading">自動IPブロック</h3>
    <button type="button" class="lv-btn lv-btn--sm lv-btn--primary sus-auto-run" data-ip-operation="run"
      data-nonce="<?= esc_attr($manage_nonce) ?>">自動ブロックを今すぐ実行</button>
  </div>
  <dl class="sus-auto-stats">
    <div><dt>スケジュール</dt><dd><?= wp_next_scheduled('allmanage_auto_block_check') ? '登録済み' : '未登録' ?>（予定 毎時）</dd></div>
    <div><dt>集計期間</dt><dd><?= esc_html($auto_block['period']['date_from'] . ' 〜 ' . $auto_block['period']['date_to']) ?></dd></div>
    <div><dt>閾値</dt><dd>高リスク <?= (int) $threshold ?>件</dd></div>
    <div><dt>ブロック中</dt><dd><?= count($blocked_ips) ?> IP</dd></div>
    <div><dt>最終正常実行</dt><dd><?= esc_html($format_timestamp($last_run)) ?></dd></div>
  </dl>
  <p class="sus-auto-result">
    <strong>直近の試行</strong>
    <?php if ($execution) : ?>
      <?= esc_html($format_timestamp((int) $execution['time'])) ?> ·
      <?= ($execution['source'] ?? '') === 'cron' ? 'Cron' : '管理画面' ?> · <?= esc_html($execution_label) ?><br>
      判定対象 <?= (int) $execution['targeted'] ?> IP · 候補 <?= (int) $execution['candidates'] ?> IP ·
      新規ブロック <?= (int) $execution['blocked'] ?> IP · ホワイトリスト除外 <?= (int) $execution['whitelist_excluded'] ?> IP
      <?php if (!empty($execution['message'])) : ?><br><?= esc_html($execution['message']) ?><?php endif; ?>
    <?php else : ?>
      <?= $last_run ? '詳細記録なし（旧形式の実行記録あり）' : '未実行' ?>
    <?php endif; ?>
  </p>
</section>
