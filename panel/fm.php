<?php
/**
 * File manager UI — outside account/, token-gated (expires by time + inactivity).
 * URL: /panel/fm?t=TOKEN
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/fm_session.php';
require_once dirname(__DIR__) . '/includes/files.php';
require_once dirname(__DIR__) . '/includes/projects.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/ab_alert.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';
require_once dirname(__DIR__) . '/includes/fonts.php';

ab_session_start();
$token = (string) ($_GET['t'] ?? $_GET['token'] ?? '');
$access = ab_fm_validate_token($token, true);

if (empty($access['ok'])) {
    $msg = $access['error'] ?? 'Link expired';
    if (!ab_customer_logged_in()) {
        header('Location: ' . ab_auth_url('login') . '?redirect=' . rawurlencode(ab_url('account/hosting')));
        exit;
    }
    // Soft page for expired
    $expired = true;
    $serviceId = 0;
    $project = null;
    $secondsLeft = 0;
} else {
    $expired = false;
    $serviceId = (int) $access['service_id'];
    $cid = (int) $access['customer_id'];
    $project = ab_project_get($serviceId, $cid);
    $secondsLeft = (int) ($access['seconds_left'] ?? 0);
    if (!$project) {
        ab_fm_revoke_token($token);
        $expired = true;
        $msg = 'Project no longer available';
    }
}

$apiConfigured = ab_aapanel_configured();
$displayName = $project ? (string) $project['display_name'] : 'Files';
$absLeft = (int) ($access['absolute_left'] ?? 0);
$idleTtl = (int) ($access['idle_ttl'] ?? ab_fm_idle_ttl());
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <?php ab_theme_boot(); ?>
    <title>Files — <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></title>
    <?php ab_fonts_link(); ab_alert_assets('../'); ab_theme_assets('../'); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: {
                fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
                colors: {
                    brand: { 100:'#e6e9de', 500:'#0B0C0A', 950:'#0f110c' },
                    olive: { 100:'#e6e9de', 300:'#abb295', 400:'#868f6d', 600:'#51593c', 700:'#3f4430', 900:'#1d2016', 950:'#0f110c' },
                    dark: { DEFAULT:'#0B0C0A', surface:'#121410', card:'#161a12', border:'#1E221A' }
                }
            }}
        }
    </script>
    <style>
        body { font-family: 'Violet Sans', system-ui, sans-serif; }
        .fm-row { display:flex; align-items:center; gap:0.75rem; padding:0.65rem 0.9rem; border-bottom:1px solid #1e221a; font-size:13px; }
        .fm-row:hover { background: rgba(255,255,255,0.03); }
        .fm-name { flex:1; min-width:0; font-weight:600; cursor:pointer; }
        .fm-btn { border-radius:5px; padding:0.45rem 0.75rem; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; border:1px solid #1e221a; background:#161a12; color:#e6e9de; cursor:pointer; }
        .fm-btn-primary { background:#e6e9de; color:#0B0C0A; border-color:#e6e9de; }
        .fm-editor textarea { width:100%; min-height:320px; font-family:ui-monospace,monospace; font-size:12px; line-height:1.5; padding:0.75rem; border-radius:5px; border:1px solid #1e221a; background:#0B0C0A; color:#e6e9de; }
        .fm-empty { padding:2rem; text-align:center; color:#9ca3af; font-size:13px; }
        .fm-crumb a { color:#abb295; font-weight:600; text-decoration:none; }
    </style>
</head>
<body class="min-h-screen bg-dark text-neutral-100">
    <header class="border-b border-dark-border bg-dark-surface px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-olive-400">Secure file session</p>
            <h1 class="font-fancy font-extrabold text-lg truncate"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-[11px]">
            <?php if (!$expired): ?>
            <span id="fm-ttl" class="font-mono text-olive-300/90 px-2 py-1 rounded bg-dark border border-dark-border"
                data-seconds="<?= (int) $secondsLeft ?>"
                data-idle="<?= (int) $idleTtl ?>">
                Session …
            </span>
            <?php endif; ?>
            <a href="../account/hosting" class="fm-btn">← Account</a>
            <?php if (!$expired && $serviceId): ?>
            <a href="../account/project?id=<?= (int) $serviceId ?>" class="fm-btn">Project</a>
            <a href="fm-open?id=<?= (int) $serviceId ?>" class="fm-btn" title="Get a fresh link">Renew link</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6">
        <?php if ($expired): ?>
        <div class="rounded-[5px] border border-amber-900/50 bg-amber-950/30 p-6 text-center">
            <p class="font-bold text-lg text-amber-100 mb-2">File manager link expired</p>
            <p class="text-sm text-amber-100/70 mb-4"><?= htmlspecialchars($msg ?? 'This URL is no longer valid.', ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-[12px] text-neutral-500 mb-4">Links expire after inactivity or a maximum time limit (like Hostinger), so old bookmarks stop working.</p>
            <a href="../account/hosting" class="inline-block fm-btn fm-btn-primary">Back to Hosting — open Files again</a>
        </div>
        <?php elseif (!$apiConfigured): ?>
        <div class="rounded-[5px] border border-amber-900/50 bg-amber-950/30 p-4 text-sm text-amber-100">aaPanel API is required for the file manager.</div>
        <?php else: ?>

        <p class="text-[12px] text-neutral-500 mb-4">
            This page uses a temporary link. It expires if you leave it idle
            (~<?= (int) round($idleTtl / 60) ?> min) or after the max session time (~<?= (int) round(ab_fm_absolute_ttl() / 60) ?> min).
            Do not share this URL.
        </p>

        <div class="flex flex-wrap gap-2 mb-3">
            <button type="button" class="fm-btn" id="fm-up">↑ Up</button>
            <button type="button" class="fm-btn" id="fm-refresh">Refresh</button>
            <button type="button" class="fm-btn" id="fm-new-folder">New folder</button>
            <button type="button" class="fm-btn" id="fm-new-file">New file</button>
            <label class="fm-btn fm-btn-primary cursor-pointer">
                Upload
                <input type="file" id="fm-upload" class="hidden" multiple>
            </label>
        </div>
        <div class="fm-crumb text-[12px] text-neutral-500 mb-2" id="fm-crumb">root</div>
        <div class="rounded-[5px] border border-dark-border bg-dark-card overflow-hidden" id="fm-list">
            <div class="fm-empty">Loading…</div>
        </div>

        <div id="fm-editor" class="hidden mt-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <p class="text-sm font-semibold" id="fm-edit-name">—</p>
                <div class="flex gap-2">
                    <button type="button" class="fm-btn" id="fm-edit-close">Close</button>
                    <button type="button" class="fm-btn fm-btn-primary" id="fm-edit-save">Save</button>
                </div>
            </div>
            <textarea id="fm-edit-body" spellcheck="false"></textarea>
            <p class="text-[11px] text-neutral-500 mt-1" id="fm-edit-status"></p>
        </div>
        <?php endif; ?>
    </main>

    <?php if (!$expired && $apiConfigured): ?>
    <script>
    (function () {
        const serviceId = <?= (int) $serviceId ?>;
        const token = <?= json_encode($token, JSON_UNESCAPED_SLASHES) ?>;
        const apiBase = '../api/files';
        let currentPath = '';
        let editPath = '';

        function apiUrl(qs) {
            return apiBase + '?t=' + encodeURIComponent(token) + '&' + qs;
        }
        // POST body always includes t=token for expiry checks

        function toast(msg, ok) {
            if (window.AbAlert) {
                ok === false ? AbAlert.error(msg) : AbAlert.success(msg);
            } else alert(msg);
        }

        function formatSize(n) {
            n = Number(n) || 0;
            if (n < 1024) return n + ' B';
            if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
            return (n / 1048576).toFixed(1) + ' MB';
        }

        function isEditable(name) {
            const ext = (name.split('.').pop() || '').toLowerCase();
            const allow = ['txt','md','html','htm','css','js','json','xml','php','env','ini','yml','yaml','py','go','sh','sql','log','svg','htaccess','ts','jsx','vue','conf'];
            if (name === '.htaccess' || name === 'wp-config.php' || name === 'Dockerfile') return true;
            return allow.indexOf(ext) !== -1;
        }

        // Session countdown + idle warning
        const ttlEl = document.getElementById('fm-ttl');
        let secondsLeft = ttlEl ? parseInt(ttlEl.getAttribute('data-seconds') || '0', 10) : 0;
        function tickTtl() {
            if (!ttlEl) return;
            if (secondsLeft <= 0) {
                ttlEl.textContent = 'Expired';
                window.location.reload();
                return;
            }
            const m = Math.floor(secondsLeft / 60);
            const s = secondsLeft % 60;
            ttlEl.textContent = 'Expires in ' + m + ':' + String(s).padStart(2, '0');
            secondsLeft--;
        }
        tickTtl();
        setInterval(tickTtl, 1000);

        // Refresh idle clock every activity via API list (server updates last_active)
        const listEl = document.getElementById('fm-list');
        const crumbEl = document.getElementById('fm-crumb');

        function renderCrumb(rel) {
            const parts = rel ? rel.split('/').filter(Boolean) : [];
            let html = '<a href="#" data-p="">root</a>';
            let acc = '';
            parts.forEach(function (p) {
                acc = acc ? acc + '/' + p : p;
                html += ' / <a href="#" data-p="' + acc.replace(/"/g, '&quot;') + '">' + p + '</a>';
            });
            crumbEl.innerHTML = html;
            crumbEl.querySelectorAll('a').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    loadList(a.getAttribute('data-p') || '');
                });
            });
        }

        function loadList(path) {
            currentPath = path || '';
            listEl.innerHTML = '<div class="fm-empty">Loading…</div>';
            fetch(apiUrl('action=list&service_id=' + serviceId + '&path=' + encodeURIComponent(currentPath)), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.expired) {
                        window.location.reload();
                        return;
                    }
                    if (typeof d.seconds_left === 'number') {
                        secondsLeft = d.seconds_left;
                    }
                    if (!d.ok) {
                        listEl.innerHTML = '<div class="fm-empty">' + (d.error || 'Failed') + '</div>';
                        return;
                    }
                    currentPath = d.relative || '';
                    renderCrumb(currentPath);
                    const entries = d.entries || [];
                    if (!entries.length) {
                        listEl.innerHTML = '<div class="fm-empty">Empty folder</div>';
                        return;
                    }
                    listEl.innerHTML = '';
                    entries.forEach(function (ent) {
                        const row = document.createElement('div');
                        row.className = 'fm-row';
                        const icon = ent.type === 'dir' ? '📁' : '📄';
                        const rel = currentPath ? currentPath + '/' + ent.name : ent.name;
                        row.innerHTML =
                            '<span>' + icon + '</span>' +
                            '<span class="fm-name truncate"></span>' +
                            '<span class="text-neutral-500 text-[11px] shrink-0">' + (ent.type === 'dir' ? '—' : formatSize(ent.size)) + '</span>' +
                            '<span class="shrink-0 flex gap-2"></span>';
                        row.querySelector('.fm-name').textContent = ent.name;
                        const actions = row.lastElementChild;

                        if (ent.type === 'dir') {
                            row.querySelector('.fm-name').addEventListener('click', function () { loadList(rel); });
                        } else if (isEditable(ent.name)) {
                            const editBtn = document.createElement('button');
                            editBtn.type = 'button';
                            editBtn.className = 'text-olive-300 font-bold text-[12px]';
                            editBtn.textContent = 'Edit';
                            editBtn.addEventListener('click', function () { openEdit(rel, ent.name); });
                            actions.appendChild(editBtn);
                        }

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'text-red-400 font-bold text-[12px]';
                        delBtn.textContent = 'Delete';
                        delBtn.addEventListener('click', function () {
                            if (!confirm('Delete ' + ent.name + '?')) return;
                            fetch(apiBase, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({
                                    t: token,
                                    action: 'delete',
                                    service_id: serviceId,
                                    path: rel,
                                    is_dir: ent.type === 'dir'
                                })
                            }).then(function (r) { return r.json(); }).then(function (res) {
                                if (res.expired) { location.reload(); return; }
                                if (res.ok) loadList(currentPath);
                                else toast(res.error || 'Delete failed', false);
                            });
                        });
                        actions.appendChild(delBtn);
                        listEl.appendChild(row);
                    });
                })
                .catch(function () {
                    listEl.innerHTML = '<div class="fm-empty">Network error</div>';
                });
        }

        function openEdit(rel, name) {
            editPath = rel;
            document.getElementById('fm-edit-name').textContent = name;
            document.getElementById('fm-edit-status').textContent = 'Loading…';
            document.getElementById('fm-editor').classList.remove('hidden');
            document.getElementById('fm-edit-body').value = '';
            fetch(apiUrl('action=read&service_id=' + serviceId + '&path=' + encodeURIComponent(rel)), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.expired) { location.reload(); return; }
                    if (!d.ok) {
                        document.getElementById('fm-edit-status').textContent = d.error || 'Read failed';
                        return;
                    }
                    document.getElementById('fm-edit-body').value = d.content || '';
                    document.getElementById('fm-edit-status').textContent = (d.size || 0) + ' bytes';
                    if (typeof d.seconds_left === 'number') secondsLeft = d.seconds_left;
                });
        }

        document.getElementById('fm-edit-close')?.addEventListener('click', function () {
            document.getElementById('fm-editor').classList.add('hidden');
            editPath = '';
        });
        document.getElementById('fm-edit-save')?.addEventListener('click', function () {
            if (!editPath) return;
            document.getElementById('fm-edit-status').textContent = 'Saving…';
            fetch(apiBase, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    t: token,
                    action: 'write',
                    service_id: serviceId,
                    path: editPath,
                    content: document.getElementById('fm-edit-body').value
                })
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (d.expired) { location.reload(); return; }
                if (d.ok) {
                    document.getElementById('fm-edit-status').textContent = 'Saved';
                    toast('File saved');
                    if (typeof d.seconds_left === 'number') secondsLeft = d.seconds_left;
                } else {
                    document.getElementById('fm-edit-status').textContent = d.error || 'Save failed';
                    toast(d.error || 'Save failed', false);
                }
            });
        });

        document.getElementById('fm-up')?.addEventListener('click', function () {
            if (!currentPath) return;
            const parts = currentPath.split('/').filter(Boolean);
            parts.pop();
            loadList(parts.join('/'));
        });
        document.getElementById('fm-refresh')?.addEventListener('click', function () { loadList(currentPath); });
        document.getElementById('fm-new-folder')?.addEventListener('click', function () {
            const name = prompt('Folder name');
            if (!name) return;
            fetch(apiBase, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ t: token, action: 'mkdir', service_id: serviceId, path: currentPath, name: name })
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (d.expired) { location.reload(); return; }
                if (d.ok) loadList(currentPath); else toast(d.error || 'Failed', false);
            });
        });
        document.getElementById('fm-new-file')?.addEventListener('click', function () {
            const name = prompt('File name');
            if (!name) return;
            fetch(apiBase, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ t: token, action: 'create', service_id: serviceId, path: currentPath, name: name })
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (d.expired) { location.reload(); return; }
                if (d.ok) {
                    loadList(currentPath);
                    openEdit(currentPath ? currentPath + '/' + name : name, name);
                } else toast(d.error || 'Failed', false);
            });
        });
        document.getElementById('fm-upload')?.addEventListener('change', function (e) {
            const files = e.target.files;
            if (!files || !files.length) return;
            let i = 0;
            function next() {
                if (i >= files.length) {
                    loadList(currentPath);
                    e.target.value = '';
                    toast('Upload finished');
                    return;
                }
                const fd = new FormData();
                fd.append('t', token);
                fd.append('action', 'upload');
                fd.append('service_id', String(serviceId));
                fd.append('path', currentPath);
                fd.append('file', files[i++]);
                fetch(apiBase, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d.expired) { location.reload(); return; }
                        if (!d.ok) toast(d.error || 'Upload failed', false);
                        next();
                    })
                    .catch(function () { toast('Upload error', false); next(); });
            }
            next();
        });

        loadList('');
    })();
    </script>
    <?php endif; ?>
</body>
</html>
