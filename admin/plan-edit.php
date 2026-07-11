<?php
declare(strict_types=1);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;
$ab_admin_page = 'plans';
$ab_admin_title = $isEdit ? 'Edit plan' : 'New plan';
require __DIR__ . '/_bootstrap.php';
ab_require_admin();

$plan = null;
$errors = [];

if ($id > 0) {
    $stmt = ab_db()->prepare('SELECT * FROM plans WHERE id = ?');
    $stmt->execute([$id]);
    $plan = $stmt->fetch();
    if (!$plan) {
        ab_flash('error', 'Plan not found.');
        header('Location: plans');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '') {
            $slug = ab_slugify($name);
        } else {
            $slug = ab_slugify($slug);
        }
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'USD')));
        if (strlen($currency) !== 3) {
            $currency = 'USD';
        }
        $priceMonthly = (float) ($_POST['price_monthly'] ?? 0);
        $priceYearly = (float) ($_POST['price_yearly'] ?? 0);
        $diskGb = max(0, (int) ($_POST['disk_gb'] ?? 0));
        $bandwidthTb = max(0, (float) ($_POST['bandwidth_tb'] ?? 0));
        $websites = max(0, (int) ($_POST['websites'] ?? 0));
        $emails = max(0, (int) ($_POST['email_accounts'] ?? 0));
        $dbs = max(0, (int) ($_POST['db_slots'] ?? 0));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Features: one per line
        $featuresRaw = (string) ($_POST['features'] ?? '');
        $lines = preg_split('/\r\n|\r|\n/', $featuresRaw) ?: [];
        $features = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $features[] = $line;
            }
        }
        $featuresJson = json_encode(array_values($features), JSON_UNESCAPED_UNICODE);

        if ($name === '') {
            $errors[] = 'Name is required.';
        }
        if ($slug === '') {
            $errors[] = 'Slug is required.';
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    $sql = 'UPDATE plans SET slug=?, name=?, tagline=?, price_monthly=?, price_yearly=?, currency=?,
                            disk_gb=?, bandwidth_tb=?, websites=?, email_accounts=?, db_slots=?,
                            features_json=?, is_featured=?, is_active=?, sort_order=?
                            WHERE id=?';
                    ab_db()->prepare($sql)->execute([
                        $slug, $name, $tagline, $priceMonthly, $priceYearly, $currency,
                        $diskGb, $bandwidthTb, $websites, $emails, $dbs,
                        $featuresJson, $isFeatured, $isActive, $sortOrder, $id,
                    ]);
                    ab_flash('success', 'Plan updated. Homepage pricing reflects this now.');
                } else {
                    $sql = 'INSERT INTO plans (slug, name, tagline, price_monthly, price_yearly, currency,
                            disk_gb, bandwidth_tb, websites, email_accounts, db_slots,
                            features_json, is_featured, is_active, sort_order)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    ab_db()->prepare($sql)->execute([
                        $slug, $name, $tagline, $priceMonthly, $priceYearly, $currency,
                        $diskGb, $bandwidthTb, $websites, $emails, $dbs,
                        $featuresJson, $isFeatured, $isActive, $sortOrder,
                    ]);
                    ab_flash('success', 'Plan created.');
                }
                header('Location: plans');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Save failed: ' . $e->getMessage();
            }
        }

        // repopulate form from POST on error
        $plan = array_merge($plan ?: [], [
            'name' => $name,
            'slug' => $slug,
            'tagline' => $tagline,
            'currency' => $currency,
            'price_monthly' => $priceMonthly,
            'price_yearly' => $priceYearly,
            'disk_gb' => $diskGb,
            'bandwidth_tb' => $bandwidthTb,
            'websites' => $websites,
            'email_accounts' => $emails,
            'db_slots' => $dbs,
            'features_json' => $featuresJson,
            'is_featured' => $isFeatured,
            'is_active' => $isActive,
            'sort_order' => $sortOrder,
        ]);
    }
}

