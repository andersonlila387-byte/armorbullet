<?php
/**
 * Support app — DNS tab: quick checker + recent domains list.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/dns_ssl.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
ab_require_admin();
ab_require_permission('domains.view');

$serverIp = ab_aapanel_server_ip();
$checkDomain = trim((string) ($_GET['domain'] ?? ''));
$check = null;
if ($checkDomain !== '') {
    $check = ab_dns_check($checkDomain, $serverIp);
}

try {
    $domains = ab_db()->query(
        "SELECT d.domain_name, c.email AS customer_email
         FROM customer_domains d LEFT JOIN customers c ON c.id = d.customer_id
         ORDER BY d.created_at DESC LIMIT 50"
    )->fetchAll();
} catch (Throwable $e) {
    $domains = [];
}

$ab_app_tab = 'dns';
$ab_app_title = 'DNS manager';
require __DIR__ . '/_app_shell_start.php';
?>
<div class="p-4 space-y-3">
    <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
        <form method="get" class="flex gap-2 mb-2">
            <input name="domain" value="<?= ab_h($checkDomain) ?>" placeholder="example.com" autocomplete="off"
                class="flex-1 min-w-0 rounded-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700">
            <button class="shrink-0 bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-full">Check</button>
        </form>
        <p class="text-[11px] text-neutral-400">Point A records to: <span class="font-mono text-neutral-700 dark:text-neutral-200"><?= ab_h($serverIp ?: 'not configured') ?></span></p>

        <?php if ($check): ?>
        <div class="mt-3 border-t border-neutral-100 dark:border-dark-border pt-3">
            <p class="font-bold text-sm text-neutral-900 dark:text-white mb-2">
                <?= ab_h($check['domain']) ?> —
                <?= $check['ready'] ? '<span class="text-emerald-600 dark:text-emerald-400">Ready</span>' : '<span class="text-amber-600 dark:text-amber-400">Not ready</span>' ?>
            </p>
            <div class="grid grid-cols-2 gap-3 text-sm mb-2">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-neutral-400">Apex (@)</p>
                    <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= ab_h(ab_dns_status_badge_class($check['root']['status'])) ?>"><?= ab_h(ab_dns_status_label($check['root']['status'])) ?></span>
                    <p class="text-xs text-neutral-500 mt-1 font-mono"><?= ab_h(implode(', ', $check['root']['ips']) ?: '—') ?></p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-neutral-400">www</p>
                    <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= ab_h(ab_dns_status_badge_class($check['www']['status'])) ?>"><?= ab_h(ab_dns_status_label($check['www']['status'])) ?></span>
                    <p class="text-xs text-neutral-500 mt-1 font-mono"><?= ab_h(implode(', ', $check['www']['ips']) ?: '—') ?></p>
                </div>
            </div>
            <p class="text-xs text-neutral-400"><?= ab_h($check['message']) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-400 px-1">Recent domains</p>
    <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm divide-y divide-neutral-100 dark:divide-dark-border overflow-hidden">
        <?php if ($domains === []): ?>
        <p class="p-4 text-center text-xs text-neutral-400">No domains yet.</p>
        <?php else: foreach ($domains as $d): ?>
        <a href="app-dns?domain=<?= rawurlencode((string) $d['domain_name']) ?>" class="flex items-center justify-between gap-2 px-3.5 py-2.5">
            <span class="min-w-0">
                <p class="text-sm font-mono font-semibold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $d['domain_name']) ?></p>
                <p class="text-[11px] text-neutral-400 truncate"><?= ab_h((string) ($d['customer_email'] ?? '')) ?></p>
            </span>
            <span class="shrink-0 text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300">Check</span>
        </a>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php require __DIR__ . '/_app_shell_end.php'; ?>
