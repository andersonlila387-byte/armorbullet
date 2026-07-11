<?php
/**
 * Cron jobs — plan-gated (same tier as SSH), thin layer over aaPanel's own crontab.
 */
declare(strict_types=1);
$ab_account_page = 'hosting-cron';
$ab_account_title = 'Cron jobs';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Cron jobs']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/cron.php';

$cid = (int) $customer['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        if (isset($_POST['create_cron'])) {
            $result = ab_cron_create(
                $sid,
                $cid,
                (string) ($_POST['label'] ?? ''),
                (string) ($_POST['schedule'] ?? ''),
                (string) ($_POST['command'] ?? '')
            );
            if (!empty($result['ok'])) {
                ab_flash('success', 'Cron job created.');
            } else {
                ab_flash('error', $result['error'] ?? 'Could not create cron job.');
            }
        } elseif (isset($_POST['delete_cron'])) {
            $result = ab_cron_delete($sid, $cid, (int) ($_POST['job_id'] ?? 0));
            if (!empty($result['ok'])) {
                ab_flash('success', 'Cron job removed.');
            } else {
                ab_flash('error', $result['error'] ?? 'Could not remove cron job.');
            }
        }
        header('Location: hosting-cron#svc-' . $sid);
        exit;
    }
    header('Location: hosting-cron');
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
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Access</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Cron jobs</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        Schedule a command to run automatically, jailed to your site's folder. Plan-gated the same as SSH (Business/Pro).
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php ab_account_empty('No hosting yet', 'Order a plan that includes SSH to schedule cron jobs.', 'pricing', 'Browse plans'); ?>
                <?php else: ?>
                <div class="max-w-3xl space-y-4">
                    <?php foreach ($services as $svc):
                        $sid = (int) $svc['id'];
                        $info = ab_cron_info($sid, $cid);
                        $jobs = [];
                        $listError = '';
                        if (!empty($info['allowed'])) {
                            $list = ab_cron_list($sid, $cid);
                            if (!empty($list['ok'])) {
                                $jobs = $list['jobs'];
                            } else {
                                $listError = (string) ($list['error'] ?? 'Could not load cron jobs.');
                            }
                        }
                    ?>
                    <article id="svc-<?= $sid ?>" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 scroll-mt-24">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                            <div>
                                <h3 class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $svc['label']) ?></h3>
                                <?php if (!empty($svc['domain_name'])): ?>
                                <p class="text-[12px] font-mono text-neutral-500"><?= ab_h((string) $svc['domain_name']) ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($info['allowed'])): ?>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">Available</span>
                            <?php else: ?>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 text-neutral-600 dark:bg-dark dark:text-neutral-400">Not on this plan</span>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($info['allowed'])): ?>
                        <p class="text-sm text-neutral-500 mb-2">Cron jobs need a plan with SSH access.</p>
                        <a href="pricing" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Upgrade plan →</a>
                        <?php else: ?>

                        <?php if ($listError !== ''): ?>
                        <p class="text-[12px] text-amber-700 dark:text-amber-300 mb-3"><?= ab_h($listError) ?></p>
                        <?php endif; ?>

                        <?php if ($jobs): ?>
                        <div class="overflow-x-auto mb-4 border border-neutral-100 dark:border-dark-border rounded-[8px]">
                            <table class="w-full text-sm text-left min-w-[520px]">
                                <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border bg-neutral-50 dark:bg-dark">
                                    <tr>
                                        <th class="p-2.5">Label</th>
                                        <th class="p-2.5">Schedule</th>
                                        <th class="p-2.5">Command</th>
                                        <th class="p-2.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jobs as $job): ?>
                                    <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0 align-top">
                                        <td class="p-2.5 text-neutral-900 dark:text-white font-semibold"><?= ab_h((string) $job['label']) ?></td>
                                        <td class="p-2.5 text-neutral-600 dark:text-neutral-300"><?= ab_h((string) $job['schedule_label']) ?></td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-500 dark:text-dark-muted break-all max-w-[220px]"><?= ab_h((string) $job['command']) ?></td>
                                        <td class="p-2.5 text-right">
                                            <form method="post" onsubmit="return confirm('Remove this cron job?');">
                                                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                                <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                                <button type="submit" name="delete_cron" value="1" class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-sm text-neutral-500 mb-4">No cron jobs yet.</p>
                        <?php endif; ?>

                        <form method="post" class="space-y-3 border-t border-neutral-100 dark:border-dark-border pt-4">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="service_id" value="<?= $sid ?>">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Label</label>
                                    <input name="label" type="text" required maxlength="60" placeholder="Clear cache"
                                        class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Schedule</label>
                                    <select name="schedule" class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                        <?php foreach (AB_CRON_SCHEDULES as $val => $labelText): ?>
                                        <option value="<?= ab_h($val) ?>"><?= ab_h($labelText) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Command</label>
                                <input name="command" type="text" required maxlength="500" placeholder="php artisan schedule:run"
                                    class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <p class="mt-1 text-[10px] text-neutral-400">Runs jailed to your site folder, 120s timeout.</p>
                            </div>
                            <button type="submit" name="create_cron" value="1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Add cron job
                            </button>
                        </form>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
