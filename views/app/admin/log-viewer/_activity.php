<?php
/**
 * アクティビティログタブ（log-viewer.php から include される）
 *
 * 利用可能な変数:
 *   $available_dates, $entries, $total, $total_pages
 *   $act_period, $act_date_from, $act_date_to, $act_today
 *   $event_filter, $ip_filter, $ua_filter, $user_id_filter, $page
 *   $ip_counts, $event_types, $event_labels, $event_badge, $option_labels
 *   $log_dir, $to_jst
 */
?>
<?php if (empty($available_dates)) : ?>
  <div class="lv-empty-state">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
      <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
      <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
    </svg>
    <p>ログファイルが見つかりません</p>
    <code><?= esc_html($log_dir) ?></code>
  </div>
<?php else : ?>

  <div class="lv-layout lv-layout--table">

    <!-- ログテーブル上部の絞り込み -->
    <div class="lv-layout__side">

      <div class="lv-panel">
        <div class="lv-panel__head">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          絞り込み
        </div>
        <form method="get" class="lv-side-filter lv-table-filter" id="activity-filter-form">
          <input type="hidden" name="page" value="log-viewer">
          <input type="hidden" name="tab" value="activity">

          <!-- 期間・表示条件 -->
          <div class="lv-top-period">
            <select name="act_period" id="activity-period-select" class="lv-period-select" aria-label="期間" onchange="onActivityPeriodChange(this)">
              <option value="today" <?= selected('today', $act_period, false) ?>>本日</option>
              <option value="7days" <?= selected('7days', $act_period, false) ?>>過去7日間</option>
              <option value="30days" <?= selected('30days', $act_period, false) ?>>過去30日間</option>
              <option value="60days" <?= selected('60days', $act_period, false) ?>>過去60日間</option>
              <option value="all" <?= selected('all', $act_period, false) ?>>全て</option>
              <option value="custom" <?= selected('custom', $act_period, false) ?>>カスタム</option>
            </select>
            <div class="lv-custom-dates" id="activity-custom-dates" <?= $act_period !== 'custom' ? 'hidden' : '' ?>>
              <input type="date" name="act_date_from" aria-label="開始日" value="<?= esc_attr($act_period === 'custom' ? $act_date_from : $act_today) ?>" max="<?= esc_attr($act_today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
              <span>〜</span>
              <input type="date" name="act_date_to" aria-label="終了日" value="<?= esc_attr($act_period === 'custom' ? $act_date_to : $act_today) ?>" max="<?= esc_attr($act_today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
            </div>
          </div>

          <div class="lv-filter-fields">
            <div class="lv-side-field">
              <label for="activity-filter-event">イベント</label>
              <select name="event" id="activity-filter-event" onchange="this.form.submit()">
                <option value="">すべて</option>
                <?php foreach ($event_types as $evt) : ?>
                  <option value="<?= esc_attr($evt) ?>" <?= selected($evt, $event_filter, false) ?>>
                    <?= esc_html($event_labels[$evt] ?? $evt) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="lv-side-field">
              <label for="activity-filter-ip">IP（部分一致）</label>
              <input type="text" name="ip" id="activity-filter-ip" value="<?= esc_attr($ip_filter) ?>" placeholder="192.168.1.1" class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="activity-filter-act_ua">ユーザーエージェント（部分一致）</label>
              <input type="text" name="act_ua" id="activity-filter-act_ua" value="<?= esc_attr($ua_filter) ?>" placeholder="Mozilla, bot..." class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="activity-filter-act_user">ユーザーID</label>
              <input type="text" name="act_user" id="activity-filter-act_user" value="<?= esc_attr($user_id_filter) ?>" placeholder="1" class="lv-text-input">
            </div>
          </div>

          <div class="lv-filter-footer">
            <span class="lv-top-count">
              <strong><?= number_format($total) ?></strong> 件
            </span>
            <div class="lv-filter-actions">
              <button type="submit" class="lv-btn lv-btn--primary lv-btn--filter">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
                絞り込む
              </button>
              <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=activity')) ?>" class="lv-btn lv-btn--icon-reset" title="絞り込みをリセット" aria-label="絞り込みをリセット">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  <path d="M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </a>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- アクティビティログテーブル -->
    <div class="lv-layout__main">

      <!-- IP一覧パネル -->
      <details class="lv-panel lv-ip-panel">
        <summary class="lv-panel__head">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            <circle cx="12" cy="9" r="2.5" stroke="currentColor" stroke-width="1.5" />
          </svg>
          出現IP一覧
          <span class="lv-panel__count"><?= count($ip_counts) ?> 件</span>
        </summary>
        <?php if (empty($ip_counts)) : ?>
          <p class="lv-panel__empty">データなし</p>
        <?php else :
          $max_count = max($ip_counts);
        ?>
          <ul class="lv-ip-list">
            <?php foreach ($ip_counts as $ip_addr => $cnt) : ?>
              <li class="lv-ip-item">
                <div class="lv-ip-bar" style="width:<?= (int) round($cnt / $max_count * 100) ?>%"></div>
                <span class="lv-ip-addr"><?= esc_html($ip_addr) ?></span>
                <span class="lv-ip-cnt"><?= (int) $cnt ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </details>

      <?php if (empty($entries)) : ?>
        <div class="lv-empty-state">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
            <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          <p>条件に一致するログがありません</p>
        </div>
      <?php else : ?>
        <div class="lv-card lv-log-table">
          <table class="lv-table">
            <thead>
              <tr>
                <th style="width:145px">日時 (JST)</th>
                <th style="width:110px">イベント</th>
                <th style="width:115px">IP</th>
                <th style="width:200px">UA</th>
                <th style="width:75px">ユーザー</th>
                <th>詳細 / diff</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($entries as $entry) :
                $ctx        = $entry['context'];
                $event      = $entry['event'];
                $badge      = $event_badge[$event] ?? $event_badge['logout'];
                $label      = $event_labels[$event] ?? $event;
                $ip         = $ctx['ip'] ?? '';
                $xff        = $ctx['xff'] ?? '';
                $display_ip = $xff ?: $ip;
                $user_id    = $ctx['user_id'] ?? 0;
                $diff       = $ctx['diff'] ?? '';
                $ua         = $ctx['ua'] ?? '';
              ?>
                <tr>
                  <td class="lv-mono lv-muted"><?= esc_html($to_jst($entry['datetime'])) ?></td>
                  <td>
                    <span class="lv-badge" style="background:<?= esc_attr($badge['bg']) ?>;color:<?= esc_attr($badge['color']) ?>;border-color:<?= esc_attr($badge['border']) ?>">
                      <?= esc_html($label) ?>
                    </span>
                  </td>
                  <td class="lv-mono lv-muted">
                    <?= esc_html($display_ip) ?>
                    <?php if ($xff && $ip && $xff !== $ip) : ?>
                      <br><small class="lv-muted">(ADDR: <?= esc_html($ip) ?>)</small>
                    <?php endif; ?>
                  </td>
                  <td class="lv-ua-cell"><?= esc_html($ua ?: '−') ?></td>
                  <td class="lv-mono lv-muted">
                    <?php if ($user_id) : ?>
                      <a class="lv-user-link" href="<?= esc_url(admin_url('user-edit.php?user_id=' . absint($user_id))) ?>">
                        #<?= absint($user_id) ?>
                      </a>
                    <?php else : ?>
                      <span class="lv-muted">−</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php
                    switch ($event) {
                      case 'post_updated':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">ID:%d &middot; %s &middot; %s</span>',
                          esc_html($ctx['post_title'] ?? ''),
                          absint($ctx['post_id'] ?? 0),
                          esc_html($ctx['post_type'] ?? ''),
                          esc_html($ctx['post_status'] ?? '')
                        );
                        break;
                      case 'media_uploaded':
                        $media_url = $ctx['url'] ?? '';
                        if ($media_url) {
                          printf(
                            '<a class="lv-user-link" href="%s" target="_blank" rel="noopener">%s</a>',
                            esc_url($media_url),
                            esc_html($media_url)
                          );
                        } else {
                          echo '<span class="lv-detail-title">' . esc_html($ctx['filename'] ?? '') . '</span>';
                        }
                        break;
                      case 'media_deleted':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">ID:%d</span>',
                          esc_html($ctx['filename'] ?? $ctx['title'] ?? ''),
                          absint($ctx['attachment_id'] ?? 0)
                        );
                        break;
                      case 'file_edited':
                        printf('<code class="lv-code">%s</code>', esc_html($ctx['file'] ?? ''));
                        break;
                      case 'option_updated':
                        $opt_key   = $ctx['option'] ?? '';
                        $opt_label = $option_labels[$opt_key] ?? $opt_key;
                        echo '<code class="lv-code">' . esc_html($opt_label) . '</code>';
                        echo '<div class="lv-diff">';
                        echo '<span class="del">- ' . esc_html((string) ($ctx['old_value'] ?? '')) . '</span>' . "\n";
                        echo '<span class="add">+ ' . esc_html((string) ($ctx['new_value'] ?? '')) . '</span>' . "\n";
                        echo '</div>';
                        break;
                      case 'user_registered':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s &middot; %s</span>',
                          esc_html($ctx['user_login'] ?? ''),
                          esc_html($ctx['user_email'] ?? ''),
                          esc_html(implode(', ', (array) ($ctx['roles'] ?? [])))
                        );
                        break;
                      case 'user_deleted':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                          esc_html($ctx['user_login'] ?? ''),
                          esc_html($ctx['user_email'] ?? '')
                        );
                        break;
                      case 'user_role_changed':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span> <span style="color:#15803d">→ %s</span>',
                          esc_html($ctx['user_login'] ?? ''),
                          esc_html(implode(', ', (array) ($ctx['old_roles'] ?? []))),
                          esc_html($ctx['new_role'] ?? '')
                        );
                        break;
                      case 'plugin_activated':
                      case 'plugin_deactivated':
                        echo '<code class="lv-code">' . esc_html($ctx['plugin'] ?? '') . '</code>';
                        break;
                      case 'login_failed':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                          esc_html($ctx['username'] ?? ''),
                          esc_html($ctx['error_code'] ?? '')
                        );
                        break;
                      case 'password_reset':
                      case 'login':
                      case 'logout':
                        printf(
                          '<span class="lv-detail-title">%s</span> <span class="lv-muted">%s</span>',
                          esc_html($ctx['user_login'] ?? ''),
                          esc_html($ctx['user_email'] ?? '')
                        );
                        break;
                    }
                    ?>
                    <?php if ($diff) : ?>
                      <details class="lv-diff-details">
                        <summary class="lv-btn lv-btn--sm lv-row-toggle">差分を表示</summary>
                        <div class="lv-diff"><?php
                          $diff_lines = explode("\n", trim($diff));
                          foreach ($diff_lines as $dl) {
                            if (str_starts_with($dl, '+ ')) {
                              echo '<span class="add">' . esc_html($dl) . '</span>' . "\n";
                            } elseif (str_starts_with($dl, '- ')) {
                              echo '<span class="del">' . esc_html($dl) . '</span>' . "\n";
                            } else {
                              echo '<span class="ctx">' . esc_html($dl) . '</span>' . "\n";
                            }
                          }
                        ?></div>
                      </details>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- ページネーション -->
        <?php if ($total_pages > 1) : ?>
          <div class="lv-pagination">
            <?php for ($p = 1; $p <= $total_pages; $p++) :
              $url = add_query_arg([
                'page'          => 'log-viewer',
                'tab'           => 'activity',
                'act_date_from' => $act_date_from,
                'act_date_to'   => $act_date_to,
                'event'         => $event_filter,
                'ip'            => $ip_filter,
                'act_ua'        => $ua_filter,
                'act_user'      => $user_id_filter,
                'paged'         => $p,
              ], admin_url('admin.php'));
            ?>
              <?php if ($p === $page) : ?>
                <span class="lv-page-item -current"><?= $p ?></span>
              <?php else : ?>
                <a class="lv-page-item" href="<?= esc_url($url) ?>"><?= $p ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

  </div><!-- /.lv-layout -->

<?php endif; ?>