$featuresText = '';
if ($plan) {
    $decoded = json_decode((string) ($plan['features_json'] ?? '[]'), true);
    if (is_array($decoded)) {
        $featuresText = implode("\n", array_map('strval', $decoded));
    }
}
require __DIR__ . '/_layout_start.php';
?>

<div class="max-w-3xl">
    <a href="plans" class="text-[11px] text-olive-700 dark:text-olive-300 hover:underline">← All plans</a>

    <?php ab_alert_errors($errors, 'Could not save plan'); ?>

    <form method="post" class="space-y-6 bg-white dark:bg-dark-card rounded-[5px] shadow-card p-6 mt-3">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Name *</label>
                <input name="name" required value="<?= ab_h($plan['name'] ?? '') ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400"
                    placeholder="e.g. Starter">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Slug</label>
                <input name="slug" value="<?= ab_h($plan['slug'] ?? '') ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400"
                    placeholder="auto from name">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Sort order</label>
                <input type="number" name="sort_order" value="<?= (int) ($plan['sort_order'] ?? 0) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Tagline</label>
                <input name="tagline" value="<?= ab_h($plan['tagline'] ?? '') ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400"
                    placeholder="Short description under the name">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Monthly price</label>
                <input type="number" step="0.01" min="0" name="price_monthly" value="<?= ab_h((string) ($plan['price_monthly'] ?? '0')) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Yearly price</label>
                <input type="number" step="0.01" min="0" name="price_yearly" value="<?= ab_h((string) ($plan['price_yearly'] ?? '0')) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Currency</label>
                <input name="currency" maxlength="3" value="<?= ab_h($plan['currency'] ?? 'USD') ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400 uppercase">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Disk GB</label>
                <input type="number" min="0" name="disk_gb" value="<?= (int) ($plan['disk_gb'] ?? 10) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Bandwidth TB</label>
                <input type="number" step="0.01" min="0" name="bandwidth_tb" value="<?= ab_h((string) ($plan['bandwidth_tb'] ?? '1')) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Websites</label>
                <input type="number" min="0" name="websites" value="<?= (int) ($plan['websites'] ?? 1) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Emails</label>
                <input type="number" min="0" name="email_accounts" value="<?= (int) ($plan['email_accounts'] ?? 5) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Databases</label>
                <input type="number" min="0" name="db_slots" value="<?= (int) ($plan['db_slots'] ?? 5) ?>"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400">
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Feature bullets</label>
            <p class="text-[11px] text-neutral-400 dark:text-dark-muted mb-2">One feature per line. Shown under the resource specs on the homepage.</p>
            <textarea name="features" rows="6"
                class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm focus:outline-none focus:border-olive-400 font-mono"
                placeholder="Free SSL&#10;Daily backups&#10;Priority support"><?= ab_h($featuresText) ?></textarea>
        </div>

        <div class="flex flex-wrap gap-6">
            <label class="inline-flex items-center gap-2 text-sm cursor-pointer text-neutral-700 dark:text-neutral-200">
                <input type="checkbox" name="is_featured" value="1" <?= !empty($plan['is_featured']) ? 'checked' : '' ?> class="accent-olive-500">
                Featured (Popular badge)
            </label>
            <label class="inline-flex items-center gap-2 text-sm cursor-pointer text-neutral-700 dark:text-neutral-200">
                <input type="checkbox" name="is_active" value="1" <?= !isset($plan['is_active']) || !empty($plan['is_active']) ? 'checked' : '' ?> class="accent-olive-500">
                Active (show on site)
            </label>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold px-5 py-2.5 text-sm rounded-[5px] hover:opacity-90">
                <?= $isEdit ? 'Save changes' : 'Create plan' ?>
            </button>
            <a href="plans" class="border border-neutral-200 dark:border-dark-border px-5 py-2.5 text-sm rounded-[5px] hover:border-olive-400">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
