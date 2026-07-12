<?php
/**
 * Support app — live chat inbox (desktop). Split list/conversation pane; AJAX via chat-api.php.
 */
declare(strict_types=1);
$ab_support_title = 'Live chat';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/chat.php';
require_once dirname(__DIR__) . '/includes/chat_ws.php';
ab_require_admin();
ab_require_permission('communication.view');

$canManage = ab_admin_can('communication.manage');
$currentAdminId = ab_current_admin_id();
$threads = ab_chat_threads_admin('unassigned', 100, $currentAdminId);
$eligibleAgents = ab_chat_eligible_agents();
$wsConfig = ab_chat_ws_client_config('agent');
require __DIR__ . '/_layout_start.php';
?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden" style="height: calc(100vh - 10rem); min-height: 28rem;">
    <div class="flex h-full">
        <!-- THREAD LIST -->
        <div id="chat-list-pane" class="w-full md:w-80 shrink-0 border-r border-neutral-100 dark:border-dark-border flex flex-col">
            <div class="shrink-0 px-4 py-3 border-b border-neutral-100 dark:border-dark-border flex items-center justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted">Conversations</p>
                <select id="thread-filter" class="text-xs bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-2 py-1">
                    <option value="unassigned" selected>Unassigned</option>
                    <option value="mine">Mine</option>
                    <option value="human">Needs human</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <ul id="thread-list" class="flex-1 overflow-y-auto panel-scroll divide-y divide-neutral-100 dark:divide-dark-border">
                <?php if ($threads === []): ?>
                <li class="px-4 py-8 text-center text-xs text-neutral-400">No conversations yet.</li>
                <?php else: foreach ($threads as $t): ?>
                <li>
                    <button type="button" class="thread-item w-full text-left px-4 py-3 hover:bg-neutral-50 dark:hover:bg-white/[0.03] transition-colors"
                        data-thread-id="<?= (int) $t['id'] ?>"
                        data-assigned-id="<?= (int) ($t['assigned_admin_id'] ?? 0) ?>"
                        data-assigned-name="<?= ab_h((string) ($t['assigned_name'] ?? '')) ?>">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <p class="text-sm font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $t['customer_name']) ?></p>
                            <?php if ((int) $t['unread'] > 0): ?>
                            <span class="shrink-0 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center"><?= (int) $t['unread'] ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-neutral-400 truncate"><?= ab_h((string) ($t['last_body'] ?? 'No messages yet')) ?></p>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full <?= $t['mode'] === 'human' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' ?>">
                                <?= $t['mode'] === 'human' ? 'Needs human' : 'Armor AI handling' ?>
                            </span>
                            <span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full <?= empty($t['assigned_name']) ? 'bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted' : 'bg-olive-100 text-olive-800 dark:bg-olive-900/30 dark:text-olive-300' ?>">
                                <?= empty($t['assigned_name']) ? 'Unassigned' : ab_h((string) $t['assigned_name']) ?>
                            </span>
                        </div>
                    </button>
                </li>
                <?php endforeach; endif; ?>
            </ul>
        </div>

        <!-- CONVERSATION -->
        <div id="chat-convo-pane" class="hidden md:flex flex-1 min-w-0 flex-col">
            <div id="convo-empty" class="flex-1 flex items-center justify-center text-sm text-neutral-400">Select a conversation</div>
            <div id="convo-active" class="hidden flex-1 flex flex-col min-h-0">
                <div class="shrink-0 px-4 py-3 border-b border-neutral-100 dark:border-dark-border flex items-center gap-3">
                    <button type="button" id="convo-back" class="md:hidden w-8 h-8 rounded-[5px] flex items-center justify-center text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <p id="convo-name" class="text-sm font-bold text-neutral-900 dark:text-white truncate"></p>
                        <p id="convo-email" class="text-[11px] text-neutral-400 truncate"></p>
                    </div>
                    <?php if ($canManage): ?>
                    <button type="button" id="convo-close" class="text-[11px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline shrink-0">Complete</button>
                    <?php endif; ?>
                </div>
                <?php if ($canManage): ?>
                <div class="shrink-0 flex items-center gap-2 px-4 py-2 border-b border-neutral-100 dark:border-dark-border overflow-x-auto app-scroll">
                    <span id="convo-assigned-badge" class="shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-1 rounded-full bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted">Unassigned</span>
                    <button type="button" id="convo-take" class="hidden shrink-0 text-[9px] font-bold uppercase text-olive-700 dark:text-olive-300 border border-olive-200 dark:border-dark-border rounded-full px-2 py-1">Take</button>
                    <select id="convo-transfer" class="shrink-0 text-[9px] font-bold uppercase bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-full px-2 py-1">
                        <option value="">Transfer to…</option>
                        <?php foreach ($eligibleAgents as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"><?= ab_h((string) $a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div id="convo-messages" class="flex-1 overflow-y-auto panel-scroll px-4 py-4 space-y-3"></div>
                <?php if ($canManage): ?>
                <div id="convo-attach-preview" class="hidden shrink-0 px-4 pt-2">
                    <div class="relative inline-block">
                        <img id="convo-attach-preview-img" src="" class="h-16 w-16 object-cover rounded-lg border border-neutral-200 dark:border-dark-border">
                        <button type="button" id="convo-attach-preview-remove" aria-label="Remove image"
                            class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-neutral-900 text-white flex items-center justify-center text-[10px]">✕</button>
                    </div>
                </div>
                <form id="convo-form" class="shrink-0 flex items-end gap-2 px-4 py-3 border-t border-neutral-100 dark:border-dark-border">
                    <input type="file" id="convo-attach-input" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
                    <button type="button" id="convo-attach-btn" aria-label="Attach image"
                        class="shrink-0 w-9 h-9 rounded-[5px] flex items-center justify-center text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5">
                        <svg class="w-4.5 h-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8v8a5 5 0 01-10 0V6a3 3 0 016 0v9a1 1 0 01-2 0V8"/></svg>
                    </button>
                    <textarea id="convo-input" rows="1" placeholder="Reply as support…"
                        class="flex-1 resize-none max-h-24 bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700"></textarea>
                    <button type="submit" class="shrink-0 bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Send</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var listPane = document.getElementById('chat-list-pane');
    var convoPane = document.getElementById('chat-convo-pane');
    var threadList = document.getElementById('thread-list');
    var filterSel = document.getElementById('thread-filter');
    var convoEmpty = document.getElementById('convo-empty');
    var convoActive = document.getElementById('convo-active');
    var convoName = document.getElementById('convo-name');
    var convoEmail = document.getElementById('convo-email');
    var convoMessages = document.getElementById('convo-messages');
    var convoForm = document.getElementById('convo-form');
    var convoInput = document.getElementById('convo-input');
    var convoBack = document.getElementById('convo-back');
    var convoClose = document.getElementById('convo-close');
    var convoAssignedBadge = document.getElementById('convo-assigned-badge');
    var convoTake = document.getElementById('convo-take');
    var convoTransfer = document.getElementById('convo-transfer');
    var convoAttachBtn = document.getElementById('convo-attach-btn');
    var convoAttachInput = document.getElementById('convo-attach-input');
    var convoAttachPreview = document.getElementById('convo-attach-preview');
    var convoAttachPreviewImg = document.getElementById('convo-attach-preview-img');
    var convoAttachPreviewRemove = document.getElementById('convo-attach-preview-remove');
    var stagedImage = null;
    var csrf = <?= json_encode(ab_csrf_token()) ?>;
    var canManage = <?= $canManage ? 'true' : 'false' ?>;
    var currentAdminId = <?= (int) $currentAdminId ?>;
    var eligibleAgents = <?= json_encode(array_map(static fn ($a) => ['id' => (int) $a['id'], 'name' => $a['name']], $eligibleAgents)) ?>;

    var activeThreadId = 0;
    var lastId = 0;
    var pollTimer = null;

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function renderMessage(m) {
        if (convoMessages.querySelector('[data-id="' + m.id + '"]')) return;
        var mine = m.sender_type === 'admin';
        var wrap = document.createElement('div');
        wrap.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
        wrap.setAttribute('data-id', m.id);
        var bubble = document.createElement('div');
        bubble.className = 'max-w-[75%] px-3.5 py-2 rounded-2xl text-[13px] leading-relaxed ' + (mine
            ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 rounded-br-sm'
            : 'bg-[#F4F5F7] dark:bg-dark text-neutral-800 dark:text-neutral-100 rounded-bl-sm');
        var label = document.createElement('p');
        label.className = 'text-[9px] font-bold uppercase tracking-wide opacity-50 mb-0.5';
        label.textContent = m.sender_type === 'admin' ? 'You' : (m.sender_type === 'ai' ? 'Armor AI' : 'Customer');
        bubble.appendChild(label);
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
            body.innerHTML = escapeHtml(m.body).replace(/\n/g, '<br>');
            bubble.appendChild(body);
        }
        wrap.appendChild(bubble);
        convoMessages.appendChild(wrap);
        lastId = Math.max(lastId, m.id);
    }

    function clearStagedImage() {
        stagedImage = null;
        if (convoAttachInput) convoAttachInput.value = '';
        convoAttachPreview?.classList.add('hidden');
        if (convoAttachPreviewImg) convoAttachPreviewImg.src = '';
    }
    convoAttachBtn?.addEventListener('click', function () { convoAttachInput.click(); });
    convoAttachInput?.addEventListener('change', function () {
        var file = convoAttachInput.files && convoAttachInput.files[0];
        if (!file) return;
        stagedImage = file;
        convoAttachPreviewImg.src = URL.createObjectURL(file);
        convoAttachPreview.classList.remove('hidden');
    });
    convoAttachPreviewRemove?.addEventListener('click', clearStagedImage);

    function renderAssignedControls(assignedId, assignedName) {
        if (!convoAssignedBadge) return;
        assignedId = parseInt(assignedId, 10) || 0;
        if (assignedName) {
            convoAssignedBadge.textContent = assignedName;
            convoAssignedBadge.className = 'shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-1 rounded-full bg-olive-100 text-olive-800 dark:bg-olive-900/30 dark:text-olive-300';
        } else {
            convoAssignedBadge.textContent = 'Unassigned';
            convoAssignedBadge.className = 'shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-1 rounded-full bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted';
        }
        if (convoTake) convoTake.classList.toggle('hidden', assignedId === currentAdminId);
        if (convoTransfer) {
            convoTransfer.innerHTML = '<option value="">Transfer to…</option>';
            eligibleAgents.forEach(function (a) {
                if (a.id === assignedId) return;
                var opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.name;
                convoTransfer.appendChild(opt);
            });
        }
    }

    function openThread(id, name, email, assignedId, assignedName, btn) {
        activeThreadId = id;
        lastId = 0;
        convoMessages.innerHTML = '';
        convoName.textContent = name;
        convoEmail.textContent = email;
        renderAssignedControls(assignedId, assignedName);
        convoEmpty.classList.add('hidden');
        convoActive.classList.remove('hidden');
        convoActive.classList.add('flex');
        listPane.classList.add('hidden');
        convoPane.classList.remove('hidden');
        convoPane.classList.add('flex');
        document.querySelectorAll('.thread-item').forEach(function (el) { el.classList.remove('bg-olive-50', 'dark:bg-olive-900/20'); });
        if (btn) btn.classList.add('bg-olive-50', 'dark:bg-olive-900/20');
        loadMessages();
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(loadMessages, 4000);
    }

    function loadMessages() {
        if (!activeThreadId) return;
        fetch('chat-api?thread=' + activeThreadId + '&after=' + lastId, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                var stick = convoMessages.scrollHeight - convoMessages.scrollTop - convoMessages.clientHeight < 60;
                (d.messages || []).forEach(renderMessage);
                if (stick) convoMessages.scrollTop = convoMessages.scrollHeight;
            });
    }

    document.querySelectorAll('.thread-item').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = parseInt(btn.getAttribute('data-thread-id'), 10);
            var name = btn.querySelector('p').textContent;
            var assignedId = btn.getAttribute('data-assigned-id') || '0';
            var assignedName = btn.getAttribute('data-assigned-name') || '';
            openThread(id, name, '', assignedId, assignedName, btn);
        });
    });

    convoBack?.addEventListener('click', function () {
        listPane.classList.remove('hidden');
        convoPane.classList.add('hidden');
        convoPane.classList.remove('flex');
        if (pollTimer) clearInterval(pollTimer);
    });

    if (convoForm) {
        convoForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var body = convoInput.value.trim();
            var image = stagedImage;
            if ((!body && !image) || !activeThreadId) return;
            convoInput.value = '';
            clearStagedImage();

            var sendPromise;
            if (image) {
                var fd = new FormData();
                fd.append('action', 'send');
                fd.append('thread', activeThreadId);
                fd.append('body', body);
                fd.append('after', lastId);
                fd.append('csrf', csrf);
                fd.append('image', image);
                sendPromise = fetch('chat-api', { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
            } else {
                sendPromise = fetch('chat-api', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ action: 'send', thread: activeThreadId, body: body, after: lastId, csrf: csrf })
                });
            }

            sendPromise
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) return;
                    (d.messages || []).forEach(renderMessage);
                    convoMessages.scrollTop = convoMessages.scrollHeight;
                });
        });
        convoInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); convoForm.requestSubmit(); }
        });
    }

    convoClose?.addEventListener('click', function () {
        if (!activeThreadId || !confirm('Mark this conversation complete?')) return;
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'close', thread: activeThreadId, csrf: csrf })
        }).then(function () { location.reload(); });
    });

    convoTake?.addEventListener('click', function () {
        if (!activeThreadId) return;
        convoTake.disabled = true;
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'take', thread: activeThreadId, csrf: csrf })
        }).then(function () { renderAssignedControls(currentAdminId, '<?= ab_h((string) ($_SESSION['admin_name'] ?? 'You')) ?>'); convoTake.disabled = false; });
    });

    convoTransfer?.addEventListener('change', function () {
        var agentId = parseInt(convoTransfer.value, 10);
        if (!agentId || !activeThreadId) return;
        var agentName = convoTransfer.options[convoTransfer.selectedIndex].textContent;
        if (!confirm('Transfer this conversation to ' + agentName + '?')) { convoTransfer.value = ''; return; }
        fetch('chat-api', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ action: 'transfer', thread: activeThreadId, agent_id: agentId, csrf: csrf })
        }).then(function () { renderAssignedControls(agentId, agentName); });
    });

    function refreshThreadList() {
        fetch('chat-api?threads=1&filter=' + filterSel.value, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                threadList.innerHTML = '';
                if (d.threads.length === 0) {
                    threadList.innerHTML = '<li class="px-4 py-8 text-center text-xs text-neutral-400">No conversations.</li>';
                    return;
                }
                d.threads.forEach(function (t) {
                    var li = document.createElement('li');
                    var unreadBadge = t.unread > 0 ? '<span class="shrink-0 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center">' + t.unread + '</span>' : '';
                    var modeBadge = t.mode === 'human'
                        ? '<span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">Needs human</span>'
                        : '<span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">Armor AI handling</span>';
                    var assignedBadge = t.assigned_name
                        ? '<span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full bg-olive-100 text-olive-800 dark:bg-olive-900/30 dark:text-olive-300">' + escapeHtml(t.assigned_name) + '</span>'
                        : '<span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted">Unassigned</span>';
                    li.innerHTML = '<button type="button" class="thread-item w-full text-left px-4 py-3 hover:bg-neutral-50 dark:hover:bg-white/[0.03] transition-colors" data-thread-id="' + t.id + '">' +
                        '<div class="flex items-center justify-between gap-2 mb-0.5"><p class="text-sm font-bold text-neutral-900 dark:text-white truncate">' + escapeHtml(t.customer_name) + '</p>' + unreadBadge + '</div>' +
                        '<p class="text-xs text-neutral-400 truncate">' + escapeHtml(t.last_body || 'No messages yet') + '</p>' +
                        '<div class="flex items-center gap-1.5 mt-1">' + modeBadge + assignedBadge + '</div></button>';
                    threadList.appendChild(li);
                    li.querySelector('.thread-item').addEventListener('click', function () {
                        openThread(t.id, t.customer_name, t.customer_email, t.assigned_admin_id || 0, t.assigned_name || '', li.querySelector('.thread-item'));
                    });
                });
            });
    }
    filterSel.addEventListener('change', refreshThreadList);

    // Real-time push — one "agent" subscription covers every thread's activity
    // for the whole page lifetime (not re-subscribed per thread switch). Falls
    // back to normal list/message polling if unconfigured or disconnected.
    var AB_WS = <?= $wsConfig ? json_encode($wsConfig) : 'null' ?>;
    var wsSocket = null;
    var wsReconnectTimer = null;
    var listRefreshDebounce = null;
    function connectWs() {
        if (!AB_WS) return;
        try { wsSocket = new WebSocket(AB_WS.public_url); } catch (e) { return; }
        wsSocket.onopen = function () {
            wsSocket.send(JSON.stringify({ type: 'subscribe', scope: 'agent', token: AB_WS.token }));
        };
        wsSocket.onmessage = function (evt) {
            var data;
            try { data = JSON.parse(evt.data); } catch (e) { return; }
            if (data.type !== 'message') return;
            if (data.thread_id === activeThreadId) {
                var stick = convoMessages.scrollHeight - convoMessages.scrollTop - convoMessages.clientHeight < 60;
                renderMessage(data.message);
                if (stick) convoMessages.scrollTop = convoMessages.scrollHeight;
            }
            // Any message (open thread or not) can change unread counts/ordering/
            // previews in the list — debounce so a burst of messages doesn't
            // hammer the list endpoint.
            clearTimeout(listRefreshDebounce);
            listRefreshDebounce = setTimeout(refreshThreadList, 400);
        };
        wsSocket.onclose = wsSocket.onerror = function () {
            wsSocket = null;
            clearTimeout(wsReconnectTimer);
            wsReconnectTimer = setTimeout(connectWs, 4000);
        };
    }
    connectWs();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
