<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/site_helpers.php';
require_once __DIR__ . '/includes/seo.php';

$GLOBALS['ab_current_page'] = 'pricing';
$plans = ab_fetch_active_plans();
$planCount = count($plans);

// Build comparison matrix from DB fields + features
$specRows = [
    ['label' => 'Monthly price', 'key' => 'price_monthly', 'type' => 'money'],
    ['label' => 'Yearly price', 'key' => 'price_yearly', 'type' => 'money'],
    ['label' => 'Disk storage', 'key' => 'disk_gb', 'type' => 'disk'],
    ['label' => 'Bandwidth', 'key' => 'bandwidth_tb', 'type' => 'bw'],
    ['label' => 'Websites', 'key' => 'websites', 'type' => 'num'],
    ['label' => 'Email accounts', 'key' => 'email_accounts', 'type' => 'num'],
    ['label' => 'Databases', 'key' => 'db_slots', 'type' => 'num'],
];

// Union of all feature bullet strings for feature checkmarks
$allFeatures = [];
foreach ($plans as $p) {
    foreach ($p['features'] ?? [] as $f) {
        if (is_string($f) && $f !== '') {
            $allFeatures[$f] = true;
        }
    }
}
$featureList = array_keys($allFeatures);

function ab_format_spec(array $plan, array $row): string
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
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?php /* theme boot is inside site_styles */ ?>
    <title>Full Pricing — Armorbullet Host</title>
    <meta name="description" content="Compare Armorbullet Host plans side by side. Transparent monthly and yearly pricing, storage, bandwidth, and features.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://armorbullet.host/pricing">
    <link rel="icon" href="logo/favicon.png" type="image/png" sizes="any">
    <link rel="apple-touch-icon" href="logo/logo.png">
    <?php
    ab_seo_meta([
        'title' => 'Full Pricing — Armorbullet Host',
        'description' => 'Compare Armorbullet Host plans side by side. Transparent monthly and yearly pricing, storage, bandwidth, and features.',
        'path' => 'pricing',
        'image' => 'https://armorbullet.host/bg-image.jpg',
        'breadcrumb' => [
            ['name' => 'Home', 'path' => ''],
            ['name' => 'Pricing'],
        ],
    ]);
    ?>
    <?php require __DIR__ . '/includes/site_styles.php'; ?>
</head>
<body class="shell-lock bg-neutral-100 dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans w-full flex flex-col theme-transition">

