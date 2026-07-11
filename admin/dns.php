<?php
/**
 * Admin — DNS manager. Ad-hoc domain check + status across all customer domains.
 * Reuses includes/dns_ssl.php (already used by the customer hosting-ssl flow).
 */
declare(strict_types=1);
$ab_admin_page = 'dns';
$ab_admin_title = 'DNS manager';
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
         ORDER BY d.created_at DESC LIMIT 100"
    )->fetchAll();
} catch (Throwable $e) {
    $domains = [];
}
require __DIR__ . '/_layout_start.php';
?>

<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Check a domain</p>
    <form method="get" class="flex flex-wrap gap-2 mb-4">
        <input name="domain" value="<?= ab_h($checkDomain) ?>" placeholder="example.com"
            class="flex-1 min-w-[220px] rounded-[5px] bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
        <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Check DNS</button>
    </form>
    <p class="text-xs text-neutral-400 dark:text-dark-muted mb-3">Server IP customers should point A records to: <span class="font-mono text-neutral-700 dark:text-neutral-200"><?= ab_h($serverIp ?: 'not configured') ?></span></p>

    <?php if ($check): ?>
    <div class="border border-neutral-100 dark:border-dark-border rounded-[5px] p-4">
        <p class="font-bold text-neutral-900 dark:text-white mb-2"><?= ab_h($check['domain']) ?> — <?= $check['ready'] ? '<span class="text-emerald-600 dark:text-emerald-400">Ready</span>' : '<span class="text-amber-600 dark:text-amber-400">Not ready</span>' ?></p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div>
                <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Apex (@)</p>
                <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= ab_h(ab_dns_status_badge_class($check['root']['status'])) ?>"><?= ab_h(ab_dns_status_label($check['root']['status'])) ?></span>
                <p class="text-xs text-neutral-500 dark:text-dark-muted mt-1 font-mono"><?= ab_h(implode(', ', $check['root']['ips']) ?: '—') ?></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">www</p>
                <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= ab_h(ab_dns_status_badge_class($check['www']['status'])) ?>"><?= ab_h(ab_dns_status_label($check['www']['status'])) ?></span>
                <p class="text-xs text-neutral-500 dark:text-dark-muted mt-1 font-mono"><?= ab_h(implode(', ', $check['www']['ips']) ?: '—') ?></p>
            </div>
        </div>
        <p class="text-xs text-neutral-400 dark:text-dark-muted mt-3"><?= ab_h($check['message']) ?></p>
    </div>
    <?php endif; ?>
</div>

<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <div class="px-4 py-3 border-b border-neutral-100 dark:border-dark-border">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted">All customer domains</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[560px]">
            <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                <tr><th class="p-3">Domain</th><th class="p-3">Customer</th><th class="p-3 text-right"></th></tr>
            </thead>
            <tbody>
                <?php if ($domains === []): ?>
                <tr><td colspan="3" class="p-6 text-neutral-400">No domains yet.</td></tr>
                <?php else: foreach ($domains as $d): ?>
                <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                    <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h((string) $d['domain_name']) ?></td>
                    <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($d['customer_email'] ?? '')) ?></td>
                    <td class="p-3 text-right"><a href="dns?domain=<?= rawurlencode((string) $d['domain_name']) ?>" class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Check</a></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
