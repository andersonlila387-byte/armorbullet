<?php
declare(strict_types=1);
$ab_admin_page = 'plans';
$ab_admin_title = 'Hosting plans';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid CSRF token.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            ab_db()->prepare('DELETE FROM plans WHERE id = ?')->execute([$id]);
            ab_flash('success', 'Plan deleted.');
        } catch (Throwable $e) {
            ab_flash('error', 'Could not delete (plan may be used by orders). Deactivate instead.');
        }
    }
    header('Location: plans');
    exit;
}

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $id = (int) ($_POST['id'] ?? 0);
        ab_db()->prepare('UPDATE plans SET is_active = IF(is_active=1,0,1) WHERE id = ?')->execute([$id]);
        ab_flash('success', 'Plan visibility updated.');
    }
    header('Location: plans');
    exit;
}

$plans = ab_db()->query(
    'SELECT * FROM plans ORDER BY sort_order ASC, id ASC'
)->fetchAll();
require __DIR__ . '/_layout_start.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <p class="text-sm text-neutral-500 dark:text-dark-muted max-w-xl">
        These plans power the pricing strip on the homepage. Edit prices, features, and order here — the site reads them live from the database.
    </p>
    <a href="<?= ab_h(ab_base_path() . '/#pricing') ?>" target="_blank" rel="noopener" class="text-olive-700 dark:text-olive-300 hover:underline text-xs font-bold uppercase shrink-0">View on site</a>
</div>

<div class="mb-4">
    <a href="plan-edit" class="inline-flex items-center gap-2 bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold px-4 py-2.5 text-xs uppercase tracking-wider rounded-[5px] hover:opacity-90">+ New plan</a>
</div>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="px-3 py-3">Order</th>
                <th class="px-3 py-3">Plan</th>
                <th class="px-3 py-3">Monthly</th>
                <th class="px-3 py-3">Yearly</th>
                <th class="px-3 py-3">Featured</th>
                <th class="px-3 py-3">Status</th>
                <th class="px-3 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$plans): ?>
            <tr><td colspan="7" class="px-3 py-8 text-center text-neutral-400">No plans yet. <a class="text-olive-700 dark:text-olive-300 underline" href="plan-edit">Create one</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($plans as $p): ?>
            <tr class="border-t border-neutral-100 dark:border-dark-border hover:bg-neutral-50 dark:hover:bg-white/[0.02]">
                <td class="px-3 py-3 text-neutral-400 dark:text-dark-muted"><?= (int) $p['sort_order'] ?></td>
                <td class="px-3 py-3">
                    <div class="font-bold text-neutral-900 dark:text-white"><?= ab_h($p['name']) ?></div>
                    <div class="text-[11px] text-neutral-400 dark:text-dark-muted"><?= ab_h($p['slug']) ?> · <?= ab_h($p['tagline'] ?? '') ?></div>
                </td>
                <td class="px-3 py-3 font-mono text-olive-700 dark:text-olive-200"><?= ab_h(ab_money((float) $p['price_monthly'], $p['currency'])) ?></td>
                <td class="px-3 py-3 font-mono text-neutral-600 dark:text-neutral-300"><?= ab_h(ab_money((float) $p['price_yearly'], $p['currency'])) ?></td>
                <td class="px-3 py-3"><?= (int) $p['is_featured'] ? '<span class="text-olive-700 dark:text-olive-300">Yes</span>' : '—' ?></td>
                <td class="px-3 py-3">
                    <?php if ((int) $p['is_active']): ?>
                        <span class="text-emerald-600 dark:text-emerald-400">Active</span>
                    <?php else: ?>
                        <span class="text-neutral-400 dark:text-dark-muted">Hidden</span>
                    <?php endif; ?>
                </td>
                <td class="px-3 py-3">
                    <div class="flex flex-wrap justify-end gap-2">
                        <a href="plan-edit?id=<?= (int) $p['id'] ?>" class="border border-neutral-200 dark:border-dark-border px-2 py-1 text-[11px] uppercase tracking-wider rounded-[4px] hover:border-olive-400">Edit</a>
                        <form method="post" class="inline">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="border border-neutral-200 dark:border-dark-border px-2 py-1 text-[11px] uppercase tracking-wider rounded-[4px] hover:border-olive-400">
                                <?= (int) $p['is_active'] ? 'Hide' : 'Show' ?>
                            </button>
                        </form>
                        <form method="post" class="inline js-ab-confirm-delete" data-message="Delete this plan permanently? This cannot be undone.">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="border border-red-200 dark:border-red-900/50 text-red-600 dark:text-red-300 px-2 py-1 text-[11px] uppercase tracking-wider rounded-[4px] hover:bg-red-50 dark:hover:bg-red-950/40">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    document.querySelectorAll('form.js-ab-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = form.getAttribute('data-message') || 'Are you sure?';
            if (!window.AbAlert) {
                if (confirm(msg)) form.submit();
                return;
            }
            AbAlert.confirm({
                icon: 'warning',
                title: 'Delete plan?',
                text: msg,
                confirmText: 'Delete',
                cancelText: 'Cancel',
                confirmDanger: true
            }).then(function (ok) {
                if (ok) form.submit();
            });
        });
    });
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
