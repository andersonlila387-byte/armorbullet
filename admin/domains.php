<?php
/**
 * Admin — domains (customer_domains).
 */
declare(strict_types=1);
$ab_admin_page = 'domains';
$ab_admin_title = 'Domains';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('domains.view');

$q = trim((string) ($_GET['q'] ?? ''));

try {
    if ($q !== '') {
        $st = ab_db()->prepare(
            "SELECT d.*, c.name AS customer_name, c.email AS customer_email
             FROM customer_domains d LEFT JOIN customers c ON c.id = d.customer_id
             WHERE d.domain_name LIKE ? OR c.email LIKE ?
             ORDER BY d.created_at DESC LIMIT 200"
        );
        $like = '%' . $q . '%';
        $st->execute([$like, $like]);
        $rows = $st->fetchAll();
    } else {
        $rows = ab_db()->query(
            "SELECT d.*, c.name AS customer_name, c.email AS customer_email
             FROM customer_domains d LEFT JOIN customers c ON c.id = d.customer_id
             ORDER BY d.created_at DESC LIMIT 200"
        )->fetchAll();
    }
} catch (Throwable $e) {
    $rows = [];
}

$statusColor = [
    'active' => 'text-emerald-600 dark:text-emerald-400',
    'pending' => 'text-amber-600 dark:text-amber-400',
    'transferring' => 'text-amber-600 dark:text-amber-400',
    'expired' => 'text-red-600 dark:text-red-400',
    'failed' => 'text-red-600 dark:text-red-400',
];
require __DIR__ . '/_layout_start.php';
?>

<form method="get" class="mb-4 flex gap-2">
    <input name="q" value="<?= ab_h($q) ?>" placeholder="Search domain or customer email"
        class="flex-1 max-w-md rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card focus:outline-none focus:border-olive-400">
    <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Search</button>
</form>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[720px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">Domain</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Registrar</th>
                <th class="p-3">Status</th>
                <th class="p-3">Expires</th>
                <th class="p-3">Auto-renew</th>
                <th class="p-3 text-right">Manage</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="7" class="p-6 text-neutral-400">No domains yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h((string) $r['domain_name']) ?></td>
                <td class="p-3 text-xs text-neutral-600 dark:text-neutral-300">
                    <?= ab_h((string) ($r['customer_name'] ?? '')) ?>
                    <p class="text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['customer_email'] ?? '')) ?></p>
                </td>
                <td class="p-3 text-xs uppercase text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($r['registrar'] ?? '')) ?></td>
                <td class="p-3 text-xs uppercase font-bold <?= $statusColor[$r['status']] ?? '' ?>"><?= ab_h((string) $r['status']) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= !empty($r['expires_at']) ? ab_h((string) $r['expires_at']) : '—' ?></td>
                <td class="p-3 text-xs"><?= (int) ($r['auto_renew'] ?? 0) === 1 ? '<span class="text-emerald-600 dark:text-emerald-400">On</span>' : '<span class="text-neutral-400">Off</span>' ?></td>
                <td class="p-3 text-right">
                    <a href="dns?domain=<?= rawurlencode((string) $r['domain_name']) ?>" class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Check DNS</a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
