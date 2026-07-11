<?php
/**
 * Admin — customers list (T12) with view/edit/block/delete actions.
 */
declare(strict_types=1);
$ab_admin_page = 'customers';
$ab_admin_title = 'Customers';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('customers.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('customers.manage');
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid CSRF token.');
    } elseif ($action === 'update' && $id > 0) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ab_flash('error', 'Name and a valid email are required.');
        } else {
            try {
                ab_db()->prepare('UPDATE customers SET name = ?, email = ?, phone = ?, is_active = ? WHERE id = ?')
                    ->execute([$name, $email, $phone !== '' ? $phone : null, $isActive, $id]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'customer_update', 'customer', $id, 'Updated customer #' . $id);
                ab_flash('success', 'Customer #' . $id . ' updated.');
            } catch (Throwable $e) {
                ab_flash('error', 'Could not save (email may already be in use).');
            }
        }
    } elseif ($action === 'toggle_block' && $id > 0) {
        try {
            ab_db()->prepare('UPDATE customers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
            $st = ab_db()->prepare('SELECT is_active FROM customers WHERE id = ?');
            $st->execute([$id]);
            $nowActive = (int) $st->fetchColumn();
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), $nowActive ? 'customer_unblock' : 'customer_block', 'customer', $id, ($nowActive ? 'Unblocked' : 'Blocked') . ' customer #' . $id);
            ab_flash('success', 'Customer #' . $id . ' ' . ($nowActive ? 'unblocked' : 'blocked') . '.');
        } catch (Throwable $e) {
            ab_flash('error', 'Could not update status.');
        }
    } elseif ($action === 'delete' && $id > 0) {
        try {
            ab_db()->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'customer_delete', 'customer', $id, 'Deleted customer #' . $id);
            ab_flash('success', 'Customer #' . $id . ' deleted.');
        } catch (Throwable $e) {
            ab_flash('error', 'Could not delete (may have linked records).');
        }
    }
    header('Location: customers' . (isset($_GET['q']) ? '?q=' . rawurlencode((string) $_GET['q']) : ''));
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));

try {
    if ($q !== '') {
        $st = ab_db()->prepare(
            "SELECT id, name, email, phone, created_at, is_active FROM customers
             WHERE email LIKE ? OR name LIKE ? OR CAST(id AS CHAR) = ?
             ORDER BY id DESC LIMIT 200"
        );
        $like = '%' . $q . '%';
        $st->execute([$like, $like, $q]);
        $rows = $st->fetchAll();
    } else {
        $rows = ab_db()->query(
            'SELECT id, name, email, phone, created_at, is_active FROM customers ORDER BY id DESC LIMIT 200'
        )->fetchAll();
    }
} catch (Throwable $e) {
    $rows = [];
}
require __DIR__ . '/_layout_start.php';
?>

<form method="get" class="mb-4 flex gap-2">
    <input name="q" value="<?= ab_h($q) ?>" placeholder="Search email, name, id"
        class="flex-1 max-w-md rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2 text-sm shadow-card focus:outline-none focus:border-olive-400">
    <button class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2 rounded-[5px]">Search</button>
