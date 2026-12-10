<?php
/**
 * アクセスログタブ（log-viewer.php から include される）
 *
 * 利用可能な変数:
 *   $access_available_dates, $access_entries, $access_total, $access_total_pages
 *   $access_period, $access_date_from, $access_date_to, $access_page
 *   $access_all_methods, $access_all_statuses
 *   $f_ip, $f_uri, $f_method, $f_status, $f_request_id
 *   $f_is_404, $f_user_mode, $f_ua, $f_referer
 *   $f_show_admin, $f_show_favicon, $f_show_bots
 *   $suspicious_entries, $today, $to_jst
 */
?>
<?php if (empty($access_available_dates)) : ?>
  <div class="lv-empty-state">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
      <circle cx="12" cy="12" r="9" stroke="#d4d4d8" stroke-width="1.5" />
      <path d="M12 8v4m0 4h.01" stroke="#d4d4d8" stroke-width="1.5" stroke-linecap="round" />
    </svg>
    <p>ログファイルが見つかりません</p>
    <code><?= esc_html($access_log_dir) ?></code>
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
        <form method="get" class="lv-side-filter lv-table-filter" id="access-filter-form">
          <input type="hidden" name="page" value="log-viewer">
          <input type="hidden" name="tab" value="access">

          <!-- 期間・表示条件 -->
          <div class="lv-top-period">
            <select name="period" id="access-period-select" class="lv-period-select" aria-label="期間" onchange="onAccessPeriodChange(this)">
              <option value="today" <?= selected('today', $access_period, false) ?>>本日</option>
              <option value="7days" <?= selected('7days', $access_period, false) ?>>過去7日間</option>
              <option value="30days" <?= selected('30days', $access_period, false) ?>>過去30日間</option>
              <option value="60days" <?= selected('60days', $access_period, false) ?>>過去60日間</option>
              <option value="all" <?= selected('all', $access_period, false) ?>>全て</option>
              <option value="custom" <?= selected('custom', $access_period, false) ?>>カスタム</option>
            </select>
            <div class="lv-custom-dates" id="access-custom-dates" <?= $access_period !== 'custom' ? 'hidden' : '' ?>>
              <input type="date" name="date_from" aria-label="開始日" value="<?= esc_attr($access_period === 'custom' ? $access_date_from : $today) ?>" max="<?= esc_attr($today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
              <span>〜</span>
              <input type="date" name="date_to" aria-label="終了日" value="<?= esc_attr($access_period === 'custom' ? $access_date_to : $today) ?>" max="<?= esc_attr($today) ?>" class="lv-text-input lv-text-input--sm" onchange="this.form.submit()">
            </div>
            <span class="lv-top-checks">
              <label class="lv-check-label">
                <input type="checkbox" name="is_404" value="1" <?= checked($f_is_404, true, false) ?> onchange="this.form.submit()">
                404
              </label>
              <label class="lv-check-label">
                <input type="checkbox" name="show_favicon" value="1" <?= checked($f_show_favicon, true, false) ?> onchange="this.form.submit()">
                favicon
              </label>
              <label class="lv-check-label">
                <input type="checkbox" name="show_bots" value="1" <?= checked($f_show_bots, true, false) ?> onchange="this.form.submit()">
                robots/sitemap
              </label>
              <label class="lv-check-label">
                <input type="checkbox" name="show_admin" value="1" <?= checked($f_show_admin, true, false) ?> onchange="this.form.submit()">
                /wp-admin
              </label>
            </span>
          </div>

          <div class="lv-filter-fields">
            <div class="lv-side-field">
              <label for="access-filter-request_id">Request ID（部分一致）</label>
              <input type="text" name="request_id" id="access-filter-request_id" value="<?= esc_attr($f_request_id) ?>" placeholder="abc-123" class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="access-filter-ip">IP（部分一致）</label>
              <input type="text" name="ip" id="access-filter-ip" value="<?= esc_attr($f_ip) ?>" placeholder="192.168.1.1" class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="access-filter-uri">URI（部分一致）</label>
              <input type="text" name="uri" id="access-filter-uri" value="<?= esc_attr($f_uri) ?>" placeholder="/news" class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="access-filter-method">Method</label>
              <select name="method" id="access-filter-method" onchange="this.form.submit()">
                <option value="">すべて</option>
                <?php foreach (array_keys($access_all_methods) as $m_opt) : ?>
                  <option value="<?= esc_attr($m_opt) ?>" <?= selected($m_opt, $f_method, false) ?>><?= esc_html($m_opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="lv-side-field">
              <label for="access-filter-status">Status</label>
              <select name="status" id="access-filter-status" onchange="this.form.submit()">
                <option value="">すべて</option>
                <?php foreach (array_keys($access_all_statuses) as $s_opt) : ?>
                  <option value="<?= esc_attr($s_opt) ?>" <?= selected($s_opt, $f_status, false) ?>><?= esc_html($s_opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="lv-side-field">
              <label for="access-filter-referer">Referer（部分一致）</label>
              <input type="text" name="referer" id="access-filter-referer" value="<?= esc_attr($f_referer) ?>" placeholder="example.com" class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="access-filter-ua">ユーザーエージェント（部分一致）</label>
              <input type="text" name="ua" id="access-filter-ua" value="<?= esc_attr($f_ua) ?>" placeholder="Mozilla, bot..." class="lv-text-input">
            </div>
            <div class="lv-side-field">
              <label for="access-filter-user_mode">ログイン状態</label>
              <select name="user_mode" id="access-filter-user_mode" onchange="this.form.submit()">
                <option value="" <?= selected('', $f_user_mode, false) ?>>すべて</option>
                <option value="loggedin" <?= selected('loggedin', $f_user_mode, false) ?>>ログイン済み</option>
                <option value="guest" <?= selected('guest', $f_user_mode, false) ?>>未ログイン</option>
              </select>
            </div>
          </div>

          <div class="lv-filter-footer">
            <span class="lv-top-count">
              <strong><?= number_format($access_total) ?></strong> 件
            </span>
            <div class="lv-filter-actions">
              <button type="submit" class="lv-btn lv-btn--primary lv-btn--filter">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M3 4h18M7 12h10M11 20h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
                絞り込む
              </button>
              <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=access')) ?>" class="lv-btn lv-btn--icon-reset" title="絞り込みをリセット" aria-label="絞り込みをリセット">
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

    <!-- アクセスログテーブル -->
    <div class="lv-layout__main">

      <!-- 不審アクセス通知ミニバー -->
      <?php if (!empty($suspicious_entries)) :
        $sus_high   = array_filter($suspicious_entries, fn($s) => $s['level'] === 'high');
        $sus_medium = array_filter($suspicious_entries, fn($s) => $s['level'] === 'medium');
      ?>
        <div class="lv-alert-mini">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <span>不審なアクセスを検出：</span>
          <?php if ($sus_high) : ?>
            <span class="lv-alert-chip -high"><?= count($sus_high) ?> 件 高リスク</span>
          <?php endif; ?>
          <?php if ($sus_medium) : ?>
            <span class="lv-alert-chip -medium"><?= count($sus_medium) ?> 件 中リスク</span>
          <?php endif; ?>
          <a href="<?= esc_url(admin_url('admin.php?page=log-viewer&tab=suspicious')) ?>" class="lv-alert-mini-link">詳細を確認 →</a>
        </div>
      <?php endif; ?>

      <?php if (empty($access_entries)) : ?>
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
                <th style="width:55px">Method</th>
                <th style="width:340px">URI</th>
                <th style="width:55px">Status</th>
                <th style="width:115px">IP</th>
                <th scope="col" class="lv-operation-cell">操作</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($access_entries as $idx => $entry) :
                $ctx          = $entry['context'];
                $status       = (int) ($ctx['status'] ?? 0);
                $is_404       = (bool) ($ctx['is_404'] ?? false);
                $method       = $ctx['method'] ?? 'GET';
                $ip           = ($ctx['xff'] ?? '') ?: ($ctx['ip'] ?? '');
                $row_id       = 'ac-row-' . $idx;
                $status_class = $is_404 ? ' -missing' : ($status >= 500 ? ' -error' : '');
              ?>
                <tr class="lv-row-main">
                  <td class="lv-mono lv-muted"><?= esc_html($to_jst($entry['datetime'])) ?></td>
                  <td class="lv-mono" style="font-size:.6875rem;color:<?= $method === 'POST' ? '#7e22ce' : '#3f3f46' ?>"><?= esc_html($method) ?></td>
                  <td class="lv-mono lv-uri-cell" title="<?= esc_attr(($ctx['uri'] ?? '') . (!empty($ctx['query']) ? '?' . $ctx['query'] : '')) ?>">
                    <span class="lv-uri-text"><?= esc_html($ctx['uri'] ?? '') ?><?php if ($ctx['query'] ?? '') : ?><span class="lv-muted">?<?= esc_html($ctx['query']) ?></span><?php endif; ?></span>
                  </td>
                  <td><span class="lv-badge lv-status-badge<?= esc_attr($status_class) ?>"><?= $status ?></span></td>
                  <td class="lv-mono lv-muted"><?= esc_html($ip) ?></td>
                  <td class="lv-operation-cell">
                    <button type="button" class="lv-btn lv-btn--sm lv-row-toggle"
                      aria-controls="<?= esc_attr($row_id) ?>" aria-expanded="false">詳細</button>
                  </td>
                </tr>
                <tr class="lv-row-detail" id="<?= esc_attr($row_id) ?>" hidden>
                  <td colspan="6">
                    <div class="lv-detail-grid">
                      <?php if ($ctx['request_id'] ?? '') : ?>
                        <div class="lv-detail-item">
                          <span class="lv-detail-key">Request ID</span>
                          <code class="lv-code"><?= esc_html($ctx['request_id']) ?></code>
                        </div>
                      <?php endif; ?>
                      <div class="lv-detail-item">
                        <span class="lv-detail-key">IP / XFF</span>
                        <span class="lv-mono lv-muted"><?= esc_html($ctx['ip'] ?? '−') ?><?= ($ctx['xff'] ?? '') ? ' / XFF: ' . esc_html($ctx['xff']) : '' ?></span>
                      </div>
                      <?php if ($ctx['user_id'] ?? 0) : ?>
                        <div class="lv-detail-item">
                          <span class="lv-detail-key">ユーザー</span>
                          <a class="lv-user-link" href="<?= esc_url(admin_url('user-edit.php?user_id=' . absint($ctx['user_id']))) ?>">
                            #<?= absint($ctx['user_id']) ?>
                          </a>
                        </div>
                      <?php endif; ?>
                      <?php if (($ctx['post_id'] ?? 0) || ($ctx['post_type'] ?? '')) : ?>
                        <div class="lv-detail-item">
                          <span class="lv-detail-key">投稿</span>
                          <span class="lv-mono lv-muted">
                            <?php if ($ctx['post_id'] ?? 0) : ?>
                              <a class="lv-user-link" href="<?= esc_url(admin_url('post.php?post=' . absint($ctx['post_id']) . '&action=edit')) ?>">
                                ID:<?= absint($ctx['post_id']) ?>
                              </a>
                            <?php endif; ?>
                            <?= ($ctx['post_type'] ?? '') ? ' / ' . esc_html($ctx['post_type']) : '' ?>
                          </span>
                        </div>
                      <?php endif; ?>
                      <?php if ($ctx['referer'] ?? '') : ?>
                        <div class="lv-detail-item">
                          <span class="lv-detail-key">Referer</span>
                          <span class="lv-mono lv-muted" style="word-break:break-all"><?= esc_html($ctx['referer']) ?></span>
                        </div>
                      <?php endif; ?>
                      <div class="lv-detail-item lv-detail-item--full">
                        <span class="lv-detail-key">UA</span>
                        <span class="lv-mono lv-muted" style="word-break:break-all"><?= esc_html($ctx['ua'] ?? '−') ?></span>
                      </div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- ページネーション -->
        <?php if ($access_total_pages > 1) : ?>
          <?php
          // 先頭・末尾と現在ページの前後だけを表示し、間のページは省略する。
          $visible_pages = array_unique(array_merge(
            [1],
            range(max(1, $access_page - 2), min($access_total_pages, $access_page + 2)),
            [$access_total_pages]
          ));
          $page_url = static fn (int $p): string => add_query_arg([
            'page'         => 'log-viewer',
            'tab'          => 'access',
            'period'       => $access_period,
            'date_from'    => $access_date_from,
            'date_to'      => $access_date_to,
            'ip'           => $f_ip,
            'uri'          => $f_uri,
            'method'       => $f_method,
            'status'       => $f_status,
            'request_id'   => $f_request_id,
            'user_mode'    => $f_user_mode,
            'ua'           => $f_ua,
            'referer'      => $f_referer,
            'is_404'       => $f_is_404 ? '1' : '',
            'show_favicon' => $f_show_favicon ? '1' : '',
            'show_bots'    => $f_show_bots ? '1' : '',
            'show_admin'   => $f_show_admin ? '1' : '',
            'paged'        => $p,
          ], admin_url('admin.php'));
          ?>
          <nav class="lv-pagination" aria-label="アクセスログのページ">
            <?php if ($access_page > 1) : ?>
              <a class="lv-page-item" href="<?= esc_url($page_url($access_page - 1)) ?>" rel="prev">前へ</a>
            <?php endif; ?>
            <?php $previous_page = 0; ?>
            <?php foreach ($visible_pages as $p) : ?>
              <?php if ($p > $previous_page + 1) : ?>
                <span class="lv-muted" aria-hidden="true">…</span>
              <?php endif; ?>
              <?php if ($p === $access_page) : ?>
                <span class="lv-page-item -current" aria-current="page"><?= $p ?></span>
              <?php else : ?>
                <a class="lv-page-item" href="<?= esc_url($page_url($p)) ?>"><?= $p ?></a>
              <?php endif; ?>
              <?php $previous_page = $p; ?>
            <?php endforeach; ?>
            <?php if ($access_page < $access_total_pages) : ?>
              <a class="lv-page-item" href="<?= esc_url($page_url($access_page + 1)) ?>" rel="next">次へ</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>

  </div><!-- /.lv-layout -->

<?php endif; ?>
