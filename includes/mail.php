<?php
/**
 * Armorbullet Host mailer — PHPMailer (SMTP) + HTML templates.
 * Secrets only from config; never expose SMTP pass to customers.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Autoload PHPMailer if Composer is installed
$abComposerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($abComposerAutoload)) {
    require_once $abComposerAutoload;
}

/**
 * Absolute public URL helper (strips /public if present).
 */
function ab_mail_app_base(): string
{
    $base = (string) (ab_config()['app_url'] ?? 'http://localhost/hosting');
    $base = preg_replace('#/public/?$#', '', $base) ?: $base;
    return rtrim($base, '/');
}

function ab_mail_account_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return ab_mail_app_base() . '/account' . ($path !== '' ? '/' . $path : '');
}

function ab_mail_auth_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return ab_mail_app_base() . '/auth' . ($path !== '' ? '/' . $path : '');
}

function ab_mail_is_smtp_ready(): bool
{
    $m = ab_config()['mail'] ?? [];
    return trim((string) ($m['smtp_host'] ?? '')) !== '';
}

/**
 * Render a template into the brand layout.
 *
 * @param array<string,mixed> $vars
 */
function ab_mail_render(string $template, string $title, array $vars = [], string $preheader = ''): string
{
    $config = ab_config();
    $mailCfg = $config['mail'] ?? [];
    $tplDir = __DIR__ . '/mail_templates';
    $file = $tplDir . '/' . preg_replace('/[^a-z0-9_\-]/', '', strtolower($template)) . '.php';
    if (!is_file($file)) {
        $file = $tplDir . '/generic.php';
    }

    extract($vars, EXTR_SKIP);
    ob_start();
    include $file;
    $bodyHtml = (string) ob_get_clean();

    $appName = (string) ($config['app_name'] ?? 'Armorbullet Host');
    $appUrl = ab_mail_app_base();
    $year = date('Y');
    $supportEmail = (string) ($mailCfg['reply_to'] ?? $mailCfg['from'] ?? 'support@armorbullet.host');

    ob_start();
    include $tplDir . '/_layout.php';
    return (string) ob_get_clean();
}

/**
 * Plain text from HTML.
 */
function ab_mail_html_to_text(string $html): string
{
    $t = str_replace(['<br>', '<br/>', '<br />', '</p>', '</tr>', '</div>'], "\n", $html);
    $t = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $t) ?? $t;
    $t = strip_tags($t);
    $t = html_entity_decode($t, ENT_QUOTES, 'UTF-8');
    $t = preg_replace("/[ \t]+/", ' ', $t) ?? $t;
    $t = preg_replace("/\n{3,}/", "\n\n", $t) ?? $t;
    return trim($t);
}

/**
 * Send HTML email via PHPMailer SMTP, or fallback.
 *
 * @param list<string>|string $to
 * @return array{ok:bool,error?:string,transport?:string}
 */
