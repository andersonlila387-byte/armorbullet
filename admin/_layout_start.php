<?php
declare(strict_types=1);
/** @var string $ab_admin_page */
/** @var string $ab_admin_title */
$flash = $flash ?? ab_take_flash();
$nav = ab_admin_nav();
$adminName = (string) ($_SESSION['admin_name'] ?? 'Admin');
$adminInitial = strtoupper(mb_substr($adminName, 0, 1)) ?: 'A';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title><?= ab_h($ab_admin_title) ?> — Admin — Armorbullet</title>
    <link rel="icon" href="<?= ab_h(ab_base_path() . '/logo/favicon.png') ?>" type="image/png">
    <?php ab_alert_assets(); ab_theme_assets(); ab_fonts_link(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: {
                fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
                colors: {
                    brand: { 50:'#f5f6f2',100:'#e6e9de',200:'#ced3be',300:'#abb295',400:'#868f6d',500:'#0B0C0A',600:'#1d2016',700:'#2c3022',800:'#3f4430',900:'#1d2016',950:'#0f110c' },
                    olive: { 50:'#f5f6f2',100:'#e6e9de',200:'#ced3be',300:'#abb295',400:'#868f6d',500:'#68714f',600:'#51593c',700:'#3f4430',800:'#2c3022',900:'#1d2016',950:'#0f110c' },
                    dark: { DEFAULT:'#0B0C0A', surface:'#121410', card:'#161a12', border:'#1E221A', muted:'#8a9080' }
                },
                boxShadow: {
                    soft: '0 1px 3px rgba(15,23,42,0.04), 0 8px 24px rgba(15,23,42,0.05)',
                    card: '0 2px 10px rgba(15,23,42,0.05)'
                }
            }}
        }
    </script>
    <style>
        body { font-family: 'Violet Sans', system-ui, sans-serif; }
        .font-fancy { font-family: 'Violet Sans', system-ui, sans-serif; }
        .panel-scroll { scrollbar-width: thin; scrollbar-color: #abb295 transparent; }
        .dark .panel-scroll { scrollbar-color: #2A3140 transparent; }
        .nav-group-body { max-height: 0; overflow: hidden; transition: max-height 0.28s ease; }
        .nav-group.is-open .nav-group-body { max-height: 28rem; }
        .nav-group.is-open .nav-chevron { transform: rotate(180deg); }
        @media (max-width: 1023px) {
            /* Use #id.class to ensure higher specificity over Tailwind's .lg\:sticky */
            #panel-sidebar.panel-sidebar {
                position: fixed !important;
                inset: 0 auto 0 0;
                width: min(16rem, 88vw);
                z-index: 50;
                transform: translateX(-105%);
                transition: transform 0.25s ease;
            }
            .panel-sidebar.is-open { transform: translateX(0); }
            .panel-backdrop {
                position: fixed; inset: 0; z-index: 40;
                background: rgba(14,16,20,0.55);
                opacity: 0; pointer-events: none;
                transition: opacity 0.25s ease;
            }
            .panel-backdrop.is-open { opacity: 1; pointer-events: auto; }
        }
        .theme-smooth { transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease; }
    </style>
</head>
<body class="min-h-screen bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans antialiased theme-smooth">
    <div class="panel-backdrop" id="panel-backdrop" onclick="closePanelNav()"></div>

    <div class="min-h-screen flex">
        <!-- SIDEBAR -->
        <aside id="panel-sidebar" class="panel-sidebar w-[15.5rem] shrink-0 bg-white dark:bg-dark-surface flex flex-col h-screen lg:sticky lg:top-0 z-50 lg:z-30 border-r border-transparent dark:border-dark-border theme-smooth">
            <div class="h-[5.25rem] sm:h-[5.75rem] px-4 sm:px-5 flex items-center gap-2 shrink-0">
                <a href="<?= ab_h(ab_base_path() . '/') ?>" class="flex items-center min-w-0 flex-1 hover:opacity-90">
                    <img src="<?= ab_h(ab_base_path() . '/logo/logo-wide.png') ?>" alt="Armorbullet"
                        class="h-14 sm:h-16 w-auto max-w-full object-contain object-left">
                </a>
                <button type="button" class="lg:hidden shrink-0 w-8 h-8 rounded-[5px] text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5" onclick="closePanelNav()" aria-label="Close">✕</button>
            </div>
            <p class="px-5 pb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-olive-400">Admin</p>

            <nav class="flex-1 overflow-y-auto panel-scroll px-3 pb-4 pt-1">
                <?php foreach ($nav as $item):
                    $navId = (string) $item['id'];
                    if (isset(AB_ADMIN_NAV_PERMISSIONS[$navId]) && !ab_admin_can(AB_ADMIN_NAV_PERMISSIONS[$navId])) {
                        continue;
                    }
                    $hasChildren = !empty($item['children']);
                    $open = $hasChildren && ab_admin_nav_group_open($ab_admin_page, $item);
                    $navTopActive = !$hasChildren && ab_admin_nav_active($ab_admin_page, $navId);
                ?>
                <?php if ($hasChildren): ?>
                <div class="nav-group mb-1 <?= $open ? 'is-open' : '' ?>" data-nav-group>
                    <button type="button"
                        class="nav-group-toggle w-full flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-left text-[13px] font-semibold transition-all
                        <?= $open
                            ? 'text-neutral-900 dark:text-brand-100'
                            : 'text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-neutral-200' ?>"
                        onclick="this.closest('.nav-group').classList.toggle('is-open')">
                        <span class="w-5 text-center text-[15px] opacity-80"><?= ab_h((string) $item['icon']) ?></span>
                        <span class="flex-1"><?= ab_h((string) $item['label']) ?></span>
                        <svg class="nav-chevron w-3.5 h-3.5 opacity-40 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="nav-group-body ml-4 pl-3 border-l border-neutral-100 dark:border-dark-border">
                        <?php foreach ($item['children'] as $child):
                            $childId = (string) $child['id'];
                            if (isset(AB_ADMIN_NAV_PERMISSIONS[$childId]) && !ab_admin_can(AB_ADMIN_NAV_PERMISSIONS[$childId])) {
                                continue;
                            }
                            $navChildActive = ab_admin_nav_active($ab_admin_page, $childId);
                        ?>
                        <a href="<?= ab_h((string) $child['href']) ?>"
                            class="block px-3 py-2 my-0.5 rounded-[5px] text-[13px] font-medium transition-colors
                            <?= $navChildActive
                                ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 shadow-soft'
                                : 'text-neutral-500 dark:text-dark-muted hover:text-neutral-800 dark:hover:text-white hover:bg-neutral-50 dark:hover:bg-white/[0.04]' ?>">
                            <?= ab_h((string) $child['label']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?= ab_h((string) $item['href']) ?>"
                    class="flex items-center gap-3 px-3.5 py-2.5 mb-1 rounded-[5px] text-[13px] font-semibold transition-all
                    <?= $navTopActive
                        ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 shadow-soft'
                        : 'text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-neutral-200' ?>">
                    <span class="w-5 text-center text-[15px] opacity-90"><?= ab_h((string) $item['icon']) ?></span>
                    <span><?= ab_h((string) $item['label']) ?></span>
                </a>
                <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <div class="px-3 pb-3 space-y-1 shrink-0 border-t border-neutral-100 dark:border-dark-border pt-3">
                <div class="flex items-center gap-2.5 px-2 py-2">
                    <div class="w-8 h-8 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-xs font-bold font-fancy ring-2 ring-white dark:ring-dark-surface shadow-soft">
                        <?= ab_h($adminInitial) ?>
                    </div>
                    <div class="leading-tight min-w-0">
                        <p class="text-[13px] font-bold text-neutral-900 dark:text-white truncate max-w-[9rem]"><?= ab_h($adminName) ?></p>
                        <p class="text-[11px] text-neutral-400 dark:text-dark-muted"><?= ab_h(ab_role_label((string) ($_SESSION['admin_role'] ?? 'super_admin'))) ?></p>
                    </div>
                </div>
                <a href="logout"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-[13px] font-semibold text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors">
                    <span class="w-5 text-center">↩</span> Logout
                </a>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <header class="h-[4.25rem] sticky top-0 z-20 bg-[#F4F5F7]/90 dark:bg-dark/90 backdrop-blur-md flex items-center gap-3 px-4 sm:px-6 lg:px-8 theme-smooth">
                <button type="button" class="lg:hidden w-10 h-10 rounded-[5px] bg-white dark:bg-dark-card shadow-card flex items-center justify-center shrink-0" onclick="openPanelNav()" aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <div class="min-w-0 flex-1">
                    <h1 class="font-fancy font-extrabold text-lg sm:text-xl text-neutral-900 dark:text-white tracking-tight">
                        <?= ab_h($ab_admin_title) ?>
                    </h1>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <button type="button" onclick="toggleThemeMode()"
                        class="w-10 h-10 rounded-full bg-white dark:bg-dark-card shadow-card flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:text-brand-500 transition-colors"
                        aria-label="Toggle theme">
                        <svg id="sun-icon" class="hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                        <svg id="moon-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    </button>
                    <div class="flex items-center gap-2.5 pl-1 sm:pl-2">
                        <div class="w-9 h-9 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-xs font-bold font-fancy ring-2 ring-white dark:ring-dark-surface shadow-soft">
                            <?= ab_h($adminInitial) ?>
                        </div>
                        <div class="hidden sm:block leading-tight min-w-0">
                            <p class="text-[13px] font-bold text-neutral-900 dark:text-white truncate max-w-[9rem]"><?= ab_h($adminName) ?></p>
                            <p class="text-[11px] text-neutral-400 dark:text-dark-muted"><?= ab_h(ab_role_label((string) ($_SESSION['admin_role'] ?? 'super_admin'))) ?></p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-6 lg:px-8 pb-8 pt-3 sm:pt-4">
                <?php ab_alert_flash($flash); ?>
