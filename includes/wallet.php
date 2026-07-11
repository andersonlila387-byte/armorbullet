<?php
/**
 * Customer wallet — a running ledger (wallet_transactions), balance is always
 * SUM(credit) - SUM(debit) rather than a cached column, so it can never drift.
 * Refunds with method=store_credit land here (see includes/refunds.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_wallet_balance(int $customerId): float
{
    try {
        $stmt = ab_db()->prepare(
            "SELECT COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END), 0)
             FROM wallet_transactions WHERE customer_id = ?"
        );
        $stmt->execute([$customerId]);
        return round((float) $stmt->fetchColumn(), 2);
    } catch (Throwable $e) {
        return 0.0;
    }
}

/** @return list<array<string,mixed>> */
function ab_wallet_transactions(int $customerId, int $limit = 100): array
{
    try {
        $stmt = ab_db()->prepare(
            'SELECT * FROM wallet_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function ab_wallet_credit(
    int $customerId,
    float $amount,
    string $reason,
    ?string $referenceType = null,
    string|int|null $referenceId = null,
    string $currency = 'USD'
): bool {
    if ($amount <= 0) {
        return false;
    }
    try {
        $balance = ab_wallet_balance($customerId) + round($amount, 2);
        ab_db()->prepare(
            'INSERT INTO wallet_transactions (customer_id, type, amount, currency, reason, reference_type, reference_id, balance_after)
             VALUES (?, "credit", ?, ?, ?, ?, ?, ?)'
        )->execute([$customerId, round($amount, 2), $currency, $reason, $referenceType, $referenceId !== null ? (string) $referenceId : null, $balance]);
        return true;
    } catch (Throwable $e) {
        error_log('ab_wallet_credit: ' . $e->getMessage());
        return false;
    }
}

/** Fails (returns false) rather than allowing a negative balance. */
function ab_wallet_debit(
    int $customerId,
    float $amount,
    string $reason,
    ?string $referenceType = null,
    string|int|null $referenceId = null,
    string $currency = 'USD'
): bool {
    if ($amount <= 0) {
        return false;
    }
    $current = ab_wallet_balance($customerId);
    if ($current < $amount - 0.001) {
        return false;
    }
    try {
        $balance = round($current - $amount, 2);
        ab_db()->prepare(
            'INSERT INTO wallet_transactions (customer_id, type, amount, currency, reason, reference_type, reference_id, balance_after)
             VALUES (?, "debit", ?, ?, ?, ?, ?, ?)'
        )->execute([$customerId, round($amount, 2), $currency, $reason, $referenceType, $referenceId !== null ? (string) $referenceId : null, $balance]);
        return true;
    } catch (Throwable $e) {
        error_log('ab_wallet_debit: ' . $e->getMessage());
        return false;
    }
}
