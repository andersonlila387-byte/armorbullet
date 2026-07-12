<?php
/**
 * Payment initiation — secrets stay server-side only.
 * Gateways: manual, Paystack, Flutterwave, Stripe, NOWPayments, Paymento, FlowWithLit.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/invoices.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/notifications.php';

function ab_pay_ensure(): void
{
    ab_services_ensure_tables();
    ab_invoice_ensure_tables();
}

/**
 * @return array{code:string,name:string,enabled:bool,config:array}|null
 */
function ab_pay_gateway(string $code): ?array
{
    try {
        $stmt = ab_db()->prepare(
            'SELECT code, name, enabled, config_json FROM payment_gateways WHERE code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            // Fallback config-only gateways
            $cfg = ab_config()['payments'][$code] ?? null;
            if (is_array($cfg) && !empty($cfg['enabled'])) {
                return [
                    'code' => $code,
                    'name' => (string) ($cfg['name'] ?? $code),
                    'enabled' => true,
                    'config' => $cfg,
                ];
            }
            return null;
        }
        $config = json_decode((string) ($row['config_json'] ?? '{}'), true);
        if (!is_array($config)) {
            $config = [];
        }
        // Merge file config secrets
        $file = ab_config()['payments'][$code] ?? [];
        if (is_array($file)) {
            $config = array_merge($config, $file);
        }
        return [
            'code' => (string) $row['code'],
            'name' => (string) $row['name'],
            'enabled' => (int) $row['enabled'] === 1 || !empty($config['enabled']),
            'config' => $config,
        ];
    } catch (Throwable $e) {
        $cfg = ab_config()['payments'][$code] ?? null;
        if (is_array($cfg)) {
            return [
                'code' => $code,
                'name' => (string) ($cfg['name'] ?? $code),
                'enabled' => !empty($cfg['enabled']),
                'config' => $cfg,
            ];
        }
        return null;
    }
}

/**
 * Enabled gateways for customer checkout UI.
 * Public fields only — never returns secret keys / config_json.
 *
 * @return list<array{code:string,name:string,description:string}>
 */
function ab_pay_enabled_gateways(): array
{
    $list = [];
    $seen = [];
    foreach (ab_fetch_gateways() as $g) {
        $code = strtolower((string) ($g['code'] ?? ''));
        if ($code === '' || empty($g['enabled']) || isset($seen[$code])) {
            continue;
        }
        // File config can force-enable when keys present
        $cfg = ab_pay_gateway($code);
        if ($cfg && empty($cfg['enabled']) && $code !== 'manual') {
            continue;
        }
        $seen[$code] = true;
        $list[] = [
            'code' => $code,
            'name' => (string) ($g['name'] ?? $code),
            'description' => (string) ($g['description'] ?? ''),
        ];
    }
    // Also pick up config-only enabled gateways not yet in DB rows
    foreach (['nowpayments', 'paymento', 'flowwithlit', 'paystack', 'flutterwave', 'stripe', 'manual'] as $code) {
        if (isset($seen[$code])) {
            continue;
        }
        $gw = ab_pay_gateway($code);
        if ($gw && !empty($gw['enabled'])) {
            $seen[$code] = true;
            $list[] = [
                'code' => $code,
                'name' => (string) ($gw['name'] ?? $code),
                'description' => ab_pay_public_description($code),
            ];
        }
    }
    if ($list === []) {
        $list[] = [
            'code' => 'manual',
            'name' => 'Bank / Manual',
            'description' => 'Pay offline — confirm after transfer',
        ];
    }
    return $list;
}

function ab_pay_public_description(string $code): string
{
    return match (strtolower($code)) {
        'nowpayments' => 'Pay with crypto (BTC, USDT, and more)',
        'paymento' => 'Crypto checkout via Paymento',
        'flowwithlit' => 'Pay with FlowWithLit',
        'paystack' => 'Cards & mobile money',
        'flutterwave' => 'Cards & local payment methods',
        'stripe' => 'Cards worldwide',
        'manual' => 'Bank transfer / offline payment',
        default => 'Available at checkout',
    };
}

/**
 * Customer-safe gateway list (no secrets, no internal config paths).
 * @return list<array{code:string,name:string,description:string,enabled:bool}>
 */