</form>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Name</th>
                <th class="p-3">Email</th>
                <th class="p-3">Status</th>
                <th class="p-3">Created</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="6" class="p-6 text-neutral-400">No customers found.</td></tr>
            <?php else: foreach ($rows as $r):
                $isActive = !isset($r['is_active']) || (int) $r['is_active'] === 1;
            ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60 hover:bg-neutral-50 dark:hover:bg-white/[0.03]">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                <td class="p-3 text-neutral-900 dark:text-white"><?= ab_h((string) ($r['name'] ?? '')) ?></td>
                <td class="p-3 font-mono text-xs text-neutral-600 dark:text-neutral-300"><?= ab_h((string) ($r['email'] ?? '')) ?></td>
                <td class="p-3">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= $isActive ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300' ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $isActive ? 'bg-emerald-500' : 'bg-red-500' ?>"></span>
                        <?= $isActive ? 'Active' : 'Blocked' ?>
                    </span>
                </td>
                <td class="p-3 text-neutral-400 dark:text-dark-muted text-xs"><?= ab_h((string) ($r['created_at'] ?? '')) ?></td>
                <td class="p-3">
                    <div class="flex items-center justify-end gap-1">
                        <button type="button" title="View full info" data-drawer-open data-customer-id="<?= (int) $r['id'] ?>" data-mode="view"
                            class="w-7 h-7 flex items-center justify-center rounded-[5px] text-neutral-400 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 hover:bg-neutral-100 dark:hover:bg-white/[0.06] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </button>
                        <?php if (ab_admin_can('customers.manage')): ?>
                        <button type="button" title="Edit user info" data-drawer-open data-customer-id="<?= (int) $r['id'] ?>" data-mode="edit"
                            class="w-7 h-7 flex items-center justify-center rounded-[5px] text-neutral-400 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 hover:bg-neutral-100 dark:hover:bg-white/[0.06] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v4.875a2.625 2.625 0 01-2.625 2.625H4.125A2.625 2.625 0 011.5 18.375V5.625A2.625 2.625 0 014.125 3H9"/></svg>
                        </button>
                        <form method="post" class="js-ab-confirm-block" data-message="<?= $isActive ? 'Block this customer? They will not be able to sign in.' : 'Unblock this customer?' ?>">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle_block">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" title="<?= $isActive ? 'Block' : 'Unblock' ?>"
                                class="w-7 h-7 flex items-center justify-center rounded-[5px] text-neutral-400 dark:text-dark-muted hover:text-amber-600 dark:hover:text-amber-400 hover:bg-neutral-100 dark:hover:bg-white/[0.06] transition-colors">
                                <?php if ($isActive): ?>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                <?php else: ?>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <?php endif; ?>
                            </button>
                        </form>
                        <form method="post" class="js-ab-confirm-delete" data-message="Delete customer #<?= (int) $r['id'] ?> permanently? This also removes their invoices and cannot be undone.">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" title="Delete"
                                class="w-7 h-7 flex items-center justify-center rounded-[5px] text-neutral-400 dark:text-dark-muted hover:text-red-600 dark:hover:text-red-400 hover:bg-neutral-100 dark:hover:bg-white/[0.06] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </form>
                        <?php endif; ?>
                        <a href="services?customer_id=<?= (int) $r['id'] ?>" title="Services"
                            class="w-7 h-7 flex items-center justify-center rounded-[5px] text-neutral-400 dark:text-dark-muted hover:text-olive-700 dark:hover:text-olive-300 hover:bg-neutral-100 dark:hover:bg-white/[0.06] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Slide-out drawer: full customer info (view) / edit form -->
<div id="cust-drawer-backdrop" class="fixed inset-0 bg-black/40 z-40 opacity-0 pointer-events-none transition-opacity duration-200"></div>
<aside id="cust-drawer" class="fixed top-0 right-0 h-full w-full max-w-sm bg-white dark:bg-dark-card shadow-2xl z-50 translate-x-full transition-transform duration-250 ease-out flex flex-col">
    <div class="h-14 px-4 flex items-center justify-between border-b border-neutral-100 dark:border-dark-border shrink-0">
        <p id="cust-drawer-title" class="text-sm font-bold text-neutral-900 dark:text-white">Customer</p>
        <button type="button" class="js-ab-drawer-close w-8 h-8 flex items-center justify-center rounded-[5px] text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5" aria-label="Close">✕</button>
    </div>
    <div id="cust-drawer-body" class="flex-1 overflow-y-auto panel-scroll">
        <div class="p-6 text-center text-sm text-neutral-400">Loading…</div>
    </div>
</aside>

<script>
    (function () {
        var backdrop = document.getElementById('cust-drawer-backdrop');
        var drawer = document.getElementById('cust-drawer');
        var body = document.getElementById('cust-drawer-body');
        var title = document.getElementById('cust-drawer-title');

        function openDrawer() {
            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            drawer.classList.remove('translate-x-full');
        }
        function closeDrawer() {
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            drawer.classList.add('translate-x-full');
        }
        backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });
        document.addEventListener('click', function (e) {
            if (e.target.closest('.js-ab-drawer-close')) closeDrawer();
        });

        document.querySelectorAll('[data-drawer-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-customer-id');
                var mode = btn.getAttribute('data-mode');
                title.textContent = mode === 'edit' ? 'Edit customer' : 'Customer details';
                body.innerHTML = '<div class="p-6 text-center text-sm text-neutral-400">Loading…</div>';
                openDrawer();
                fetch('customer-detail?id=' + encodeURIComponent(id) + (mode === 'edit' ? '&edit=1' : ''), { credentials: 'same-origin' })
                    .then(function (r) { return r.text(); })
                    .then(function (html) { body.innerHTML = html; })
                    .catch(function () { body.innerHTML = '<p class="p-6 text-sm text-red-500">Could not load customer.</p>'; });
            });
        });

        // Delete / block confirmations (AbAlert if available, else native confirm)
        document.querySelectorAll('form.js-ab-confirm-delete, form.js-ab-confirm-block').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var msg = form.getAttribute('data-message') || 'Are you sure?';
                var danger = form.classList.contains('js-ab-confirm-delete');
                if (!window.AbAlert) {
                    if (confirm(msg)) form.submit();
                    return;
                }
                AbAlert.confirm({
                    icon: 'warning',
                    title: danger ? 'Delete customer?' : 'Update status?',
                    text: msg,
                    confirmText: danger ? 'Delete' : 'Confirm',
                    cancelText: 'Cancel',
                    confirmDanger: danger
                }).then(function (ok) { if (ok) form.submit(); });
            });
        });
    })();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
