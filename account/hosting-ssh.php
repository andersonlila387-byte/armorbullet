<?php
/**
 * SSH access — plan-gated console + connection info (T11).
 */
declare(strict_types=1);
$ab_account_page = 'hosting-ssh';
$ab_account_title = 'SSH access';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'SSH']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/terminal.php';

$cid = (int) $customer['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['console_run'])) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $result = ab_console_run($sid, $cid, (string) ($_POST['command'] ?? ''));
        if (!empty($result['ok'])) {
            $_SESSION['ab_console_out_' . $sid] = (string) ($result['output'] ?? '');
            ab_flash('success', 'Command finished');
        } else {
            ab_flash('error', $result['error'] ?? 'Failed');
        }
        header('Location: hosting-ssh#svc-' . $sid);
        exit;
    }
    header('Location: hosting-ssh');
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
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">SSH &amp; console</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        Shell access is plan-gated. Business/Pro include SSH. Use SFTP for files or the jailed web console for one-off commands.
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty('No hosting yet', 'Order a plan that includes SSH to open shell access.', 'pricing', 'Browse plans');
                ?>
                <?php else: ?>
                <div class="max-w-3xl space-y-4">
                    <?php foreach ($services as $svc):
                        $sid = (int) $svc['id'];
                        $info = ab_ssh_info($sid, $cid);
                        $out = (string) ($_SESSION['ab_console_out_' . $sid] ?? '');
                        unset($_SESSION['ab_console_out_' . $sid]);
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
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">SSH on</span>
                            <?php else: ?>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 text-neutral-600 dark:bg-dark dark:text-neutral-400">SSH off</span>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($info['allowed'])): ?>
                        <p class="text-sm text-neutral-500 mb-2"><?= ab_h((string) ($info['hint'] ?? '')) ?></p>
                        <a href="pricing" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Upgrade plan →</a>
                        <?php else: ?>
                        <dl class="text-[13px] space-y-1 mb-4 font-mono">
                            <div class="flex gap-3"><dt class="text-neutral-400 font-sans w-20">Host</dt><dd><?= ab_h((string) ($info['server_ip'] ?? '')) ?></dd></div>
                            <div class="flex gap-3"><dt class="text-neutral-400 font-sans w-20">User</dt><dd><?= ab_h((string) ($info['user'] ?? '')) ?></dd></div>
                            <div class="flex gap-3"><dt class="text-neutral-400 font-sans w-20">Port</dt><dd><?= (int) ($info['port'] ?? 22) ?></dd></div>
                            <?php if (!empty($info['path'])): ?>
                            <div class="flex gap-3"><dt class="text-neutral-400 font-sans w-20">Path</dt><dd class="break-all"><?= ab_h((string) $info['path']) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <?php if (!empty($info['ftp_password'])): ?>
                        <p class="text-[12px] text-neutral-500 mb-3">SFTP password: <code class="break-all"><?= ab_h((string) $info['ftp_password']) ?></code></p>
                        <?php endif; ?>
                        <form method="post" class="space-y-2 border-t border-neutral-100 dark:border-dark-border pt-3">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="service_id" value="<?= $sid ?>">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Jailed command</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input name="command" type="text" required placeholder="pwd && ls" maxlength="500"
                                    class="flex-1 rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <button type="submit" name="console_run" value="1"
                                    class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                                    Run
                                </button>
                            </div>
                        </form>
                        <?php if ($out !== ''): ?>
                        <pre class="mt-3 font-mono text-[11px] p-3 bg-neutral-950 text-neutral-300 rounded-[5px] overflow-x-auto max-h-48 whitespace-pre-wrap"><?= ab_h($out) ?></pre>
                        <?php endif; ?>
                        <a href="project?id=<?= $sid ?>&amp;tab=terminal" class="inline-block mt-3 text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Open in project →</a>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
