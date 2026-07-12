<?php
/**
 * Full-screen live chat (AI + human support). Deliberately standalone —
 * no sidebar chrome — so it reads as an app on mobile, WhatsApp-style.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/chat.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';

ab_require_customer();
$customer = ab_customer();
if (!$customer) {
    header('Location: ' . ab_auth_url('login'));
    exit;
}

require_once dirname(__DIR__) . '/includes/chat_ws.php';

$embed = isset($_GET['embed']);
$thread = ab_chat_get_or_create_thread((int) $customer['id']);
$messages = ab_chat_messages((int) $thread['id'], 0, 200);
ab_chat_mark_read((int) $thread['id'], 'customer');
$wsConfig = ab_chat_ws_client_config('thread', (int) $thread['id']);
$firstName = explode(' ', (string) $customer['name'])[0] ?: 'there';
$initial = strtoupper(mb_substr($firstName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0B0C0A">
<?php ab_theme_boot(); ?>
<title>Live chat — Armorbullet Support</title>
<link rel="icon" href="../logo/favicon.png" type="image/png">
<?php
require_once dirname(__DIR__) . '/includes/fonts.php';
ab_fonts_link();
ab_theme_assets('../');
?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: { extend: {
        fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
        colors: {
            brand: { 50:'#f5f6f2',100:'#e6e9de',200:'#ced3be',300:'#abb295',400:'#868f6d',500:'#0B0C0A',600:'#1d2016',700:'#2c3022',800:'#3f4430',900:'#1d2016',950:'#0f110c' },
            olive: { 50:'#f5f6f2',100:'#e6e9de',200:'#ced3be',300:'#abb295',400:'#868f6d',500:'#68714f',600:'#51593c',700:'#3f4430',800:'#2c3022',900:'#1d2016',950:'#0f110c' },
            dark: { DEFAULT:'#0B0C0A', surface:'#121410', card:'#161a12', border:'#1E221A', muted:'#8a9080' }
        }
    }}
};
</script>
<style>
    html, body { font-family: 'Violet Sans', system-ui, sans-serif; }
    /* 100dvh with a JS-pinned fallback for iOS Safari — see setAppHeight() below. */
    #chat-app { height: 100vh; height: 100dvh; }
    .bubble { max-width: 78%; word-wrap: break-word; overflow-wrap: anywhere; white-space: pre-wrap; }
    .msg-scroll { scrollbar-width: thin; scrollbar-color: #abb295 transparent; -webkit-overflow-scrolling: touch; }
    .dark .msg-scroll { scrollbar-color: #2A3140 transparent; }
    /* 16px+ font-size on the input is required — anything smaller triggers Safari's auto-zoom-on-focus. */
    #chat-input { font-size: 16px; scrollbar-width: none; -ms-overflow-style: none; }
    #chat-input::-webkit-scrollbar { display: none; }
    @keyframes typingDot { 0%,60%,100%{ opacity:.25; transform: translateY(0);} 30%{ opacity:1; transform: translateY(-2px);} }
    .typing-dot { animation: typingDot 1.2s infinite; }
    .typing-dot:nth-child(2){ animation-delay:.15s; }
    .typing-dot:nth-child(3){ animation-delay:.3s; }
</style>
</head>
<body class="bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 antialiased overscroll-none">
<div id="chat-app" class="w-full flex flex-col overflow-hidden">

    <!-- HEADER (fixed height, never scrolls) -->
    <header class="shrink-0 flex items-center gap-3 px-3 sm:px-5 py-3 bg-white dark:bg-dark-surface border-b border-neutral-100 dark:border-dark-border"
        style="padding-top: max(0.75rem, env(safe-area-inset-top));">
        <button type="button" id="chat-back-btn" aria-label="<?= $embed ? 'Close' : 'Back' ?>" class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:bg-neutral-100 dark:hover:bg-white/5 transition-colors">
            <?php if ($embed): ?>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            <?php else: ?>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <?php endif; ?>
        </button>
        <div class="w-10 h-10 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center font-fancy font-bold shrink-0">AB</div>
        <div class="min-w-0 flex-1">
            <p class="font-fancy font-extrabold text-sm sm:text-base text-neutral-900 dark:text-white truncate">Armorbullet Support</p>
            <p id="mode-indicator" class="text-[11px] sm:text-xs text-neutral-400 dark:text-dark-muted truncate">
                <span id="mode-dot" class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 align-middle"></span>
                <span id="mode-text"><?= $thread['mode'] === 'human' ? 'Connected with support' : 'Armor AI · online' ?></span>
            </p>
        </div>
        <button type="button" id="request-human-btn"
            class="shrink-0 text-[11px] font-bold uppercase tracking-wide text-olive-700 dark:text-olive-300 border border-olive-200 dark:border-dark-border rounded-full px-3 py-1.5 hover:bg-olive-50 dark:hover:bg-white/5 transition-colors <?= $thread['mode'] === 'human' ? 'hidden' : '' ?>">
            Talk to human
        </button>
    </header>

    <!-- MESSAGES -->
    <main id="msg-list" class="msg-scroll flex-1 overflow-y-auto px-3 sm:px-5 py-4 space-y-3">
        <div class="text-center">
            <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted bg-white dark:bg-dark-card rounded-full px-3 py-1 shadow-sm">
                Today
            </span>
        </div>
        <?php if ($messages === []): ?>
        <div class="flex justify-start">
            <div class="bubble bg-white dark:bg-dark-card rounded-2xl rounded-bl-sm px-4 py-2.5 shadow-sm text-sm">
                Hi <?= ab_h($firstName) ?> 👋 I'm Armor AI, Armorbullet's support assistant. Ask me anything about hosting, domains, billing, or your account — I'll bring in a human teammate whenever you need one.
            </div>
        </div>
        <?php else: foreach ($messages as $m):
            $mine = $m['sender_type'] === 'customer';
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
        <?php endforeach; endif; ?>
    </main>

    <!-- TYPING INDICATOR -->
    <div id="typing-row" class="hidden shrink-0 px-3 sm:px-5 pb-1">
        <div class="inline-flex items-center gap-1 bg-white dark:bg-dark-card rounded-2xl rounded-bl-sm px-3.5 py-2.5 shadow-sm">
            <span class="typing-dot w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
            <span class="typing-dot w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
            <span class="typing-dot w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
        </div>
    </div>

    <!-- IMAGE PREVIEW (shown when an image is staged, before sending) -->
    <div id="attach-preview-row" class="hidden shrink-0 px-3 sm:px-5 pt-2 bg-white dark:bg-dark-surface">
        <div class="relative inline-block">
            <img id="attach-preview-img" src="" class="h-16 w-16 object-cover rounded-lg border border-neutral-200 dark:border-dark-border">
            <button type="button" id="attach-preview-remove" aria-label="Remove image"
                class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-neutral-900 text-white flex items-center justify-center text-[10px]">✕</button>
        </div>
    </div>

    <!-- INPUT (normal flex child — NOT position:fixed — so it rides above the keyboard naturally) -->
    <form id="chat-form" class="shrink-0 flex items-end gap-2 px-3 sm:px-5 py-2.5 bg-white dark:bg-dark-surface border-t border-neutral-100 dark:border-dark-border"
        style="padding-bottom: max(0.625rem, env(safe-area-inset-bottom));">
        <input type="file" id="attach-input" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
        <button type="button" id="attach-btn" aria-label="Attach image"
            class="shrink-0 w-11 h-11 rounded-full flex items-center justify-center text-neutral-400 dark:text-dark-muted hover:bg-neutral-100 dark:hover:bg-white/5 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8v8a5 5 0 01-10 0V6a3 3 0 016 0v9a1 1 0 01-2 0V8"/></svg>
        </button>
        <textarea id="chat-input" rows="1" placeholder="Message Armorbullet Support…"
            class="flex-1 resize-none max-h-28 bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-2xl px-4 py-2.5 text-neutral-900 dark:text-neutral-100 placeholder:text-neutral-400 focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700"></textarea>
        <button type="submit" aria-label="Send"
            class="shrink-0 w-11 h-11 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center hover:opacity-90 transition-opacity disabled:opacity-40">
            <svg class="w-4.5 h-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>
</div>

<script>
(function () {
    'use strict';
    var app = document.getElementById('chat-app');
    var list = document.getElementById('msg-list');
    var form = document.getElementById('chat-form');
    var input = document.getElementById('chat-input');
    var typingRow = document.getElementById('typing-row');
    var requestHumanBtn = document.getElementById('request-human-btn');
    var modeText = document.getElementById('mode-text');
    var modeDot = document.getElementById('mode-dot');
    var attachBtn = document.getElementById('attach-btn');
    var attachInput = document.getElementById('attach-input');
    var attachPreviewRow = document.getElementById('attach-preview-row');
    var attachPreviewImg = document.getElementById('attach-preview-img');
    var attachPreviewRemove = document.getElementById('attach-preview-remove');
    var stagedImage = null;

    var lastId = <?= (int) ($messages === [] ? 0 : end($messages)['id']) ?>;
    var mode = <?= json_encode($thread['mode']) ?>;
    var isEmbed = <?= json_encode($embed) ?>;
    var sending = false;

    document.getElementById('chat-back-btn').addEventListener('click', function () {
        if (isEmbed) {
            parent.postMessage({ type: 'ab-chat-close' }, window.location.origin);
        } else {
            window.location.href = 'index';
        }
    });

    // --- iOS-safe viewport pinning -------------------------------------
    // 100dvh alone is unreliable pre-iOS 16 and doesn't react to the keyboard.
    // Pin #chat-app to the *visual* viewport height so the layout compresses
    // around the keyboard instead of the page jumping/zooming under it.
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

    // Keep the thread pinned to bottom when the keyboard opens/closes.
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () { scrollToBottom(false); });
    }
    input.addEventListener('focus', function () {
        setTimeout(function () { setAppHeight(); scrollToBottom(false); }, 50);
    });

    // Auto-grow the textarea up to max-h-28, then it scrolls internally.
    input.addEventListener('input', function () {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 112) + 'px';
    });

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function appendMessage(m) {
        if (document.querySelector('[data-msg-id="' + m.id + '"]')) return;
        var mine = m.sender_type === 'customer';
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
            label.textContent = m.sender_type === 'admin' ? 'Support' : (m.sender_type === 'ai' ? 'Armor AI' : 'System');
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
        attachInput.value = '';
        attachPreviewRow.classList.add('hidden');
        attachPreviewImg.src = '';
    }

    attachBtn.addEventListener('click', function () { attachInput.click(); });
    attachInput.addEventListener('change', function () {
        var file = attachInput.files && attachInput.files[0];
        if (!file) return;
        stagedImage = file;
        attachPreviewImg.src = URL.createObjectURL(file);
        attachPreviewRow.classList.remove('hidden');
    });
    attachPreviewRemove.addEventListener('click', clearStagedImage);

    function setMode(newMode) {
        mode = newMode;
        if (mode === 'human') {
            modeText.textContent = 'Connected with support';
            requestHumanBtn.classList.add('hidden');
        } else {
            modeText.textContent = 'Armor AI · online';
            requestHumanBtn.classList.remove('hidden');
        }
    }

    function poll() {
        fetch('../api/chat?after=' + lastId, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                var before = list.scrollHeight - list.scrollTop - list.clientHeight < 40;
                (d.messages || []).forEach(appendMessage);
                if (d.thread && d.thread.mode) setMode(d.thread.mode);
                if (before) scrollToBottom(true);
            })
            .catch(function () {});
    }
    var POLL_FAST = 3000;
    var POLL_SLOW = 20000; // WebSocket connected — this is just a safety net, not the primary path
    var pollTimer = setInterval(poll, POLL_FAST);
    function setPollInterval(ms) {
        clearInterval(pollTimer);
        pollTimer = setInterval(poll, ms);
    }
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) poll();
    });

    // --- Real-time push (chat-ws/server.js) — falls back to the polling above
    // whenever it's not configured, can't connect, or drops mid-conversation.
    var AB_WS = <?= $wsConfig ? json_encode($wsConfig) : 'null' ?>;
    var wsSocket = null;
    var wsReconnectTimer = null;

    function connectWs() {
        if (!AB_WS) return;
        try {
            wsSocket = new WebSocket(AB_WS.public_url);
        } catch (e) {
            return;
        }
        wsSocket.onopen = function () {
            wsSocket.send(JSON.stringify({ type: 'subscribe', scope: 'thread', thread_id: <?= (int) $thread['id'] ?>, token: AB_WS.token }));
        };
        wsSocket.onmessage = function (evt) {
            var data;
            try { data = JSON.parse(evt.data); } catch (e) { return; }
            if (data.type === 'subscribed') {
                setPollInterval(POLL_SLOW); // WS confirmed live — polling becomes just a safety net
            } else if (data.type === 'message') {
                var before = list.scrollHeight - list.scrollTop - list.clientHeight < 40;
                appendMessage(data.message);
                if (data.message.sender_type !== 'customer') typingRow.classList.add('hidden');
                if (before) scrollToBottom(true);
            }
        };
        wsSocket.onclose = wsSocket.onerror = function () {
            setPollInterval(POLL_FAST); // socket gone — go back to fast polling immediately
            wsSocket = null;
            clearTimeout(wsReconnectTimer);
            wsReconnectTimer = setTimeout(connectWs, 4000);
        };
    }
    connectWs();

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var body = input.value.trim();
        var image = stagedImage;
        if ((!body && !image) || sending) return;
        sending = true;

        appendMessage({
            id: 'tmp-' + Date.now(),
            sender_type: 'customer',
            body: body,
            attachment_url: image ? URL.createObjectURL(image) : null
        });
        scrollToBottom(true);
        input.value = '';
        input.style.height = 'auto';
        clearStagedImage();

        if (mode === 'ai') {
            typingRow.classList.remove('hidden');
            scrollToBottom(true);
        }

        var sendPromise;
        if (image) {
            var fd = new FormData();
            fd.append('action', 'send');
            fd.append('body', body);
            fd.append('after', lastId);
            fd.append('image', image);
            sendPromise = fetch('../api/chat', { method: 'POST', headers: { Accept: 'application/json' }, credentials: 'same-origin', body: fd });
        } else {
            sendPromise = fetch('../api/chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ action: 'send', body: body, after: lastId })
            });
        }

        sendPromise
            .then(function (r) { return r.json(); })
            .then(function (d) {
                typingRow.classList.add('hidden');
                sending = false;
                if (!d || !d.ok) return;
                (d.messages || []).forEach(appendMessage);
                if (d.thread && d.thread.mode) setMode(d.thread.mode);
                scrollToBottom(true);
            })
            .catch(function () {
                typingRow.classList.add('hidden');
                sending = false;
            });
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    requestHumanBtn.addEventListener('click', function () {
        requestHumanBtn.disabled = true;
        fetch('../api/chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ action: 'request_human' })
        }).then(function () { poll(); setMode('human'); });
    });
})();
</script>
</body>
</html>
