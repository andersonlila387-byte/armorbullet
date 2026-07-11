<?php
declare(strict_types=1);
$ab_account_page = 'hosting';
$ab_account_title = 'Hosting';
$ab_account_crumb = [['label' => 'Hosting']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/projects.php';
require_once dirname(__DIR__) . '/includes/dns_ssl.php';

$cid = (int) $customer['id'];
$serverIp = ab_aapanel_server_ip();

// Check DNS (A → server IP)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_dns'])) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $result = ab_hosting_dns_check($sid, $cid);
        if (!empty($result['ok']) && !empty($result['check'])) {
            $c = $result['check'];
            if (!empty($c['ready'])) {
                ab_flash('success', 'DNS ready for ' . ($c['domain'] ?? '') . '. ' . ($c['message'] ?? ''));
            } else {
                ab_flash('info', 'DNS not ready yet. ' . ($c['message'] ?? ''));
            }
        } else {
            ab_flash('error', $result['error'] ?? 'DNS check failed');
        }
        header('Location: hosting#svc-' . $sid);
        exit;
    }
    header('Location: hosting');
    exit;
}

// Request free SSL when DNS ready
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_ssl'])) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $force = !empty($_POST['force_ssl']);
        set_time_limit(180);
        $result = ab_hosting_ssl_request($sid, $cid, $force);
        if (!empty($result['ok'])) {
            ab_flash('success', 'SSL requested. HTTPS should activate shortly if HTTP validation succeeds.');
        } else {
            ab_flash('error', $result['error'] ?? 'SSL request failed');
        }
        header('Location: hosting#svc-' . $sid);
        exit;
    }
    header('Location: hosting');
    exit;
}

// Manual re-provision on aaPanel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reprovision'])) {
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $list = ab_services_list($cid, 'hosting');
        $target = null;
        foreach ($list as $s) {
            if ((int) $s['id'] === $sid) {
                $target = $s;
                break;
            }
        }
        if ($target) {
            $meta = json_decode((string) ($target['meta_json'] ?? '{}'), true);
            if (!is_array($meta)) {
                $meta = [];
            }
            $meta['domain'] = $target['domain_name'] ?? ($meta['domain'] ?? '');
            $meta['label'] = $target['label'] ?? '';
            $meta['slug'] = $target['plan_slug'] ?? ($meta['slug'] ?? '');
            $prov = ab_provision_hosting_aapanel($sid, $cid, $meta);
            if (!empty($prov['ok'])) {
                ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")
                    ->execute([$sid]);
                ab_flash('success', 'Server setup completed for ' . ($prov['domain'] ?? 'service') . '.');
            } else {
                ab_flash('error', 'aaPanel setup failed: ' . ($prov['error'] ?? 'unknown'));
            }
        } else {
            ab_flash('error', 'Service not found.');
        }
    }
    header('Location: hosting');
    exit;
}

// Change / connect external domain
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_domain'])) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $newDomain = trim((string) ($_POST['new_domain'] ?? ''));
        $result = ab_hosting_change_domain($sid, $cid, $newDomain);
        if (!empty($result['ok'])) {
            ab_flash(
                'success',
                'Domain set to ' . ($result['domain'] ?? $newDomain) . '. Add the DNS A records below at your domain provider (Namecheap, Cloudflare, GoDaddy, etc.).'
            );
        } elseif (!empty($result['partial']) || !empty($result['domain'])) {
            ab_flash(
                'info',
                'Domain saved as ' . ($result['domain'] ?? $newDomain) . '. ' . ($result['error'] ?? 'Finish DNS at your registrar.')
            );
        } else {
            ab_flash('error', $result['error'] ?? 'Could not change domain.');
        }
        header('Location: hosting#svc-' . $sid);
        exit;
    }
    header('Location: hosting');
    exit;
}

