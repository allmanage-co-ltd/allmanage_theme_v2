<?php
/**
 * 不審アクセスタブ（log-viewer.php から include される）
 *
 * 画面構成:
 *   自動ブロック状況 → サブタブ → 検知一覧またはブロックリスト
 *
 * 検知ログサブタブ: 接続元一覧と選択したIPの検知履歴
 * ブロックリスト: ブロック中IPの解除テーブル
 * リスク一覧・検出項目一覧: 判定と設定項目の参照
 */

?>

<div class="sus-view">
  <nav class="sus-nav" aria-label="不審アクセス">
    <?php foreach ($sus_tabs as $key => $label) : ?>
      <a href="<?= esc_url(add_query_arg(urlencode_deep($sus_base_params + ['sus_subtab' => $key]), admin_url('admin.php'))) ?>"
        <?= $sus_subtab === $key ? 'aria-current="page"' : '' ?>>
        <?= esc_html($label) ?>
        <?php if ($key === 'blocklist' && $blocked_ips) : ?>
          <span class="lv-tab-badge"><?= count($blocked_ips) ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

<?php if ($sus_subtab === 'log') :
  $block_nonce = wp_create_nonce('allmanage_block_ip');
  $unblock_nonce = wp_create_nonce('allmanage_unblock_ip');
