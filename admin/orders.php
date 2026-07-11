<?php
/**
 * Admin — orders (pre-invoice checkout records).
 */
declare(strict_types=1);
$ab_admin_page = 'orders';
$ab_admin_title = 'Orders';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('orders.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_status') {
    ab_require_permission('orders.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['pending', 'awaiting_payment', 'paid', 'failed', 'cancelled', 'refunded'], true) && $id > 0) {
            try {
                $paidAt = $status === 'paid' ? ', paid_at = NOW()' : '';
                ab_db()->prepare("UPDATE orders SET status = ?" . $paidAt . " WHERE id = ?")->execute([$status, $id]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'order_status', 'order', $id, 'Set order #' . $id . ' status to ' . $status);
                ab_flash('success', 'Order #' . $id . ' marked ' . $status . '.');
            } catch (Throwable $e) {
                ab_flash('error', 'Could not update order.');
            }
        }
    }
    header('Location: orders');
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

try {
    $sql = "SELECT o.*, p.name AS plan_name FROM orders o LEFT JOIN plans p ON p.id = o.plan_id WHERE 1=1";
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (o.order_ref LIKE ? OR o.customer_email LIKE ? OR o.customer_name LIKE ? OR o.domain LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($statusFilter !== '') {
        $sql .= ' AND o.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY o.id DESC LIMIT 200';
    $stmt = ab_db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    $rows = [];
}

$statusColor = [
    'pending' => 'text-neutral-500 dark:text-dark-muted',
    'awaiting_payment' => 'text-amber-600 dark:text-amber-400',
    'paid' => 'text-emerald-600 dark:text-emerald-400',
    'failed' => 'text-red-600 dark:text-red-400',
    'cancelled' => 'text-neutral-400 dark:text-neutral-600',
    'refunded' => 'text-olive-700 dark:text-olive-300',
];
require __DIR__ . '/_layout_start.php';
?>

<form method="get" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="<?= ab_h($q) ?>" placeholder="Order ref, customer, or domain"
        class="flex-1 min-w-[220px] rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card focus:outline-none focus:border-olive-400">
    <select name="status" class="rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card">
        <option value="">All statuses</option>
        <?php foreach (['pending', 'awaiting_payment', 'paid', 'failed', 'cancelled', 'refunded'] as $s): ?>
        <option value="<?= ab_h($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ab_h(ucwords(str_replace('_', ' ', $s))) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Filter</button>
</form>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[840px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">Ref</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Plan</th>
                <th class="p-3">Amount</th>
                <th class="p-3">Gateway</th>
                <th class="p-3">Status</th>
                <th class="p-3">Created</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="8" class="p-6 text-neutral-400">No orders yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60 align-top">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= ab_h((string) $r['order_ref']) ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white">
                    <?= ab_h((string) $r['customer_name']) ?>
                    <p class="text-neutral-400 dark:text-dark-muted"><?= ab_h((string) $r['customer_email']) ?></p>
                </td>
                <td class="p-3 text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['plan_name'] ?? '—')) ?> <span class="text-neutral-400">· <?= ab_h((string) $r['billing_cycle']) ?></span></td>
                <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $r['amount'], (string) $r['currency'])) ?></td>
                <td class="p-3 text-xs uppercase text-neutral-500 dark:text-dark-muted"><?= ab_h((string) ($r['gateway_code'] ?? '—')) ?></td>
                <td class="p-3 text-xs uppercase font-bold <?= $statusColor[$r['status']] ?? '' ?>"><?= ab_h(str_replace('_', ' ', (string) $r['status'])) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) $r['created_at']) ?></td>
                <td class="p-3">
                    <?php if (ab_admin_can('orders.manage') && !in_array($r['status'], ['paid', 'refunded'], true)): ?>
                    <div class="flex flex-wrap justify-end gap-2">
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="paid">
                            <button class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400 hover:underline">Mark paid</button></form>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="cancelled">
                            <button class="text-[10px] font-bold uppercase text-neutral-500 dark:text-dark-muted hover:underline">Cancel</button></form>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
