<?php
/** Shared sidebar + sticky header + mobile menu */
declare(strict_types=1);
require_once __DIR__ . '/site_helpers.php';
$homeUrl = ab_page('');
?>
    <div class="fixed top-3 right-3 sm:top-4 sm:right-4 z-[60] pointer-events-none max-w-[calc(100vw-1.5rem)]" id="toast-container"></div>

    <div class="shell-grid w-full flex-1 grid grid-cols-1 grid-rows-[auto_auto] lg:grid-cols-[100px_1fr] lg:grid-rows-[auto_auto]">

        <!-- SIDEBAR -->
        <aside class="shell-sidebar hidden md:flex lg:row-span-2 lg:col-start-1 lg:row-start-1
                       md:col-span-1 md:row-start-1 md:row-span-1
                       flex-row lg:flex-col justify-between items-center
                       px-4 lg:px-0 py-3 lg:py-8 z-30
                       bg-neutral-50 dark:bg-dark-surface
                       border-b lg:border-b-0 lg:border-r border-neutral-200/60 dark:border-dark-border
                       theme-transition">
            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-olive-900 dark:bg-olive-100 flex items-center justify-center text-white dark:text-dark font-fancy font-black text-lg lg:text-xl hover:scale-105 transition-transform shrink-0"
                aria-label="Home">⬡</a>

            <div class="hidden lg:flex flex-col items-center gap-3 my-auto px-1">
                <div class="sidebar-clock flex flex-col items-center gap-4">
                    <span id="live-time" class="font-fancy font-bold text-xl xl:text-2xl text-neutral-900 dark:text-neutral-100 tracking-tight theme-transition">—</span>
                    <span id="live-date" class="text-[10px] xl:text-xs font-bold uppercase tracking-widest text-olive-600 dark:text-olive-400 theme-transition">—</span>
                </div>
            </div>
            <div class="flex lg:hidden items-center gap-3 text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                <span id="live-time-m" class="font-fancy font-bold text-sm text-neutral-900 dark:text-neutral-100">—</span>
                <span class="w-1 h-1 rounded-full bg-olive-500"></span>
                <span id="live-date-m" class="uppercase tracking-wider text-[10px] text-olive-600 dark:text-olive-400">—</span>
            </div>

            <button id="theme-toggle-btn" type="button" onclick="toggleThemeMode()"
                class="w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-neutral-700 dark:text-neutral-300 hover:text-olive-600 dark:hover:text-olive-300 transition-all shadow-sm shrink-0"
                aria-label="Toggle Theme Mode">
                <svg id="sun-icon" class="hidden w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path>
                </svg>
                <svg id="moon-icon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                </svg>
            </button>
        </aside>

        <!-- TOP NAV -->
        <nav class="shell-header col-span-1 row-start-1 lg:col-start-2 lg:row-start-1
                    flex justify-between items-center gap-2 sm:gap-3
                    pl-4 sm:pl-5 md:pl-6 pr-0 min-h-[56px] sm:min-h-[64px] lg:min-h-[72px] xl:min-h-[80px]
                    bg-neutral-50 dark:bg-dark-surface border-b border-neutral-200/60 dark:border-dark-border theme-transition">

            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="md:hidden w-9 h-9 rounded-full bg-olive-900 dark:bg-olive-100 flex items-center justify-center text-white dark:text-dark font-fancy font-black text-base shrink-0"
                    aria-label="Home">⬡</a>
                <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center min-w-0 shrink-0 hover:opacity-90 transition-opacity" aria-label="Armorbullet home">
                    <img src="<?= htmlspecialchars(ab_base_path() . '/logo/logo.png', ENT_QUOTES, 'UTF-8') ?>" alt="Armorbullet"
                        class="block h-10 sm:h-12 md:h-14 lg:h-16 xl:h-[4.5rem] w-auto max-w-[min(70vw,420px)] object-contain object-left"
                        width="1536" height="1024" decoding="async">
                </a>
            </div>

            <ul class="hidden lg:flex items-center gap-6 xl:gap-10 font-semibold text-[11px] xl:text-xs tracking-wider uppercase text-neutral-500 dark:text-neutral-400 shrink-0">
                <li><a href="<?= htmlspecialchars(ab_section('deploy-path'), ENT_QUOTES, 'UTF-8') ?>" class="transition-colors <?= ab_nav_active('deploy') ?>">Deploy</a></li>
                <li><a href="<?= htmlspecialchars(ab_section('clusters'), ENT_QUOTES, 'UTF-8') ?>" class="transition-colors <?= ab_nav_active('clusters') ?>">Clusters</a></li>
                <li><a href="<?= htmlspecialchars(ab_section('trust'), ENT_QUOTES, 'UTF-8') ?>" class="transition-colors <?= ab_nav_active('security') ?>">Security</a></li>
                <li><a href="<?= htmlspecialchars(ab_page('pricing'), ENT_QUOTES, 'UTF-8') ?>" class="transition-colors <?= ab_nav_active('pricing') ?>">Pricing</a></li>
            </ul>

            <button type="button" id="mobile-menu-btn" onclick="toggleMobileMenu()"
                class="lg:hidden w-10 h-10 rounded-full border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-neutral-700 dark:text-neutral-200 shrink-0"
                aria-label="Open menu" aria-expanded="false">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="h-full flex items-center pl-3 sm:pl-6 md:pl-8 lg:pl-10 rounded-bl-[20px] lg:rounded-bl-[28px] border-l border-neutral-200/60 dark:border-dark-border theme-transition shrink-0">
                <a href="<?= htmlspecialchars(ab_page('auth/signup'), ENT_QUOTES, 'UTF-8') ?>"
                    class="h-full min-h-[56px] sm:min-h-[64px] lg:min-h-0 bg-olive-900 hover:bg-olive-800 dark:bg-olive-100 dark:hover:bg-white text-white dark:text-dark px-3 sm:px-5 md:px-8 lg:px-10 font-fancy font-bold text-[11px] sm:text-xs md:text-sm tracking-wide transition-all flex items-center gap-2 sm:gap-3 hover:gap-3 sm:hover:gap-4">
                    <span class="hidden xs:inline sm:inline">Get started</span>
                    <span class="sm:hidden">Start</span>
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-white/20 dark:bg-dark/10 flex items-center justify-center text-[10px] sm:text-xs">↗</span>
                </a>
            </div>
        </nav>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="hidden lg:hidden col-span-1 row-start-2 absolute top-[56px] sm:top-[64px] left-0 right-0 z-40 md:left-0
                    bg-neutral-50 dark:bg-dark-surface border-b border-neutral-200 dark:border-dark-border shadow-xl">
            <ul class="flex flex-col px-4 py-3 font-semibold text-xs tracking-wider uppercase text-neutral-600 dark:text-neutral-300">
                <li><a href="<?= htmlspecialchars(ab_section('deploy-path'), ENT_QUOTES, 'UTF-8') ?>" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Deploy</a></li>
                <li><a href="<?= htmlspecialchars(ab_section('clusters'), ENT_QUOTES, 'UTF-8') ?>" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Clusters</a></li>
                <li><a href="<?= htmlspecialchars(ab_section('trust'), ENT_QUOTES, 'UTF-8') ?>" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Security</a></li>
                <li><a href="<?= htmlspecialchars(ab_page('pricing'), ENT_QUOTES, 'UTF-8') ?>" onclick="toggleMobileMenu()" class="block py-3">Pricing</a></li>
            </ul>
            <div class="px-4 pb-4 flex items-center justify-between gap-3 md:hidden">
                <div class="text-[10px] uppercase tracking-widest text-olive-600 dark:text-olive-400 font-bold">
                    <span id="live-time-phone">—</span>
                    <span class="mx-1 opacity-40">·</span>
                    <span id="live-date-phone">—</span>
                </div>
                <button type="button" onclick="toggleThemeMode()" class="w-9 h-9 rounded-full bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 flex items-center justify-center" aria-label="Toggle theme">
                    <svg class="sun-icon-m hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                    <svg class="moon-icon-m w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>
            </div>
        </div>

        <div class="col-span-1 row-start-2 lg:col-start-2 lg:row-start-2 flex flex-col min-w-0">
