<?php
declare(strict_types=1);
$ab_account_page = 'profile';
$ab_account_title = 'Profile';
$ab_account_crumb = [['label' => 'Account', 'href' => 'profile'], ['label' => 'Profile']];
require __DIR__ . '/_init.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid session.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) < 2) {
            $errors[] = 'Enter your full name.';
        }
        if (!$errors) {
            try {
                ab_db()->prepare('UPDATE customers SET name = ?, phone = ? WHERE id = ?')
                    ->execute([$name, $phone !== '' ? $phone : null, (int) $customer['id']]);
                $_SESSION['customer_name'] = $name;
                ab_flash('success', 'Profile updated.');
                header('Location: profile');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Could not save profile.';
            }
        }
    }
}

$customer = ab_customer();
require __DIR__ . '/_layout_start.php';
ab_alert_errors($errors);
?>

                <div class="max-w-lg">
                    <p class="text-sm text-neutral-400 mb-6">Update how we address you and how to reach you.</p>
                    <form method="post" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Email</label>
                            <input type="email" disabled value="<?= ab_h((string) $customer['email']) ?>"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm text-neutral-500">
                            <p class="mt-1 text-[11px] text-neutral-400">Contact support to change email.</p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Full name</label>
                            <input name="name" required value="<?= ab_h((string) $customer['name']) ?>"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Phone</label>
                            <input name="phone" value="<?= ab_h((string) ($customer['phone'] ?? '')) ?>"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <button type="submit" class="rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white font-bold text-xs uppercase tracking-wider px-5 py-3 hover:opacity-90">
                            Save profile
                        </button>
                    </form>
                </div>

<?php require __DIR__ . '/_layout_end.php'; ?>