function ab_pay_customer_gateway_cards(): array
{
    $out = [];
    foreach (ab_fetch_gateways() as $g) {
        $code = strtolower((string) ($g['code'] ?? ''));
        if ($code === '') {
            continue;
        }
        $out[] = [
            'code' => $code,
            'name' => (string) ($g['name'] ?? $code),
            'description' => (string) (($g['description'] ?? '') !== '' ? $g['description'] : ab_pay_public_description($code)),
            'enabled' => !empty($g['enabled']),
        ];
    }
    return $out;
}

function ab_pay_app_base(): string
{
    $base = (string) (ab_config()['app_url'] ?? 'http://localhost/hosting');
    $base = preg_replace('#/public/?$#', '', $base) ?: $base;
    return rtrim($base, '/');
}

/**
 * Start payment for invoice.
 * @return array{ok:bool,error?:string,redirect?:string,attempt_id?:int,message?:string}
 */
function ab_pay_start(int $invoiceId, int $customerId, string $gatewayCode, array $customer): array
{
    ab_pay_ensure();
    $inv = ab_invoice_get($invoiceId, $customerId);
    if (!$inv) {
        return ['ok' => false, 'error' => 'Invoice not found'];
    }
    if (!in_array((string) $inv['status'], ['open', 'overdue', 'draft'], true)) {
        return ['ok' => false, 'error' => 'Invoice is not payable'];
    }

    $gatewayCode = strtolower(preg_replace('/[^a-z0-9_\-]/', '', $gatewayCode) ?? 'manual');
    $gw = ab_pay_gateway($gatewayCode);
    if (!$gw || empty($gw['enabled'])) {
        // allow manual always
        if ($gatewayCode !== 'manual') {
            return ['ok' => false, 'error' => 'Gateway not available'];
        }
        $gw = ['code' => 'manual', 'name' => 'Manual', 'enabled' => true, 'config' => []];
    }

    $amount = (float) $inv['total'];
    $currency = strtoupper((string) ($inv['currency'] ?? 'USD'));

    $stmt = ab_db()->prepare(
        'INSERT INTO payment_attempts (customer_id, invoice_id, gateway_code, amount, currency, status)
         VALUES (?,?,?,?,?,\'pending\')'
    );
    $stmt->execute([$customerId, $invoiceId, $gatewayCode, $amount, $currency]);
    $attemptId = (int) ab_db()->lastInsertId();

    return match ($gatewayCode) {
        'paystack' => ab_pay_paystack_start($attemptId, $inv, $customer, $gw['config']),
        'flutterwave' => ab_pay_flutterwave_start($attemptId, $inv, $customer, $gw['config']),
        'stripe' => ab_pay_stripe_start($attemptId, $inv, $customer, $gw['config']),
        'nowpayments' => ab_pay_nowpayments_start($attemptId, $inv, $customer, $gw['config']),
        'paymento' => ab_pay_paymento_start($attemptId, $inv, $customer, $gw['config']),
        'flowwithlit' => ab_pay_flowwithlit_start($attemptId, $inv, $customer, $gw['config']),
        'manual' => ab_pay_manual_start($attemptId, $inv, $customer, $gw['config']),
        default => ['ok' => false, 'error' => 'Unsupported gateway'],
    };
}

function ab_pay_update_attempt(int $id, array $fields): void
{
    $sets = [];
    $vals = [];
    foreach ($fields as $k => $v) {
        $sets[] = "`$k` = ?";
        $vals[] = $v;
    }
    if ($sets === []) {
        return;
    }
    $vals[] = $id;
    ab_db()->prepare('UPDATE payment_attempts SET ' . implode(', ', $sets) . ' WHERE id = ?')
        ->execute($vals);
}

/**
 * Complete payment successfully → mark invoice paid + provision + emails.
 */
function ab_pay_complete_success(int $invoiceId, int $customerId, string $gateway, ?string $ref = null): bool
{
    ab_pay_ensure();
    // Mark attempts for this invoice
    try {
        ab_db()->prepare(
            "UPDATE payment_attempts SET status = 'success', gateway_ref = COALESCE(?, gateway_ref)
             WHERE invoice_id = ? AND customer_id = ? AND status IN ('pending','processing')"
        )->execute([$ref, $invoiceId, $customerId]);
    } catch (Throwable $e) {
        error_log('pay_complete attempt: ' . $e->getMessage());
    }

    // $wasFreshTransition is set by ab_invoice_mark_paid() from its own atomic
    // UPDATE rowCount — NOT from a separate pre-read, which would race under
    // concurrent webhook/redirect deliveries for the same invoice (both could
    // read "not paid yet" before either commits, double-emailing/provisioning).
    $wasFreshTransition = false;
    $ok = ab_invoice_mark_paid($invoiceId, $customerId, $gateway, $ref, $wasFreshTransition);
    if ($ok && $wasFreshTransition) {
        try {
            ab_provision_invoice($invoiceId, $customerId);

            $inv = ab_invoice_get($invoiceId, $customerId);
            $st = ab_db()->prepare('SELECT id, name, email FROM customers WHERE id = ?');
            $st->execute([$customerId]);
            $cust = $st->fetch();
            if ($cust && $inv) {
                $inv['payment_gateway'] = $gateway;
                $inv['payment_ref'] = $ref;
                $inv['gateway'] = $gateway;
                $inv['gateway_ref'] = $ref;
                ab_mail_payment_received($cust, $inv);
            }
            // Redeem any promo code(s) baked into this invoice's line items — only on first payment.
            if ($inv && !empty($inv['items'])) {
                require_once __DIR__ . '/promo.php';
                foreach ($inv['items'] as $line) {
                    if (($line['item_type'] ?? '') !== 'discount') {
                        continue;
                    }
                    $meta = json_decode((string) ($line['meta_json'] ?? '{}'), true);
                    if (is_array($meta) && !empty($meta['promo_id'])) {
                        ab_promo_redeem((int) $meta['promo_id'], $customerId, $invoiceId, abs((float) $line['line_total']));
                    }
                }
            }
        } catch (Throwable $e) {
            // Invoice is already correctly marked paid at this point — a failure
            // here (provisioning/email/promo) must not look like the payment
            // itself failed. Surface it instead of letting it vanish into error_log.
            $msg = 'Payment marked paid but provisioning/email failed for invoice #' . $invoiceId . ': ' . $e->getMessage();
            error_log('ab_pay_complete_success: ' . $msg);
            require_once __DIR__ . '/activity_log.php';
            ab_log_activity(null, 'System', 'payment_provision_failed', 'invoice', $invoiceId, $msg);
            try {
                require_once __DIR__ . '/mail.php';
                $alertTo = (string) (ab_config()['mail']['reply_to'] ?? ab_config()['mail']['from'] ?? '');
                if ($alertTo !== '') {
                    ab_mail_send($alertTo, 'ACTION NEEDED — payment provisioning failed', nl2br(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')));
                }
            } catch (Throwable $e2) {
                error_log('ab_pay_complete_success alert mail: ' . $e2->getMessage());
            }
        }
    }
    return $ok;
}

function ab_pay_manual_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $instructions = (string) ($config['instructions']
        ?? 'Transfer the invoice total to Armorbullet Host and email proof to billing@armorbullet.host with your invoice number.');
    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'meta_json' => json_encode(['instructions' => $instructions]),
    ]);
    ab_notify(
        (int) $customer['id'],
        'Manual payment pending — ' . $inv['invoice_number'],
        $instructions,
        'payment',
        'invoice?id=' . (int) $inv['id']
    );
    try {
        require_once __DIR__ . '/mail.php';
        ab_mail_manual_payment_instructions($customer, $inv, $instructions);
    } catch (Throwable $e) {
        error_log('manual pay mail: ' . $e->getMessage());
    }
    return [
        'ok' => true,
        'attempt_id' => $attemptId,
        'message' => $instructions,
        'redirect' => 'invoice?id=' . (int) $inv['id'] . '&manual=1',
    ];
}

