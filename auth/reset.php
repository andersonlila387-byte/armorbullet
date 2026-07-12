<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';

ab_session_start();
ab_redirect_if_customer();

$errors = [];
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$email = strtolower(trim((string) ($_GET['email'] ?? $_POST['email'] ?? '')));
$valid = false;
$done = false;

function ab_find_reset(string $email, string $token): ?array
{
    if ($email === '' || $token === '') {
        return null;
    }
    $tokenHash = hash('sha256', $token);
    $stmt = ab_db()->prepare(
        'SELECT id, email, expires_at, used_at FROM password_resets
         WHERE email = ? AND token_hash = ? AND used_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$email, $tokenHash]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if (strtotime((string) $row['expires_at']) < time()) {
        return null;
    }
    return $row;
}

try {
    $resetRow = ab_find_reset($email, $token);
    $valid = $resetRow !== null;
} catch (Throwable $e) {
    $errors[] = 'Could not validate reset token.';
    $valid = false;
    $resetRow = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session. Please try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if (!ab_password_ok($password)) {
            $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                ab_db()->prepare('UPDATE customers SET password_hash = ? WHERE email = ?')->execute([$hash, $email]);
                ab_db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([(int) $resetRow['id']]);
                ab_db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE email = ? AND used_at IS NULL')->execute([$email]);
                try {
                    require_once dirname(__DIR__) . '/includes/mail.php';
                    $st = ab_db()->prepare('SELECT id, name, email FROM customers WHERE email = ? LIMIT 1');
                    $st->execute([$email]);
                    $cust = $st->fetch();
                    if ($cust) {
                        ab_mail_password_changed($cust);
                    }
                } catch (Throwable $mailEx) {
                    error_log('password changed mail: ' . $mailEx->getMessage());
                }
                $done = true;
                ab_flash('success', 'Password updated. You can sign in now.');
            } catch (Throwable $e) {
                error_log('reset: ' . $e->getMessage());
                $errors[] = 'Could not update password.';
            }
        }
    }
}

$pageTitle = 'Reset password';
$pageSubtitle = 'Account recovery';
require __DIR__ . '/_layout_start.php';
?>
                    <?php if ($done): ?>
                    <?php ab_alert_boot('success', 'Your password has been changed. You can sign in now.', 'Password updated'); ?>
                    <p class="text-sm text-neutral-400 mb-6">Your password has been changed.</p>
                    <a href="login"
                        class="inline-flex w-full justify-center bg-olive-100 text-olive-950 font-bold text-sm py-3.5 uppercase tracking-wider hover:bg-white transition-colors">
                        Sign in
                    </a>
                    <?php elseif (!$valid): ?>
                    <?php ab_alert_boot('error', 'This reset link is invalid or has expired. Request a new one.', 'Link expired'); ?>
                    <p class="text-sm text-neutral-400 mb-6">This reset link is invalid or has expired.</p>
                    <a href="forgot" class="text-sm text-olive-300 hover:text-white">Request new link →</a>
                    <?php else: ?>
                    <p class="text-sm text-neutral-400 mb-8">Choose a new password for <strong class="text-neutral-200"><?= ab_h($email) ?></strong>.</p>

                    <form method="post" class="space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="token" value="<?= ab_h($token) ?>">
                        <input type="hidden" name="email" value="<?= ab_h($email) ?>">

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400">New password</label>
                                <button type="button" class="text-[11px] text-olive-400" onclick="togglePassword('password', this)">Show</button>
                            </div>
                            <input id="password" name="password" type="password" required minlength="8"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white focus:outline-none focus:border-olive-400"
                                autocomplete="new-password">
                        </div>
                        <div>
                            <label for="password_confirm" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Confirm password</label>
                            <input id="password_confirm" name="password_confirm" type="password" required minlength="8"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white focus:outline-none focus:border-olive-400"
                                autocomplete="new-password">
                        </div>
                        <button type="submit"
                            class="w-full bg-olive-100 text-olive-950 font-bold text-sm py-3.5 uppercase tracking-wider hover:bg-white transition-colors">
                            Update password
                        </button>
                    </form>
                    <?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
