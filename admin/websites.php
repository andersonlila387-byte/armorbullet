<?php
/**
 * Admin — all hosted websites grouped by stack (PHP / WordPress / Node / Python / Go).
 * Lets admin see everything provisioned on aaPanel and manage it directly
 * (start/stop/restart for app stacks; re-provision for PHP/WordPress).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/projects.php';

$stack = strtolower((string) ($_GET['stack'] ?? 'php'));
if (!in_array($stack, ab_project_stacks(), true)) {
    $stack = 'php';
}
$ab_admin_page = 'website-' . $stack;
$ab_admin_title = 'Websites — ' . ab_project_stack_label($stack);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/nodejs.php';
require_once dirname(__DIR__) . '/includes/python.php';
require_once dirname(__DIR__) . '/includes/golang.php';
ab_require_admin();
ab_require_permission('services.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('services.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $action = (string) ($_POST['action'] ?? '');
        $sid = (int) ($_POST['service_id'] ?? 0);
        $cid = (int) ($_POST['customer_id'] ?? 0);

        if (in_array($action, ['start', 'stop', 'restart'], true) && $sid > 0 && $cid > 0) {
            $result = match ($stack) {
                'nodejs' => match ($action) {
                    'start' => ab_node_start($sid, $cid),
                    'stop' => ab_node_stop($sid, $cid),
                    default => ab_node_restart($sid, $cid),
                },
                'python' => match ($action) {
                    'start' => ab_python_start($sid, $cid),
                    'stop' => ab_python_stop($sid, $cid),
                    default => ab_python_restart($sid, $cid),
                },
                'golang' => match ($action) {
                    'start' => ab_go_start($sid, $cid),
                    'stop' => ab_go_stop($sid, $cid),
                    default => ab_go_restart($sid, $cid),
                },
                default => ['ok' => false, 'error' => 'Not an app stack'],
            };
            if (!empty($result['ok'])) {
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'website_' . $action, 'service', $sid, ucfirst($action) . 'ed website #' . $sid);
                ab_flash('success', 'Service #' . $sid . ' ' . $action . 'ed.');
            } else {
                ab_flash('error', ucfirst($action) . ' failed: ' . ($result['error'] ?? 'unknown'));
            }
        } elseif ($action === 'reprovision' && $sid > 0 && $cid > 0) {
            try {
                $st = ab_db()->prepare('SELECT * FROM customer_services WHERE id = ? AND customer_id = ? LIMIT 1');
                $st->execute([$sid, $cid]);
                $svc = $st->fetch();
            } catch (Throwable $e) {
                $svc = false;
            }
            if ($svc) {
                $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true) ?: [];
                $meta['domain'] = $svc['domain_name'] ?? ($meta['domain'] ?? '');
                $meta['label'] = $svc['label'] ?? '';
                $meta['slug'] = $svc['plan_slug'] ?? ($meta['slug'] ?? '');
                $prov = ab_provision_hosting_aapanel($sid, $cid, $meta);
                if (!empty($prov['ok'])) {
                    ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")->execute([$sid]);
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'website_reprovision', 'service', $sid, 'Re-provisioned website #' . $sid);
                    ab_flash('success', 'Re-provisioned #' . $sid);
                } else {
                    ab_flash('error', 'Re-provision failed: ' . ($prov['error'] ?? 'unknown'));
                }
            }
        } elseif ($action === 'assign') {
            $domain = trim((string) ($_POST['site_domain'] ?? ''));
            $path = trim((string) ($_POST['site_path'] ?? ''));
            $assignCustomerId = (int) ($_POST['assign_customer_id'] ?? 0);
            $planSlug = trim((string) ($_POST['plan_slug'] ?? ''));
            if ($domain === '' || $assignCustomerId <= 0) {
                ab_flash('error', 'Pick a customer to assign this site to.');
            } else {
                try {
                    $planId = null;
                    if ($planSlug !== '') {
                        $ps = ab_db()->prepare('SELECT id FROM plans WHERE slug = ? LIMIT 1');
                        $ps->execute([$planSlug]);
                        $planId = (int) ($ps->fetchColumn() ?: 0) ?: null;
                    }
                    $newId = ab_service_insert([
                        'customer_id' => $assignCustomerId,
                        'service_type' => 'hosting',
                        'status' => 'active',
                        'label' => $domain,
                        'plan_id' => $planId,
                        'plan_slug' => $planSlug !== '' ? $planSlug : null,
                        'domain_name' => $domain,
                        'billing_cycle' => 'onetime',
                        'amount' => 0,
                        'currency' => 'USD',
                        'meta_json' => json_encode([
                            'domain' => $domain,
                            'path' => $path,
                            'stack' => 'php',
                            'aapanel' => true,
                            'assigned_from_aapanel' => true,
                            'assigned_at' => date('c'),
                        ]),
                        'starts_at' => date('Y-m-d H:i:s'),
                    ]);
                    ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'website_assign', 'service', $newId, 'Assigned aaPanel site ' . $domain . ' to customer #' . $assignCustomerId);
                    ab_flash('success', 'Assigned ' . $domain . ' to customer #' . $assignCustomerId . '.');
                } catch (Throwable $e) {
                    ab_flash('error', 'Could not assign site: ' . $e->getMessage());
                }
            }
        }
    }
    header('Location: websites?stack=' . $stack);
    exit;
}

try {
    $all = ab_db()->query(
        "SELECT s.*, c.name AS customer_name, c.email AS customer_email
         FROM customer_services s LEFT JOIN customers c ON c.id = s.customer_id
         WHERE s.service_type IN ('hosting','vps')
         ORDER BY s.id DESC LIMIT 500"
    )->fetchAll();
} catch (Throwable $e) {
    $all = [];
}

$rows = [];
foreach ($all as $r) {
    $meta = json_decode((string) ($r['meta_json'] ?? '{}'), true);
    if (!is_array($meta)) {
        $meta = [];
    }
    $rowStack = strtolower((string) ($meta['stack'] ?? 'php'));
    if (!in_array($rowStack, ab_project_stacks(), true)) {
        $rowStack = 'php';
    }
    if ($rowStack === $stack) {
        $r['meta'] = $meta;
        $rows[] = $r;
    }
}

$isAppStack = ab_project_is_app_stack($stack);

// Sites that exist on aaPanel but have no matching customer_services row —
// created directly in aaPanel (outside our provisioning flow). PHP tab only,
// since raw aaPanel sites have no stack of their own until assigned.
$orphanSites = [];
$orphanError = '';
if ($stack === 'php') {
    $knownDomains = [];
    foreach ($all as $r) {
        $d = strtolower(trim((string) ($r['domain_name'] ?? '')));
        if ($d !== '') {
            $knownDomains[$d] = true;
        }
    }
    $siteResp = ab_aapanel_get_sites(200);
    if (empty($siteResp['ok'])) {
        $orphanError = (string) ($siteResp['error'] ?? 'Could not reach aaPanel.');
    } else {
        $raw = $siteResp['data']['data'] ?? $siteResp['data'] ?? [];
        if (is_array($raw)) {
            foreach ($raw as $site) {
                if (!is_array($site)) {
                    continue;
                }
                $name = strtolower(trim((string) ($site['name'] ?? '')));
                if ($name === '' || isset($knownDomains[$name])) {
                    continue;
                }
                $orphanSites[] = [
                    'name' => (string) ($site['name'] ?? ''),
                    'path' => (string) ($site['path'] ?? ''),
                    'ps' => (string) ($site['ps'] ?? ''),
                    'php_version' => (string) ($site['php_version'] ?? $site['version'] ?? ''),
                ];
            }
        }
    }
    try {
        $customersForAssign = ab_db()->query('SELECT id, name, email FROM customers ORDER BY name ASC LIMIT 500')->fetchAll();
    } catch (Throwable $e) {
        $customersForAssign = [];
    }
    try {
        $plansForAssign = ab_db()->query('SELECT slug, name FROM plans WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
    } catch (Throwable $e) {
        $plansForAssign = [];
    }
}

require __DIR__ . '/_layout_start.php';
?>

<div class="flex flex-wrap gap-2 mb-4">
    <?php foreach (ab_project_stacks() as $s): ?>
    <a href="websites?stack=<?= ab_h($s) ?>"
        class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider <?= $s === $stack ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950' : 'border border-neutral-200 dark:border-dark-border text-neutral-500 dark:text-dark-muted hover:border-olive-400' ?>">
        <?= ab_h(ab_project_stack_label($s)) ?>
    </a>
    <?php endforeach; ?>
</div>

<?php if ($stack === 'php'): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-1">Unassigned aaPanel sites</p>
    <p class="text-xs text-neutral-400 mb-3">Sites that exist directly on the server but aren't linked to a customer account yet — created outside checkout (e.g. manually in aaPanel).</p>
    <?php if ($orphanError !== ''): ?>
    <p class="text-xs text-amber-700 dark:text-amber-300">Could not reach aaPanel: <?= ab_h($orphanError) ?>. Check the API key's IP whitelist covers this app server.</p>
    <?php elseif ($orphanSites === []): ?>
    <p class="text-xs text-neutral-400">Every aaPanel site is already assigned to a customer.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[640px]">
            <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
                <tr><th class="p-2">Domain</th><th class="p-2">Path</th><th class="p-2">Note</th><th class="p-2 text-right">Assign to customer</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orphanSites as $site): ?>
                <tr class="border-b border-neutral-100 dark:border-dark-border/60">
                    <td class="p-2 font-mono text-xs text-neutral-900 dark:text-white"><?= ab_h($site['name']) ?></td>
                    <td class="p-2 font-mono text-[11px] text-neutral-500 dark:text-dark-muted break-all"><?= ab_h($site['path']) ?></td>
                    <td class="p-2 text-[11px] text-neutral-400"><?= ab_h($site['ps']) ?></td>
                    <td class="p-2">
                        <?php if (ab_admin_can('services.manage') && $customersForAssign): ?>
                        <form method="post" class="flex flex-wrap justify-end gap-1.5">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="action" value="assign">
                            <input type="hidden" name="site_domain" value="<?= ab_h($site['name']) ?>">
                            <input type="hidden" name="site_path" value="<?= ab_h($site['path']) ?>">
                            <select name="assign_customer_id" required class="bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[4px] px-2 py-1.5 text-xs">
                                <option value="">Customer…</option>
                                <?php foreach ($customersForAssign as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= ab_h((string) $c['name']) ?> (<?= ab_h((string) $c['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <select name="plan_slug" class="bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[4px] px-2 py-1.5 text-xs">
                                <option value="">No plan</option>
                                <?php foreach ($plansForAssign as $p): ?>
                                <option value="<?= ab_h((string) $p['slug']) ?>"><?= ab_h((string) $p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-[10px] uppercase px-2.5 py-1.5 rounded-[4px]">Assign</button>
                        </form>
                        <?php elseif (!$customersForAssign): ?>
                        <span class="text-[11px] text-neutral-400">No customers yet</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[820px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Domain</th>
                <th class="p-3">Status</th>
                <th class="p-3">Created</th>
                <th class="p-3 text-right">Manage</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="6" class="p-6 text-neutral-400">No <?= ab_h(ab_project_stack_label($stack)) ?> websites yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60 align-top">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white">
                    <?= ab_h((string) ($r['customer_name'] ?? '')) ?>
                    <p class="text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['customer_email'] ?? '')) ?></p>
                </td>
                <td class="p-3 font-mono text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['domain_name'] ?? $r['label'] ?? '—')) ?></td>
                <td class="p-3 text-xs uppercase font-bold <?= ($r['status'] ?? '') === 'active' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' ?>"><?= ab_h((string) ($r['status'] ?? '')) ?></td>
                <td class="p-3 text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['created_at'] ?? '')) ?></td>
                <td class="p-3">
                    <?php if (ab_admin_can('services.manage')): ?>
                    <div class="flex flex-wrap justify-end gap-2">
                        <?php if ($isAppStack): ?>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="start"><input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400 hover:underline">Start</button></form>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="stop"><input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Stop</button></form>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="restart"><input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Restart</button></form>
                        <?php else: ?>
                        <form method="post" onsubmit="return confirm('Re-provision this site on aaPanel?');"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>"><input type="hidden" name="action" value="reprovision"><input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                            <button class="text-[10px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">Re-provision</button></form>
                        <?php endif; ?>
                        <button type="button" data-traffic-open data-service-id="<?= (int) $r['id'] ?>" data-customer-id="<?= (int) $r['customer_id'] ?>"
                            class="text-[10px] font-bold uppercase text-neutral-500 dark:text-dark-muted hover:underline">Traffic</button>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Traffic drawer: recent access-log hits (honest signal — not a full analytics service) -->
<div id="traffic-drawer-backdrop" class="fixed inset-0 bg-black/40 z-40 opacity-0 pointer-events-none transition-opacity duration-200"></div>
<aside id="traffic-drawer" class="fixed top-0 right-0 h-full w-full max-w-md bg-white dark:bg-dark-card shadow-2xl z-50 translate-x-full transition-transform duration-250 ease-out flex flex-col">
    <div class="h-14 px-4 flex items-center justify-between border-b border-neutral-100 dark:border-dark-border shrink-0">
        <p class="text-sm font-bold text-neutral-900 dark:text-white">Recent traffic (access log)</p>
        <button type="button" class="js-traffic-close w-8 h-8 flex items-center justify-center rounded-[5px] text-neutral-400 hover:bg-neutral-100 dark:hover:bg-white/5">✕</button>
    </div>
    <div id="traffic-body" class="flex-1 overflow-y-auto panel-scroll p-4 text-xs font-mono whitespace-pre-wrap text-neutral-600 dark:text-neutral-300">Loading…</div>
</aside>

<script>
    (function () {
        var backdrop = document.getElementById('traffic-drawer-backdrop');
        var drawer = document.getElementById('traffic-drawer');
        var body = document.getElementById('traffic-body');
        function open() { backdrop.classList.remove('opacity-0', 'pointer-events-none'); drawer.classList.remove('translate-x-full'); }
        function close() { backdrop.classList.add('opacity-0', 'pointer-events-none'); drawer.classList.add('translate-x-full'); }
        backdrop.addEventListener('click', close);
        document.addEventListener('click', function (e) { if (e.target.closest('.js-traffic-close')) close(); });
        document.querySelectorAll('[data-traffic-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                body.textContent = 'Loading…';
                open();
                fetch('website-traffic?service_id=' + btn.dataset.serviceId + '&customer_id=' + btn.dataset.customerId, { credentials: 'same-origin' })
                    .then(function (r) { return r.text(); })
                    .then(function (t) { body.textContent = t; })
                    .catch(function () { body.textContent = 'Could not load traffic.'; });
            });
        });
    })();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
