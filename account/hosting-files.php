<?php
/**
 * File manager entry list — opens secure expiring session in /panel/fm
 */
declare(strict_types=1);
$ab_account_page = 'hosting-files';
$ab_account_title = 'File manager';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Files']];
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
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Files</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">File manager</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        Opens a temporary secure session (expires after idle or max time). Choose a site below.
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Order a plan and provision a site first, then open the file manager.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <ul class="max-w-2xl space-y-2">
                    <?php foreach ($services as $svc): ?>
                    <li class="bg-white dark:bg-dark-card rounded-[5px] shadow-card px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-neutral-900 dark:text-white truncate"><?= ab_h((string) $svc['label']) ?></p>
                            <?php if (!empty($svc['domain_name'])): ?>
                            <p class="text-[11px] text-neutral-400 font-mono"><?= ab_h((string) $svc['domain_name']) ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="../panel/fm-open?id=<?= (int) $svc['id'] ?>"
                            class="shrink-0 rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-3 py-2 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                            Open files
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
