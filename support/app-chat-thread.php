<?php
/**
 * Support app — full-screen conversation view (standalone, like the customer
 * chat page). Same iOS-safe viewport handling since agents use this on phones too.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/chat.php';
require_once dirname(__DIR__) . '/includes/chat_ws.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';
ab_require_admin();
ab_require_permission('communication.view');

$tid = (int) ($_GET['id'] ?? 0);
$thread = $tid > 0 ? ab_chat_thread($tid) : null;
if (!$thread) {
    header('Location: app-chat');
    exit;
}
$custStmt = ab_db()->prepare('SELECT name, email FROM customers WHERE id = ? LIMIT 1');
$custStmt->execute([(int) $thread['customer_id']]);
$customer = $custStmt->fetch() ?: ['name' => 'Customer', 'email' => ''];

$messages = ab_chat_messages($tid, 0, 200);
ab_chat_mark_read($tid, 'admin');
$wsConfig = ab_chat_ws_client_config('thread', $tid);
$canManage = ab_admin_can('communication.manage');
$eligibleAgents = $canManage ? ab_chat_eligible_agents() : [];
$assignedId = (int) ($thread['assigned_admin_id'] ?? 0);
$assignedName = '';
foreach ($eligibleAgents as $a) {
    if ((int) $a['id'] === $assignedId) {
        $assignedName = (string) $a['name'];
        break;
    }
}
if ($assignedName === '' && $assignedId > 0) {
    $aStmt = ab_db()->prepare('SELECT name FROM admins WHERE id = ? LIMIT 1');
    $aStmt->execute([$assignedId]);
    $assignedName = (string) ($aStmt->fetchColumn() ?: '');
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0B0C0A">
<?php ab_theme_boot(); ?>
<title><?= ab_h((string) $customer['name']) ?> — Chat</title>
<link rel="icon" href="<?= ab_h(ab_base_path() . '/logo/favicon.png') ?>" type="image/png">
<?php require_once dirname(__DIR__) . '/includes/fonts.php'; ab_fonts_link(); ab_theme_assets(ab_base_path()); ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { darkMode: 'class', theme: { extend: {
    fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
    colors: {
        brand: { 50:'#f5f6f2',100:'#e6e9de',500:'#0B0C0A',950:'#0f110c' },
        olive: { 300:'#abb295',700:'#3f4430' },
        dark: { DEFAULT:'#0B0C0A', surface:'#121410', card:'#161a12', border:'#1E221A', muted:'#8a9080' }
    }
}}};
</script>
<style>
    html, body { font-family: 'Violet Sans', system-ui, sans-serif; }
    #chat-app { height: 100vh; height: 100dvh; }
    .bubble { max-width: 78%; word-wrap: break-word; overflow-wrap: anywhere; white-space: pre-wrap; }
    .msg-scroll { -webkit-overflow-scrolling: touch; }
    #chat-input { font-size: 16px; scrollbar-width: none; -ms-overflow-style: none; }
    #chat-input::-webkit-scrollbar { display: none; }
</style>
</head>
<body class="bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 antialiased overscroll-none">
<div id="chat-app" class="w-full flex flex-col overflow-hidden">
    <header class="shrink-0 flex items-center gap-3 px-3 sm:px-5 py-3 bg-white dark:bg-dark-surface border-b border-neutral-100 dark:border-dark-border"
        style="padding-top: max(0.75rem, env(safe-area-inset-top));">
        <a href="app-chat" aria-label="Back" class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:bg-neutral-100 dark:hover:bg-white/5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div class="w-10 h-10 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center font-fancy font-bold shrink-0">
            <?= ab_h(strtoupper(mb_substr((string) $customer['name'], 0, 1))) ?>
        </div>
        <div class="min-w-0 flex-1">
            <p class="font-fancy font-extrabold text-sm text-neutral-900 dark:text-white truncate"><?= ab_h((string) $customer['name']) ?></p>
            <p class="text-[11px] text-neutral-400 truncate"><?= ab_h((string) $customer['email']) ?></p>
        </div>
        <?php if ($canManage): ?>
        <button type="button" id="close-thread-btn" class="shrink-0 text-[10px] font-bold uppercase text-red-500 border border-red-200 dark:border-red-900/50 rounded-full px-2.5 py-1.5">Complete</button>
        <?php endif; ?>
    </header>

    <?php if ($canManage): ?>
    <div class="shrink-0 flex items-center gap-2 px-3 sm:px-5 py-2 bg-white dark:bg-dark-surface border-b border-neutral-100 dark:border-dark-border overflow-x-auto app-scroll">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wide px-2 py-1 rounded-full <?= $assignedName === '' ? 'bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted' : 'bg-olive-100 text-olive-800 dark:bg-olive-900/30 dark:text-olive-300' ?>">
            <?= $assignedName === '' ? 'Unassigned' : 'Assigned: ' . ab_h($assignedName) ?>
        </span>
        <?php if ($assignedId !== ab_current_admin_id()): ?>
        <button type="button" id="take-thread-btn" class="shrink-0 text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 border border-olive-200 dark:border-dark-border rounded-full px-2.5 py-1">Take</button>
        <?php endif; ?>
        <?php if ($eligibleAgents !== []): ?>
        <select id="transfer-select" class="shrink-0 text-[10px] font-bold uppercase bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-full px-2 py-1">
            <option value="">Transfer to…</option>
            <?php foreach ($eligibleAgents as $a): if ((int) $a['id'] === $assignedId) continue; ?>
            <option value="<?= (int) $a['id'] ?>"><?= ab_h((string) $a['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <main id="msg-list" class="msg-scroll flex-1 overflow-y-auto px-3 sm:px-5 py-4 space-y-3">
        <?php foreach ($messages as $m):
            $mine = $m['sender_type'] === 'admin';
        ?>
        <div class="flex <?= $mine ? 'justify-end' : 'justify-start' ?>" data-msg-id="<?= (int) $m['id'] ?>">
            <div class="bubble <?= $mine
                ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 rounded-2xl rounded-br-sm'
                : 'bg-white dark:bg-dark-card text-neutral-800 dark:text-neutral-100 rounded-2xl rounded-bl-sm shadow-sm' ?> px-4 py-2.5">
                <?php if (!$mine): ?>
                <p class="text-[10px] font-bold uppercase tracking-wide opacity-50 mb-0.5"><?= ab_h(ab_chat_sender_label((string) $m['sender_type'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($m['attachment_url'])): ?>
                <a href="<?= ab_h((string) $m['attachment_url']) ?>" target="_blank" rel="noopener">
                    <img src="<?= ab_h((string) $m['attachment_url']) ?>" loading="lazy" class="rounded-lg max-w-full mb-1 cursor-zoom-in" alt="Attached image">
                </a>
                <?php endif; ?>
                <?php if (trim((string) $m['body']) !== ''): ?>
                <p class="text-[13.5px] leading-relaxed"><?= nl2br(ab_h((string) $m['body'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </main>

    <?php if ($canManage): ?>
    <div id="attach-preview-row" class="hidden shrink-0 px-3 sm:px-5 pt-2 bg-white dark:bg-dark-surface">
        <div class="relative inline-block">
            <img id="attach-preview-img" src="" class="h-16 w-16 object-cover rounded-lg border border-neutral-200 dark:border-dark-border">
            <button type="button" id="attach-preview-remove" aria-label="Remove image"
                class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-neutral-900 text-white flex items-center justify-center text-[10px]">✕</button>
        </div>
    </div>
    <form id="chat-form" class="shrink-0 flex items-end gap-2 px-3 sm:px-5 py-2.5 bg-white dark:bg-dark-surface border-t border-neutral-100 dark:border-dark-border"
        style="padding-bottom: max(0.625rem, env(safe-area-inset-bottom));">
        <input type="file" id="attach-input" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
        <button type="button" id="attach-btn" aria-label="Attach image"
            class="shrink-0 w-11 h-11 rounded-full flex items-center justify-center text-neutral-400 dark:text-dark-muted hover:bg-neutral-100 dark:hover:bg-white/5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8v8a5 5 0 01-10 0V6a3 3 0 016 0v9a1 1 0 01-2 0V8"/></svg>
        </button>
        <textarea id="chat-input" rows="1" placeholder="Reply as support…"
            class="flex-1 resize-none max-h-28 bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-2xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700"></textarea>
        <button type="submit" aria-label="Send" class="shrink-0 w-11 h-11 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center hover:opacity-90">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>
    <?php else: ?>
    <div class="shrink-0 px-4 py-3 text-center text-xs text-neutral-400 bg-white dark:bg-dark-surface border-t border-neutral-100 dark:border-dark-border">Read-only — you don't have permission to reply.</div>
    <?php endif; ?>
</div>

<script>
(function () {
    var app = document.getElementById('chat-app');
    var list = document.getElementById('msg-list');
    var form = document.getElementById('chat-form');
    var input = document.getElementById('chat-input');
    var closeBtn = document.getElementById('close-thread-btn');
    var threadId = <?= (int) $tid ?>;
    var csrf = <?= json_encode(ab_csrf_token()) ?>;
    var lastId = <?= (int) ($messages === [] ? 0 : end($messages)['id']) ?>;
    var attachBtn = document.getElementById('attach-btn');
    var attachInput = document.getElementById('attach-input');
    var attachPreviewRow = document.getElementById('attach-preview-row');
    var attachPreviewImg = document.getElementById('attach-preview-img');
    var attachPreviewRemove = document.getElementById('attach-preview-remove');
    var stagedImage = null;

    function setAppHeight() {
        var h = (window.visualViewport ? window.visualViewport.height : window.innerHeight);
        app.style.height = h + 'px';
    }
    setAppHeight();
    window.addEventListener('resize', setAppHeight);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', setAppHeight);
        window.visualViewport.addEventListener('scroll', setAppHeight);
    }

    function scrollToBottom(smooth) {
        list.scrollTo({ top: list.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
    }
    scrollToBottom(false);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () { scrollToBottom(false); });
    }
    input?.addEventListener('focus', function () {
        setTimeout(function () { setAppHeight(); scrollToBottom(false); }, 50);
    });
    input?.addEventListener('input', function () {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 112) + 'px';
    });

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }
    function appendMessage(m) {
        if (list.querySelector('[data-msg-id="' + m.id + '"]')) return;
        var mine = m.sender_type === 'admin';
        var wrap = document.createElement('div');
        wrap.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
        wrap.setAttribute('data-msg-id', m.id);
        var bubble = document.createElement('div');
        bubble.className = 'bubble px-4 py-2.5 ' + (mine
            ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 rounded-2xl rounded-br-sm'
            : 'bg-white dark:bg-dark-card text-neutral-800 dark:text-neutral-100 rounded-2xl rounded-bl-sm shadow-sm');
        if (!mine) {
            var label = document.createElement('p');
            label.className = 'text-[10px] font-bold uppercase tracking-wide opacity-50 mb-0.5';
            label.textContent = m.sender_type === 'ai' ? 'Armor AI' : 'Customer';
            bubble.appendChild(label);
        }
        if (m.attachment_url) {
            var link = document.createElement('a');
            link.href = m.attachment_url;
            link.target = '_blank';
            link.rel = 'noopener';
            var img = document.createElement('img');
            img.src = m.attachment_url;
            img.loading = 'lazy';
            img.alt = 'Attached image';
            img.className = 'rounded-lg max-w-full mb-1 cursor-zoom-in';
            link.appendChild(img);
            bubble.appendChild(link);
        }
        if (m.body) {
            var body = document.createElement('p');
            body.className = 'text-[13.5px] leading-relaxed';
            body.innerHTML = escapeHtml(m.body).replace(/\n/g, '<br>');
            bubble.appendChild(body);
        }
        wrap.appendChild(bubble);
        list.appendChild(wrap);
        lastId = Math.max(lastId, m.id);
    }

    function clearStagedImage() {
        stagedImage = null;
        if (attachInput) attachInput.value = '';
        attachPreviewRow?.classList.add('hidden');
        if (attachPreviewImg) attachPreviewImg.src = '';
    }
    attachBtn?.addEventListener('click', function () { attachInput.click(); });
    attachInput?.addEventListener('change', function () {
        var file = attachInput.files && attachInput.files[0];
        if (!file) return;
        stagedImage = file;
        attachPreviewImg.src = URL.createObjectURL(file);
        attachPreviewRow.classList.remove('hidden');
    });
    attachPreviewRemove?.addEventListener('click', clearStagedImage);

    function poll() {
        fetch('chat-api?thread=' + threadId + '&after=' + lastId, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                var stick = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
                (d.messages || []).forEach(appendMessage);
                if (stick) scrollToBottom(true);
            });
    }
    var POLL_FAST = 3000;
    var POLL_SLOW = 20000;
    var pollTimer = setInterval(poll, POLL_FAST);
    function setPollInterval(ms) {
        clearInterval(pollTimer);
        pollTimer = setInterval(poll, ms);
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

    // Real-time push — falls back to the polling above if unconfigured/disconnected.
    var AB_WS = <?= $wsConfig ? json_encode($wsConfig) : 'null' ?>;
    var wsSocket = null;
    var wsReconnectTimer = null;
    function connectWs() {
        if (!AB_WS) return;
        try { wsSocket = new WebSocket(AB_WS.public_url); } catch (e) { return; }
        wsSocket.onopen = function () {
            wsSocket.send(JSON.stringify({ type: 'subscribe', scope: 'thread', thread_id: threadId, token: AB_WS.token }));
        };
        wsSocket.onmessage = function (evt) {
            var data;
            try { data = JSON.parse(evt.data); } catch (e) { return; }
            if (data.type === 'subscribed') {
                setPollInterval(POLL_SLOW);
            } else if (data.type === 'message') {
                var stick = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
                appendMessage(data.message);
                if (stick) scrollToBottom(true);
            }
        };
        wsSocket.onclose = wsSocket.onerror = function () {
            setPollInterval(POLL_FAST);
            wsSocket = null;
            clearTimeout(wsReconnectTimer);
            wsReconnectTimer = setTimeout(connectWs, 4000);
        };
    }
    connectWs();

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var body = input.value.trim();
            var image = stagedImage;
            if (!body && !image) return;
            input.value = '';
            input.style.height = 'auto';
            clearStagedImage();

            var sendPromise;
            if (image) {
                var fd = new FormData();
                fd.append('action', 'send');
                fd.append('thread', threadId);
                fd.append('body', body);
                fd.append('after', lastId);
                fd.append('csrf', csrf);
                fd.append('image', image);
                sendPromise = fetch('chat-api', { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
            } else {
                sendPromise = fetch('chat-api', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ action: 'send', thread: threadId, body: body, after: lastId, csrf: csrf })
                });
            }

            sendPromise
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) return;
                    (d.messages || []).forEach(appendMessage);
                    scrollToBottom(true);
                });
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
        });
    }

    closeBtn?.addEventListener('click', function () {
        if (!confirm('Mark this conversation complete?')) return;
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'close', thread: threadId, csrf: csrf })
        }).then(function () { window.location.href = 'app-chat'; });
    });

    var takeBtn = document.getElementById('take-thread-btn');
    takeBtn?.addEventListener('click', function () {
        takeBtn.disabled = true;
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'take', thread: threadId, csrf: csrf })
        }).then(function () { window.location.reload(); });
    });

    var transferSelect = document.getElementById('transfer-select');
    transferSelect?.addEventListener('change', function () {
        var agentId = parseInt(transferSelect.value, 10);
        if (!agentId) return;
        if (!confirm('Transfer this conversation?')) { transferSelect.value = ''; return; }
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'transfer', thread: threadId, agent_id: agentId, csrf: csrf })
        }).then(function () { window.location.reload(); });
    });
})();
</script>
</body>
</html>
