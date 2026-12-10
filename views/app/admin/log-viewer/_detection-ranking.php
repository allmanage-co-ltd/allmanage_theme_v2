<?php
/** 選択期間に記録された検知の頻度を項目別に表示する。 */
$risk_labels = ['high' => '高リスク', 'medium' => '中リスク', 'low' => '低リスク'];
$detection_url = static fn(string $label, string $ip = ''): string => add_query_arg(
    urlencode_deep(array_replace($sus_base_params, [
        'sus_subtab' => 'log',
        'sus_label' => $label,
        'sus_ip' => $ip,
        'sus_uri' => '',
        'sus_status' => 'all',
        'sus_risk' => 'all',
    ])),
    admin_url('admin.php')
);
?>
<section class="lv-card sus-reference" aria-labelledby="sus-ranking-heading">
  <h3 id="sus-ranking-heading">検知件数ランキング</h3>
  <p>集計期間 <?= esc_html($sus_period_date_from) ?> 〜 <?= esc_html($sus_period_date_to) ?>。検知ログで選択した期間の全接続元を対象に集計する。</p>
  <p>1リクエストにつき、実際に記録された検出項目を1件として数える。</p>
  <?php if (!$ranked_detections) : ?>
    <p>指定期間の検知はありません。</p>
  <?php else : ?>
    <div class="sus-rule-table">
      <table class="lv-table">
        <thead><tr>
          <th scope="col">検出項目</th>
          <th scope="col">最大リスク</th>
          <th scope="col" aria-sort="descending">検知件数</th>
          <th scope="col">接続元IP</th>
          <th scope="col">最終検知 (JST)</th>
        </tr></thead>
        <tbody>
          <?php foreach ($ranked_detections as $detection) : ?>
            <tr>
              <td>
                <strong><?= esc_html($detection['label']) ?></strong>
                <?php foreach (array_keys($rule_descriptions[$detection['label']] ?? []) as $description) : ?>
                  <span class="sus-rule-description"><?= esc_html($description) ?></span>
                <?php endforeach; ?>
              </td>
              <td><span class="lv-badge-<?= esc_attr($detection['level']) ?>"><?= esc_html($risk_labels[$detection['level']]) ?></span></td>
              <td><?= esc_html(number_format_i18n($detection['count'])) ?></td>
              <td>
                <?php if ($detection['top_ips']) : ?>
                  <ul class="sus-ranking-ips">
                    <?php foreach ($detection['top_ips'] as $ip => $count) : ?>
                      <li>
                        <a href="<?= esc_url($detection_url($detection['label'], $ip)) ?>"><code><?= esc_html($ip) ?></code></a>
                        <span><?= esc_html(number_format_i18n($count)) ?>件</span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
                <a href="<?= esc_url($detection_url($detection['label'])) ?>">該当IPを確認（<?= esc_html(number_format_i18n($detection['ip_count'])) ?> IP）</a>
              </td>
              <td><?= esc_html($to_jst($detection['last_seen'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
