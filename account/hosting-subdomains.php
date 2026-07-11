<?php
/**
 * Subdomains → folder under main site (Hostinger-style).
 * blog.example.com → /www/wwwroot/example.com/blog
 */
declare(strict_types=1);
$ab_account_page = 'hosting-subdomains';
$ab_account_title = 'Subdomains';
$ab_account_crumb = [['label' => 'Hosting', 'href' => 'hosting'], ['label' => 'Subdomains']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/subdomains.php';

$cid = (int) $customer['id'];
$serverIp = ab_aapanel_server_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
        header('Location: hosting-subdomains');
        exit;
    }
    $sid = (int) ($_POST['service_id'] ?? 0);
    if (isset($_POST['create_subdomain'])) {
        set_time_limit(120);
        $result = ab_hosting_subdomain_create($sid, $cid, [
            'label' => (string) ($_POST['label'] ?? ''),
            'folder' => (string) ($_POST['folder'] ?? ''),
        ]);
        if (!empty($result['ok'])) {
            ab_flash(
                'success',
                ($result['message'] ?? 'Subdomain created.') . ' Add the A record at your DNS provider.'
            );
        } else {
            ab_flash('error', $result['error'] ?? 'Could not create subdomain');
        }
    } elseif (isset($_POST['delete_subdomain'])) {
        $key = (string) ($_POST['sub_key'] ?? '');
        $result = ab_hosting_subdomain_delete($sid, $cid, $key);
        if (!empty($result['ok'])) {
            ab_flash('success', 'Subdomain removed from panel (files kept in folder).');
        } else {
            ab_flash('error', $result['error'] ?? 'Delete failed');
        }
    }
    header('Location: hosting-subdomains#svc-' . $sid);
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
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Domains</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Subdomains</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">
                        Like Hostinger: create <strong class="text-neutral-600 dark:text-neutral-300">blog.yoursite.com</strong> and point it to a
                        <strong class="text-neutral-600 dark:text-neutral-300">folder</strong> under your main site (e.g. <code class="font-mono">/blog</code>).
                        Then add a DNS <strong class="text-neutral-600 dark:text-neutral-300">A</strong> record for that name →
                        <code class="font-mono text-neutral-700 dark:text-neutral-200"><?= ab_h($serverIp) ?></code>.
                    </p>
                </div>

                <div class="mb-6 max-w-3xl p-4 rounded-[5px] bg-white dark:bg-dark-card border border-olive-500/15 text-[13px] text-neutral-600 dark:text-neutral-300">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-olive-600 dark:text-olive-400 mb-2">How it works</p>
                    <ol class="list-decimal list-inside space-y-1 text-neutral-500 dark:text-neutral-400">
                        <li>Pick a name (<code class="font-mono text-neutral-700 dark:text-neutral-200">blog</code>) and folder (<code class="font-mono">blog</code> or <code class="font-mono">apps/api</code>)</li>
                        <li>We create the folder under your site and bind the subdomain on the server</li>
                        <li>At your DNS provider: <strong>A</strong> · host <code class="font-mono">blog</code> · value <code class="font-mono"><?= ab_h($serverIp) ?></code></li>
                        <li>Upload files into that folder via <a href="hosting-files" class="font-bold text-olive-700 dark:text-olive-300 hover:underline">File manager</a></li>
                    </ol>
                </div>

                <?php if ($services === []): ?>
                <?php
                ab_account_empty(
                    'No hosting yet',
                    'Order hosting and connect a domain, then create subdomains.',
                    'pricing',
                    'Browse plans'
                );
                ?>
                <?php else: ?>
                <div class="max-w-3xl space-y-4">
                    <?php foreach ($services as $svc):
                        $sid = (int) $svc['id'];
                        $info = ab_hosting_subdomains_info($sid, $cid);
                        if (empty($info['ok'])) {
                            continue;
                        }
                        $apex = (string) ($info['apex'] ?? '');
                        $subs = $info['subdomains'] ?? [];
                        $used = (int) ($info['used'] ?? 0);
                        $slots = (int) ($info['slots'] ?? 0);
                        $remaining = (int) ($info['remaining'] ?? 0);
                        $root = (string) ($info['root'] ?? '');
                    ?>
                    <article id="svc-<?= $sid ?>" class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 scroll-mt-24">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                            <div>
                                <h3 class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $info['label']) ?></h3>
                                <?php if ($apex !== ''): ?>
                                <p class="text-[12px] text-neutral-500">Primary: <span class="font-mono"><?= ab_h($apex) ?></span></p>
                                <?php else: ?>
                                <p class="text-[12px] text-amber-700 dark:text-amber-300">Connect a primary domain first</p>
                                <?php endif; ?>
                                <?php if ($root !== ''): ?>
                                <p class="text-[11px] text-neutral-400 break-all mt-0.5">Root: <code><?= ab_h($root) ?></code></p>
                                <?php endif; ?>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 dark:bg-dark text-neutral-600 dark:text-neutral-300">
                                <?= $used ?> / <?= $slots ?> subdomains
                            </span>
                        </div>

                        <?php if (empty($subs)): ?>
                        <p class="text-sm text-neutral-500 mb-4">No subdomains yet.</p>
                        <?php else: ?>
                        <div class="overflow-x-auto mb-4 border border-neutral-100 dark:border-dark-border rounded-[8px]">
                            <table class="w-full text-sm text-left min-w-[520px]">
                                <thead class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-muted border-b border-neutral-100 dark:border-dark-border bg-neutral-50 dark:bg-dark">
                                    <tr>
                                        <th class="p-2.5">Subdomain</th>
                                        <th class="p-2.5">Folder</th>
                                        <th class="p-2.5">DNS record needed</th>
                                        <th class="p-2.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subs as $sub): ?>
                                    <tr class="border-b border-neutral-100 dark:border-dark-border/60 last:border-0 align-top">
                                        <td class="p-2.5 font-mono text-neutral-900 dark:text-white break-all"><?= ab_h((string) $sub['host']) ?></td>
                                        <td class="p-2.5 font-mono text-[12px] text-neutral-600 dark:text-neutral-300 break-all">/<?= ab_h((string) $sub['folder']) ?></td>
                                        <td class="p-2.5 font-mono text-[11px] text-neutral-400">A <?= ab_h((string) $sub['label']) ?> → <?= ab_h($serverIp) ?></td>
                                        <td class="p-2.5 text-right">
                                            <div class="flex flex-wrap justify-end gap-2 text-[10px] font-bold uppercase tracking-wider">
                                                <a href="https://<?= ab_h((string) $sub['host']) ?>" target="_blank" rel="noopener" class="text-olive-700 dark:text-olive-300 hover:underline">Open ↗</a>
                                                <a href="../panel/fm-open?id=<?= $sid ?>" class="text-olive-700 dark:text-olive-300 hover:underline">Files</a>
                                                <form method="post" onsubmit="return confirm('Remove this subdomain from the server? Files in the folder are kept.');">
                                                    <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                                    <input type="hidden" name="service_id" value="<?= $sid ?>">
                                                    <input type="hidden" name="sub_key" value="<?= ab_h((string) $sub['key']) ?>">
                                                    <button type="submit" name="delete_subdomain" value="1" class="text-red-600 dark:text-red-400 hover:underline">Remove</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <?php if ($apex === ''): ?>
                        <a href="hosting#svc-<?= $sid ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Connect domain on Hosting →</a>
                        <?php elseif ($remaining > 0): ?>
                        <form method="post" class="space-y-3 border-t border-neutral-100 dark:border-dark-border pt-4">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="service_id" value="<?= $sid ?>">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Subdomain</label>
                                    <div class="mt-1 flex items-center gap-1">
                                        <input name="label" type="text" required pattern="[a-zA-Z0-9\-]+" placeholder="blog"
                                            class="flex-1 rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                            autocomplete="off">
                                        <span class="text-[12px] text-neutral-500 font-mono shrink-0">.<?= ab_h($apex) ?></span>
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Folder under site</label>
                                    <input name="folder" type="text" placeholder="blog or apps/api"
                                        class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                        autocomplete="off">
                                    <p class="mt-1 text-[10px] text-neutral-400">Blank = same as subdomain name. Lives under your site root.</p>
                                </div>
                            </div>
                            <button type="submit" name="create_subdomain" value="1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:opacity-90">
                                Create subdomain
                            </button>
                        </form>
                        <?php else: ?>
                        <p class="text-[12px] text-neutral-400">Subdomain limit reached for this plan.</p>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
