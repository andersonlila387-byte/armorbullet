<?php
declare(strict_types=1);
/**
 * Desktop shell for support/ pages that need a wide layout (currently just
 * comm-chat.php's split-pane inbox). Uses the same sidebar as the mobile app
 * shell (support/_sidebar.php) so the desktop view is one consistent app —
 * not the full admin sidebar (customers/services/invoices/plans/etc.), since
 * support agents only need this app's own pages.
 * @var string $ab_support_title
 */
$flash = ab_take_flash();
$ab_app_tab = 'chat'; // highlights "Live chat" in the shared sidebar
$adminName = (string) ($_SESSION['admin_name'] ?? 'Agent');
$adminInitial = strtoupper(mb_substr($adminName, 0, 1)) ?: 'A';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title><?= ab_h($ab_support_title ?? 'Support') ?> — Armorbullet Support</title>
    <link rel="icon" href="<?= ab_h(ab_base_path() . '/logo/favicon.png') ?>" type="image/png">
    <?php ab_alert_assets(); ab_theme_assets(ab_base_path()); ab_fonts_link(); ?>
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
                boxShadow: { card: '0 2px 10px rgba(15,23,42,0.05)' }
            }}
        }
    </script>
    <style>
        body { font-family: 'Violet Sans', system-ui, sans-serif; }
        .font-fancy { font-family: 'Violet Sans', system-ui, sans-serif; }
        .panel-scroll { scrollbar-width: thin; scrollbar-color: #abb295 transparent; }
        .dark .panel-scroll { scrollbar-color: #2A3140 transparent; }
        #convo-input { scrollbar-width: none; -ms-overflow-style: none; }
        #convo-input::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 antialiased">
<div class="min-h-screen flex flex-col lg:flex-row">
    <?php require_once __DIR__ . '/_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="shrink-0 h-16 flex items-center gap-4 px-4 sm:px-6 lg:px-8 bg-white dark:bg-dark-surface border-b border-neutral-100 dark:border-dark-border">
            <p class="lg:hidden font-fancy font-extrabold text-base text-neutral-900 dark:text-white tracking-tight">Armorbullet Support</p>
            <h1 class="hidden lg:block font-fancy font-extrabold text-lg text-neutral-900 dark:text-white tracking-tight"><?= ab_h($ab_support_title ?? 'Support') ?></h1>
            <span class="flex-1"></span>
            <button type="button" onclick="toggleThemeMode()"
                class="w-9 h-9 rounded-full bg-[#F4F5F7] dark:bg-dark flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:text-brand-500 transition-colors"
                aria-label="Toggle theme">
                <svg id="sun-icon" class="hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                <svg id="moon-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            </button>
            <div class="lg:hidden flex items-center gap-2.5 pl-1">
                <div class="w-9 h-9 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-xs font-bold font-fancy shadow-sm">
                    <?= ab_h($adminInitial) ?>
                </div>
                <div class="hidden sm:block leading-tight">
                    <p class="text-[13px] font-bold text-neutral-900 dark:text-white truncate max-w-[9rem]"><?= ab_h($adminName) ?></p>
                    <p class="text-[11px] text-neutral-400 dark:text-dark-muted"><?= ab_h(ab_role_label((string) ($_SESSION['admin_role'] ?? 'support'))) ?></p>
                </div>
            </div>
            <a href="logout" class="lg:hidden text-[13px] font-semibold text-red-500 hover:underline">Logout</a>
        </header>

        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-5">
            <?php ab_alert_flash($flash); ?>
