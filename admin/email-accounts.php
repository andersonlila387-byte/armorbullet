<?php
/**
 * Admin — email accounts (tracked mailbox records; see database/migrate_admin_system.sql).
 * This is an admin-managed record of mailboxes, not a live mail-server API integration.
 */
declare(strict_types=1);
$ab_admin_page = 'email-accounts';
$ab_admin_title = 'Email accounts';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('services.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('services.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create') {
            $customerId = (int) ($_POST['customer_id'] ?? 0);
            $address = strtolower(trim((string) ($_POST['address'] ?? '')));
            $quota = max(1, (int) ($_POST['quota_mb'] ?? 1024));
            if ($customerId > 0 && filter_var($address, FILTER_VALIDATE_EMAIL)) {
                try {
                    ab_db()->prepare('INSERT INTO email_accounts (customer_id, address, quota_mb) VALUES (?,?,?)')
                        ->execute([$customerId, $address, $quota]);
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'email_account_create', 'email_account', $address, 'Created mailbox ' . $address);
                    ab_flash('success', 'Mailbox ' . $address . ' added.');
                } catch (Throwable $e) {
                    ab_flash('error', 'Could not add mailbox (may already exist).');
                }
            } else {
                ab_flash('error', 'Valid customer and email address are required.');
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            ab_db()->prepare("UPDATE email_accounts SET status = IF(status='active','suspended','active') WHERE id = ?")->execute([$id]);
            ab_flash('success', 'Mailbox updated.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            ab_db()->prepare('DELETE FROM email_accounts WHERE id = ?')->execute([$id]);
            ab_flash('success', 'Mailbox deleted.');
        }
    }
    header('Location: email-accounts');
    exit;
}

try {
    $accounts = ab_db()->query(
        "SELECT e.*, c.name AS customer_name, c.email AS customer_email
         FROM email_accounts e LEFT JOIN customers c ON c.id = e.customer_id
         ORDER BY e.id DESC LIMIT 200"
    )->fetchAll();
} catch (Throwable $e) {
    $accounts = [];
}
try {
    $customers = ab_db()->query('SELECT id, name, email FROM customers ORDER BY name ASC LIMIT 500')->fetchAll();
} catch (Throwable $e) {
    $customers = [];
}
require __DIR__ . '/_layout_start.php';
?>

<?php if (ab_admin_can('services.manage')): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Add mailbox</p>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Customer</label>
            <select name="customer_id" required class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
                <option value="">Select…</option>
                <?php foreach ($customers as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= ab_h((string) $c['name']) ?> (<?= ab_h((string) $c['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Address</label>
            <input type="email" name="address" required placeholder="name@customerdomain.com" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm font-mono">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Quota (MB)</label>
            <input type="number" name="quota_mb" value="1024" min="1" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Add</button>
    </form>
</div>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[640px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr><th class="p-3">Address</th><th class="p-3">Customer</th><th class="p-3">Quota</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th></tr>
        </thead>
        <tbody>
            <?php if ($accounts === []): ?>
            <tr><td colspan="5" class="p-6 text-neutral-400">No mailboxes tracked yet.</td></tr>
            <?php else: foreach ($accounts as $a): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h((string) $a['address']) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($a['customer_email'] ?? '')) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $a['quota_mb'] ?> MB</td>
                <td class="p-3 text-xs uppercase font-bold <?= $a['status'] === 'active' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' ?>"><?= ab_h((string) $a['status']) ?></td>
                <td class="p-3 text-right">
                    <?php if (ab_admin_can('services.manage')): ?>
                    <div class="flex justify-end gap-2">
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline"><?= $a['status'] === 'active' ? 'Suspend' : 'Activate' ?></button></form>
                        <form method="post" onsubmit="return confirm('Delete this mailbox record?');"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Delete</button></form>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
