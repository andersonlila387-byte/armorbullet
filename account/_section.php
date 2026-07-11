<?php
/**
 * Generic section page for account panel.
 * Usage from thin wrappers: set $section config then require this file.
 *
 * @var string $ab_account_page
 * @var string $ab_account_title
 * @var list<array{label:string,href?:string}> $ab_account_crumb
 * @var string $section_heading
 * @var string $section_text
 * @var string $section_cta_href
 * @var string $section_cta_label
 * @var list<array{title:string,desc:string,href:string}> $section_cards
 */
declare(strict_types=1);

require __DIR__ . '/_init.php';
require __DIR__ . '/_layout_start.php';

$section_heading = $section_heading ?? $ab_account_title;
$section_text = $section_text ?? '';
$section_cta_href = $section_cta_href ?? 'pricing';
$section_cta_label = $section_cta_label ?? 'View plans';
$section_cards = $section_cards ?? [];
?>

                <div class="mb-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400 mb-1">Panel</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">
                        <?= ab_h($section_heading) ?>
                    </h2>
                    <?php if ($section_text !== ''): ?>
                    <p class="mt-2 text-sm text-neutral-400 max-w-2xl leading-relaxed"><?= ab_h($section_text) ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($section_cards): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 mb-6 sm:mb-8">
                    <?php foreach ($section_cards as $card): ?>
                    <a href="<?= ab_h($card['href']) ?>"
                        class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all group">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-300">
                            <?= ab_h($card['title']) ?>
                        </h3>
                        <p class="mt-1.5 text-[13px] text-neutral-400 leading-relaxed"><?= ab_h($card['desc']) ?></p>
                        <span class="mt-3 inline-block text-[12px] font-bold text-brand-500 dark:text-brand-400">Open →</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php
                ab_account_empty(
                    $section_empty_title ?? 'Nothing here yet',
                    $section_empty_text ?? 'This area will light up once you have an active service. Order a plan or complete setup to continue.',
                    $section_cta_href,
                    $section_cta_label
                );
                ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
