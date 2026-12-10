<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

  *,
  *::before,
  *::after {
    box-sizing: border-box;
  }

  #wpwrap {
    background: #fafafa;
  }

  #wpcontent {
    padding-right: 20px;
  }

  #wpfooter {
    display: none;
  }

  .notice {
    display: none !important;
  }

  .wrap {
    max-width: none;
    margin: 0;
    padding: 0;
  }

  .lv-tool {
    padding: 40px 0 60px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    color: #18181b;
  }

  /* ヘッダー */
  .lv-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
  }

  .lv-header h1 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.375rem;
    font-weight: 700;
    color: #18181b;
    margin: 0;
    letter-spacing: -0.02em;
  }

  .lv-header h1 svg {
    color: #71717a;
    flex-shrink: 0;
  }

  /* タブ */
  .lv-tabs {
    display: flex;
    gap: 2px;
    border-bottom: 1px solid #e4e4e7;
    margin-bottom: 24px;
  }

  .lv-tab {
    padding: 8px 18px;
    font-size: .875rem;
    font-weight: 500;
    color: #71717a;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: color .15s, border-color .15s;
  }

  .lv-tab:hover {
    color: #18181b;
  }

  .lv-tab.-active {
    color: #18181b;
    border-bottom-color: #18181b;
    font-weight: 600;
  }

  .lv-muted {
    color: #a1a1aa;
  }

  /* レイアウト */
  .lv-layout {
    display: grid;
    grid-template-columns: 230px 1fr;
    gap: 16px;
    align-items: start;
  }

  @media (max-width: 1100px) {
    .lv-layout {
      grid-template-columns: 1fr;
    }
  }

  .lv-layout__side {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .lv-layout.lv-layout--table {
    grid-template-columns: minmax(0, 1fr);
  }

  /* WordPress の管理バー直下に固定し、狭い画面ではログの表示領域を優先する。 */
  @media (min-width: 783px) and (min-height: 600px) {
    .lv-layout--table > .lv-layout__side {
      position: sticky;
      top: var(--wp-admin--admin-bar--height, 32px);
      z-index: 10;
    }
  }

  .lv-table-filter .lv-filter-fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(165px, 100%), 1fr));
    align-items: end;
    gap: 8px 12px;
  }

  .lv-table-filter .lv-side-field label {
    font-size: .625rem;
    letter-spacing: 0;
    white-space: nowrap;
  }

  .lv-layout--table :is(.lv-table-filter .lv-side-field > :is(input, select), .lv-period-select, .lv-custom-dates input, .lv-btn--filter) {
    height: 32px;
    min-height: 32px;
    border-radius: 6px;
    margin: 0;
    padding-block: 0;
    font-size: .75rem;
    line-height: normal;
  }

  .lv-layout--table :is(.lv-table-filter select, .lv-period-select) {
    padding-inline-end: 24px;
  }

  .lv-table-filter .lv-filter-actions {
    margin-top: 0;
  }

  .lv-table-filter .lv-top-period {
    flex-wrap: wrap;
  }

  .lv-filter-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 8px;
    border-top: 1px solid #f4f4f5;
  }

  .lv-layout--table .lv-top-checks {
    flex-wrap: wrap;
  }

  .lv-layout--table .lv-ip-panel {
    margin-bottom: 12px;
  }

  .lv-card.lv-log-table {
    overflow-x: auto;
  }

  .lv-log-table .lv-table {
    min-width: 680px;
  }

  .lv-operation-cell {
    width: 76px;
    white-space: nowrap;
  }

  .lv-row-toggle {
    display: inline-block;
    width: auto;
    white-space: nowrap;
  }

  .lv-diff-details {
    margin-top: 5px;
  }

  .lv-ip-panel > summary {
    cursor: pointer;
  }

  .lv-ip-panel > summary::after {
    content: '▸';
  }

  .lv-ip-panel[open] > summary::after {
    content: '▾';
  }

  /* カード・テーブル */
  .lv-card {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
  }

  .lv-table {
    border-collapse: collapse;
    width: 100%;
  }

  .lv-table thead {
    background: #fafafa;
    border-bottom: 1px solid #e4e4e7;
  }

  .lv-table th {
    padding: 10px 16px;
    text-align: left;
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .06em;
    white-space: nowrap;
  }

  .lv-table td {
    padding: 11px 16px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    vertical-align: top;
    line-height: 1.5;
  }

  .lv-table tbody tr:last-child td {
    border-bottom: none;
  }

  .lv-table tbody tr:hover td {
    background: #fafafa;
  }

  /* アコーディオン行 */
  .lv-row-main {
    cursor: pointer;
  }

  .lv-row-main:hover td {
    background: #f4f4f5 !important;
  }

  .lv-row-main td:first-child {
    border-left: 3px solid transparent;
    transition: border-color .15s;
  }

  .lv-row-main.-open td:first-child {
    border-left-color: #18181b;
  }

  .lv-row-detail td {
    background: #fafafa !important;
    padding: 12px 16px 16px;
  }

  .lv-row-detail {
    border-top: none !important;
  }

  /* 詳細グリッド */
  .lv-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 10px 20px;
  }

  .lv-detail-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .lv-detail-item--full {
    grid-column: 1 / -1;
  }

  .lv-detail-key {
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .04em;
  }

  /* 404バッジ */
  .lv-badge-404 {
    display: inline-block;
    margin-left: 6px;
    padding: 1px 6px;
    border-radius: 4px;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    font-size: .625rem;
    font-weight: 700;
  }

  .lv-badge.lv-status-badge {
    color: #52525b;
    background: #f4f4f5;
    border-color: #e4e4e7;
    font-variant-numeric: tabular-nums;
  }

  .lv-status-badge.-missing {
    color: #b91c1c;
    background: #fee2e2;
    border-color: #fecaca;
  }

  .lv-status-badge.-error {
    color: #9a3412;
    background: #ffedd5;
    border-color: #fed7aa;
  }

  /* バッジ */
  .lv-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 99px;
    border: 1px solid;
    font-size: .6875rem;
    font-weight: 600;
    white-space: nowrap;
    letter-spacing: .01em;
  }

  /* 詳細列 */
  .lv-detail-title {
    font-weight: 500;
    color: #18181b;
  }

  .lv-code {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .75rem;
    background: #f4f4f5;
    padding: 2px 7px;
    border-radius: 4px;
    color: #3f3f46;
  }

  .lv-mono {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .75rem;
  }

  .lv-user-link {
    color: #2271b1;
    text-decoration: none;
    font-weight: 500;
  }

  .lv-user-link:hover {
    text-decoration: underline;
  }

  /* diff */
  .lv-diff {
    margin-top: 8px;
    background: #18181b;
    color: #d4d4d4;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    line-height: 1.6;
    padding: 10px 12px;
    border-radius: 8px;
    max-height: 320px;
    overflow-y: auto;
    overflow-x: auto;
    word-break: break-all;
  }

  .lv-diff .del {
    color: #f87171;
    display: block;
  }

  .lv-diff .add {
    color: #86efac;
    display: block;
  }

  .lv-diff .ctx {
    color: #71717a;
    display: block;
  }

  /* ページネーション */
  .lv-pagination {
    display: flex;
    gap: 4px;
    margin-top: 16px;
    align-items: center;
    flex-wrap: wrap;
  }

  .lv-page-item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border: 1px solid #e4e4e7;
    border-radius: 7px;
    text-decoration: none;
    font-size: .8125rem;
    color: #3f3f46;
    background: #fff;
    transition: background .1s, border-color .1s;
    font-family: inherit;
  }

  .lv-page-item:hover {
    background: #f4f4f5;
    border-color: #d4d4d8;
    color: #18181b;
  }

  .lv-page-item.-current {
    background: #18181b;
    color: #fff;
    border-color: #18181b;
    font-weight: 600;
  }

  /* 空状態 */
  .lv-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 60px 0;
    color: #a1a1aa;
    font-size: .875rem;
    text-align: center;
  }

  .lv-empty-state p {
    margin: 0;
  }

  .lv-empty-state code {
    font-size: .75rem;
    background: #f4f4f5;
    padding: 3px 10px;
    border-radius: 4px;
    color: #71717a;
    font-family: 'Menlo', monospace;
  }

  /* ボタン */
  .lv-btn {
    display: block;
    width: 100%;
    text-align: center;
    padding: 7px 16px;
    font-size: .8125rem;
    font-weight: 600;
    border-radius: 7px;
    border: 1px solid #e4e4e7;
    background: #fff;
    color: #3f3f46;
    cursor: pointer;
    font-family: inherit;
    transition: background .15s;
    text-decoration: none;
  }

  .lv-btn:hover {
    background: #f4f4f5;
  }

  .lv-btn--primary {
    background: #18181b;
    color: #fff;
    border-color: #18181b;
  }

  .lv-btn--primary:hover {
    background: #3f3f46;
  }

  .lv-btn--reset {
    margin-top: 4px;
    color: #71717a;
  }

  .lv-filter-actions {
    display: flex;
    gap: 6px;
    align-items: center;
    margin-top: 8px;
  }

  .lv-btn--filter {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    width: auto;
    flex: 1;
  }

  .lv-btn--icon-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    flex-shrink: 0;
    color: #71717a;
    border-color: #e4e4e7;
  }

  .lv-btn--icon-reset:hover {
    color: #ef4444;
    border-color: #fca5a5;
    background: #fef2f2;
  }

  .lv-btn--sm {
    padding: 5px 10px;
    font-size: .75rem;
  }

  .lv-top-period {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .lv-period-select {
    font-size: .8125rem;
    padding: 3px 8px;
    border: 1px solid #d4d4d8;
    border-radius: 4px;
    background-color: #fff;
    color: #18181b;
    cursor: pointer;
    height: 28px;
  }

  .lv-custom-dates {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .lv-custom-dates[hidden] {
    display: none;
  }

  .lv-top-checks {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-left: 8px;
    border-left: 1px solid #e4e4e7;
    margin-left: 4px;
  }

  .lv-top-checks .lv-check-label {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: .8rem;
    color: #52525b;
    white-space: nowrap;
    cursor: pointer;
  }

  .lv-text-input--sm {
    padding: 3px 6px;
    font-size: .8125rem;
    width: 130px;
    height: 28px;
  }

  .lv-top-count {
    font-size: .8125rem;
    color: #52525b;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .lv-top-count strong {
    font-size: 1rem;
    color: #18181b;
  }

  .lv-top-date {
    font-size: .75rem;
    color: #a1a1aa;
  }

  .lv-top-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }

  /* URI列 */
  .lv-uri-cell {
    max-width: 340px;
  }

  .lv-uri-text {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: .75rem;
  }

  /* UA列 */
  .lv-ua-cell {
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    color: #3f3f46;
    word-break: break-all;
    min-width: 0;
  }

  /* パネル */
  .lv-panel {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
  }

  .lv-panel__head {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 12px 16px;
    font-size: .8125rem;
    font-weight: 600;
    color: #3f3f46;
    border-bottom: 1px solid #f4f4f5;
    background: #fafafa;
  }

  .lv-panel__head svg {
    color: #a1a1aa;
    flex-shrink: 0;
  }

  .lv-panel__count {
    margin-left: auto;
    font-size: .6875rem;
    font-weight: 500;
    color: #a1a1aa;
  }

  .lv-panel__empty {
    padding: 20px 16px;
    font-size: .8125rem;
    color: #a1a1aa;
    margin: 0;
    text-align: center;
  }

  /* 絞り込みフォーム */
  .lv-side-filter {
    padding: 10px 14px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .lv-side-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .lv-side-field label {
    font-size: .6875rem;
    font-weight: 600;
    color: #71717a;
    text-transform: uppercase;
    letter-spacing: .04em;
  }

  .lv-side-field select {
    width: 100%;
    padding: 6px 8px;
    font-size: .8125rem;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    background-color: #fafafa;
    color: #3f3f46;
    cursor: pointer;
  }

  .lv-side-field select:focus {
    outline: 2px solid #18181b;
    outline-offset: 1px;
  }

  .lv-text-input {
    padding: 6px 8px;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    font-size: .8125rem;
    width: 100%;
    color: #3f3f46;
    background: #fafafa;
  }

  .lv-text-input:focus {
    outline: 2px solid #18181b;
    outline-offset: 1px;
  }

  .lv-side-field--check {
    flex-direction: row;
    align-items: center;
  }

  .lv-check-label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: .8125rem;
    color: #3f3f46;
    cursor: pointer;
    text-transform: none;
    font-weight: 500;
    letter-spacing: 0;
  }

  .lv-side-meta {
    padding-top: 6px;
    font-size: .75rem;
    color: #71717a;
    border-top: 1px solid #f4f4f5;
    margin-top: 2px;
  }

  .lv-side-meta strong {
    color: #3f3f46;
    font-weight: 600;
  }

  /* 不審アクセス通知バナー */
  .lv-alert-banner {
    background: #fff;
    border: 1px solid #fca5a5;
    border-left: 4px solid #dc2626;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 16px;
  }

  .lv-alert-header {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #991b1b;
    font-size: .875rem;
    font-weight: 600;
    margin-bottom: 10px;
  }

  .lv-alert-header svg {
    color: #dc2626;
    flex-shrink: 0;
  }

  .lv-alert-counts {
    display: flex;
    gap: 6px;
    margin-left: auto;
  }

  .lv-alert-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    border-radius: 99px;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-alert-chip.-high {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }

  .lv-alert-chip.-medium {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
  }

  .lv-alert-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
  }

  .lv-alert-item {
    display: flex;
    flex-direction: column;
    gap: 0;
    font-size: .8125rem;
    padding: 6px 10px;
    border-radius: 6px;
  }

  .lv-alert-item.-high {
    background: #fef2f2;
  }

  .lv-alert-item.-medium {
    background: #fff7ed;
  }

  .lv-alert-label {
    font-weight: 600;
    color: #18181b;
    white-space: nowrap;
  }

  .lv-alert-item.-high .lv-alert-label {
    color: #991b1b;
  }

  .lv-alert-item.-medium .lv-alert-label {
    color: #9a3412;
  }

  .lv-alert-meta {
    font-size: .75rem;
    color: #71717a;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
  }

  .lv-alert-row {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
    padding: 2px 0;
  }

  .lv-alert-row:hover .lv-alert-label {
    text-decoration: underline;
  }

  .lv-alert-toggle-icon {
    margin-left: auto;
    color: #a1a1aa;
    transition: transform .15s;
    flex-shrink: 0;
  }

  .lv-alert-row[aria-expanded="true"] .lv-alert-toggle-icon {
    transform: rotate(180deg);
  }

  .lv-alert-detail {
    margin-top: 8px;
    overflow-x: auto;
  }

  .lv-alert-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .75rem;
  }

  .lv-alert-table th {
    background: #f4f4f5;
    padding: 4px 8px;
    text-align: left;
    white-space: nowrap;
    font-weight: 600;
    color: #52525b;
    border-bottom: 1px solid #e4e4e7;
  }

  .lv-alert-table td {
    padding: 4px 8px;
    vertical-align: top;
    border-bottom: 1px solid #f4f4f5;
    color: #3f3f46;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
  }

  .lv-alert-table tr:last-child td {
    border-bottom: none;
  }

  .lv-alert-table code {
    font-size: .75rem;
    word-break: break-all;
  }

  .lv-alert-ua {
    max-width: 300px;
    word-break: break-all;
    white-space: normal;
  }

  /* IP一覧 */
  .lv-ip-list {
    list-style: none;
    margin: 0;
    padding: 6px 0;
  }

  .lv-ip-item {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 12px;
    overflow: hidden;
  }

  .lv-ip-item:not(:last-child) {
    border-bottom: 1px solid #f9f9f9;
  }

  .lv-ip-bar {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    background: #f0f9ff;
    z-index: 0;
    transition: width .3s ease;
  }

  .lv-ip-addr {
    position: relative;
    font-family: 'Menlo', 'Monaco', 'Consolas', monospace;
    font-size: .6875rem;
    color: #3f3f46;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .lv-ip-cnt {
    position: relative;
    font-size: .6875rem;
    font-weight: 600;
    color: #2271b1;
    font-variant-numeric: tabular-nums;
    flex-shrink: 0;
  }

  /* ── タブバッジ（不審アクセス件数） ── */
  .lv-tab-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    margin-left: 6px;
    border-radius: 9px;
    background: #ef4444;
    color: #fff;
    font-size: .6875rem;
    font-weight: 700;
    line-height: 1;
  }

  /* ── アクセスタブのミニ通知バー ── */
  .lv-alert-mini {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    margin-bottom: 12px;
    background: #fef9c3;
    border: 1px solid #fde047;
    border-radius: 6px;
    font-size: .8125rem;
    color: #713f12;
  }

  .lv-alert-mini svg {
    flex-shrink: 0;
    color: #ca8a04;
  }

  .lv-alert-mini-link {
    margin-left: auto;
    color: #2271b1;
    text-decoration: none;
    font-weight: 500;
  }

  .lv-alert-mini-link:hover {
    text-decoration: underline;
  }

  /* ── suspicious タブ: サマリーカード ── */
  .lv-sus-summary-row {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }

  .lv-sus-stat {
    flex: 1;
    min-width: 100px;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 14px 16px;
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    gap: 4px;
  }

  .lv-sus-stat.-high {
    border-color: #fca5a5;
    background: #fff5f5;
  }

  .lv-sus-stat.-medium {
    border-color: #fcd34d;
    background: #fffbeb;
  }

  .lv-sus-stat__num {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1;
    font-variant-numeric: tabular-nums;
  }

  .lv-sus-stat.-high .lv-sus-stat__num {
    color: #dc2626;
  }

  .lv-sus-stat.-medium .lv-sus-stat__num {
    color: #d97706;
  }

  .lv-sus-stat__label {
    font-size: .75rem;
    color: #71717a;
  }

  /* ── IP リスト強化 ── */
  .lv-ip-bar-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
  }

  .lv-ip-cnt-chips {
    display: flex;
    gap: 2px;
  }

  .lv-ip-cnt-chip {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 4px;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-ip-cnt-chip.-high {
    background: #fee2e2;
    color: #b91c1c;
  }

  .lv-ip-cnt-chip.-medium {
    background: #fef9c3;
    color: #92400e;
  }

  .lv-ip-actions {
    margin-top: 4px;
  }

  .lv-ip-item.-blocked {
    opacity: .65;
    background: #f4f4f5;
  }

  /* ── ブロック/解除ボタン ── */
  .lv-btn--block {
    background: #dc2626;
    color: #fff;
    border: 1px solid #b91c1c;
    font-weight: 700;
  }

  .lv-btn--block:hover {
    background: #b91c1c;
    border-color: #991b1b;
  }

  .lv-btn--block:disabled {
    opacity: .6;
    cursor: not-allowed;
  }

  .lv-btn--unblock {
    background: #fff;
    color: #3f3f46;
    border: 1px solid #d4d4d8;
  }

  .lv-btn--unblock:hover {
    background: #f4f4f5;
  }

  .lv-btn--unblock:disabled {
    opacity: .6;
    cursor: not-allowed;
  }

  /* ── 検出種別リスト ── */
  .lv-label-list {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .lv-label-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 12px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    gap: 8px;
  }

  .lv-label-item:last-child {
    border-bottom: none;
  }

  .lv-label-item.-high {
    border-left: 3px solid #ef4444;
  }

  .lv-label-item.-medium {
    border-left: 3px solid #f59e0b;
  }

  .lv-label-name {
    flex: 1;
  }

  .lv-label-cnt {
    font-weight: 600;
    color: #52525b;
    font-size: .75rem;
  }

  /* ── ブロック済みIPリスト ── */
  .lv-blocked-list {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .lv-blocked-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 12px;
    border-bottom: 1px solid #f4f4f5;
    font-size: .8125rem;
    gap: 8px;
  }

  .lv-blocked-item:last-child {
    border-bottom: none;
  }

  /* ── 通知バナー ── */
  .lv-notice {
    padding: 10px 14px;
    border-radius: 6px;
    font-size: .8125rem;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .lv-notice--success {
    background: #f0fdf4;
    border: 1px solid #86efac;
    color: #15803d;
  }

  .lv-notice code {
    background: #dcfce7;
    padding: 1px 6px;
    border-radius: 3px;
    font-family: monospace;
    font-size: .8125rem;
  }

  /* ── 自動ブロック候補バナー ── */
  .lv-autoblock-banner {
    margin-bottom: 16px;
    padding: 12px 16px;
    background: #fff7ed;
    border: 1px solid #fed7aa;
    border-radius: 6px;
  }

  .lv-autoblock-banner__header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    color: #c2410c;
  }

  .lv-autoblock-banner__note {
    margin-left: auto;
    font-size: .6875rem;
    color: #9a3412;
    opacity: .75;
  }

  .lv-autoblock-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .8125rem;
  }

  .lv-autoblock-table th {
    padding: 6px 10px;
    text-align: left;
    font-weight: 600;
    color: #6b7280;
    background: #fff7ed;
    border-bottom: 1px solid #fed7aa;
    white-space: nowrap;
  }

  .lv-autoblock-table td {
    padding: 7px 10px;
    border-bottom: 1px solid #fef3c7;
    vertical-align: middle;
  }

  .lv-autoblock-table tr:last-child td {
    border-bottom: none;
  }

  .lv-autoblock-ip {
    font-size: .8125rem;
    font-weight: 700;
    color: #1e293b;
    font-family: monospace;
    background: none;
    padding: 0;
  }

  .lv-autoblock-cnt {
    white-space: nowrap;
    font-weight: 600;
  }

  .lv-autoblock-cnt.-high {
    color: #b91c1c;
  }

  .lv-autoblock-cnt.-medium {
    color: #92400e;
  }

  /* IP折りたたみ */
  .lv-ip-more {
    list-style: none;
    padding: 0;
    margin: 0;
  }

  .lv-ip-toggle {
    display: block;
    width: 100%;
    padding: 6px;
    margin-top: 4px;
    background: none;
    border: none;
    color: #6b7280;
    font-size: .75rem;
    cursor: pointer;
    text-align: center;
  }

  .lv-ip-toggle:hover {
    color: #374151;
    background: #f9fafb;
    border-radius: 4px;
  }

  /* ── リスクバッジ ── */
  .lv-badge-high {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    background: #fee2e2;
    color: #b91c1c;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-badge-medium {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    background: #fef9c3;
    color: #92400e;
    font-size: .6875rem;
    font-weight: 700;
  }

  .lv-blocked-row td {
    opacity: .55;
  }

  /* ── 不審アクセス: 期間選択バー ── */
  .lv-sus-period-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    flex-wrap: wrap;
  }

  .lv-sus-period-label {
    font-size: .8125rem;
    color: #71717a;
    white-space: nowrap;
  }

  .lv-sus-period-info {
    margin-left: 4px;
    font-size: .8125rem;
  }

  .lv-sus-apply-btn {
    display: inline-flex;
    width: auto;
    padding: 4px 10px;
  }

  /* ── 不審アクセス: 2カラムレイアウト（左メイン＋右サイド固定） ── */
  .lv-sus-layout {
    display: grid;
    grid-template-columns: 1fr 200px;
    gap: 16px;
    align-items: start;
  }

  @media (max-width: 1100px) {
    .lv-sus-layout {
      grid-template-columns: 1fr;
    }

    .lv-sus-layout__side {
      order: -1;
    }
  }

  .lv-sus-layout__side {
    display: flex;
    flex-direction: column;
    gap: 12px;
    position: sticky;
    top: 32px;
  }

  /* ── サブタブ（不審アクセス内） ── */
  .lv-subtabs {
    display: flex;
    gap: 2px;
    border-bottom: 1px solid #e4e4e7;
    margin-bottom: 20px;
  }

  .lv-subtab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 16px;
    font-size: .8125rem;
    font-weight: 500;
    color: #71717a;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: color .15s, border-color .15s;
  }

  .lv-subtab:hover {
    color: #18181b;
  }

  .lv-subtab.-active {
    color: #18181b;
    border-bottom-color: #18181b;
    font-weight: 600;
  }

  .lv-subtab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    border-radius: 9px;
    background: #e4e4e7;
    color: #3f3f46;
    font-size: .6875rem;
    font-weight: 700;
    line-height: 1;
  }

  .lv-subtab.-active .lv-subtab-count {
    background: #18181b;
    color: #fff;
  }

  /* ── パネルトグル（IP別ヒット数の折りたたみ） ── */
  .lv-panel__head--toggle {
    width: 100%;
    text-align: left;
    cursor: pointer;
    background: none;
    border: none;
    font: inherit;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: .8125rem;
    font-weight: 600;
    color: #3f3f46;
    border-bottom: none;
    background: #fafafa;
    border-radius: 12px;
    transition: background .1s;
  }

  .lv-panel__head--toggle:hover {
    background: #f4f4f5;
  }

  .lv-panel[data-open="true"] .lv-panel__head--toggle {
    border-radius: 12px 12px 0 0;
    border-bottom: 1px solid #f4f4f5;
  }

  .lv-panel__chevron {
    margin-left: auto;
    color: #a1a1aa;
    transition: transform .2s;
    flex-shrink: 0;
  }

  .lv-panel__head--toggle[aria-expanded="true"] .lv-panel__chevron {
    transform: rotate(180deg);
  }

  /* ── Toast通知 ── */
  #lv-toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    padding: 10px 18px;
    border-radius: 6px;
    background: #18181b;
    color: #fff;
    font-size: .875rem;
    z-index: 9999;
    pointer-events: none;
    opacity: 0;
    transition: opacity .2s;
  }

  #lv-toast.visible {
    opacity: 1;
  }

  /* 不審アクセスの調査画面 */
  .sus-view {
    --sus-ink: #18181b;
    --sus-muted: #71717a;
    --sus-border: #e4e4e7;
    --sus-surface: #fafafa;
    color: var(--sus-ink);
  }

  .sus-view [hidden] {
    display: none;
  }

  .sus-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 2px;
    padding: 5px 8px;
    background: #f4f4f5;
    border: 1px solid var(--sus-border);
    border-bottom: 0;
    border-radius: 9px 9px 0 0;
  }

  .sus-nav a {
    padding: 5px 10px;
    color: #52525b;
    border: 1px solid transparent;
    border-radius: 5px;
    font-size: .8125rem;
    text-decoration: none;
  }

  .sus-nav a:hover {
    color: var(--sus-ink);
    background: #fafafa;
  }

  .sus-nav a[aria-current] {
    color: var(--sus-ink);
    background: #fff;
    border-color: var(--sus-border);
    font-weight: 600;
  }

  .sus-nav + .lv-card {
    border-radius: 0 0 9px 9px;
  }

  .sus-workspace {
    display: grid;
    grid-template-columns: minmax(270px, 32%) minmax(0, 1fr);
  }

  .sus-list-pane {
    min-width: 0;
    padding: 18px;
    background: var(--sus-surface);
  }

  .sus-list-heading,
  .sus-detail-header,
  .sus-source-title,
  .sus-source-meta {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 12px;
  }

  .sus-list-heading h3,
  .sus-detail-header h3,
  .sus-blocklist h3 {
    margin: 0;
    color: var(--sus-ink);
    font-size: 16px;
    overflow-wrap: anywhere;
  }

  .sus-list-heading > span,
  .sus-auto-check,
  .sus-source-time,
  .sus-period-range,
  .sus-detail-status,
  .sus-detail-feedback,
  .sus-event-meta,
  .sus-empty {
    color: var(--sus-muted);
    font-size: 12px;
  }

  .sus-auto-check {
    display: flex;
    flex-wrap: wrap;
    gap: 2px 8px;
    margin: 8px 0 0;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--sus-border);
    font-variant-numeric: tabular-nums;
  }

  .sus-period-bar {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: end;
    gap: 8px;
    margin: 14px 0;
  }

  .sus-filter {
    display: grid;
    gap: 3px;
    font-size: 12px;
    font-weight: 600;
  }

  .sus-view .sus-select,
  .sus-view .sus-search,
  .sus-view .sus-date-input {
    width: 100%;
    max-width: none;
    min-height: 34px;
    margin: 0;
    border-color: #d4d4d8;
    border-radius: 6px;
    color: var(--sus-ink);
    font-size: 13px;
  }

  .sus-custom-dates {
    display: grid;
    grid-column: 1 / -1;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 5px;
  }

  .sus-period-range {
    grid-column: 1 / -1;
  }

  .sus-sources,
  .sus-timeline,
  .sus-blocklist ul {
    margin: 0;
    padding: 0;
    list-style: none;
  }

  .sus-sources {
    max-height: min(64vh, 680px);
    overflow: auto;
  }

  .sus-sources {
    border: 1px solid var(--sus-border);
    border-radius: 6px;
    background: #fff;
  }

  .sus-sources > li {
    margin: 0;
  }

  .sus-sources > li + li {
    border-top: 1px solid var(--sus-border);
  }

  .sus-source {
    display: grid;
    width: 100%;
    gap: 3px;
    padding: 7px 8px 7px 10px;
    color: var(--sus-ink);
    background: transparent;
    border: 0;
    border-inline-start: 3px solid var(--sus-risk-border, transparent);
    text-align: start;
    cursor: pointer;
  }

  .sus-source:hover {
    background: #f4f4f5;
  }

  .sus-source[aria-current] {
    background: #eff6ff;
    border-inline-start-color: var(--sus-risk-border, var(--sus-ink));
    box-shadow: inset 0 0 0 1px #93c5fd;
  }

  .sus-view .sus-source:focus-visible {
    outline-offset: -2px;
  }

  .sus-view :is(button, a):focus-visible {
    outline: 2px solid #50575e;
    outline-offset: 2px;
  }

  .sus-source code,
  .sus-blocklist code {
    padding: 0;
    color: inherit;
    background: transparent;
    font-weight: 600;
    overflow-wrap: anywhere;
  }

  .sus-source-status,
  .sus-http-status {
    display: inline-block;
    padding: 2px 7px;
    color: #52525b;
    background: #f4f4f5;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
  }

  .sus-source-status.-blocked {
    color: #3f3f46;
    background: #e4e4e7;
  }

  .sus-source-counts,
  .sus-event-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: baseline;
  }

  .sus-detail-pane,
  .sus-blocklist {
    min-width: 0;
    padding: 20px 24px;
  }

  .sus-detail-pane {
    display: flex;
    flex-direction: column;
    min-height: 0;
    padding: 12px 16px;
    border-inline-start: 3px solid var(--sus-risk-border, var(--sus-border));
  }

  .sus-view [data-risk="high"] {
    --sus-risk-border: #dc2626;
  }

  .sus-view [data-risk="medium"] {
    --sus-risk-border: #d97706;
  }

  .sus-detail-header {
    padding-bottom: 6px;
    border-bottom: 1px solid var(--sus-border);
  }

  .sus-detail-status,
  .sus-detail-feedback {
    margin: 3px 0;
  }

  .sus-detail-content {
    margin-top: 5px;
    flex: 1;
    min-height: 0;
    /* 履歴の件数でグリッドの高さを決めず、一覧と揃えた高さの中でスクロールする。 */
    contain: size;
    overflow: auto;
  }

  .sus-timeline {
    border-top: 1px solid var(--sus-border);
  }

  .sus-timeline > li {
    margin: 0;
    padding: 7px 0;
    border-bottom: 1px solid var(--sus-border);
  }

  .sus-event-heading {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    align-items: baseline;
    gap: 1px 8px;
  }

  .sus-event-risk {
    grid-column: 3;
    grid-row: 1;
    justify-self: end;
    white-space: nowrap;
  }

  .sus-event-meta {
    grid-column: 2;
    grid-row: 1;
  }

  .sus-timeline h4 {
    grid-column: 1;
    grid-row: 1;
    margin: 0;
    font-size: .8125rem;
    line-height: 1.3;
    overflow-wrap: anywhere;
  }

  .sus-event-time {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
  }

  .sus-event-uri {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 3px;
  }

  .sus-event-uri code {
    min-width: 0;
    padding: 0;
    overflow: hidden;
    color: #52525b;
    white-space: nowrap;
    text-overflow: ellipsis;
    background: transparent;
  }

  .sus-inline-btn {
    display: inline-block;
    width: auto;
  }

  .sus-apply {
    grid-column: 1 / -1;
  }

  .sus-active-filter {
    grid-column: 1 / -1;
    display: flex;
    justify-content: space-between;
    gap: 8px;
    padding: 5px 8px;
    background: #f4f4f5;
    border-radius: 5px;
    font-size: .75rem;
  }

  .sus-active-filter span {
    overflow-wrap: anywhere;
  }

  .sus-active-filter a {
    flex-shrink: 0;
  }

  .sus-ranking-ips {
    margin: 0 0 6px;
    padding: 0;
    list-style: none;
  }

  .sus-ranking-ips li {
    margin: 0;
  }

  .sus-ranking-ips span {
    color: var(--sus-muted);
    white-space: nowrap;
  }

  .sus-reference {
    padding: 18px 20px;
  }

  .sus-reference h3 {
    margin: 0;
  }

  .sus-reference p,
  .sus-reference dd {
    color: #52525b;
  }

  .sus-reference dl {
    display: grid;
    grid-template-columns: max-content minmax(0, 1fr);
    gap: 12px;
    padding: 14px 0;
    border-block: 1px solid var(--sus-border);
  }

  .sus-reference dd {
    margin: 0;
  }

  .sus-rule-table {
    overflow-x: auto;
    border: 1px solid var(--sus-border);
    border-radius: 7px;
  }

  .sus-rule-description {
    display: block;
    margin-top: 3px;
    color: #52525b;
    font-size: .75rem;
  }

  .sus-copy {
    flex: 0 0 auto;
    padding: 2px 4px;
    color: #52525b;
    background: transparent;
    border: 0;
    border-radius: 4px;
    font: inherit;
    font-size: .75rem;
    cursor: pointer;
  }

  .sus-copy:hover {
    background: #f4f4f5;
    color: var(--sus-ink);
  }

  .sus-back {
    display: none;
  }

  .sus-blocklist ul {
    max-width: 600px;
    margin-top: 12px;
    border-top: 1px solid var(--sus-border);
  }

  .sus-blocklist li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 0;
    border-bottom: 1px solid var(--sus-border);
  }

  @media (max-width: 800px) {
    .sus-workspace {
      display: block;
    }

    .sus-list-pane {
      border: 0;
    }

    .sus-detail-pane,
    .sus-workspace[data-detail-open] .sus-list-pane {
      display: none;
    }

    .sus-workspace[data-detail-open] .sus-detail-pane {
      display: flex;
    }

    .sus-back {
      display: inline-block;
      margin-bottom: 14px;
    }

    .sus-sources {
      max-height: none;
    }

    .sus-detail-content {
      flex: none;
      contain: none;
      overflow: visible;
    }

    .sus-event-heading {
      grid-template-columns: minmax(0, 1fr) auto;
    }

    .sus-event-risk {
      grid-column: 2;
    }

    .sus-timeline h4 {
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .sus-event-meta {
      grid-column: 1 / -1;
      grid-row: 2;
    }

  }
  .sus-auto-overview { margin-bottom: 12px; }
  .sus-auto-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px 18px; flex-wrap: wrap; }
  .sus-auto-heading .sus-auto-run {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    margin-inline-start: auto;
    min-height: 32px;
    padding-inline: 12px;
  }
  .sus-auto-overview .sus-auto-stats {
    grid-template-columns: repeat(auto-fit, minmax(min(150px, 100%), 1fr));
    gap: 8px 16px;
    margin: 10px 0 0;
    padding: 10px 0;
    font-size: .75rem;
  }
  .sus-auto-stats dt { color: #52525b; }
  .sus-auto-stats dd { margin: 0; font-weight: 600; }
  .sus-auto-result { margin: 10px 0 0; font-size: .75rem; }
  .sus-source-auto { display: block; margin-top: 4px; font-size: .75rem; color: #3f3f46; }
  .sus-source-auto strong { color: #18181b; font-variant-numeric: tabular-nums; }
  .sus-detail-current { margin: 0 0 3px; color: #1e40af; font-size: .75rem; font-weight: 700; }
  .sus-detail-pane:has(.sus-detail-current:not([hidden])) .sus-detail-header h3 {
    font-family: ui-monospace, monospace;
    font-size: clamp(1rem, 2vw, 1.375rem);
  }
  .sus-detail-totals { margin: 3px 0; color: #52525b; font-size: .75rem; }
  .sus-auto-detail { padding: 10px 12px; margin: 8px 0 4px; background: #fafafa; border: 1px solid #e4e4e7; border-radius: 8px; }
  .sus-auto-detail-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 14px; }
  .sus-auto-detail-head h4 { margin: 0; font-size: .8125rem; }
  .sus-auto-detail-head h4 span { margin-inline-start: 4px; color: #52525b; font-size: .6875rem; font-weight: 400; }
  .sus-auto-detail-head strong { font-size: 1.25rem; font-variant-numeric: tabular-nums; }
  .sus-auto-detail p { margin: 3px 0; font-size: .75rem; }
  .sus-auto-detail progress { display: block; width: 100%; height: 8px; margin-top: 6px; accent-color: #1e40af; }
  .sus-auto-detail-meta { display: flex; flex-wrap: wrap; gap: 6px 20px; margin: 8px 0 0; font-size: .75rem; }
  .sus-auto-detail-meta dt { color: #52525b; }
  .sus-auto-detail-meta dd { margin: 0; }
  .sus-history-panel { margin-bottom: 12px; padding: 14px 16px; }
  .sus-history-panel > p { margin: 6px 0 10px; }
  .sus-history-panel > .sus-rule-table { margin-top: 10px; }
  .sus-history-panel summary { color: var(--sus-ink); font-weight: 600; cursor: pointer; }
  .sus-history-panel .lv-table td { padding: 8px 12px; vertical-align: middle; }
  .sus-history-actions, .sus-whitelist-list li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 10px;
  }
  .sus-history-panel .lv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    min-height: 32px;
    padding: 4px 10px;
    white-space: nowrap;
  }
  .sus-whitelist-form > label { display: block; margin-bottom: 4px; font-size: .75rem; font-weight: 600; }
  .sus-whitelist-form .sus-search { width: min(100%, 17rem); min-height: 32px; }
  .sus-whitelist-list { margin: 10px 0 0; padding: 0; list-style: none; max-width: 24rem; }
  .sus-whitelist-list li { justify-content: space-between; margin: 0; padding: 6px 0; border-top: 1px solid var(--sus-border); }
</style>
