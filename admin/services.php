<?php
/**
 * Admin — hosting services + re-provision (T12).
 */
declare(strict_types=1);
$ab_admin_page = 'services';
$ab_admin_title = 'Services';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
ab_require_admin();

$filterCustomer = (int) ($_GET['customer_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reprovision'])) {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid CSRF.');
    } else {
        $sid = (int) ($_POST['service_id'] ?? 0);
        $cid = (int) ($_POST['customer_id'] ?? 0);
        try {
            $st = ab_db()->prepare('SELECT * FROM customer_services WHERE id = ? AND customer_id = ? LIMIT 1');
            $st->execute([$sid, $cid]);
            $svc = $st->fetch();
        } catch (Throwable $e) {
            $svc = false;
        }
        if (!$svc) {
            ab_flash('error', 'Service not found');
        } else {
            $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
            if (!is_array($meta)) {
                $meta = [];
            }
            $meta['domain'] = $svc['domain_name'] ?? ($meta['domain'] ?? '');
            $meta['label'] = $svc['label'] ?? '';
            $meta['slug'] = $svc['plan_slug'] ?? ($meta['slug'] ?? '');
            $prov = ab_provision_hosting_aapanel($sid, $cid, $meta);
            if (!empty($prov['ok'])) {
                ab_db()->prepare("UPDATE customer_services SET status = 'active' WHERE id = ?")->execute([$sid]);
                ab_flash('success', 'Re-provisioned service #' . $sid);
            } else {
                ab_flash('error', 'Re-provision failed: ' . ($prov['error'] ?? 'unknown'));
            }
        }
    }
    $loc = 'services';
    if ($filterCustomer > 0) {
        $loc .= '?customer_id=' . $filterCustomer;
    }
    header('Location: ' . $loc);
    exit;
}

try {
    if ($filterCustomer > 0) {
        $st = ab_db()->prepare(
            "SELECT s.*, c.email AS customer_email, c.name AS customer_name
             FROM customer_services s
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.customer_id = ?
             ORDER BY s.id DESC LIMIT 200"
        );
        $st->execute([$filterCustomer]);
        $rows = $st->fetchAll();
    } else {
        $rows = ab_db()->query(
            "SELECT s.*, c.email AS customer_email, c.name AS customer_name
             FROM customer_services s
             LEFT JOIN customers c ON c.id = s.customer_id
             ORDER BY s.id DESC LIMIT 200"
        )->fetchAll();
    }
} catch (Throwable $e) {
    $rows = [];
}
require __DIR__ . '/_layout_start.php';
?>

<?php if ($filterCustomer > 0): ?>
<p class="text-sm text-neutral-500 dark:text-dark-muted mb-4">Filtered to customer #<?= $filterCustomer ?> · <a href="services" class="text-olive-700 dark:text-olive-300 hover:underline">Show all</a></p>
<?php endif; ?>

<div class="overflow-x-auto bg-white dark:bg-dark-card rounded-[5px] shadow-card">
    <table class="w-full text-sm text-left min-w-[720px]">
        <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Label</th>
                <th class="p-3">Domain</th>
                <th class="p-3">Status</th>
                <th class="p-3">Plan</th>
                <th class="p-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
            <tr><td colspan="7" class="p-6 text-neutral-400">No services.</td></tr>
            <?php else: foreach ($rows as $r):
                $meta = json_decode((string) ($r['meta_json'] ?? '{}'), true);
                $hasPanel = is_array($meta) && !empty($meta['aapanel']);
            ?>
            <tr class="border-b border-neutral-100 dark:border-dark-border/60 align-top">
                <td class="p-3 font-mono text-xs text-neutral-500 dark:text-dark-muted"><?= (int) $r['id'] ?></td>
                <td class="p-3 text-xs text-neutral-900 dark:text-white">
                    #<?= (int) $r['customer_id'] ?><br>
                    <span class="text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($r['customer_email'] ?? '')) ?></span>
                </td>
                <td class="p-3 text-neutral-900 dark:text-white"><?= ab_h((string) ($r['label'] ?? '')) ?></td>
                <td class="p-3 font-mono text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['domain_name'] ?? '')) ?></td>
                <td class="p-3 text-xs uppercase font-bold <?= ($r['status'] ?? '') === 'active' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' ?>"><?= ab_h((string) ($r['status'] ?? '')) ?></td>
                <td class="p-3 text-xs text-neutral-700 dark:text-neutral-200"><?= ab_h((string) ($r['plan_slug'] ?? '')) ?></td>
                <td class="p-3">
                    <?php if (in_array(($r['service_type'] ?? ''), ['hosting', 'vps'], true)): ?>
                    <form method="post" onsubmit="return confirm('Re-provision this site on aaPanel?');">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <input type="hidden" name="service_id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="customer_id" value="<?= (int) $r['customer_id'] ?>">
                        <button type="submit" name="reprovision" value="1" class="text-[10px] font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 hover:underline">
                            <?= $hasPanel ? 'Re-provision' : 'Provision' ?>
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
