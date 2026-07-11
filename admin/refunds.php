<?php
/**
 * Admin — refund requests + prorated refund calculator.
 */
declare(strict_types=1);
$ab_admin_page = 'refunds';
$ab_admin_title = 'Refunds';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/refunds.php';
ab_require_admin();
ab_require_permission('invoices.view');

$errors = [];

// Create a refund request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    ab_require_permission('invoices.manage');
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $invoice = ab_invoice_with_service($invoiceId);
        $amount = (float) ($_POST['amount'] ?? 0);
        $deduction = (float) ($_POST['deduction'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $method = (string) ($_POST['method'] ?? 'original_payment');
        if (!$invoice) {
            $errors[] = 'Invoice not found.';
        } elseif ($amount <= 0) {
            $errors[] = 'Refund amount must be greater than zero.';
        } else {
            $calc = ab_refund_calc_prorated($invoice, $invoice['service']);
            $id = ab_refund_create([
                'invoice_id' => $invoiceId,
                'customer_id' => (int) $invoice['customer_id'],
                'service_id' => $invoice['service']['id'] ?? null,
                'invoice_total' => (float) $invoice['total'],
                'days_total' => $calc['days_total'],
                'days_remaining' => $calc['days_remaining'],
                'deduction' => $deduction,
                'amount' => $amount,
                'currency' => $invoice['currency'] ?? 'USD',
                'reason' => $reason,
                'method' => $method,
                'status' => 'pending',
                'requested_by' => ab_current_admin_id(),
            ]);
            if ($id) {
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'refund_requested', 'refund', $id,
                    'Requested refund of ' . ab_money($amount, $invoice['currency'] ?? 'USD') . ' for invoice #' . $invoiceId);
                ab_flash('success', 'Refund request #' . $id . ' created.');
            } else {
                ab_flash('error', 'Could not create refund request.');
            }
            header('Location: refunds');
            exit;
        }
    }
}

// Change status (approve / reject / mark processed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_status') {
    ab_require_permission('invoices.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $refundId = (int) ($_POST['refund_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['approved', 'rejected', 'processed'], true) && $refundId > 0) {
            ab_refund_set_status($refundId, $status, ab_current_admin_id());
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'refund_' . $status, 'refund', $refundId, 'Marked refund #' . $refundId . ' as ' . $status);
            ab_flash('success', 'Refund #' . $refundId . ' marked ' . $status . '.');
        }
    }
    header('Location: refunds');
    exit;
}

// Calculator lookup
$lookupInvoiceId = (int) ($_GET['invoice_id'] ?? 0);
$lookupQuery = trim((string) ($_GET['q'] ?? ''));
$foundInvoice = null;
$calc = null;

if ($lookupInvoiceId > 0) {
    $foundInvoice = ab_invoice_with_service($lookupInvoiceId);
} elseif ($lookupQuery !== '') {
    try {
        $stmt = ab_db()->prepare(
            "SELECT i.id FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.invoice_number = ? OR c.email LIKE ? ORDER BY i.id DESC LIMIT 1"
        );
        $stmt->execute([$lookupQuery, '%' . $lookupQuery . '%']);
        $foundId = (int) ($stmt->fetchColumn() ?: 0);
        if ($foundId > 0) {
            $foundInvoice = ab_invoice_with_service($foundId);
        } else {
            $errors[] = 'No invoice found for "' . $lookupQuery . '".';
        }
    } catch (Throwable $e) {
        $errors[] = 'Lookup failed.';
    }
}
if ($foundInvoice) {
    $calc = ab_refund_calc_prorated($foundInvoice, $foundInvoice['service']);
}

$refunds = ab_refund_list(150);

$statusBadge = [
    'pending' => 'text-amber-600 dark:text-amber-400',
    'approved' => 'text-olive-700 dark:text-olive-300',
    'rejected' => 'text-red-600 dark:text-red-400',
    'processed' => 'text-emerald-600 dark:text-emerald-400',
];

require __DIR__ . '/_layout_start.php';
?>
<?php ab_alert_errors($errors, 'Could not process refund'); ?>

