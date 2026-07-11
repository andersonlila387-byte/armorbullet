<?php
/**
 * Admin dashboard (T12) — KPIs, revenue/signup trends, plan mix, recent transactions.
 */
declare(strict_types=1);
$ab_admin_page = 'index';
$ab_admin_title = 'Dashboard';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();

$counts = ['customers' => 0, 'services' => 0, 'invoices' => 0, 'plans' => 0];
try {
    $counts['customers'] = (int) ab_db()->query('SELECT COUNT(*) FROM customers')->fetchColumn();
} catch (Throwable $e) {
}
try {
    $counts['services'] = (int) ab_db()->query('SELECT COUNT(*) FROM customer_services')->fetchColumn();
} catch (Throwable $e) {
}
try {
    $counts['invoices'] = (int) ab_db()->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
} catch (Throwable $e) {
}
try {
    $counts['plans'] = (int) ab_db()->query('SELECT COUNT(*) FROM plans')->fetchColumn();
} catch (Throwable $e) {
}

$activeServices = 0;
try {
    $activeServices = (int) ab_db()->query("SELECT COUNT(*) FROM customer_services WHERE status = 'active'")->fetchColumn();
} catch (Throwable $e) {
}

$openInvoices = 0;
try {
    $openInvoices = (int) ab_db()->query("SELECT COUNT(*) FROM invoices WHERE status IN ('open','overdue')")->fetchColumn();
} catch (Throwable $e) {
}

$revenue30 = 0.0;
try {
    $revenue30 = (float) ab_db()->query(
        "SELECT COALESCE(SUM(total),0) FROM invoices WHERE status = 'paid' AND paid_at >= (CURDATE() - INTERVAL 29 DAY)"
    )->fetchColumn();
} catch (Throwable $e) {
}

/** Build a date => 0 map for the trailing $n days (oldest first). */
function ab_dash_last_n_days(int $n): array
{
    $days = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-{$i} days"))] = 0.0;
    }
    return $days;
}

$revenueDays = ab_dash_last_n_days(14);
try {
    $rows = ab_db()->query(
        "SELECT DATE(paid_at) d, SUM(total) t FROM invoices
         WHERE status = 'paid' AND paid_at >= (CURDATE() - INTERVAL 13 DAY)
         GROUP BY DATE(paid_at)"
    )->fetchAll();
    foreach ($rows as $row) {
        if (isset($revenueDays[$row['d']])) {
            $revenueDays[$row['d']] = (float) $row['t'];
        }
    }
} catch (Throwable $e) {
}

$signupDays = ab_dash_last_n_days(14);
try {
    $rows = ab_db()->query(
        "SELECT DATE(created_at) d, COUNT(*) c FROM customers
         WHERE created_at >= (CURDATE() - INTERVAL 13 DAY)
         GROUP BY DATE(created_at)"
    )->fetchAll();
    foreach ($rows as $row) {
        if (isset($signupDays[$row['d']])) {
            $signupDays[$row['d']] = (float) $row['c'];
        }
    }
} catch (Throwable $e) {
}

$planCounts = ['starter' => 0, 'business' => 0, 'pro' => 0, 'other' => 0];
try {
    $rows = ab_db()->query(
        "SELECT plan_slug, COUNT(*) c FROM customer_services WHERE status IN ('active','pending') GROUP BY plan_slug"
    )->fetchAll();
    foreach ($rows as $row) {
        $slug = (string) ($row['plan_slug'] ?? '');
        if (array_key_exists($slug, $planCounts)) {
            $planCounts[$slug] = (int) $row['c'];
        } else {
            $planCounts['other'] += (int) $row['c'];
        }
    }
} catch (Throwable $e) {
}

$transactions = [];
try {
    $transactions = ab_db()->query(
        "SELECT pa.*, c.email AS customer_email, c.name AS customer_name
         FROM payment_attempts pa
         LEFT JOIN customers c ON c.id = pa.customer_id
         ORDER BY pa.id DESC LIMIT 12"
    )->fetchAll();
} catch (Throwable $e) {
    $transactions = [];
}

