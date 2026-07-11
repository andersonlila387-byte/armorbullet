<?php
/**
 * Issue expiring FM token and redirect to panel/fm?t=...
 * POST: service_id + csrf (from account pages)
 * GET: requires login + service_id — issues token then redirects
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/fm_session.php';

ab_require_customer();
$customer = ab_customer();
if (!$customer) {
    header('Location: ' . ab_auth_url('login'));
    exit;
}

$cid = (int) $customer['id'];
$serviceId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
        header('Location: ' . ab_account_url('hosting'));
        exit;
    }
    $serviceId = (int) ($_POST['service_id'] ?? 0);
} else {
    $serviceId = (int) ($_GET['id'] ?? $_GET['service_id'] ?? 0);
}

if ($serviceId < 1) {
    ab_flash('error', 'Missing project.');
    header('Location: ' . ab_account_url('hosting'));
    exit;
}

$issued = ab_fm_issue_token($serviceId, $cid);
if (empty($issued['ok'])) {
    ab_flash('error', $issued['error'] ?? 'Could not open file manager');
    header('Location: ' . ab_account_url('hosting'));
    exit;
}

header('Location: ' . $issued['url']);
header('Cache-Control: no-store');
exit;
