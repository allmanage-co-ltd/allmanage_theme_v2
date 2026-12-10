<?php
/** 解除・リセット・再ブロックの操作と、ホワイトリストを管理する。 */
use App\Services\Logger\IpBlockManager;
?>
<section class="lv-card sus-reference sus-history-panel" aria-labelledby="sus-releases-heading">
  <h3 id="sus-releases-heading">解除履歴</h3>
  <?php if (!$release_history) : ?>
    <p>手動解除の記録はありません。</p>
  <?php else : ?>
    <div class="sus-rule-table">
      <table class="lv-table">
        <thead><tr><th>IP</th><th>最終手動解除</th><th>操作者</th><th>現在の状態</th><th>自動判定</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($release_history as $ip => $release) :
          $count = $auto_block['counts'][$ip] ?? 0;
          $user = $release['user'] ? get_userdata($release['user']) : null;
        ?>
          <tr>
            <td><code><?= esc_html($ip) ?></code></td>
            <td><?= esc_html($format_timestamp((int) $release['time'])) ?></td>
            <td><?= esc_html($user ? $user->display_name : ($release['user'] ? '#' . $release['user'] : '記録なし')) ?></td>
            <td><?= esc_html(IpBlockManager::status($ip, $block_state, $count)) ?></td>
            <td><?= (int) $count ?> / <?= (int) $threshold ?>件</td>
            <td><div class="sus-history-actions">
              <?php if (isset($block_state['released'][$ip])) : ?>
                <button type="button" class="lv-btn lv-btn--sm" data-ip-operation="reset_release"
                  data-ip="<?= esc_attr($ip) ?>" data-nonce="<?= esc_attr($manage_nonce) ?>">判定用の解除時刻をリセット</button>
              <?php endif; ?>
              <?php if (!in_array($ip, $blocked_ips, true)) : ?>
                <button type="button" class="lv-btn lv-btn--sm lv-btn--block"
                  data-ip="<?= esc_attr($ip) ?>" data-nonce="<?= esc_attr(wp_create_nonce('allmanage_block_ip')) ?>">再ブロック</button>
              <?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<section class="lv-card sus-reference sus-history-panel" aria-labelledby="sus-whitelist-heading">
  <h3 id="sus-whitelist-heading">ホワイトリスト</h3>
  <p>登録中のIPは自動ブロックの対象外です。</p>
  <form data-ip-whitelist data-nonce="<?= esc_attr($manage_nonce) ?>" class="sus-whitelist-form">
    <label for="sus-whitelist-ip">IPv4・IPv6</label>
    <div class="sus-history-actions">
      <input id="sus-whitelist-ip" type="text" name="ip" class="sus-search" required>
      <button type="submit" class="lv-btn lv-btn--primary lv-btn--sm">登録</button>
    </div>
  </form>
  <?php if ($block_state['whitelist']) : ?>
    <ul class="sus-whitelist-list">
      <?php foreach (array_keys($block_state['whitelist']) as $ip) : ?>
        <li>
          <code><?= esc_html($ip) ?></code>
          <button type="button" class="lv-btn lv-btn--sm" data-ip-operation="disallow"
            data-ip="<?= esc_attr($ip) ?>" data-nonce="<?= esc_attr($manage_nonce) ?>">登録を削除</button>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php if ($block_state['history']['events']) :
  $event_labels = ['block' => '手動ブロック', 'auto_block' => '自動ブロック', 'unblock' => '手動解除',
    'reset_release' => '判定用解除時刻をリセット', 'allow' => 'ホワイトリスト登録', 'disallow' => 'ホワイトリスト削除'];
?>
  <details class="lv-card sus-reference sus-history-panel">
    <summary>操作履歴</summary>
    <div class="sus-rule-table">
      <table class="lv-table">
        <thead><tr><th>日時</th><th>IP</th><th>操作</th><th>起動元</th><th>操作者ID</th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($block_state['history']['events']) as $event) : ?>
          <tr>
            <td><?= esc_html($format_timestamp((int) $event['time'])) ?></td>
            <td><code><?= esc_html($event['ip']) ?></code></td>
            <td><?= esc_html($event_labels[$event['action']] ?? $event['action']) ?></td>
            <td><?= $event['source'] === 'cron' ? 'Cron' : '管理画面' ?></td>
            <td><?= $event['user'] ? (int) $event['user'] : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>
<?php endif; ?>
