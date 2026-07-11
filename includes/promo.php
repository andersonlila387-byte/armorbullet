<?php
/**
 * Promo / coupon codes. A validated code becomes a negative-price line item
 * in the session cart (type=discount) so invoice totals just work with zero
 * changes to includes/invoices.php — no separate "discount" column needed.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * @return array{ok:bool,error?:string,promo?:array,discount?:float}
 */
function ab_promo_validate(string $code, float $cartSubtotal): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'error' => 'Enter a promo code.'];
    }
    try {
        $stmt = ab_db()->prepare('SELECT * FROM promo_codes WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $promo = $stmt->fetch();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Could not check that code.'];
    }
    if (!$promo) {
        return ['ok' => false, 'error' => 'Invalid promo code.'];
    }
    if (!(int) $promo['is_active']) {
        return ['ok' => false, 'error' => 'This code is no longer active.'];
    }
    $now = time();
    if (!empty($promo['starts_at']) && strtotime((string) $promo['starts_at']) > $now) {
        return ['ok' => false, 'error' => 'This code is not active yet.'];
    }
    if (!empty($promo['expires_at']) && strtotime((string) $promo['expires_at']) < $now) {
        return ['ok' => false, 'error' => 'This code has expired.'];
    }
    if ($promo['max_uses'] !== null && (int) $promo['used_count'] >= (int) $promo['max_uses']) {
        return ['ok' => false, 'error' => 'This code has reached its usage limit.'];
    }
    if ($cartSubtotal < (float) $promo['min_amount'] - 0.001) {
        return ['ok' => false, 'error' => 'Minimum order of ' . ab_money((float) $promo['min_amount']) . ' required for this code.'];
    }

    $discount = (string) $promo['type'] === 'percent'
        ? round($cartSubtotal * ((float) $promo['value'] / 100), 2)
        : round((float) $promo['value'], 2);
    $discount = min($discount, $cartSubtotal);

    if ($discount <= 0) {
        return ['ok' => false, 'error' => 'This code has no effect on your current cart.'];
    }

    return ['ok' => true, 'promo' => $promo, 'discount' => $discount];
}

function ab_promo_redeem(int $promoId, int $customerId, ?int $invoiceId, float $amountOff): void
{
    try {
        ab_db()->prepare('UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?')->execute([$promoId]);
        ab_db()->prepare(
            'INSERT INTO promo_redemptions (promo_id, customer_id, invoice_id, amount_off) VALUES (?,?,?,?)'
        )->execute([$promoId, $customerId, $invoiceId, round($amountOff, 2)]);
    } catch (Throwable $e) {
        error_log('ab_promo_redeem: ' . $e->getMessage());
    }
}

/** @return list<array<string,mixed>> */
function ab_promo_list(): array
{
    try {
        return ab_db()->query('SELECT * FROM promo_codes ORDER BY id DESC')->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}
