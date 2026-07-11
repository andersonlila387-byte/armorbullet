<?php
declare(strict_types=1);
$ab_account_page = 'pricing';
$ab_account_title = 'Plans & pricing';
$ab_account_crumb = [
    ['label' => 'Billing', 'href' => 'billing'],
    ['label' => 'Pricing'],
];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';

$plans = ab_fetch_active_plans();
$planCount = count($plans);
$existingDomains = ab_domains_list((int) $customer['id']);

// Precompute every billing-cycle price per plan for the picker modal (no AJAX needed to switch cycles).
foreach ($plans as &$planRef) {
    $cycles = [];
    foreach (array_keys(ab_plan_cycles()) as $c) {
        $cycles[$c] = ab_plan_cycle_price($planRef, $c);
    }
    $planRef['cycle_prices'] = $cycles;
}
unset($planRef);

$specRows = [
    ['label' => 'Monthly price', 'key' => 'price_monthly', 'type' => 'money'],
    ['label' => 'Yearly price', 'key' => 'price_yearly', 'type' => 'money'],
    ['label' => 'Disk storage', 'key' => 'disk_gb', 'type' => 'disk'],
    ['label' => 'Bandwidth', 'key' => 'bandwidth_tb', 'type' => 'bw'],
    ['label' => 'Websites', 'key' => 'websites', 'type' => 'num'],
    ['label' => 'Email accounts', 'key' => 'email_accounts', 'type' => 'num'],
    ['label' => 'Databases', 'key' => 'db_slots', 'type' => 'num'],
];

$allFeatures = [];
foreach ($plans as $p) {
    foreach ($p['features'] ?? [] as $f) {
        if (is_string($f) && $f !== '') {
            $allFeatures[$f] = true;
        }
    }
}
$featureList = array_keys($allFeatures);

if (!function_exists('ab_account_format_spec')) {
    function ab_account_format_spec(array $plan, array $row): string
    {
        $key = $row['key'];
        $type = $row['type'];
        $currency = (string) ($plan['currency'] ?? 'USD');
        $val = $plan[$key] ?? null;
        return match ($type) {
            'money' => ab_money((float) $val, $currency) . ($key === 'price_monthly' ? '/mo' : '/yr'),
            'disk' => (int) $val . ' GB',
            'bw' => rtrim(rtrim(number_format((float) $val, 2), '0'), '.') . ' TB',
            'num' => (string) (int) $val,
            default => (string) $val,
        };
    }
}