$services = ab_services_list($cid, 'hosting');
if ($services === []) {
    $all = ab_services_list($cid);
    $services = array_values(array_filter($all, static fn ($s) => in_array(($s['service_type'] ?? ''), ['hosting', 'vps'], true)));
}
$ownedDomains = ab_domains_list($cid);
$activeServicesCount = count(array_filter($services, static fn ($s) => ($s['status'] ?? '') === 'active'));
$domainsCount = count($ownedDomains);

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Hosting</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Your hosting</h2>
                        <p class="mt-2 text-sm text-neutral-400 max-w-xl">
                            Manage every site from one place. Connect any domain from Namecheap, Cloudflare, GoDaddy, etc.
                        </p>
                    </div>
                    <a href="pricing" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Order plan</a>
                </div>

                <?php if (empty($services)): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Add a plan to your cart, check out, and pay. Then connect your domain with the DNS records above.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Active Hosting</p>
                        <p class="font-fancy font-extrabold text-3xl text-neutral-900 dark:text-white"><?= (int) $activeServicesCount ?></p>
                    </div>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Domains Connected</p>
                        <p class="font-fancy font-extrabold text-3xl text-neutral-900 dark:text-white"><?= (int) $domainsCount ?></p>
                    </div>
                    <a href="hosting-databases" class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Databases</p>
                        <p class="font-fancy font-extrabold text-3xl text-neutral-900 dark:text-white">Manage</p>
                    </a>
                    <a href="hosting-subdomains" class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Subdomains</p>
                        <p class="font-fancy font-extrabold text-3xl text-neutral-900 dark:text-white">Manage</p>
                    </a>
                </div>

                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm min-w-[640px]">
                            <thead>
                                <tr class="border-b border-neutral-100 dark:border-dark-border text-[10px] uppercase tracking-wider text-neutral-400">
                                    <th class="px-4 py-3 font-bold">Service</th>
                                    <th class="px-4 py-3 font-bold">Plan</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Renews</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-dark-border">
                                <?php foreach ($services as $svc):
                                    $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
                                    if (!is_array($meta)) $meta = [];
                                    $domain = (string) ($svc['domain_name'] ?? $meta['domain'] ?? '');
                                    $planName = (string) ($meta['plan_name'] ?? $svc['plan_slug'] ?? 'Hosting');
                                    $isApp = ab_project_is_app_stack(strtolower((string) ($meta['stack'] ?? 'php')));
                                ?>
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $svc['label']) ?></p>
                                        <?php if ($domain): ?>
                                        <p class="text-[11px] text-neutral-400 font-mono"><?= ab_h($domain) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-500"><?= ab_h($planName) ?></td>
                                    <td class="px-4 py-3">
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= ab_h(ab_service_status_badge((string) $svc['status'])) ?>"><?= ab_h((string) $svc['status']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-500">
                                        <?= !empty($svc['renews_at']) ? ab_h(date('M j, Y', strtotime((string) $svc['renews_at']))) : '—' ?>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <?php if ($isApp): ?>
                                        <a href="project?id=<?= (int) $svc['id'] ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Open Project →</a>
                                        <?php else: ?>
                                        <a href="project?id=<?= (int) $svc['id'] ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Manage →</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Connect / change domain -->
                <div class="max-w-2xl bg-white dark:bg-dark-card rounded-[10px] shadow-card p-5 sm:p-6 mt-6">
                    <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white mb-1">Connect a domain</h3>
                    <p class="text-xs text-neutral-400 mb-4">
                        Pick a domain you've bought or transferred to us, or just type any domain you own elsewhere (a "custom domain") — both work.
                    </p>
                    <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <?php if (count($services) > 1): ?>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Hosting service</label>
                            <select name="service_id" class="w-full bg-[#F4F5F7] dark:bg-dark border-0 rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <?php foreach ($services as $svc): ?>
                                <option value="<?= (int) $svc['id'] ?>"><?= ab_h((string) $svc['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php elseif (count($services) === 1): ?>
                        <input type="hidden" name="service_id" value="<?= (int) $services[0]['id'] ?>">
                        <?php endif; ?>
                        <div class="<?= count($services) > 1 ? 'sm:col-span-1' : 'sm:col-span-2' ?>">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1.5">Domain</label>
                            <input name="new_domain" type="text" required list="owned-domains-list" placeholder="example.com"
                                class="w-full bg-[#F4F5F7] dark:bg-dark border-0 rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                autocomplete="off" spellcheck="false">
                            <?php if ($ownedDomains): ?>
                            <datalist id="owned-domains-list">
                                <?php foreach ($ownedDomains as $d): ?>
                                <option value="<?= ab_h((string) $d['domain_name']) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                            <p class="mt-1 text-[10px] text-neutral-400">Click the field to pick a domain you already own with us, or type any other domain.</p>
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="change_domain" value="1"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                            Connect domain
                        </button>
                    </form>
                </div>

                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