function ab_pay_paystack_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $secret = (string) ($config['secret_key'] ?? '');
    if ($secret === '') {
        return ['ok' => false, 'error' => 'Paystack secret key not configured'];
    }
    $currency = strtoupper((string) ($inv['currency'] ?? 'NGN'));
    // Paystack amounts in subunits
    $amount = (int) round(((float) $inv['total']) * 100);
    $ref = 'AB-' . $inv['id'] . '-' . $attemptId . '-' . bin2hex(random_bytes(4));
    $callback = ab_pay_app_base() . '/api/paystack-callback.php';

    $payload = [
        'email' => (string) $customer['email'],
        'amount' => $amount,
        'currency' => $currency,
        'reference' => $ref,
        'callback_url' => $callback,
        'metadata' => [
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) $customer['id'],
            'attempt_id' => $attemptId,
            'invoice_number' => $inv['invoice_number'],
        ],
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string) $raw, true);
    if (empty($data['status']) || empty($data['data']['authorization_url'])) {
        $msg = $data['message'] ?? 'Paystack init failed';
        ab_pay_update_attempt($attemptId, ['status' => 'failed', 'meta_json' => json_encode($data)]);
        return ['ok' => false, 'error' => $msg];
    }

    $url = (string) $data['data']['authorization_url'];
    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => $ref,
        'checkout_url' => $url,
        'meta_json' => json_encode($data['data']),
    ]);

    return ['ok' => true, 'redirect' => $url, 'attempt_id' => $attemptId];
}

