<?php
/**
 * Admin — roles & permissions (read-only matrix; roles are fixed in includes/rbac.php).
 */
declare(strict_types=1);
$ab_admin_page = 'roles';
$ab_admin_title = 'Roles & permissions';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('admins.view');

require __DIR__ . '/_layout_start.php';
?>

<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-sm text-neutral-500 dark:text-dark-muted">
        Roles are fixed built-in sets (defined in code, not editable here) — simple to reason about and safe by default.
        Assign a role to an admin from <a href="admins" class="text-olive-700 dark:text-olive-300 hover:underline font-semibold">Admin users</a>.
    </p>
</div>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[720px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">Permission</th>
                <?php foreach (AB_ROLES as $slug => $label): ?>
                <th class="p-3 text-center"><?= ab_h($label) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach (AB_PERMISSIONS as $perm): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h($perm) ?></td>
                <?php foreach (AB_ROLES as $slug => $label): ?>
                <td class="p-3 text-center">
                    <?php if (in_array($perm, ab_role_permissions($slug), true)): ?>
                    <span class="text-emerald-600 dark:text-emerald-400">✓</span>
                    <?php else: ?>
                    <span class="text-neutral-300 dark:text-neutral-700">—</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
