<?php
/**
 * Admin — IP blocking.
 */
declare(strict_types=1);
$ab_admin_page = 'security-ip';
$ab_admin_title = 'IP blocking';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/security.php';
ab_require_admin();
ab_require_permission('security.view');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('security.manage');
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $ip = trim((string) ($_POST['ip'] ?? ''));
        if ($action === 'block') {
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if (!ab_block_ip($ip, $reason, ab_current_admin_id())) {
                $errors[] = 'Enter a valid IP address.';
            } else {
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'ip_block', 'ip', $ip, 'Blocked IP ' . $ip . ($reason !== '' ? ' — ' . $reason : ''));
                ab_flash('success', 'IP ' . $ip . ' blocked.');
                header('Location: security-ip');
                exit;
            }
        } elseif ($action === 'unblock') {
            ab_unblock_ip($ip);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'ip_unblock', 'ip', $ip, 'Unblocked IP ' . $ip);
            ab_flash('success', 'IP ' . $ip . ' unblocked.');
            header('Location: security-ip');
            exit;
        }
    }
}

$blocks = ab_ip_blocks_list();
require __DIR__ . '/_layout_start.php';
?>
<?php ab_alert_errors($errors, 'Could not block IP'); ?>

<?php if (ab_admin_can('security.manage')): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Block an IP</p>
    <form method="post" class="flex flex-wrap gap-2">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <input type="hidden" name="action" value="block">
        <input name="ip" placeholder="e.g. 203.0.113.4" required
            class="flex-1 min-w-[160px] rounded-[5px] bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm font-mono focus:outline-none focus:border-olive-400">
        <input name="reason" placeholder="Reason (optional)"
            class="flex-1 min-w-[220px] rounded-[5px] bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
        <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Block</button>
    </form>
</div>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[640px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">IP</th>
                <th class="p-3">Reason</th>
                <th class="p-3">Blocked</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($blocks === []): ?>
            <tr><td colspan="4" class="p-6 text-neutral-400">No IPs blocked.</td></tr>
            <?php else: foreach ($blocks as $b): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h((string) $b['ip']) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($b['reason'] ?? '—')) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) $b['created_at']) ?></td>
                <td class="p-3 text-right">
                    <?php if (ab_admin_can('security.manage')): ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="unblock">
                        <input type="hidden" name="ip" value="<?= ab_h((string) $b['ip']) ?>">
                        <button type="submit" class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Unblock</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
