<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/_bootstrap.php';

if (!ab_admin_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign in required.']);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    echo json_encode(['ok' => true, 'results' => []]);
    exit;
}
$like = '%' . $q . '%';
$results = [];

if (ab_admin_can('customers.view')) {
    try {
        $stmt = ab_db()->prepare("SELECT id, name, email, phone FROM customers WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id DESC LIMIT 6");
        $stmt->execute([$like, $like, $like]);
        $results['customers'] = $stmt->fetchAll();
    } catch (Throwable $e) {
        $results['customers'] = [];
    }
}

if (ab_admin_can('domains.view')) {
    try {
        $stmt = ab_db()->prepare(
            "SELECT d.domain_name, c.email AS customer_email
             FROM customer_domains d LEFT JOIN customers c ON c.id = d.customer_id
             WHERE d.domain_name LIKE ? ORDER BY d.created_at DESC LIMIT 6"
        );
        $stmt->execute([$like]);
        $results['domains'] = $stmt->fetchAll();
    } catch (Throwable $e) {
        $results['domains'] = [];
    }
}

if (ab_admin_can('services.view')) {
    try {
        $stmt = ab_db()->prepare(
            "SELECT s.id, s.domain_name, s.label, s.status, s.service_type, c.email AS customer_email
             FROM customer_services s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.domain_name LIKE ? OR s.label LIKE ? ORDER BY s.id DESC LIMIT 6"
        );
        $stmt->execute([$like, $like]);
        $results['hosting'] = $stmt->fetchAll();
    } catch (Throwable $e) {
        $results['hosting'] = [];
    }
}

if (ab_admin_can('invoices.view')) {
    try {
        $stmt = ab_db()->prepare(
            "SELECT i.id, i.invoice_number, i.status, i.total, i.currency, c.email AS customer_email
             FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.invoice_number LIKE ? OR c.email LIKE ? ORDER BY i.id DESC LIMIT 6"
        );
        $stmt->execute([$like, $like]);
        $results['invoices'] = $stmt->fetchAll();
    } catch (Throwable $e) {
        $results['invoices'] = [];
    }
}

echo json_encode(['ok' => true, 'results' => $results]);
