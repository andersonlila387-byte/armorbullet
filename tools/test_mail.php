<?php
/**
 * Test PHPMailer + templates.
 *
 * Usage:
 *   php tools/test_mail.php you@example.com
 *   php tools/test_mail.php you@example.com welcome
 *   php tools/test_mail.php you@example.com all
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/mail.php';

$to = $argv[1] ?? '';
$which = strtolower((string) ($argv[2] ?? 'test'));

if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/test_mail.php you@example.com [test|welcome|invoice|receipt|chat_needs_agent|chat_agent_notify|chat_transfer|chat_reply|all]\n");
    exit(1);
}

$cfg = ab_config()['mail'] ?? [];
echo "=== Armorbullet mail test (PHPMailer) ===\n";
echo 'PHPMailer class: ' . (class_exists(\PHPMailer\PHPMailer\PHPMailer::class) ? 'yes' : 'NO — run composer require phpmailer/phpmailer') . "\n";
echo 'from: ' . ($cfg['from'] ?? '') . "\n";
echo 'smtp_host: ' . (($cfg['smtp_host'] ?? '') !== '' ? $cfg['smtp_host'] : '(empty → mail()/local log)') . "\n";
echo 'smtp ready: ' . (ab_mail_is_smtp_ready() ? 'yes' : 'no') . "\n";
echo "To: {$to}\n\n";

$customer = ['id' => 0, 'name' => 'Test User', 'email' => $to];
$invoice = [
    'id' => 1,
    'invoice_number' => 'INV-TEST-001',
    'total' => 12.99,
    'currency' => 'USD',
    'due_at' => date('Y-m-d', strtotime('+7 days')),
    'paid_at' => date('c'),
    'payment_gateway' => 'manual',
    'payment_ref' => 'TEST-REF',
    'items' => [
        ['description' => 'Business hosting — monthly', 'line_total' => 12.99],
    ],
];

$jobs = match ($which) {
    'welcome' => ['welcome'],
    'invoice' => ['invoice'],
    'receipt' => ['receipt'],
    'all' => ['welcome', 'login', 'reset', 'changed', 'invoice', 'receipt', 'manual', 'service', 'wp', 'failed', 'chat_needs_agent', 'chat_agent_notify', 'chat_transfer', 'chat_reply'],
    default => [$which],
};

foreach ($jobs as $job) {
    echo "Sending [{$job}]... ";
    $result = match ($job) {
        'test' => ab_mail_send(
            $to,
            'Armorbullet Host — mail test',
            ab_mail_render('generic', 'Mailer test', [
                'name' => 'Test User',
                'introHtml' => '<p>PHPMailer + templates are working. Configure <code>mail.smtp_*</code> in config for real SMTP delivery.</p>',
                'ctaUrl' => ab_mail_account_url(),
                'ctaLabel' => 'Open panel',
            ], 'Mail test')
        ),
        'welcome' => (static function () use ($customer) {
            ab_mail_welcome($customer);
            return ['ok' => true];
        })(),
        'login' => (static function () use ($customer) {
            ab_mail_login_alert($customer, '203.0.113.10', 'PHPMailer-Test/1.0');
            return ['ok' => true];
        })(),
        'reset' => (static function () use ($to) {
            ab_mail_password_reset($to, ab_mail_auth_url('reset?token=demo'));
            return ['ok' => true];
        })(),
        'changed' => (static function () use ($customer) {
            ab_mail_password_changed($customer);
            return ['ok' => true];
        })(),
        'invoice' => (static function () use ($customer, $invoice) {
            ab_mail_invoice_created($customer, $invoice);
            return ['ok' => true];
        })(),
        'receipt' => (static function () use ($customer, $invoice) {
            ab_mail_payment_received($customer, $invoice);
            return ['ok' => true];
        })(),
        'manual' => (static function () use ($customer, $invoice) {
            ab_mail_manual_payment_instructions($customer, $invoice, "Bank: Example Bank\nAccount: 000000000\nRef: your invoice number");
            return ['ok' => true];
        })(),
        'service' => (static function () use ($customer) {
            ab_mail_service_activated($customer, 'Business @ example.com', 'hosting', 'example.com', 'hosting');
            return ['ok' => true];
        })(),
        'wp' => (static function () use ($customer) {
            ab_mail_wordpress_ready($customer, 'example.com', 'admin', 1);
            return ['ok' => true];
        })(),
        'failed' => (static function () use ($customer, $invoice) {
            ab_mail_payment_failed($customer, $invoice, 'Card declined (test)');
            return ['ok' => true];
        })(),
        'chat_needs_agent' => (static function () use ($customer) {
            ab_mail_chat_needs_agent(['id' => 1], $customer, "I can't get my WordPress site to load after the SSL setup, can someone help?");
            return ['ok' => true, 'note' => 'sends to ab_chat_eligible_agents() from the DB — requires a live admins table'];
        })(),
        'chat_agent_notify' => (static function () use ($to, $customer) {
            ab_mail_chat_agent_notify(['id' => 0, 'name' => 'Test Agent', 'email' => $to], ['id' => 1], $customer, 'Any update on my ticket?');
            return ['ok' => true];
        })(),
        'chat_transfer' => (static function () use ($to, $customer) {
            ab_mail_chat_transfer(['id' => 0, 'name' => 'Test Agent', 'email' => $to], ['id' => 1], $customer);
            return ['ok' => true];
        })(),
        'chat_reply' => (static function () use ($customer) {
            ab_mail_chat_reply($customer, "Thanks for reaching out — we've fixed the SSL config, please check your site now.");
            return ['ok' => true];
        })(),
        default => ['ok' => false, 'error' => 'unknown job'],
    };
    echo json_encode($result) . "\n";
}

echo "\nDone. Without SMTP, check storage/mail/ for HTML logs.\n";
exit(0);