function ab_mail_send(string|array $to, string $subject, string $htmlBody, string $textBody = ''): array
{
    $config = ab_config();
    $mailCfg = $config['mail'] ?? [];
    $from = (string) ($mailCfg['from'] ?? 'noreply@armorbullet.host');
    $fromName = (string) ($mailCfg['from_name'] ?? ($config['app_name'] ?? 'Armorbullet Host'));
    $replyTo = (string) ($mailCfg['reply_to'] ?? $from);
    $recipients = is_array($to) ? $to : [$to];
    $recipients = array_values(array_filter(array_map('trim', $recipients), static fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)));
    if ($recipients === []) {
        return ['ok' => false, 'error' => 'No valid recipients'];
    }
    if ($textBody === '') {
        $textBody = ab_mail_html_to_text($htmlBody);
    }

    $debug = !empty($mailCfg['debug']);
    $smtpHost = trim((string) ($mailCfg['smtp_host'] ?? ''));

    // Prefer PHPMailer
    if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->setFrom($from, $fromName);
            if ($replyTo !== '') {
                $mail->addReplyTo($replyTo);
            }
            foreach ($recipients as $r) {
                $mail->addAddress($r);
            }
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            $mail->XMailer = 'Armorbullet-Host/PHPMailer';

            if ($smtpHost !== '') {
                $mail->isSMTP();
                $mail->Host = $smtpHost;
                $mail->Port = (int) ($mailCfg['smtp_port'] ?? 587);
                $secure = strtolower((string) ($mailCfg['smtp_secure'] ?? 'tls'));
                if ($secure === 'ssl') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($secure === 'tls') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
                $user = (string) ($mailCfg['smtp_user'] ?? '');
                $pass = (string) ($mailCfg['smtp_pass'] ?? '');
                if ($user !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $user;
                    $mail->Password = $pass;
                }
                $mail->Timeout = 25;
            } elseif (($config['env'] ?? 'local') === 'local') {
                // XAMPP has no local MTA — write HTML to storage/mail
                return ab_mail_log_local($recipients, $subject, $htmlBody, $textBody, 'no smtp (local)');
            } else {
                $mail->isMail();
            }

            $mail->send();
            if ($debug) {
                error_log('[ab_mail phpmailer] to=' . implode(',', $recipients) . ' subject=' . $subject . ' ok=1 transport=' . ($smtpHost !== '' ? 'smtp' : 'mail'));
            }
            return ['ok' => true, 'transport' => $smtpHost !== '' ? 'smtp' : 'mail'];
        } catch (Throwable $e) {
            error_log('[ab_mail phpmailer] ' . $e->getMessage());
            if (($config['env'] ?? 'local') === 'local' || $debug) {
                return ab_mail_log_local($recipients, $subject, $htmlBody, $textBody, $e->getMessage());
            }
            return ['ok' => false, 'error' => 'Mail send failed: ' . $e->getMessage()];
        }
    }

    // Legacy fallback without PHPMailer
    return ab_mail_send_legacy($recipients, $subject, $htmlBody, $textBody, $from, $fromName, $replyTo, $mailCfg, $config, $debug);
}

/**
 * @param list<string> $recipients
 * @return array{ok:bool,error?:string,transport?:string}
 */
function ab_mail_log_local(array $recipients, string $subject, string $html, string $text, string $note = ''): array
{
    $logDir = dirname(__DIR__) . '/storage/mail';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $file = $logDir . '/mail-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
    $header = "<!-- To: " . implode(', ', $recipients) . "\nSubject: {$subject}\nNote: {$note}\n-->\n";
    @file_put_contents($file, $header . $html);
    @file_put_contents(preg_replace('/\.html$/', '.txt', $file) ?: ($file . '.txt'), "To: " . implode(', ', $recipients) . "\nSubject: {$subject}\n\n{$text}\n");
    error_log("[ab_mail local] saved {$file}");
    return ['ok' => true, 'error' => 'logged_local', 'transport' => 'local_log'];
}

/**
 * @param list<string> $recipients
 * @param array<string,mixed> $mailCfg
 * @param array<string,mixed> $config
 * @return array{ok:bool,error?:string,transport?:string}
 */
function ab_mail_send_legacy(
    array $recipients,
    string $subject,
    string $htmlBody,
    string $textBody,
    string $from,
    string $fromName,
    string $replyTo,
    array $mailCfg,
    array $config,
    bool $debug
): array {
    $toHeader = implode(', ', $recipients);
    $boundary = 'ab_' . bin2hex(random_bytes(8));
    $headers = [
        'MIME-Version: 1.0',
        'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
        'Reply-To: ' . $replyTo,
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer: Armorbullet-Host',
    ];
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$textBody}\r\n\r\n";
    $body .= "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n{$htmlBody}\r\n\r\n--{$boundary}--";

    $ok = @mail($toHeader, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    if ($ok) {
        return ['ok' => true, 'transport' => 'php_mail'];
    }
    if (($config['env'] ?? 'local') === 'local' || $debug) {
        return ab_mail_log_local($recipients, $subject, $htmlBody, $textBody, 'php mail() failed');
    }
    return ['ok' => false, 'error' => 'Mail send failed — install PHPMailer and set mail.smtp_*'];
}

