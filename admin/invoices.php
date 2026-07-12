<?php
/**
 * Admin — invoices list (T12) + manual payment-recovery actions.
 */
declare(strict_types=1);
$ab_admin_page = 'invoices';
$ab_admin_title = 'Invoices';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/payments.php';
ab_require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_payment') {
    ab_require_permission('invoices.manage');
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        try {
            $st = ab_db()->prepare('SELECT * FROM invoices WHERE id = ? LIMIT 1');
            $st->execute([$invoiceId]);
            $inv = $st->fetch();
        } catch (Throwable $e) {
            $inv = null;
        }
        if (!$inv) {
            ab_flash('error', 'Invoice not found.');
        } else {
            $customerId = (int) $inv['customer_id'];
            $attStmt = ab_db()->prepare(
                'SELECT * FROM payment_attempts WHERE invoice_id = ? ORDER BY id DESC LIMIT 1'
            );
            $attStmt->execute([$invoiceId]);
            $attempt = $attStmt->fetch();

            if (!$attempt) {
                ab_flash('error', 'No payment attempt on file for this invoice — nothing to verify.');
            } elseif ((string) $attempt['gateway_code'] === 'manual') {
                // Manual/bank transfer — no gateway to verify against; this IS the
                // human approval step (account/invoice.php's self-service confirm
                // is disabled in production, see Part F).
                ab_pay_complete_success($invoiceId, $customerId, 'manual', (string) ($attempt['gateway_ref'] ?: ('manual-admin-' . time())));
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'invoice_manual_confirm', 'invoice', $invoiceId, 'Confirmed manual payment for invoice #' . $invoiceId);
                ab_flash('success', 'Manual payment confirmed — invoice marked paid and service activation triggered.');
            } else {
                $verify = ab_pay_verify($attempt);
                if (!$verify['ok']) {
                    ab_flash('error', 'Could not reach ' . $attempt['gateway_code'] . ': ' . ($verify['error'] ?? 'unknown error'));
                } elseif (!$verify['paid']) {
                    ab_flash('error', 'Gateway confirms this payment is NOT paid — nothing changed.');
                } else {
                    ab_pay_complete_success($invoiceId, $customerId, (string) $attempt['gateway_code'], (string) $attempt['gateway_ref']);
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'invoice_verify_gateway', 'invoice', $invoiceId, 'Verified ' . $attempt['gateway_code'] . ' payment for invoice #' . $invoiceId);
                    ab_flash('success', 'Gateway confirms paid — invoice marked paid and service activation triggered.');
                }
            }
        }
    }
    header('Location: invoices');
    exit;
}

try {
    $rows = ab_db()->query(
        "SELECT i.*, c.email AS customer_email,
                (SELECT gateway_code FROM payment_attempts WHERE invoice_id = i.id ORDER BY id DESC LIMIT 1) AS last_gateway,
                (SELECT gateway_ref FROM payment_attempts WHERE invoice_id = i.id ORDER BY id DESC LIMIT 1) AS last_ref
         FROM invoices i
         LEFT JOIN customers c ON c.id = i.customer_id
         ORDER BY i.id DESC LIMIT 200"
    )->fetchAll();
} catch (Throwable $e) {
    $rows = [];
}
require __DIR__ . '/_layout_start.php';
?>
<?php ab_alert_errors($errors, 'Could not process action'); ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[720px]">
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
            <?php else: foreach ($rows as $r):
                $stuck = in_array((string) $r['status'], ['open', 'overdue'], true) && !empty($r['last_gateway']);
            ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white">#<?= (int) ($r['customer_id'] ?? 0) ?> · <?= ab_h((string) ($r['customer_email'] ?? '')) ?></td>
                <td class="p-3 font-mono text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['currency'] ?? 'USD')) ?> <?= ab_h((string) ($r['total'] ?? $r['amount'] ?? '')) ?></td>
                <td class="p-3 text-xs uppercase font-bold text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['status'] ?? '')) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['created_at'] ?? '')) ?></td>
                <td class="p-3 text-right whitespace-nowrap">
                    <?php if ($stuck && ab_admin_can('invoices.manage')): ?>
                    <form method="post" class="inline js-ab-confirm" data-message="<?= (string) $r['last_gateway'] === 'manual' ? 'Confirm this manual payment as received?' : 'Re-check this payment with ' . ab_h((string) $r['last_gateway']) . ' and complete it if paid?' ?>">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="verify_payment">
                        <input type="hidden" name="invoice_id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="text-olive-700 dark:text-olive-300 hover:underline text-xs font-bold uppercase mr-3">
                            <?= (string) $r['last_gateway'] === 'manual' ? 'Confirm manual payment' : 'Verify with ' . ab_h((string) $r['last_gateway']) ?>
                        </button>
                    </form>
                    <?php endif; ?>
                    <a href="refunds?invoice_id=<?= (int) $r['id'] ?>" class="text-olive-700 dark:text-olive-300 hover:underline text-xs font-bold uppercase">Refund</a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<script>
    document.querySelectorAll('form.js-ab-confirm').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = form.getAttribute('data-message') || 'Are you sure?';
            if (!window.AbAlert) { if (confirm(msg)) form.submit(); return; }
            AbAlert.confirm({ icon: 'question', title: 'Confirm action', text: msg, confirmText: 'Yes', cancelText: 'Cancel' })
                .then(function (ok) { if (ok) form.submit(); });
        });
    });
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
