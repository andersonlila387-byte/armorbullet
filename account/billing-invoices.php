<?php
declare(strict_types=1);
$ab_account_page = 'billing-invoices';
$ab_account_title = 'Invoices';
$ab_account_crumb = [['label' => 'Billing', 'href' => 'billing'], ['label' => 'Invoices']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/invoices.php';

$customerId = (int) $customer['id'];
$invoices = ab_invoice_list($customerId);

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Billing</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Invoices</h2>
                        <p class="mt-2 text-sm text-neutral-400 max-w-xl leading-relaxed">Payment history for domains, hosting, and cart checkouts.</p>
                    </div>
                    <a href="cart" class="shrink-0 text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Open cart →</a>
                </div>

                <?php if (empty($invoices)): ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-8 sm:p-12 text-center max-w-xl">
                    <div class="w-14 h-14 mx-auto mb-4 rounded-[5px] bg-[#F4F5F7] dark:bg-dark flex items-center justify-center text-2xl text-brand-500 dark:text-brand-300">◇</div>
                    <h3 class="font-fancy font-extrabold text-xl text-neutral-900 dark:text-white tracking-tight mb-2">No invoices yet</h3>
                    <p class="text-sm text-neutral-400 leading-relaxed mb-6">When you check out from your cart, invoices appear here with status and totals.</p>
                    <a href="cart" class="inline-flex items-center gap-2 rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 font-bold text-xs uppercase tracking-wider px-5 py-3 hover:opacity-90">Go to cart →</a>
                </div>
                <?php else: ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden border border-transparent dark:border-dark-border">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm min-w-[560px]">
                            <thead>
                                <tr class="border-b border-neutral-100 dark:border-dark-border text-[10px] uppercase tracking-wider text-neutral-400">
                                    <th class="px-4 sm:px-5 py-3 font-bold">Invoice</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold">Date</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold">Status</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold text-right">Total</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php foreach ($invoices as $inv): ?>
                                <tr class="hover:bg-neutral-50/80 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-4 sm:px-5 py-3.5">
                                        <p class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $inv['invoice_number']) ?></p>
                                        <?php if (!empty($inv['due_at']) && ($inv['status'] ?? '') !== 'paid'): ?>
                                        <p class="text-[11px] text-neutral-400 mt-0.5">Due <?= ab_h(date('M j, Y', strtotime((string) $inv['due_at']))) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3.5 text-neutral-500 dark:text-neutral-400">
                                        <?= ab_h(date('M j, Y', strtotime((string) $inv['created_at']))) ?>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3.5">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= ab_h(ab_invoice_status_badge_class((string) $inv['status'])) ?>">
                                            <?= ab_h((string) $inv['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3.5 text-right font-mono font-bold text-neutral-900 dark:text-white">
                                        <?= ab_h(ab_money((float) $inv['total'], (string) ($inv['currency'] ?? 'USD'))) ?>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3.5 text-right">
                                        <a href="invoice?id=<?= (int) $inv['id'] ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">View →</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
