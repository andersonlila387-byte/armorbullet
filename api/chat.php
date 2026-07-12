<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/chat.php';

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
    $thread = ab_chat_get_or_create_thread($cid);
    $after = (int) ($_GET['after'] ?? 0);
    $messages = ab_chat_messages((int) $thread['id'], $after);
    if ($after === 0) {
        ab_chat_mark_read((int) $thread['id'], 'customer');
    }
    echo json_encode([
        'ok' => true,
        'thread' => ['id' => (int) $thread['id'], 'mode' => $thread['mode'], 'status' => $thread['status']],
        'messages' => array_map(static function (array $m) {
            return [
                'id' => (int) $m['id'],
                'sender_type' => $m['sender_type'],
                'body' => $m['body'],
                'attachment_url' => $m['attachment_url'] ?? null,
                'created_at' => $m['created_at'],
            ];
        }, $messages),
    ]);
    exit;
}

if ($method === 'POST') {
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($raw)) {
        $raw = $_POST;
    }
    $action = (string) ($raw['action'] ?? 'send');

    if ($action === 'send') {
        $body = trim((string) ($raw['body'] ?? ''));
        $attachment = null;
        if (!empty($_FILES['image'])) {
            $upload = ab_chat_upload_image($_FILES['image']);
            if (empty($upload['ok'])) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => (string) ($upload['error'] ?? 'Upload failed.')]);
                exit;
            }
            $attachment = $upload;
        }
        if ($body === '' && $attachment === null) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Message is empty.']);
            exit;
        }
        $thread = ab_chat_customer_send($cid, $body, $attachment);
        $messages = ab_chat_messages((int) $thread['id'], (int) ($raw['after'] ?? 0));
        echo json_encode([
            'ok' => true,
            'thread' => ['id' => (int) $thread['id'], 'mode' => $thread['mode'], 'status' => $thread['status']],
            'messages' => array_map(static function (array $m) {
                return [
                    'id' => (int) $m['id'],
                    'sender_type' => $m['sender_type'],
                    'body' => $m['body'],
                    'created_at' => $m['created_at'],
                ];
            }, $messages),
        ]);
        exit;
    }

    if ($action === 'request_human') {
        $thread = ab_chat_get_or_create_thread($cid);
        ab_chat_request_human((int) $thread['id']);
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
