<script>
document.addEventListener('DOMContentLoaded', function () {
    // アクセスログは詳細ボタンと行クリックの両方で展開する。
    document.querySelectorAll('.lv-row-main').forEach(function (row) {
        var button = row.querySelector('button.lv-row-toggle');
        var detail = button && document.getElementById(button.getAttribute('aria-controls'));
        if (!detail) return;

        row.addEventListener('click', function () {
            var isOpen = !detail.hidden;
            detail.hidden = isOpen;
            row.classList.toggle('-open', !isOpen);
            button.setAttribute('aria-expanded', String(!isOpen));
            button.textContent = isOpen ? '詳細' : '閉じる';
        });
    });

    // アコーディオン（不審アクセスバナーの各カテゴリ展開）
    document.querySelectorAll('.lv-alert-row').forEach(function (row) {
        function toggle() {
            var targetId = row.dataset.susTarget;
            var detail = document.getElementById(targetId);
            if (!detail) return;
            var isOpen = !detail.hidden;
            detail.hidden = isOpen;
            row.setAttribute('aria-expanded', String(!isOpen));
        }
        row.addEventListener('click', toggle);
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggle();
            }
        });
    });
});

// 期間セレクト変更時にカスタム日付入力を表示/非表示（アクセスログ）
function onAccessPeriodChange(sel) {
    var custom = document.getElementById('access-custom-dates');
    if (sel.value === 'custom') {
        custom.hidden = false;
    } else {
        custom.hidden = true;
        sel.form.submit();
    }
}

// 期間セレクト変更時にカスタム日付入力を表示/非表示（アクティビティ）
function onActivityPeriodChange(sel) {
    var custom = document.getElementById('activity-custom-dates');
    if (sel.value === 'custom') {
        custom.hidden = false;
    } else {
        custom.hidden = true;
        sel.form.submit();
    }
}

// 期間セレクト変更時にカスタム日付入力を表示/非表示（不審アクセス）
function onSusPeriodChange(sel) {
    var custom = document.getElementById('sus-custom-dates');
    custom.hidden = sel.value !== 'custom';
}

// IP別ヒット数パネルの折りたたみトグル
function lvTogglePanel(btn, bodyId) {
    var body = document.getElementById(bodyId);
    if (!body) return;
    var isOpen = !body.hidden;
    body.hidden = isOpen;
    btn.setAttribute('aria-expanded', String(!isOpen));
    var panel = btn.closest('.lv-panel');
    if (panel) {
        panel.dataset.open = String(!isOpen);
    }
}

// IPブロック/解除 Ajax処理
(function () {
    var toast = document.createElement('div');
    toast.id = 'lv-toast';
    document.body.appendChild(toast);

    function showToast(msg, isError) {
        toast.textContent = msg;
        toast.style.background = isError ? '#dc2626' : '#18181b';
        toast.classList.add('visible');
        setTimeout(function () {
            toast.classList.remove('visible');
        }, 3000);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.lv-btn--block, .lv-btn--unblock');
        if (!btn) return;

        var ip = btn.dataset.ip;
        var nonce = btn.dataset.nonce;
        var isBlock = btn.classList.contains('lv-btn--block');
        var action = isBlock ? 'allmanage_block_ip' : 'allmanage_unblock_ip';

        btn.disabled = true;
        btn.textContent = '処理中…';

        var fd = new FormData();
        fd.append('action', action);
        fd.append('ip', ip);
        fd.append('nonce', nonce);

        fetch(ajaxurl, {
            method: 'POST',
            body: fd
        })
            .then(function (r) {
                return r.json();
            })
            .then(function (data) {
                if (data.success) {
                    showToast(isBlock ? ip + ' をブロックしました' : ip + ' のブロックを解除しました');
                    setTimeout(function () {
                        location.reload();
                    }, 800);
                } else {
                    showToast(data.data || 'エラーが発生しました', true);
                    btn.disabled = false;
                    btn.textContent = isBlock ? 'このIPをブロック' : 'ブロック解除';
                }
            })
            .catch(function () {
                showToast('通信エラーが発生しました', true);
                btn.disabled = false;
                btn.textContent = isBlock ? 'このIPをブロック' : 'ブロック解除';
            });
    });
}());

