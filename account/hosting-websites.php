<?php
/**
 * Websites overview — primary domain + subdomains (folders), as one table.
 */
declare(strict_types=1);
$ab_account_page = 'hosting-websites';
$ab_account_title = 'Websites';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Websites']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/subdomains.php';
require_once dirname(__DIR__) . '/includes/dns_ssl.php';

$cid = (int) $customer['id'];
$serverIp = ab_aapanel_server_ip();

$services = ab_services_list($cid, 'hosting');
if ($services === []) {
    $all = ab_services_list($cid);
    $services = array_values(array_filter($all, static fn ($s) => in_array(($s['service_type'] ?? ''), ['hosting', 'vps'], true)));
}

// Flatten every service's primary domain + its subdomains into one row list.
$rows = [];
$totalUsed = 0;
$totalSlots = 0;
foreach ($services as $svc) {
    $sid = (int) $svc['id'];
    $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
    if (!is_array($meta)) {
        $meta = [];
    }
    $domain = (string) ($svc['domain_name'] ?? $meta['domain'] ?? '');
    $subs = ab_hosting_subdomains_from_meta($meta);
    $totalUsed += count($subs);
    $totalSlots += ab_hosting_subdomain_slots($meta, is_array($meta['entitlements'] ?? null) ? $meta['entitlements'] : []);

    $rows[] = [
        'type' => 'primary',
        'service_id' => $sid,
        'label' => (string) $svc['label'],
        'host' => $domain !== '' ? $domain : '(no domain yet)',
        'path' => (string) ($meta['path'] ?? ''),
        'wp' => !empty($meta['wordpress']['installed']),
        'ssl' => !empty($meta['ssl']['ok']),
        'dns' => !empty($meta['dns_check']['ready']),
        'has_domain' => $domain !== '',
    ];
    foreach ($subs as $sub) {
        $rows[] = [
            'type' => 'subdomain',
            'service_id' => $sid,
            'label' => (string) $svc['label'],
            'host' => (string) $sub['host'],
            'path' => '/' . (string) $sub['folder'],
            'wp' => false,
            'ssl' => false,
            'dns' => false,
            'has_domain' => true,
        ];
    }
}

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 max-w-4xl flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Sites</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Your websites</h2>
                        <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                            Primary domains and Hostinger-style subdomains (each points to a folder) — every site your plan allows, in one place.
                        </p>
                    </div>
                    <a href="hosting-subdomains" class="shrink-0 rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                        Add website
                    </a>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No websites yet',
                    'After you have hosting, connect a domain and create additional websites.',
                    'pricing',
                    'Get hosting first'
                );
                ?>
                <?php else: ?>

                <?php if ($totalSlots > 0): ?>
                <p class="max-w-4xl mb-3 text-[12px] text-neutral-400"><?= $totalUsed ?> of <?= $totalSlots ?> websites used across your plan(s).</p>
                <?php endif; ?>

                <div class="max-w-4xl overflow-x-auto bg-white dark:bg-dark-card rounded-[10px] shadow-card">
                    <table class="w-full text-sm text-left min-w-[640px]">
                        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                            <tr>
                                <th class="p-3">Site</th>
                                <th class="p-3">Type</th>
                                <th class="p-3">Path</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                            <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0 align-top">
                                <td class="p-3">
                                    <p class="font-mono text-neutral-900 dark:text-white font-semibold break-all"><?= ab_h($r['host']) ?></p>
                                    <p class="text-[11px] text-neutral-400"><?= ab_h($r['label']) ?></p>
                                </td>
                                <td class="p-3 text-[11px] font-bold uppercase tracking-wider <?= $r['type'] === 'primary' ? 'text-olive-700 dark:text-olive-300' : 'text-neutral-500 dark:text-dark-muted' ?>">
                                    <?= $r['type'] === 'primary' ? 'Primary' : 'Subdomain' ?>
                                </td>
                                <td class="p-3 text-[11px] font-mono text-neutral-500 dark:text-dark-muted break-all"><?= ab_h($r['path'] !== '' ? $r['path'] : '—') ?></td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-1">
                                        <?php if ($r['wp']): ?><span class="text-[9.5px] font-bold uppercase px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">WP</span><?php endif; ?>
                                        <?php if ($r['ssl']): ?><span class="text-[9.5px] font-bold uppercase px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">SSL</span><?php endif; ?>
                                        <?php if ($r['dns']): ?><span class="text-[9.5px] font-bold uppercase px-1.5 py-0.5 rounded bg-olive-100 text-olive-900 dark:bg-olive-950/40 dark:text-olive-200">DNS OK</span><?php endif; ?>
                                        <?php if (!$r['has_domain']): ?><span class="text-[9.5px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">No domain</span><?php endif; ?>
                                    </div>
                                </td>
                                <td class="p-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-2 text-[11px] font-bold uppercase tracking-wider">
                                        <?php if ($r['type'] === 'primary'): ?>
                                        <a href="hosting#svc-<?= $r['service_id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline">Manage</a>
                                        <?php if ($r['wp']): ?><a href="../panel/wp?id=<?= $r['service_id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline">WordPress</a><?php endif; ?>
                                        <?php else: ?>
                                        <a href="hosting-subdomains#svc-<?= $r['service_id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline">Manage</a>
                                        <?php endif; ?>
                                        <a href="../panel/fm-open?id=<?= $r['service_id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline">Files</a>
                                        <?php if ($r['has_domain']): ?>
                                        <a href="https://<?= ab_h($r['host']) ?>" target="_blank" rel="noopener" class="text-olive-700 dark:text-olive-300 hover:underline">Open ↗</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="mt-4 max-w-4xl text-[11px] text-neutral-400">
                    Server IP for DNS: <code class="font-mono text-neutral-600 dark:text-neutral-300"><?= ab_h($serverIp) ?></code>
                </p>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
