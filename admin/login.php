<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

if (ab_admin_logged_in()) {
    header('Location: index');
    exit;
}

$error = '';
$clientIp = ab_client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (ab_is_ip_blocked($clientIp)) {
        $error = 'Too many failed attempts from this network. Try again later.';
    } elseif (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        try {
            $stmt = ab_db()->prepare('SELECT id, email, password_hash, name, role, is_active FROM admins WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            if ($admin && !(int) ($admin['is_active'] ?? 1)) {
                $error = 'This admin account is deactivated.';
                ab_record_login('admin', (int) $admin['id'], $email, false, 'deactivated');
            } elseif ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'] ?: 'super_admin';
                ab_db()->prepare('UPDATE admins SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?')
                    ->execute([$clientIp, (int) $admin['id']]);
                ab_record_login('admin', (int) $admin['id'], $email, true);
                ab_log_activity((int) $admin['id'], (string) $admin['name'], 'login', 'admin', $admin['id'], 'Signed in');
                header('Location: index');
                exit;
            } else {
                $error = 'Invalid email or password.';
                ab_record_login('admin', $admin['id'] ?? null, $email, false, 'bad_credentials');
            }
        } catch (Throwable $e) {
            $error = 'Database error. Is MySQL running and schema imported?';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title>Admin login — ArmorBullet Host</title>
    <?php ab_alert_assets(); ?>
    <?php ab_theme_assets(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php ab_fonts_link(); ?>
    <script>tailwind.config={theme:{extend:{fontFamily:{fancy:['Violet Sans','system-ui','sans-serif'],sans:['Violet Sans','system-ui','sans-serif']},colors:{olive:{100:'#e6e9de',300:'#abb295',800:'#2c3022',900:'#1d2016',950:'#0f110c'},dark:{DEFAULT:'#0B0C0A',surface:'#121410',border:'#1E221A'}}}}}</script>
</head>
<body class="min-h-screen bg-dark text-neutral-100 font-sans flex items-center justify-center p-4">
    <div class="w-full max-w-md border border-dark-border bg-dark-surface p-8">
        <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-olive-300 mb-2">ArmorBullet Host</p>
        <h1 class="font-fancy font-extrabold text-2xl tracking-tight mb-6">Admin login</h1>
        <?php if ($error): ab_alert_boot('error', $error, 'Login failed'); endif; ?>
        <form method="post" class="space-y-4">
            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Email</label>
                <input type="email" name="email" required autocomplete="username"
                    class="w-full bg-dark border border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-300"
                    value="<?= ab_h($_POST['email'] ?? '') ?>">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Password</label>
                <input type="password" name="password" required autocomplete="current-password"
                    class="w-full bg-dark border border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:border-olive-300">
            </div>
            <button type="submit" class="w-full bg-olive-100 text-olive-950 font-bold text-sm py-3 hover:bg-white transition-colors">
                Sign in
            </button>
        </form>
        <p class="mt-6 text-[11px] text-neutral-500">Default: admin@armorbullet.host / ChangeMeNow!</p>
        <p class="mt-2"><a href="<?= ab_h(ab_base_path() . '/') ?>" class="text-[11px] text-olive-300 hover:underline">← Back to site</a></p>
    </div>
</body>
</html>
