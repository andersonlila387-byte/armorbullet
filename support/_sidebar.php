<?php
declare(strict_types=1);
/**
 * Shared desktop sidebar (lg+ only) — included by both _app_shell_start.php
 * (mobile app pages) and _layout_start.php (comm-chat.php's split-pane inbox)
 * so the desktop view looks like one consistent app, matching admin/'s
 * sidebar pattern. Mobile keeps its own bottom-tab-bar / top-bar chrome —
 * this partial renders nothing below the lg breakpoint.
 * @var string $ab_app_tab optional active tab id: home|chat|hosting|dns|payments
 */
const AB_SUPPORT_TABS = [
    ['id' => 'home', 'label' => 'Home', 'href' => 'app-home', 'icon' => '⌂'],
    ['id' => 'chat', 'label' => 'Live chat', 'href' => 'comm-chat', 'icon' => '💬'],
    ['id' => 'hosting', 'label' => 'Hosting', 'href' => 'app-hosting', 'icon' => '▣'],
    ['id' => 'dns', 'label' => 'DNS', 'href' => 'app-dns', 'icon' => '🌐'],
    ['id' => 'payments', 'label' => 'Payments', 'href' => 'app-payments', 'icon' => '💳'],
];
$ab_sidebar_active = $ab_app_tab ?? '';
$adminName = (string) ($_SESSION['admin_name'] ?? 'Agent');
$adminInitial = strtoupper(mb_substr($adminName, 0, 1)) ?: 'A';
?>
<aside class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen bg-white dark:bg-dark-surface border-r border-neutral-100 dark:border-dark-border">
    <div class="h-16 shrink-0 flex items-center gap-2.5 px-5 border-b border-neutral-100 dark:border-dark-border">
        <div class="w-8 h-8 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center font-fancy font-bold text-xs shrink-0">AB</div>
        <p class="font-fancy font-extrabold text-sm text-neutral-900 dark:text-white tracking-tight truncate">Armorbullet Support</p>
    </div>
    <nav class="flex-1 overflow-y-auto panel-scroll px-3 pt-3">
        <?php foreach (AB_SUPPORT_TABS as $tab):
            $active = $tab['id'] === $ab_sidebar_active;
        ?>
        <a href="<?= ab_h($tab['href']) ?>"
            class="flex items-center gap-3 px-3.5 py-2.5 mb-1 rounded-[5px] text-[13px] font-semibold transition-all
            <?= $active
                ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 shadow-sm'
                : 'text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-neutral-200' ?>">
            <span class="w-5 text-center text-[15px] opacity-90"><?= ab_h($tab['icon']) ?></span>
            <span><?= ab_h($tab['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="px-3 pb-3 space-y-1 shrink-0 border-t border-neutral-100 dark:border-dark-border pt-3">
        <div class="flex items-center gap-2.5 px-2 py-2">
            <div class="w-8 h-8 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-xs font-bold font-fancy shadow-sm shrink-0">
                <?= ab_h($adminInitial) ?>
            </div>
            <div class="leading-tight min-w-0">
                <p class="text-[13px] font-bold text-neutral-900 dark:text-white truncate max-w-[9rem]"><?= ab_h($adminName) ?></p>
                <p class="text-[11px] text-neutral-400 dark:text-dark-muted"><?= ab_h(ab_role_label((string) ($_SESSION['admin_role'] ?? 'support'))) ?></p>
            </div>
        </div>
        <a href="logout" class="flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-[13px] font-semibold text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors">
            <span class="w-5 text-center">↩</span> Logout
        </a>
    </div>
</aside>
