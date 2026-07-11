<?php
/**
 * Admin — company information (settings table).
 */
declare(strict_types=1);
$ab_admin_page = 'system-company';
$ab_admin_title = 'Company information';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/settings.php';
ab_require_admin();
ab_require_permission('system.view');

$keys = ['company_name', 'company_legal_name', 'company_address', 'company_phone', 'company_email', 'company_reg_no'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('system.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $pairs = [];
        foreach ($keys as $k) {
            $pairs[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        ab_set_settings($pairs);
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'settings_update', 'settings', 'company', 'Updated company information');
        ab_flash('success', 'Company information saved.');
    }
    header('Location: system-company');
    exit;
}

$s = ab_get_settings($keys);
require __DIR__ . '/_layout_start.php';
?>

<div class="max-w-2xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-6">
    <form method="post" class="space-y-5">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Trading name</label>
                <input name="company_name" value="<?= ab_h($s['company_name'] ?: 'Armorbullet Host') ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Legal entity name</label>
                <input name="company_legal_name" value="<?= ab_h($s['company_legal_name']) ?>" placeholder="e.g. Armorbullet Host Ltd."
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Registration number</label>
                <input name="company_reg_no" value="<?= ab_h($s['company_reg_no']) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Phone</label>
                <input name="company_phone" value="<?= ab_h($s['company_phone']) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Contact email</label>
                <input type="email" name="company_email" value="<?= ab_h($s['company_email']) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
            </div>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Registered address</label>
            <textarea name="company_address" rows="3"
                class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400"><?= ab_h($s['company_address']) ?></textarea>
        </div>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-5 py-2.5 rounded-[5px] hover:opacity-90">Save</button>
    </form>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