/** @deprecated use ab_mail_render — kept for older call sites */
function ab_mail_wrap(string $title, string $innerHtml): string
{
    return ab_mail_render('generic', $title, [
        'name' => 'there',
        'introHtml' => $innerHtml,
        'ctaUrl' => ab_mail_account_url(),
        'ctaLabel' => 'Open panel',
    ], $title);
}

// ─────────────────────────────────────────────────────────────
// Transactional senders
// ─────────────────────────────────────────────────────────────

function ab_mail_welcome(array $customer): void
{
    $name = (string) ($customer['name'] ?? 'there');
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('welcome', 'Welcome to Armorbullet Host', [
        'name' => $name,
        'email' => $email,
        'panelUrl' => ab_mail_account_url(),
        'loginUrl' => ab_mail_auth_url('login'),
    ], 'Your account is ready');
    ab_mail_send($email, 'Welcome to Armorbullet Host', $html);
}

function ab_mail_login_alert(array $customer, ?string $ip = null, ?string $userAgent = null): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    // Optional: skip if config disables login alerts
    $cfg = ab_config()['mail'] ?? [];
    if (array_key_exists('login_alerts', $cfg) && empty($cfg['login_alerts'])) {
        return;
    }
    $html = ab_mail_render('login_alert', 'New sign-in to your account', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'email' => $email,
        'ip' => $ip ?? (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
        'when' => date('M j, Y g:i A T'),
        'userAgent' => $userAgent ?? (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'panelUrl' => ab_mail_account_url('password'),
    ], 'New sign-in detected');
    ab_mail_send($email, 'New sign-in — Armorbullet Host', $html);
}

function ab_mail_password_reset(string $email, string $resetUrl): void
{
    $html = ab_mail_render('password_reset', 'Reset your password', [
        'resetUrl' => $resetUrl,
    ], 'Password reset link (1 hour)');
    ab_mail_send($email, 'Password reset — Armorbullet Host', $html);
}

function ab_mail_password_changed(array $customer): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('password_changed', 'Password changed', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'loginUrl' => ab_mail_auth_url('login'),
        'when' => date('M j, Y g:i A T'),
    ], 'Your password was updated');
    ab_mail_send($email, 'Password changed — Armorbullet Host', $html);
}

function ab_mail_invoice_created(array $customer, array $invoice): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $num = (string) ($invoice['invoice_number'] ?? '');
    $cur = (string) ($invoice['currency'] ?? 'USD');
    $total = (float) ($invoice['total'] ?? 0);
    $id = (int) ($invoice['id'] ?? 0);
    $items = is_array($invoice['items'] ?? null) ? $invoice['items'] : [];
    $due = !empty($invoice['due_at']) ? date('M j, Y', strtotime((string) $invoice['due_at'])) : '';

    $html = ab_mail_render('invoice_created', 'Invoice ' . $num, [
        'name' => (string) ($customer['name'] ?? 'there'),
        'invoiceNumber' => $num,
        'totalFormatted' => $cur . ' ' . number_format($total, 2),
        'currency' => $cur,
        'invoiceUrl' => ab_mail_account_url('invoice?id=' . $id),
        'items' => $items,
        'dueDate' => $due,
    ], 'Invoice ' . $num . ' — ' . $cur . ' ' . number_format($total, 2));

    ab_mail_send($email, 'Invoice ' . $num . ' — Armorbullet Host', $html);
}

