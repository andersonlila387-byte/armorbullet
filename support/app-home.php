<?php
/**
 * Support app — home tab: universal search + quick stats/shortcuts.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/chat.php';
ab_require_admin();

$stats = [];
if (ab_admin_can('communication.view')) {
    try {
        $stats['needs_human'] = (int) ab_db()->query("SELECT COUNT(*) FROM chat_threads WHERE status = 'open' AND mode = 'human'")->fetchColumn();
    } catch (Throwable $e) { $stats['needs_human'] = 0; }
    $stats['unread_chats'] = ab_chat_total_unread_admin();
}
if (ab_admin_can('orders.view')) {
    try {
        $stats['pending_orders'] = (int) ab_db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','awaiting_payment')")->fetchColumn();
    } catch (Throwable $e) { $stats['pending_orders'] = 0; }
}
if (ab_admin_can('invoices.view')) {
    try {
        $stats['unpaid_invoices'] = (int) ab_db()->query("SELECT COUNT(*) FROM invoices WHERE status IN ('open','overdue')")->fetchColumn();
    } catch (Throwable $e) { $stats['unpaid_invoices'] = 0; }
}
if (ab_admin_can('services.view')) {
    try {
        $stats['active_hosting'] = (int) ab_db()->query("SELECT COUNT(*) FROM customer_services WHERE service_type = 'hosting' AND status = 'active'")->fetchColumn();
    } catch (Throwable $e) { $stats['active_hosting'] = 0; }
}

$ab_app_tab = 'home';
$ab_app_title = 'Support app';
require __DIR__ . '/_app_shell_start.php';
?>
<div class="p-4 space-y-4">

    <!-- SEARCH -->
    <div class="relative">
        <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
        <input id="app-search-input" type="search" placeholder="Search customers, domains, invoices…" autocomplete="off"
            class="w-full rounded-full bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border pl-10 pr-4 py-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700">
    </div>
    <div id="app-search-results" class="hidden space-y-3"></div>

    <div id="app-home-default">
        <!-- STAT GRID -->
        <div class="grid grid-cols-2 gap-3">
            <?php if (isset($stats['needs_human'])): ?>
            <a href="app-chat?filter=human" class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Needs human</p>
                <p class="text-2xl font-fancy font-extrabold text-neutral-900 dark:text-white"><?= (int) $stats['needs_human'] ?></p>
                <?php if ($stats['unread_chats'] > 0): ?>
                <p class="text-[10px] font-bold text-red-500 mt-0.5"><?= (int) $stats['unread_chats'] ?> unread</p>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if (isset($stats['pending_orders'])): ?>
            <a href="app-payments?tab=orders" class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Pending orders</p>
                <p class="text-2xl font-fancy font-extrabold text-neutral-900 dark:text-white"><?= (int) $stats['pending_orders'] ?></p>
            </a>
            <?php endif; ?>
            <?php if (isset($stats['unpaid_invoices'])): ?>
            <a href="app-payments?tab=invoices" class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Unpaid invoices</p>
                <p class="text-2xl font-fancy font-extrabold text-neutral-900 dark:text-white"><?= (int) $stats['unpaid_invoices'] ?></p>
            </a>
            <?php endif; ?>
            <?php if (isset($stats['active_hosting'])): ?>
            <a href="app-hosting" class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Active hosting</p>
                <p class="text-2xl font-fancy font-extrabold text-neutral-900 dark:text-white"><?= (int) $stats['active_hosting'] ?></p>
            </a>
            <?php endif; ?>
        </div>

        <!-- SHORTCUTS -->
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-400 mt-6 mb-2">Shortcuts</p>
        <div class="space-y-2">
            <a href="app-chat" class="flex items-center gap-3 bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <span class="w-9 h-9 rounded-full bg-olive-100 dark:bg-olive-900/30 flex items-center justify-center text-base">💬</span>
                <span class="flex-1 text-sm font-semibold text-neutral-900 dark:text-white">Live chat inbox</span>
                <span class="text-neutral-300">›</span>
            </a>
            <a href="app-dns" class="flex items-center gap-3 bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <span class="w-9 h-9 rounded-full bg-olive-100 dark:bg-olive-900/30 flex items-center justify-center text-base">🌐</span>
                <span class="flex-1 text-sm font-semibold text-neutral-900 dark:text-white">Check a domain's DNS</span>
                <span class="text-neutral-300">›</span>
            </a>
            <a href="app-hosting" class="flex items-center gap-3 bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <span class="w-9 h-9 rounded-full bg-olive-100 dark:bg-olive-900/30 flex items-center justify-center text-base">▣</span>
                <span class="flex-1 text-sm font-semibold text-neutral-900 dark:text-white">Hosting accounts</span>
                <span class="text-neutral-300">›</span>
            </a>
            <a href="app-payments" class="flex items-center gap-3 bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
                <span class="w-9 h-9 rounded-full bg-olive-100 dark:bg-olive-900/30 flex items-center justify-center text-base">💳</span>
                <span class="flex-1 text-sm font-semibold text-neutral-900 dark:text-white">Orders &amp; invoices</span>
                <span class="text-neutral-300">›</span>
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var input = document.getElementById('app-search-input');
    var resultsWrap = document.getElementById('app-search-results');
    var defaultWrap = document.getElementById('app-home-default');
    var timer = null;

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function section(title, items, renderItem) {
        if (!items || items.length === 0) return '';
        return '<div><p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5 px-1">' + title + '</p>' +
            '<div class="bg-white dark:bg-dark-card rounded-xl shadow-sm divide-y divide-neutral-100 dark:divide-dark-border overflow-hidden">' +
            items.map(renderItem).join('') + '</div></div>';
    }

    function render(results) {
        var html = '';
        html += section('Customers', results.customers, function (c) {
            return '<a href="mailto:' + encodeURIComponent(c.email) + '" class="block px-3.5 py-2.5"><p class="text-sm font-semibold text-neutral-900 dark:text-white">' + escapeHtml(c.name) + '</p><p class="text-xs text-neutral-400">' + escapeHtml(c.email) + '</p></a>';
        });
        html += section('Domains', results.domains, function (d) {
            return '<a href="app-dns?domain=' + encodeURIComponent(d.domain_name) + '" class="block px-3.5 py-2.5"><p class="text-sm font-mono font-semibold text-neutral-900 dark:text-white">' + escapeHtml(d.domain_name) + '</p><p class="text-xs text-neutral-400">' + escapeHtml(d.customer_email || '') + '</p></a>';
        });
        html += section('Hosting', results.hosting, function (h) {
            return '<a href="app-hosting?q=' + encodeURIComponent(h.domain_name || h.label || '') + '" class="block px-3.5 py-2.5"><p class="text-sm font-semibold text-neutral-900 dark:text-white">' + escapeHtml(h.domain_name || h.label || ('#' + h.id)) + '</p><p class="text-xs text-neutral-400">' + escapeHtml(h.customer_email || '') + ' · ' + escapeHtml(h.status) + '</p></a>';
        });
        html += section('Invoices', results.invoices, function (i) {
            return '<a href="app-payments?tab=invoices&q=' + encodeURIComponent(i.invoice_number) + '" class="block px-3.5 py-2.5 flex items-center justify-between gap-2"><span><p class="text-sm font-mono font-semibold text-neutral-900 dark:text-white">' + escapeHtml(i.invoice_number) + '</p><p class="text-xs text-neutral-400">' + escapeHtml(i.customer_email || '') + '</p></span><span class="text-xs font-bold uppercase text-neutral-500 shrink-0">' + escapeHtml(i.status) + '</span></a>';
        });
        if (!html) html = '<p class="text-center text-xs text-neutral-400 py-6">No results.</p>';
        resultsWrap.innerHTML = html;
    }

    input.addEventListener('input', function () {
        var q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 2) {
            resultsWrap.classList.add('hidden');
            defaultWrap.classList.remove('hidden');
            return;
        }
        timer = setTimeout(function () {
            fetch('app-search-api?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) return;
                    defaultWrap.classList.add('hidden');
                    resultsWrap.classList.remove('hidden');
                    render(d.results);
                });
        }, 250);
    });
})();
</script>
<?php require __DIR__ . '/_app_shell_end.php'; ?>
