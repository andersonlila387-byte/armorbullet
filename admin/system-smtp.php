<?php
/**
 * Admin — SMTP / email settings. Non-secret fields (from/reply-to/port/secure)
 * and secrets (host/user/pass) all live in config/config.php['mail'] — edited
 * here via the same safe merge-write used by system-payment.php (blank fields
 * are never overwritten, see includes/config_writer.php).
 */
declare(strict_types=1);
$ab_admin_page = 'system-smtp';
$ab_admin_title = 'SMTP / Email';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/config_writer.php';
ab_require_admin();
ab_require_permission('system.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('system.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        if (!ab_config_is_writable()) {
            ab_flash('error', 'config/config.php is not writable by the web server.');
        } else {
            $patch = [
                'from' => trim((string) ($_POST['from'] ?? '')),
                'from_name' => trim((string) ($_POST['from_name'] ?? '')),
                'reply_to' => trim((string) ($_POST['reply_to'] ?? '')),
                'smtp_host' => trim((string) ($_POST['smtp_host'] ?? '')),
                'smtp_port' => trim((string) ($_POST['smtp_port'] ?? '')),
                'smtp_user' => trim((string) ($_POST['smtp_user'] ?? '')),
                'smtp_pass' => trim((string) ($_POST['smtp_pass'] ?? '')),
                'smtp_secure' => trim((string) ($_POST['smtp_secure'] ?? '')),
                // Booleans always persist (never blank-stripped) so "off" actually saves.
                'login_alerts' => !empty($_POST['login_alerts']),
                'debug' => !empty($_POST['debug']),
            ];
            ab_config_update(['mail' => $patch]);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'settings_update', 'settings', 'smtp', 'Updated SMTP settings');
            ab_flash('success', 'SMTP settings saved.');
        }
    }
    header('Location: system-smtp');
    exit;
}

$mail = ab_config()['mail'] ?? [];
$writable = ab_config_is_writable();
require __DIR__ . '/_layout_start.php';
?>

<?php if (!$writable): ?>
<div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-[5px] p-4 mb-4 text-sm text-amber-800 dark:text-amber-300">
    <code>config/config.php</code> is not writable by the web server — fields below are read-only.
</div>
<?php endif; ?>

<div class="max-w-2xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-6">
    <form method="post" class="space-y-5">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">From address</label>
                <input name="from" value="<?= ab_h((string) ($mail['from'] ?? '')) ?>" placeholder="noreply@yourdomain.com" <?= $writable ? '' : 'disabled' ?>
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">From name</label>
                <input name="from_name" value="<?= ab_h((string) ($mail['from_name'] ?? '')) ?>" <?= $writable ? '' : 'disabled' ?>
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Reply-to</label>
                <input name="reply_to" value="<?= ab_h((string) ($mail['reply_to'] ?? '')) ?>" placeholder="support@yourdomain.com" <?= $writable ? '' : 'disabled' ?>
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
            </div>
        </div>

        <div class="border-t border-neutral-100 dark:border-dark-border pt-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">SMTP server (PHPMailer)</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">SMTP host</label>
                    <input name="smtp_host" placeholder="<?= ((string) ($mail['smtp_host'] ?? '')) !== '' ? ab_h(ab_config_masked((string) $mail['smtp_host'])) : 'e.g. mail.yourdomain.com' ?>" <?= $writable ? '' : 'disabled' ?>
                        class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Port</label>
                    <input name="smtp_port" type="number" value="<?= ab_h((string) ($mail['smtp_port'] ?? '587')) ?>" <?= $writable ? '' : 'disabled' ?>
                        class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">SMTP user</label>
                    <input name="smtp_user" placeholder="<?= ((string) ($mail['smtp_user'] ?? '')) !== '' ? ab_h(ab_config_masked((string) $mail['smtp_user'])) : 'Not set' ?>" <?= $writable ? '' : 'disabled' ?>
                        class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">SMTP password</label>
                    <input name="smtp_pass" type="password" placeholder="<?= ((string) ($mail['smtp_pass'] ?? '')) !== '' ? '•••••••• (unchanged if left blank)' : 'Not set' ?>" <?= $writable ? '' : 'disabled' ?>
                        class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Encryption</label>
                    <select name="smtp_secure" <?= $writable ? '' : 'disabled' ?> class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm">
                        <?php foreach (['tls', 'ssl', 'none'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= ($mail['smtp_secure'] ?? 'tls') === $opt ? 'selected' : '' ?>><?= strtoupper($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-6 pt-2">
            <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                <input type="checkbox" name="login_alerts" value="1" <?= !empty($mail['login_alerts']) ? 'checked' : '' ?> <?= $writable ? '' : 'disabled' ?> class="accent-olive-500">
                Email security alert on every customer login
            </label>
            <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                <input type="checkbox" name="debug" value="1" <?= !empty($mail['debug']) ? 'checked' : '' ?> <?= $writable ? '' : 'disabled' ?> class="accent-olive-500">
                Debug mode (log every send attempt; without SMTP host, writes to storage/mail/)
            </label>
        </div>

        <?php if ($writable): ?>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-5 py-2.5 rounded-[5px] hover:opacity-90">Save</button>
        <p class="text-[11px] text-neutral-400 dark:text-dark-muted">SMTP host/user/password: leave blank to keep the current value.</p>
        <?php endif; ?>
    </form>
</div>

<div class="max-w-2xl mt-4 text-[11px] text-neutral-400 dark:text-dark-muted">
    Test delivery from the command line: <code class="font-mono">php tools/test_mail.php you@email.com all</code>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