function ab_pay_flutterwave_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $secret = (string) ($config['secret_key'] ?? '');
    if ($secret === '') {
        return ['ok' => false, 'error' => 'Flutterwave secret key not configured'];
    }
    $ref = 'AB-FW-' . $inv['id'] . '-' . $attemptId . '-' . bin2hex(random_bytes(3));
    $redirect = ab_pay_app_base() . '/api/flutterwave-callback.php';
    $payload = [
        'tx_ref' => $ref,
        'amount' => (float) $inv['total'],
        'currency' => strtoupper((string) ($inv['currency'] ?? 'USD')),
        'redirect_url' => $redirect,
        'customer' => [
            'email' => (string) $customer['email'],
            'name' => (string) $customer['name'],
        ],
        'customizations' => [
            'title' => 'Armorbullet Host',
            'description' => 'Invoice ' . $inv['invoice_number'],
        ],
        'meta' => [
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) $customer['id'],
            'attempt_id' => $attemptId,
        ],
    ];

    $ch = curl_init('https://api.flutterwave.com/v3/payments');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string) $raw, true);
    if (($data['status'] ?? '') !== 'success' || empty($data['data']['link'])) {
        ab_pay_update_attempt($attemptId, ['status' => 'failed', 'meta_json' => json_encode($data)]);
        return ['ok' => false, 'error' => $data['message'] ?? 'Flutterwave init failed'];
    }
    $url = (string) $data['data']['link'];
    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => $ref,
        'checkout_url' => $url,
    ]);
    return ['ok' => true, 'redirect' => $url, 'attempt_id' => $attemptId];
}

function ab_pay_stripe_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $secret = (string) ($config['secret_key'] ?? '');
    if ($secret === '') {
        return ['ok' => false, 'error' => 'Stripe secret key not configured'];
    }
    $success = ab_pay_app_base() . '/api/stripe-callback.php?session_id={CHECKOUT_SESSION_ID}';
    $cancel = ab_pay_app_base() . '/account/invoice?id=' . (int) $inv['id'] . '&cancelled=1';
    $amount = (int) round(((float) $inv['total']) * 100);
    $currency = strtolower((string) ($inv['currency'] ?? 'usd'));

    $post = http_build_query([
        'mode' => 'payment',
        'success_url' => $success,
        'cancel_url' => $cancel,
        'client_reference_id' => (string) $inv['id'],
        'customer_email' => (string) $customer['email'],
        'line_items[0][price_data][currency]' => $currency,
        'line_items[0][price_data][product_data][name]' => 'Invoice ' . $inv['invoice_number'],
        'line_items[0][price_data][unit_amount]' => $amount,
        'line_items[0][quantity]' => 1,
        'metadata[invoice_id]' => (string) $inv['id'],
        'metadata[customer_id]' => (string) $customer['id'],
        'metadata[attempt_id]' => (string) $attemptId,
    ]);

    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $secret . ':',
        CURLOPT_POSTFIELDS => $post,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string) $raw, true);
    if (empty($data['url']) || empty($data['id'])) {
        ab_pay_update_attempt($attemptId, ['status' => 'failed', 'meta_json' => json_encode($data)]);
        return ['ok' => false, 'error' => $data['error']['message'] ?? 'Stripe session failed'];
    }
    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => (string) $data['id'],
        'checkout_url' => (string) $data['url'],
    ]);
    return ['ok' => true, 'redirect' => (string) $data['url'], 'attempt_id' => $attemptId];
}

