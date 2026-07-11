<?php
/**
 * Admin — admin users (create, assign role, activate/deactivate, delete).
 */
declare(strict_types=1);
$ab_admin_page = 'admins';
$ab_admin_title = 'Admin users';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();
ab_require_permission('admins.view');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('admins.manage');
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'support');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Name and a valid email are required.';
            } elseif (strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } elseif (!array_key_exists($role, AB_ROLES)) {
                $errors[] = 'Invalid role.';
            } else {
                try {
                    ab_db()->prepare('INSERT INTO admins (email, password_hash, name, role) VALUES (?,?,?,?)')
                        ->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $role]);
                    $newId = (int) ab_db()->lastInsertId();
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'admin_create', 'admin', $newId, 'Created admin ' . $email . ' (' . $role . ')');
                    ab_flash('success', 'Admin "' . $name . '" created.');
                    header('Location: admins');
                    exit;
                } catch (Throwable $e) {
                    $errors[] = 'Could not create admin (email may already be in use).';
                }
            }
        } elseif ($action === 'update_role') {
            $id = (int) ($_POST['id'] ?? 0);
            $role = (string) ($_POST['role'] ?? '');
            $isActive = !empty($_POST['is_active']) ? 1 : 0;
            if ($id === ab_current_admin_id() && $isActive === 0) {
                ab_flash('error', 'You cannot deactivate your own account.');
            } elseif (!array_key_exists($role, AB_ROLES)) {
                ab_flash('error', 'Invalid role.');
            } else {
                ab_db()->prepare('UPDATE admins SET role = ?, is_active = ? WHERE id = ?')->execute([$role, $isActive, $id]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'admin_update', 'admin', $id, 'Set role=' . $role . ' active=' . $isActive);
                ab_flash('success', 'Admin #' . $id . ' updated.');
            }
            header('Location: admins');
            exit;
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === ab_current_admin_id()) {
                ab_flash('error', 'You cannot delete your own account.');
            } else {
                try {
                    $count = (int) ab_db()->query("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND is_active = 1")->fetchColumn();
                    $st = ab_db()->prepare('SELECT role FROM admins WHERE id = ?');
                    $st->execute([$id]);
                    $targetRole = (string) $st->fetchColumn();
                    if ($targetRole === 'super_admin' && $count <= 1) {
                        ab_flash('error', 'Cannot delete the last active Super Admin.');
                    } else {
                        ab_db()->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
                        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'admin_delete', 'admin', $id, 'Deleted admin #' . $id);
                        ab_flash('success', 'Admin #' . $id . ' deleted.');
                    }
                } catch (Throwable $e) {
                    ab_flash('error', 'Could not delete admin.');
                }
            }
            header('Location: admins');
            exit;
        }
    }
}

try {
    $admins = ab_db()->query('SELECT id, name, email, role, is_active, last_login_at, last_login_ip, created_at FROM admins ORDER BY id ASC')->fetchAll();
} catch (Throwable $e) {
    $admins = [];
}
require __DIR__ . '/_layout_start.php';
?>
<?php ab_alert_errors($errors, 'Could not save admin'); ?>

<?php if (ab_admin_can('admins.manage')): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">Add admin</p>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Name</label>
            <input name="name" required class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Email</label>
            <input type="email" name="email" required class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm font-mono focus:outline-none focus:border-olive-400">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Password</label>
            <input type="password" name="password" required minlength="8" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Role</label>
            <select name="role" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400">
                <?php foreach (AB_ROLES as $slug => $label): ?>
                <option value="<?= ab_h($slug) ?>" <?= $slug === 'support' ? 'selected' : '' ?>><?= ab_h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-4 py-2.5 rounded-[5px] hover:opacity-90">Create</button>
    </form>
</div>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[760px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Name</th>
                <th class="p-3">Email</th>
                <th class="p-3">Role</th>
                <th class="p-3">Status</th>
                <th class="p-3">Last login</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admins as $a): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $a['id'] ?></td>
                <td class="p-3 text-neutral-900 dark:text-white"><?= ab_h((string) $a['name']) ?><?= (int) $a['id'] === ab_current_admin_id() ? ' <span class="text-[10px] text-olive-600 dark:text-olive-400">(you)</span>' : '' ?></td>
                <td class="p-3 font-mono text-xs text-neutral-600 dark:text-neutral-300"><?= ab_h((string) $a['email']) ?></td>
                <td class="p-3 text-xs">
                    <?php if (ab_admin_can('admins.manage')): ?>
                    <form method="post" class="flex items-center gap-2">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_role">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <select name="role" onchange="this.form.submit()"
                            class="bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[4px] px-2 py-1 text-xs">
                            <?php foreach (AB_ROLES as $slug => $label): ?>
                            <option value="<?= ab_h($slug) ?>" <?= $slug === $a['role'] ? 'selected' : '' ?>><?= ab_h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="is_active" value="<?= (int) $a['is_active'] ?>">
                    </form>
                    <?php else: ?>
                    <?= ab_h(ab_role_label((string) $a['role'])) ?>
                    <?php endif; ?>
                </td>
                <td class="p-3">
                    <?php if (ab_admin_can('admins.manage')): ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_role">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="role" value="<?= ab_h((string) $a['role']) ?>">
                        <button type="submit" name="is_active" value="<?= (int) $a['is_active'] === 1 ? '0' : '1' ?>"
                            class="text-[10px] font-bold uppercase px-2 py-1 rounded-full <?= (int) $a['is_active'] === 1 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300' ?>">
                            <?= (int) $a['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                        </button>
                    </form>
                    <?php else: ?>
                    <span class="text-[10px] font-bold uppercase px-2 py-1 rounded-full <?= (int) $a['is_active'] === 1 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300' ?>"><?= (int) $a['is_active'] === 1 ? 'Active' : 'Inactive' ?></span>
                    <?php endif; ?>
                </td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted">
                    <?= !empty($a['last_login_at']) ? ab_h((string) $a['last_login_at']) : 'Never' ?>
                    <?php if (!empty($a['last_login_ip'])): ?><br><span class="font-mono"><?= ab_h((string) $a['last_login_ip']) ?></span><?php endif; ?>
                </td>
                <td class="p-3 text-right">
                    <?php if (ab_admin_can('admins.manage') && (int) $a['id'] !== ab_current_admin_id()): ?>
                    <form method="post" class="js-ab-confirm-delete" data-message="Delete admin <?= ab_h((string) $a['email']) ?>?">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    document.querySelectorAll('form.js-ab-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = form.getAttribute('data-message') || 'Are you sure?';
            if (!window.AbAlert) { if (confirm(msg)) form.submit(); return; }
            AbAlert.confirm({ icon: 'warning', title: 'Delete admin?', text: msg, confirmText: 'Delete', cancelText: 'Cancel', confirmDanger: true })
                .then(function (ok) { if (ok) form.submit(); });
        });
    });
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
