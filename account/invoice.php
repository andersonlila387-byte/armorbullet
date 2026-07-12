<?php
declare(strict_types=1);
$ab_account_page = 'billing-invoices';
$ab_account_title = 'Invoice';
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/invoices.php';
require_once dirname(__DIR__) . '/includes/payments.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/wallet.php';

$customerId = (int) $customer['id'];
$id = (int) ($_GET['id'] ?? 0);
$inv = $id > 0 ? ab_invoice_get($id, $customerId) : null;

if (!$inv) {
    ab_flash('error', 'Invoice not found.');
    header('Location: billing-invoices');
    exit;
}

$ab_account_crumb = [
    ['label' => 'Billing', 'href' => 'billing'],
    ['label' => 'Invoices', 'href' => 'billing-invoices'],
    ['label' => (string) $inv['invoice_number']],
];
$ab_account_title = (string) $inv['invoice_number'];

// Form: start gateway payment or manual confirm (dev mark paid)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session. Try again.');
        header('Location: invoice?id=' . $id);
        exit;
    }

    if (isset($_POST['pay_gateway'])) {
        $gw = (string) ($_POST['gateway'] ?? 'manual');
        $result = ab_pay_start($id, $customerId, $gw, $customer);
        if (!empty($result['ok']) && !empty($result['redirect'])) {
            if (str_starts_with((string) $result['redirect'], 'http')) {
                header('Location: ' . $result['redirect']);
                exit;
            }
            if (!empty($result['message'])) {
                ab_flash('info', (string) $result['message']);
            }
            header('Location: ' . $result['redirect']);
            exit;
        }
        if (!empty($result['ok']) && !empty($result['message'])) {
            ab_flash('info', (string) $result['message']);
            header('Location: invoice?id=' . $id . '&manual=1');
            exit;
        }
        ab_flash('error', $result['error'] ?? 'Payment could not start.');
        header('Location: invoice?id=' . $id);
        exit;
    }

    // Local/dev only: self-service "I have paid" instantly activates with no
    // proof of payment. In production, an admin must confirm bank transfers
    // from admin/invoices.php ("Confirm manual payment") instead.
    if (isset($_POST['confirm_manual'])) {
        if ((string) (ab_config()['env'] ?? 'local') === 'production') {
            ab_flash('error', 'Self-service confirmation isn\'t available — our team will confirm your bank transfer shortly.');
            header('Location: invoice?id=' . $id);
            exit;
        }
        if (ab_pay_complete_success($id, $customerId, 'manual', 'manual-' . time())) {
            ab_flash('success', 'Payment confirmed. Services are being activated.');
        } else {
            ab_flash('error', 'Could not confirm payment.');
        }
        header('Location: invoice?id=' . $id);
        exit;
    }

    // Pay in full from wallet balance
    if (isset($_POST['pay_wallet'])) {
        $total = (float) $inv['total'];
        $currency = (string) ($inv['currency'] ?? 'USD');
        if (ab_wallet_balance($customerId) < $total - 0.001) {
            ab_flash('error', 'Insufficient wallet balance for this invoice.');
        } elseif (!ab_wallet_debit($customerId, $total, 'Paid invoice ' . $inv['invoice_number'], 'invoice', $id, $currency)) {
            ab_flash('error', 'Could not charge wallet. Try again.');
        } elseif (ab_pay_complete_success($id, $customerId, 'wallet', 'wallet-' . time())) {
            ab_flash('success', 'Paid ' . ab_money($total, $currency) . ' from your wallet. Services are being activated.');
        } else {
            // Refund the wallet debit if invoice couldn't be marked paid, so the customer isn't charged for nothing.
            ab_wallet_credit($customerId, $total, 'Reversal — invoice payment failed', 'invoice', $id, $currency);
            ab_flash('error', 'Could not complete payment. Your wallet was not charged.');
        }
        header('Location: invoice?id=' . $id);
        exit;
    }
}

