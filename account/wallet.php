<?php
/**
 * Customer wallet — balance + transaction history. Refunds issued as store
 * credit land here (see includes/refunds.php); balance can be applied to
 * open invoices from the invoice page.
 */
declare(strict_types=1);
$ab_account_page = 'wallet';
$ab_account_title = 'Wallet';
$ab_account_crumb = [['label' => 'Billing', 'href' => 'billing'], ['label' => 'Wallet']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/wallet.php';

$cid = (int) $customer['id'];
$balance = ab_wallet_balance($cid);
$transactions = ab_wallet_transactions($cid, 100);

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Billing</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Wallet</h2>
                    <p class="mt-2 text-sm text-neutral-400 max-w-xl leading-relaxed">
                        Store credit from refunds and adjustments. Apply your balance to any open invoice at checkout.
                    </p>
                </div>

                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[10px] shadow-card p-6 mb-6 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Available balance</p>
                        <p class="font-fancy font-extrabold text-3xl text-neutral-900 dark:text-white mt-1"><?= ab_h(ab_money($balance)) ?></p>
                    </div>
                    <a href="billing-invoices" class="shrink-0 rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                        Use on an invoice
                    </a>
                </div>

                <div class="max-w-3xl overflow-x-auto bg-white dark:bg-dark-card rounded-[10px] shadow-card">
                    <table class="w-full text-sm text-left min-w-[520px]">
                        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                            <tr>
                                <th class="p-3">Date</th>
                                <th class="p-3">Reason</th>
                                <th class="p-3 text-right">Amount</th>
                                <th class="p-3 text-right">Balance after</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transactions === []): ?>
                            <tr><td colspan="4" class="p-6 text-neutral-400">No wallet activity yet.</td></tr>
                            <?php else: foreach ($transactions as $t): ?>
                            <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0">
                                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted whitespace-nowrap"><?= ab_h(date('M j, Y', strtotime((string) $t['created_at']))) ?></td>
                                <td class="p-3 text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($t['reason'] ?? '—')) ?></td>
                                <td class="p-3 text-right font-mono font-semibold <?= $t['type'] === 'credit' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' ?>">
                                    <?= $t['type'] === 'credit' ? '+' : '−' ?><?= ab_h(ab_money((float) $t['amount'], (string) $t['currency'])) ?>
                                </td>
                                <td class="p-3 text-right font-mono text-neutral-500 dark:text-dark-muted"><?= ab_h(ab_money((float) $t['balance_after'], (string) $t['currency'])) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

<?php require __DIR__ . '/_layout_end.php'; ?>
