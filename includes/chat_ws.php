<?php
/**
 * Real-time push bridge to chat-ws/server.js (Node). PHP never holds
 * WebSocket connections itself — it only mints short-lived signed tokens for
 * the browser to present to Node, and fires a local notify call whenever a
 * message is saved. If chat_ws isn't configured or the Node process is down,
 * every function here fails silently — chat keeps working via the existing
 * polling fallback in each client page.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_chat_ws_configured(): bool
{
    $cfg = ab_config()['chat_ws'] ?? [];
    return !empty($cfg['enabled'])
        && trim((string) ($cfg['secret'] ?? '')) !== ''
        && trim((string) ($cfg['broadcast_url'] ?? '')) !== '';
}

/**
 * Mint a signed token for the browser to present when opening the WebSocket.
 * Verified independently by chat-ws/server.js using the same shared secret —
 * Node never touches the database or PHP session to check this.
 *
 * @param 'thread'|'agent' $scope 'thread' = this one customer's own thread;
 *   'agent' = a logged-in support/super_admin watching all thread activity.
 */
function ab_chat_ws_token(string $scope, int $threadId = 0): string
{
    $cfg = ab_config()['chat_ws'] ?? [];
    $secret = (string) ($cfg['secret'] ?? '');
    $maxAge = (int) ($cfg['token_max_age'] ?? 14400);
    $exp = time() + max(60, $maxAge);
    $payload = $scope . ':' . $threadId . ':' . $exp;
    $sig = hash_hmac('sha256', $payload, $secret);
    $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    return $payloadB64 . '.' . $sig;
}

/**
 * @return array{public_url:string,token:string}|null null when not configured
 *   (caller should skip trying to connect at all and just rely on polling).
 */
function ab_chat_ws_client_config(string $scope, int $threadId = 0): ?array
{
    if (!ab_chat_ws_configured()) {
        return null;
    }
    $cfg = ab_config()['chat_ws'];
    $publicUrl = trim((string) ($cfg['public_url'] ?? ''));
    if ($publicUrl === '') {
        return null;
    }
    return ['public_url' => $publicUrl, 'token' => ab_chat_ws_token($scope, $threadId)];
}

/**
 * Fire-and-forget notify to the Node process. Short timeout, never throws —
 * a down/unconfigured Node process must never slow down or break a chat send.
 * @param array<string,mixed> $message
 */
function ab_chat_ws_notify(int $threadId, array $message): void
{
    if (!ab_chat_ws_configured()) {
        return;
    }
    $cfg = ab_config()['chat_ws'];
    $url = (string) $cfg['broadcast_url'];
    $secret = (string) $cfg['secret'];
    try {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['thread_id' => $threadId, 'message' => $message], JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Broadcast-Secret: ' . $secret],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => 1200,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
        ]);
        curl_exec($ch);
        curl_close($ch);
    } catch (Throwable $e) {
        error_log('ab_chat_ws_notify: ' . $e->getMessage());
    }
}