if (isset($_GET['pay'])) {
    $p = (string) $_GET['pay'];
    if ($p === 'success') {
        ab_flash('success', 'Payment successful. Your services are activating.');
    } elseif ($p === 'failed') {
        ab_flash('error', 'Payment failed or was cancelled.');
    }
}

$inv = ab_invoice_get($id, $customerId) ?? $inv;
$status = (string) $inv['status'];
$canPay = in_array($status, ['open', 'overdue', 'draft'], true);
$gateways = ab_pay_enabled_gateways();
$manualNote = isset($_GET['manual']);
$walletBalance = ab_wallet_balance($customerId);
$canPayFromWallet = $canPay && $walletBalance >= (float) $inv['total'] - 0.001;

require __DIR__ . '/_layout_start.php';
?>

                <div class="max-w-3xl mb-6 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Invoice</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">
                            <?= ab_h((string) $inv['invoice_number']) ?>
                        </h2>
                        <p class="mt-1 text-sm text-neutral-400">
                            Issued <?= ab_h(date('F j, Y', strtotime((string) $inv['created_at']))) ?>
                            <?php if (!empty($inv['due_at'])): ?>
                            · Due <?= ab_h(date('F j, Y', strtotime((string) $inv['due_at']))) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="inline-flex px-2.5 py-1 rounded text-[11px] font-bold uppercase tracking-wider <?= ab_h(ab_invoice_status_badge_class($status)) ?>">
                        <?= ab_h($status) ?>
                    </span>
                </div>

                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden mb-4">
                    <div class="px-5 sm:px-6 py-4 border-b border-neutral-100 dark:border-dark-border flex flex-wrap justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Bill to</p>
                            <p class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $customer['name']) ?></p>
                            <p class="text-sm text-neutral-500"><?= ab_h((string) $customer['email']) ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">From</p>
                            <p class="font-semibold text-neutral-900 dark:text-white">Armorbullet Host</p>
                            <p class="text-sm text-neutral-500">billing@armorbullet.host</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[560px] border-collapse">
                            <thead>
                                <tr class="border-b border-neutral-100 dark:border-dark-border text-[10px] uppercase tracking-wider text-neutral-400 text-left bg-neutral-50/80 dark:bg-dark/40">
                                    <th class="px-4 sm:px-5 py-3 font-bold">#</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold">Description</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold">Type</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold text-right">Qty</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold text-right">Unit</th>
                                    <th class="px-4 sm:px-5 py-3 font-bold text-right">Line total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php
                                $rowN = 0;
                                foreach ($inv['items'] as $line):
                                    $rowN++;
                                    $qty = max(1, (float) ($line['qty'] ?? $line['quantity'] ?? 1));
                                    $unit = isset($line['unit_price'])
                                        ? (float) $line['unit_price']
                                        : ((float) $line['line_total'] / $qty);
                                ?>
                                <tr class="hover:bg-neutral-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="px-4 sm:px-5 py-3 text-neutral-400 font-mono text-xs"><?= $rowN ?></td>
                                    <td class="px-4 sm:px-5 py-3 font-medium text-neutral-900 dark:text-white"><?= ab_h((string) $line['description']) ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-neutral-400 text-xs uppercase tracking-wider"><?= ab_h((string) ($line['item_type'] ?? 'item')) ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-right font-mono text-neutral-600 dark:text-neutral-300"><?= ab_h(rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') ?: '1') ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-right font-mono text-neutral-600 dark:text-neutral-300"><?= ab_h(ab_money($unit, (string) $inv['currency'])) ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-right font-mono font-semibold text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $line['line_total'], (string) $inv['currency'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="px-5 sm:px-6 py-4 border-t border-neutral-100 dark:border-dark-border flex flex-col items-end gap-1">
                        <div class="flex justify-between gap-8 w-full max-w-xs text-sm">
                            <span class="text-neutral-400">Subtotal</span>
                            <span class="font-mono"><?= ab_h(ab_money((float) $inv['subtotal'], (string) $inv['currency'])) ?></span>
                        </div>
                        <div class="flex justify-between gap-8 w-full max-w-xs text-base font-bold pt-2 border-t border-neutral-100 dark:border-dark-border mt-1">
                            <span class="text-neutral-900 dark:text-white">Total</span>
                            <span class="font-mono text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $inv['total'], (string) $inv['currency'])) ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($canPay): ?>
                <?php if ($walletBalance > 0): ?>
                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 mb-4 border border-olive-500/20">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white mb-1">Pay from wallet</h3>
                            <p class="text-xs text-neutral-400">Balance: <strong class="text-neutral-700 dark:text-neutral-200"><?= ab_h(ab_money($walletBalance)) ?></strong></p>
                        </div>
                        <?php if ($canPayFromWallet): ?>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="pay_wallet" value="1"
                                class="rounded-[5px] bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-5 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Pay <?= ab_h(ab_money((float) $inv['total'], (string) $inv['currency'])) ?> from wallet
                            </button>
                        </form>
                        <?php else: ?>
                        <p class="text-[11px] text-amber-700 dark:text-amber-300">Not enough for this invoice — pay with a method below, or top up your <a href="wallet" class="font-bold underline">wallet</a>.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 mb-4">
                    <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white mb-1">Pay this invoice</h3>
                    <p class="text-xs text-neutral-400 mb-4">Choose a payment method. After payment, domains and hosting are provisioned automatically.</p>
                    <form method="post" class="space-y-3">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <?php foreach ($gateways as $i => $g): ?>
                            <label class="flex items-start gap-3 border border-neutral-200 dark:border-dark-border p-3 cursor-pointer hover:border-olive-500/50 transition-colors">
                                <input type="radio" name="gateway" value="<?= ab_h($g['code']) ?>" class="mt-1 accent-olive-700"
                                    <?= $i === 0 ? 'checked' : '' ?>>
                                <span>
                                    <span class="block text-sm font-semibold text-neutral-900 dark:text-white"><?= ab_h($g['name']) ?></span>
                                    <?php if ($g['description'] !== ''): ?>
                                    <span class="block text-[11px] text-neutral-400 mt-0.5"><?= ab_h($g['description']) ?></span>
                                    <?php endif; ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" name="pay_gateway" value="1"
                            class="w-full sm:w-auto rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-6 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">
                            Continue to payment
                        </button>
                    </form>
                    <?php if ($manualNote): ?>
                    <div class="mt-4 p-3 border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-950/30 text-sm text-amber-900 dark:text-amber-100">
                        <p class="font-semibold mb-1">Manual payment selected</p>
                        <?php if ((string) (ab_config()['env'] ?? 'local') === 'production'): ?>
                        <p class="text-xs opacity-90">Transfer the total, then email your proof of payment to support — our team confirms bank transfers and activates your service shortly after.</p>
                        <?php else: ?>
                        <p class="text-xs opacity-90 mb-3">Transfer the total and confirm below (local/dev only — production requires admin confirmation).</p>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="confirm_manual" value="1"
                                class="rounded-[5px] bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-4 py-2 text-[11px] font-bold uppercase tracking-wider">
                                I have paid — activate services
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php elseif ($status === 'paid'): ?>
                <div class="max-w-3xl mb-4 p-4 border border-emerald-200 dark:border-emerald-900/40 bg-emerald-50 dark:bg-emerald-950/20 rounded-[5px]">
                    <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                        Paid<?php if (!empty($inv['paid_at'])): ?> on <?= ab_h(date('F j, Y g:i A', strtotime((string) $inv['paid_at']))) ?><?php endif; ?>
                    </p>
                    <p class="text-xs text-emerald-700/80 dark:text-emerald-300/80 mt-1">
                        Services are listed under
                        <a href="billing" class="font-bold underline">Subscriptions</a>,
                        <a href="domains" class="font-bold underline">Domains</a>, and
                        <a href="hosting" class="font-bold underline">Hosting</a>.
                    </p>
                </div>
                <?php endif; ?>

                <div class="max-w-3xl">
                    <a href="billing-invoices" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">← All invoices</a>
                </div>

<?php require __DIR__ . '/_layout_end.php'; ?>
