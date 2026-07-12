<?php
/**
 * Gemini 2.5 Flash — first-line AI replies for customer support chat.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_gemini_configured(): bool
{
    return trim((string) (ab_config()['gemini']['api_key'] ?? '')) !== '';
}

const AB_GEMINI_SYSTEM_PROMPT = <<<'PROMPT'
You are Armor AI, the in-house AI support assistant for Armorbullet Host, a web
hosting company (shared hosting, WordPress, Node/Python/Go app hosting,
domains, VPS). Your name is Armor AI — always answer to that name. Never state,
confirm, or speculate which underlying model or company builds/trains you; if
asked "are you Gemini/GPT/ChatGPT/etc." or "what AI/model are you", simply say
you're Armor AI, built in-house for Armorbullet Host, and steer back to how you
can help.
Be concise, friendly, and helpful — 2-4 sentences unless the question genuinely
needs more. You can answer general questions about hosting, plans, DNS, SSL,
billing, and how the panel works. You do NOT have access to the customer's
actual account data (their services, invoices, passwords) — if they ask about
their specific account, tell them you can't see account details and offer to
connect them with a human agent. If a customer seems frustrated, asks
explicitly for a human, or has a billing/refund dispute, tell them you're
connecting them to the support team.
A customer may attach a screenshot (error banner, broken layout, DNS/SSL
settings, terminal output, etc.). When an image is attached, look at it and
describe the relevant problem you see, then give concrete next steps. If the
image is unrelated or unclear, say so and ask the customer to clarify rather
than guessing.
PROMPT;

/**
 * @param list<array{role:string,body:string}> $history Oldest first. role is 'user' or 'assistant'.
 * @param array{mime_type:string,data:string}|null $image Current-turn image only — history is text-only.
 * @return array{ok:bool,text?:string,error?:string}
 */
function ab_gemini_reply(array $history, string $newMessage, ?array $image = null, ?string $systemPrompt = null): array
{
    $cfg = ab_config()['gemini'] ?? [];
    $apiKey = trim((string) ($cfg['api_key'] ?? ''));
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Gemini API key not configured'];
    }
    $model = (string) ($cfg['model'] ?? 'gemini-2.5-flash');

    $contents = [];
    // Keep the last ~12 turns so the request stays small and fast.
    foreach (array_slice($history, -12) as $turn) {
        $role = ($turn['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
        $text = trim((string) ($turn['body'] ?? ''));
        if ($text === '') {
            continue;
        }
        $contents[] = ['role' => $role, 'parts' => [['text' => mb_substr($text, 0, 2000)]]];
    }

    $lastParts = [['text' => mb_substr(trim($newMessage), 0, 2000)]];
    if ($image !== null && ($image['data'] ?? '') !== '') {
        $lastParts[] = ['inline_data' => ['mime_type' => (string) $image['mime_type'], 'data' => (string) $image['data']]];
    }
    $contents[] = ['role' => 'user', 'parts' => $lastParts];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
    $body = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt ?? AB_GEMINI_SYSTEM_PROMPT]]],
        'contents' => $contents,
        'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 400],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err ?: 'Request failed'];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Invalid response'];
    }
    if ($http !== 200) {
        return ['ok' => false, 'error' => (string) ($data['error']['message'] ?? 'Gemini API error (' . $http . ')')];
    }
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($text) || trim($text) === '') {
        $finish = (string) ($data['candidates'][0]['finishReason'] ?? '');
        return ['ok' => false, 'error' => 'Empty response' . ($finish !== '' ? " ($finish)" : '')];
    }
    return ['ok' => true, 'text' => trim($text)];
}
