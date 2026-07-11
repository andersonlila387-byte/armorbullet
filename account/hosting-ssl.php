<?php
/**
 * SSL certificates — DNS readiness + free Let's Encrypt request (T4).
 */
declare(strict_types=1);
$ab_account_page = 'hosting-ssl';
$ab_account_title = 'SSL certificates';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'SSL']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/dns_ssl.php';

$cid = (int) $customer['id'];
$serverIp = ab_aapanel_server_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
        header('Location: hosting-ssl');
        exit;
    }
    $sid = (int) ($_POST['service_id'] ?? 0);
    if (isset($_POST['check_dns'])) {
        $result = ab_hosting_dns_check($sid, $cid);
        if (!empty($result['ok']) && !empty($result['check'])) {
            $c = $result['check'];
            ab_flash(
                !empty($c['ready']) ? 'success' : 'info',
                (!empty($c['ready']) ? 'DNS ready. ' : 'DNS not ready. ') . ($c['message'] ?? '')
            );
        } else {
            ab_flash('error', $result['error'] ?? 'DNS check failed');
        }
    } elseif (isset($_POST['request_ssl'])) {
        set_time_limit(180);
        $force = !empty($_POST['force_ssl']);
        $result = ab_hosting_ssl_request($sid, $cid, $force);
        if (!empty($result['ok'])) {
            ab_flash('success', 'SSL certificate requested. Allow a minute for HTTPS to activate.');
        } else {
            ab_flash('error', $result['error'] ?? 'SSL request failed');
        }
    }
    header('Location: hosting-ssl#svc-' . $sid);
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
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Security</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">SSL certificates</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        Free Let’s Encrypt SSL after your domain’s A record points to
                        <code class="font-mono text-neutral-700 dark:text-neutral-200"><?= ab_h($serverIp) ?></code>.
                        Check DNS first, then request SSL — same flow as cPanel / Hostinger.
                    </p>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Order a plan, connect a domain, point DNS here, then request SSL.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <div class="max-w-3xl space-y-3">
                    <?php foreach ($services as $svc):
                        $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
                        if (!is_array($meta)) {
                            $meta = [];
                        }
                        $sid = (int) $svc['id'];
                        $domain = (string) ($svc['domain_name'] ?? $meta['domain'] ?? $meta['custom_domain'] ?? '');
                        $dnsCheck = is_array($meta['dns_check'] ?? null) ? $meta['dns_check'] : null;
                        $sslMeta = is_array($meta['ssl'] ?? null) ? $meta['ssl'] : null;
                        $rootSt = (string) ($dnsCheck['root']['status'] ?? '');
                        $wwwSt = (string) ($dnsCheck['www']['status'] ?? '');
                        $dnsReady = !empty($dnsCheck['ready']);
                        $sslOk = !empty($sslMeta['ok']);
                    ?>
                    <article id="svc-<?= $sid ?>" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 scroll-mt-24">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $svc['label']) ?></h3>
                                <?php if ($domain !== ''): ?>
                                <p class="text-[12px] font-mono text-neutral-500 mt-0.5"><?= ab_h($domain) ?></p>
                                <?php else: ?>
                                <p class="text-[12px] text-amber-700 dark:text-amber-300 mt-0.5">No domain connected</p>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <?php if ($sslOk): ?>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">SSL requested</span>
                                <?php else: ?>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 text-neutral-600 dark:bg-dark dark:text-neutral-400">No SSL yet</span>
                                <?php endif; ?>
                                <?php if ($rootSt !== ''): ?>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_dns_status_badge_class($rootSt)) ?>">@ <?= ab_h(ab_dns_status_label($rootSt)) ?></span>
                                <?php endif; ?>
                                <?php if ($wwwSt !== ''): ?>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_dns_status_badge_class($wwwSt)) ?>">www <?= ab_h(ab_dns_status_label($wwwSt)) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($dnsCheck['message'])): ?>
                        <p class="text-[13px] text-neutral-500 dark:text-neutral-400 mb-2 leading-relaxed"><?= ab_h((string) $dnsCheck['message']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($sslMeta['detail'])): ?>
                        <p class="text-[12px] text-neutral-400 mb-3">SSL: <?= ab_h((string) $sslMeta['detail']) ?></p>
                        <?php endif; ?>

                        <?php if ($domain === ''): ?>
                        <a href="hosting#svc-<?= $sid ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Connect a domain on Hosting →</a>
                        <?php else: ?>
                        <div class="flex flex-wrap gap-2">
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                <button type="submit" name="check_dns" value="1"
                                    class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2 text-[11px] font-bold uppercase tracking-wider hover:bg-neutral-50 dark:hover:bg-dark">
                                    Check DNS
                                </button>
                            </form>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                <button type="submit" name="request_ssl" value="1"
                                    class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                    <?= $sslOk ? 'Re-request SSL' : 'Get free SSL' ?>
                                </button>
                            </form>
                            <?php if ($domain !== ''): ?>
                            <a href="https://<?= ab_h($domain) ?>" target="_blank" rel="noopener"
                                class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200">
                                Open site ↗
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php if (!$dnsReady && $rootSt !== 'ok'): ?>
                        <p class="mt-3 text-[11px] text-neutral-400 leading-relaxed">
                            Point <strong class="text-neutral-600 dark:text-neutral-300">A @</strong> and
                            <strong class="text-neutral-600 dark:text-neutral-300">A www</strong> to
                            <code class="font-mono"><?= ab_h($serverIp) ?></code> at your registrar, wait a few minutes, then Check DNS again.
                        </p>
                        <?php elseif ($dnsReady && !$sslOk): ?>
                        <p class="mt-3 text-[11px] text-emerald-700 dark:text-emerald-400">DNS looks good — click Get free SSL.</p>
                        <?php endif; ?>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
