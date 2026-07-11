<?php
declare(strict_types=1);
$ab_account_page = 'domains';
$ab_account_title = 'My domains';
$ab_account_crumb = [['label' => 'Domains']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';

$domains = ab_domains_list((int) $customer['id']);

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Domains</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">My domains</h2>
                        <p class="mt-2 text-sm text-neutral-400 max-w-xl">Registered and managed names on your account.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="domains-register" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Register</a>
                        <a href="domains-transfer" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Transfer</a>
                    </div>
                </div>

                <?php if ($domains === []): ?>
                <?php
                ab_account_empty(
                    'No domains yet',
                    'Search and register a domain, check out, and pay the invoice. Activated domains appear here.',
                    'domains-register',
                    'Register domain'
                );
                ?>
                <?php else: ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[520px] text-left">
                            <thead>
                                <tr class="border-b border-neutral-100 dark:border-dark-border text-[10px] uppercase tracking-wider text-neutral-400">
                                    <th class="px-4 py-3 font-bold">Domain</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Expires</th>
                                    <th class="px-4 py-3 font-bold">Registrar</th>
                                    <th class="px-4 py-3 font-bold text-right">DNS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php foreach ($domains as $d): ?>
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $d['domain_name']) ?></td>
                                    <td class="px-4 py-3">
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_service_status_badge((string) $d['status'])) ?>"><?= ab_h((string) $d['status']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-500">
                                        <?= !empty($d['expires_at']) ? ab_h(date('M j, Y', strtotime((string) $d['expires_at']))) : '—' ?>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-400 text-xs uppercase"><?= ab_h((string) $d['registrar']) ?></td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="domains-dns" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Manage →</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
