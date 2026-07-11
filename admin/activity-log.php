<?php
/**
 * Admin — activity log (audit trail of admin actions).
 */
declare(strict_types=1);
$ab_admin_page = 'activity-log';
$ab_admin_title = 'Activity log';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('security.view');

$actionFilter = trim((string) ($_GET['action'] ?? ''));
$rows = ab_activity_list(200, null, $actionFilter !== '' ? $actionFilter : null);

try {
    $actions = ab_db()->query('SELECT DISTINCT action FROM activity_log ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $actions = [];
}
require __DIR__ . '/_layout_start.php';
?>

<form method="get" class="mb-4 flex flex-wrap gap-2">
    <select name="action" class="rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card">
        <option value="">All actions</option>
        <?php foreach ($actions as $a): ?>
        <option value="<?= ab_h($a) ?>" <?= $actionFilter === $a ? 'selected' : '' ?>><?= ab_h($a) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Filter</button>
</form>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[720px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">When</th>
                <th class="p-3">Admin</th>
                <th class="p-3">Action</th>
                <th class="p-3">Entity</th>
                <th class="p-3">Description</th>
                <th class="p-3">IP</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="6" class="p-6 text-neutral-400">No activity recorded yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted whitespace-nowrap"><?= ab_h((string) $r['created_at']) ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white"><?= ab_h((string) ($r['admin_name'] ?? 'System')) ?></td>
                <td class="p-3 text-xs font-mono text-olive-700 dark:text-olive-300"><?= ab_h((string) $r['action']) ?></td>
                <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($r['entity_type'] ?? '')) ?> <?= $r['entity_id'] ? '#' . ab_h((string) $r['entity_id']) : '' ?></td>
                <td class="p-3 text-xs text-neutral-600 dark:text-neutral-300"><?= ab_h((string) ($r['description'] ?? '')) ?></td>
                <td class="p-3 text-xs font-mono text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['ip'] ?? '')) ?></td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
