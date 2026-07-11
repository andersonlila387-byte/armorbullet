<?php
/**
 * CLI / browser probe for aaPanel connectivity.
 * Usage: php tools/test_aapanel.php
 * Or open: http://localhost/hosting/tools/test_aapanel.php (local only recommended)
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/aapanel.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    header('Content-Type: text/html; charset=utf-8');
    // Soft lock: only allow when env=local
    $env = ab_config()['env'] ?? 'local';
    if ($env !== 'local') {
        http_response_code(403);
        echo 'Forbidden outside local env';
        exit;
    }
}

$result = ab_aapanel_probe_network();
$cfg = ab_aapanel_config();

if ($isCli) {
    echo "=== aaPanel connection test ===\n";
    echo 'URL: ' . ($result['url'] ?? $cfg['url']) . "\n";
    echo 'API key: ' . ($cfg['api_key'] !== '' ? '(set, ' . strlen($cfg['api_key']) . ' chars)' : '(NOT SET)') . "\n";
    echo 'verify_ssl: ' . ($cfg['verify_ssl'] ? 'yes' : 'no') . "\n\n";
    foreach ($result['steps'] as $step) {
        $mark = $step['ok'] ? '[OK]  ' : '[FAIL]';
        echo $mark . str_pad($step['name'], 12) . ' ' . $step['detail'] . "\n";
    }
    echo "\nSummary: " . $result['summary'] . "\n";
    echo 'Overall: ' . (!empty($result['ok']) ? 'PASS' : 'NEEDS ATTENTION') . "\n";
    exit(!empty($result['ok']) ? 0 : 1);
}

// HTML
$ok = !empty($result['ok']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>aaPanel connection test</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0B0C0A; color: #e6e9de; padding: 2rem; max-width: 40rem; margin: 0 auto; }
        h1 { font-weight: 600; font-size: 1.25rem; }
        .card { background: #121410; border: 1px solid #1e221a; padding: 1.25rem; margin: 1rem 0; }
        .ok { color: #6ee7b7; }
        .fail { color: #fca5a5; }
        .meta { color: #9ca3af; font-size: 0.85rem; }
        code { background: #1a1f16; padding: 0.1rem 0.35rem; }
        ul { list-style: none; padding: 0; margin: 0; }
        li { padding: 0.6rem 0; border-bottom: 1px solid #1e221a; font-size: 0.9rem; }
        .badge { display: inline-block; min-width: 3rem; font-weight: 700; font-size: 0.7rem; letter-spacing: 0.05em; }
    </style>
</head>
<body>
    <h1>aaPanel connection test</h1>
    <p class="meta">URL: <code><?= htmlspecialchars((string) ($result['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></p>
    <p class="meta">API key: <?= $cfg['api_key'] !== '' ? 'set (' . strlen($cfg['api_key']) . ' chars)' : '<span class="fail">not set</span>' ?></p>

    <div class="card">
        <ul>
            <?php foreach ($result['steps'] as $step): ?>
            <li>
                <span class="badge <?= !empty($step['ok']) ? 'ok' : 'fail' ?>"><?= !empty($step['ok']) ? 'OK' : 'FAIL' ?></span>
                <strong><?= htmlspecialchars($step['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                — <?= htmlspecialchars($step['detail'], ENT_QUOTES, 'UTF-8') ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <p class="<?= $ok ? 'ok' : 'fail' ?>"><strong><?= $ok ? 'PASS' : 'NEEDS ATTENTION' ?>:</strong>
        <?= htmlspecialchars($result['summary'], ENT_QUOTES, 'UTF-8') ?></p>

    <div class="card meta">
        <p><strong>To finish API auth:</strong></p>
        <ol style="padding-left:1.2rem;margin:0.5rem 0">
            <li>In aaPanel: <em>Panel settings → API</em> → enable API</li>
            <li>Copy the API key into <code>config/config.php</code> → <code>aapanel.api_key</code></li>
            <li>Whitelist this server’s public IP (the machine running this site)</li>
            <li>Re-run this test</li>
        </ol>
    </div>
</body>
</html>
