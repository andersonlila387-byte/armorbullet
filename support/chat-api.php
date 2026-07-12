<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/chat.php';

if (!ab_admin_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign in required.']);
    exit;
}
if (!ab_admin_can('communication.view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Not permitted.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['threads'])) {
        $filter = (string) ($_GET['filter'] ?? 'open');
        echo json_encode(['ok' => true, 'threads' => ab_chat_threads_admin($filter, 100, ab_current_admin_id())]);
        exit;
    }
    $tid = (int) ($_GET['thread'] ?? 0);
    if ($tid < 1) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Missing thread id.']);
        exit;
    }
    $thread = ab_chat_thread($tid);
    if (!$thread) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Thread not found.']);
        exit;
    }
    $after = (int) ($_GET['after'] ?? 0);
    $messages = ab_chat_messages($tid, $after);
    ab_chat_mark_read($tid, 'admin');
    echo json_encode([
        'ok' => true,
        'thread' => $thread,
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
    if (!ab_csrf_check((string) ($raw['csrf'] ?? ''))) {
        http_response_code(419);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }
    if (!ab_admin_can('communication.manage')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Not permitted.']);
        exit;
    }
    $tid = (int) ($raw['thread'] ?? 0);
    $thread = $tid > 0 ? ab_chat_thread($tid) : null;
    if (!$thread) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Thread not found.']);
        exit;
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
        ab_chat_admin_send($tid, ab_current_admin_id(), $body, $attachment);
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'chat_reply', 'chat_thread', $tid, 'Replied in chat thread #' . $tid);
    } elseif ($action === 'mode') {
        ab_chat_set_mode($tid, (string) ($raw['mode'] ?? 'human'));
    } elseif ($action === 'close') {
        ab_chat_set_status($tid, 'closed');
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'chat_close', 'chat_thread', $tid, 'Closed chat thread #' . $tid);
    } elseif ($action === 'reopen') {
        ab_chat_set_status($tid, 'open');
    } elseif ($action === 'take') {
        ab_chat_assign($tid, ab_current_admin_id());
        ab_db()->prepare('UPDATE chat_threads SET support_notified_at = NULL WHERE id = ?')->execute([$tid]);
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'chat_take', 'chat_thread', $tid, 'Took chat thread #' . $tid);
    } elseif ($action === 'transfer') {
        $targetId = (int) ($raw['agent_id'] ?? 0);
        $eligible = ab_chat_eligible_agents();
        $target = null;
        foreach ($eligible as $a) {
            if ((int) $a['id'] === $targetId) {
                $target = $a;
                break;
            }
        }
        if (!$target) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Not a valid agent to transfer to.']);
            exit;
        }
        ab_chat_assign($tid, $targetId);
        ab_db()->prepare('UPDATE chat_threads SET support_notified_at = NULL WHERE id = ?')->execute([$tid]);
        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'chat_transfer', 'chat_thread', $tid, 'Transferred chat thread #' . $tid . ' to ' . $target['name']);

        $custStmt = ab_db()->prepare('SELECT name, email FROM customers WHERE id = ? LIMIT 1');
        $custStmt->execute([(int) $thread['customer_id']]);
        $customer = $custStmt->fetch();
        if ($customer) {
            require_once dirname(__DIR__) . '/includes/mail.php';
            ab_mail_chat_transfer($target, ab_chat_thread($tid) ?? $thread, $customer);
        }
    } else {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
        exit;
    }

    $thread = ab_chat_thread($tid);
    $messages = ab_chat_messages($tid, (int) ($raw['after'] ?? 0));
    echo json_encode([
        'ok' => true,
        'thread' => $thread,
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

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
