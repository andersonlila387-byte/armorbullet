<?php
/**
 * Support app — payments tab: orders + invoices, condensed cards.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
ab_require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_status') {
    ab_require_permission('orders.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['paid', 'cancelled'], true) && $id > 0) {
            $paidAt = $status === 'paid' ? ', paid_at = NOW()' : '';
            ab_db()->prepare("UPDATE orders SET status = ?" . $paidAt . " WHERE id = ?")->execute([$status, $id]);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'order_status', 'order', $id, 'Set order #' . $id . ' status to ' . $status . ' (support app)');
            ab_flash('success', 'Order #' . $id . ' marked ' . $status . '.');
        }
    }
    header('Location: app-payments?tab=orders');
    exit;
}

$tab = (string) ($_GET['tab'] ?? 'orders');
$tab = in_array($tab, ['orders', 'invoices'], true) ? $tab : 'orders';
$q = trim((string) ($_GET['q'] ?? ''));

$orders = [];
$invoices = [];
if ($tab === 'orders' && ab_admin_can('orders.view')) {
    $sql = "SELECT o.*, p.name AS plan_name FROM orders o LEFT JOIN plans p ON p.id = o.plan_id WHERE 1=1";
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (o.order_ref LIKE ? OR o.customer_email LIKE ? OR o.customer_name LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    $sql .= ' ORDER BY o.id DESC LIMIT 60';
    try {
        $stmt = ab_db()->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
    } catch (Throwable $e) { $orders = []; }
} elseif ($tab === 'invoices' && ab_admin_can('invoices.view')) {
    $sql = "SELECT i.*, c.email AS customer_email FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id WHERE 1=1";
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (i.invoice_number LIKE ? OR c.email LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like);
    }
    $sql .= ' ORDER BY i.id DESC LIMIT 60';
    try {
        $stmt = ab_db()->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();
    } catch (Throwable $e) { $invoices = []; }
}

$orderStatusColor = [
    'pending' => 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted',
    'awaiting_payment' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
    'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
    'failed' => 'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300',
    'cancelled' => 'bg-neutral-100 text-neutral-400 dark:bg-dark dark:text-neutral-600',
    'refunded' => 'bg-olive-100 text-olive-800 dark:bg-olive-900/40 dark:text-olive-300',
];
$invoiceStatusColor = [
    'draft' => 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted',
    'open' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
    'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
    'overdue' => 'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300',
    'void' => 'bg-neutral-100 text-neutral-400 dark:bg-dark dark:text-neutral-600',
];

$ab_app_tab = 'payments';
$ab_app_title = 'Payments';
require __DIR__ . '/_app_shell_start.php';
?>
<div class="p-4 space-y-3">
    <div class="flex gap-2">
        <a href="app-payments?tab=orders" class="flex-1 text-center text-xs font-bold uppercase tracking-wide px-3 py-2 rounded-full <?= $tab === 'orders' ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950' : 'bg-white dark:bg-dark-card text-neutral-500 dark:text-dark-muted' ?>">Orders</a>
        <a href="app-payments?tab=invoices" class="flex-1 text-center text-xs font-bold uppercase tracking-wide px-3 py-2 rounded-full <?= $tab === 'invoices' ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950' : 'bg-white dark:bg-dark-card text-neutral-500 dark:text-dark-muted' ?>">Invoices</a>
    </div>

    <form method="get" class="relative">
        <input type="hidden" name="tab" value="<?= ab_h($tab) ?>">
        <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
        <input name="q" value="<?= ab_h($q) ?>" placeholder="<?= $tab === 'orders' ? 'Order ref, customer…' : 'Invoice #, customer…' ?>" autocomplete="off"
            class="w-full rounded-full bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border pl-10 pr-4 py-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700">
    </form>

    <?php if ($tab === 'orders'): ?>
        <?php if (!ab_admin_can('orders.view')): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">Not permitted.</div>
        <?php elseif ($orders === []): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">No orders found.</div>
        <?php else: foreach ($orders as $r): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
            <div class="flex items-start justify-between gap-2 mb-1">
                <p class="font-mono text-xs font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $r['order_ref']) ?></p>
                <span class="shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full <?= $orderStatusColor[$r['status']] ?? '' ?>"><?= ab_h(str_replace('_', ' ', (string) $r['status'])) ?></span>
            </div>
            <p class="text-xs text-neutral-400 mb-1"><?= ab_h((string) $r['customer_name']) ?> · <?= ab_h((string) $r['customer_email']) ?></p>
            <div class="flex items-center gap-3">
                <span class="font-mono text-sm font-bold text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $r['amount'], (string) $r['currency'])) ?></span>
                <span class="text-[11px] text-neutral-400"><?= ab_h((string) ($r['plan_name'] ?? '—')) ?></span>
                <span class="flex-1"></span>
                <?php if (ab_admin_can('orders.manage') && !in_array($r['status'], ['paid', 'refunded', 'cancelled'], true)): ?>
                <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="paid">
                    <button class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Mark paid</button></form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; endif; ?>
    <?php else: ?>
        <?php if (!ab_admin_can('invoices.view')): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">Not permitted.</div>
        <?php elseif ($invoices === []): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">No invoices found.</div>
        <?php else: foreach ($invoices as $r): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
            <div class="flex items-start justify-between gap-2 mb-1">
                <p class="font-mono text-xs font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $r['invoice_number']) ?></p>
                <span class="shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full <?= $invoiceStatusColor[$r['status']] ?? '' ?>"><?= ab_h((string) $r['status']) ?></span>
            </div>
            <p class="text-xs text-neutral-400 mb-1"><?= ab_h((string) ($r['customer_email'] ?? '')) ?></p>
            <span class="font-mono text-sm font-bold text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $r['total'], (string) $r['currency'])) ?></span>
        </div>
        <?php endforeach; endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_app_shell_end.php'; ?>
