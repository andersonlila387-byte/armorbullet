<?php
/**
 * WordPress project panel — install status + one-click auto-login (cPanel/Hostinger style).
 * URL: /panel/wp?id=SERVICE_ID
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/wordpress.php';
require_once dirname(__DIR__) . '/includes/projects.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/ab_alert.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';
require_once dirname(__DIR__) . '/includes/fonts.php';

ab_require_customer();
$customer = ab_customer();
if (!$customer) {
    header('Location: ' . ab_auth_url('login'));
    exit;
}

$cid = (int) $customer['id'];
$serviceId = (int) ($_GET['id'] ?? 0);
$project = $serviceId > 0 ? ab_project_get($serviceId, $cid) : null;
if (!$project) {
    ab_flash('error', 'Project not found.');
    header('Location: ' . ab_account_url('hosting'));
    exit;
}

$meta = $project['meta'];
$installed = ab_wp_is_installed_meta($meta);
$wp = is_array($meta['wordpress'] ?? null) ? $meta['wordpress'] : [];
$error = '';

// One-click login — issue SSO and redirect to wp-admin
if (isset($_GET['auto']) || (isset($_POST['auto_login']) && ab_csrf_check($_POST['csrf'] ?? null))) {
    $login = ab_wp_auto_login_url($serviceId, $cid);
    if (!empty($login['ok']) && !empty($login['url'])) {
        header('Location: ' . $login['url']);
        exit;
    }
    $error = $login['error'] ?? 'Auto-login failed';
}

$adminUrl = ab_wp_admin_url($project, $meta);
$pass = ab_wp_admin_password_reveal($meta);
$domain = (string) ($project['domain'] ?? '');
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>WordPress — <?= htmlspecialchars((string) $project['display_name'], ENT_QUOTES, 'UTF-8') ?></title>
    <?php ab_theme_boot(); ab_fonts_link(); ab_alert_assets('../'); ab_theme_assets('../'); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{fancy:['Violet Sans','system-ui','sans-serif']},colors:{olive:{100:'#e6e9de',300:'#abb295',400:'#868f6d'},dark:{DEFAULT:'#0B0C0A',surface:'#121410',card:'#161a12',border:'#1E221A'}}}}}</script>
</head>
<body class="min-h-screen bg-dark text-neutral-100 font-sans">
    <header class="border-b border-dark-border bg-dark-surface px-4 py-3 flex flex-wrap justify-between gap-3 items-center">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-olive-400">WordPress</p>
            <h1 class="font-fancy font-extrabold text-lg"><?= htmlspecialchars((string) $project['display_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
        <div class="flex gap-2 text-[11px]">
            <a href="../account/hosting" class="px-3 py-2 border border-dark-border rounded-[5px] font-bold uppercase tracking-wider">← Hosting</a>
            <a href="../account/project?id=<?= $serviceId ?>" class="px-3 py-2 border border-dark-border rounded-[5px] font-bold uppercase tracking-wider">Project</a>
            <a href="fm-open?id=<?= $serviceId ?>" class="px-3 py-2 border border-dark-border rounded-[5px] font-bold uppercase tracking-wider">Files</a>
        </div>
    </header>

    <main class="max-w-lg mx-auto px-4 py-8 space-y-4">
        <?php if ($error !== ''): ?>
        <div class="p-3 rounded-[5px] border border-red-900/50 bg-red-950/30 text-sm text-red-200"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!$installed): ?>
        <div class="bg-dark-card border border-dark-border rounded-[5px] p-6 text-center">
            <p class="font-bold text-lg mb-2">WordPress not installed</p>
            <p class="text-sm text-neutral-400 mb-4">Install with one click — we configure the database and admin for you.</p>
            <a href="wp-install?id=<?= $serviceId ?>" class="inline-block bg-olive-100 text-olive-950 font-bold text-xs uppercase tracking-wider px-5 py-3 rounded-[5px]">Install WordPress</a>
        </div>
        <?php else: ?>

        <div class="bg-dark-card border border-dark-border rounded-[5px] p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Installed</span>
                <?php if ($domain !== ''): ?>
                <a href="https://<?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-[12px] text-olive-300 font-semibold hover:underline"><?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?> ↗</a>
                <?php endif; ?>
            </div>
            <p class="text-sm text-neutral-400">Admin: <code class="text-neutral-200"><?= htmlspecialchars((string) ($wp['admin_user'] ?? 'admin'), ENT_QUOTES, 'UTF-8') ?></code></p>
            <?php if ($pass): ?>
            <p class="text-sm text-neutral-400">Password: <code class="text-neutral-200 break-all"><?= htmlspecialchars($pass, ENT_QUOTES, 'UTF-8') ?></code></p>
            <?php endif; ?>
            <?php if (!empty($wp['admin_email'])): ?>
            <p class="text-sm text-neutral-400">Email: <?= htmlspecialchars((string) $wp['admin_email'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>

        <!-- Hostinger / cPanel style one-click login -->
        <div class="bg-gradient-to-br from-olive-900/40 to-dark-card border border-olive-800/40 rounded-[5px] p-5">
            <p class="text-[10px] font-bold uppercase tracking-widest text-olive-300 mb-1">One-click admin</p>
            <h2 class="font-fancy font-bold text-lg mb-2">Login to WordPress</h2>
            <p class="text-[13px] text-neutral-400 mb-4 leading-relaxed">
                Opens wp-admin signed in as your admin user — same idea as Hostinger and cPanel.
                Link is valid for about <strong class="text-neutral-300">2 minutes</strong> and works once.
            </p>
            <form method="post" class="space-y-2">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(ab_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" name="auto_login" value="1"
                    class="w-full bg-olive-100 text-olive-950 font-bold text-xs uppercase tracking-wider py-3.5 rounded-[5px] hover:bg-white">
                    Login to WordPress →
                </button>
            </form>
            <?php if ($adminUrl !== ''): ?>
            <a href="<?= htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                class="block text-center mt-3 text-[12px] text-neutral-500 hover:text-olive-300">Open wp-admin without auto-login</a>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap gap-2 text-[11px]">
            <a href="wp-install?id=<?= $serviceId ?>" class="px-3 py-2 border border-dark-border rounded-[5px] font-bold uppercase tracking-wider text-neutral-400">Reinstall options</a>
            <a href="fm-open?id=<?= $serviceId ?>" class="px-3 py-2 border border-dark-border rounded-[5px] font-bold uppercase tracking-wider text-neutral-400">Files</a>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
