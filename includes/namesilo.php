<?php
/**
 * NameSilo API client (check availability + register).
 * Docs: https://www.namesilo.com/api-reference
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_namesilo_config(): array
{
    $c = ab_config()['namesilo'] ?? [];
    return [
        'api_key' => (string) ($c['api_key'] ?? ''),
        'base_url' => rtrim((string) ($c['base_url'] ?? 'https://www.namesilo.com/api'), '/'),
        'sandbox' => !empty($c['sandbox']),
    ];
}

function ab_namesilo_enabled(): bool
{
    return ab_namesilo_config()['api_key'] !== '';
}

/**
 * @return array{ok:bool,code?:int,detail?:string,raw?:string,xml?:SimpleXMLElement|null}
 */
function ab_namesilo_request(string $operation, array $params = []): array
{
    $cfg = ab_namesilo_config();
    if ($cfg['api_key'] === '') {
        return ['ok' => false, 'detail' => 'NameSilo API key not configured', 'code' => 0];
    }
    $query = array_merge([
        'version' => '1',
        'type' => 'xml',
        'key' => $cfg['api_key'],
    ], $params);
    $url = $cfg['base_url'] . '/' . ltrim($operation, '/') . '?' . http_build_query($query);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'ArmorbulletHost/1.0',
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $raw === '') {
        return ['ok' => false, 'detail' => $err ?: 'Empty NameSilo response', 'code' => $http];
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($raw);
    if ($xml === false) {
        return ['ok' => false, 'detail' => 'Invalid XML from NameSilo', 'raw' => $raw, 'code' => $http];
    }

    $code = (int) ($xml->reply->code ?? 0);
    $detail = trim((string) ($xml->reply->detail ?? ''));
    // 300 = Successful API operation
    $ok = ($code === 300);
    return [
        'ok' => $ok,
        'code' => $code,
        'detail' => $detail,
        'raw' => $raw,
        'xml' => $xml,
    ];
}

/**
 * Check domains — returns map domain => available bool + optional price.
 *
 * @param list<string> $domains e.g. ['example.com','example.net']
 * @return array{ok:bool,results:list<array{domain:string,available:bool,price?:float,premium?:bool}>,error?:string,live:bool}
 */
function ab_namesilo_check_availability(array $domains): array
{
    $domains = array_values(array_unique(array_filter(array_map(
        static fn ($d) => strtolower(trim((string) $d)),
        $domains
    ))));
    if ($domains === []) {
        return ['ok' => false, 'results' => [], 'error' => 'No domains', 'live' => false];
    }

    if (!ab_namesilo_enabled()) {
        return ['ok' => false, 'results' => [], 'error' => 'NameSilo not configured', 'live' => false];
    }

    // NameSilo checkRegisterAvailability accepts comma-separated domains
    $res = ab_namesilo_request('checkRegisterAvailability', [
        'domains' => implode(',', $domains),
    ]);

    if (!$res['ok'] || empty($res['xml'])) {
        return [
            'ok' => false,
            'results' => [],
            'error' => $res['detail'] ?? 'NameSilo check failed',
            'live' => true,
            'code' => $res['code'] ?? 0,
        ];
    }

    $xml = $res['xml'];
    $out = [];

    // Available domains
    if (isset($xml->reply->available->domain)) {
        foreach ($xml->reply->available->domain as $node) {
            $name = strtolower(trim((string) $node));
            $price = isset($node['price']) ? (float) $node['price'] : null;
            $out[$name] = [
                'domain' => $name,
                'available' => true,
                'price' => $price,
                'premium' => isset($node['premium']) && (string) $node['premium'] === '1',
            ];
        }
    }
    // Unavailable
    if (isset($xml->reply->unavailable->domain)) {
        foreach ($xml->reply->unavailable->domain as $node) {
            $name = strtolower(trim((string) $node));
            $out[$name] = [
                'domain' => $name,
                'available' => false,
                'price' => null,
                'premium' => false,
            ];
        }
    }
    // Invalid
    if (isset($xml->reply->invalid->domain)) {
        foreach ($xml->reply->invalid->domain as $node) {
            $name = strtolower(trim((string) $node));
            $out[$name] = [
                'domain' => $name,
                'available' => false,
                'price' => null,
                'premium' => false,
            ];
        }
    }

    $results = [];
    foreach ($domains as $d) {
        if (isset($out[$d])) {
            $results[] = $out[$d];
        } else {
            $results[] = ['domain' => $d, 'available' => false, 'price' => null, 'premium' => false];
        }
    }

    return ['ok' => true, 'results' => $results, 'live' => true];
}

/**
 * Register a domain (1 year default).
 * Contact fields required by NameSilo — from customer profile / config defaults.
 *
 * @return array{ok:bool,detail?:string,order_id?:string,code?:int}
 */
function ab_namesilo_register(string $domain, array $contact, int $years = 1): array
{
    $domain = strtolower(trim($domain));
    $years = max(1, min(10, $years));
    if (!ab_namesilo_enabled()) {
        return ['ok' => false, 'detail' => 'NameSilo not configured'];
    }

    $defaults = ab_config()['namesilo']['contact'] ?? [];
    $c = array_merge([
        'fn' => 'Customer',
        'ln' => 'User',
        'ad' => 'Address',
        'cy' => 'City',
        'st' => 'State',
        'zp' => '00000',
        'ct' => 'US',
        'em' => 'support@armorbullet.host',
        'ph' => '0000000000',
    ], $defaults, $contact);

    $params = [
        'domain' => $domain,
        'years' => $years,
        'private' => 1,
        'auto_renew' => 0,
        'fn' => $c['fn'],
        'ln' => $c['ln'],
        'ad' => $c['ad'],
        'cy' => $c['cy'],
        'st' => $c['st'],
        'zp' => $c['zp'],
        'ct' => $c['ct'],
        'em' => $c['em'],
        'ph' => $c['ph'],
    ];

    $res = ab_namesilo_request('registerDomain', $params);
    if (!$res['ok']) {
        return [
            'ok' => false,
            'detail' => $res['detail'] ?? 'Register failed',
            'code' => $res['code'] ?? 0,
        ];
    }
    $orderId = trim((string) ($res['xml']->reply->order_amount ?? $res['xml']->reply->message ?? ''));
    return [
        'ok' => true,
        'detail' => $res['detail'] ?? 'Registered',
        'order_id' => $orderId !== '' ? $orderId : ('ns-' . time()),
        'code' => 300,
    ];
}
