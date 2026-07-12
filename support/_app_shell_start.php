<?php
declare(strict_types=1);
/**
 * Mobile "support app" shell — bottom tab nav, no sidebar. Phone-first surface
 * for support agents (search, chat, hosting, DNS, payments). Content within
 * each tab still respects RBAC via ab_admin_can(), so a role's actual
 * capabilities aren't widened by using it.
 * @var string $ab_app_tab one of: home, chat, hosting, dns, payments
 * @var string $ab_app_title
 */
$flash = ab_take_flash();
$ab_app_tab = $ab_app_tab ?? 'home';
$ab_app_title = $ab_app_title ?? 'Support';

$AB_APP_TABS = [
    ['id' => 'home', 'label' => 'Home', 'href' => 'app-home', 'icon' => '⌂'],
    ['id' => 'chat', 'label' => 'Chat', 'href' => 'app-chat', 'icon' => '💬'],
    ['id' => 'hosting', 'label' => 'Hosting', 'href' => 'app-hosting', 'icon' => '▣'],
    ['id' => 'dns', 'label' => 'DNS', 'href' => 'app-dns', 'icon' => '🌐'],
    ['id' => 'payments', 'label' => 'Payments', 'href' => 'app-payments', 'icon' => '💳'],
];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0B0C0A">
<?php ab_theme_boot(); ?>
<title><?= ab_h($ab_app_title) ?> — Armorbullet Support App</title>
<link rel="icon" href="<?= ab_h(ab_base_path() . '/logo/favicon.png') ?>" type="image/png">
<link rel="manifest" href="manifest.php">
<link rel="apple-touch-icon" href="<?= ab_h(ab_base_path() . '/logo/favicon.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="AB Support">
<meta name="mobile-web-app-capable" content="yes">
<?php
require_once dirname(__DIR__) . '/includes/fonts.php';
ab_fonts_link();
ab_theme_assets(ab_base_path());
?>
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
        }
    }}
};
</script>
<style>
    html, body { font-family: 'Violet Sans', system-ui, sans-serif; }
    /* 100dvh alone doesn't react to mobile browser chrome show/hide reliably —
       JS pins the real value via visualViewport, see setAppHeight() below. */
    #app-shell { height: 100vh; height: 100dvh; }
    .app-scroll { scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .app-scroll::-webkit-scrollbar { display: none; }
    .tab-btn.is-active .tab-icon { transform: translateY(-1px); }
</style>
</head>
<body class="bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 antialiased overscroll-none">
<div id="app-shell" class="w-full flex flex-col lg:flex-row overflow-hidden max-w-lg lg:max-w-none mx-auto lg:mx-0">
    <?php require_once __DIR__ . '/_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 lg:min-h-screen lg:overflow-hidden">
        <!-- TOP BAR -->
        <header class="shrink-0 flex items-center gap-3 px-4 bg-white dark:bg-dark-surface border-b border-neutral-100 dark:border-dark-border"
            style="padding-top: max(0.75rem, env(safe-area-inset-top)); padding-bottom: 0.75rem;">
            <a href="logout" aria-label="Log out" class="lg:hidden w-8 h-8 shrink-0 rounded-full flex items-center justify-center text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5 transition-colors">
                <svg class="w-4.5 h-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 5v1a3 3 0 01-3 3H6a3 3 0 01-3-3V5a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </a>
            <h1 class="font-fancy font-extrabold text-base text-neutral-900 dark:text-white tracking-tight flex-1 truncate"><?= ab_h($ab_app_title) ?></h1>
            <span class="lg:hidden shrink-0 text-[9px] font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 bg-olive-100 dark:bg-olive-900/30 rounded-full px-2 py-1">Support app</span>
        </header>

        <!-- CONTENT -->
        <main class="app-scroll flex-1 overflow-y-auto">
            <?php ab_alert_flash($flash); ?>
