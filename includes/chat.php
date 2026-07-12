<?php
/**
 * Live chat — customer <-> AI (Gemini) <-> human support agent.
 * One open thread per customer; AI answers until it hands off to a human
 * (explicit request, Gemini error, or an admin sends a message).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/rbac.php';

const AB_CHAT_UPLOAD_DIR = 'uploads/chat';
const AB_CHAT_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const AB_CHAT_ALLOWED_TYPES = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG => 'png',
    IMAGETYPE_WEBP => 'webp',
    IMAGETYPE_GIF => 'gif',
];

/**
 * Validate + re-encode an uploaded chat image (same pattern as
 * ab_announcement_upload_image() in includes/announcements.php — sniff real
 * type via getimagesize(), re-encode through GD so only genuine pixel data
 * ever reaches disk, random filename).
 *
 * The returned URL is built from ab_mail_app_base() (canonical absolute site
 * URL), not ab_base_path() — attachments must resolve the same way whether
 * viewed from the main site (customer) or the separate support/ origin (agent).
 *
 * @return array{ok:bool,url?:string,path?:string,mime?:string,error?:string}
 */
function ab_chat_upload_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed.'];
    }
    if ((int) ($file['size'] ?? 0) > AB_CHAT_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image is too large (max 5 MB).'];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }

    $info = @getimagesize($tmp);
    if ($info === false || !isset(AB_CHAT_ALLOWED_TYPES[$info[2]])) {
        return ['ok' => false, 'error' => 'File is not a supported image (jpg, png, webp, gif).'];
    }
    $ext = AB_CHAT_ALLOWED_TYPES[$info[2]];
    $mime = (string) ($info['mime'] ?? 'image/' . $ext);

    $dir = dirname(__DIR__) . '/' . AB_CHAT_UPLOAD_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Could not create upload directory.'];
    }

    $image = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        IMAGETYPE_GIF => @imagecreatefromgif($tmp),
        default => false,
    };
    if ($image === false) {
        return ['ok' => false, 'error' => 'Could not read image data.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    // Quality 92 (not the announcement default of 85) — screenshots often
    // carry small text (error messages, DNS values) that needs to stay legible.
    $saved = match ($info[2]) {
        IMAGETYPE_JPEG => imagejpeg($image, $dest, 92),
        IMAGETYPE_PNG => imagepng($image, $dest, 4),
        IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($image, $dest, 92) : false,
        IMAGETYPE_GIF => imagegif($image, $dest),
        default => false,
    };
    imagedestroy($image);

    if (!$saved) {
        return ['ok' => false, 'error' => 'Could not save image.'];
    }

    require_once __DIR__ . '/mail.php';
    $url = rtrim(ab_mail_app_base(), '/') . '/' . AB_CHAT_UPLOAD_DIR . '/' . $filename;

    return ['ok' => true, 'url' => $url, 'path' => $dest, 'mime' => $mime];
}

/** @return array<string,mixed> */
function ab_chat_get_or_create_thread(int $customerId): array
{
    $stmt = ab_db()->prepare("SELECT * FROM chat_threads WHERE customer_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$customerId]);
    $thread = $stmt->fetch();
    if ($thread) {
        return $thread;
    }
    $ins = ab_db()->prepare("INSERT INTO chat_threads (customer_id, subject, status, mode) VALUES (?, 'Support chat', 'open', 'ai')");
    $ins->execute([$customerId]);
    return ab_chat_thread((int) ab_db()->lastInsertId());
}

/** @return array<string,mixed>|null */
function ab_chat_thread(int $id): ?array
{
    $stmt = ab_db()->prepare('SELECT * FROM chat_threads WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** @return list<array<string,mixed>> */
function ab_chat_messages(int $threadId, int $afterId = 0, int $limit = 200): array
{
    $limit = max(1, min(500, $limit));
    $stmt = ab_db()->prepare("SELECT * FROM chat_messages WHERE thread_id = :tid AND id > :after ORDER BY id ASC LIMIT $limit");
    $stmt->bindValue(':tid', $threadId, PDO::PARAM_INT);
    $stmt->bindValue(':after', $afterId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function ab_chat_send(
    int $threadId,
    string $senderType,
    ?int $senderId,
    string $body,
    ?string $attachmentUrl = null,
    ?string $attachmentMime = null
): int {
    $body = trim($body);
    if ($body === '' && $attachmentUrl === null) {
        return 0;
    }
    $trimmedBody = mb_substr($body, 0, 4000);
    $stmt = ab_db()->prepare('INSERT INTO chat_messages (thread_id, sender_type, sender_id, body, attachment_url, attachment_mime) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$threadId, $senderType, $senderId, $trimmedBody, $attachmentUrl, $attachmentMime]);
    $id = (int) ab_db()->lastInsertId();
    ab_db()->prepare('UPDATE chat_threads SET last_message_at = NOW(), updated_at = NOW() WHERE id = ?')->execute([$threadId]);

    require_once __DIR__ . '/chat_ws.php';
    ab_chat_ws_notify($threadId, [
        'id' => $id,
        'sender_type' => $senderType,
        'body' => $trimmedBody,
        'attachment_url' => $attachmentUrl,
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    return $id;
}

function ab_chat_mark_read(int $threadId, string $viewerType): void
{
    $senders = $viewerType === 'customer' ? "'admin','ai'" : "'customer'";
    $stmt = ab_db()->prepare("UPDATE chat_messages SET read_at = NOW() WHERE thread_id = ? AND sender_type IN ($senders) AND read_at IS NULL");
    $stmt->execute([$threadId]);
}

function ab_chat_unread_count(int $threadId, string $viewerType): int
{
    $senders = $viewerType === 'customer' ? "'admin','ai'" : "'customer'";
    $stmt = ab_db()->prepare("SELECT COUNT(*) FROM chat_messages WHERE thread_id = ? AND sender_type IN ($senders) AND read_at IS NULL");
    $stmt->execute([$threadId]);
    return (int) $stmt->fetchColumn();
}

function ab_chat_unread_count_for_customer(int $customerId): int
{
    $stmt = ab_db()->prepare("SELECT id FROM chat_threads WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$customerId]);
    $tid = (int) $stmt->fetchColumn();
    return $tid > 0 ? ab_chat_unread_count($tid, 'customer') : 0;
}

/**
 * Customer sends a message; if the thread is still AI-handled, Gemini answers
 * inline (falls back to human handoff on error or missing API key).
 * @param array{url:string,path:string,mime:string}|null $attachment
 * @return array<string,mixed> the (possibly updated) thread row
 */
function ab_chat_customer_send(int $customerId, string $body, ?array $attachment = null): array
{
    $thread = ab_chat_get_or_create_thread($customerId);
    $tid = (int) $thread['id'];
    ab_chat_send($tid, 'customer', $customerId, $body, $attachment['url'] ?? null, $attachment['mime'] ?? null);
    $thread = ab_chat_thread($tid) ?? $thread;

    if (($thread['mode'] ?? 'ai') === 'ai') {
        require_once __DIR__ . '/gemini.php';
        if (!ab_gemini_configured()) {
            // No AI configured — hand straight to a human, no fake reply.
            ab_db()->prepare("UPDATE chat_threads SET mode = 'human' WHERE id = ?")->execute([$tid]);
        } else {
            $history = [];
            foreach (ab_chat_messages($tid, 0, 30) as $m) {
                $text = (string) $m['body'];
                if (!empty($m['attachment_url'])) {
                    // History stays text-only — only the current turn's image is ever sent to Gemini.
                    $text = trim('[image attached] ' . $text);
                }
                if ($m['sender_type'] === 'customer') {
                    $history[] = ['role' => 'user', 'body' => $text];
                } elseif (in_array($m['sender_type'], ['ai', 'admin'], true)) {
                    $history[] = ['role' => 'assistant', 'body' => $text];
                }
            }
            $last = array_pop($history); // the message just sent — passed separately below

            $image = null;
            if ($attachment !== null && !empty($attachment['path']) && is_file($attachment['path'])) {
                $bytes = @file_get_contents($attachment['path']);
                if ($bytes !== false) {
                    $image = ['mime_type' => (string) $attachment['mime'], 'data' => base64_encode($bytes)];
                }
            }

            require_once __DIR__ . '/ai_knowledge.php';
            $systemPrompt = AB_GEMINI_SYSTEM_PROMPT . "\n\n" . ab_ai_knowledge_context();
            $reply = ab_gemini_reply($history, $last['body'] ?? $body, $image, $systemPrompt);

            if (!empty($reply['ok'])) {
                ab_chat_send($tid, 'ai', null, (string) $reply['text']);
            } else {
                error_log('ab_chat: gemini error — ' . ($reply['error'] ?? 'unknown'));
                ab_chat_send($tid, 'ai', null, "Sorry, I'm having trouble responding right now. I've connected you with our support team — they'll reply here shortly.");
                ab_db()->prepare("UPDATE chat_threads SET mode = 'human' WHERE id = ?")->execute([$tid]);
            }
        }
        $thread = ab_chat_thread($tid) ?? $thread;
    }

    if (($thread['mode'] ?? 'ai') === 'human') {
        ab_chat_notify_agents($tid, $body !== '' ? $body : '[image]');
    }
    return ab_chat_thread($tid) ?? $thread;
}

function ab_chat_request_human(int $threadId): void
{
    ab_db()->prepare("UPDATE chat_threads SET mode = 'human' WHERE id = ?")->execute([$threadId]);
    ab_chat_send($threadId, 'ai', null, 'Connecting you with our support team now — someone will be with you shortly.');
    ab_chat_notify_agents($threadId, 'Customer requested to speak with a human.');
}

/**
 * Email support about a thread waiting on a human — the assigned agent alone
 * if the thread has one, otherwise a broadcast to every eligible agent.
 * Throttled via chat_threads.support_notified_at: skips if already notified
 * for this "waiting turn" (cleared whenever an admin replies/takes/is transferred).
 */
function ab_chat_notify_agents(int $threadId, string $messageBody): void
{
    $thread = ab_chat_thread($threadId);
    if (!$thread || !empty($thread['support_notified_at'])) {
        return;
    }
    $custStmt = ab_db()->prepare('SELECT name, email FROM customers WHERE id = ? LIMIT 1');
    $custStmt->execute([(int) $thread['customer_id']]);
    $customer = $custStmt->fetch();
    if (!$customer) {
        return;
    }

    require_once __DIR__ . '/mail.php';
    $assignedId = (int) ($thread['assigned_admin_id'] ?? 0);
    if ($assignedId > 0) {
        $agentStmt = ab_db()->prepare('SELECT id, name, email FROM admins WHERE id = ? AND is_active = 1 LIMIT 1');
        $agentStmt->execute([$assignedId]);
        $agent = $agentStmt->fetch();
        if ($agent) {
            ab_mail_chat_agent_notify($agent, $thread, $customer, $messageBody);
        }
    } else {
        ab_mail_chat_needs_agent($thread, $customer, $messageBody);
    }
    ab_db()->prepare('UPDATE chat_threads SET support_notified_at = NOW() WHERE id = ?')->execute([$threadId]);
}

/**
 * Active admins allowed to own/manage chat threads (support + super_admin roles
 * per includes/rbac.php). Used for the "Transfer to…" picker and to compute
 * broadcast recipients for unassigned threads.
 * @return list<array<string,mixed>>
 */
function ab_chat_eligible_agents(): array
{
    $rows = ab_db()->query("SELECT id, name, email, role FROM admins WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
    return array_values(array_filter($rows, static function (array $row): bool {
        return in_array('communication.manage', ab_role_permissions((string) $row['role']), true);
    }));
}

function ab_chat_assign(int $threadId, int $adminId): void
{
    ab_db()->prepare('UPDATE chat_threads SET assigned_admin_id = ? WHERE id = ?')->execute([$adminId, $threadId]);
}

/** @return list<array<string,mixed>> */
function ab_chat_threads_admin(string $filter = 'open', int $limit = 100, int $currentAdminId = 0): array
{
    $sql = "SELECT ct.*, c.name AS customer_name, c.email AS customer_email,
                   a2.name AS assigned_name,
                   (SELECT body FROM chat_messages WHERE thread_id = ct.id ORDER BY id DESC LIMIT 1) AS last_body,
                   (SELECT COUNT(*) FROM chat_messages WHERE thread_id = ct.id AND sender_type = 'customer' AND read_at IS NULL) AS unread
            FROM chat_threads ct
            JOIN customers c ON c.id = ct.customer_id
            LEFT JOIN admins a2 ON a2.id = ct.assigned_admin_id";
    $where = [];
    $params = [];
    if ($filter === 'open') {
        $where[] = "ct.status = 'open'";
    } elseif ($filter === 'human') {
        $where[] = "ct.status = 'open' AND ct.mode = 'human'";
    } elseif ($filter === 'closed') {
        $where[] = "ct.status = 'closed'";
    } elseif ($filter === 'unassigned') {
        $where[] = "ct.status = 'open' AND ct.assigned_admin_id IS NULL";
    } elseif ($filter === 'mine') {
        $where[] = 'ct.status = \'open\' AND ct.assigned_admin_id = ?';
        $params[] = $currentAdminId;
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $limit = max(1, min(200, $limit));
    $sql .= " ORDER BY COALESCE(ct.last_message_at, ct.updated_at) DESC LIMIT $limit";
    $stmt = ab_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** @param array{url:string,path:string,mime:string}|null $attachment */
function ab_chat_admin_send(int $threadId, int $adminId, string $body, ?array $attachment = null): void
{
    ab_chat_send($threadId, 'admin', $adminId, $body, $attachment['url'] ?? null, $attachment['mime'] ?? null);
    $thread = ab_chat_thread($threadId);
    if ($thread && empty($thread['assigned_admin_id'])) {
        ab_chat_assign($threadId, $adminId);
    }
    ab_db()->prepare("UPDATE chat_threads SET mode = 'human', support_notified_at = NULL WHERE id = ?")->execute([$threadId]);

    $custStmt = ab_db()->prepare('SELECT name, email FROM customers WHERE id = ? LIMIT 1');
    $custStmt->execute([(int) ($thread['customer_id'] ?? 0)]);
    $customer = $custStmt->fetch();
    if ($customer) {
        require_once __DIR__ . '/mail.php';
        ab_mail_chat_reply($customer, $body !== '' ? $body : '[image]');
    }
}

function ab_chat_set_mode(int $threadId, string $mode): void
{
    if (!in_array($mode, ['ai', 'human'], true)) {
        return;
    }
    ab_db()->prepare('UPDATE chat_threads SET mode = ? WHERE id = ?')->execute([$mode, $threadId]);
}

function ab_chat_set_status(int $threadId, string $status): void
{
    if (!in_array($status, ['open', 'closed'], true)) {
        return;
    }
    ab_db()->prepare('UPDATE chat_threads SET status = ? WHERE id = ?')->execute([$status, $threadId]);
}

function ab_chat_total_unread_admin(): int
{
    $stmt = ab_db()->query(
        "SELECT COUNT(*) FROM chat_messages m
         JOIN chat_threads t ON t.id = m.thread_id
         WHERE m.sender_type = 'customer' AND m.read_at IS NULL AND t.status = 'open'"
    );
    return (int) $stmt->fetchColumn();
}

function ab_chat_sender_label(string $type): string
{
    return match ($type) {
        'admin' => 'Support',
        'ai' => 'Armor AI',
        'customer' => 'You',
        default => 'System',
    };
}