/**
 * NOWPayments — create invoice (crypto). API key only on server.
 * @see https://documenter.getpostman.com/view/7907941/2s93JusNJt
 */
function ab_pay_nowpayments_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $apiKey = (string) ($config['api_key'] ?? '');
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'NOWPayments is not configured yet. Contact support.'];
    }
    $sandbox = !empty($config['sandbox']);
    $baseApi = $sandbox
        ? 'https://api-sandbox.nowpayments.io/v1'
        : 'https://api.nowpayments.io/v1';

    $orderId = 'AB-' . (int) $inv['id'] . '-' . $attemptId;
    $successUrl = ab_pay_app_base() . '/account/invoice?id=' . (int) $inv['id'] . '&pay=success';
    $cancelUrl = ab_pay_app_base() . '/account/invoice?id=' . (int) $inv['id'] . '&pay=failed';
    $ipnUrl = ab_pay_app_base() . '/api/nowpayments-callback.php';

    $payload = [
        'price_amount' => (float) $inv['total'],
        'price_currency' => strtolower((string) ($inv['currency'] ?? 'usd')),
        'order_id' => $orderId,
        'order_description' => 'Invoice ' . (string) $inv['invoice_number'],
        'ipn_callback_url' => $ipnUrl,
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
    ];

    $ch = curl_init($baseApi . '/invoice');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'x-api-key: ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 45,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string) $raw, true);

    $invoiceUrl = (string) ($data['invoice_url'] ?? $data['invoice_url_page'] ?? '');
    if ($invoiceUrl === '' && !empty($data['id'])) {
        $invoiceUrl = ($sandbox ? 'https://sandbox.nowpayments.io' : 'https://nowpayments.io')
            . '/payment/?iid=' . rawurlencode((string) $data['id']);
    }
    if ($invoiceUrl === '') {
        ab_pay_update_attempt($attemptId, [
            'status' => 'failed',
            'meta_json' => json_encode(['response' => $data, 'curl_error' => $err]),
        ]);
        return ['ok' => false, 'error' => (string) ($data['message'] ?? $data['error'] ?? 'NOWPayments could not start')];
    }

    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => $orderId,
        'checkout_url' => $invoiceUrl,
        'meta_json' => json_encode([
            'nowpayments_id' => $data['id'] ?? null,
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) $customer['id'],
            'attempt_id' => $attemptId,
        ]),
    ]);

    return ['ok' => true, 'redirect' => $invoiceUrl, 'attempt_id' => $attemptId];
}

/**
 * Paymento — crypto hosted gateway. API key + secret only on server.
 * POST https://api.paymento.io/v1/payment/request → token → redirect gateway.
 */
