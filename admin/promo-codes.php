<?php
/**
 * Admin — promo / coupon codes.
 */
declare(strict_types=1);
$ab_admin_page = 'promo-codes';
$ab_admin_title = 'Promo codes';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/promo.php';
ab_require_admin();
ab_require_permission('plans.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('plans.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create') {
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            $type = (string) ($_POST['type'] ?? 'percent');
            $value = (float) ($_POST['value'] ?? 0);
            $minAmount = (float) ($_POST['min_amount'] ?? 0);
            $maxUses = trim((string) ($_POST['max_uses'] ?? ''));
            $expiresAt = trim((string) ($_POST['expires_at'] ?? ''));
            $notes = trim((string) ($_POST['notes'] ?? ''));
            if ($code === '' || $value <= 0 || !in_array($type, ['percent', 'fixed'], true)) {
                ab_flash('error', 'Code and a positive value are required.');
            } else {
                try {
                    ab_db()->prepare(
                        'INSERT INTO promo_codes (code, type, value, min_amount, max_uses, expires_at, notes, created_by)
                         VALUES (?,?,?,?,?,?,?,?)'
                    )->execute([
                        $code, $type, $value, $minAmount,
                        $maxUses !== '' ? (int) $maxUses : null,
                        $expiresAt !== '' ? $expiresAt : null,
                        $notes !== '' ? $notes : null,
                        ab_current_admin_id(),
                    ]);
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'promo_create', 'promo', $code, 'Created promo code ' . $code);
                    ab_flash('success', 'Promo code "' . $code . '" created.');
                } catch (Throwable $e) {
                    ab_flash('error', 'Could not create (code may already exist).');
                }
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            ab_db()->prepare('UPDATE promo_codes SET is_active = IF(is_active=1,0,1) WHERE id = ?')->execute([$id]);
            ab_flash('success', 'Promo code updated.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            ab_db()->prepare('DELETE FROM promo_codes WHERE id = ?')->execute([$id]);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'promo_delete', 'promo', $id, 'Deleted promo code #' . $id);
            ab_flash('success', 'Promo code deleted.');
        }
    }
    header('Location: promo-codes');
    exit;
}

$promos = ab_promo_list();
require __DIR__ . '/_layout_start.php';
?>

<?php if (ab_admin_can('plans.manage')): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Create promo code</p>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Code</label>
            <input name="code" required placeholder="WELCOME10" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm uppercase font-mono">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Type</label>
            <select name="type" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
                <option value="percent">Percent off</option>
                <option value="fixed">Fixed amount off</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Value</label>
            <input type="number" step="0.01" min="0" name="value" required placeholder="10" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Min order</label>
            <input type="number" step="0.01" min="0" name="min_amount" value="0" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Max uses</label>
            <input type="number" min="1" name="max_uses" placeholder="Unlimited" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Expires</label>
            <input type="date" name="expires_at" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-3 lg:col-span-5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Notes (internal)</label>
            <input name="notes" placeholder="e.g. Black Friday 2026" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Create</button>
    </form>
</div>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[760px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">Code</th>
                <th class="p-3">Discount</th>
                <th class="p-3">Min order</th>
                <th class="p-3">Uses</th>
                <th class="p-3">Expires</th>
                <th class="p-3">Status</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($promos === []): ?>
            <tr><td colspan="7" class="p-6 text-neutral-400">No promo codes yet.</td></tr>
            <?php else: foreach ($promos as $p): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono font-bold text-neutral-900 dark:text-white"><?= ab_h((string) $p['code']) ?></td>
                <td class="p-3 text-xs text-neutral-700 dark:text-neutral-200"><?= $p['type'] === 'percent' ? ab_h((string) $p['value']) . '%' : ab_h(ab_money((float) $p['value'])) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h(ab_money((float) $p['min_amount'])) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $p['used_count'] ?><?= $p['max_uses'] !== null ? ' / ' . (int) $p['max_uses'] : '' ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= !empty($p['expires_at']) ? ab_h(date('M j, Y', strtotime((string) $p['expires_at']))) : 'Never' ?></td>
                <td class="p-3">
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= (int) $p['is_active'] === 1 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted' ?>">
                        <?= (int) $p['is_active'] === 1 ? 'Active' : 'Disabled' ?>
                    </span>
                </td>
                <td class="p-3 text-right">
                    <?php if (ab_admin_can('plans.manage')): ?>
                    <div class="flex justify-end gap-2">
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline"><?= (int) $p['is_active'] === 1 ? 'Disable' : 'Enable' ?></button></form>
                        <form method="post" onsubmit="return confirm('Delete this promo code?');"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
