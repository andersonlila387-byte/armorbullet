<?php
/**
 * Session cart — plans, domains, add-ons.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_cart_boot(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $config = ab_config();
        session_name($config['session_name'] ?? 'ab_host_sess');
        session_start();
    }
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = ['items' => [], 'currency' => 'USD'];
    }
}

/** @return array{items:list<array<string,mixed>>,currency:string} */
function ab_cart_get(): array
{
    ab_cart_boot();
    return $_SESSION['cart'];
}

function ab_cart_count(): int
{
    $cart = ab_cart_get();
    return count($cart['items'] ?? []);
}

function ab_cart_clear(): void
{
    ab_cart_boot();
    $_SESSION['cart'] = ['items' => [], 'currency' => 'USD'];
}

/**
 * @param array{type:string,key:string,label:string,price:float,meta?:array} $item
 */
function ab_cart_add(array $item): void
{
    ab_cart_boot();
    $type = (string) ($item['type'] ?? 'other');
    $key = (string) ($item['key'] ?? '');
    if ($key === '') {
        return;
    }

    // One plan at a time; domains unique by name
    $items = $_SESSION['cart']['items'];
    if ($type === 'plan') {
        $items = array_values(array_filter($items, static fn ($i) => ($i['type'] ?? '') !== 'plan'));
    }
    // Replace same key
    $items = array_values(array_filter($items, static fn ($i) => ($i['key'] ?? '') !== $key));

    $items[] = [
        'type' => $type,
        'key' => $key,
        'label' => (string) ($item['label'] ?? $key),
        'price' => round((float) ($item['price'] ?? 0), 2),
        'meta' => $item['meta'] ?? [],
        'added_at' => date('c'),
    ];
    $_SESSION['cart']['items'] = $items;
}

function ab_cart_remove(string $key): bool
{
    ab_cart_boot();
    $before = count($_SESSION['cart']['items']);
    $_SESSION['cart']['items'] = array_values(array_filter(
        $_SESSION['cart']['items'],
        static fn ($i) => ($i['key'] ?? '') !== $key
    ));
    return count($_SESSION['cart']['items']) < $before;
}

/**
 * Apply a promo code — represented as a negative-price 'discount' cart item
 * so ab_cart_total() and invoice creation need zero changes.
 *
 * @return array{ok:bool,error?:string,discount?:float}
 */
function ab_cart_apply_promo(string $code): array
{
    require_once __DIR__ . '/promo.php';
    ab_cart_remove('promo');
    $subtotal = ab_cart_total();
    $result = ab_promo_validate($code, $subtotal);
    if (empty($result['ok'])) {
        return $result;
    }
    $promo = $result['promo'];
    ab_cart_add([
        'type' => 'discount',
        'key' => 'promo',
        'label' => 'Promo: ' . $promo['code'] . ' (−' . ($promo['type'] === 'percent' ? $promo['value'] . '%' : ab_money((float) $promo['value'])) . ')',
        'price' => -1 * (float) $result['discount'],
        'meta' => ['promo_id' => (int) $promo['id'], 'code' => (string) $promo['code']],
    ]);
    return ['ok' => true, 'discount' => (float) $result['discount']];
}

function ab_cart_remove_promo(): void
{
    ab_cart_remove('promo');
}

function ab_cart_promo_item(): ?array
{
    foreach (ab_cart_get()['items'] as $i) {
        if (($i['key'] ?? '') === 'promo') {
            return $i;
        }
    }
    return null;
}

function ab_cart_total(): float
{
    $sum = 0.0;
    foreach (ab_cart_get()['items'] as $i) {
        $sum += (float) ($i['price'] ?? 0);
    }
    return round($sum, 2);
}

/** Default TLD prices (USD / year) until registrar API is wired. */
function ab_domain_tld_prices(): array
{
    return [
        'com' => 12.99,
        'net' => 14.99,
        'org' => 13.99,
        'io'  => 39.99,
        'co'  => 24.99,
        'dev' => 14.99,
        'app' => 16.99,
        'xyz' => 2.99,
        'online' => 5.99,
        'store' => 9.99,
    ];
}