require __DIR__ . '/_layout_start.php';
?>
                <style>
                    .acct-pricing-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
                    .acct-pricing-table { min-width: 640px; width: 100%; border-collapse: collapse; }
                    .acct-pricing-table th,
                    .acct-pricing-table td {
                        border: 1px solid rgba(30, 34, 26, 0.1);
                        padding: 0.8rem 1rem;
                        text-align: left;
                        vertical-align: top;
                    }
                    .dark .acct-pricing-table th,
                    .dark .acct-pricing-table td { border-color: #1E221A; }
                    .acct-pricing-table .feat-col {
                        position: sticky;
                        left: 0;
                        z-index: 2;
                        background: #fff;
                    }
                    .dark .acct-pricing-table .feat-col { background: #161a12; }
                    .acct-pricing-table thead th.feat-col {
                        z-index: 3;
                        background: #e6e9de;
                    }
                    .dark .acct-pricing-table thead th.feat-col { background: #0B0C0A; }
                </style>

                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400 mb-1">Order inside your panel</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">
                            Compare plans &amp; deploy
                        </h2>
                        <p class="mt-2 text-sm text-neutral-400 max-w-xl leading-relaxed">
                            Live catalog from your hosting plans. Choose a plan to continue checkout without leaving the dashboard.
                        </p>
                    </div>
                    <a href="billing" class="self-start text-[12px] font-bold text-brand-600 dark:text-brand-300 hover:underline">
                        ← Back to subscriptions
                    </a>
                </div>

                <?php if ($planCount === 0): ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-8 text-center text-sm text-neutral-500">
                    No active plans configured. Ask an admin to add plans in the catalog.
                </div>
                <?php else: ?>

                <!-- Card grid (mobile-first friendly) -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 mb-6">
                    <?php foreach ($plans as $plan):
                        $featured = !empty($plan['is_featured']);
                        $currency = (string) ($plan['currency'] ?? 'USD');
                        $slug = (string) $plan['slug'];
                        $name = (string) $plan['name'];
                    ?>
                    <article class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 flex flex-col <?= $featured ? 'ring-2 ring-brand-500/25' : '' ?>">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div>
                                <?php if ($featured): ?>
                                <span class="inline-block text-[9px] font-bold uppercase tracking-widest bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-1.5 py-0.5 mb-2">Popular</span>
                                <?php endif; ?>
                                <h3 class="font-fancy font-extrabold text-xl text-neutral-900 dark:text-white tracking-tight"><?= ab_h($name) ?></h3>
                                <?php if (!empty($plan['tagline'])): ?>
                                <p class="text-[13px] text-neutral-400 mt-1"><?= ab_h((string) $plan['tagline']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="font-fancy font-extrabold text-2xl text-neutral-900 dark:text-white mt-2">
                            <?= ab_h(ab_money((float) $plan['price_monthly'], $currency)) ?>
                            <span class="text-sm font-sans font-semibold text-neutral-400">/mo</span>
                        </p>
                        <p class="text-[12px] text-neutral-400 mt-0.5">or <?= ab_h(ab_money((float) $plan['price_yearly'], $currency)) ?>/yr</p>
                        <ul class="mt-4 space-y-1.5 text-[13px] text-neutral-600 dark:text-neutral-400 flex-1">
                            <li><?= (int) $plan['disk_gb'] ?> GB disk · <?= ab_h(rtrim(rtrim(number_format((float) $plan['bandwidth_tb'], 2), '0'), '.')) ?> TB bandwidth</li>
                            <li><?= (int) $plan['websites'] ?> sites · <?= (int) $plan['email_accounts'] ?> emails · <?= (int) $plan['db_slots'] ?> DBs</li>
                            <?php foreach (array_slice($plan['features'] ?? [], 0, 4) as $f):
                                if (!is_string($f)) continue;
                            ?>
                            <li class="flex gap-1.5"><span class="text-brand-600 dark:text-brand-300">✓</span> <?= ab_h($f) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="configure?plan=<?= ab_h($slug) ?>"
                            class="mt-5 inline-flex w-full justify-center items-center rounded-[5px] px-4 py-3 text-[12px] font-bold uppercase tracking-wider transition-colors
                            <?= $featured
                                ? 'bg-brand-500 text-white hover:bg-brand-600 dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white'
                                : 'border border-neutral-200 dark:border-dark-border text-neutral-800 dark:text-neutral-100 hover:border-brand-500' ?>">
                            Get <?= ab_h($name) ?> →
                        </a>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- Full comparison table -->
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100 dark:border-dark-border">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white">Full comparison</h3>
                        <p class="text-[12px] text-neutral-400 mt-0.5 md:hidden">Swipe sideways to see every plan →</p>
                    </div>
                    <div class="acct-pricing-wrap">
                        <table class="acct-pricing-table text-sm">
                            <thead>
                                <tr class="bg-brand-100 dark:bg-dark">
                                    <th scope="col" class="feat-col text-[11px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400 w-[11rem]">Feature</th>
                                    <?php foreach ($plans as $plan):
                                        $featured = !empty($plan['is_featured']);
                                    ?>
                                    <th scope="col" class="min-w-[9rem] <?= $featured ? 'bg-brand-200/50 dark:bg-brand-900/30' : '' ?>">
                                        <span class="font-fancy font-extrabold text-neutral-900 dark:text-white"><?= ab_h((string) $plan['name']) ?></span>
                                        <?php if ($featured): ?>
                                        <span class="block text-[9px] font-bold uppercase tracking-widest text-brand-700 dark:text-brand-300 mt-1">Popular</span>
                                        <?php endif; ?>
                                    </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($specRows as $ri => $row): ?>
                                <tr class="<?= $ri % 2 === 0 ? 'bg-brand-50/50 dark:bg-white/[0.02]' : '' ?>">
                                    <th scope="row" class="feat-col text-neutral-700 dark:text-neutral-300 font-semibold"><?= ab_h($row['label']) ?></th>
                                    <?php foreach ($plans as $plan):
                                        $featured = !empty($plan['is_featured']);
                                    ?>
                                    <td class="<?= $featured ? 'bg-brand-50/40 dark:bg-brand-950/20 font-semibold text-neutral-900 dark:text-white' : 'text-neutral-700 dark:text-neutral-300' ?>">
                                        <?= ab_h(ab_account_format_spec($plan, $row)) ?>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>

                                <?php if ($featureList): ?>
                                <tr class="bg-brand-100/80 dark:bg-dark">
                                    <th colspan="<?= 1 + $planCount ?>" class="feat-col text-[10px] font-bold uppercase tracking-[0.2em] text-brand-800 dark:text-brand-300">
                                        Included features
                                    </th>
                                </tr>
                                <?php foreach ($featureList as $fi => $feat): ?>
                                <tr class="<?= $fi % 2 === 0 ? 'bg-brand-50/40 dark:bg-white/[0.02]' : '' ?>">
                                    <th scope="row" class="feat-col text-neutral-700 dark:text-neutral-300 font-medium"><?= ab_h($feat) ?></th>
                                    <?php foreach ($plans as $plan):
                                        $has = in_array($feat, $plan['features'] ?? [], true);
                                        $featured = !empty($plan['is_featured']);
                                    ?>
                                    <td class="<?= $featured ? 'bg-brand-50/40 dark:bg-brand-950/20' : '' ?>">
                                        <?php if ($has): ?>
                                        <span class="text-brand-700 dark:text-brand-300 font-semibold">✓ Yes</span>
                                        <?php else: ?>
                                        <span class="text-neutral-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>

                                <tr>
                                    <th scope="row" class="feat-col text-[11px] uppercase tracking-wider text-neutral-500">Choose</th>
                                    <?php foreach ($plans as $plan):
                                        $slug = (string) $plan['slug'];
                                        $name = (string) $plan['name'];
                                        $featured = !empty($plan['is_featured']);
                                    ?>
                                    <td class="<?= $featured ? 'bg-brand-50/40 dark:bg-brand-950/20' : '' ?>">
                                        <a href="configure?plan=<?= ab_h($slug) ?>"
                                            class="inline-flex justify-center items-center rounded-[5px] px-3 py-2 text-[11px] font-bold uppercase tracking-wider
                                            <?= $featured
                                                ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950'
                                                : 'border border-neutral-200 dark:border-dark-border' ?>">
                                            Get plan
                                        </a>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>


<?php require __DIR__ . '/_layout_end.php'; ?>