<?php require __DIR__ . '/includes/site_header.php'; ?>

        <main class="flex-1 bg-neutral-100 dark:bg-dark theme-transition">
            <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-10 sm:py-14 lg:py-16">

                <!-- Breadcrumb -->
                <nav aria-label="Breadcrumb" class="mb-6">
                    <ol class="flex flex-wrap items-center gap-1.5 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <li><a href="<?= htmlspecialchars(ab_page(''), ENT_QUOTES, 'UTF-8') ?>" class="text-olive-600 dark:text-olive-400 hover:underline">Home</a></li>
                        <li aria-hidden="true" class="text-neutral-400">/</li>
                        <li><span class="text-neutral-800 dark:text-neutral-200" aria-current="page">Pricing</span></li>
                    </ol>
                </nav>

                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-8 sm:mb-10">
                    <div class="max-w-xl">
                        <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.22em] text-olive-600 dark:text-olive-400 mb-2">Full pricing</p>
                        <h1 class="font-fancy font-light text-3xl sm:text-4xl lg:text-5xl text-neutral-900 dark:text-white tracking-tight leading-[1.05]">
                            Plans, compared
                            <span class="font-extrabold text-olive-700 dark:text-olive-300"> in one table</span>
                        </h1>
                        <p class="mt-4 text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            Every number comes from our plan catalog — edit in admin and this page updates live. Scroll sideways on mobile to see every plan.
                        </p>
                    </div>
                    <a href="<?= htmlspecialchars(ab_page('auth/signup'), ENT_QUOTES, 'UTF-8') ?>"
                        class="self-start inline-flex items-center gap-2 bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-5 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90 transition-opacity">
                        Get started <span>↗</span>
                    </a>
                </div>

                <?php
                $shareUrl = 'https://armorbullet.host/pricing';
                $shareText = 'Armorbullet Host pricing — transparent plans for hosting, storage, and bandwidth.';
                $share = ab_share_links($shareUrl, $shareText);
                ?>
                <div class="flex flex-wrap items-center gap-2 mb-8 sm:mb-10 text-[11px] font-bold uppercase tracking-wider">
                    <span class="text-neutral-400 dark:text-dark-muted">Share this pricing:</span>
                    <a href="<?= htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 hover:border-olive-400 hover:text-olive-700 dark:hover:text-olive-300 transition-colors">
                        WhatsApp
                    </a>
                    <a href="<?= htmlspecialchars($share['telegram'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 hover:border-olive-400 hover:text-olive-700 dark:hover:text-olive-300 transition-colors">
                        Telegram
                    </a>
                    <a href="<?= htmlspecialchars($share['email'], ENT_QUOTES, 'UTF-8') ?>"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 hover:border-olive-400 hover:text-olive-700 dark:hover:text-olive-300 transition-colors">
                        Email
                    </a>
                    <button type="button" data-copy-link="<?= htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="js-ab-copy-link inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 hover:border-olive-400 hover:text-olive-700 dark:hover:text-olive-300 transition-colors">
                        Copy link
                    </button>
                </div>
                <script>
                    document.querySelectorAll('.js-ab-copy-link').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var url = btn.getAttribute('data-copy-link') || '';
                            var done = function () {
                                var original = btn.textContent;
                                btn.textContent = 'Copied!';
                                setTimeout(function () { btn.textContent = original; }, 1500);
                            };
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(url).then(done).catch(function () {});
                            } else {
                                var ta = document.createElement('textarea');
                                ta.value = url;
                                document.body.appendChild(ta);
                                ta.select();
                                try { document.execCommand('copy'); done(); } catch (e) {}
                                document.body.removeChild(ta);
                            }
                        });
                    });
                </script>

                <?php if ($planCount === 0): ?>
                <div class="border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-8 text-center text-sm text-neutral-500">
                    No active plans yet. Add them in the admin panel.
                </div>
                <?php else: ?>

                <!-- Desktop/tablet comparison table -->
                <div class="pricing-table-wrap border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface shadow-sm">
                    <table class="pricing-table">
                        <thead>
                            <tr class="bg-olive-100 dark:bg-dark">
                                <th scope="col" class="feat-col text-[11px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400 w-[11rem]">
                                    Feature
                                </th>
                                <?php foreach ($plans as $plan):
                                    $featured = !empty($plan['is_featured']);
                                ?>
                                <th scope="col" class="min-w-[9.5rem] <?= $featured ? 'bg-olive-200/80 dark:bg-olive-900/50' : '' ?>">
                                    <div class="flex flex-col gap-1">
                                        <?php if ($featured): ?>
                                        <span class="self-start text-[9px] font-bold uppercase tracking-widest bg-olive-900 text-olive-100 dark:bg-olive-200 dark:text-olive-950 px-1.5 py-0.5">Popular</span>
                                        <?php endif; ?>
                                        <span class="font-fancy font-extrabold text-lg text-neutral-900 dark:text-white tracking-tight">
                                            <?= htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!empty($plan['tagline'])): ?>
                                        <span class="text-[11px] font-normal normal-case tracking-normal text-neutral-500 dark:text-neutral-400">
                                            <?= htmlspecialchars((string) $plan['tagline'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php foreach ($specRows as $ri => $row): ?>
                            <tr class="<?= $ri % 2 === 0 ? 'bg-olive-50/40 dark:bg-white/[0.02]' : '' ?>">
                                <th scope="row" class="feat-col text-neutral-700 dark:text-neutral-300">
                                    <?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?>
                                </th>
                                <?php foreach ($plans as $plan):
                                    $featured = !empty($plan['is_featured']);
                                ?>
                                <td class="<?= $featured ? 'bg-olive-50/60 dark:bg-olive-950/20 font-semibold text-neutral-900 dark:text-white' : 'text-neutral-700 dark:text-neutral-300' ?>">
                                    <?= htmlspecialchars(ab_format_spec($plan, $row), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>

                            <?php if ($featureList): ?>
                            <tr class="bg-olive-100/80 dark:bg-dark">
                                <th colspan="<?= 1 + $planCount ?>" class="feat-col text-[10px] font-bold uppercase tracking-[0.2em] text-olive-700 dark:text-olive-400">
                                    Included features
                                </th>
                            </tr>
                            <?php foreach ($featureList as $fi => $feat): ?>
                            <tr class="<?= $fi % 2 === 0 ? 'bg-olive-50/40 dark:bg-white/[0.02]' : '' ?>">
                                <th scope="row" class="feat-col text-neutral-700 dark:text-neutral-300 font-medium normal-case tracking-normal">
                                    <?= htmlspecialchars($feat, ENT_QUOTES, 'UTF-8') ?>
                                </th>
                                <?php foreach ($plans as $plan):
                                    $has = in_array($feat, $plan['features'] ?? [], true);
                                    $featured = !empty($plan['is_featured']);
                                ?>
                                <td class="<?= $featured ? 'bg-olive-50/60 dark:bg-olive-950/20' : '' ?>">
                                    <?php if ($has): ?>
                                    <span class="inline-flex items-center gap-1.5 text-olive-700 dark:text-olive-300 font-semibold">
                                        <span aria-hidden="true">✓</span> Yes
                                    </span>
                                    <?php else: ?>
                                    <span class="text-neutral-400 dark:text-neutral-600">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- CTA row -->
                            <tr class="bg-white dark:bg-dark-surface">
                                <th scope="row" class="feat-col text-neutral-500 text-[11px] uppercase tracking-wider">Choose</th>
                                <?php foreach ($plans as $plan):
                                    $slug = (string) $plan['slug'];
                                    $name = (string) $plan['name'];
                                    $featured = !empty($plan['is_featured']);
                                ?>
                                <td class="<?= $featured ? 'bg-olive-50/60 dark:bg-olive-950/20' : '' ?>">
                                    <a href="<?= htmlspecialchars(ab_page('auth/signup') . '?plan=' . rawurlencode($slug), ENT_QUOTES, 'UTF-8') ?>"
                                        class="inline-flex w-full sm:w-auto justify-center items-center px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider transition-colors
                                        <?= $featured
                                            ? 'bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 hover:opacity-90'
                                            : 'border border-neutral-300 dark:border-neutral-600 text-neutral-800 dark:text-neutral-100 hover:border-olive-600 dark:hover:border-olive-400' ?>">
                                        Choose <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-[11px] text-neutral-500 dark:text-neutral-500 md:hidden">
                    Swipe the table sideways to compare all plans →
                </p>

                <?php endif; ?>

                <div class="mt-12 flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between border-t border-neutral-200 dark:border-dark-border pt-8">
                    <p class="text-sm text-neutral-600 dark:text-neutral-400 max-w-md">
                        Questions about which plan fits? Read the FAQ or talk to support before you deploy.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="<?= htmlspecialchars(ab_section('trust'), ENT_QUOTES, 'UTF-8') ?>"
                            class="text-xs font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 border-b border-olive-500/40 pb-0.5 hover:border-olive-700">
                            FAQ →
                        </a>
                        <a href="mailto:support@armorbullet.host"
                            class="text-xs font-bold uppercase tracking-wider text-neutral-500 hover:text-olive-600">
                            support@armorbullet.host
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <?php require __DIR__ . '/includes/site_footer.php'; ?>

    <?php require __DIR__ . '/includes/site_scripts.php'; ?>
</body>
</html>
