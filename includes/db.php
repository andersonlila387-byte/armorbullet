<?php
/**
 * PDO connection for ArmorBullet Host.
 */
declare(strict_types=1);

function ab_config(): array
{
    static $config = null;
    if ($config === null) {
        $path = dirname(__DIR__) . '/config/config.php';
        if (!is_file($path)) {
            throw new RuntimeException('Missing config/config.php');
        }
        $config = require $path;
    }
    return $config;
}

function ab_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = ab_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        (int) ($db['port'] ?? 3306),
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/**
 * Active plans for the public site, ordered for display.
 *
 * @return list<array<string,mixed>>
 */
function ab_fetch_active_plans(): array
{
    try {
        $stmt = ab_db()->query(
            'SELECT id, slug, name, tagline, price_monthly, price_yearly, currency,
                    disk_gb, bandwidth_tb, websites, email_accounts, db_slots,
                    features_json, is_featured, sort_order
             FROM plans
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $features = json_decode((string) ($row['features_json'] ?? '[]'), true);
            $row['features'] = is_array($features) ? $features : [];
            $row['price_monthly'] = (float) $row['price_monthly'];
            $row['price_yearly'] = (float) $row['price_yearly'];
            $row['is_featured'] = (int) $row['is_featured'] === 1;
            $row['disk_gb'] = (int) $row['disk_gb'];
            $row['websites'] = (int) $row['websites'];
            $row['email_accounts'] = (int) $row['email_accounts'];
            $row['db_slots'] = (int) $row['db_slots'];
            $row['bandwidth_tb'] = (float) $row['bandwidth_tb'];
        }
        unset($row);
        return $rows;
    } catch (Throwable $e) {
        error_log('ab_fetch_active_plans: ' . $e->getMessage());
        return [];
    }
}

/**
 * Format money for display.
 */
function ab_money(float $amount, string $currency = 'USD'): string
{
    $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'NGN' => '₦'];
    $sym = $symbols[strtoupper($currency)] ?? (strtoupper($currency) . ' ');
    if (abs($amount - round($amount)) < 0.001) {
        return $sym . number_format($amount, 0);
    }
    return $sym . number_format($amount, 2);
}

/** Billing cycle -> months. Order matters for display. */
function ab_plan_cycles(): array
{
    return ['1m' => 1, '3m' => 3, '6m' => 6, '1y' => 12, '2y' => 24];
}

function ab_plan_cycle_label(string $cycle): string
{
    return match ($cycle) {
        '1m' => '1 month',
        '3m' => '3 months',
        '6m' => '6 months',
        '1y' => '1 year',
        '2y' => '2 years',
        default => $cycle,
    };
}

/**
 * Total price for a plan at a given billing cycle. Only the monthly/yearly
 * rates already in the plans table are used — no invented multi-year discount
 * beyond what price_yearly already encodes (12 * price_monthly vs price_yearly).
 *
 * @return array{cycle:string,months:int,price:float,label:string}
 */
function ab_plan_cycle_price(array $plan, string $cycle): array
{
    $cycles = ab_plan_cycles();
    if (!isset($cycles[$cycle])) {
        $cycle = '1m';
    }
    $months = $cycles[$cycle];
    $monthly = (float) ($plan['price_monthly'] ?? 0);
    $yearly = (float) ($plan['price_yearly'] ?? 0);

    $price = match ($cycle) {
        '1y' => $yearly,
        '2y' => $yearly * 2,
        default => $monthly * $months,
    };

    return [
        'cycle' => $cycle,
        'months' => $months,
        'price' => round($price, 2),
        'label' => ab_plan_cycle_label($cycle),
    ];
}

/**
 * Payment gateways for display (enabled first).
 *
 * @return list<array<string,mixed>>
 */
function ab_fetch_gateways(): array
{
    try {
        $stmt = ab_db()->query(
            'SELECT id, code, name, description, enabled, sort_order
             FROM payment_gateways
             ORDER BY enabled DESC, sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['enabled'] = (int) $row['enabled'] === 1;
        }
        unset($row);
        return $rows;
    } catch (Throwable $e) {
        error_log('ab_fetch_gateways: ' . $e->getMessage());
        return [];
    }
}