?>
  <div class="lv-card sus-workspace" data-sus-workspace
    data-home-url="<?= esc_url(home_url('/')) ?>"
    data-date-from="<?= esc_attr($sus_period_date_from) ?>"
    data-date-to="<?= esc_attr($sus_period_date_to) ?>"
    data-uri-filter="<?= esc_attr($sus_uri) ?>"
    data-label-filter="<?= esc_attr($sus_label) ?>"
    data-ip-filter="<?= esc_attr($sus_ip) ?>"
    data-log-nonce="<?= esc_attr(wp_create_nonce('allmanage_get_ip_logs')) ?>"
    data-block-nonce="<?= esc_attr($block_nonce) ?>"
    data-unblock-nonce="<?= esc_attr($unblock_nonce) ?>">
    <section class="sus-list-pane" aria-labelledby="sus-list-heading">
      <div class="sus-list-heading">
        <h3 id="sus-list-heading">接続元IP</h3>
        <span><?= count($ip_sus_map) ?> / <?= (int) $summary['ip_count'] ?> IP</span>
      </div>
      <p class="sus-auto-check">
        自動ブロック最終確認
        <?php if ($last_run) : ?>
          <time datetime="<?= esc_attr(gmdate(DATE_ATOM, $last_run)) ?>"><?= esc_html($to_jst(gmdate('Y-m-d H:i:s', $last_run))) ?> JST</time>
        <?php else : ?>
          <span>確認記録なし</span>
        <?php endif; ?>
      </p>
      <!-- 期間選択バー -->
      <form method="get" action="<?= esc_url(admin_url('admin.php')) ?>" class="sus-period-bar">
        <input type="hidden" name="page" value="log-viewer">
        <input type="hidden" name="tab" value="suspicious">
        <input type="hidden" name="sus_subtab" value="<?= esc_attr($sus_subtab) ?>">
        <?php if ($sus_label !== '') : ?>
          <input type="hidden" name="sus_label" value="<?= esc_attr($sus_label) ?>">
          <div class="sus-active-filter">
            <span>検出項目 <?= esc_html($sus_label) ?></span>
            <a href="<?= esc_url(add_query_arg(urlencode_deep(array_replace($sus_base_params, ['sus_label' => '', 'sus_subtab' => 'log'])), admin_url('admin.php'))) ?>">解除</a>
          </div>
        <?php endif; ?>
        <label class="sus-filter">
          <span>IP（部分一致）</span>
          <input type="search" class="sus-search" name="sus_ip" value="<?= esc_attr($sus_ip) ?>" placeholder="IPの一部">
        </label>
        <label class="sus-filter">
          <span>URI（部分一致）</span>
          <input type="search" class="sus-search" name="sus_uri" value="<?= esc_attr($sus_uri) ?>" placeholder="パス・クエリの一部">
        </label>
        <label class="sus-filter">
          <span>期間</span>
          <select name="sus_period" class="sus-select" onchange="onSusPeriodChange(this)">
            <?php foreach ([
                'today'  => '今日',
                '7days'  => '過去7日',
                '30days' => '過去30日',
                '60days' => '過去60日',
                'all'    => '全期間',
                'custom' => 'カスタム',
            ] as $val => $label) : ?>
              <option value="<?= esc_attr($val) ?>" <?= $sus_period_resolved === $val ? 'selected' : '' ?>><?= esc_html($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <span id="sus-custom-dates" class="sus-custom-dates" <?= $sus_period_resolved !== 'custom' ? 'hidden' : '' ?>>
          <input type="date" aria-label="開始日" name="sus_date_from" class="sus-date-input" value="<?= esc_attr($sus_period_date_from) ?>">
          <span>〜</span>
          <input type="date" aria-label="終了日" name="sus_date_to" class="sus-date-input" value="<?= esc_attr($sus_period_date_to) ?>">
        </span>
        <?php foreach (['sus_status' => '状態', 'sus_risk' => 'リスク', 'sus_sort' => '並び順'] as $name => $label) : ?>
          <label class="sus-filter">
            <span><?= esc_html($label) ?></span>
            <select name="<?= esc_attr($name) ?>" class="sus-select">
              <?php foreach ($sus_filters[$name] as $value => $caption) : ?>
                <option value="<?= esc_attr($value) ?>" <?= selected($sus_selected[$name], $value, false) ?>><?= esc_html($caption) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endforeach; ?>
        <button type="submit" class="lv-btn lv-btn--primary sus-apply">適用</button>
        <span class="sus-period-range"><?= esc_html($sus_period_date_from) ?> 〜 <?= esc_html($sus_period_date_to) ?></span>
      </form>

      <?php if (empty($ip_sus_map)) : ?>
        <p class="sus-empty"><?= empty($suspicious_entries) ? '指定期間の不審アクセスはありません' : '絞り込み条件に一致する接続元IPはありません' ?></p>
      <?php else : ?>
        <ul class="sus-sources">
          <?php foreach ($ip_sus_map as $ip_addr => $ip_data) :
            $status = $ip_data['blocked'] ? 'ブロック済み' : ($ip_addr === '不明' ? 'IP不明' : '未ブロック');
            $max_risk = $ip_data['high'] > 0 ? 'high' : ($ip_data['medium'] > 0 ? 'medium' : 'low');
          ?>
            <li>
              <button type="button" class="sus-source" aria-controls="sus-detail-pane"
                data-ip="<?= esc_attr($ip_addr) ?>"
                data-risk="<?= esc_attr($max_risk) ?>"
                data-blocked="<?= $ip_data['blocked'] ? '1' : '0' ?>"
                data-status="<?= esc_attr($status) ?>">
                <span class="sus-source-title">
                  <code><?= esc_html($ip_addr) ?></code>
                  <span class="sus-source-status<?= $ip_data['blocked'] ? ' -blocked' : '' ?>"><?= esc_html($status) ?></span>
                </span>
                <span class="sus-source-meta">
                  <span class="sus-source-time"><?= esc_html($to_jst($ip_data['last_seen'])) ?> JST</span>
                  <span class="sus-source-counts">
                    <span class="lv-badge-high">高リスク <?= (int) $ip_data['high'] ?></span>
                    <span class="lv-badge-medium">中リスク <?= (int) $ip_data['medium'] ?></span>
                  </span>
                </span>
              </button>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section id="sus-detail-pane" class="sus-detail-pane" aria-labelledby="sus-detail-heading">
      <button type="button" class="lv-btn lv-btn--sm sus-inline-btn sus-back">← 接続元一覧へ</button>
      <div class="sus-detail-header">
        <div>
          <h3 id="sus-detail-heading" tabindex="-1">検知履歴</h3>
          <p class="sus-detail-status" hidden></p>
        </div>
        <div class="sus-detail-actions"></div>
      </div>
      <p class="sus-detail-feedback" role="status"></p>
      <div class="sus-detail-content"></div>
    </section>
  </div>

<?php elseif ($sus_subtab === 'ranking') : ?>
  <?php include __DIR__ . '/_detection-ranking.php'; ?>
<?php elseif ($sus_subtab === 'blocklist') : ?>
  <section class="lv-card sus-blocklist" aria-labelledby="sus-blocklist-heading">
    <h3 id="sus-blocklist-heading">ブロック中の接続元</h3>
    <?php if (empty($blocked_ips)) : ?>
      <p class="sus-empty">ブロック中のIPはありません</p>
    <?php else : ?>
      <ul>
        <?php foreach ($blocked_ips as $bip) : ?>
          <li>
            <code><?= esc_html($bip) ?></code>
            <button type="button" class="lv-btn lv-btn--sm sus-inline-btn lv-btn--unblock"
              data-ip="<?= esc_attr($bip) ?>"
              data-nonce="<?= esc_attr(wp_create_nonce('allmanage_unblock_ip')) ?>">ブロック解除</button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php elseif ($sus_subtab === 'risks') : ?>
  <section class="lv-card sus-reference" aria-labelledby="sus-risk-heading">
    <h3 id="sus-risk-heading">リスクの判定</h3>
    <p>リスクは一致した検出ルールの分類。複数のルールに一致した場合は、一番高いリスクの検出を1リクエストにつき1件記録する。HTTPステータスはサーバーの応答を示す。検知だけでは侵害の有無は判定できない。</p>
    <dl>
      <dt><span class="lv-badge-high">高リスク</span></dt>
      <dd>機密ファイルへのアクセスや、コードの実行・注入を試みるパターン。例として、WordPress設定ファイルへのアクセスや、SQLインジェクション試行が該当する。</dd>
      <dt><span class="lv-badge-medium">中リスク</span></dt>
      <dd>サイトの構成や公開情報の探索、スキャンなどと一致するパターン。例として、WordPressのユーザー列挙や、既知のスキャンツールのUser-Agentが該当する。</dd>
    </dl>
    <p>自動ブロックでは、過去30日の高リスク検知が<?= (int) \App\Hooks\SetupSecurity::AUTO_BLOCK_THRESHOLD ?>件以上の接続元IPを毎時確認する。</p>
  </section>
<?php else : ?>
  <?php include __DIR__ . '/_detection-rules.php'; ?>
<?php endif; ?>
</div>
