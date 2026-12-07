<?php

/**
 * 重複投稿削除ツールの管理画面ビュー
 *
 * @var string $post_type
 * @var string $label
 * @var string $nonce
 * @var string $ajax_url
 * @var string $ajax_preview
 * @var string $ajax_execute
 * @var string $back_url
 */
?>

<div class="wrap">
  <div class="dedup-tool">

    <div class="dedup-tool__header">
      <a class="dedup-back" href="<?php echo esc_url($back_url); ?>">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
          <path d="M10 12L6 8l4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        一覧に戻る
      </a>
      <h1>
        <?php echo esc_html($label); ?> <span class="dedup-tool__type">/ <?php echo esc_html($post_type); ?></span>
        <span class="dedup-tool__badge">重複削除</span>
      </h1>
    </div>

    <div class="dedup-tool__grid">

      <!-- 左：操作 -->
      <section class="dedup-section">
        <h2>操作</h2>
        <p class="dedup-note">post_title と post_content が完全一致する投稿を重複とみなします。<br>ID が小さい方（先着）を残し、それ以降を完全削除します。</p>

        <div class="dedup-actions">
          <button class="dedup-btn -preview" id="btn-preview">重複をプレビュー</button>
          <button class="dedup-btn -danger" id="btn-execute" disabled>削除を実行</button>
        </div>

        <p class="dedup-note -warn" id="execute-note" hidden>⚠ 上記の重複投稿を完全削除します。元に戻せません。</p>

        <div class="dedup-status" id="status"></div>
      </section>

      <!-- 右：プレビュー結果 -->
      <section class="dedup-section">
        <h2>プレビュー <span class="dedup-count" id="preview-count"></span></h2>
        <div class="dedup-preview" id="preview">
          <p class="dedup-empty">「重複をプレビュー」を押してください</p>
        </div>
      </section>

    </div>
  </div>
</div>

<script>
(function () {
  const ajaxUrl   = <?php echo wp_json_encode($ajax_url); ?>;
  const nonce     = <?php echo wp_json_encode($nonce); ?>;
  const postType  = <?php echo wp_json_encode($post_type); ?>;
  const PREVIEW   = <?php echo wp_json_encode($ajax_preview); ?>;
  const EXECUTE   = <?php echo wp_json_encode($ajax_execute); ?>;

  const $preview     = document.getElementById('preview');
  const $count       = document.getElementById('preview-count');
  const $status      = document.getElementById('status');
  const $btnPreview  = document.getElementById('btn-preview');
  const $btnExecute  = document.getElementById('btn-execute');
  const $executeNote = document.getElementById('execute-note');

  let previewGroups = [];

  function setStatus(msg, type = 'info') {
    $status.className = 'dedup-status -' + type;
    $status.textContent = msg;
  }

  function renderPreview(groups, deleteCount) {
    previewGroups = groups;
    $count.textContent = deleteCount > 0 ? deleteCount + ' 件削除対象' : '';

    if (groups.length === 0) {
      $preview.innerHTML = '<p class="dedup-empty" style="color:#15803d;">重複投稿は見つかりませんでした</p>';
      $btnExecute.disabled = true;
      $executeNote.hidden = true;
      return;
    }

    const table = document.createElement('table');
    table.className = 'dedup-table';
    table.innerHTML = '<thead><tr><th>残すID</th><th>削除するID</th><th>タイトル</th></tr></thead>';
    const tbody = document.createElement('tbody');
    for (const g of groups) {
      const tr = document.createElement('tr');
      const title = g.title.length > 60 ? g.title.substring(0, 60) + '…' : g.title;
      for (const v of [String(g.keep), g.delete.join(', '), title]) {
        const td = document.createElement('td');
        td.textContent = v;
        tr.appendChild(td);
      }
      tbody.appendChild(tr);
    }
    table.appendChild(tbody);
    $preview.innerHTML = '';
    $preview.appendChild(table);

    $btnExecute.disabled = false;
    $executeNote.hidden = false;
  }

  $btnPreview.addEventListener('click', async () => {
    $btnPreview.disabled = true;
    $btnExecute.disabled = true;
    setStatus('検索中…', 'info');

    const fd = new FormData();
    fd.append('action', PREVIEW);
    fd.append('_ajax_nonce', nonce);
    fd.append('post_type', postType);

    try {
      const r   = await fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
      const res = await r.json();
      if (!res.success) throw new Error(res.data?.message ?? '不明なエラー');
      renderPreview(res.data.groups, res.data.delete_count);
      setStatus(res.data.delete_count > 0 ? res.data.delete_count + ' 件の重複が見つかりました' : '重複なし', res.data.delete_count > 0 ? 'warn' : 'ok');
    } catch (e) {
      setStatus('エラー: ' + e.message, 'error');
    } finally {
      $btnPreview.disabled = false;
    }
  });

  $btnExecute.addEventListener('click', async () => {
    if (!confirm(previewGroups.length + ' グループの重複投稿を完全削除します。元に戻せません。')) return;

    $btnExecute.disabled = true;
    $btnPreview.disabled = true;
    setStatus('削除中…', 'info');

    const fd = new FormData();
    fd.append('action', EXECUTE);
    fd.append('_ajax_nonce', nonce);
    fd.append('post_type', postType);

    try {
      const r   = await fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
      const res = await r.json();
      if (!res.success) throw new Error(res.data?.message ?? '不明なエラー');
      const d = res.data;
      setStatus(d.deleted + ' 件を削除しました' + (d.failed.length ? '（失敗: ' + d.failed.join(', ') + '）' : ''), 'ok');
      $preview.innerHTML = '<p class="dedup-empty" style="color:#15803d;">削除完了しました</p>';
      $count.textContent = '';
      $executeNote.hidden = true;
    } catch (e) {
      setStatus('エラー: ' + e.message, 'error');
      $btnExecute.disabled = false;
    } finally {
      $btnPreview.disabled = false;
    }
  });
}());
</script>

