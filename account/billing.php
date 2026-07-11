<?php
declare(strict_types=1);
$ab_account_page = 'billing';
$ab_account_title = 'Subscriptions';
$ab_account_crumb = [['label' => 'Billing']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/invoices.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/wallet.php';

// Checkout from cart → create invoice + notify, clear cart
if (isset($_GET['from']) && $_GET['from'] === 'cart') {
    ab_cart_boot();
    $items = ab_cart_get()['items'] ?? [];
    if ($items === []) {
        ab_flash('error', 'Your cart is empty. Add a domain or plan first.');
        header('Location: cart');
        exit;
    }
    $invoice = ab_invoice_create_from_items(
        (int) $customer['id'],
        $items,
        'USD',
        'Created from cart checkout on ' . date('Y-m-d H:i')
    );
    if ($invoice) {
        ab_cart_clear();
        ab_flash('success', 'Invoice ' . $invoice['invoice_number'] . ' created. Complete payment when ready.');
        header('Location: invoice?id=' . (int) $invoice['id']);
        exit;
    }
    ab_flash('error', 'Could not create invoice. Try again.');
    header('Location: cart');
    exit;
}

// Cancel subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_service'])) {
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $sid = (int) ($_POST['service_id'] ?? 0);
        if ($sid > 0 && ab_service_cancel($sid, (int) $customer['id'])) {
            ab_flash('success', 'Subscription cancelled. Access continues until period end where applicable.');
            ab_notify((int) $customer['id'], 'Subscription cancelled', 'A service was cancelled from your account.', 'billing', 'billing');
        } else {
            ab_flash('error', 'Could not cancel that service.');
        }
    }
    header('Location: billing');
    exit;
}

$selectedPlan = isset($_GET['plan']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $_GET['plan'])) : '';
$planLabel = '';
if ($selectedPlan !== '') {
    foreach (ab_fetch_active_plans() as $p) {
        if ((string) $p['slug'] === $selectedPlan) {
            $planLabel = (string) $p['name'];
            break;
        }
    }
    if ($planLabel === '') {
        $planLabel = $selectedPlan;
    }
}

$cid = (int) $customer['id'];
$services = ab_services_list($cid);
$recentInvoices = ab_invoice_list($cid, 5);
$active = array_values(array_filter($services, static fn ($s) => ($s['status'] ?? '') === 'active'));
$other = array_values(array_filter($services, static fn ($s) => ($s['status'] ?? '') !== 'active'));
$walletBalance = ab_wallet_balance($cid);

require __DIR__ . '/_layout_start.php';

if ($selectedPlan !== '') {
    ab_alert_boot(
        'success',
        'You selected “' . $planLabel . '”. Add it from Plans & pricing or check out via cart.',
        'Plan selected'
    );
}
?>

                <div class="mb-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400 mb-1">Billing</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Subscriptions</h2>
                    <p class="mt-2 text-sm text-neutral-400 max-w-xl">Active hosting, domains, and renewals. Order new services from cart or pricing.</p>
                </div>

                <?php if ($selectedPlan !== ''): ?>
                <div class="mb-5 bg-brand-100 dark:bg-brand-900/30 text-brand-900 dark:text-brand-100 rounded-[5px] px-4 py-3 text-sm font-medium">
                    Selected plan: <strong><?= ab_h($planLabel) ?></strong>
                    <a href="pricing" class="ml-2 font-bold underline hover:no-underline">Change plan</a>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 mb-6">
                    <a href="pricing" class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white">Plans &amp; pricing</h3>
                        <p class="mt-1.5 text-[13px] text-neutral-400">Compare and order hosting inside the dashboard.</p>
                        <span class="mt-3 inline-block text-[12px] font-bold text-brand-600 dark:text-brand-300">Open →</span>
                    </a>
                    <a href="billing-invoices" class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white">Invoices</h3>
                        <p class="mt-1.5 text-[13px] text-neutral-400">Pay open invoices and view history.</p>
                        <span class="mt-3 inline-block text-[12px] font-bold text-brand-600 dark:text-brand-300">Open →</span>
                    </a>
                    <a href="wallet" class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white">Wallet</h3>
                        <p class="mt-1.5 text-[13px] text-neutral-400">Balance: <strong class="text-neutral-700 dark:text-neutral-200"><?= ab_h(ab_money($walletBalance)) ?></strong></p>
                        <span class="mt-3 inline-block text-[12px] font-bold text-brand-600 dark:text-brand-300">Open →</span>
                    </a>
                </div>

                <?php if ($active !== []): ?>
                <div class="mb-6">
                    <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white mb-3">Active services</h3>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                        <?php foreach ($active as $svc): ?>
                        <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 flex flex-col gap-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-olive-600 dark:text-olive-400"><?= ab_h((string) $svc['service_type']) ?></p>
                                    <p class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $svc['label']) ?></p>
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_service_status_badge((string) $svc['status'])) ?>"><?= ab_h((string) $svc['status']) ?></span>
                            </div>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[12px] text-neutral-400">
                                <span><?= ab_h((string) $svc['billing_cycle']) ?> · <?= ab_h(ab_money((float) $svc['amount'], (string) $svc['currency'])) ?></span>
                                <?php if (!empty($svc['renews_at'])): ?>
                                <span>Renews <?= ab_h(date('M j, Y', strtotime((string) $svc['renews_at']))) ?></span>
                                <?php endif; ?>
                            </div>
                            <form method="post" class="mt-auto" onsubmit="return confirm('Cancel this subscription?');">
                                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <input type="hidden" name="service_id" value="<?= (int) $svc['id'] ?>">
                                <button type="submit" name="cancel_service" value="1" class="text-[11px] font-bold uppercase tracking-wider text-red-500 hover:underline">Cancel</button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($other !== []): ?>
                <div class="mb-6 max-w-3xl">
                    <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white mb-3">Other services</h3>
                    <ul class="bg-white dark:bg-dark-card rounded-[5px] shadow-card divide-y divide-neutral-100 dark:divide-dark-border">
                        <?php foreach ($other as $svc): ?>
                        <li class="px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-sm text-neutral-900 dark:text-white"><?= ab_h((string) $svc['label']) ?></p>
                                <p class="text-[11px] text-neutral-400"><?= ab_h((string) $svc['service_type']) ?></p>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_service_status_badge((string) $svc['status'])) ?>"><?= ab_h((string) $svc['status']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No subscriptions yet',
                    'Add a plan or domain to your cart, checkout, and pay the invoice to activate services.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php endif; ?>
                <?php if (!empty($recentInvoices)): ?>
                <div class="mt-8 max-w-3xl">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white">Recent invoices</h3>
                        <a href="billing-invoices" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">View all →</a>
                    </div>
                    <ul class="bg-white dark:bg-dark-card rounded-[5px] shadow-card divide-y divide-neutral-100 dark:divide-dark-border">
                        <?php foreach ($recentInvoices as $inv): ?>
                        <li class="px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="invoice?id=<?= (int) $inv['id'] ?>" class="font-semibold text-sm text-neutral-900 dark:text-white hover:underline"><?= ab_h((string) $inv['invoice_number']) ?></a>
                                <p class="text-[11px] text-neutral-400"><?= ab_h(date('M j, Y', strtotime((string) $inv['created_at']))) ?></p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_invoice_status_badge_class((string) $inv['status'])) ?>"><?= ab_h((string) $inv['status']) ?></span>
                                <span class="font-mono text-sm font-bold"><?= ab_h(ab_money((float) $inv['total'], (string) ($inv['currency'] ?? 'USD'))) ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
