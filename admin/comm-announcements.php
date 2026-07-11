<?php
/**
 * Admin — announcements. Published ones show as a popup on the public landing page.
 */
declare(strict_types=1);
$ab_admin_page = 'comm-announcements';
$ab_admin_title = 'Announcements';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/announcements.php';
ab_require_admin();
ab_require_permission('communication.view');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ab_require_permission('communication.manage');
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $body = trim((string) ($_POST['body'] ?? ''));
            $linkUrl = trim((string) ($_POST['link_url'] ?? ''));
            $linkLabel = trim((string) ($_POST['link_label'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'draft');
            if ($title === '') {
                $errors[] = 'Title is required.';
            } else {
                $imageUrl = null;
                if (!empty($_FILES['image']['name'])) {
                    $up = ab_announcement_upload_image($_FILES['image']);
                    if (empty($up['ok'])) {
                        $errors[] = $up['error'] ?? 'Image upload failed.';
                    } else {
                        $imageUrl = $up['url'];
                    }
                }
                if (!$errors) {
                    $id = ab_announcement_create([
                        'title' => $title,
                        'body' => $body,
                        'image_url' => $imageUrl,
                        'link_url' => $linkUrl !== '' ? $linkUrl : null,
                        'link_label' => $linkLabel !== '' ? $linkLabel : null,
                        'audience' => 'all',
                        'status' => in_array($status, ['draft', 'published'], true) ? $status : 'draft',
                        'created_by' => ab_current_admin_id(),
                    ]);
                    if ($id) {
                        ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'announcement_create', 'announcement', $id, 'Created announcement "' . $title . '"');
                        ab_flash('success', 'Announcement created.');
                        header('Location: comm-announcements');
                        exit;
                    }
                    $errors[] = 'Could not save announcement.';
                }
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $newStatus = (string) ($_POST['status'] ?? 'draft');
            ab_announcement_set_status($id, $newStatus);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'announcement_status', 'announcement', $id, 'Set announcement #' . $id . ' to ' . $newStatus);
            ab_flash('success', 'Announcement ' . ($newStatus === 'published' ? 'published' : 'unpublished') . '.');
            header('Location: comm-announcements');
            exit;
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            ab_announcement_delete($id);
            ab_log_activity(ab_current_admin_id(), ab_current_admin_name(), 'announcement_delete', 'announcement', $id, 'Deleted announcement #' . $id);
            ab_flash('success', 'Announcement deleted.');
            header('Location: comm-announcements');
            exit;
        }
    }
}

$announcements = ab_announcements_list(50);
require __DIR__ . '/_layout_start.php';
?>
<?php ab_alert_errors($errors, 'Could not save announcement'); ?>

<?php if (ab_admin_can('communication.manage')): ?>
<div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-muted mb-3">New announcement</p>
    <form method="post" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Title</label>
                <input name="title" required placeholder="e.g. Black Friday — 30% off hosting"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Popup image (optional, max 3MB)</label>
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp,image/gif"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Message</label>
            <textarea name="body" rows="3" placeholder="Short message shown under the image"
                class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm"></textarea>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Link URL (optional)</label>
                <input name="link_url" type="url" placeholder="https://armorbullet.host/pricing"
                    class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-400 dark:text-dark-muted mb-1.5">Button label</label>
                <input name="link_label" placeholder="View plans" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-4">
            <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                <input type="radio" name="status" value="draft" checked class="accent-olive-500"> Save as draft
            </label>
            <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                <input type="radio" name="status" value="published" class="accent-olive-500"> Publish now
            </label>
        </div>
        <button type="submit" class="bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 font-bold text-xs uppercase px-5 py-2.5 rounded-[5px] hover:opacity-90">Save</button>
    </form>
</div>
<?php endif; ?>

<div class="space-y-3">
    <?php if ($announcements === []): ?>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-6 text-sm text-neutral-400">No announcements yet.</div>
    <?php else: foreach ($announcements as $a): ?>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 flex flex-wrap gap-4">
        <?php if (!empty($a['image_url'])): ?>
        <img src="<?= ab_h((string) $a['image_url']) ?>" alt="" class="w-28 h-20 object-cover rounded-[5px] shrink-0 bg-neutral-100 dark:bg-dark">
        <?php endif; ?>
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <p class="font-bold text-neutral-900 dark:text-white"><?= ab_h((string) $a['title']) ?></p>
                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full <?= $a['status'] === 'published' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-dark-muted' ?>">
                    <?= ab_h((string) $a['status']) ?>
                </span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mb-2"><?= ab_h((string) ($a['body'] ?? '')) ?></p>
            <?php if (!empty($a['link_url'])): ?>
            <p class="text-[11px] text-neutral-400">Link: <span class="font-mono"><?= ab_h((string) $a['link_url']) ?></span> (<?= ab_h((string) ($a['link_label'] ?? 'Learn more')) ?>)</p>
            <?php endif; ?>
            <p class="text-[10px] text-neutral-400 mt-1"><?= ab_h((string) $a['created_at']) ?></p>
        </div>
        <?php if (ab_admin_can('communication.manage')): ?>
        <div class="flex flex-col gap-2 shrink-0 justify-center">
            <form method="post">
                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="status" value="<?= $a['status'] === 'published' ? 'draft' : 'published' ?>">
                <button type="submit" class="text-[11px] font-bold uppercase text-olive-700 dark:text-olive-300 hover:underline">
                    <?= $a['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                </button>
            </form>
            <form method="post" onsubmit="return confirm('Delete this announcement?');">
                <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <button type="submit" class="text-[11px] font-bold uppercase text-red-600 dark:text-red-400 hover:underline">Delete</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; endif; ?>
</div>

<?php require __DIR__ . '/_layout_end.php'; ?>
