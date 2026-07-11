<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once dirname(__DIR__) . '/includes/cart.php';

$q = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    $q = (string) ($raw['q'] ?? $raw['domain'] ?? $_POST['q'] ?? '');
} else {
    $q = (string) ($_GET['q'] ?? $_GET['domain'] ?? '');
}

$q = trim($q);
if ($q === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Enter a domain name to search.']);
    exit;
}

$results = ab_domain_search($q);
if ($results === []) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Use letters, numbers, or hyphens (min 2 characters).']);
    exit;
}

$live = false;
foreach ($results as $r) {
    if (!empty($r['live'])) {
        $live = true;
        break;
    }
}
if (!$live && function_exists('ab_domain_search_is_live')) {
    $live = ab_domain_search_is_live();
}

echo json_encode([
    'ok' => true,
    'query' => $q,
    'results' => $results,
    'live' => $live,
    'note' => $live
        ? 'Live availability via NameSilo.'
        : 'Availability is simulated — add namesilo.api_key in config for live checks.',
], JSON_UNESCAPED_UNICODE);
