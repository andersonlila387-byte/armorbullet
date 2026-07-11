<?php
declare(strict_types=1);
$ab_account_page = 'home';
$ab_account_title = 'Dashboard';
$ab_account_crumb = [];
require __DIR__ . '/_init.php';

$orders = [];
try {
    $stmt = ab_db()->prepare(
        'SELECT o.order_ref, o.amount, o.currency, o.status, o.billing_cycle, o.created_at, p.name AS plan_name
         FROM orders o
         LEFT JOIN plans p ON p.id = o.plan_id
         WHERE o.customer_email = ? OR o.customer_id = ?
         ORDER BY o.id DESC LIMIT 8'
    );
    $stmt->execute([(string) $customer['email'], (int) $customer['id']]);
    $orders = $stmt->fetchAll();
} catch (Throwable $e) {
    try {
        $stmt = ab_db()->prepare(
            'SELECT o.order_ref, o.amount, o.currency, o.status, o.billing_cycle, o.created_at, p.name AS plan_name
             FROM orders o LEFT JOIN plans p ON p.id = o.plan_id
             WHERE o.customer_email = ? ORDER BY o.id DESC LIMIT 8'
        );
        $stmt->execute([(string) $customer['email']]);
        $orders = $stmt->fetchAll();
    } catch (Throwable $e2) {
        $orders = [];
    }
}

$plans = ab_fetch_active_plans();
$firstName = explode(' ', (string) $customer['name'])[0] ?: 'there';
$orderCount = count($orders);
$paidTotal = 0.0;
foreach ($orders as $o) {
    if (in_array(($o['status'] ?? ''), ['paid', 'completed'], true)) {
        $paidTotal += (float) $o['amount'];
    }
}
// Demo-friendly usage bars (placeholder ranges until real metrics exist)
$usageBands = [
    ['label' => '10–20%', 'lo' => 22, 'hi' => 55],
    ['label' => '20–30%', 'lo' => 18, 'hi' => 62],
    ['label' => '30–40%', 'lo' => 28, 'hi' => 48],
    ['label' => '40–50%', 'lo' => 35, 'hi' => 72],
    ['label' => '50–60%', 'lo' => 25, 'hi' => 58],
    ['label' => '60–70%', 'lo' => 20, 'hi' => 50],
    ['label' => '70–80%', 'lo' => 32, 'hi' => 68],
    ['label' => '80–90%', 'lo' => 24, 'hi' => 52],
    ['label' => '90–100%', 'lo' => 30, 'hi' => 60],
];

// Sample service rows for table UI (empty services → illustrative empty-friendly rows from plans)
$tableRows = [];
foreach ($orders as $i => $o) {
    $tableRows[] = [
        'name' => $o['plan_name'] ?? ('Service-' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)),
        'config' => strtoupper((string) ($o['billing_cycle'] ?? 'monthly')),
        'meta' => (string) ($o['order_ref'] ?? '—'),
        'ip' => '—',
        'status' => (string) ($o['status'] ?? 'pending'),
        'amount' => ab_money((float) $o['amount'], (string) ($o['currency'] ?? 'USD')),
    ];
}

