<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

ab_session_start();
if (!ab_customer_logged_in() || !ab_customer()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign in required.']);
    exit;
}

$customer = ab_customer();
$cid = (int) $customer['id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $limit = (int) ($_GET['limit'] ?? 15);
    $unreadOnly = !empty($_GET['unread']);
    echo json_encode([
        'ok' => true,
        'unread' => ab_notif_unread_count($cid),
        'notifications' => ab_notif_list($cid, $limit, $unreadOnly),
    ]);
    exit;
}

if ($method === 'POST') {
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($raw)) {
        $raw = $_POST;
    }
    $action = (string) ($raw['action'] ?? 'read');

    if ($action === 'read_all') {
        $n = ab_notif_mark_all_read($cid);
        echo json_encode(['ok' => true, 'marked' => $n, 'unread' => 0]);
        exit;
    }

    if ($action === 'read') {
        $id = (int) ($raw['id'] ?? 0);
        $ok = $id > 0 && ab_notif_mark_read($cid, $id);
        echo json_encode([
            'ok' => $ok,
            'unread' => ab_notif_unread_count($cid),
        ]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