/** Render a row of daily bars: $days = ['Y-m-d' => value]. */
function ab_dash_bar_chart(array $days, string $cssClass, callable $fmt): void
{
    $max = 0.0;
    foreach ($days as $v) {
        $max = max($max, (float) $v);
    }
    $max = $max > 0 ? $max : 1.0;
    echo '<div class="flex items-end gap-1.5 h-32">';
    foreach ($days as $date => $value) {
        $value = (float) $value;
        $h = $value > 0 ? max(4, (int) round(($value / $max) * 100)) : 2;
        $dateLabel = date('M j', strtotime($date));
        echo '<div class="group relative flex-1 flex flex-col items-center justify-end h-full" tabindex="0">';
        echo '<div class="absolute bottom-full mb-1.5 opacity-0 group-hover:opacity-100 group-focus:opacity-100 transition-opacity pointer-events-none bg-neutral-900 dark:bg-white text-white dark:text-neutral-900 text-[10px] font-bold rounded-[4px] px-2 py-1 whitespace-nowrap z-10 shadow-soft">'
            . ab_h($fmt($value)) . ' <span class="opacity-60 font-normal">· ' . ab_h($dateLabel) . '</span></div>';
        echo '<div class="w-full max-w-[18px] rounded-t-[4px] ' . $cssClass . '" style="height:' . $h . '%"></div>';
        echo '</div>';
    }
    echo '</div>';
    echo '<div class="flex justify-between mt-2 text-[10px] text-neutral-400 dark:text-dark-muted">';
    $keys = array_keys($days);
    echo '<span>' . ab_h(date('M j', strtotime($keys[0]))) . '</span>';
    echo '<span>' . ab_h(date('M j', strtotime($keys[count($keys) - 1]))) . '</span>';
    echo '</div>';
}

$txStatusMap = [
    'success' => ['label' => 'Success', 'dot' => '#0ca30c', 'icon' => '✓'],
    'processing' => ['label' => 'Processing', 'dot' => '#fab219', 'icon' => '⏳'],
    'pending' => ['label' => 'Pending', 'dot' => '#fab219', 'icon' => '⏳'],
    'failed' => ['label' => 'Failed', 'dot' => '#d03b3b', 'icon' => '✕'],
    'cancelled' => ['label' => 'Cancelled', 'dot' => '#d03b3b', 'icon' => '✕'],
];

