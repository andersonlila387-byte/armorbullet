<?php
declare(strict_types=1);
$ab_account_page = 'notifications';
$ab_account_title = 'Notifications';
$ab_account_crumb = [['label' => 'Notifications']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$customerId = (int) $customer['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (ab_csrf_check($_POST['csrf'] ?? null)) {
        if (isset($_POST['read_all'])) {
            ab_notif_mark_all_read($customerId);
            ab_flash('success', 'All notifications marked as read.');
        } elseif (isset($_POST['read_id'])) {
            ab_notif_mark_read($customerId, (int) $_POST['read_id']);
        }
    }
    header('Location: notifications');
    exit;
}

$list = ab_notif_list($customerId, 50);
$unread = ab_notif_unread_count($customerId);

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Inbox</p>
                        <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Notifications</h2>
                        <p class="mt-2 text-sm text-neutral-400">
                            <?= $unread > 0 ? $unread . ' unread' : 'You\'re all caught up' ?>
                        </p>
                    </div>
                    <?php if ($unread > 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <button type="submit" name="read_all" value="1"
                            class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-white/5">
                            Mark all read
                        </button>
                    </form>
                    <?php endif; ?>
                </div>

                <?php if ($list === []): ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-8 text-center max-w-lg">
                    <p class="font-semibold text-neutral-900 dark:text-white mb-1">No notifications yet</p>
                    <p class="text-sm text-neutral-400">Account activity, invoices, and billing alerts will show up here.</p>
                </div>
                <?php else: ?>
                <ul class="space-y-2 max-w-2xl">
                    <?php foreach ($list as $n):
                        $isUnread = empty($n['is_read']);
                        $href = !empty($n['link']) ? (string) $n['link'] : '';
                    ?>
                    <li class="bg-white dark:bg-dark-card rounded-[5px] shadow-card border border-transparent <?= $isUnread ? 'ring-1 ring-olive-500/20 dark:ring-olive-400/20' : '' ?>">
                        <div class="p-4 sm:p-5 flex gap-3">
                            <span class="mt-1 w-2 h-2 rounded-full shrink-0 <?= $isUnread ? 'bg-olive-500' : 'bg-neutral-200 dark:bg-neutral-700' ?>"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <p class="font-semibold text-sm text-neutral-900 dark:text-white"><?= ab_h((string) $n['title']) ?></p>
                                    <span class="text-[11px] text-neutral-400 shrink-0"><?= ab_h(ab_notif_time_ago((string) $n['created_at'])) ?></span>
                                </div>
                                <?php if (!empty($n['body'])): ?>
                                <p class="mt-1 text-[13px] text-neutral-500 dark:text-neutral-400 leading-relaxed"><?= ab_h((string) $n['body']) ?></p>
                                <?php endif; ?>
                                <div class="mt-2 flex flex-wrap gap-3 items-center">
                                    <?php if ($href !== ''): ?>
                                    <a href="<?= ab_h($href) ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Open →</a>
                                    <?php endif; ?>
                                    <?php if ($isUnread): ?>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                        <input type="hidden" name="read_id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" class="text-[11px] font-semibold text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200">Mark read</button>
                                    </form>
                                    <?php endif; ?>
                                    <span class="text-[10px] uppercase tracking-wider font-bold text-neutral-300 dark:text-neutral-600"><?= ab_h((string) $n['type']) ?></span>
                                </div>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
