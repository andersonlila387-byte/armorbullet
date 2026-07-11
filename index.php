<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/ab_alert.php';
require_once __DIR__ . '/includes/ab_theme.php';
require_once __DIR__ . '/includes/fonts.php';
$plans = ab_fetch_active_plans();
$planCount = count($plans);
$gateways = ab_fetch_gateways();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?php ab_theme_boot(); ?>
    <title>Armorbullet Host — High-Performance Secure Hosting</title>
    <meta name="description" content="Armorbullet Host delivers bulletproof cloud hosting and infrastructure. Fast SSD, free SSL, multi-gateway payments, and aaPanel-ready stacks on armorbullet.host.">
    <meta name="keywords" content="Armorbullet, web hosting, cloud hosting, VPS, aaPanel, secure hosting, armorbullet.host">
    <meta name="author" content="Armorbullet Host">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="theme-color" content="#0B0C0A" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#f5f6f2" media="(prefers-color-scheme: light)">
    <link rel="canonical" href="https://armorbullet.host/">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Armorbullet Host">
    <meta property="og:title" content="Armorbullet Host — High-Performance Secure Hosting">
    <meta property="og:description" content="Deploy with armor — secure, high-performance hosting on armorbullet.host.">
    <meta property="og:url" content="https://armorbullet.host/">
    <meta property="og:image" content="https://armorbullet.host/logo/logo.png">
    <meta property="og:locale" content="en_US">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Armorbullet Host — High-Performance Secure Hosting">
    <meta name="twitter:description" content="Deploy with armor — secure, high-performance hosting on armorbullet.host.">
    <meta name="twitter:image" content="https://armorbullet.host/logo/logo.png">

    <!-- Site icons -->
    <link rel="icon" href="logo/favicon.png" type="image/png" sizes="any">
    <link rel="apple-touch-icon" href="logo/logo.png">
    <link rel="shortcut icon" href="logo/favicon.png">

    <!-- Structured data: Organization + WebSite + Breadcrumb -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "Organization",
          "@id": "https://armorbullet.host/#organization",
          "name": "Armorbullet Host",
          "url": "https://armorbullet.host/",
          "logo": {
            "@type": "ImageObject",
            "url": "https://armorbullet.host/logo/logo.png"
          },
          "sameAs": []
        },
        {
          "@type": "WebSite",
          "@id": "https://armorbullet.host/#website",
          "url": "https://armorbullet.host/",
          "name": "Armorbullet Host",
          "description": "High-performance secure hosting and infrastructure.",
          "publisher": { "@id": "https://armorbullet.host/#organization" },
          "inLanguage": "en"
        },
        {
          "@type": "WebPage",
          "@id": "https://armorbullet.host/#webpage",
          "url": "https://armorbullet.host/",
          "name": "Armorbullet Host — Home",
          "isPartOf": { "@id": "https://armorbullet.host/#website" },
          "about": { "@id": "https://armorbullet.host/#organization" },
          "description": "Home page for Armorbullet Host — deploy secure cloud infrastructure.",
          "breadcrumb": { "@id": "https://armorbullet.host/#breadcrumb" }
        },
        {
          "@type": "BreadcrumbList",
          "@id": "https://armorbullet.host/#breadcrumb",
          "itemListElement": [
            {
              "@type": "ListItem",
              "position": 1,
              "name": "Home",
              "item": "https://armorbullet.host/"
            }
          ]
        }
      ]
    }
    </script>

    <?php ab_fonts_link(); ?>
    <?php ab_alert_assets(''); ?>
    <?php ab_theme_assets(''); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        fancy: ['Violet Sans', 'system-ui', 'sans-serif'],
                        sans: ['Violet Sans', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        olive: {
                            50: '#f5f6f2',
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
                        dark: {
                            DEFAULT: '#0B0C0A',
                            surface: '#121410',
                            border: '#1E221A'
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        .theme-transition {
            transition: background-color 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                        border-color 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                        color 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                        fill 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                        stroke 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-panel-light {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .dark .glass-panel-dark {
            background: rgba(18, 20, 16, 0.82);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #51593c; border-radius: 3px; }

        /* Page scrolls; header sticks; hero ~half viewport so domain sits as part of first screen */
        body.shell-lock {
            overflow-x: hidden;
            overflow-y: auto;
            min-height: 100dvh;
        }
        .shell-grid {
            min-height: 100dvh;
        }
        /* Hero half-height (accounts for sticky header) */
        .shell-main {
            min-height: clamp(280px, 48dvh, 520px);
            max-height: none;
        }
        @media (min-width: 640px) {
            .shell-main { min-height: clamp(300px, 50dvh, 540px); }
        }
        @media (min-width: 1024px) {
            .shell-main { min-height: clamp(320px, 52dvh, 560px); }
            .shell-sidebar {
                position: sticky;
                top: 0;
                height: 100dvh;
                align-self: start;
            }
        }
        @media (min-width: 1280px) {
            .shell-main { min-height: clamp(340px, 50dvh, 580px); }
        }
        /* Hero + domain share one continuous bg image */
        .hero-domain-unit {
            background-image: url('bg-image.jpg');
            background-size: cover;
            background-position: center top;
            background-repeat: no-repeat;
        }
        .hero-domain-bridge {
            position: relative;
            z-index: 25;
            background: transparent;
        }
        .shell-header {
            position: sticky;
            top: 0;
            z-index: 50;
        }

        /* Vertical time only on tall sidebars */
        .sidebar-clock {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            letter-spacing: 0.04em;
        }

        .bento-tile {
            border-radius: 0;
            transition: background-color 0.25s ease, border-color 0.25s ease, filter 0.35s ease;
        }
        .bento-tile img {
            border-radius: 0;
        }
        @media (hover: hover) {
            .bento-tile--img:hover img {
                filter: brightness(1.08) contrast(1.05);
            }
            .bento-tile--solid:hover {
                filter: brightness(1.03);
            }
        }

        /* Deploy-path marquee */
        .deploy-marquee {
            animation: deploy-marquee 32s linear infinite;
            width: max-content;
        }
        @keyframes deploy-marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        @media (prefers-reduced-motion: reduce) {
            .deploy-marquee { animation: none; }
        }

        /* FAQ accordion */
        details.faq-row > summary {
            list-style: none;
            cursor: pointer;
        }
        details.faq-row > summary::-webkit-details-marker { display: none; }
        details.faq-row[open] .faq-chevron { transform: rotate(45deg); }
        .faq-chevron { transition: transform 0.2s ease; }
    </style>
</head>
<body class="shell-lock bg-white dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans w-full flex flex-col theme-transition">

    <div class="fixed top-3 right-3 sm:top-4 sm:right-4 z-[60] pointer-events-none max-w-[calc(100vw-1.5rem)]" id="toast-container"></div>

    <!--
      Layout:
      - Mobile: top bar only, no left rail (space for hero)
      - Tablet: slim left rail + top bar
      - Desktop: original full-screen shell
    -->
    <div class="shell-grid w-full flex-1 grid grid-cols-1 grid-rows-[auto_auto] lg:grid-cols-[100px_1fr] lg:grid-rows-[auto_auto]">

        <!-- SIDEBAR: hidden on phone, visible tablet+ as left rail -->
        <aside class="shell-sidebar hidden md:flex lg:row-span-2 lg:col-start-1 lg:row-start-1
                       md:col-span-1 md:row-start-1 md:row-span-1
                       flex-row lg:flex-col justify-between items-center
                       px-4 lg:px-0 py-3 lg:py-8 z-30
                       bg-neutral-50 dark:bg-dark-surface
                       border-b lg:border-b-0 lg:border-r border-neutral-200/60 dark:border-dark-border
                       theme-transition">
            
            <button type="button" onclick="showToast('Navigating back to main overview.', 'info')"
                class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-olive-900 dark:bg-olive-100 flex items-center justify-center text-white dark:text-dark font-fancy font-black text-lg lg:text-xl hover:scale-105 transition-transform shrink-0"
                aria-label="Brand Portal Home">
                ⬡
            </button>

            <!-- Clock: horizontal on tablet top strip, vertical on desktop sidebar -->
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

        <!-- TOP NAV (sticky) -->
        <nav class="shell-header col-span-1 row-start-1 lg:col-start-2 lg:row-start-1
                    flex justify-between items-center gap-2 sm:gap-3
                    pl-4 sm:pl-5 md:pl-6 pr-0 min-h-[56px] sm:min-h-[64px] lg:min-h-[72px] xl:min-h-[80px]
                    bg-neutral-50 dark:bg-dark-surface border-b border-neutral-200/60 dark:border-dark-border theme-transition">
            
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                <!-- Mobile brand mark (sidebar hidden) — arrow/hex restored -->
                <button type="button" onclick="showToast('Navigating back to main overview.', 'info')"
                    class="md:hidden w-9 h-9 rounded-full bg-olive-900 dark:bg-olive-100 flex items-center justify-center text-white dark:text-dark font-fancy font-black text-base shrink-0"
                    aria-label="Home">⬡</button>

                <!-- Wordmark logo — height drives size (was capped ~28–36px) -->
                <a href="/" class="flex items-center min-w-0 shrink-0 hover:opacity-90 transition-opacity" aria-label="Armorbullet home">
                    <img src="logo/logo.png" alt="Armorbullet"
                        class="block h-10 sm:h-12 md:h-14 lg:h-16 xl:h-[4.5rem] w-auto max-w-[min(70vw,420px)] object-contain object-left"
                        width="1536" height="1024" decoding="async">
                </a>
            </div>
            
            <!-- Desktop/tablet links → page sections / full pricing -->
            <ul class="hidden lg:flex items-center gap-6 xl:gap-10 font-semibold text-[11px] xl:text-xs tracking-wider uppercase text-neutral-500 dark:text-neutral-400 shrink-0">
                <li><a href="#domain-search" class="hover:text-olive-600 dark:hover:text-olive-300 transition-colors">Domains</a></li>
                <li><a href="#deploy-path" class="hover:text-olive-600 dark:hover:text-olive-300 transition-colors">Deploy</a></li>
                <li><a href="#clusters" class="hover:text-olive-600 dark:hover:text-olive-300 transition-colors">Clusters</a></li>
                <li><a href="#trust" class="hover:text-olive-600 dark:hover:text-olive-300 transition-colors">Security</a></li>
                <li><a href="pricing" class="hover:text-olive-600 dark:hover:text-olive-300 transition-colors">Pricing</a></li>
            </ul>

            <!-- Mobile menu button -->
            <button type="button" id="mobile-menu-btn" onclick="toggleMobileMenu()"
                class="lg:hidden w-10 h-10 rounded-full border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-neutral-700 dark:text-neutral-200 shrink-0"
                aria-label="Open menu" aria-expanded="false">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            
            <!-- Cart + CTA -->
            <div class="h-full flex items-center gap-0 pl-2 sm:pl-4 lg:pl-6 border-l border-neutral-200/60 dark:border-dark-border theme-transition shrink-0">
                <a href="cart" data-cart-open class="relative h-full min-h-[56px] sm:min-h-[64px] lg:min-h-0 px-3 sm:px-4 flex items-center justify-center text-neutral-600 dark:text-neutral-300 hover:text-olive-700 dark:hover:text-olive-300 transition-colors" aria-label="Cart">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l3-8H6.4M7 13l-1.2 6h12.4M7 13l-2.4-8M10 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/></svg>
                    <span id="nav-cart-badge" data-cart-badge class="hidden absolute top-2 right-1 sm:top-3 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 text-[9px] font-bold items-center justify-center">0</span>
                </a>
                <a href="auth/signup"
                    class="h-full min-h-[56px] sm:min-h-[64px] lg:min-h-0 bg-olive-900 hover:bg-olive-800 dark:bg-olive-100 dark:hover:bg-white text-white dark:text-dark px-3 sm:px-5 md:px-8 lg:px-10 font-fancy font-bold text-[11px] sm:text-xs md:text-sm tracking-wide transition-all flex items-center gap-2 sm:gap-3 hover:gap-3 sm:hover:gap-4">
                    <span class="hidden xs:inline sm:inline">Get started</span>
                    <span class="sm:hidden">Start</span>
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-white/20 dark:bg-dark/10 flex items-center justify-center text-[10px] sm:text-xs">↗</span>
                </a>
            </div>
        </nav>

        <!-- Mobile dropdown nav -->
        <div id="mobile-menu" class="hidden lg:hidden col-span-1 row-start-2 absolute top-[56px] sm:top-[64px] left-0 right-0 z-40 md:left-0
                    bg-neutral-50 dark:bg-dark-surface border-b border-neutral-200 dark:border-dark-border shadow-xl">
            <ul class="flex flex-col px-4 py-3 font-semibold text-xs tracking-wider uppercase text-neutral-600 dark:text-neutral-300">
                <li><a href="#domain-search" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Domains</a></li>
                <li><a href="#deploy-path" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Deploy</a></li>
                <li><a href="#clusters" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Clusters</a></li>
                <li><a href="#trust" onclick="toggleMobileMenu()" class="block py-3 border-b border-neutral-200/60 dark:border-dark-border">Security</a></li>
                <li><a href="pricing" onclick="toggleMobileMenu()" class="block py-3">Pricing</a></li>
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

        <!-- CONTENT COLUMN: hero + next sections -->
        <div class="col-span-1 row-start-2 lg:col-start-2 lg:row-start-2 flex flex-col min-w-0">

        <!-- HERO + DOMAIN: one unit — bg image covers through domain bottom -->
        <div class="hero-domain-unit relative">
        <!-- HERO / MAIN — ~half viewport (no own bg; inherits unit image) -->
        <main class="shell-main relative flex flex-col transition-all duration-700 pb-4 sm:pb-5 lg:pb-6">
            
            <div class="relative z-10 flex flex-col flex-1 w-full min-h-0 justify-between">

                <!-- Breadcrumb -->
                <nav aria-label="Breadcrumb" class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 pt-3 sm:pt-4">
                    <ol class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-white/55">
                        <li>
                            <a href="/" class="text-olive-200/90 hover:text-white transition-colors">Home</a>
                        </li>
                        <li aria-hidden="true" class="text-white/30">/</li>
                        <li>
                            <span class="text-white/80" aria-current="page">Hosting</span>
                        </li>
                    </ol>
                </nav>

                <!-- Compact brand row for half-height hero -->
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 sm:gap-6 pt-2 sm:pt-3 px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 flex-1 min-h-0">
                    <div class="flex flex-col gap-2.5 sm:gap-3 self-start">
                        <span class="inline-flex self-start font-fancy font-bold text-[9px] sm:text-[10px] tracking-widest uppercase bg-neutral-950/50 backdrop-blur-md text-olive-200 px-3 py-1.5 rounded-full border border-white/10">
                            Host &amp; Infrastructure
                        </span>
                        <!-- Compact quote on larger screens only -->
                        <div class="hidden md:block glass-panel-light glass-panel-dark p-3.5 sm:p-4 rounded-[18px] rounded-bl-sm max-w-[280px] shadow-xl">
                            <p class="text-[11px] sm:text-xs text-neutral-800 dark:text-neutral-200 font-medium leading-relaxed theme-transition">
                                "Optimized high-speed response — deploy cloud endpoints with armor."
                            </p>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-olive-500 animate-pulse shrink-0"></span>
                                <span class="text-[8px] uppercase font-bold text-olive-600 dark:text-olive-400 tracking-widest">Live globally</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-right self-end max-w-[min(100%,22rem)] sm:max-w-[min(100%,28rem)] lg:max-w-[min(50%,34rem)] pointer-events-none select-none shrink-0">
                        <h1 class="font-fancy font-light text-[9.5vw] min-[400px]:text-4xl sm:text-5xl md:text-5xl lg:text-[3.6rem] xl:text-[4.25rem] leading-[0.88] text-white tracking-tighter drop-shadow-xl">
                            Deploy with
                            <span class="block font-extrabold text-[11vw] min-[400px]:text-5xl sm:text-6xl md:text-6xl lg:text-[4.6rem] xl:text-[5.25rem] uppercase tracking-tighter text-transparent bg-clip-text bg-gradient-to-r from-olive-100 via-white to-olive-200 mt-0.5">
                                armor
                            </span>
                        </h1>
                    </div>
                </div>

                <!-- Slim bottom strip (fits half-height) -->
                <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 pb-2 sm:pb-3 pt-3
                            flex flex-row justify-between items-end gap-3">
                    <div role="button" tabindex="0"
                        onclick="showToast('Accessing verified system uptime records & customer index...', 'info')"
                        onkeydown="if(event.key==='Enter')this.click()"
                        class="bg-white/95 dark:bg-dark-surface p-2 sm:p-2.5 rounded-2xl shadow-xl flex items-center gap-2 sm:gap-3 border border-white/40 dark:border-dark-border cursor-pointer hover:scale-[1.02] active:scale-[0.99] transition-all duration-300 theme-transition">
                        <div class="flex items-center -space-x-2 shrink-0">
                            <img class="w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white dark:border-dark-surface object-cover" src="images/avatar-1.jpg" alt="">
                            <img class="w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white dark:border-dark-surface object-cover" src="images/avatar-2.jpg" alt="">
                            <img class="hidden min-[400px]:block w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white dark:border-dark-surface object-cover" src="images/avatar-3.jpg" alt="">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white dark:border-dark-surface bg-olive-200 dark:bg-olive-800 flex items-center justify-center text-[8px] sm:text-[9px] font-bold text-olive-800 dark:text-olive-200">
                                +23
                            </div>
                        </div>
                        <div class="pr-1 min-w-0 hidden sm:block">
                            <p class="text-[10px] sm:text-[11px] font-extrabold text-olive-800 dark:text-olive-300 font-fancy leading-tight tracking-wide theme-transition">5 Enterprise Nodes</p>
                            <p class="text-[8px] uppercase tracking-wider text-neutral-400 dark:text-neutral-500 font-semibold">Live globally</p>
                        </div>
                    </div>

                    <button type="button" onclick="scrollToWorkspaceDetails()"
                        class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white/10 dark:bg-black/20 hover:bg-white dark:hover:bg-olive-100 text-white hover:text-dark dark:hover:text-dark backdrop-blur-md border border-white/20 hover:scale-105 active:scale-95 transition-all duration-300 shadow-xl flex items-center justify-center shrink-0 group"
                        aria-label="Inspect Infrastructure Blueprints">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 transform group-hover:translate-y-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </main>

        <!-- DOMAIN SEARCH — sits on same bg image as hero -->
        <section id="domain-search" class="hero-domain-bridge theme-transition scroll-mt-24 pt-2 sm:pt-3 pb-8 sm:pb-10 lg:pb-12">
            <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16">
                <div class="w-full max-w-none mx-auto bg-white/95 dark:bg-dark-surface/95 backdrop-blur-md border border-white/30 dark:border-dark-border shadow-2xl px-4 sm:px-6 md:px-8 lg:px-10 py-5 sm:py-6 lg:py-7">
                    <div class="text-center mb-4 sm:mb-5">
                        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-olive-600 dark:text-olive-400 mb-1.5">Domains</p>
                        <h2 class="font-fancy font-light text-xl sm:text-2xl lg:text-3xl text-neutral-900 dark:text-white tracking-tight leading-tight">
                            Find your perfect
                            <span class="font-extrabold text-olive-700 dark:text-olive-300"> domain</span>
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 max-w-md mx-auto leading-relaxed">
                            Search availability, lock a name, then add hosting when you’re ready.
                        </p>
                    </div>

                    <form id="hero-domain-form"
                        class="flex flex-col sm:flex-row sm:items-stretch gap-0 bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border overflow-hidden"
                        onsubmit="return searchHeroDomain(event)"
                        role="search"
                        aria-label="Domain name search">
                        <label class="sr-only" for="hero-domain-input">Search for a domain name</label>
                        <div class="flex-1 flex items-center min-w-0 px-3.5 sm:px-5">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-neutral-400 shrink-0 mr-2.5 sm:mr-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/>
                            </svg>
                            <span class="text-neutral-400 text-sm sm:text-base shrink-0 mr-1.5 select-none hidden min-[380px]:inline" aria-hidden="true">www.</span>
                            <input id="hero-domain-input" name="q" type="search" required autocomplete="off" spellcheck="false"
                                placeholder="Type a domain — e.g. yourbrand.com"
                                enterkeyhint="search"
                                class="w-full min-w-0 bg-transparent text-sm sm:text-base md:text-lg text-neutral-900 dark:text-white placeholder:text-neutral-400 focus:outline-none py-3.5 sm:py-4 font-medium">
                        </div>
                        <button type="submit" id="hero-domain-btn"
                            class="shrink-0 bg-olive-900 hover:bg-olive-800 dark:bg-olive-100 dark:hover:bg-white text-white dark:text-olive-950 px-6 sm:px-8 md:px-10 py-3.5 sm:py-4 font-fancy font-bold text-xs sm:text-sm tracking-wide transition-colors flex items-center justify-center gap-2">
                            <span id="hero-domain-btn-label">Search</span>
                            <span class="text-sm opacity-80" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <div class="mt-3.5 flex flex-wrap items-center justify-center gap-2 sm:gap-2.5">
                        <span class="text-[10px] uppercase tracking-wider font-semibold text-neutral-400 mr-0.5">Popular</span>
                        <?php
                        $tldChips = [
                            ['.com', 'from $12.99'],
                            ['.net', 'from $13.99'],
                            ['.org', 'from $12.99'],
                            ['.io', 'from $39.99'],
                            ['.co', 'from $24.99'],
                            ['.dev', 'from $14.99'],
                        ];
                        foreach ($tldChips as [$tldChip, $tldPrice]):
                        ?>
                        <button type="button"
                            onclick="document.getElementById('hero-domain-input').value = (document.getElementById('hero-domain-input').value.split('.')[0] || 'yourbrand') + '<?= $tldChip ?>'; searchHeroDomain()"
                            class="group inline-flex items-center gap-1.5 text-[11px] font-bold text-neutral-700 dark:text-neutral-200 bg-neutral-100 dark:bg-dark hover:bg-olive-100 dark:hover:bg-olive-900/40 border border-neutral-200 dark:border-dark-border hover:border-olive-300 dark:hover:border-olive-700 px-2.5 py-1.5 transition-colors">
                            <span><?= $tldChip ?></span>
                            <span class="text-[9px] font-semibold text-neutral-400 group-hover:text-olive-700 dark:group-hover:text-olive-300 normal-case tracking-normal"><?= $tldPrice ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>

                    <div id="hero-domain-results" class="hidden mt-4 space-y-3">
                        <div class="bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border">
                            <div class="px-3 sm:px-4 py-2.5 border-b border-neutral-100 dark:border-dark-border flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Your search</p>
                                <a href="cart" data-cart-open class="text-[11px] font-bold text-olive-700 dark:text-olive-300 hover:underline">View cart (<span id="hero-cart-count">0</span>)</a>
                            </div>
                            <ul id="hero-domain-exact" class="divide-y divide-neutral-100 dark:divide-dark-border"></ul>
                        </div>
                        <div id="hero-domain-more-wrap" class="hidden bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border max-h-[min(42vh,20rem)] overflow-y-auto">
                            <div class="px-3 sm:px-4 py-2.5 border-b border-neutral-100 dark:border-dark-border sticky top-0 bg-neutral-50 dark:bg-dark z-10">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">More options you can go for</p>
                            </div>
                            <ul id="hero-domain-more" class="divide-y divide-neutral-100 dark:divide-dark-border"></ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        </div><!-- /hero + domain unit -->

        <!-- NEXT: Mixed bento — text | image | text/stat alternating, sharp edges -->
        <section id="clusters" class="bg-neutral-100 dark:bg-dark theme-transition border-t border-neutral-200/70 dark:border-dark-border scroll-mt-20">
            <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-12 sm:py-16 lg:py-20">

                <!-- Section intro: title left, supporting copy right -->
                <div class="mb-6 sm:mb-8 lg:mb-10 flex flex-col md:flex-row md:items-end md:justify-between gap-4 sm:gap-6">
                    <div class="max-w-xl">
                        <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.22em] text-olive-600 dark:text-olive-400 mb-2">Blueprints</p>
                        <h2 class="font-fancy font-light text-3xl sm:text-4xl lg:text-5xl text-neutral-900 dark:text-white tracking-tight leading-[1.05]">
                            Armor-grade
                            <span class="font-extrabold text-olive-700 dark:text-olive-300"> hosting, mapped</span>
                        </h2>
                    </div>
                    <p class="md:max-w-xs text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed md:text-right shrink-0">
                        A living stack — speed, shield, and payouts — arranged so you can scan it in one glance.
                    </p>
                </div>

                <!--
                  Bento mix pattern:
                  Row 1 → text | image | number
                  Row 2 → image | text | image
                  Row 3 → text | image | chips
                  Row 4 → image | text | cta
                  Row 5 → text | image | text
                -->
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-12 gap-2 sm:gap-3">

                    <!-- ========== ROW 1: text · image · stat ========== -->
                    <article class="bento-tile bento-tile--solid col-span-2 md:col-span-1 lg:col-span-3 min-h-[220px] sm:min-h-[260px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 lg:p-7 flex flex-col justify-between theme-transition">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">01 · Edge</span>
                        <div>
                            <h3 class="font-fancy font-extrabold text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight leading-[1.05] mb-3">Global edge nodes</h3>
                            <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">Multi-region compute with NVMe paths — traffic lands close, responses leave faster.</p>
                        </div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400 dark:text-neutral-500">5 live regions</p>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-2 md:col-span-1 lg:col-span-6 min-h-[220px] sm:min-h-[260px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/servers.jpg"
                             alt="Server racks" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-2 md:col-span-1 lg:col-span-3 min-h-[180px] sm:min-h-[260px] bg-olive-900 dark:bg-olive-950 border border-olive-800 p-5 sm:p-6 lg:p-7 flex flex-col justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-300">Uptime</span>
                        <div>
                            <p class="font-fancy font-extrabold text-5xl sm:text-6xl text-white tracking-tighter leading-none">99.9%</p>
                            <p class="mt-3 text-sm text-olive-200/85 leading-relaxed">SLA-backed core. Watchdogs on every hop.</p>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-olive-300">
                            <span class="w-2 h-2 bg-emerald-400"></span>
                            Systems green
                        </div>
                    </article>

                    <!-- ========== ROW 2: image · text · image ========== -->
                    <article class="bento-tile bento-tile--img col-span-1 md:col-span-1 lg:col-span-4 min-h-[180px] sm:min-h-[220px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/circuit.jpg"
                             alt="Circuit board" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-1 md:col-span-1 lg:col-span-4 min-h-[180px] sm:min-h-[220px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 flex flex-col justify-between theme-transition">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">02 · Speed</span>
                        <div>
                            <p class="font-fancy font-extrabold text-4xl sm:text-5xl text-neutral-900 dark:text-white tracking-tighter leading-none">&lt;40ms</p>
                            <h3 class="font-fancy font-bold text-lg sm:text-xl text-neutral-900 dark:text-white mt-3 mb-2">NVMe path</h3>
                            <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">Edge latency under real load — not lab fiction.</p>
                        </div>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-2 md:col-span-1 lg:col-span-4 min-h-[180px] sm:min-h-[220px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/network.jpg"
                             alt="Network cables" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <!-- ========== ROW 3: text · image · list ========== -->
                    <article class="bento-tile bento-tile--solid col-span-2 md:col-span-1 lg:col-span-3 min-h-[200px] sm:min-h-[240px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 flex flex-col justify-between theme-transition">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">03 · Shield</span>
                        <div>
                            <h3 class="font-fancy font-extrabold text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight leading-[1.05] mb-3">Always encrypted</h3>
                            <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">Free SSL, hardened defaults, isolation patterns ready for production.</p>
                        </div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">TLS by default</p>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-2 md:col-span-1 lg:col-span-5 min-h-[200px] sm:min-h-[240px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/security.jpg"
                             alt="Secure lock and encryption" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-2 md:col-span-1 lg:col-span-4 min-h-[200px] sm:min-h-[240px] bg-neutral-900 dark:bg-black border border-neutral-800 p-5 sm:p-6 flex flex-col justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-400">04 · Checkout</span>
                        <div>
                            <h3 class="font-fancy font-bold text-xl sm:text-2xl text-white tracking-tight mb-4">Pay your way</h3>
                            <ul class="space-y-2 text-sm text-neutral-300">
                                <li class="flex items-center gap-2 border-b border-white/10 pb-2"><span class="text-olive-400">▸</span> Stripe · cards worldwide</li>
                                <li class="flex items-center gap-2 border-b border-white/10 pb-2"><span class="text-olive-400">▸</span> Paystack · Flutterwave</li>
                                <li class="flex items-center gap-2 border-b border-white/10 pb-2"><span class="text-olive-400">▸</span> NOWPayments · crypto</li>
                                <li class="flex items-center gap-2"><span class="text-olive-400">▸</span> Manual + toggle any rail</li>
                            </ul>
                        </div>
                    </article>

                    <!-- ========== ROW 4: image · text · image ========== -->
                    <article class="bento-tile bento-tile--img col-span-1 md:col-span-1 lg:col-span-3 min-h-[180px] sm:min-h-[210px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/dashboard.jpg"
                             alt="Analytics dashboard" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-1 md:col-span-1 lg:col-span-5 min-h-[180px] sm:min-h-[210px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 flex flex-col justify-center theme-transition">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-3">05 · Control</span>
                        <h3 class="font-fancy font-extrabold text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight leading-[1.05] mb-3">aaPanel ready</h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed max-w-md">One panel for sites, SSL, databases, and deploys — control you actually understand on armorbullet.host.</p>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-2 md:col-span-1 lg:col-span-4 min-h-[180px] sm:min-h-[210px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/earth.jpg"
                             alt="Earth from space network" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <!-- ========== ROW 5: text · image · cta ========== -->
                    <article class="bento-tile bento-tile--solid col-span-2 md:col-span-1 lg:col-span-4 min-h-[190px] sm:min-h-[220px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 flex flex-col justify-between theme-transition">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">06 · Spend</span>
                        <div>
                            <h3 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight leading-tight mb-2">Bills you can trust</h3>
                            <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">Full bandwidth and cost clarity — no overages buried in footnotes.</p>
                        </div>
                        <a href="pricing"
                            class="self-start mt-4 inline-flex items-center gap-2 border border-neutral-300 dark:border-neutral-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-100 hover:border-olive-600 hover:text-olive-700 dark:hover:border-olive-400 dark:hover:text-olive-300 transition-colors">
                            View pricing <span>→</span>
                        </a>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-1 md:col-span-1 lg:col-span-4 min-h-[190px] sm:min-h-[220px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/workspace.jpg"
                             alt="Workspace desk" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-1 md:col-span-1 lg:col-span-4 min-h-[190px] sm:min-h-[220px] bg-olive-900 border border-olive-800 p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-300">Start</span>
                            <p class="font-fancy font-extrabold text-3xl sm:text-4xl text-white tracking-tighter leading-none mt-4">24/7</p>
                            <p class="mt-2 text-sm text-olive-200/90">Ops watch · pick a plan that fits</p>
                        </div>
                        <a href="auth/signup"
                            class="self-start inline-flex items-center gap-2 bg-white text-olive-950 px-4 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-olive-100 transition-colors">
                            Deploy now <span>↗</span>
                        </a>
                    </article>

                    <!-- ========== ROW 6: image · text · image (builders) ========== -->
                    <article class="bento-tile bento-tile--img col-span-1 md:col-span-1 lg:col-span-3 min-h-[160px] sm:min-h-[180px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/team.jpg"
                             alt="Team collaborating" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                    <article class="bento-tile bento-tile--solid col-span-1 md:col-span-1 lg:col-span-6 min-h-[160px] sm:min-h-[180px] bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 theme-transition">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">07 · Community</span>
                            <h3 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight mt-2">Builders already armored</h3>
                            <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1">Teams shipping APIs, shops, and SaaS on Armorbullet.</p>
                        </div>
                        <div class="flex items-center -space-x-2 shrink-0">
                            <img class="w-10 h-10 object-cover border-2 border-white dark:border-dark-surface" src="images/avatar-1.jpg" alt="" loading="lazy">
                            <img class="w-10 h-10 object-cover border-2 border-white dark:border-dark-surface" src="images/avatar-2.jpg" alt="" loading="lazy">
                            <img class="w-10 h-10 object-cover border-2 border-white dark:border-dark-surface" src="images/avatar-3.jpg" alt="" loading="lazy">
                            <div class="w-10 h-10 border-2 border-white dark:border-dark-surface bg-olive-200 dark:bg-olive-800 flex items-center justify-center text-[10px] font-bold text-olive-900 dark:text-olive-100">+2k</div>
                        </div>
                    </article>

                    <article class="bento-tile bento-tile--img col-span-2 md:col-span-1 lg:col-span-3 min-h-[160px] sm:min-h-[180px] relative overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-900">
                        <img src="images/code.jpg"
                             alt="Code on screen" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                    </article>

                </div>
            </div>
        </section>

        <!-- NEXT: Editorial deploy path — different language from bento (full-bleed, marquee, giant steps, offset cards) -->
        <section id="deploy-path" class="relative theme-transition overflow-hidden bg-olive-950 text-olive-50 scroll-mt-20">
            <!-- texture wash -->
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
                 style="background-image: url('images/circuit.jpg'); background-size: cover; background-position: center;"></div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-olive-950 via-olive-950/95 to-neutral-950"></div>

            <!-- Marquee strip -->
            <div class="relative border-y border-white/10 bg-black/30 overflow-hidden py-3">
                <div class="deploy-marquee flex whitespace-nowrap font-fancy font-extrabold uppercase tracking-tight text-sm sm:text-base text-olive-200/80">
                    <span class="inline-flex gap-8 sm:gap-12 px-4">
                        <span>NVMe storage</span><span class="text-olive-500">◆</span>
                        <span>Encrypted by default</span><span class="text-olive-500">◆</span>
                        <span>Multi-gateway payouts</span><span class="text-olive-500">◆</span>
                        <span>aaPanel control</span><span class="text-olive-500">◆</span>
                        <span>Global edge nodes</span><span class="text-olive-500">◆</span>
                        <span>Transparent billing</span><span class="text-olive-500">◆</span>
                    </span>
                    <span class="inline-flex gap-8 sm:gap-12 px-4" aria-hidden="true">
                        <span>NVMe storage</span><span class="text-olive-500">◆</span>
                        <span>Encrypted by default</span><span class="text-olive-500">◆</span>
                        <span>Multi-gateway payouts</span><span class="text-olive-500">◆</span>
                        <span>aaPanel control</span><span class="text-olive-500">◆</span>
                        <span>Global edge nodes</span><span class="text-olive-500">◆</span>
                        <span>Transparent billing</span><span class="text-olive-500">◆</span>
                    </span>
                </div>
            </div>

            <div class="relative px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-14 sm:py-18 lg:py-24">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-start">

                    <!-- Sticky side rail (desktop) -->
                    <div class="lg:col-span-3 lg:sticky lg:top-28">
                        <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.28em] text-olive-400 mb-4">The path</p>
                        <h2 class="font-fancy font-light text-4xl sm:text-5xl lg:text-[3.25rem] text-white tracking-tighter leading-[0.95]">
                            From zero
                            <span class="block font-extrabold text-olive-300">to live</span>
                            <span class="block font-light text-white/40">in three moves</span>
                        </h2>
                        <p class="mt-5 text-sm text-olive-200/70 leading-relaxed max-w-xs">
                            No maze. Pick armor, wire your stack, ship. Everything else stays out of the way.
                        </p>
                        <a href="auth/signup"
                            class="mt-8 inline-flex items-center gap-3 group">
                            <span class="w-12 h-12 border border-olive-400/50 flex items-center justify-center text-olive-200 group-hover:bg-olive-100 group-hover:text-olive-950 group-hover:border-olive-100 transition-all">↗</span>
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-olive-100 group-hover:text-white transition-colors">Start deploying</span>
                        </a>
                    </div>

                    <!-- Giant numbered steps — stacked / offset -->
                    <div class="lg:col-span-9 space-y-4 sm:space-y-5">

                        <article class="group relative flex flex-col sm:flex-row border border-white/10 bg-white/[0.03] hover:bg-white/[0.06] transition-colors overflow-hidden min-h-[200px] sm:min-h-[220px]">
                            <div class="sm:w-[42%] relative min-h-[160px] sm:min-h-0 overflow-hidden">
                                <img src="images/servers.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity duration-500" loading="lazy">
                                <div class="absolute inset-0 bg-gradient-to-r from-transparent to-olive-950/80 hidden sm:block"></div>
                            </div>
                            <div class="flex-1 p-5 sm:p-7 lg:p-8 flex flex-col justify-center relative">
                                <span class="font-fancy font-extrabold text-[4.5rem] sm:text-[5.5rem] leading-none text-white/[0.06] absolute right-3 top-1 select-none pointer-events-none">01</span>
                                <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-400 mb-2 relative">Choose armor</p>
                                <h3 class="font-fancy font-bold text-xl sm:text-2xl text-white tracking-tight relative mb-2">Select the plan that matches your load</h3>
                                <p class="text-sm text-olive-200/65 leading-relaxed max-w-md relative">Starter sites, growing shops, or hardened enterprise nodes — scale when traffic does, not before.</p>
                            </div>
                        </article>

                        <article class="group relative flex flex-col sm:flex-row-reverse border border-white/10 bg-white/[0.03] hover:bg-white/[0.06] transition-colors overflow-hidden min-h-[200px] sm:min-h-[220px] sm:ml-0 lg:ml-10">
                            <div class="sm:w-[42%] relative min-h-[160px] sm:min-h-0 overflow-hidden">
                                <img src="images/dashboard.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity duration-500" loading="lazy">
                                <div class="absolute inset-0 bg-gradient-to-l from-transparent to-olive-950/80 hidden sm:block"></div>
                            </div>
                            <div class="flex-1 p-5 sm:p-7 lg:p-8 flex flex-col justify-center relative">
                                <span class="font-fancy font-extrabold text-[4.5rem] sm:text-[5.5rem] leading-none text-white/[0.06] absolute left-3 sm:left-auto sm:right-3 top-1 select-none pointer-events-none">02</span>
                                <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-400 mb-2 relative">Wire the stack</p>
                                <h3 class="font-fancy font-bold text-xl sm:text-2xl text-white tracking-tight relative mb-2">SSL, domains, databases — one panel</h3>
                                <p class="text-sm text-olive-200/65 leading-relaxed max-w-md relative">aaPanel-ready control so you configure once and move on. Less hunting through settings.</p>
                            </div>
                        </article>

                        <article class="group relative flex flex-col sm:flex-row border border-white/10 bg-white/[0.03] hover:bg-white/[0.06] transition-colors overflow-hidden min-h-[200px] sm:min-h-[220px] sm:ml-0 lg:ml-20">
                            <div class="sm:w-[42%] relative min-h-[160px] sm:min-h-0 overflow-hidden">
                                <img src="images/earth.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity duration-500" loading="lazy">
                                <div class="absolute inset-0 bg-gradient-to-r from-transparent to-olive-950/80 hidden sm:block"></div>
                            </div>
                            <div class="flex-1 p-5 sm:p-7 lg:p-8 flex flex-col justify-center relative">
                                <span class="font-fancy font-extrabold text-[4.5rem] sm:text-[5.5rem] leading-none text-white/[0.06] absolute right-3 top-1 select-none pointer-events-none">03</span>
                                <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-400 mb-2 relative">Go live</p>
                                <h3 class="font-fancy font-bold text-xl sm:text-2xl text-white tracking-tight relative mb-2">Ship to the edge. Stay watched.</h3>
                                <p class="text-sm text-olive-200/65 leading-relaxed max-w-md relative">Traffic hits the nearest node. Uptime watchdogs stay on. You get back to building product.</p>
                            </div>
                        </article>
                    </div>
                </div>

                <!-- Plan strip — loaded from `plans` table (editable in admin) -->
                <div id="pricing" class="mt-14 sm:mt-16 lg:mt-20 scroll-mt-24">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6 sm:mb-8">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-400 mb-2">Plans</p>
                            <h3 class="font-fancy font-light text-2xl sm:text-3xl text-white tracking-tight">Armor that <span class="font-extrabold text-olive-300">fits the mission</span></h3>
                        </div>
                        <a href="pricing"
                            class="self-start sm:self-auto text-[11px] font-bold uppercase tracking-[0.18em] text-olive-200 border-b border-olive-500/50 pb-1 hover:text-white hover:border-olive-200 transition-colors">
                            Full pricing →
                        </a>
                    </div>

                    <?php if ($planCount === 0): ?>
                    <div class="border border-white/10 bg-black/30 p-8 text-center">
                        <p class="text-sm text-olive-200/80">Plans are being configured. Check back shortly, or contact support.</p>
                    </div>
                    <?php else:
                        $gridCols = $planCount === 1 ? 'md:grid-cols-1 max-w-md mx-auto' : ($planCount === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3');
                    ?>
                    <div class="grid grid-cols-1 <?= htmlspecialchars($gridCols, ENT_QUOTES, 'UTF-8') ?> gap-0 border border-white/10">
                        <?php foreach ($plans as $i => $plan):
                            $featured = !empty($plan['is_featured']);
                            $currency = (string) ($plan['currency'] ?? 'USD');
                            $name = (string) $plan['name'];
                            $slug = (string) $plan['slug'];
                            $tagline = (string) ($plan['tagline'] ?? '');
                            $priceLabel = ab_money((float) $plan['price_monthly'], $currency);
                            $yearlyLabel = ab_money((float) $plan['price_yearly'], $currency);
                            $features = $plan['features'] ?? [];
                            // Specs always shown as structured lines from DB fields
                            $specLines = [
                                $plan['disk_gb'] . ' GB disk · ' . rtrim(rtrim(number_format((float) $plan['bandwidth_tb'], 2), '0'), '.') . ' TB bandwidth',
                                $plan['websites'] . ' website' . ($plan['websites'] === 1 ? '' : 's') . ' · ' . $plan['email_accounts'] . ' email' . ($plan['email_accounts'] === 1 ? '' : 's'),
                                $plan['db_slots'] . ' database' . ($plan['db_slots'] === 1 ? '' : 's'),
                            ];
                            $isLast = ($i === $planCount - 1);
                            $borderClass = $isLast ? '' : 'border-b md:border-b-0 md:border-r border-white/10';
                            if ($featured) {
                                $cardClass = 'relative p-6 sm:p-8 ' . $borderClass . ' bg-olive-900/50 hover:bg-olive-900/70 transition-colors md:-my-3 md:py-9 md:shadow-2xl md:z-10';
                                $barClass = 'absolute top-0 left-0 w-full h-[3px] bg-olive-300';
                                $labelClass = 'text-olive-300';
                                $listClass = 'text-olive-50/90';
                                $dashClass = 'text-olive-300';
                                $btnClass = 'mt-8 w-full bg-olive-100 text-olive-950 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-white transition-colors';
                            } else {
                                $cardClass = 'relative p-6 sm:p-8 ' . $borderClass . ' bg-black/20 hover:bg-black/35 transition-colors';
                                $barClass = 'absolute top-0 left-0 w-full h-[2px] bg-olive-700';
                                $labelClass = 'text-olive-400';
                                $listClass = 'text-olive-100/80';
                                $dashClass = 'text-olive-400';
                                $btnClass = 'mt-8 w-full border border-white/20 py-3 text-[11px] font-bold uppercase tracking-wider text-white hover:bg-white hover:text-olive-950 transition-colors';
                            }
                            $toastMsg = htmlspecialchars($name . ' plan selected — opening checkout...', ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="<?= $cardClass ?>" data-plan-id="<?= (int) $plan['id'] ?>" data-plan-slug="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="<?= $barClass ?>"></div>
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[10px] font-bold uppercase tracking-[0.22em] <?= $labelClass ?>">
                                    <?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <?php if ($featured): ?>
                                <span class="text-[9px] font-bold uppercase tracking-widest bg-olive-300 text-olive-950 px-2 py-1">Popular</span>
                                <?php endif; ?>
                            </div>
                            <p class="font-fancy font-extrabold text-3xl text-white mt-3 tracking-tight">
                                <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mt-3 font-fancy font-extrabold text-2xl sm:text-3xl text-olive-200 tracking-tight">
                                <?= htmlspecialchars($priceLabel, ENT_QUOTES, 'UTF-8') ?>
                                <span class="text-sm font-sans font-semibold text-olive-400/90">/mo</span>
                            </p>
                            <p class="text-[11px] text-olive-500 mt-1">or <?= htmlspecialchars($yearlyLabel, ENT_QUOTES, 'UTF-8') ?>/yr</p>
                            <?php if ($tagline !== ''): ?>
                            <p class="text-sm text-olive-200/60 mt-2 leading-relaxed min-h-[2.75rem]">
                                <?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <?php endif; ?>
                            <ul class="mt-6 space-y-2.5 text-xs <?= $listClass ?>">
                                <?php foreach ($specLines as $line): ?>
                                <li class="flex gap-2"><span class="<?= $dashClass ?>">—</span> <?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                                <?php foreach ($features as $feat):
                                    if (!is_string($feat) || $feat === '') continue;
                                ?>
                                <li class="flex gap-2"><span class="<?= $dashClass ?>">—</span> <?= htmlspecialchars($feat, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="auth/signup?plan=<?= htmlspecialchars(urlencode($slug), ENT_QUOTES, 'UTF-8') ?>"
                                class="<?= $btnClass ?> inline-flex items-center justify-center text-center">
                                Choose <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Bottom quote band -->
                <div class="mt-12 sm:mt-16 grid grid-cols-1 md:grid-cols-12 gap-6 items-center border-t border-white/10 pt-10 sm:pt-12">
                    <div class="md:col-span-2 flex md:justify-center">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 overflow-hidden border border-white/15">
                            <img src="images/avatar-2.jpg" alt="" class="w-full h-full object-cover" loading="lazy">
                        </div>
                    </div>
                    <blockquote class="md:col-span-7">
                        <p class="font-fancy font-light text-xl sm:text-2xl lg:text-3xl text-white tracking-tight leading-snug">
                            “We moved the whole checkout stack here — latency dropped, and billing finally made sense.”
                        </p>
                    </blockquote>
                    <div class="md:col-span-3 md:text-right">
                        <p class="text-sm font-bold text-olive-200">Ada Okafor</p>
                        <p class="text-[11px] uppercase tracking-wider text-olive-500 mt-1">CTO · Northline Commerce</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- NEXT: Trust layer — FAQ + rails + newsletter (light, editorial, not bento/dark-path) -->
        <section id="trust" class="relative bg-olive-50 dark:bg-neutral-950 theme-transition border-t border-neutral-200 dark:border-dark-border scroll-mt-20">
            <!-- diagonal split accent -->
            <div class="pointer-events-none absolute top-0 right-0 w-1/2 h-full hidden lg:block overflow-hidden opacity-[0.12] dark:opacity-[0.08]">
                <img src="images/security.jpg" alt="" class="absolute inset-0 w-full h-full object-cover scale-110" loading="lazy">
            </div>

            <div class="relative px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-14 sm:py-18 lg:py-24">

                <!-- Intro row: huge type + filmstrip images -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 mb-12 sm:mb-16">
                    <div class="lg:col-span-5">
                        <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.28em] text-olive-600 dark:text-olive-400 mb-3">Trust layer</p>
                        <h2 class="font-fancy font-light text-4xl sm:text-5xl lg:text-[3.4rem] text-neutral-900 dark:text-white tracking-tighter leading-[0.95]">
                            Clear answers.
                            <span class="block font-extrabold text-olive-700 dark:text-olive-300">No fine print fog.</span>
                        </h2>
                        <p class="mt-5 text-sm sm:text-base text-neutral-600 dark:text-neutral-400 leading-relaxed max-w-md">
                            Hosting should feel solid before you pay. Here’s how we bill, secure, and get you live — straight answers, not marketing vapor.
                        </p>
                    </div>
                    <div class="lg:col-span-7 flex gap-2 sm:gap-3 overflow-x-auto pb-2 -mx-1 px-1 snap-x">
                        <figure class="snap-start shrink-0 w-[42%] sm:w-[38%] lg:w-[32%] aspect-[3/4] overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-200 dark:bg-neutral-900">
                            <img src="images/servers.jpg" alt="Infrastructure" class="w-full h-full object-cover" loading="lazy">
                            <figcaption class="sr-only">Infrastructure</figcaption>
                        </figure>
                        <figure class="snap-start shrink-0 w-[42%] sm:w-[38%] lg:w-[32%] aspect-[3/4] overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-200 dark:bg-neutral-900 mt-6 sm:mt-10">
                            <img src="images/network.jpg" alt="Network" class="w-full h-full object-cover" loading="lazy">
                        </figure>
                        <figure class="snap-start shrink-0 w-[42%] sm:w-[38%] lg:w-[32%] aspect-[3/4] overflow-hidden border border-neutral-200 dark:border-dark-border bg-neutral-200 dark:bg-neutral-900 mt-3 sm:mt-4">
                            <img src="images/code.jpg" alt="Deploy stack" class="w-full h-full object-cover" loading="lazy">
                        </figure>
                    </div>
                </div>

                <!-- FAQ + contact rail -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                    <div class="lg:col-span-4 lg:sticky lg:top-28">
                        <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-600 dark:text-olive-400 mb-2">FAQ</p>
                        <h3 class="font-fancy font-extrabold text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight leading-tight">
                            Things people ask before they deploy
                        </h3>
                        <p class="mt-3 text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            Still stuck? Reach support — we answer humans, not ticket bots only.
                        </p>
                        <a href="mailto:support@armorbullet.host"
                            class="mt-6 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-olive-800 dark:text-olive-200 border-b border-olive-600/40 pb-1 hover:border-olive-800 dark:hover:border-olive-200 transition-colors">
                            support@armorbullet.host
                        </a>
                    </div>

                    <div class="lg:col-span-8 border-t border-neutral-300 dark:border-dark-border">
                        <?php
                        $faqs = [
                            [
                                'q' => 'Is hosting free?',
                                'a' => 'No. Plans are paid so we can keep nodes fast, watched, and backed up. You pick a plan that fits — transparent monthly or yearly pricing, no “free forever” bait.',
                            ],
                            [
                                'q' => 'How fast can I go live?',
                                'a' => 'Most sites are provisioned the same day after payment clears. aaPanel-ready stacks mean SSL, domains, and databases are wired without a week of ticket ping-pong.',
                            ],
                            [
                                'q' => 'Which payment methods do you support?',
                                'a' => 'Multiple rails — cards, local African methods, crypto, and manual bank transfer when you need it. Gateways are toggled from admin so you only see what we have live.',
                            ],
                            [
                                'q' => 'Can I upgrade later?',
                                'a' => 'Yes. Start on Starter or Business and move up when traffic demands it. Resources and bandwidth scale with your plan — no rebuild from zero.',
                            ],
                            [
                                'q' => 'What about security and SSL?',
                                'a' => 'SSL is included on plans. Defaults favor hardened configs, isolation patterns, and ops watch so you are not shipping open doors by accident.',
                            ],
                            [
                                'q' => 'Do you offer refunds?',
                                'a' => 'If something is wrong on our side, we make it right. Billing questions go to support with your order ref — we do not hide behind unread inboxes.',
                            ],
                        ];
                        foreach ($faqs as $fi => $faq):
                        ?>
                        <details class="faq-row group border-b border-neutral-300 dark:border-dark-border">
                            <summary class="flex items-start justify-between gap-4 py-5 sm:py-6">
                                <span class="flex gap-3 sm:gap-4 min-w-0">
                                    <span class="font-fancy font-extrabold text-sm text-olive-500 dark:text-olive-400 shrink-0 tabular-nums"><?= str_pad((string) ($fi + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="font-fancy font-bold text-base sm:text-lg text-neutral-900 dark:text-white tracking-tight leading-snug"><?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="faq-chevron shrink-0 w-8 h-8 border border-neutral-300 dark:border-neutral-600 flex items-center justify-center text-lg text-neutral-600 dark:text-neutral-300 group-open:bg-olive-900 group-open:text-olive-100 group-open:border-olive-900 dark:group-open:bg-olive-100 dark:group-open:text-olive-950 transition-colors">+</span>
                            </summary>
                            <div class="pb-5 sm:pb-6 pl-8 sm:pl-11 pr-4 max-w-2xl">
                                <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed"><?= htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </details>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Payment rails from DB -->
                <div class="mt-14 sm:mt-16 lg:mt-20">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-600 dark:text-olive-400 mb-2">Payment rails</p>
                            <h3 class="font-fancy font-light text-2xl sm:text-3xl text-neutral-900 dark:text-white tracking-tight">
                                Pay how <span class="font-extrabold text-olive-700 dark:text-olive-300">your market pays</span>
                            </h3>
                        </div>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 max-w-xs sm:text-right">Live status from the gateway table — admin can toggle rails on or off.</p>
                    </div>

                    <?php if (count($gateways) === 0): ?>
                    <p class="text-sm text-neutral-500 border border-dashed border-neutral-300 dark:border-dark-border p-6">No gateways configured yet.</p>
                    <?php else: ?>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-3">
                        <?php foreach ($gateways as $gw):
                            $on = !empty($gw['enabled']);
                        ?>
                        <div class="border border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface p-4 sm:p-5 flex flex-col justify-between min-h-[120px] theme-transition <?= $on ? '' : 'opacity-55' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-fancy font-extrabold text-sm sm:text-base text-neutral-900 dark:text-white tracking-tight leading-tight">
                                    <?= htmlspecialchars((string) $gw['name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($on): ?>
                                <span class="shrink-0 text-[9px] font-bold uppercase tracking-wider bg-olive-900 text-olive-100 dark:bg-olive-200 dark:text-olive-950 px-1.5 py-0.5">Live</span>
                                <?php else: ?>
                                <span class="shrink-0 text-[9px] font-bold uppercase tracking-wider bg-neutral-200 dark:bg-neutral-800 text-neutral-500 px-1.5 py-0.5">Off</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($gw['description'])): ?>
                            <p class="mt-3 text-[11px] sm:text-xs text-neutral-500 dark:text-neutral-400 leading-snug">
                                <?= htmlspecialchars((string) $gw['description'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <?php endif; ?>

                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Newsletter + final CTA band -->
                <div class="mt-14 sm:mt-16 lg:mt-20 grid grid-cols-1 lg:grid-cols-2 gap-0 border border-neutral-300 dark:border-dark-border">
                    <div class="relative min-h-[220px] lg:min-h-[280px] overflow-hidden bg-neutral-900">
                        <img src="images/earth.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-70" loading="lazy">
                        <div class="absolute inset-0 bg-gradient-to-t from-neutral-950 via-neutral-950/40 to-transparent"></div>
                        <div class="absolute inset-0 p-6 sm:p-8 flex flex-col justify-end">
                            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-300 mb-2">Stay sharp</p>
                            <p class="font-fancy font-extrabold text-2xl sm:text-3xl text-white tracking-tight leading-tight max-w-sm">
                                Infra notes, outage honesty, and product drops.
                            </p>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-dark-surface p-6 sm:p-8 lg:p-10 flex flex-col justify-center theme-transition">
                        <h3 class="font-fancy font-bold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight mb-2">Join the signal list</h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 mb-6 leading-relaxed">
                            Occasional updates — no spam blasts. Unsubscribe anytime.
                        </p>
                        <form id="newsletter-form" class="flex flex-col sm:flex-row gap-2" onsubmit="return subscribeNewsletter(event)">
                            <label class="sr-only" for="newsletter-email">Email</label>
                            <input id="newsletter-email" name="email" type="email" required placeholder="you@company.com"
                                class="flex-1 min-w-0 border border-neutral-300 dark:border-neutral-600 bg-olive-50/50 dark:bg-dark px-4 py-3 text-sm text-neutral-900 dark:text-white placeholder:text-neutral-400 focus:outline-none focus:border-olive-600 dark:focus:border-olive-400">
                            <button type="submit"
                                class="shrink-0 bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-5 py-3 text-xs font-bold uppercase tracking-wider hover:bg-olive-800 dark:hover:bg-white transition-colors">
                                Subscribe
                            </button>
                        </form>
                        <p id="newsletter-status" class="mt-3 text-xs text-neutral-500 min-h-[1rem]" aria-live="polite"></p>
                        <div class="mt-8 pt-6 border-t border-neutral-200 dark:border-dark-border flex flex-col sm:flex-row gap-3">
                            <a href="pricing"
                                class="inline-flex items-center justify-center gap-2 bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-5 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90 transition-opacity">
                                View plans <span>→</span>
                            </a>
                            <a href="auth/login"
                                class="inline-flex items-center justify-center gap-2 border border-neutral-300 dark:border-neutral-600 px-5 py-3 text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-100 hover:border-olive-600 dark:hover:border-olive-400 transition-colors">
                                Sign in
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Site footer (Hostinger-style legal + company columns) -->
            <footer class="border-t border-neutral-300 dark:border-dark-border bg-white dark:bg-dark-surface theme-transition">
                <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-10 sm:py-12">
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-8 mb-10">
                        <div class="col-span-2 md:col-span-4 lg:col-span-1">
                            <img src="logo/logo.png" alt="Armorbullet" class="h-9 w-auto object-contain mb-3">
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed max-w-xs">Bulletproof hosting, domains, and infrastructure on armorbullet.host.</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Product</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="#clusters" class="hover:text-olive-700 dark:hover:text-olive-300">Hosting</a></li>
                                <li><a href="pricing" class="hover:text-olive-700 dark:hover:text-olive-300">Pricing</a></li>
                                <li><a href="#domain-search" class="hover:text-olive-700 dark:hover:text-olive-300">Domains</a></li>
                                <li><a href="cart" class="hover:text-olive-700 dark:hover:text-olive-300">Cart</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Company</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="about" class="hover:text-olive-700 dark:hover:text-olive-300">About</a></li>
                                <li><a href="contact" class="hover:text-olive-700 dark:hover:text-olive-300">Contact</a></li>
                                <li><a href="#trust" class="hover:text-olive-700 dark:hover:text-olive-300">FAQ</a></li>
                                <li><a href="auth/login" class="hover:text-olive-700 dark:hover:text-olive-300">Sign in</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Legal</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="privacy" class="hover:text-olive-700 dark:hover:text-olive-300">Privacy policy</a></li>
                                <li><a href="terms" class="hover:text-olive-700 dark:hover:text-olive-300">Terms of service</a></li>
                                <li><a href="hosting-agreement" class="hover:text-olive-700 dark:hover:text-olive-300">Hosting agreement</a></li>
                                <li><a href="aup" class="hover:text-olive-700 dark:hover:text-olive-300">Acceptable use</a></li>
                                <li><a href="cookies" class="hover:text-olive-700 dark:hover:text-olive-300">Cookies</a></li>
                                <li><a href="dpa" class="hover:text-olive-700 dark:hover:text-olive-300">Data processing (DPA)</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Policies</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="refund" class="hover:text-olive-700 dark:hover:text-olive-300">Refund policy</a></li>
                                <li><a href="sla" class="hover:text-olive-700 dark:hover:text-olive-300">SLA</a></li>
                                <li><a href="security-policy" class="hover:text-olive-700 dark:hover:text-olive-300">Security</a></li>
                                <li><a href="abuse" class="hover:text-olive-700 dark:hover:text-olive-300">Report abuse</a></li>
                                <li><a href="domain-disputes" class="hover:text-olive-700 dark:hover:text-olive-300">Domain disputes</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="pt-6 border-t border-neutral-200 dark:border-dark-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[11px] text-neutral-400">
                        <p>© <?= date('Y') ?> Armorbullet Host. All rights reserved.</p>
                        <p class="flex flex-wrap gap-x-3 gap-y-1">
                            <a href="privacy" class="hover:text-olive-600">Privacy</a>
                            <a href="terms" class="hover:text-olive-600">Terms</a>
                            <a href="cookies" class="hover:text-olive-600">Cookies</a>
                        </p>
                    </div>
                </div>
            </footer>
        </section>
        </div>
    </div>

    <script>
        // Theme toggle/persist: assets/js/ab-theme.js (localStorage ab_theme)

        function updateWidgetClock() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            const timeStr = hours + ':' + minutes + ' ' + ampm;
            const dateStr = now.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });

            ['live-time', 'live-time-m', 'live-time-phone'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = timeStr;
            });
            ['live-date', 'live-date-m', 'live-date-phone'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = dateStr;
            });
        }

        function showToast(message, type = 'info') {
            if (window.AbAlert) {
                if (type === 'success') return AbAlert.success(message);
                if (type === 'error') return AbAlert.error(message);
                return AbAlert.info(message);
            }
            const toastContainer = document.getElementById('toast-container');
            if (!toastContainer) return;
            const toast = document.createElement('div');
            toast.className = 'flex items-center gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-2xl shadow-2xl border text-[11px] sm:text-xs font-semibold tracking-wide transition-all duration-300 transform translate-y-2 opacity-0 mb-2 max-w-[min(100%,24rem)] pointer-events-auto';
            if (type === 'success') {
                toast.className += ' bg-olive-100 border-olive-300 text-olive-950 dark:bg-olive-900 dark:border-olive-800 dark:text-olive-100';
            } else {
                toast.className += ' bg-white border-neutral-200 text-neutral-800 dark:bg-neutral-800 dark:border-neutral-700 dark:text-neutral-100';
            }
            toast.innerHTML = '<span class="w-2 h-2 rounded-full bg-olive-500 animate-ping shrink-0"></span><span class="leading-snug">' + message + '</span>';
            toastContainer.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            });
            setTimeout(() => {
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        function scrollToWorkspaceDetails() {
            const el = document.getElementById('clusters') || document.getElementById('workspace-details');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                showToast('Infrastructure blueprints unlocked.', 'success');
            }
        }

        function moneyUSD(n) {
            return '$' + (Number(n) || 0).toFixed(2);
        }

        function updateCartBadges(count) {
            const n = Number(count) || 0;
            const badge = document.getElementById('nav-cart-badge');
            const heroCount = document.getElementById('hero-cart-count');
            if (badge) {
                badge.textContent = String(n);
                badge.classList.toggle('hidden', n < 1);
                badge.classList.toggle('flex', n > 0);
            }
            if (heroCount) heroCount.textContent = String(n);
        }

        function refreshCartCount() {
            fetch('api/cart', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(d => { if (d && d.ok) updateCartBadges(d.count); })
                .catch(() => {});
        }

        function renderHeroDomainRow(row, highlight) {
            const li = document.createElement('li');
            li.className = 'px-3 sm:px-4 py-3 flex flex-wrap items-center justify-between gap-2' +
                (highlight ? ' bg-olive-50/80 dark:bg-olive-900/20' : '');
            const left = document.createElement('div');
            left.className = 'min-w-0';
            left.innerHTML = '<p class="font-semibold text-sm text-neutral-900 dark:text-white truncate">' +
                row.domain +
                (row.premium ? ' <span class="text-[10px] uppercase tracking-wider text-amber-600 font-bold">Premium</span>' : '') +
                (row.exact ? ' <span class="text-[10px] uppercase tracking-wider text-olive-600 dark:text-olive-300 font-bold">Exact</span>' : '') +
                '</p><p class="text-[11px] ' + (row.available ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-400') + '">' +
                (row.available ? 'Available' : 'Taken') + '</p>';
            const right = document.createElement('div');
            right.className = 'flex items-center gap-3 shrink-0';
            if (row.available) {
                right.innerHTML = '<span class="font-mono text-sm font-bold text-neutral-800 dark:text-neutral-200">' + moneyUSD(row.price) +
                    '<span class="text-[10px] font-sans font-semibold text-neutral-400">/yr</span></span>';
                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 text-[10px] font-bold uppercase tracking-wider px-3 py-2 hover:opacity-90';
                addBtn.textContent = 'Add to cart';
                addBtn.onclick = function () { addDomainToCart(row, addBtn); };
                right.appendChild(addBtn);
            } else {
                right.innerHTML = '<span class="text-[11px] font-semibold text-neutral-400">Unavailable</span>';
            }
            li.appendChild(left);
            li.appendChild(right);
            return li;
        }

        function searchHeroDomain(e) {
            if (e && e.preventDefault) e.preventDefault();
            const input = document.getElementById('hero-domain-input');
            const btn = document.getElementById('hero-domain-btn-label');
            const panel = document.getElementById('hero-domain-results');
            const exactList = document.getElementById('hero-domain-exact');
            const moreList = document.getElementById('hero-domain-more');
            const moreWrap = document.getElementById('hero-domain-more-wrap');
            if (!input || !exactList || !moreList) return false;
            const q = (input.value || '').trim();
            if (q.length < 2) {
                showToast('Enter at least 2 characters.', 'error');
                input.focus();
                return false;
            }
            if (btn) btn.textContent = 'Searching…';
            try {
                document.getElementById('domain-search')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (_) {}
            fetch('api/domain-search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (btn) btn.textContent = 'Search';
                    if (!ok || !data.ok) {
                        showToast((data && data.error) || 'Search failed.', 'error');
                        return;
                    }
                    const results = data.results || [];
                    exactList.innerHTML = '';
                    moreList.innerHTML = '';
                    const primary = results.find(r => r.exact) || results[0] || null;
                    const others = results.filter(r => primary && r.domain !== primary.domain);
                    if (primary) exactList.appendChild(renderHeroDomainRow(primary, true));
                    if (others.length) {
                        others.forEach(row => moreList.appendChild(renderHeroDomainRow(row, false)));
                        if (moreWrap) moreWrap.classList.remove('hidden');
                    } else if (moreWrap) {
                        moreWrap.classList.add('hidden');
                    }
                    if (panel) panel.classList.remove('hidden');
                })
                .catch(() => {
                    if (btn) btn.textContent = 'Search';
                    showToast('Network error. Try again.', 'error');
                });
            return false;
        }

        function addDomainToCart(row, btn) {
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Adding…';
            }
            const payload = {
                type: 'domain',
                domain: row.domain,
                price: row.price,
                premium: !!row.premium
            };
            const after = (d) => {
                if (d && d.ok) {
                    updateCartBadges(d.count);
                    if (btn) { btn.textContent = 'Added'; btn.disabled = false; }
                } else {
                    showToast((d && d.error) || 'Could not add to cart', 'error');
                    if (btn) { btn.textContent = 'Add to cart'; btn.disabled = false; }
                }
            };
            if (window.AbCartDrawer && typeof AbCartDrawer.add === 'function') {
                AbCartDrawer.add(payload).then(after);
            } else {
                fetch('api/cart', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                })
                    .then(r => r.json())
                    .then(d => {
                        after(d);
                        if (d && d.ok) showToast(d.message || 'Added to cart', 'success');
                    })
                    .catch(() => {
                        showToast('Network error.', 'error');
                        if (btn) { btn.textContent = 'Add to cart'; btn.disabled = false; }
                    });
            }
        }

        // Init cart badge (drawer also refreshes)
        refreshCartCount();

        function subscribeNewsletter(e) {
            e.preventDefault();
            const form = document.getElementById('newsletter-form');
            const email = document.getElementById('newsletter-email');
            const status = document.getElementById('newsletter-status');
            if (!form || !email || !status) return false;
            status.textContent = 'Saving…';
            fetch('api/newsletter', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email: email.value.trim() })
            })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (ok && data.ok) {
                        status.textContent = data.message || 'You are on the list.';
                        status.className = 'mt-3 text-xs text-olive-700 dark:text-olive-300 min-h-[1rem]';
                        form.reset();
                        showToast('Subscribed to the signal list.', 'success');
                    } else {
                        const err = (data && data.error) ? data.error : 'Could not subscribe.';
                        status.textContent = err;
                        status.className = 'mt-3 text-xs text-red-600 dark:text-red-400 min-h-[1rem]';
                        showToast(err, 'error');
                    }
                })
                .catch(() => {
                    status.textContent = 'Network error. Try again.';
                    status.className = 'mt-3 text-xs text-red-600 dark:text-red-400 min-h-[1rem]';
                    showToast('Network error. Try again.', 'error');
                });
            return false;
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            const btn = document.getElementById('mobile-menu-btn');
            const open = menu.classList.toggle('hidden') === false;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        // Close mobile menu on resize to desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                document.getElementById('mobile-menu')?.classList.add('hidden');
            }
        });

        setInterval(updateWidgetClock, 1000);
        updateWidgetClock();
        if (typeof initTheme === 'function') initTheme();
    </script>
    <?php
    // Guests + logged-in can use cart; checkout requires login
    require_once __DIR__ . '/includes/auth.php';
    ab_session_start();
    $ab_cart_api = 'api/cart';
    $ab_cart_page = 'cart';
    $ab_cart_asset = '';
    if (ab_customer_logged_in() && ab_customer()) {
        $ab_cart_checkout = 'account/billing?from=cart';
        $ab_cart_checkout_label = 'Checkout';
        $ab_cart_page = 'account/cart';
    } else {
        $ab_cart_checkout = 'auth/login?redirect=' . rawurlencode('/hosting/account/cart');
        $ab_cart_checkout_label = 'Sign in to checkout';
    }
    require __DIR__ . '/includes/ab_cart_drawer.php';

    require_once __DIR__ . '/includes/announcements.php';
    $ab_announcement = ab_announcement_active();
    ?>
    <?php if ($ab_announcement): ?>
    <div id="ab-announce-backdrop" class="fixed inset-0 bg-black/60 z-[90] opacity-0 pointer-events-none transition-opacity duration-300"></div>
    <div id="ab-announce-modal" class="fixed inset-0 z-[91] flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-300">
        <div class="w-full max-w-md bg-white dark:bg-dark-card rounded-[10px] shadow-2xl overflow-hidden">
            <?php if (!empty($ab_announcement['image_url'])): ?>
            <img src="<?= htmlspecialchars((string) $ab_announcement['image_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full max-h-56 object-cover">
            <?php endif; ?>
            <div class="p-5 sm:p-6 relative">
                <button type="button" onclick="abCloseAnnouncement()" aria-label="Close" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-neutral-100 dark:bg-dark flex items-center justify-center text-neutral-500 hover:bg-neutral-200 dark:hover:bg-white/10">✕</button>
                <h3 class="font-fancy font-extrabold text-xl text-neutral-900 dark:text-white mb-2 pr-8"><?= htmlspecialchars((string) $ab_announcement['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if (!empty($ab_announcement['body'])): ?>
                <p class="text-sm text-neutral-500 dark:text-neutral-400 leading-relaxed mb-4"><?= nl2br(htmlspecialchars((string) $ab_announcement['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php endif; ?>
                <?php if (!empty($ab_announcement['link_url'])): ?>
                <a href="<?= htmlspecialchars((string) $ab_announcement['link_url'], ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-2 bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-[5px] hover:opacity-90">
                    <?= htmlspecialchars((string) ($ab_announcement['link_label'] ?: 'Learn more'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var id = <?= (int) $ab_announcement['id'] ?>;
            var storageKey = 'ab_announcement_dismissed_' + id;
            try {
                if (localStorage.getItem(storageKey)) return;
            } catch (e) {}
            var backdrop = document.getElementById('ab-announce-backdrop');
            var modal = document.getElementById('ab-announce-modal');
            window.abCloseAnnouncement = function () {
                backdrop.classList.add('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-0', 'pointer-events-none');
                try { localStorage.setItem(storageKey, '1'); } catch (e) {}
            };
            backdrop.addEventListener('click', window.abCloseAnnouncement);
            setTimeout(function () {
                backdrop.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.remove('opacity-0', 'pointer-events-none');
            }, 600);
        })();
    </script>
    <?php endif; ?>
</body>
</html>