function ab_mail_payment_received(array $customer, array $invoice): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $num = (string) ($invoice['invoice_number'] ?? '');
    $cur = (string) ($invoice['currency'] ?? 'USD');
    $total = (float) ($invoice['total'] ?? 0);
    $id = (int) ($invoice['id'] ?? 0);
    $items = is_array($invoice['items'] ?? null) ? $invoice['items'] : [];
    $gateway = (string) ($invoice['payment_gateway'] ?? $invoice['gateway'] ?? 'Online payment');
    $ref = (string) ($invoice['payment_ref'] ?? $invoice['gateway_ref'] ?? '');
    $paidAt = !empty($invoice['paid_at'])
        ? date('M j, Y g:i A T', strtotime((string) $invoice['paid_at']))
        : date('M j, Y g:i A T');

    $html = ab_mail_render('payment_receipt', 'Payment receipt — ' . $num, [
        'name' => (string) ($customer['name'] ?? 'there'),
        'invoiceNumber' => $num,
        'totalFormatted' => $cur . ' ' . number_format($total, 2),
        'currency' => $cur,
        'paidAt' => $paidAt,
        'gateway' => $gateway,
        'ref' => $ref,
        'invoiceUrl' => ab_mail_account_url('invoice?id=' . $id),
        'hostingUrl' => ab_mail_account_url('hosting'),
        'items' => $items,
    ], 'Payment received for ' . $num);

    ab_mail_send($email, 'Payment receipt — ' . $num, $html);
}

function ab_mail_payment_failed(array $customer, array $invoice, string $reason = ''): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $num = (string) ($invoice['invoice_number'] ?? '');
    $id = (int) ($invoice['id'] ?? 0);
    $html = ab_mail_render('payment_failed', 'Payment not completed', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'invoiceNumber' => $num,
        'invoiceUrl' => ab_mail_account_url('invoice?id=' . $id),
        'reason' => $reason,
    ], 'Payment failed for ' . $num);
    ab_mail_send($email, 'Payment not completed — ' . $num, $html);
}

function ab_mail_manual_payment_instructions(array $customer, array $invoice, string $instructions): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $num = (string) ($invoice['invoice_number'] ?? '');
    $cur = (string) ($invoice['currency'] ?? 'USD');
    $total = (float) ($invoice['total'] ?? 0);
    $id = (int) ($invoice['id'] ?? 0);
    $html = ab_mail_render('manual_payment', 'Bank transfer instructions', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'invoiceNumber' => $num,
        'totalFormatted' => $cur . ' ' . number_format($total, 2),
        'instructions' => $instructions,
        'invoiceUrl' => ab_mail_account_url('invoice?id=' . $id),
    ], 'Manual payment for ' . $num);
    ab_mail_send($email, 'Bank transfer — invoice ' . $num, $html);
}

function ab_mail_service_activated(array $customer, string $label, string $type, string $domain = '', string $managePath = 'hosting'): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $extra = '';
    if ($domain !== '' && strtolower($type) === 'hosting') {
        $extra = '<p style="margin:0 0 12px;font-size:13px;color:#6b7280;">Point DNS A records for your domain to our server IP, then request free SSL from Hosting.</p>';
    }
    $html = ab_mail_render('service_activated', 'Service activated', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'label' => $label,
        'type' => $type,
        'domain' => $domain,
        'manageUrl' => ab_mail_account_url($managePath),
        'extraHtml' => $extra,
    ], $type . ' active: ' . $label);
    ab_mail_send($email, 'Service active — ' . $label, $html);
}

function ab_mail_wordpress_ready(array $customer, string $domain, string $adminUser, int $serviceId): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $siteUrl = 'https://' . preg_replace('#^https?://#', '', $domain);
    $html = ab_mail_render('wordpress_ready', 'WordPress is ready', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'domain' => $domain,
        'adminUser' => $adminUser,
        'wpPanelUrl' => ab_mail_app_base() . '/panel/wp?id=' . $serviceId,
        'siteUrl' => $siteUrl,
    ], 'WordPress ready on ' . $domain);
    ab_mail_send($email, 'WordPress ready — ' . $domain, $html);
}

