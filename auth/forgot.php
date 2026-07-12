<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';

ab_session_start();
ab_redirect_if_customer();

$errors = [];
$devResetLink = null;
$email = '';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session. Please try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        } else {
            try {
                $stmt = ab_db()->prepare('SELECT id, email FROM customers WHERE email = ? AND is_active = 1 LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // Always show success to avoid email enumeration — but only create token if user exists
                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expires = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');

                    ab_db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE email = ? AND used_at IS NULL')
                        ->execute([$email]);
                    ab_db()->prepare(
                        'INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?,?,?)'
                    )->execute([$email, $tokenHash, $expires]);

                    $devResetLink = ab_auth_url('reset?token=' . urlencode($token) . '&email=' . urlencode($email));
                    // Absolute URL for email
                    $base = (string) (ab_config()['app_url'] ?? 'http://localhost/hosting');
                    $base = preg_replace('#/public/?$#', '', $base) ?: $base;
                    $resetAbsolute = rtrim($base, '/') . '/auth/reset?token=' . urlencode($token) . '&email=' . urlencode($email);

                    require_once dirname(__DIR__) . '/includes/mail.php';
                    ab_mail_password_reset($email, $resetAbsolute);
                }
                $sent = true;
            } catch (Throwable $e) {
                error_log('forgot: ' . $e->getMessage());
                $errors[] = 'Could not process request. Check database tables are migrated.';
            }
        }
    }
}

$pageTitle = 'Forgot password';
$pageSubtitle = 'Account recovery';
require __DIR__ . '/_layout_start.php';
?>
                    <p class="text-sm text-neutral-400 mb-8">We’ll send a reset link if that email is registered.</p>

                    <?php if ($sent): ?>
                    <?php ab_alert_boot('success', 'If that email is registered, a reset link is ready. Use the local link on this page while mail is offline.', 'Check your inbox'); ?>
                    <div class="mb-5 border border-olive-800 bg-olive-900/40 text-olive-100 text-sm px-4 py-3">
                        If an account exists for <strong><?= ab_h($email) ?></strong>, a reset link has been prepared.
                        Check your email — or use the local link below while mail is not configured.
                    </div>
                    <?php if ($devResetLink && ((ab_config()['env'] ?? 'local') === 'local')): ?>
                    <div class="mb-6 border border-dark-border bg-dark-surface p-4 text-xs break-all">
                        <p class="text-neutral-500 mb-2 uppercase tracking-wider font-bold text-[10px]">Local dev reset link</p>
                        <a href="<?= ab_h($devResetLink) ?>" class="text-olive-300 hover:text-white"><?= ab_h($devResetLink) ?></a>
                    </div>
                    <?php endif; ?>
                    <a href="login" class="inline-flex text-sm text-olive-300 hover:text-white">← Back to sign in</a>
                    <?php else: ?>

                    <form method="post" class="space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div>
                            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Email</label>
                            <input id="email" name="email" type="email" required
                                value="<?= ab_h($email) ?>"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white focus:outline-none focus:border-olive-400"
                                autocomplete="email">
                        </div>
                        <button type="submit"
                            class="w-full bg-olive-100 text-olive-950 font-bold text-sm py-3.5 uppercase tracking-wider hover:bg-white transition-colors">
                            Send reset link
                        </button>
                    </form>

                    <p class="mt-8 text-sm text-neutral-400 text-center">
                        <a href="login" class="text-olive-300 hover:text-white">← Back to sign in</a>
                    </p>
                    <?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
