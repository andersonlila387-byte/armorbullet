<?php
/**
 * Databases — list / create (plan slots) / reset password (T5).
 */
declare(strict_types=1);
$ab_account_page = 'hosting-databases';
$ab_account_title = 'Databases';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Databases']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/databases.php';

$cid = (int) $customer['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
        header('Location: hosting-databases');
        exit;
    }
    $sid = (int) ($_POST['service_id'] ?? 0);
    if (isset($_POST['create_db'])) {
        $label = trim((string) ($_POST['label'] ?? ''));
        $result = ab_hosting_database_create($sid, $cid, $label);
        if (!empty($result['ok'])) {
            ab_flash('success', 'Database created: ' . ($result['database']['name'] ?? ''));
        } else {
            ab_flash('error', $result['error'] ?? 'Could not create database');
        }
    } elseif (isset($_POST['reset_db_pass'])) {
        $dbName = (string) ($_POST['db_name'] ?? '');
        $result = ab_hosting_database_reset_password($sid, $cid, $dbName);
        if (!empty($result['ok'])) {
            ab_flash('success', 'Password reset for ' . ($result['name'] ?? $dbName) . '. New password is shown below.');
        } else {
            ab_flash('error', $result['error'] ?? 'Password reset failed');
        }
    }
    header('Location: hosting-databases#svc-' . $sid);
    exit;
}

$services = ab_services_list($cid, 'hosting');
if ($services === []) {
    $all = ab_services_list($cid);
    $services = array_values(array_filter($all, static fn ($s) => in_array(($s['service_type'] ?? ''), ['hosting', 'vps'], true)));
}

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 max-w-3xl">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Data</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Databases</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        MySQL databases for your sites. Slots follow your plan. Host is usually <code class="font-mono text-neutral-600 dark:text-neutral-300">localhost</code> on the server.
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Order a plan to get database slots for your applications.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <div class="max-w-3xl space-y-4">
                    <?php foreach ($services as $svc):
                        $sid = (int) $svc['id'];
                        $info = ab_hosting_databases_info($sid, $cid);
                        if (empty($info['ok'])) {
                            continue;
                        }
                        $dbs = $info['databases'] ?? [];
                        $slots = (int) ($info['slots'] ?? 0);
                        $used = (int) ($info['used'] ?? 0);
                        $remaining = (int) ($info['remaining'] ?? 0);
                    ?>
                    <article id="svc-<?= $sid ?>" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 scroll-mt-24">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                            <div>
                                <h3 class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $info['label']) ?></h3>
                                <?php if (!empty($info['domain'])): ?>
                                <p class="text-[12px] font-mono text-neutral-500"><?= ab_h((string) $info['domain']) ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 dark:bg-dark text-neutral-600 dark:text-neutral-300">
                                <?= $used ?> / <?= $slots ?> slots
                            </span>
                        </div>

                        <?php if (empty($dbs)): ?>
                        <p class="text-sm text-neutral-500 mb-4">No databases yet on this service.</p>
                        <?php else: ?>
                        <div class="overflow-x-auto mb-4 border border-neutral-100 dark:border-dark-border rounded-[8px]">
                            <table class="w-full text-sm text-left min-w-[560px]">
                                <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border bg-neutral-50 dark:bg-dark">
                                    <tr>
                                        <th class="p-2.5">Label</th>
                                        <th class="p-2.5">Name</th>
                                        <th class="p-2.5">User</th>
                                        <th class="p-2.5">Password</th>
                                        <th class="p-2.5">Host</th>
                                        <th class="p-2.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dbs as $db): ?>
                                    <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0 align-top">
                                        <td class="p-2.5 text-neutral-900 dark:text-white font-semibold">
                                            <?= ab_h((string) $db['label']) ?>
                                            <?php if (!empty($db['primary'])): ?>
                                            <span class="block text-[10px] font-bold uppercase tracking-wider text-olive-600 dark:text-olive-400">Primary</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-700 dark:text-neutral-200 break-all"><?= ab_h((string) $db['name']) ?></td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-700 dark:text-neutral-200 break-all"><?= ab_h((string) $db['user']) ?></td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-700 dark:text-neutral-200 break-all"><?= ab_h((string) $db['password']) ?></td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-400">localhost</td>
                                        <td class="p-2.5 text-right">
                                            <form method="post" onsubmit="return confirm('Generate a new password for this database?');">
                                                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                                <input type="hidden" name="db_name" value="<?= ab_h((string) $db['name']) ?>">
                                                <button type="submit" name="reset_db_pass" value="1" class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300 hover:underline">Reset password</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <?php if ($remaining > 0): ?>
                        <form method="post" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-end border-t border-neutral-100 dark:border-dark-border pt-4">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="service_id" value="<?= $sid ?>">
                            <div class="flex-1">
                                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Label (optional)</label>
                                <input name="label" type="text" placeholder="e.g. WordPress, App API"
                                    class="mt-1 w-full rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            </div>
                            <button type="submit" name="create_db" value="1"
                                class="shrink-0 rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Create database
                            </button>
                        </form>
                        <p class="mt-2 text-[11px] text-neutral-400"><?= $remaining ?> slot<?= $remaining === 1 ? '' : 's' ?> remaining</p>
                        <?php elseif ($slots === 0): ?>
                        <p class="text-[12px] text-amber-700 dark:text-amber-300">This plan has no database slots.</p>
                        <?php else: ?>
                        <p class="text-[12px] text-neutral-400">All database slots are in use. Upgrade plan for more.</p>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
