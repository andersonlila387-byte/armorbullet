<?php
declare(strict_types=1);
/** @var array $customer */
/** @var string $ab_account_page */
/** @var string $ab_account_title */
/** @var list<array{label:string,href?:string}> $ab_account_crumb */
$flash = ab_take_flash();
$nav = ab_account_nav();
$firstName = explode(' ', (string) $customer['name'])[0] ?: 'there';
$initial = strtoupper(mb_substr($firstName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title><?= ab_h($ab_account_title) ?> — Armorbullet Panel</title>
    <link rel="icon" href="../logo/favicon.png" type="image/png">
    <?php
    require_once dirname(__DIR__) . '/includes/fonts.php';
    ab_fonts_link();
    ab_alert_assets('../');
    ab_theme_assets('../');
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: {
                fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
                colors: {
                    /*
                     * Match landing page:
                     * - Light mode “green” fills = dark onyx #0B0C0A (same as dark-mode page bg)
                     * - Dark mode fills = light sand #e6e9de (same as landing dark CTAs)
                     */
                    brand: {
                        50:  '#f5f6f2',
                        100: '#e6e9de',
                        200: '#ced3be',
                        300: '#abb295',
                        400: '#868f6d',
                        500: '#0B0C0A',
                        600: '#1d2016',
                        700: '#2c3022',
                        800: '#3f4430',
                        900: '#1d2016',
                        950: '#0f110c',
                    },
                    olive: {
                        50:  '#f5f6f2',
                        100: '#e6e9de',
                        200: '#ced3be',
                        300: '#abb295',
                        400: '#868f6d',
                        500: '#68714f',
                        600: '#51593c',
                        700: '#3f4430',
                        800: '#2c3022',
                        900: '#1d2016',
                        950: '#0f110c',
                    },
                    panel: {
                        bg: '#F4F5F7',
                        card: '#FFFFFF',
                        muted: '#9CA3AF',
                        line: '#EEF0F3',
                    },
                    dark: {
                        DEFAULT: '#0B0C0A',
                        surface: '#121410',
                        card: '#161a12',
                        border: '#1E221A',
                        muted: '#8a9080',
                    }
                },
                boxShadow: {
                    soft: '0 1px 3px rgba(15,23,42,0.04), 0 8px 24px rgba(15,23,42,0.05)',
                    card: '0 2px 10px rgba(15,23,42,0.05)',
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
            .panel-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                width: min(17.5rem, 88vw);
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
        .usage-range {
            position: relative;
            width: 10px;
            border-radius: 999px;
            background: #e6e9de;
            margin: 0 auto;
        }
        .dark .usage-range { background: #1E221A; }
        .usage-range span {
            position: absolute;
            left: 0; right: 0;
            border-radius: 999px;
            background: linear-gradient(180deg, #3f4430, #0B0C0A);
        }
        .dark .usage-range span {
            background: linear-gradient(180deg, #e6e9de, #abb295);
        }
        /* Theme transition on panel shells */
        .theme-smooth {
            transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease;
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F5F7] dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans antialiased theme-smooth">
    <div class="panel-backdrop" id="panel-backdrop" onclick="closePanelNav()"></div>

    <div class="lg:flex">
        <!-- SIDEBAR -->
        <aside id="panel-sidebar" class="panel-sidebar w-[15.5rem] shrink-0 bg-white dark:bg-dark-surface flex flex-col h-screen lg:sticky top-0 z-50 lg:z-30 border-r border-transparent dark:border-dark-border theme-smooth">
            <div class="h-[4.75rem] sm:h-[5.25rem] px-4 sm:px-5 flex items-center gap-2 shrink-0">
                <a href="../" class="flex items-center min-w-0 flex-1 hover:opacity-90">
                    <img src="../logo/logo.png" alt="Armorbullet"
                        class="h-11 sm:h-12 w-auto max-w-full object-contain object-left">
                </a>
                <button type="button" class="lg:hidden shrink-0 w-8 h-8 rounded-[5px] text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5" onclick="closePanelNav()" aria-label="Close">✕</button>
            </div>

            <nav class="flex-1 overflow-y-auto panel-scroll px-3 pb-4 pt-1">
                <?php foreach ($nav as $item):
                    $hasChildren = !empty($item['children']);
                    $open = ab_account_nav_open($ab_account_page, $item);
                    $topHref = $hasChildren ? ($item['children'][0]['href'] ?? '#') : ($item['href'] ?? '#');
                    $topActive = !$hasChildren && ab_account_nav_active($ab_account_page, (string) $item['id']);
                ?>
                <?php if ($hasChildren): ?>
                <div class="nav-group mb-1 <?= $open ? 'is-open' : '' ?>" data-nav-group>
                    <button type="button"
                        class="nav-group-toggle w-full flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-left text-[13px] font-semibold transition-all
                        <?= $open
                            ? 'text-neutral-900 dark:text-brand-100'
                            : 'text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-neutral-200' ?>"
                        onclick="this.closest('.nav-group').classList.toggle('is-open')">
                        <span class="w-5 text-center text-[15px] opacity-80"><?= ab_h($item['icon'] ?? '•') ?></span>
                        <span class="flex-1"><?= ab_h($item['label']) ?></span>
                        <svg class="nav-chevron w-3.5 h-3.5 opacity-40 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="nav-group-body ml-4 pl-3 border-l border-neutral-100 dark:border-dark-border">
                        <?php foreach ($item['children'] as $child):
                            $active = ab_account_nav_active($ab_account_page, (string) $child['id']);
                        ?>
                        <a href="<?= ab_h($child['href']) ?>"
                            class="block px-3 py-2 my-0.5 rounded-[5px] text-[13px] font-medium transition-colors
                            <?= $active
                                ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 shadow-soft'
                                : 'text-neutral-500 dark:text-dark-muted hover:text-neutral-800 dark:hover:text-white hover:bg-neutral-50 dark:hover:bg-white/[0.04]' ?>">
                            <?= ab_h($child['label']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?= ab_h($topHref) ?>"
                    <?= $item['id'] === 'chat' ? 'data-chat-widget-link' : '' ?>
                    class="flex items-center gap-3 px-3.5 py-2.5 mb-1 rounded-[5px] text-[13px] font-semibold transition-all
                    <?= $topActive
                        ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 shadow-soft'
                        : 'text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-neutral-200' ?>">
                    <span class="w-5 text-center text-[15px] opacity-90"><?= ab_h($item['icon'] ?? '•') ?></span>
                    <span><?= ab_h($item['label']) ?></span>
                </a>
                <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <div class="px-3 pb-5 space-y-1 shrink-0 border-t border-neutral-100 dark:border-dark-border pt-3">
                <a href="profile"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-[13px] font-semibold text-neutral-500 dark:text-dark-muted hover:bg-neutral-50 dark:hover:bg-white/[0.04] transition-colors">
                    <span class="w-5 text-center">👤</span> Account
                </a>
                <a href="../auth/logout"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-[5px] text-[13px] font-semibold text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors">
                    <span class="w-5 text-center">↩</span> Logout
                </a>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-[4.25rem] sticky top-0 z-20 bg-[#F4F5F7]/90 dark:bg-dark/90 backdrop-blur-md flex items-center gap-3 px-4 sm:px-6 lg:px-8 border-b border-neutral-100 dark:border-dark-border theme-smooth">
                <button type="button" class="lg:hidden w-10 h-10 rounded-[5px] bg-white dark:bg-dark-card shadow-card flex items-center justify-center shrink-0" onclick="openPanelNav()" aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <div class="min-w-0 flex-1">
                    <h1 class="font-fancy font-extrabold text-lg sm:text-xl text-neutral-900 dark:text-white tracking-tight">
                        <?= ab_h($ab_account_title) ?>
                    </h1>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <?php
                    $panelCartCount = function_exists('ab_cart_count') ? ab_cart_count() : 0;
                    ?>
                    <a href="cart" data-cart-open class="relative w-10 h-10 rounded-full bg-white dark:bg-dark-card shadow-card flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 transition-colors" aria-label="Cart">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l3-8H6.4M7 13l-1.2 6h12.4M7 13l-2.4-8M10 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/>
                        </svg>
                        <span id="panel-cart-badge" data-cart-badge
                            class="<?= $panelCartCount > 0 ? 'flex' : 'hidden' ?> absolute -top-0.5 -right-0.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 text-[9px] font-bold items-center justify-center">
                            <?= (int) $panelCartCount ?>
                        </span>
                    </a>
                    <button type="button" onclick="toggleThemeMode()"
                        class="w-10 h-10 rounded-full bg-white dark:bg-dark-card shadow-card flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:text-brand-500 transition-colors"
                        aria-label="Toggle theme">
                        <svg id="sun-icon" class="hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                        <svg id="moon-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    </button>
                    <?php
                    $panelNotifUnread = 0;
                    $panelNotifPreview = [];
                    if (!empty($customer['id']) && function_exists('ab_notif_unread_count')) {
                        $panelNotifUnread = ab_notif_unread_count((int) $customer['id']);
                        $panelNotifPreview = ab_notif_list((int) $customer['id'], 6);
                    }
                    ?>
                    <div class="relative" id="notif-dropdown-wrap">
                        <button type="button" id="notif-toggle"
                            class="relative w-10 h-10 rounded-full bg-white dark:bg-dark-card shadow-card flex items-center justify-center text-neutral-500 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 transition-colors"
                            aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/></svg>
                            <span id="notif-badge"
                                class="<?= $panelNotifUnread > 0 ? 'flex' : 'hidden' ?> absolute -top-0.5 -right-0.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[9px] font-bold items-center justify-center">
                                <?= $panelNotifUnread > 9 ? '9+' : (int) $panelNotifUnread ?>
                            </span>
                        </button>
                        <div id="notif-panel"
                            class="hidden absolute right-0 top-[calc(100%+0.5rem)] w-[min(100vw-2rem,20rem)] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border shadow-xl rounded-[5px] z-50 overflow-hidden">
                            <div class="px-3 py-2.5 border-b border-neutral-100 dark:border-dark-border flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Notifications</p>
                                <button type="button" id="notif-mark-all" class="text-[10px] font-bold text-olive-700 dark:text-olive-300 hover:underline <?= $panelNotifUnread < 1 ? 'opacity-40 pointer-events-none' : '' ?>">Mark all read</button>
                            </div>
                            <ul id="notif-list" class="max-h-72 overflow-y-auto divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php if ($panelNotifPreview === []): ?>
                                <li class="px-3 py-6 text-center text-xs text-neutral-400">No notifications yet</li>
                                <?php else: ?>
                                <?php foreach ($panelNotifPreview as $n):
                                    $unreadN = empty($n['is_read']);
                                    $nLink = !empty($n['link']) ? (string) $n['link'] : 'notifications';
                                ?>
                                <li>
                                    <a href="<?= ab_h($nLink) ?>"
                                        data-notif-id="<?= (int) $n['id'] ?>"
                                        class="notif-item block px-3 py-2.5 hover:bg-neutral-50 dark:hover:bg-white/[0.03] transition-colors <?= $unreadN ? 'bg-olive-50/50 dark:bg-olive-900/15' : '' ?>">
                                        <p class="text-[13px] font-semibold text-neutral-900 dark:text-white leading-snug line-clamp-2"><?= ab_h((string) $n['title']) ?></p>
                                        <p class="text-[10px] text-neutral-400 mt-0.5"><?= ab_h(function_exists('ab_notif_time_ago') ? ab_notif_time_ago((string) $n['created_at']) : '') ?></p>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                            <div class="px-3 py-2 border-t border-neutral-100 dark:border-dark-border">
                                <a href="notifications" class="block text-center text-[11px] font-bold text-olive-700 dark:text-olive-300 hover:underline py-1">View all notifications</a>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 pl-1 sm:pl-2">
                        <div class="w-9 h-9 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-xs font-bold font-fancy ring-2 ring-white dark:ring-dark-surface shadow-soft">
                            <?= ab_h($initial) ?>
                        </div>
                        <div class="hidden sm:block leading-tight min-w-0"> <!-- This was already correct, no change needed. -->
                            <p class="text-[13px] font-bold text-neutral-900 dark:text-white truncate max-w-[7.5rem]"><?= ab_h($firstName) ?></p>
                            <p class="text-[11px] text-neutral-400 dark:text-dark-muted truncate max-w-[7.5rem]">customer</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-6 lg:px-8 pb-8 pt-3 sm:pt-4">
                <?php if ($ab_account_crumb): ?>
                <!-- Breadcrumb under header (all account pages) -->
                <nav aria-label="Breadcrumb" class="mb-4 sm:mb-5">
                    <ol class="inline-flex flex-wrap items-center gap-1 sm:gap-1.5 rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200/80 dark:border-dark-border shadow-card px-2.5 sm:px-3 py-2">
                        <li class="flex items-center">
                            <a href="index"
                                class="inline-flex items-center gap-1.5 rounded-[4px] px-2 py-1 text-[11px] sm:text-xs font-semibold text-neutral-500 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 hover:bg-neutral-50 dark:hover:bg-white/[0.04] transition-colors">
                                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                                </svg>
                                Home
                            </a>
                        </li>
                        <?php
                        $crumbCount = count($ab_account_crumb);
                        foreach ($ab_account_crumb as $i => $c):
                            $isLast = ($i === $crumbCount - 1);
                        ?>
                        <li class="flex items-center gap-1 sm:gap-1.5 text-neutral-300 dark:text-neutral-600" aria-hidden="true">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </li>
                        <li class="flex items-center">
                            <?php if (!$isLast && !empty($c['href'])): ?>
                            <a href="<?= ab_h($c['href']) ?>"
                                class="rounded-[4px] px-2 py-1 text-[11px] sm:text-xs font-semibold text-neutral-500 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 hover:bg-neutral-50 dark:hover:bg-white/[0.04] transition-colors">
                                <?= ab_h($c['label']) ?>
                            </a>
                            <?php else: ?>
                            <span class="rounded-[4px] px-2 py-1 text-[11px] sm:text-xs font-bold text-olive-800 dark:text-olive-200 bg-olive-100/90 dark:bg-olive-900/35"
                                <?= $isLast ? 'aria-current="page"' : '' ?>>
                                <?= ab_h($c['label']) ?>
                            </span>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
                <?php endif; ?>

                <?php ab_alert_flash($flash); ?>