function ab_pay_paymento_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $apiKey = (string) ($config['api_key'] ?? '');
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Paymento is not configured yet. Contact support.'];
    }

    $orderId = 'AB-' . (int) $inv['id'] . '-' . $attemptId;
    $returnUrl = ab_pay_app_base() . '/api/paymento-callback.php?return=1';

    $payload = [
        'fiatAmount' => (string) number_format((float) $inv['total'], 2, '.', ''),
        'fiatCurrency' => strtoupper((string) ($inv['currency'] ?? 'USD')),
        'ReturnUrl' => $returnUrl,
        'orderId' => $orderId,
        'Speed' => (int) ($config['speed'] ?? 1),
        'EmailAddress' => (string) ($customer['email'] ?? ''),
        'additionalData' => [
            ['key' => 'invoice_id', 'value' => (string) (int) $inv['id']],
            ['key' => 'customer_id', 'value' => (string) (int) $customer['id']],
            ['key' => 'attempt_id', 'value' => (string) $attemptId],
            ['key' => 'invoice_number', 'value' => (string) $inv['invoice_number']],
        ],
    ];

    $ch = curl_init('https://api.paymento.io/v1/payment/request');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Api-key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: text/plain',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 45,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string) $raw, true);

    $token = '';
    if (is_array($data)) {
        if (!empty($data['body']) && is_string($data['body'])) {
            $token = $data['body'];
        } elseif (!empty($data['body']['token'])) {
            $token = (string) $data['body']['token'];
        } elseif (!empty($data['token'])) {
            $token = (string) $data['token'];
        }
    }
    if ($token === '' || (isset($data['success']) && $data['success'] === false)) {
        ab_pay_update_attempt($attemptId, ['status' => 'failed', 'meta_json' => json_encode($data)]);
        return ['ok' => false, 'error' => (string) ($data['message'] ?? 'Paymento could not start')];
    }

    $gatewayUrl = 'https://app.paymento.io/gateway?token=' . rawurlencode($token);
    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => $orderId,
        'checkout_url' => $gatewayUrl,
        'meta_json' => json_encode([
            'token' => $token,
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) $customer['id'],
            'attempt_id' => $attemptId,
        ]),
    ]);

    return ['ok' => true, 'redirect' => $gatewayUrl, 'attempt_id' => $attemptId];
}

/**
 * FlowWithLit — custom rails (API key + webhook secret server-side only).
 * Configurable base_url for the FlowWithLit API you host/operate.
 *
 * Expected create checkout:
 *   POST {base_url}/v1/checkout
 *   Headers: Authorization: Bearer {api_key}, Content-Type: application/json
 *   Body: amount, currency, order_id, customer, success_url, cancel_url, webhook_url
 *   Response: { "checkout_url": "https://..." } or { "data": { "url": "..." } }
 */
function ab_pay_flowwithlit_start(int $attemptId, array $inv, array $customer, array $config): array
{
    $apiKey = (string) ($config['api_key'] ?? '');
    $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
    if ($apiKey === '' || $baseUrl === '') {
        return ['ok' => false, 'error' => 'FlowWithLit is not configured yet. Contact support.'];
    }

    $path = (string) ($config['checkout_path'] ?? '/v1/checkout');
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . ltrim($path, '/');
    }
    $orderId = 'AB-FWL-' . (int) $inv['id'] . '-' . $attemptId;
    $successUrl = ab_pay_app_base() . '/account/invoice?id=' . (int) $inv['id'] . '&pay=success';
    $cancelUrl = ab_pay_app_base() . '/account/invoice?id=' . (int) $inv['id'] . '&pay=failed';
    $webhookUrl = ab_pay_app_base() . '/api/flowwithlit-callback.php';

    $payload = [
        'amount' => (float) $inv['total'],
        'currency' => strtoupper((string) ($inv['currency'] ?? 'USD')),
        'order_id' => $orderId,
        'description' => 'Invoice ' . (string) $inv['invoice_number'],
        'customer' => [
            'email' => (string) ($customer['email'] ?? ''),
            'name' => (string) ($customer['name'] ?? ''),
            'id' => (int) ($customer['id'] ?? 0),
        ],
        'metadata' => [
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) ($customer['id'] ?? 0),
            'attempt_id' => $attemptId,
            'invoice_number' => (string) $inv['invoice_number'],
        ],
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
        'webhook_url' => $webhookUrl,
        'return_url' => $successUrl,
    ];

    $ch = curl_init($baseUrl . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'X-Api-Key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 45,
    ]);
    $raw = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $data = [];
    }

    $url = (string) (
        $data['checkout_url']
        ?? $data['url']
        ?? ($data['data']['checkout_url'] ?? null)
        ?? ($data['data']['url'] ?? null)
        ?? ($data['payment_url'] ?? null)
        ?? ''
    );

    if ($url === '' || $http >= 400) {
        ab_pay_update_attempt($attemptId, [
            'status' => 'failed',
            'meta_json' => json_encode(['http' => $http, 'response' => $data]),
        ]);
        return [
            'ok' => false,
            'error' => (string) ($data['message'] ?? $data['error'] ?? 'FlowWithLit checkout failed'),
        ];
    }

    ab_pay_update_attempt($attemptId, [
        'status' => 'processing',
        'gateway_ref' => (string) ($data['id'] ?? $data['payment_id'] ?? $orderId),
        'checkout_url' => $url,
        'meta_json' => json_encode([
            'order_id' => $orderId,
            'invoice_id' => (int) $inv['id'],
            'customer_id' => (int) ($customer['id'] ?? 0),
            'attempt_id' => $attemptId,
            'response' => $data,
        ]),
    ]);

    return ['ok' => true, 'redirect' => $url, 'attempt_id' => $attemptId];
}

