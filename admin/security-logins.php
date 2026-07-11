<?php
/**
 * Admin — login history (admin + customer).
 */
declare(strict_types=1);
$ab_admin_page = 'security-logins';
$ab_admin_title = 'Login history';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/security.php';
ab_require_admin();
ab_require_permission('security.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'block_ip') {
    ab_require_permission('security.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $ip = trim((string) ($_POST['ip'] ?? ''));
        if (ab_block_ip($ip, 'Blocked from login history', ab_current_admin_id())) {
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'ip_block', 'ip', $ip, 'Blocked IP ' . $ip);
            ab_flash('success', 'IP ' . $ip . ' blocked.');
        } else {
            ab_flash('error', 'Invalid IP address.');
        }
    }
    header('Location: security-logins');
    exit;
}

$actorFilter = trim((string) ($_GET['actor_type'] ?? ''));
$rows = ab_login_history(200, in_array($actorFilter, ['admin', 'customer'], true) ? $actorFilter : null);
require __DIR__ . '/_layout_start.php';
?>

<form method="get" class="mb-4 flex flex-wrap gap-2">
    <select name="actor_type" class="rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card">
        <option value="">All accounts</option>
        <option value="admin" <?= $actorFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
        <option value="customer" <?= $actorFilter === 'customer' ? 'selected' : '' ?>>Customer</option>
    </select>
    <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Filter</button>
</form>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[760px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">When</th>
                <th class="p-3">Account</th>
                <th class="p-3">Email</th>
                <th class="p-3">IP</th>
                <th class="p-3">Result</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="6" class="p-6 text-neutral-400">No login attempts recorded yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted whitespace-nowrap"><?= ab_h((string) $r['created_at']) ?></td>
                <td class="p-3 text-xs uppercase font-bold text-neutral-600 dark:text-neutral-300"><?= ab_h((string) $r['actor_type']) ?></td>
                <td class="p-3 text-xs font-mono text-neutral-900 dark:text-white"><?= ab_h((string) ($r['email'] ?? '')) ?></td>
                <td class="p-3 text-xs font-mono text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($r['ip'] ?? '')) ?></td>
                <td class="p-3 text-xs font-bold <?= (int) $r['success'] === 1 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' ?>">
                    <?= (int) $r['success'] === 1 ? 'Success' : 'Failed' . (!empty($r['reason']) ? ' (' . ab_h((string) $r['reason']) . ')' : '') ?>
                </td>
                <td class="p-3 text-right">
                    <?php if (ab_admin_can('security.manage') && (int) $r['success'] === 0 && !empty($r['ip'])): ?>
                    <form method="post" onsubmit="return confirm('Block IP <?= ab_h((string) $r['ip']) ?>?');">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="block_ip">
                        <input type="hidden" name="ip" value="<?= ab_h((string) $r['ip']) ?>">
                        <button type="submit" class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Block IP</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
