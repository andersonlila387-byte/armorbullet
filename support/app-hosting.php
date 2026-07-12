<?php
/**
 * Support app — hosting tab: search + card list of hosting accounts, quick reprovision.
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/services.php';
ab_require_admin();
ab_require_permission('services.view');

$q = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reprovision'])) {
    ab_require_permission('services.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $cid = (int) ($_POST['customer_id'] ?? 0);
        $st = ab_db()->prepare("SELECT * FROM customer_services WHERE id = ? AND customer_id = ? AND service_type = 'hosting' LIMIT 1");
        $st->execute([$sid, $cid]);
        $svc = $st->fetch();
        if ($svc) {
            $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
            if (!is_array($meta)) { $meta = []; }
            $meta['domain'] = $svc['domain_name'] ?? ($meta['domain'] ?? '');
            $meta['label'] = $svc['label'] ?? '';
            $meta['slug'] = $svc['plan_slug'] ?? ($meta['slug'] ?? '');
            $prov = ab_provision_hosting_aapanel($sid, $cid, $meta);
            if (!empty($prov['ok'])) {
                ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")->execute([$sid]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'hosting_provision', 'service', $sid, 'Provisioned hosting account #' . $sid . ' (support app)');
                ab_flash('success', 'Provisioned.');
            } else {
                ab_flash('error', 'Provision failed: ' . ($prov['error'] ?? 'unknown'));
            }
        }
    }
    header('Location: app-hosting' . ($q !== '' ? '?q=' . rawurlencode($q) : ''));
    exit;
}

try {
    if ($q !== '') {
        $st = ab_db()->prepare(
            "SELECT s.*, c.email AS customer_email, c.name AS customer_name
             FROM customer_services s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.service_type = 'hosting' AND (s.domain_name LIKE ? OR s.label LIKE ? OR c.email LIKE ?)
             ORDER BY FIELD(s.status,'active','pending','suspended','expired','cancelled'), s.id DESC LIMIT 100"
        );
        $like = '%' . $q . '%';
        $st->execute([$like, $like, $like]);
        $rows = $st->fetchAll();
    } else {
        $rows = ab_db()->query(
            "SELECT s.*, c.email AS customer_email, c.name AS customer_name
             FROM customer_services s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.service_type = 'hosting'
             ORDER BY FIELD(s.status,'active','pending','suspended','expired','cancelled'), s.id DESC LIMIT 100"
        )->fetchAll();
    }
} catch (Throwable $e) {
    $rows = [];
}

$statusColor = [
    'active' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
    'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
    'suspended' => 'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300',
];

$ab_app_tab = 'hosting';
$ab_app_title = 'Hosting accounts';
require __DIR__ . '/_app_shell_start.php';
?>
<div class="p-4 space-y-3">
    <form method="get" class="relative">
        <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
        <input name="q" value="<?= ab_h($q) ?>" placeholder="Search domain, label, or customer" autocomplete="off"
            class="w-full rounded-full bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border pl-10 pr-4 py-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-olive-300 dark:focus:ring-olive-700">
    </form>

    <?php if ($rows === []): ?>
    <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">No hosting accounts found.</div>
    <?php else: foreach ($rows as $r):
        $meta = json_decode((string) ($r['meta_json'] ?? '{}'), true);
        $hasPanel = is_array($meta) && !empty($meta['aapanel']);
        $status = (string) ($r['status'] ?? '');
    ?>
    <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
        <div class="flex items-start justify-between gap-2 mb-1">
            <p class="font-mono text-sm font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) ($r['domain_name'] ?? $r['label'] ?? '#' . $r['id'])) ?></p>
            <span class="shrink-0 text-[9px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full <?= $statusColor[$status] ?? 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted' ?>"><?= ab_h($status) ?></span>
        </div>
        <p class="text-xs text-neutral-400 mb-2"><?= ab_h((string) ($r['customer_name'] ?? '')) ?> · <?= ab_h((string) ($r['customer_email'] ?? '')) ?></p>
        <div class="flex items-center gap-3">
            <span class="text-[11px] text-neutral-500 dark:text-dark-muted">Plan: <?= ab_h((string) ($r['plan_slug'] ?? '—')) ?></span>
            <span class="flex-1"></span>
            <?php if (ab_admin_can('services.manage')): ?>
            <form method="post" onsubmit="return confirm('Re-provision this hosting account?');">
                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                <input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>">
                <input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                <button type="submit" name="reprovision" value="1" class="text-[10px] font-bold uppercase tracking-wide text-olive-700 dark:text-olive-300">
                    <?= $hasPanel ? 'Re-provision' : 'Provision' ?>
                </button>
            </form>
            <?php endif; ?>
            <?php if (!empty($r['customer_email'])): ?>
            <a href="mailto:<?= ab_h((string) $r['customer_email']) ?>" class="text-[10px] font-bold uppercase tracking-wide text-neutral-400">Email customer →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>
<?php require __DIR__ . '/_app_shell_end.php'; ?>
