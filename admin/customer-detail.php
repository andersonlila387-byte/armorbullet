<?php
/**
 * Fragment endpoint — returns an HTML snippet for the customer slide-out
 * drawer (view or edit mode). Injected client-side via fetch(); not a full page.
 */
declare(strict_types=1);
$ab_admin_page = 'customers';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/wallet.php';
ab_require_admin();
ab_require_permission('customers.view');

header('Content-Type: text/html; charset=UTF-8');

$id = (int) ($_GET['id'] ?? 0);
$edit = !empty($_GET['edit']);

$stmt = ab_db()->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    echo '<p class="p-6 text-sm text-neutral-400">Customer not found.</p>';
    exit;
}

$serviceCount = 0;
$invoiceCount = 0;
$paidTotal = 0.0;
try {
    $st = ab_db()->prepare('SELECT COUNT(*) FROM customer_services WHERE customer_id = ?');
    $st->execute([$id]);
    $serviceCount = (int) $st->fetchColumn();
} catch (Throwable $e) {
}
try {
    $st = ab_db()->prepare('SELECT COUNT(*) FROM invoices WHERE customer_id = ?');
    $st->execute([$id]);
    $invoiceCount = (int) $st->fetchColumn();
    $st = ab_db()->prepare("SELECT COALESCE(SUM(total),0) FROM invoices WHERE customer_id = ? AND status = 'paid'");
    $st->execute([$id]);
    $paidTotal = (float) $st->fetchColumn();
} catch (Throwable $e) {
}
$walletBalance = ab_wallet_balance($id);

$isActive = !isset($customer['is_active']) || (int) $customer['is_active'] === 1;
?>
<?php if ($edit && ab_admin_can('customers.manage')): ?>
<form method="post" action="customers" class="p-5 space-y-4">
    <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Name</label>
        <input name="name" value="<?= ab_h((string) $customer['name']) ?>" required
            class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
    </div>
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Email</label>
        <input type="email" name="email" value="<?= ab_h((string) $customer['email']) ?>" required
            class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-olive-400">
    </div>
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Phone</label>
        <input name="phone" value="<?= ab_h((string) ($customer['phone'] ?? '')) ?>"
            class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
    </div>
    <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
        <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?> class="accent-olive-500">
        Account active (unchecked = blocked, cannot sign in)
    </label>
    <div class="flex gap-2 pt-2">
        <button type="submit" class="flex-1 bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Save changes</button>
        <button type="button" class="js-ab-drawer-close border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-xs uppercase font-bold rounded-[5px] hover:border-olive-400">Cancel</button>
    </div>
</form>
<?php else: ?>
<div class="p-5 space-y-5">
    <div class="flex items-center gap-3">
        <div class="w-12 h-12 rounded-full bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 flex items-center justify-center text-lg font-bold font-fancy shrink-0">
            <?= ab_h(strtoupper(mb_substr((string) $customer['name'], 0, 1)) ?: '?') ?>
        </div>
        <div class="min-w-0">
            <p class="font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $customer['name']) ?></p>
            <p class="text-xs text-neutral-400 dark:text-dark-muted font-mono truncate"><?= ab_h((string) $customer['email']) ?></p>
        </div>
    </div>

    <div>
        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase px-2.5 py-1 rounded-full <?= $isActive ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300' ?>">
            <span class="w-1.5 h-1.5 rounded-full <?= $isActive ? 'bg-emerald-500' : 'bg-red-500' ?>"></span>
            <?= $isActive ? 'Active' : 'Blocked' ?>
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Customer ID</dt>
            <dd class="font-mono text-neutral-900 dark:text-white mt-0.5">#<?= (int) $customer['id'] ?></dd>
        </div>
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Phone</dt>
            <dd class="text-neutral-900 dark:text-white mt-0.5"><?= ab_h((string) ($customer['phone'] ?? '—')) ?></dd>
        </div>
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Email verified</dt>
            <dd class="text-neutral-900 dark:text-white mt-0.5"><?= !empty($customer['email_verified_at']) ? ab_h((string) $customer['email_verified_at']) : 'Not verified' ?></dd>
        </div>
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Last login</dt>
            <dd class="text-neutral-900 dark:text-white mt-0.5"><?= !empty($customer['last_login_at']) ? ab_h((string) $customer['last_login_at']) : 'Never' ?></dd>
        </div>
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Joined</dt>
            <dd class="text-neutral-900 dark:text-white mt-0.5"><?= ab_h((string) $customer['created_at']) ?></dd>
        </div>
        <div>
            <dt class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Updated</dt>
            <dd class="text-neutral-900 dark:text-white mt-0.5"><?= ab_h((string) $customer['updated_at']) ?></dd>
        </div>
    </dl>

    <div class="grid grid-cols-3 gap-3 pt-2 border-t border-neutral-100 dark:border-dark-border">
        <div class="bg-[#F4F5F7] dark:bg-dark rounded-[5px] p-3">
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Services</p>
            <p class="text-xl font-bold text-neutral-900 dark:text-white mt-1"><?= (int) $serviceCount ?></p>
        </div>
        <div class="bg-[#F4F5F7] dark:bg-dark rounded-[5px] p-3">
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Paid (all-time)</p>
            <p class="text-xl font-bold text-neutral-900 dark:text-white mt-1"><?= ab_h(ab_money($paidTotal)) ?></p>
            <p class="text-[10px] text-neutral-400 dark:text-dark-muted mt-0.5"><?= (int) $invoiceCount ?> invoice<?= $invoiceCount === 1 ? '' : 's' ?></p>
        </div>
        <div class="bg-[#F4F5F7] dark:bg-dark rounded-[5px] p-3">
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted">Wallet</p>
            <p class="text-xl font-bold text-neutral-900 dark:text-white mt-1"><?= ab_h(ab_money($walletBalance)) ?></p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 pt-2">
        <a href="services?customer_id=<?= (int) $customer['id'] ?>" class="text-[11px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">View services →</a>
    </div>
</div>
<?php endif; ?>
