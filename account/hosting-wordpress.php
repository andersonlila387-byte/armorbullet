<?php
/**
 * WordPress entry list — opens panel/wp for install or one-click login.
 */
declare(strict_types=1);
$ab_account_page = 'hosting-wordpress';
$ab_account_title = 'WordPress';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'WordPress']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';

$cid = (int) $customer['id'];
$services = ab_services_list($cid, 'hosting');
if ($services === []) {
    $all = ab_services_list($cid);
    $services = array_values(array_filter($all, static fn ($s) => in_array(($s['service_type'] ?? ''), ['hosting', 'vps'], true)));
}

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 max-w-2xl">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">WordPress</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">WordPress</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        One-click install and Hostinger/cPanel-style auto-login to wp-admin. Manage each site in the secure panel.
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Order a plan and provision a site first, then install WordPress.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <ul class="max-w-2xl space-y-2">
                    <?php foreach ($services as $svc):
                        $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
                        if (!is_array($meta)) {
                            $meta = [];
                        }
                        $wpOn = !empty($meta['wordpress']['installed']);
                        $sid = (int) $svc['id'];
                    ?>
                    <li class="bg-white dark:bg-dark-card rounded-[5px] shadow-card px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-neutral-900 dark:text-white truncate"><?= ab_h((string) $svc['label']) ?></p>
                            <p class="text-[11px] text-neutral-400">
                                <?php if (!empty($svc['domain_name'])): ?>
                                <span class="font-mono"><?= ab_h((string) $svc['domain_name']) ?></span>
                                ·
                                <?php endif; ?>
                                <?php if ($wpOn): ?>
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Installed</span>
                                <?php else: ?>
                                <span class="text-neutral-500">Not installed</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <?php if ($wpOn): ?>
                            <a href="../panel/wp?id=<?= $sid ?>&amp;auto=1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-3 py-2 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Login to WP
                            </a>
                            <a href="../panel/wp?id=<?= $sid ?>"
                                class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-3 py-2 text-[11px] font-bold uppercase tracking-wider">
                                Manage
                            </a>
                            <?php else: ?>
                            <a href="../panel/wp?id=<?= $sid ?>"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-3 py-2 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Install WordPress
                            </a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