<style>
  *, *::before, *::after { box-sizing: border-box; }
  #wpwrap { background: #fafafa; }
  #wpcontent { padding-right: 20px; }
  #wpfooter { display: none; }
  .notice { display: none !important; }
  .wrap { max-width: none; margin: 0; padding: 0; }

  .dedup-tool {
    padding: 48px 0;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  }

  .dedup-tool__header { margin-bottom: 32px; }

  .dedup-back {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.8125rem;
    color: #71717a;
    text-decoration: none;
    margin-bottom: 12px;
    transition: color 0.15s;
  }
  .dedup-back:hover { color: #18181b; }

  .dedup-tool__header h1 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.5rem;
    font-weight: 700;
    color: #18181b;
    margin: 0;
  }
  .dedup-tool__type { color: #a1a1aa; font-weight: 400; font-size: 1rem; }
  .dedup-tool__badge {
    font-size: 0.75rem;
    font-weight: 600;
    padding: 2px 10px;
    background: #fffbeb;
    color: #b45309;
    border-radius: 99px;
    border: 1px solid #fde68a;
  }

  .dedup-tool__grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 20px;
    align-items: start;
  }
  @media (max-width: 900px) { .dedup-tool__grid { grid-template-columns: 1fr; } }

  .dedup-section {
    background: #fff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    padding: 28px 32px;
  }
  .dedup-section h2 {
    font-size: 0.9375rem;
    font-weight: 600;
    color: #18181b;
    margin: 0 0 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f4f4f5;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .dedup-count {
    font-size: 0.75rem;
    font-weight: 600;
    color: #b45309;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 99px;
    padding: 1px 8px;
  }

  .dedup-note {
    font-size: 0.8125rem;
    color: #71717a;
    margin: 0 0 20px;
    line-height: 1.6;
  }
  .dedup-note.-warn { color: #b45309; }

  .dedup-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 16px;
  }

  .dedup-btn {
    padding: 10px 22px;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    transition: all 0.15s;
    font-family: inherit;
  }
  .dedup-btn.-preview { background: #f4f4f5; color: #18181b; }
  .dedup-btn.-preview:hover { background: #e4e4e7; }
  .dedup-btn.-danger { background: #b45309; color: #fff; }
  .dedup-btn.-danger:hover { background: #92400e; }
  .dedup-btn:disabled { opacity: 0.4; cursor: not-allowed; }

  .dedup-status {
    font-size: 0.8125rem;
    padding: 8px 12px;
    border-radius: 6px;
    min-height: 36px;
    display: flex;
    align-items: center;
  }
  .dedup-status.-info  { background: #f0f9ff; color: #0369a1; }
  .dedup-status.-ok    { background: #f0fdf4; color: #15803d; }
  .dedup-status.-warn  { background: #fffbeb; color: #b45309; }
  .dedup-status.-error { background: #fef2f2; color: #dc2626; }

  .dedup-preview { overflow-x: auto; }
  .dedup-empty { color: #a1a1aa; font-size: 0.875rem; font-style: italic; }

  .dedup-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8125rem;
  }
  .dedup-table th {
    text-align: left;
    padding: 8px 12px;
    background: #f4f4f5;
    color: #52525b;
    font-weight: 600;
    border-bottom: 1px solid #e4e4e7;
  }
  .dedup-table td {
    padding: 8px 12px;
    border-bottom: 1px solid #f4f4f5;
    color: #3f3f46;
    vertical-align: top;
  }
  .dedup-table tr:last-child td { border-bottom: none; }
</style>