/**
 * Lookup payment attempt by gateway_ref (order id).
 * @return array<string,mixed>|null
 */
function ab_pay_attempt_by_ref(string $ref): ?array
{
    if ($ref === '') {
        return null;
    }
    try {
        $st = ab_db()->prepare(
            'SELECT * FROM payment_attempts WHERE gateway_ref = ? ORDER BY id DESC LIMIT 1'
        );
        $st->execute([$ref]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Re-verify a payment_attempts row directly with the gateway — for when a
 * webhook/redirect callback never arrived (dropped connection, closed tab).
 * Used by the admin "Verify with gateway" action (admin/invoices.php) and the
 * reconciliation script (tools/reconcile_payments.php). Reuses exactly the
 * same verification calls the live callbacks already make in api/*-callback.php.
 *
 * @param array<string,mixed> $attempt a row from payment_attempts
 * @return array{ok:bool,paid:bool,error?:string}
 */
function ab_pay_verify(array $attempt): array
{
    $gatewayCode = (string) ($attempt['gateway_code'] ?? '');
    $ref = (string) ($attempt['gateway_ref'] ?? '');
    $meta = json_decode((string) ($attempt['meta_json'] ?? '{}'), true);
    $meta = is_array($meta) ? $meta : [];

    if ($ref === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'No gateway reference stored for this attempt.'];
    }

    return match ($gatewayCode) {
        'paystack' => ab_pay_verify_paystack($ref),
        'flutterwave' => ab_pay_verify_flutterwave($ref),
        'stripe' => ab_pay_verify_stripe($ref),
        'nowpayments' => ab_pay_verify_nowpayments($ref, $meta),
        'paymento' => ab_pay_verify_paymento($ref, $meta),
        'flowwithlit' => ab_pay_verify_flowwithlit($ref, $meta),
        default => ['ok' => false, 'paid' => false, 'error' => 'Gateway "' . $gatewayCode . '" has no automated re-verification — check the gateway dashboard manually.'],
    };
}

/** @return array{ok:bool,paid:bool,error?:string} */
function ab_pay_verify_paystack(string $ref): array
{
    $gw = ab_pay_gateway('paystack');
    $secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
    if ($secret === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'Paystack not configured.'];
    }
    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($ref));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret],
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'Paystack request failed.'];
    }
    $data = json_decode((string) $raw, true);
    return ['ok' => true, 'paid' => ($data['data']['status'] ?? '') === 'success'];
}

/** @return array{ok:bool,paid:bool,error?:string} */
function ab_pay_verify_flutterwave(string $ref): array
{
    $gw = ab_pay_gateway('flutterwave');
    $secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
    if ($secret === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'Flutterwave not configured.'];
    }
    // verify_by_reference — our own tx_ref, not Flutterwave's numeric transaction id
    // (that id only becomes known via the redirect/webhook we're assuming never arrived).
    $ch = curl_init('https://api.flutterwave.com/v3/transactions/verify_by_reference?tx_ref=' . rawurlencode($ref));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret],
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'Flutterwave request failed.'];
    }
    $data = json_decode((string) $raw, true);
    $paid = ($data['status'] ?? '') === 'success' && ($data['data']['status'] ?? '') === 'successful';
    return ['ok' => true, 'paid' => $paid];
}

/** @return array{ok:bool,paid:bool,error?:string} */
function ab_pay_verify_stripe(string $sessionId): array
{
    $gw = ab_pay_gateway('stripe');
    $secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
    if ($secret === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'Stripe not configured.'];
    }
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $secret . ':',
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'Stripe request failed.'];
    }
    $data = json_decode((string) $raw, true);
    $paid = ($data['payment_status'] ?? '') === 'paid' || ($data['status'] ?? '') === 'complete';
    return ['ok' => true, 'paid' => $paid];
}

