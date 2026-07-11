<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/cart.php';
ab_cart_boot();

$method = $_SERVER['REQUEST_METHOD'];
$raw = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($raw)) {
    $raw = $_POST;
}

if ($method === 'GET') {
    $cart = ab_cart_get();
    echo json_encode([
        'ok' => true,
        'cart' => $cart,
        'count' => ab_cart_count(),
        'total' => ab_cart_total(),
    ]);
    exit;
}

if ($method === 'POST') {
    $action = (string) ($raw['action'] ?? 'add');

    if ($action === 'clear') {
        ab_cart_clear();
        echo json_encode(['ok' => true, 'count' => 0, 'total' => 0, 'cart' => ab_cart_get()]);
        exit;
    }

    if ($action === 'remove') {
        $key = (string) ($raw['key'] ?? '');
        $ok = ab_cart_remove($key);
        echo json_encode([
            'ok' => $ok,
            'count' => ab_cart_count(),
            'total' => ab_cart_total(),
            'cart' => ab_cart_get(),
        ]);
        exit;
    }

    if ($action === 'apply_promo') {
        $code = (string) ($raw['code'] ?? '');
        $result = ab_cart_apply_promo($code);
        echo json_encode(array_merge($result, [
            'count' => ab_cart_count(),
            'total' => ab_cart_total(),
            'cart' => ab_cart_get(),
        ]));
        exit;
    }

    if ($action === 'remove_promo') {
        ab_cart_remove_promo();
        echo json_encode([
            'ok' => true,
            'count' => ab_cart_count(),
            'total' => ab_cart_total(),
            'cart' => ab_cart_get(),
        ]);
        exit;
    }

    // add
    $type = (string) ($raw['type'] ?? '');
    if ($type === 'domain') {
        $domain = strtolower(trim((string) ($raw['domain'] ?? '')));
        $price = (float) ($raw['price'] ?? 0);
        if ($domain === '' || !preg_match('/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z]{2,})+$/', $domain)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid domain.']);
            exit;
        }
        ab_cart_add([
            'type' => 'domain',
            'key' => 'domain:' . $domain,
            'label' => $domain . ' (1 year)',
            'price' => $price,
            'meta' => [
                'domain' => $domain,
                'period' => 'year',
                'premium' => !empty($raw['premium']),
            ],
        ]);
        echo json_encode([
            'ok' => true,
            'message' => $domain . ' added to cart',
            'count' => ab_cart_count(),
            'total' => ab_cart_total(),
            'cart' => ab_cart_get(),
        ]);
        exit;
    }

    if ($type === 'plan') {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($raw['slug'] ?? ''))) ?? '';
        if ($slug === '') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid plan.']);
            exit;
        }
        $plan = null;
        foreach (ab_fetch_active_plans() as $p) {
            if ((string) $p['slug'] === $slug) {
                $plan = $p;
                break;
            }
        }
        if (!$plan) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Plan not found.']);
            exit;
        }
        $rawCycle = (string) ($raw['cycle'] ?? '1m');
        // Back-compat with the old binary cycle values
        $rawCycle = match ($rawCycle) {
            'monthly' => '1m',
            'yearly' => '1y',
            default => $rawCycle,
        };
        $cyclePricing = ab_plan_cycle_price($plan, $rawCycle);
        $cycle = $cyclePricing['cycle'];

        // Optional primary domain: an existing customer domain, or a domain
        // that was just added to this same cart as a 'domain' line item.
        $domain = strtolower(trim((string) ($raw['domain'] ?? '')));
        if ($domain !== '' && !preg_match('/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z]{2,})+$/', $domain)) {
            $domain = '';
        }

        ab_cart_add([
            'type' => 'plan',
            'key' => 'plan:' . $slug,
            'label' => $plan['name'] . ' (' . $cyclePricing['label'] . ')' . ($domain !== '' ? ' — ' . $domain : ''),
            'price' => $cyclePricing['price'],
            'meta' => [
                'slug' => $slug,
                'plan_slug' => $slug,
                'plan_id' => (int) $plan['id'],
                'cycle' => $cycle,
                'months' => $cyclePricing['months'],
                'domain' => $domain !== '' ? $domain : null,
                'disk_gb' => (int) ($plan['disk_gb'] ?? 10),
                'websites' => (int) ($plan['websites'] ?? 1),
                'db_slots' => (int) ($plan['db_slots'] ?? 1),
                'email_accounts' => (int) ($plan['email_accounts'] ?? 5),
                'features' => $plan['features'] ?? [],
            ],
        ]);
        echo json_encode([
            'ok' => true,
            'message' => $plan['name'] . ' added to cart',
            'count' => ab_cart_count(),
            'total' => ab_cart_total(),
            'cart' => ab_cart_get(),
        ]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Unknown cart item type.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
