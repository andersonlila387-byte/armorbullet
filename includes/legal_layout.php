<?php
/**
 * Shared layout for legal / company content pages.
 * Set before include:
 *   $legal_title, $legal_desc, $legal_slug, $legal_updated (optional)
 *   $legal_body = HTML string or set $legal_sections = list of ['h'=>'','p'=>''] / ['h'=>'','ul'=>[]]
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/site_helpers.php';
require_once __DIR__ . '/ab_alert.php';
require_once __DIR__ . '/ab_theme.php';
require_once __DIR__ . '/fonts.php';
require_once __DIR__ . '/seo.php';

$legal_title   = $legal_title ?? 'Legal';
$legal_desc    = $legal_desc ?? '';
$legal_slug    = $legal_slug ?? 'legal';
$legal_updated = $legal_updated ?? date('F j, Y');
$legal_sections = $legal_sections ?? [];
$GLOBALS['ab_current_page'] = $legal_slug;

function ab_legal_render_sections(array $sections): void
{
    foreach ($sections as $sec) {
        $h = (string) ($sec['h'] ?? '');
        if ($h !== '') {
            echo '<h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight mt-10 mb-3">' .
                htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . "</h2>\n";
        }
        if (!empty($sec['p'])) {
            $paras = is_array($sec['p']) ? $sec['p'] : [$sec['p']];
            foreach ($paras as $p) {
                echo '<p class="text-sm sm:text-[15px] text-neutral-600 dark:text-neutral-400 leading-relaxed mb-4">' .
                    htmlspecialchars((string) $p, ENT_QUOTES, 'UTF-8') . "</p>\n";
            }
        }
        if (!empty($sec['ul']) && is_array($sec['ul'])) {
            echo '<ul class="list-disc pl-5 mb-4 space-y-2 text-sm sm:text-[15px] text-neutral-600 dark:text-neutral-400 leading-relaxed">';
            foreach ($sec['ul'] as $li) {
                echo '<li>' . htmlspecialchars((string) $li, ENT_QUOTES, 'UTF-8') . '</li>';
            }
            echo "</ul>\n";
        }
        if (!empty($sec['html'])) {
            // Trusted static content only (defined in PHP files, not user input)
            echo $sec['html'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($legal_title, ENT_QUOTES, 'UTF-8') ?> — Armorbullet Host</title>
    <meta name="description" content="<?= htmlspecialchars($legal_desc !== '' ? $legal_desc : $legal_title . ' for Armorbullet Host.', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://armorbullet.host/<?= htmlspecialchars($legal_slug, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" href="logo/favicon.png" type="image/png" sizes="any">
    <?php
    ab_seo_meta([
        'title' => $legal_title . ' — Armorbullet Host',
        'description' => $legal_desc !== '' ? $legal_desc : $legal_title . ' for Armorbullet Host.',
        'path' => $legal_slug,
        'breadcrumb' => [
            ['name' => 'Home', 'path' => ''],
            ['name' => $legal_title],
        ],
    ]);
    ?>
    <?php require __DIR__ . '/site_styles.php'; ?>
</head>
<body class="shell-lock bg-neutral-100 dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans w-full flex flex-col theme-transition min-h-screen">

<?php require __DIR__ . '/site_header.php'; ?>

        <main class="flex-1 bg-neutral-50 dark:bg-dark theme-transition">
            <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-10 sm:py-14 lg:py-16">
                <nav aria-label="Breadcrumb" class="mb-6">
                    <ol class="flex flex-wrap items-center gap-1.5 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <li><a href="<?= htmlspecialchars(ab_page(''), ENT_QUOTES, 'UTF-8') ?>" class="text-olive-600 dark:text-olive-400 hover:underline">Home</a></li>
                        <li aria-hidden="true" class="text-neutral-400">/</li>
                        <li><span class="text-neutral-800 dark:text-neutral-200" aria-current="page"><?= htmlspecialchars($legal_title, ENT_QUOTES, 'UTF-8') ?></span></li>
                    </ol>
                </nav>

                <header class="max-w-3xl mb-8 sm:mb-10">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-olive-600 dark:text-olive-400 mb-2">Legal &amp; company</p>
                    <h1 class="font-fancy font-light text-3xl sm:text-4xl lg:text-5xl text-neutral-900 dark:text-white tracking-tight leading-[1.05]">
                        <?= htmlspecialchars($legal_title, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <?php if ($legal_desc !== ''): ?>
                    <p class="mt-4 text-sm sm:text-base text-neutral-600 dark:text-neutral-400 leading-relaxed"><?= htmlspecialchars($legal_desc, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <p class="mt-3 text-[12px] text-neutral-400">Last updated: <?= htmlspecialchars($legal_updated, ENT_QUOTES, 'UTF-8') ?></p>
                </header>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
                    <aside class="lg:col-span-3 order-2 lg:order-1">
                        <div class="lg:sticky lg:top-28 border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-4 sm:p-5">
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400 mb-3">On this site</p>
                            <nav class="flex flex-col gap-1.5 text-sm">
                                <?php
                                $links = [
                                    'about' => 'About us',
                                    'contact' => 'Contact',
                                    'privacy' => 'Privacy policy',
                                    'terms' => 'Terms of service',
                                    'hosting-agreement' => 'Hosting agreement',
                                    'aup' => 'Acceptable use',
                                    'cookies' => 'Cookie policy',
                                    'dpa' => 'Data processing (DPA)',
                                    'refund' => 'Refund policy',
                                    'sla' => 'Service level (SLA)',
                                    'security-policy' => 'Security policy',
                                    'abuse' => 'Abuse policy',
                                    'domain-disputes' => 'Domain disputes',
                                ];
                                foreach ($links as $slug => $label):
                                    $active = ($legal_slug === $slug);
                                ?>
                                <a href="<?= htmlspecialchars(ab_page($slug), ENT_QUOTES, 'UTF-8') ?>"
                                    class="px-2 py-1.5 transition-colors <?= $active ? 'font-bold text-olive-800 dark:text-olive-200 bg-olive-100/80 dark:bg-olive-900/30' : 'text-neutral-600 dark:text-neutral-400 hover:text-olive-700 dark:hover:text-olive-300' ?>">
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    </aside>

                    <article class="lg:col-span-9 order-1 lg:order-2 border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-5 sm:p-8 lg:p-10">
                        <p class="text-xs text-neutral-500 dark:text-neutral-500 mb-6 leading-relaxed border-b border-neutral-100 dark:border-dark-border pb-4">
                            These documents apply to armorbullet.host and related Armorbullet Host services. They are provided for transparency and operational clarity. For binding advice in your jurisdiction, consult a qualified professional.
                        </p>
                        <?php ab_legal_render_sections($legal_sections); ?>
                        <div class="mt-12 pt-6 border-t border-neutral-100 dark:border-dark-border text-sm text-neutral-500">
                            Questions?
                            <a href="<?= htmlspecialchars(ab_page('contact'), ENT_QUOTES, 'UTF-8') ?>" class="text-olive-700 dark:text-olive-300 font-semibold hover:underline">Contact us</a>
                            or email
                            <a href="mailto:legal@armorbullet.host" class="text-olive-700 dark:text-olive-300 font-semibold hover:underline">legal@armorbullet.host</a>
                        </div>
                    </article>
                </div>
            </div>

            <?php require __DIR__ . '/site_footer.php'; ?>
        </main>

<?php require __DIR__ . '/site_scripts.php'; ?>
</body>
</html>