/**
 * NOWPayments — the ref stored at attempt-start is our own order_id; the
 * actual payment resource (with its own payment_id) is only created once the
 * customer picks a currency on their hosted page, and its id is only known to
 * us via the IPN we're assuming never arrived. Best effort: try the id we do
 * have (meta.nowpayments_id, actually an *invoice* id) against the payment
 * status endpoint — if NOWPayments doesn't recognize it, this can't auto-verify.
 * @return array{ok:bool,paid:bool,error?:string}
 */
function ab_pay_verify_nowpayments(string $ref, array $meta): array
{
    $gw = ab_pay_gateway('nowpayments');
    $apiKey = (string) (($gw['config']['api_key'] ?? '') ?: '');
    $sandbox = !empty($gw['config']['sandbox']);
    $id = (string) ($meta['nowpayments_id'] ?? '');
    if ($apiKey === '' || $id === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'NOWPayments not configured or no payment id on file — check the NOWPayments dashboard manually.'];
    }
    $baseApi = $sandbox ? 'https://api-sandbox.nowpayments.io/v1' : 'https://api.nowpayments.io/v1';
    $ch = curl_init($baseApi . '/payment/' . rawurlencode($id));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['x-api-key: ' . $apiKey],
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'NOWPayments request failed.'];
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data) || isset($data['code'])) {
        return ['ok' => false, 'paid' => false, 'error' => 'NOWPayments could not find that payment — check the dashboard manually.'];
    }
    $status = strtolower((string) ($data['payment_status'] ?? ''));
    return ['ok' => true, 'paid' => in_array($status, ['finished', 'confirmed'], true)];
}

/** @return array{ok:bool,paid:bool,error?:string} */
function ab_pay_verify_paymento(string $ref, array $meta): array
{
    $gw = ab_pay_gateway('paymento');
    $apiKey = (string) (($gw['config']['api_key'] ?? '') ?: '');
    $token = (string) ($meta['token'] ?? '');
    if ($apiKey === '' || $token === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'Paymento not configured or no token on file — check the Paymento dashboard manually.'];
    }
    $ch = curl_init('https://api.paymento.io/v1/payment/verify');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Api-key: ' . $apiKey, 'Content-Type: application/json', 'Accept: text/plain'],
        CURLOPT_POSTFIELDS => json_encode(['token' => $token]),
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'Paymento request failed.'];
    }
    $data = json_decode((string) $raw, true);
    return ['ok' => true, 'paid' => !empty($data['success'])];
}

/**
 * FlowWithLit is a bespoke/custom integration (config.sample.php ships a
 * placeholder base_url) — there is no confirmed public API doc to verify
 * this endpoint shape against. Best-effort only: mirrors the webhook's own
 * payload shape against a conventional GET-by-reference status endpoint.
 * CONFIRM the real endpoint path before relying on this for reconciliation.
 * @return array{ok:bool,paid:bool,error?:string}
 */
function ab_pay_verify_flowwithlit(string $ref, array $meta): array
{
    $gw = ab_pay_gateway('flowwithlit');
    $config = is_array($gw['config'] ?? null) ? $gw['config'] : [];
    $apiKey = (string) ($config['api_key'] ?? '');
    $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
    if ($apiKey === '' || $baseUrl === '') {
        return ['ok' => false, 'paid' => false, 'error' => 'FlowWithLit not configured — check their dashboard manually.'];
    }
    $ch = curl_init($baseUrl . '/v1/payment/status/' . rawurlencode($ref));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey],
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'paid' => false, 'error' => $err ?: 'FlowWithLit request failed — endpoint unconfirmed, check their dashboard manually.'];
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'paid' => false, 'error' => 'FlowWithLit status endpoint unconfirmed — check their dashboard manually.'];
    }
    $status = strtolower((string) ($data['status'] ?? $data['payment_status'] ?? ''));
    $paid = in_array($status, ['paid', 'success', 'successful', 'completed', 'complete'], true);
    return ['ok' => true, 'paid' => $paid];
}
