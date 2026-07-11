<?php
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var list<string> $errors */
$pageTitle = $pageTitle ?? 'Account';
$pageSubtitle = $pageSubtitle ?? 'ArmorBullet Host';
$errors = $errors ?? [];
$flash = ab_take_flash();
require_once dirname(__DIR__) . '/includes/ab_alert.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';
require_once dirname(__DIR__) . '/includes/fonts.php';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title><?= ab_h($pageTitle) ?> — Armorbullet Host</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="../logo/favicon.png" type="image/png">
    <?php ab_fonts_link(); ?>
    <?php ab_alert_assets('../'); ?>
    <?php ab_theme_assets('../'); ?>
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
                            50: '#f5f6f2', 100: '#e6e9de', 200: '#ced3be', 300: '#abb295',
                            400: '#868f6d', 500: '#68714f', 600: '#51593c', 700: '#3f4430',
                            800: '#2c3022', 900: '#1d2016', 950: '#0f110c',
                        },
                        dark: { DEFAULT: '#0B0C0A', surface: '#121410', border: '#1E221A' }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Violet Sans', system-ui, sans-serif; }
        .font-fancy { font-family: 'Violet Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-dark text-neutral-100 font-sans antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <!-- Visual panel -->
        <aside class="relative hidden lg:flex flex-col justify-between p-10 xl:p-14 overflow-hidden border-r border-dark-border">
            <img src="../images/servers.jpg" alt="" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-tr from-olive-950 via-olive-950/85 to-olive-900/40"></div>
            <div class="relative z-10">
                <a href="../" class="inline-flex items-center gap-3 hover:opacity-90 transition-opacity">
                    <img src="../logo/logo.png" alt="Armorbullet" class="h-10 w-auto object-contain">
                </a>
            </div>
            <div class="relative z-10 max-w-md">
                <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-olive-300 mb-4">ArmorBullet Host</p>
                <h2 class="font-fancy font-light text-4xl xl:text-5xl text-white tracking-tighter leading-[0.95]">
                    Deploy with
                    <span class="block font-extrabold text-olive-200">armor</span>
                </h2>
                <p class="mt-5 text-sm text-olive-100/70 leading-relaxed">
                    Secure your stack, pick a plan, and ship. Your account keeps billing, services, and support in one place.
                </p>
            </div>
            <p class="relative z-10 text-[11px] text-olive-300/60">© <?= date('Y') ?> Armorbullet Host</p>
        </aside>

        <!-- Form panel -->
        <main class="flex flex-col min-h-screen bg-dark">
            <header class="flex items-center justify-between px-5 sm:px-8 py-5 border-b border-dark-border lg:border-0">
                <a href="../" class="lg:hidden">
                    <img src="../logo/logo.png" alt="Armorbullet" class="h-8 w-auto object-contain">
                </a>
                <a href="../" class="text-[11px] font-bold uppercase tracking-wider text-neutral-400 hover:text-olive-300 transition-colors ml-auto">
                    ← Back to site
                </a>
            </header>

            <div class="flex-1 flex items-center justify-center px-5 sm:px-8 py-10">
                <div class="w-full max-w-md">
                    <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-400 mb-2"><?= ab_h($pageSubtitle) ?></p>
                    <h1 class="font-fancy font-extrabold text-3xl sm:text-4xl text-white tracking-tight leading-tight mb-2">
                        <?= ab_h($pageTitle) ?>
                    </h1>
                    <?php
                    // Custom SweetAlert-style popups (errors + flash)
                    ab_alert_errors($errors, 'Could not continue');
                    ab_alert_flash($flash);
                    ?>
