<?php
/**
 * Admin — general settings (settings table; non-secret only).
 */
declare(strict_types=1);
$ab_admin_page = 'system-general';
$ab_admin_title = 'General settings';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/settings.php';
ab_require_admin();
ab_require_permission('system.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('system.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_set_settings([
            'site_tagline' => trim((string) ($_POST['site_tagline'] ?? '')),
            'support_email' => trim((string) ($_POST['support_email'] ?? '')),
            'currency' => strtoupper(trim((string) ($_POST['currency'] ?? 'USD'))),
            'checkout_enabled' => !empty($_POST['checkout_enabled']) ? '1' : '0',
        ]);
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'settings_update', 'settings', 'general', 'Updated general settings');
        ab_flash('success', 'General settings saved.');
    }
    header('Location: system-general');
    exit;
}

$s = ab_get_settings(['site_tagline', 'support_email', 'currency', 'checkout_enabled']);
require __DIR__ . '/_layout_start.php';
?>

<div class="max-w-2xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-6">
    <form method="post" class="space-y-5">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Site tagline</label>
            <input name="site_tagline" value="<?= ab_h($s['site_tagline'] ?: 'Secure, fast hosting powered by ArmorBullet') ?>"
                class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Support email</label>
            <input type="email" name="support_email" value="<?= ab_h($s['support_email'] ?: 'support@armorbullet.host') ?>"
                class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Default currency</label>
            <input name="currency" maxlength="3" value="<?= ab_h($s['currency'] ?: 'USD') ?>"
                class="w-32 bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm uppercase focus:outline-none focus:border-olive-400">
        </div>
        <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
            <input type="checkbox" name="checkout_enabled" value="1" <?= $s['checkout_enabled'] !== '0' ? 'checked' : '' ?> class="accent-olive-500">
            Checkout enabled site-wide
        </label>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-5 py-2.5 rounded-[5px] hover:opacity-90">Save</button>
    </form>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