require __DIR__ . '/_layout_start.php';
?>
<style>
    .dash-bar-revenue { background-color: #2a78d6; }
    .dark .dash-bar-revenue { background-color: #3987e5; }
    .dash-bar-signup { background-color: #1baf7a; }
    .dark .dash-bar-signup { background-color: #199e70; }
    .dash-plan-starter { background-color: #2a78d6; }
    .dark .dash-plan-starter { background-color: #3987e5; }
    .dash-plan-business { background-color: #1baf7a; }
    .dark .dash-plan-business { background-color: #199e70; }
    .dash-plan-pro { background-color: #eda100; }
    .dark .dash-plan-pro { background-color: #c98500; }
    .dash-plan-other { background-color: #898781; }
</style>

<!-- KPIs -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Revenue · 30d</p>
        <p class="text-2xl font-bold mt-1 text-neutral-900 dark:text-white"><?= ab_h(ab_money($revenue30)) ?></p>
        <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-1">Paid invoices, last 30 days</p>
    </div>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Active services</p>
        <p class="text-2xl font-bold mt-1 text-neutral-900 dark:text-white"><?= (int) $activeServices ?></p>
        <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-1">of <?= (int) $counts['services'] ?> total</p>
    </div>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Open invoices</p>
        <p class="text-2xl font-bold mt-1 text-neutral-900 dark:text-white"><?= (int) $openInvoices ?></p>
        <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-1">of <?= (int) $counts['invoices'] ?> total</p>
    </div>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Customers</p>
        <p class="text-2xl font-bold mt-1 text-neutral-900 dark:text-white"><?= (int) $counts['customers'] ?></p>
        <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-1"><?= (int) $counts['plans'] ?> plans on sale</p>
    </div>
</div>

<!-- Trend charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-3">
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Revenue — last 14 days</p>
        <?php ab_dash_bar_chart($revenueDays, 'dash-bar-revenue', fn ($v) => ab_money((float) $v)); ?>
    </div>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">New signups — last 14 days</p>
        <?php ab_dash_bar_chart($signupDays, 'dash-bar-signup', fn ($v) => ((int) $v) . ' ' . ((int) $v === 1 ? 'signup' : 'signups')); ?>
    </div>
</div>

<!-- Plan mix + quick actions -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-3">
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Services by plan</p>
        <?php
        $planLabels = ['starter' => 'Starter', 'business' => 'Business', 'pro' => 'Pro Cloud', 'other' => 'Other'];
        $planMax = max(1, ...array_values($planCounts));
        foreach ($planCounts as $slug => $count):
            if ($count === 0 && $slug === 'other') {
                continue;
            }
            $w = max(3, (int) round(($count / $planMax) * 100));
        ?>
        <div class="mb-3 last:mb-0">
            <div class="flex items-center justify-between text-xs mb-1">
                <span class="font-semibold text-neutral-700 dark:text-neutral-200"><?= ab_h($planLabels[$slug] ?? ucfirst($slug)) ?></span>
                <span class="text-neutral-400 dark:text-dark-muted font-mono"><?= (int) $count ?></span>
            </div>
            <div class="h-2 rounded-[4px] bg-neutral-100 dark:bg-dark overflow-hidden">
                <div class="h-full rounded-[4px] dash-plan-<?= ab_h($slug) ?>" style="width:<?= $w ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Quick actions</p>
        <div class="grid grid-cols-2 gap-2">
            <a href="customers" class="block p-3 rounded-[5px] border border-neutral-100 dark:border-dark-border hover:border-olive-400 transition-colors">
                <p class="font-bold text-sm text-neutral-900 dark:text-white">Customers</p>
                <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-0.5">Search accounts</p>
            </a>
            <a href="services" class="block p-3 rounded-[5px] border border-neutral-100 dark:border-dark-border hover:border-olive-400 transition-colors">
                <p class="font-bold text-sm text-neutral-900 dark:text-white">Services</p>
                <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-0.5">Re-provision aaPanel</p>
            </a>
            <a href="invoices" class="block p-3 rounded-[5px] border border-neutral-100 dark:border-dark-border hover:border-olive-400 transition-colors">
                <p class="font-bold text-sm text-neutral-900 dark:text-white">Invoices</p>
                <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-0.5">Billing status</p>
            </a>
            <a href="plans" class="block p-3 rounded-[5px] border border-neutral-100 dark:border-dark-border hover:border-olive-400 transition-colors">
                <p class="font-bold text-sm text-neutral-900 dark:text-white">Plans</p>
                <p class="text-[11px] text-neutral-400 dark:text-dark-muted mt-0.5">Pricing & features</p>
            </a>
        </div>
    </div>
</div>

<!-- Recent transactions -->
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <div class="px-4 py-3 border-b border-neutral-100 dark:border-dark-border flex items-center justify-between">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted">Recent transactions</p>
        <a href="invoices" class="text-[11px] font-bold text-olive-700 dark:text-olive-300 hover:underline">All invoices</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[640px]">
            <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                <tr>
                    <th class="p-3">Customer</th>
                    <th class="p-3">Gateway</th>
                    <th class="p-3">Amount</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions === []): ?>
                <tr><td colspan="5" class="p-6 text-neutral-400">No transactions yet.</td></tr>
                <?php else: foreach ($transactions as $t):
                    $st = $txStatusMap[(string) ($t['status'] ?? '')] ?? ['label' => ucfirst((string) ($t['status'] ?? '')), 'dot' => '#898781', 'icon' => '•'];
                ?>
                <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0 hover:bg-neutral-50 dark:hover:bg-white/[0.03]">
                    <td class="p-3">
                        <p class="text-neutral-900 dark:text-white font-semibold"><?= ab_h((string) ($t['customer_name'] ?? '—')) ?></p>
                        <p class="text-[11px] text-neutral-400 dark:text-dark-muted font-mono"><?= ab_h((string) ($t['customer_email'] ?? '')) ?></p>
                    </td>
                    <td class="p-3 text-xs uppercase font-bold text-neutral-600 dark:text-neutral-300"><?= ab_h((string) ($t['gateway_code'] ?? '')) ?></td>
                    <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) ($t['amount'] ?? 0), (string) ($t['currency'] ?? 'USD'))) ?></td>
                    <td class="p-3">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-neutral-700 dark:text-neutral-200">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color:<?= ab_h($st['dot']) ?>"></span>
                            <?= ab_h($st['icon']) ?> <?= ab_h($st['label']) ?>
                        </span>
                    </td>
                    <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($t['created_at'] ?? '')) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
