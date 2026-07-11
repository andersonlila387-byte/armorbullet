<?php
/**
 * Refund requests + prorated refund calculator.
 *
 * Proration basis: for a hosting/vps service tied to an invoice via
 * customer_services.invoice_id, the billing period runs starts_at -> renews_at
 * (or a billing_cycle default of 30/365 days when renews_at is missing).
 * Refund = (days_remaining / days_total) * invoice_total - deduction.
 * onetime services / invoices with no linked service are not prorated —
 * the admin enters an amount directly.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/wallet.php';

function ab_invoice_with_service(int $invoiceId): ?array
{
    try {
        $stmt = ab_db()->prepare(
            'SELECT i.*, c.name AS customer_name, c.email AS customer_email
             FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? LIMIT 1'
        );
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            return null;
        }
        $svcStmt = ab_db()->prepare(
            'SELECT * FROM customer_services WHERE invoice_id = ? ORDER BY id DESC LIMIT 1'
        );
        $svcStmt->execute([$invoiceId]);
        $service = $svcStmt->fetch() ?: null;
        $invoice['service'] = $service;
        return $invoice;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @return array{days_total:?int, days_remaining:?int, suggested_amount:float, prorated:bool, note:string}
 */
function ab_refund_calc_prorated(array $invoice, ?array $service): array
{
    $total = (float) ($invoice['total'] ?? 0);

    if (!$service || ($service['billing_cycle'] ?? 'onetime') === 'onetime') {
        return [
            'days_total' => null,
            'days_remaining' => null,
            'suggested_amount' => $total,
            'prorated' => false,
            'note' => 'No recurring billing period found — not prorated. Enter the refund amount manually.',
        ];
    }

    $cycle = (string) $service['billing_cycle'];
    $daysTotal = $cycle === 'yearly' ? 365 : 30;

    $starts = !empty($service['starts_at']) ? strtotime((string) $service['starts_at']) : null;
    $renews = !empty($service['renews_at']) ? strtotime((string) $service['renews_at']) : null;
    if ($starts && $renews && $renews > $starts) {
        $daysTotal = (int) round(($renews - $starts) / 86400);
    }

    $periodEnd = $renews ?: ($starts ? $starts + $daysTotal * 86400 : null);
    if (!$periodEnd) {
        return [
            'days_total' => $daysTotal,
            'days_remaining' => null,
            'suggested_amount' => $total,
            'prorated' => false,
            'note' => 'Service has no start/renewal date recorded — not prorated. Enter the refund amount manually.',
        ];
    }

    $now = time();
    $daysRemaining = max(0, (int) ceil(($periodEnd - $now) / 86400));
    $daysRemaining = min($daysRemaining, $daysTotal);
    $suggested = $daysTotal > 0 ? round(($daysRemaining / $daysTotal) * $total, 2) : 0.0;

    return [
        'days_total' => $daysTotal,
        'days_remaining' => $daysRemaining,
        'suggested_amount' => $suggested,
        'prorated' => true,
        'note' => sprintf('%d of %d days remaining in this billing period.', $daysRemaining, $daysTotal),
    ];
}

function ab_refund_create(array $data): ?int
{
    try {
        ab_db()->prepare(
            'INSERT INTO refunds
             (invoice_id, customer_id, service_id, invoice_total, days_total, days_remaining,
              deduction, amount, currency, reason, method, status, notes, requested_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $data['invoice_id'],
            $data['customer_id'],
            $data['service_id'] ?? null,
            $data['invoice_total'],
            $data['days_total'] ?? null,
            $data['days_remaining'] ?? null,
            $data['deduction'] ?? 0,
            $data['amount'],
            $data['currency'] ?? 'USD',
            $data['reason'] ?? null,
            $data['method'] ?? 'original_payment',
            $data['status'] ?? 'pending',
            $data['notes'] ?? null,
            $data['requested_by'] ?? null,
        ]);
        return (int) ab_db()->lastInsertId();
    } catch (Throwable $e) {
        error_log('ab_refund_create: ' . $e->getMessage());
        return null;
    }
}

function ab_refund_set_status(int $refundId, string $status, int $adminId): bool
{
    try {
        ab_db()->prepare(
            'UPDATE refunds SET status = ?, processed_by = ?, processed_at = NOW() WHERE id = ?'
        )->execute([$status, $adminId, $refundId]);
        if ($status === 'processed') {
            $r = ab_db()->prepare('SELECT * FROM refunds WHERE id = ?');
            $r->execute([$refundId]);
            $refund = $r->fetch();
            if ($refund) {
                $invoiceId = (int) ($refund['invoice_id'] ?? 0);
                if ($invoiceId > 0) {
                    // Reflect on the invoice so revenue reports stay honest.
                    ab_db()->prepare("UPDATE invoices SET notes = CONCAT(COALESCE(notes,''), '\n[Refund #', ?, ' processed]') WHERE id = ?")
                        ->execute([$refundId, $invoiceId]);
                }
                // store_credit refunds land in the customer's wallet, not a real payout.
                if ((string) ($refund['method'] ?? '') === 'store_credit') {
                    ab_wallet_credit(
                        (int) $refund['customer_id'],
                        (float) $refund['amount'],
                        'Refund #' . $refundId . ($invoiceId > 0 ? ' (invoice #' . $invoiceId . ')' : ''),
                        'refund',
                        $refundId,
                        (string) ($refund['currency'] ?? 'USD')
                    );
                }
            }
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** @return list<array<string,mixed>> */
function ab_refund_list(int $limit = 100): array
{
    try {
        return ab_db()->query(
            "SELECT r.*, c.name AS customer_name, c.email AS customer_email, i.invoice_number
             FROM refunds r
             LEFT JOIN customers c ON c.id = r.customer_id
             LEFT JOIN invoices i ON i.id = r.invoice_id
             ORDER BY r.id DESC LIMIT " . max(1, min(500, $limit))
        )->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}