require __DIR__ . '/_layout_start.php';
?>

                <!-- Stat cards (Datara-style) -->
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
                    <?php
                    $stats = [
                        ['value' => (string) max($orderCount, 0), 'suffix' => $orderCount ? '' : '', 'label' => 'Total orders', 'icon' => '▣'],
                        ['value' => '0', 'suffix' => '', 'label' => 'Active sites', 'icon' => '◫'],
                        ['value' => '0', 'suffix' => '', 'label' => 'Domains', 'icon' => '◎'],
                        ['value' => (string) $orderCount, 'suffix' => '', 'label' => 'Invoices', 'icon' => '☰'],
                    ];
                    foreach ($stats as $s):
                    ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card px-4 sm:px-5 py-4 sm:py-5 flex items-start justify-between gap-3 theme-smooth">
                        <div>
                            <p class="font-fancy font-extrabold text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight leading-none">
                                <?= ab_h($s['value']) ?><?php if ($s['suffix'] !== ''): ?><span class="text-brand-500 text-lg align-top"><?= ab_h($s['suffix']) ?></span><?php endif; ?>
                            </p>
                            <p class="mt-2 text-[12px] sm:text-[13px] font-medium text-neutral-400 dark:text-dark-muted"><?= ab_h($s['label']) ?></p>
                        </div>
                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-[5px] bg-[#F4F5F7] dark:bg-dark flex items-center justify-center text-neutral-400 dark:text-dark-muted text-lg shrink-0">
                            <?= ab_h($s['icon']) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Usage + Balance row -->
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-3 sm:gap-4 mb-4 sm:mb-5">
                    <!-- Usage Summary -->
                    <section class="lg:col-span-3 bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <h2 class="font-fancy font-bold text-base sm:text-lg text-neutral-900 dark:text-white tracking-tight">Usage summary</h2>
                            <span class="text-[12px] font-medium text-neutral-400 border border-neutral-100 dark:border-dark-border rounded-full px-3 py-1">This month</span>
                        </div>
                        <div class="flex gap-3 sm:gap-4">
                            <div class="hidden sm:flex flex-col justify-between text-[10px] text-neutral-400 font-medium py-1 w-8 text-right shrink-0 h-40">
                                <span>100</span><span>75</span><span>50</span><span>25</span><span>0</span>
                            </div>
                            <div class="flex-1 flex items-end justify-between gap-1 sm:gap-2 h-40 px-1">
                                <?php foreach ($usageBands as $b):
                                    $bottom = (int) $b['lo'];
                                    $height = max(8, (int) $b['hi'] - (int) $b['lo']);
                                ?>
                                <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                    <div class="usage-range h-full w-2 sm:w-2.5">
                                        <span style="bottom:<?= $bottom ?>%;height:<?= $height ?>%"></span>
                                    </div>
                                    <span class="text-[9px] sm:text-[10px] text-neutral-400 font-medium whitespace-nowrap scale-90 sm:scale-100 origin-top"><?= ab_h(explode('–', $b['label'])[0]) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <p class="mt-4 text-[11px] text-neutral-400">Resource usage preview — connects to live metrics when services are provisioned.</p>
                    </section>

                    <!-- Balance Summary -->
                    <section class="lg:col-span-2 bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <h2 class="font-fancy font-bold text-base sm:text-lg text-neutral-900 dark:text-white tracking-tight">Balance summary</h2>
                            <span class="text-[12px] font-medium text-neutral-400 border border-neutral-100 dark:border-dark-border rounded-full px-3 py-1">Account</span>
                        </div>
                        <div class="space-y-2.5 flex-1">
                            <div class="flex items-center justify-between rounded-[5px] bg-[#F4F5F7] dark:bg-dark px-4 py-3">
                                <span class="text-[13px] font-medium text-neutral-500 dark:text-dark-muted">Total spent</span>
                                <span class="text-[13px] font-bold text-neutral-900 dark:text-white font-mono"><?= ab_h(ab_money($paidTotal > 0 ? $paidTotal : 0, 'USD')) ?></span>
                            </div>
                            <div class="flex items-center justify-between rounded-[5px] bg-[#F4F5F7] dark:bg-dark px-4 py-3">
                                <span class="text-[13px] font-medium text-neutral-500 dark:text-dark-muted">Open orders</span>
                                <span class="text-[13px] font-bold text-neutral-900 dark:text-white font-mono"><?= (int) $orderCount ?></span>
                            </div>
                            <div class="flex items-center justify-between rounded-[5px] bg-[#F4F5F7] dark:bg-dark px-4 py-3">
                                <span class="text-[13px] font-medium text-neutral-500 dark:text-dark-muted">Active sites</span>
                                <span class="text-[13px] font-bold text-neutral-900 dark:text-white font-mono">0</span>
                            </div>
                        </div>
                        <div class="mt-5 flex flex-col sm:flex-row gap-2">
                            <a href="billing-invoices"
                                class="flex-1 inline-flex items-center justify-center gap-2 rounded-[5px] bg-brand-100 dark:bg-brand-900/40 text-brand-700 dark:text-brand-200 text-[12px] font-bold px-4 py-3 hover:opacity-90 transition-opacity">
                                ☁ Invoices
                            </a>
                            <a href="pricing"
                                class="flex-1 inline-flex items-center justify-center gap-2 rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white text-[12px] font-bold px-4 py-3 hover:opacity-90 transition-opacity">
                                + Add service
                            </a>
                        </div>
                    </section>
                </div>

                <!-- Services table (Cloud VPS List style) -->
                <section class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 sm:py-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-fancy font-bold text-base sm:text-lg text-neutral-900 dark:text-white tracking-tight">Cloud services</h2>
                        <div class="flex items-center gap-2">
                            <a href="pricing"
                                class="inline-flex items-center gap-1.5 rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white text-[12px] font-bold px-4 py-2.5 hover:opacity-90">
                                + Add new
                            </a>
                            <a href="hosting"
                                class="inline-flex items-center gap-1 rounded-[5px] border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 text-[12px] font-bold px-4 py-2.5 hover:border-brand-500">
                                View all
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left text-[13px]">
                            <thead>
                                <tr class="bg-brand-50 dark:bg-brand-950/40 text-neutral-500 dark:text-dark-muted">
                                    <th class="px-5 sm:px-6 py-3 font-semibold text-[12px]">Name</th>
                                    <th class="px-4 py-3 font-semibold text-[12px]">Configuration</th>
                                    <th class="px-4 py-3 font-semibold text-[12px]">Reference</th>
                                    <th class="px-4 py-3 font-semibold text-[12px]">Amount</th>
                                    <th class="px-4 py-3 font-semibold text-[12px]">Status</th>
                                    <th class="px-5 sm:px-6 py-3 font-semibold text-[12px] text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php if (!$tableRows): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <p class="font-semibold text-neutral-800 dark:text-neutral-200 mb-1">No services yet</p>
                                        <p class="text-[13px] text-neutral-400 mb-4">Order hosting to populate this list like a live cloud inventory.</p>
                                        <a href="pricing" class="inline-flex rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white text-[12px] font-bold px-5 py-2.5">Browse plans</a>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($tableRows as $row):
                                    $st = strtolower($row['status']);
                                    $pill = 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300';
                                    if (in_array($st, ['paid', 'running', 'active', 'completed'], true)) {
                                        $pill = 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300';
                                        $label = $st === 'paid' ? 'Active' : ucfirst($st);
                                    } elseif (in_array($st, ['pending', 'awaiting_payment'], true)) {
                                        $pill = 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300';
                                        $label = 'Pending';
                                    } elseif (in_array($st, ['failed', 'cancelled', 'paused'], true)) {
                                        $pill = 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300';
                                        $label = ucfirst($st);
                                    } else {
                                        $label = ucfirst($st);
                                    }
                                ?>
                                <tr class="hover:bg-neutral-50/80 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-5 sm:px-6 py-4 font-semibold text-neutral-800 dark:text-neutral-100"><?= ab_h($row['name']) ?></td>
                                    <td class="px-4 py-4 text-neutral-500"><?= ab_h($row['config']) ?></td>
                                    <td class="px-4 py-4 font-mono text-[12px] text-neutral-500"><?= ab_h($row['meta']) ?></td>
                                    <td class="px-4 py-4 font-mono text-neutral-700 dark:text-neutral-300"><?= ab_h($row['amount']) ?></td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold <?= $pill ?>"><?= ab_h($label) ?></span>
                                    </td>
                                    <td class="px-5 sm:px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <a href="billing" class="w-8 h-8 rounded-[5px] inline-flex items-center justify-center text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5 hover:text-brand-500" title="View">👁</a>
                                            <a href="hosting" class="w-8 h-8 rounded-[5px] inline-flex items-center justify-center text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5 hover:text-brand-500" title="Manage">✎</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Quick links under table -->
                <div class="mt-4 sm:mt-5 grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <?php
                    $quick = [
                        ['href' => 'hosting', 'label' => 'Hosting', 'desc' => 'Sites & servers'],
                        ['href' => 'domains', 'label' => 'Domains', 'desc' => 'DNS & transfers'],
                        ['href' => 'emails', 'label' => 'Email', 'desc' => 'Mailboxes'],
                        ['href' => 'support', 'label' => 'Support', 'desc' => 'Tickets & help'],
                    ];
                    foreach ($quick as $q):
                    ?>
                    <a href="<?= ab_h($q['href']) ?>" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card px-4 py-4 hover:ring-2 hover:ring-brand-500/20 transition-all">
                        <p class="text-[13px] font-bold text-neutral-900 dark:text-white"><?= ab_h($q['label']) ?></p>
                        <p class="text-[11px] text-neutral-400 mt-0.5"><?= ab_h($q['desc']) ?></p>
                    </a>
                    <?php endforeach; ?>
                </div>

<?php require __DIR__ . '/_layout_end.php'; ?>
