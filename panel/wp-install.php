<?php
/**
 * One-click WordPress install — panel entry (outside account/).
 * GET/POST: id=service_id
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/wordpress.php';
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
$serviceId = (int) ($_GET['id'] ?? $_POST['service_id'] ?? 0);
$error = '';
$done = null;

if ($serviceId < 1) {
    ab_flash('error', 'Missing project.');
    header('Location: ' . ab_account_url('hosting'));
    exit;
}

$project = ab_project_get($serviceId, $cid);
if (!$project) {
    ab_flash('error', 'Project not found.');
    header('Location: ' . ab_account_url('hosting'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Invalid session.';
    } else {
        set_time_limit(300);
        $done = ab_wp_install($serviceId, $cid, [
            'title' => trim((string) ($_POST['title'] ?? 'My Site')),
            'admin_user' => trim((string) ($_POST['admin_user'] ?? 'admin')),
            'admin_email' => trim((string) ($_POST['admin_email'] ?? (string) $customer['email'])),
            'admin_pass' => (string) ($_POST['admin_pass'] ?? ''),
            'force' => !empty($_POST['force']),
        ]);
        if (!empty($done['ok']) && ($done['error'] ?? '') !== 'already_installed') {
            ab_flash('success', 'WordPress installed. Use one-click login below.');
            header('Location: wp?id=' . $serviceId);
            exit;
        }
        if (!empty($done['ok']) && ($done['error'] ?? '') === 'already_installed') {
            ab_flash('info', 'WordPress is already installed.');
            header('Location: wp?id=' . $serviceId);
            exit;
        }
        $error = $done['error'] ?? 'Install failed';
    }
}

$meta = $project['meta'] ?? [];
$already = ab_wp_is_installed_meta($meta);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install WordPress</title>
    <?php ab_theme_boot(); ab_fonts_link(); ab_alert_assets('../'); ab_theme_assets('../'); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{fancy:['Violet Sans','system-ui','sans-serif']},colors:{olive:{100:'#e6e9de',400:'#868f6d',300:'#abb295'},dark:{DEFAULT:'#0B0C0A',surface:'#121410',card:'#161a12',border:'#1E221A'}}}}}</script>
</head>
<body class="min-h-screen bg-dark text-neutral-100 font-sans">
    <header class="border-b border-dark-border bg-dark-surface px-4 py-3 flex justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-olive-400">WordPress</p>
            <h1 class="font-fancy font-extrabold text-lg">One-click install</h1>
        </div>
        <a href="../account/hosting" class="text-[11px] font-bold uppercase tracking-wider px-3 py-2 border border-dark-border rounded-[5px]">← Hosting</a>
    </header>
    <main class="max-w-lg mx-auto px-4 py-8">
        <?php if ($error !== ''): ?>
        <div class="mb-4 p-3 rounded-[5px] border border-red-900/50 bg-red-950/30 text-sm text-red-200"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($already): ?>
        <div class="mb-4 p-3 rounded-[5px] border border-emerald-900/40 bg-emerald-950/20 text-sm text-emerald-200">
            WordPress is already on this site.
            <a href="wp?id=<?= $serviceId ?>" class="font-bold underline">Manage / login →</a>
        </div>
        <?php endif; ?>
        <form method="post" class="space-y-4 bg-dark-card border border-dark-border rounded-[5px] p-5">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(ab_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="service_id" value="<?= $serviceId ?>">
            <div>
                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Site title</label>
                <input name="title" value="My Site" class="mt-1 w-full bg-dark border border-dark-border rounded-[5px] px-3 py-2.5 text-sm" required>
            </div>
            <div>
                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Admin username</label>
                <input name="admin_user" value="admin" class="mt-1 w-full bg-dark border border-dark-border rounded-[5px] px-3 py-2.5 text-sm" required>
            </div>
            <div>
                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Admin email</label>
                <input name="admin_email" type="email" value="<?= htmlspecialchars((string) $customer['email'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full bg-dark border border-dark-border rounded-[5px] px-3 py-2.5 text-sm" required>
            </div>
            <div>
                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Admin password <span class="text-neutral-600 normal-case">(blank = auto)</span></label>
                <input name="admin_pass" type="text" class="mt-1 w-full bg-dark border border-dark-border rounded-[5px] px-3 py-2.5 text-sm" placeholder="Auto-generate">
            </div>
            <?php if ($already): ?>
            <label class="flex items-center gap-2 text-xs text-neutral-400">
                <input type="checkbox" name="force" value="1"> Reinstall (overwrites files — careful)
            </label>
            <?php endif; ?>
            <button type="submit" class="w-full bg-olive-100 text-olive-950 font-bold text-xs uppercase tracking-wider py-3 rounded-[5px] hover:bg-white">
                Install WordPress
            </button>
            <p class="text-[11px] text-neutral-500">Uses this site’s database. May take 1–2 minutes. After install you get Hostinger/cPanel-style one-click admin login.</p>
        </form>
    </main>
</body>
</html>
