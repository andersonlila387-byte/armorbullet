<?php
declare(strict_types=1);
$ab_account_page = 'password';
$ab_account_title = 'Password & security';
$ab_account_crumb = [['label' => 'Account', 'href' => 'profile'], ['label' => 'Password']];
require __DIR__ . '/_init.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session.';
    } else {
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        try {
            $stmt = ab_db()->prepare('SELECT password_hash FROM customers WHERE id = ?');
            $stmt->execute([(int) $customer['id']]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($current, $row['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (!ab_password_ok($password)) {
                $errors[] = 'New password must be at least 8 characters with a letter and a number.';
            } elseif ($password !== $confirm) {
                $errors[] = 'New passwords do not match.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                ab_db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')
                    ->execute([$hash, (int) $customer['id']]);
                ab_flash('success', 'Password changed successfully.');
                header('Location: password');
                exit;
            }
        } catch (Throwable $e) {
            $errors[] = 'Could not update password.';
        }
    }
}

require __DIR__ . '/_layout_start.php';
ab_alert_errors($errors);
?>

                <div class="max-w-lg">
                    <p class="text-sm text-neutral-400 mb-6">Use a strong unique password. You will stay signed in on this device.</p>
                    <form method="post" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Current password</label>
                            <input type="password" name="current_password" required
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                autocomplete="current-password">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">New password</label>
                            <input type="password" name="password" required minlength="8"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                autocomplete="new-password">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Confirm new password</label>
                            <input type="password" name="password_confirm" required minlength="8"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                autocomplete="new-password">
                        </div>
                        <button type="submit" class="rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white font-bold text-xs uppercase tracking-wider px-5 py-3 hover:opacity-90">
                            Update password
                        </button>
                    </form>
                </div>

<?php require __DIR__ . '/_layout_end.php'; ?>