// 選択した接続元の検知履歴を共通ペインに表示する。
(function () {
    var workspace = document.querySelector('[data-sus-workspace]');
    if (!workspace) return;

    var pane = workspace.querySelector('.sus-detail-pane');
    var sources = workspace.querySelectorAll('.sus-source');
    var heading = workspace.querySelector('#sus-detail-heading');
    var status = workspace.querySelector('.sus-detail-status');
    var feedback = workspace.querySelector('.sus-detail-feedback');
    var content = workspace.querySelector('.sus-detail-content');
    var actions = workspace.querySelector('.sus-detail-actions');
    var homeUrl = new URL(workspace.dataset.homeUrl, window.location.href);
    var narrow = window.matchMedia('(max-width: 800px)');
    var requests = new Map();
    var selected = null;
    var selection = 0;

    function escHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    // 同じIPの履歴は再利用し、失敗した取得だけを再試行できるようにする。
    function getLogs(ip) {
        if (!requests.has(ip)) {
            var form = new FormData();
            form.append('action', 'allmanage_get_ip_logs');
            form.append('nonce', workspace.dataset.logNonce);
            form.append('ip', ip);
            form.append('period', 'custom');
            form.append('date_from', workspace.dataset.dateFrom);
            form.append('date_to', workspace.dataset.dateTo);
            form.append('uri', workspace.dataset.uriFilter);
            form.append('label', workspace.dataset.labelFilter);

            requests.set(ip, fetch(ajaxurl, { method: 'POST', body: form })
                .then(function (response) { return response.json(); })
                .then(function (result) {
                    if (!result.success || !Array.isArray(result.data?.logs)) {
                        throw new Error(typeof result.data === 'string' ? result.data : '検知履歴を取得できませんでした');
                    }
                    return result.data.logs;
                })
                .catch(function (error) {
                    requests.delete(ip);
                    throw error;
                }));
        }
        return requests.get(ip);
    }

    function renderLogs(logs) {
        var levels = { high: '高リスク', medium: '中リスク', low: '低リスク' };
        pane.dataset.risk = Object.keys(levels).find(function (level) {
            return logs.some(function (log) { return log.level === level; });
        }) || '';
        content.innerHTML = '<ol class="sus-timeline">' + logs.map(function (log) {
            var level = ['high', 'medium', 'low'].includes(log.level) ? log.level : 'low';
            var uri = log.uri || '';
            // REQUEST_URI は接続先のルートから始まるため、サブディレクトリを重複させない。
            if (uri && !/^[a-z][a-z0-9+.-]*:\/\//i.test(uri)) {
                uri = (uri.startsWith('/') ? homeUrl.origin : homeUrl.href) + uri;
            }
            var escapedUri = escHtml(uri);
            var label = escHtml(log.label);
            return '<li><div class="sus-event-heading">'
                + '<h4 title="' + label + '">' + label + '</h4>'
                + '<span class="sus-event-risk lv-badge-' + level + '">' + levels[level] + '</span>'
                + '<div class="sus-event-meta"><span class="sus-event-time">' + escHtml(log.datetime) + ' JST</span>'
                + (log.status ? '<span class="sus-http-status">HTTP ' + escHtml(log.status) + '</span>' : '')
                + '</div></div>'
                + (uri ? '<div class="sus-event-uri"><code title="' + escapedUri + '">' + escapedUri + '</code>'
                    + '<button type="button" class="sus-copy" aria-label="URLをコピー" data-uri="'
                    + escapedUri + '">コピー</button></div>' : '')
                + '</li>';
        }).join('') + '</ol>';
        content.scrollTop = 0;
    }

    function renderAction(source) {
        var ip = source.dataset.ip;
        if (ip === '不明') return;

        var blocked = source.dataset.blocked === '1';
        var button = document.createElement('button');
        button.type = 'button';
        button.className = blocked
            ? 'lv-btn lv-btn--sm sus-inline-btn lv-btn--unblock'
            : 'lv-btn lv-btn--sm sus-inline-btn lv-btn--block';
        button.dataset.ip = ip;
        button.dataset.nonce = blocked ? workspace.dataset.unblockNonce : workspace.dataset.blockNonce;
        button.textContent = blocked ? 'ブロック解除' : 'このIPをブロック';
        actions.appendChild(button);
    }

    function selectSource(source, focusDetail) {
        var current = ++selection;
        if (selected) selected.removeAttribute('aria-current');
        selected = source;
        source.setAttribute('aria-current', 'true');
        workspace.dataset.detailOpen = 'true';
        heading.textContent = source.dataset.ip === '不明' ? '接続元IP不明' : source.dataset.ip;
        status.hidden = false;
        status.textContent = source.dataset.status;
        delete pane.dataset.risk;
        actions.replaceChildren();
        content.replaceChildren();
        feedback.textContent = '検知履歴を読み込み中…';
        if (focusDetail) heading.focus({ preventScroll: true });

        getLogs(source.dataset.ip).then(function (logs) {
            // 切り替え前のリクエストが後から完了しても、選択中のIPの表示を維持する。
            if (selection !== current) return;
            feedback.textContent = logs.length ? logs.length + '件の検知' : '指定期間の検知履歴はありません';
            if (logs.length) {
                renderLogs(logs);
                renderAction(source);
            }
        }).catch(function (error) {
            if (selection !== current) return;
            feedback.textContent = error instanceof Error ? error.message : '検知履歴を取得できませんでした';
            var retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'lv-btn lv-btn--sm sus-inline-btn';
            retry.textContent = '再試行';
            retry.addEventListener('click', function () { selectSource(source, true); });
            content.replaceChildren(retry);
        });
    }

    sources.forEach(function (source) {
        source.addEventListener('click', function () { selectSource(source, narrow.matches); });
    });
    workspace.querySelector('.sus-back').addEventListener('click', function () {
        delete workspace.dataset.detailOpen;
        if (selected) selected.focus();
    });

    content.addEventListener('click', async function (event) {
        var button = event.target.closest('.sus-copy');
        if (!button) return;
        try {
            await navigator.clipboard.writeText(button.dataset.uri);
            button.textContent = 'コピー済み';
        } catch {
            button.textContent = 'コピー失敗';
        }
    });

    function selectFirstOnWideScreen() {
        if (!selected && !narrow.matches && sources.length) selectSource(sources[0], false);
    }

    narrow.addEventListener('change', selectFirstOnWideScreen);
    var directSource = Array.from(sources).find(function (source) {
        return workspace.dataset.labelFilter && source.dataset.ip === workspace.dataset.ipFilter;
    });
    if (directSource) {
        selectSource(directSource, false);
    } else {
        selectFirstOnWideScreen();
    }
    if (!sources.length) feedback.textContent = '表示する検知履歴はありません';
}());
</script>
