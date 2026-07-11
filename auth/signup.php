<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/mail.php';
ab_session_start();

// Optional plan slug from pricing CTAs
if (!empty($_GET['plan'])) {
    $_SESSION['intent_plan'] = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $_GET['plan']));
}

// Return after signup (cart checkout, previous page, etc.)
$returnUrl = ab_safe_return_url(
    (string) ($_POST['redirect'] ?? $_GET['redirect'] ?? $_GET['next'] ?? ''),
    ''
);
if ($returnUrl !== '') {
    ab_set_intended_url($returnUrl);
}
// Shortcut: next=cart → account cart (panel)
if ($returnUrl === '' && (string) ($_GET['next'] ?? '') === 'cart') {
    ab_set_intended_url(ab_account_url('cart'));
    $returnUrl = ab_account_url('cart');
}

ab_redirect_if_customer();

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];
$redirectField = $returnUrl !== ''
    ? $returnUrl
    : ab_safe_return_url((string) ($_SESSION['intended_url'] ?? ''), ab_account_url());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session. Please try again.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $old = ['name' => $name, 'email' => $email, 'phone' => $phone];
        $redirectField = ab_safe_return_url((string) ($_POST['redirect'] ?? ''), $redirectField);

        if ($name === '' || mb_strlen($name) < 2) {
            $errors[] = 'Enter your full name.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (!ab_password_ok($password)) {
            $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
        }

        if (!$errors) {
            try {
                $check = ab_db()->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
                $check->execute([$email]);
                if ($check->fetch()) {
                    $errors[] = 'An account with this email already exists. Sign in instead.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = ab_db()->prepare(
                        'INSERT INTO customers (name, email, password_hash, phone) VALUES (?,?,?,?)'
                    );
                    $stmt->execute([
                        $name,
                        $email,
                        $hash,
                        $phone !== '' ? $phone : null,
                    ]);
                    $id = (int) ab_db()->lastInsertId();
                    $newCustomer = [
                        'id' => $id,
                        'name' => $name,
                        'email' => $email,
                    ];
                    ab_customer_login($newCustomer);
                    try {
                        ab_mail_welcome($newCustomer);
                    } catch (Throwable $mailEx) {
                        error_log('signup welcome mail: ' . $mailEx->getMessage());
                    }
                    ab_flash('success', 'Welcome to Armorbullet Host. Your account is ready.');
                    header('Location: ' . ab_resolve_return_url());
                    exit;
                }
            } catch (Throwable $e) {
                error_log('signup: ' . $e->getMessage());
                $errors[] = 'Could not create account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create account';
$pageSubtitle = 'Sign up';
require __DIR__ . '/_layout_start.php';
?>
                    <p class="text-sm text-neutral-400 mb-8">Start managing your hosting, billing, cart, and deployments.</p>

                    <form method="post" class="space-y-4" autocomplete="on">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="redirect" value="<?= ab_h($redirectField) ?>">

                        <div>
                            <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Full name</label>
                            <input id="name" name="name" type="text" required maxlength="120"
                                value="<?= ab_h($old['name']) ?>"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white placeholder:text-neutral-600 focus:outline-none focus:border-olive-400"
                                placeholder="Ada Okafor" autocomplete="name">
                        </div>

                        <div>
                            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Email</label>
                            <input id="email" name="email" type="email" required maxlength="190"
                                value="<?= ab_h($old['email']) ?>"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white placeholder:text-neutral-600 focus:outline-none focus:border-olive-400"
                                placeholder="you@company.com" autocomplete="email">
                        </div>

                        <div>
                            <label for="phone" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Phone <span class="text-neutral-600 normal-case tracking-normal">(optional)</span></label>
                            <input id="phone" name="phone" type="tel" maxlength="40"
                                value="<?= ab_h($old['phone']) ?>"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white placeholder:text-neutral-600 focus:outline-none focus:border-olive-400"
                                placeholder="+234 …" autocomplete="tel">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400">Password</label>
                                <button type="button" class="text-[11px] text-olive-400 hover:text-olive-200" onclick="togglePassword('password', this)">Show</button>
                            </div>
                            <input id="password" name="password" type="password" required minlength="8"
                                class="w-full bg-dark-surface border border-dark-border px-3 py-3 text-sm text-white focus:outline-none focus:border-olive-400"
                                placeholder="Min 8 chars, letter + number" autocomplete="new-password">
                            <div class="mt-2 h-1 bg-dark-border overflow-hidden">
                                <div id="pw-bar" class="h-full w-0 bg-olive-500 transition-all duration-300"></div>
                            </div>
                        </div>

                        <p class="text-[11px] text-neutral-500 leading-relaxed">
                            By creating an account you agree to our
                            <a href="../terms" class="text-olive-400 hover:text-olive-200 underline">Terms</a>,
                            <a href="../privacy" class="text-olive-400 hover:text-olive-200 underline">Privacy</a>,
                            <a href="../aup" class="text-olive-400 hover:text-olive-200 underline">Acceptable use</a>, and
                            <a href="../hosting-agreement" class="text-olive-400 hover:text-olive-200 underline">Hosting agreement</a>.
                        </p>
                        <button type="submit"
                            class="w-full mt-2 bg-olive-100 text-olive-950 font-bold text-sm py-3.5 uppercase tracking-wider hover:bg-white transition-colors">
                            Create account
                        </button>
                    </form>

                    <p class="mt-8 text-sm text-neutral-400 text-center">
                        Already have an account?
                        <a href="login" class="text-olive-300 font-semibold hover:text-white transition-colors">Sign in</a>
                    </p>
                    <script>
                        const pw = document.getElementById('password');
                        const bar = document.getElementById('pw-bar');
                        if (pw && bar) {
                            pw.addEventListener('input', () => {
                                const v = pw.value;
                                let score = 0;
                                if (v.length >= 8) score++;
                                if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
                                if (/[0-9]/.test(v)) score++;
                                if (/[^A-Za-z0-9]/.test(v)) score++;
                                const widths = ['0%', '25%', '50%', '75%', '100%'];
                                const colors = ['#51593c', '#68714f', '#868f6d', '#abb295', '#e6e9de'];
                                bar.style.width = widths[score];
                                bar.style.backgroundColor = colors[score];
                            });
                        }
                    </script>
<?php require __DIR__ . '/_layout_end.php'; ?>
