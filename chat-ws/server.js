/**
 * Armorbullet Host — live chat real-time push.
 *
 * One long-running process (run via PM2 in production, `node server.js` for
 * local dev) that:
 *   1. Accepts WebSocket connections from chat pages (customer widget, agent
 *      thread view, agent desktop inbox) and holds them open.
 *   2. Accepts a local-only HTTP POST from PHP (includes/chat_ws.php ->
 *      ab_chat_ws_notify(), called from includes/chat.php's ab_chat_send())
 *      whenever a message is saved, and fans it out to the right sockets.
 *
 * PHP never talks to this process's WebSocket side directly — it only ever
 * does a short-timeout POST to /broadcast. If this process is down, PHP's
 * notify call fails silently and chat keeps working via the existing
 * polling fallback baked into every client page. This process holding no
 * database connection and no session access is intentional: it only trusts
 * HMAC-signed tokens minted by PHP (see ab_chat_ws_token()), so a compromise
 * here can't read/write anything beyond "push messages for a thread this
 * process was told about."
 */
'use strict';

const http = require('http');
const crypto = require('crypto');
const { WebSocketServer } = require('ws');

// --- tiny .env loader (kept dependency-free on purpose) --------------------
function loadEnv(path) {
    const fs = require('fs');
    if (!fs.existsSync(path)) return;
    for (const line of fs.readFileSync(path, 'utf8').split('\n')) {
        const trimmed = line.trim();
        if (trimmed === '' || trimmed.startsWith('#')) continue;
        const eq = trimmed.indexOf('=');
        if (eq === -1) continue;
        const key = trimmed.slice(0, eq).trim();
        const val = trimmed.slice(eq + 1).trim();
        if (!(key in process.env)) process.env[key] = val;
    }
}
loadEnv(require('path').join(__dirname, '.env'));

const PORT = parseInt(process.env.PORT || '3099', 10);
const SECRET = process.env.BROADCAST_SECRET || '';
const TOKEN_MAX_AGE = parseInt(process.env.TOKEN_MAX_AGE || '14400', 10);

if (!SECRET) {
    console.error('BROADCAST_SECRET is not set (see .env.example) — refusing to start with no shared secret.');
    process.exit(1);
}

// --- token verification (must match includes/chat_ws.php::ab_chat_ws_token) -
// Token shape: base64url("{scope}:{thread_id}:{exp}") + "." + hex hmac-sha256
function verifyToken(token) {
    if (typeof token !== 'string' || !token.includes('.')) return null;
    const idx = token.lastIndexOf('.');
    const payloadB64 = token.slice(0, idx);
    const sig = token.slice(idx + 1);
    let payload;
    try {
        payload = Buffer.from(payloadB64, 'base64url').toString('utf8');
    } catch (e) {
        return null;
    }
    const expectedSig = crypto.createHmac('sha256', SECRET).update(payload).digest('hex');
    const a = Buffer.from(sig, 'utf8');
    const b = Buffer.from(expectedSig, 'utf8');
    if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;

    const parts = payload.split(':');
    if (parts.length !== 3) return null;
    const [scope, threadIdStr, expStr] = parts;
    const exp = parseInt(expStr, 10);
    const now = Math.floor(Date.now() / 1000);
    if (!Number.isFinite(exp) || exp < now) return null;
    // Defense in depth: cap how far in the future a token's expiry may sit,
    // independent of whatever PHP's config says, in case that's misconfigured.
    if (exp > now + TOKEN_MAX_AGE) return null;
    if (scope !== 'thread' && scope !== 'agent') return null;
    return { scope, threadId: parseInt(threadIdStr, 10) || 0 };
}

// --- subscriber bookkeeping --------------------------------------------------
const threadSubscribers = new Map(); // thread_id -> Set<ws>
const agentSubscribers = new Set(); // ws set — support staff watching all threads

function subscribeThread(ws, threadId) {
    if (!threadSubscribers.has(threadId)) threadSubscribers.set(threadId, new Set());
    threadSubscribers.get(threadId).add(ws);
}
function unsubscribe(ws) {
    if (ws.threadId && threadSubscribers.has(ws.threadId)) {
        threadSubscribers.get(ws.threadId).delete(ws);
        if (threadSubscribers.get(ws.threadId).size === 0) threadSubscribers.delete(ws.threadId);
    }
    agentSubscribers.delete(ws);
}

function broadcast(threadId, message) {
    const envelope = JSON.stringify({ type: 'message', thread_id: threadId, message });
    const targets = threadSubscribers.get(threadId);
    if (targets) {
        for (const ws of targets) {
            if (ws.readyState === ws.OPEN) ws.send(envelope);
        }
    }
    for (const ws of agentSubscribers) {
        if (ws.readyState === ws.OPEN) ws.send(envelope);
    }
}

// --- HTTP: local broadcast endpoint for PHP ---------------------------------
const server = http.createServer((req, res) => {
    if (req.method !== 'POST' || req.url !== '/broadcast') {
        res.writeHead(404, { 'Content-Type': 'text/plain' });
        res.end('not found');
        return;
    }
    if (req.headers['x-broadcast-secret'] !== SECRET) {
        res.writeHead(401, { 'Content-Type': 'text/plain' });
        res.end('unauthorized');
        return;
    }
    let body = '';
    req.on('data', (chunk) => {
        body += chunk;
        if (body.length > 1_000_000) req.destroy(); // guard against absurd payloads
    });
    req.on('end', () => {
        try {
            const data = JSON.parse(body);
            const threadId = parseInt(data.thread_id, 10) || 0;
            if (threadId > 0 && data.message) {
                broadcast(threadId, data.message);
            }
            res.writeHead(200, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ ok: true }));
        } catch (e) {
            res.writeHead(400, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ ok: false, error: 'bad json' }));
        }
    });
});

// --- WebSocket: browser connections ------------------------------------------
const wss = new WebSocketServer({ server });

wss.on('connection', (ws) => {
    ws.isAlive = true;
    ws.on('pong', () => { ws.isAlive = true; });

    ws.on('message', (raw) => {
        let data;
        try {
            data = JSON.parse(raw.toString());
        } catch (e) {
            return;
        }
        if (data.type !== 'subscribe') return;

        const verified = verifyToken(data.token);
        if (!verified) {
            ws.send(JSON.stringify({ type: 'error', error: 'invalid or expired token' }));
            ws.close();
            return;
        }
        if (verified.scope === 'thread') {
            ws.threadId = verified.threadId;
            subscribeThread(ws, verified.threadId);
        } else {
            agentSubscribers.add(ws);
        }
        ws.send(JSON.stringify({ type: 'subscribed', scope: verified.scope }));
    });

    ws.on('close', () => unsubscribe(ws));
    ws.on('error', () => unsubscribe(ws));
});

// Drop dead connections (client vanished without a clean close — flaky
// mobile networks, laptop lid closed, etc.) so subscriber sets stay accurate.
const heartbeat = setInterval(() => {
    for (const ws of wss.clients) {
        if (ws.isAlive === false) {
            unsubscribe(ws);
            ws.terminate();
            continue;
        }
        ws.isAlive = false;
        ws.ping();
    }
}, 30000);

wss.on('close', () => clearInterval(heartbeat));

server.listen(PORT, '127.0.0.1', () => {
    console.log(`Armorbullet chat-ws listening on 127.0.0.1:${PORT} (token max age ${TOKEN_MAX_AGE}s)`);
});
