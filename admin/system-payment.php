<?php
/**
 * Admin — payment gateways. Enable/disable writes to payment_gateways.enabled
 * (the flag checkout already reads via ab_fetch_gateways()/ab_pay_get_gateway()).
 * API keys are secrets and stay in config/config.php — edited here via a safe
 * merge-write (blank fields are never overwritten, see includes/config_writer.php).
 */
declare(strict_types=1);
$ab_admin_page = 'system-payment';
$ab_admin_title = 'Payment gateways';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/config_writer.php';
ab_require_admin();
ab_require_permission('system.view');

/** code => list of [field key, label, type] for config/config.php['payments'][code] */
const AB_GATEWAY_FIELDS = [
    'nowpayments' => [['api_key', 'API key', 'secret'], ['ipn_secret', 'IPN secret', 'secret']],
    'paymento' => [['api_key', 'API key', 'secret'], ['secret_key', 'Secret key', 'secret']],
    'flowwithlit' => [['api_key', 'API key', 'secret'], ['webhook_secret', 'Webhook secret', 'secret'], ['base_url', 'Base URL', 'text']],
    'paystack' => [['public_key', 'Public key', 'text'], ['secret_key', 'Secret key', 'secret']],
    'flutterwave' => [['public_key', 'Public key', 'text'], ['secret_key', 'Secret key', 'secret']],
    'stripe' => [['public_key', 'Public key', 'text'], ['secret_key', 'Secret key', 'secret'], ['webhook_secret', 'Webhook secret', 'secret']],
    'manual' => [['instructions', 'Payment instructions', 'textarea']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('system.manage');
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'toggle') {
            $code = (string) ($_POST['code'] ?? '');
            try {
                ab_db()->prepare("UPDATE payment_gateways SET enabled = IF(enabled=1,0,1) WHERE code = ?")->execute([$code]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'gateway_toggle', 'payment_gateway', $code, 'Toggled gateway ' . $code);
                ab_flash('success', 'Gateway "' . $code . '" updated.');
            } catch (Throwable $e) {
                ab_flash('error', 'Could not update gateway.');
            }
        } elseif ($action === 'save_keys') {
            $code = (string) ($_POST['code'] ?? '');
            $fields = AB_GATEWAY_FIELDS[$code] ?? [];
            $patch = [];
            foreach ($fields as [$key, , ]) {
                $val = trim((string) ($_POST[$key] ?? ''));
                if ($val !== '') {
                    $patch[$key] = $val;
                }
            }
            if ($patch !== [] && ab_config_is_writable()) {
                ab_config_update(['payments' => [$code => $patch]]);
                ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'gateway_keys_update', 'payment_gateway', $code, 'Updated keys for ' . $code);
                ab_flash('success', 'Keys saved for "' . $code . '".');
            } elseif (!ab_config_is_writable()) {
                ab_flash('error', 'config/config.php is not writable by the web server.');
            } else {
                ab_flash('success', 'No changes (blank fields are left unchanged).');
            }
        }
        header('Location: system-payment');
        exit;
    }
}

$gateways = [];
try {
    $gateways = ab_db()->query('SELECT * FROM payment_gateways ORDER BY sort_order ASC, id ASC')->fetchAll();
} catch (Throwable $e) {
}
$configPayments = ab_config()['payments'] ?? [];
$writable = ab_config_is_writable();
require __DIR__ . '/_layout_start.php';
?>

<?php if (!$writable): ?>
<div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-[5px] p-4 mb-4 text-sm text-amber-800 dark:text-amber-300">
    <code>config/config.php</code> is not writable by the web server — key fields below are read-only. Enable/disable toggles still work (they use the database).
</div>
<?php endif; ?>

<div class="space-y-4">
    <?php foreach ($gateways as $g):
        $code = (string) $g['code'];
        $cfg = $configPayments[$code] ?? [];
        $fields = AB_GATEWAY_FIELDS[$code] ?? [];
        $enabled = (int) $g['enabled'] === 1;
    ?>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div>
                <p class="font-bold text-neutral-900 dark:text-white"><?= ab_h((string) $g['name']) ?></p>
                <p class="text-xs text-neutral-400 dark:text-dark-muted"><?= ab_h((string) ($g['description'] ?? '')) ?></p>
            </div>
            <?php if (ab_admin_can('system.manage')): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="code" value="<?= ab_h($code) ?>">
                <button type="submit" class="text-[10px] font-bold uppercase px-3 py-1.5 rounded-full <?= $enabled ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted' ?>">
                    <?= $enabled ? 'Enabled' : 'Disabled' ?>
                </button>
            </form>
            <?php else: ?>
            <span class="text-[10px] font-bold uppercase px-3 py-1.5 rounded-full <?= $enabled ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted' ?>"><?= $enabled ? 'Enabled' : 'Disabled' ?></span>
            <?php endif; ?>
        </div>

        <?php if ($fields): ?>
        <form method="post" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_keys">
            <input type="hidden" name="code" value="<?= ab_h($code) ?>">
            <?php foreach ($fields as [$key, $label, $type]):
                $current = (string) ($cfg[$key] ?? '');
                $masked = $type === 'secret' ? ab_config_masked($current) : $current;
            ?>
            <div class="<?= $type === 'textarea' ? 'sm:col-span-2' : '' ?>">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5"><?= ab_h($label) ?></label>
                <?php if ($type === 'textarea'): ?>
                <textarea name="<?= ab_h($key) ?>" rows="2" placeholder="<?= $masked !== '' ? ab_h($masked) : 'Not set' ?>" <?= $writable ? '' : 'disabled' ?>
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm focus:outline-none focus:border-olive-400"></textarea>
                <?php else: ?>
                <input name="<?= ab_h($key) ?>" placeholder="<?= $masked !== '' ? ab_h($masked) : 'Not set' ?>" <?= $writable ? '' : 'disabled' ?>
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-sm font-mono focus:outline-none focus:border-olive-400">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if ($writable && ab_admin_can('system.manage')): ?>
            <div class="sm:col-span-2">
                <button type="submit" class="bg-neutral-800 dark:bg-white text-white dark:text-neutral-900 font-bold text-xs uppercase px-4 py-2 rounded-[5px] hover:opacity-90">Save keys</button>
                <span class="text-[11px] text-neutral-400 dark:text-dark-muted ml-2">Leave blank to keep the current value</span>
            </div>
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
