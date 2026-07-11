<?php
/**
 * Admin — invoices list (T12).
 */
declare(strict_types=1);
$ab_admin_page = 'invoices';
$ab_admin_title = 'Invoices';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();

try {
    $rows = ab_db()->query(
        "SELECT i.*, c.email AS customer_email
         FROM invoices i
         LEFT JOIN customers c ON c.id = i.customer_id
         ORDER BY i.id DESC LIMIT 200"
    )->fetchAll();
} catch (Throwable $e) {
    $rows = [];
}
require __DIR__ . '/_layout_start.php';
?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[640px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Amount</th>
                <th class="p-3">Status</th>
                <th class="p-3">Created</th>
                <th class="p-3"></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="6" class="p-6 text-neutral-400">No invoices (or table missing).</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white">#<?= (int) ($r['customer_id'] ?? 0) ?> · <?= ab_h((string) ($r['customer_email'] ?? '')) ?></td>
                <td class="p-3 font-mono text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['currency'] ?? 'USD')) ?> <?= ab_h((string) ($r['total'] ?? $r['amount'] ?? '')) ?></td>
                <td class="p-3 text-xs uppercase font-bold text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['status'] ?? '')) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['created_at'] ?? '')) ?></td>
                <td class="p-3"><a href="refunds?invoice_id=<?= (int) $r['id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline text-xs font-bold uppercase">Refund</a></td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