function ab_mail_dns_ssl_notice(array $customer, string $domain, string $message): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('dns_ssl_ready', 'DNS / SSL update', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'domain' => $domain,
        'message' => $message,
        'hostingUrl' => ab_mail_account_url('hosting'),
    ], $message);
    ab_mail_send($email, 'DNS / SSL — ' . $domain, $html);
}

/**
 * Broadcast to every eligible support agent — thread has no assignee yet.
 * @param array<string,mixed> $thread
 * @param array<string,mixed> $customer
 */
function ab_mail_chat_needs_agent(array $thread, array $customer, string $messageBody): void
{
    require_once __DIR__ . '/rbac.php';
    require_once __DIR__ . '/chat.php';
    $agents = ab_chat_eligible_agents();
    $recipients = array_values(array_filter(array_map(static fn ($a) => (string) ($a['email'] ?? ''), $agents)));
    if ($recipients === []) {
        return;
    }
    $html = ab_mail_render('chat_needs_agent', 'Customer needs a human', [
        'customerName' => (string) ($customer['name'] ?? 'Customer'),
        'customerEmail' => (string) ($customer['email'] ?? ''),
        'preview' => mb_substr(trim($messageBody), 0, 240),
        'conversationUrl' => ab_mail_app_base() . '/support/app-chat-thread?id=' . (int) ($thread['id'] ?? 0),
    ], 'A customer needs a human in live chat');
    ab_mail_send($recipients, 'Live chat — customer needs a human', $html);
}

/**
 * Notify the single agent a thread is assigned to about a new customer message.
 * @param array<string,mixed> $agent
 * @param array<string,mixed> $thread
 * @param array<string,mixed> $customer
 */
function ab_mail_chat_agent_notify(array $agent, array $thread, array $customer, string $messageBody): void
{
    $email = (string) ($agent['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('chat_needs_agent', 'New message from your customer', [
        'customerName' => (string) ($customer['name'] ?? 'Customer'),
        'customerEmail' => (string) ($customer['email'] ?? ''),
        'preview' => mb_substr(trim($messageBody), 0, 240),
        'conversationUrl' => ab_mail_app_base() . '/support/app-chat-thread?id=' . (int) ($thread['id'] ?? 0),
    ], 'New message in a conversation assigned to you');
    ab_mail_send($email, 'Live chat — new message from ' . (string) ($customer['name'] ?? 'a customer'), $html);
}

/**
 * A thread was just reassigned to this agent — sent immediately, no throttle.
 * @param array<string,mixed> $agent
 * @param array<string,mixed> $thread
 * @param array<string,mixed> $customer
 */
function ab_mail_chat_transfer(array $agent, array $thread, array $customer): void
{
    $email = (string) ($agent['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('chat_transfer', 'A conversation was transferred to you', [
        'agentName' => (string) ($agent['name'] ?? 'there'),
        'customerName' => (string) ($customer['name'] ?? 'Customer'),
        'customerEmail' => (string) ($customer['email'] ?? ''),
        'conversationUrl' => ab_mail_app_base() . '/support/app-chat-thread?id=' . (int) ($thread['id'] ?? 0),
    ], 'A conversation was transferred to you');
    ab_mail_send($email, 'Live chat — conversation transferred to you', $html);
}

/**
 * Customer got a reply from AI or an agent — sent on every admin reply.
 * @param array<string,mixed> $customer
 */
function ab_mail_chat_reply(array $customer, string $messageBody): void
{
    $email = (string) ($customer['email'] ?? '');
    if ($email === '') {
        return;
    }
    $html = ab_mail_render('chat_reply', 'New reply from Armorbullet Support', [
        'name' => (string) ($customer['name'] ?? 'there'),
        'preview' => mb_substr(trim($messageBody), 0, 240),
        'chatUrl' => ab_mail_account_url('chat'),
    ], 'You have a new reply from Armorbullet Support');
    ab_mail_send($email, 'New reply — Armorbullet Support', $html);
}