/**
 * Check domain availability — NameSilo when configured, else deterministic mock.
 *
 * @return list<array{domain:string,tld:string,available:bool,price:float,premium:bool,exact?:bool,live?:bool}>
 */
function ab_domain_search(string $query, array $tlds = []): array
{
    $query = strtolower(trim($query));
    $query = preg_replace('/^https?:\/\//', '', $query) ?? $query;
    $query = preg_replace('/^www\./', '', $query) ?? $query;
    $query = rtrim($query, './');

    $sld = $query;
    $forcedTld = null;
    if (str_contains($query, '.')) {
        $parts = explode('.', $query);
        $forcedTld = array_pop($parts);
        $sld = implode('.', $parts);
    }

    $sld = preg_replace('/[^a-z0-9\-]/', '', $sld) ?? '';
    $sld = trim($sld, '-');
    if ($sld === '' || strlen($sld) < 2) {
        return [];
    }

    $prices = ab_domain_tld_prices();
    if ($tlds === []) {
        $tlds = array_keys($prices);
    }

    $domainList = [];
    foreach ($tlds as $tld) {
        $tld = strtolower((string) $tld);
        if (!isset($prices[$tld])) {
            continue;
        }
        $domainList[] = $sld . '.' . $tld;
    }

    $liveMap = [];
    $live = false;
    require_once __DIR__ . '/namesilo.php';
    if (function_exists('ab_namesilo_enabled') && ab_namesilo_enabled()) {
        // NameSilo batch limit — chunk
        $chunks = array_chunk($domainList, 20);
        foreach ($chunks as $chunk) {
            $res = ab_namesilo_check_availability($chunk);
            if (!empty($res['ok']) && !empty($res['results'])) {
                $live = true;
                foreach ($res['results'] as $row) {
                    $liveMap[strtolower((string) $row['domain'])] = $row;
                }
            }
        }
    }

    $out = [];
    foreach ($tlds as $tld) {
        $tld = strtolower((string) $tld);
        if (!isset($prices[$tld])) {
            continue;
        }
        $domain = $sld . '.' . $tld;
        $exact = ($forcedTld !== null && $tld === strtolower((string) $forcedTld));

        if (isset($liveMap[$domain])) {
            $lr = $liveMap[$domain];
            $available = !empty($lr['available']);
            $premium = !empty($lr['premium']);
            $price = isset($lr['price']) && $lr['price'] !== null
                ? (float) $lr['price']
                : ($premium ? round($prices[$tld] * 8, 2) : $prices[$tld]);
            $out[] = [
                'domain' => $domain,
                'tld' => $tld,
                'sld' => $sld,
                'available' => $available,
                'price' => $price,
                'premium' => $premium,
                'exact' => $exact,
                'currency' => 'USD',
                'period' => 'year',
                'live' => true,
            ];
            continue;
        }

        // Mock fallback
        $h = hexdec(substr(hash('crc32b', $domain . '|ab'), 0, 4));
        $available = ($h % 10) > 2;
        $premium = $available && strlen($sld) <= 3;
        $price = $premium ? round($prices[$tld] * 8, 2) : $prices[$tld];
        $out[] = [
            'domain' => $domain,
            'tld' => $tld,
            'sld' => $sld,
            'available' => $available,
            'price' => $price,
            'premium' => $premium,
            'exact' => $exact,
            'currency' => 'USD',
            'period' => 'year',
            'live' => $live,
        ];
    }

    usort($out, static function ($a, $b) {
        if (!empty($a['exact']) !== !empty($b['exact'])) {
            return !empty($a['exact']) ? -1 : 1;
        }
        if ($a['available'] === $b['available']) {
            return $a['price'] <=> $b['price'];
        }
        return $a['available'] ? -1 : 1;
    });

    return $out;
}

/** True if last search layer used live registrar (best-effort flag via any live row). */
function ab_domain_search_is_live(): bool
{
    return function_exists('ab_namesilo_enabled') && ab_namesilo_enabled();
}
