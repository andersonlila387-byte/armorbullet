<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/mail.php';
require_once dirname(__DIR__) . '/includes/security.php';
ab_session_start();

// Capture return URL early (session expire / deep link)
$returnUrl = ab_safe_return_url(
    (string) ($_POST['redirect'] ?? $_GET['redirect'] ?? $_GET['next'] ?? ''),
    ''
);
if ($returnUrl !== '') {
    ab_set_intended_url($returnUrl);
}

ab_redirect_if_customer();

$errors = [];
$email = '';
// Prefer explicit param, else intended session (for re-render after failed login)
$redirectField = $returnUrl !== ''
    ? $returnUrl
    : ab_safe_return_url((string) ($_SESSION['intended_url'] ?? ''), ab_account_url());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session. Please try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        // Keep return path across failed attempts
        $redirectField = ab_safe_return_url((string) ($_POST['redirect'] ?? ''), $redirectField);

        if (ab_is_ip_blocked(ab_client_ip())) {
            $errors[] = 'Too many failed attempts from this network. Try again later.';
        } elseif ($email === '' || $password === '') {
            $errors[] = 'Email and password are required.';
        } else {
            try {
                $stmt = ab_db()->prepare(
                    'SELECT id, name, email, password_hash, is_active FROM customers WHERE email = ? LIMIT 1'
                );
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                if (!$user || !(int) $user['is_active']) {
                    $errors[] = 'Invalid email or password.';
                    ab_record_login('customer', $user['id'] ?? null, $email, false, 'bad_credentials');
                } elseif (!password_verify($password, $user['password_hash'])) {
                    $errors[] = 'Invalid email or password.';
                    ab_record_login('customer', (int) $user['id'], $email, false, 'bad_credentials');
                } else {
                    ab_record_login('customer', (int) $user['id'], $email, true);
                    ab_customer_login($user);
                    if ($remember) {
                        // Extend session cookie ~30 days
                        $params = session_get_cookie_params();
                        setcookie(session_name(), session_id(), [
                            'expires' => time() + 60 * 60 * 24 * 30,
                            'path' => $params['path'] ?: '/',
                            'domain' => $params['domain'] ?: '',
                            'secure' => !empty($params['secure']),
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    }
                    try {
                        ab_mail_login_alert([
                            'id' => (int) $user['id'],
                            'name' => (string) $user['name'],
                            'email' => (string) $user['email'],
                        ]);
                    } catch (Throwable $mailEx) {
                        error_log('login alert mail: ' . $mailEx->getMessage());
                    }
                    // Cart stays in session; send user back where they were
                    $go = ab_resolve_return_url();
                    header('Location: ' . $go);
                    exit;
                }
            } catch (Throwable $e) {
                error_log('login: ' . $e->getMessage());
                $errors[] = 'Could not sign in. Is the database ready?';
            }
        }
    }
}

$pageTitle = 'Sign in';
$pageSubtitle = 'Welcome back';
require __DIR__ . '/_layout_start.php';
?>
                    <p class="text-sm text-neutral-400 mb-8">Access your hosting account, cart, and services.</p>

                    <form method="post" action="login<?= $redirectField !== ab_account_url() ? '?redirect=' . rawurlencode($redirectField) : '' ?>" class="space-y-4" autocomplete="on">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="redirect" value="<?= ab_h($redirectField) ?>">

                        <div>
                            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Email</label>
                            <input id="email" name="email" type="email" required
                                value="<?= ab_h($email) ?>"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white placeholder:text-neutral-600 focus:outline-none focus:border-olive-400"
                                placeholder="you@company.com" autocomplete="email">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400">Password</label>
                                <button type="button" class="text-[11px] text-olive-400 hover:text-olive-200" onclick="togglePassword('password', this)">Show</button>
                            </div>
                            <input id="password" name="password" type="password" required
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white focus:outline-none focus:border-olive-400"
                                autocomplete="current-password">
                        </div>

                        <div class="flex items-center justify-between gap-3 text-sm">
                            <label class="inline-flex items-center gap-2 text-neutral-400 cursor-pointer">
                                <input type="checkbox" name="remember" value="1" class="accent-olive-400">
                                Remember me
                            </label>
                            <a href="forgot" class="text-olive-300 hover:text-white transition-colors text-[13px]">Forgot password?</a>
                        </div>

                        <button type="submit"
                            class="w-full bg-olive-100 text-olive-950 font-bold text-sm py-3.5 uppercase tracking-wider hover:bg-white transition-colors">
                            Sign in
                        </button>
                    </form>

                    <p class="mt-8 text-sm text-neutral-400 text-center">
                        New here?
                        <a href="signup<?= $redirectField !== ab_account_url() ? '?redirect=' . rawurlencode($redirectField) : '' ?>" class="text-olive-300 font-semibold hover:text-white transition-colors">Create an account</a>
                    </p>
<?php require __DIR__ . '/_layout_end.php'; ?>