<!-- Calculator -->
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Refund calculator</p>
    <form method="get" class="flex flex-wrap gap-2 mb-4">
        <input name="q" value="<?= ab_h($lookupQuery) ?>" placeholder="Invoice number or customer email"
            class="flex-1 min-w-[220px] rounded-[5px] bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
        <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Find invoice</button>
    </form>

    <?php if ($foundInvoice && $calc): ?>
    <div class="border border-neutral-100 dark:border-dark-border rounded-[5px] p-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4 text-sm">
            <div>
                <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Invoice</p>
                <p class="font-bold text-neutral-900 dark:text-white">#<?= (int) $foundInvoice['id'] ?> · <?= ab_h((string) $foundInvoice['invoice_number']) ?></p>
                <p class="text-xs text-neutral-400 dark:text-dark-muted mt-0.5"><?= ab_h((string) $foundInvoice['customer_name']) ?> · <?= ab_h((string) $foundInvoice['customer_email']) ?></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Invoice total</p>
                <p class="font-bold text-neutral-900 dark:text-white font-mono"><?= ab_h(ab_money((float) $foundInvoice['total'], (string) $foundInvoice['currency'])) ?></p>
                <p class="text-xs text-neutral-400 dark:text-dark-muted mt-0.5">Status: <?= ab_h((string) $foundInvoice['status']) ?></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Proration</p>
                <p class="font-bold text-neutral-900 dark:text-white"><?= $calc['prorated'] ? ab_h((string) $calc['days_remaining']) . ' / ' . ab_h((string) $calc['days_total']) . ' days left' : 'Not applicable' ?></p>
                <p class="text-xs text-neutral-400 dark:text-dark-muted mt-0.5"><?= ab_h($calc['note']) ?></p>
            </div>
        </div>

        <form method="post" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end" id="refund-form">
            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="invoice_id" value="<?= (int) $foundInvoice['id'] ?>">
            <input type="hidden" id="suggested-amount" value="<?= ab_h((string) $calc['suggested_amount']) ?>">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Deduction</label>
                <input type="number" step="0.01" min="0" name="deduction" id="deduction-input" value="0"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Refund amount</label>
                <input type="number" step="0.01" min="0" name="amount" id="amount-input" value="<?= ab_h((string) $calc['suggested_amount']) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm font-mono focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Method</label>
                <select name="method" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
                    <option value="original_payment">Original payment method</option>
                    <option value="store_credit">Store credit</option>
                    <option value="manual">Manual / bank transfer</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Create refund request</button>
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Reason</label>
                <input name="reason" placeholder="e.g. Customer cancelled mid-cycle, downgraded plan, service issue"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
            </div>
        </form>
        <script>
            (function () {
                var base = parseFloat(document.getElementById('suggested-amount').value) || 0;
                var deduction = document.getElementById('deduction-input');
                var amount = document.getElementById('amount-input');
                deduction.addEventListener('input', function () {
                    var d = parseFloat(deduction.value) || 0;
                    var next = Math.max(0, base - d);
                    amount.value = next.toFixed(2);
                });
            })();
        </script>
    </div>
    <?php elseif ($lookupInvoiceId > 0 || $lookupQuery !== ''): ?>
    <p class="text-sm text-neutral-400">No invoice found.</p>
    <?php else: ?>
    <p class="text-sm text-neutral-400">Search an invoice number or customer email to calculate a prorated refund, or click "Refund" from the Invoices list.</p>
    <?php endif; ?>
</div>

<!-- Refund requests -->
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <div class="px-4 py-3 border-b border-neutral-100 dark:border-dark-border">
        <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted">Refund requests</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[760px]">
            <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                <tr>
                    <th class="p-3">ID</th>
                    <th class="p-3">Customer</th>
                    <th class="p-3">Invoice</th>
                    <th class="p-3">Amount</th>
                    <th class="p-3">Reason</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($refunds === []): ?>
                <tr><td colspan="7" class="p-6 text-neutral-400">No refund requests yet.</td></tr>
                <?php else: foreach ($refunds as $r): ?>
                <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                    <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                    <td class="p-3 text-xs text-neutral-900 dark:text-white">
                        <?= ab_h((string) ($r['customer_name'] ?? '')) ?>
                        <p class="text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['customer_email'] ?? '')) ?></p>
                    </td>
                    <td class="p-3 text-xs text-neutral-600 dark:text-neutral-300">#<?= (int) $r['invoice_id'] ?> <?= ab_h((string) ($r['invoice_number'] ?? '')) ?></td>
                    <td class="p-3 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h(ab_money((float) $r['amount'], (string) $r['currency'])) ?></td>
                    <td class="p-3 text-xs text-neutral-500 dark:text-dark-muted max-w-[220px] truncate" title="<?= ab_h((string) ($r['reason'] ?? '')) ?>"><?= ab_h((string) ($r['reason'] ?? '—')) ?></td>
                    <td class="p-3 text-xs uppercase font-bold <?= $statusBadge[$r['status']] ?? '' ?>"><?= ab_h((string) $r['status']) ?></td>
                    <td class="p-3">
                        <?php if ($r['status'] === 'pending' && ab_admin_can('invoices.manage')): ?>
                        <div class="flex justify-end gap-2">
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="refund_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="approved">
                                <button class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Approve</button></form>
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="refund_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="rejected">
                                <button class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Reject</button></form>
                        </div>
                        <?php elseif ($r['status'] === 'approved' && ab_admin_can('invoices.manage')): ?>
                        <form method="post" class="flex justify-end"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="refund_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="processed">
                            <button class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400 hover:underline">Mark processed</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
