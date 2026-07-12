<?php
/**
 * Support app — chat tab: thread list (tap a conversation to open it full-screen).
 */
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/chat.php';
ab_require_admin();
ab_require_permission('communication.view');

$canManage = ab_admin_can('communication.manage');
$filter = (string) ($_GET['filter'] ?? 'unassigned');
$threads = ab_chat_threads_admin($filter, 100, ab_current_admin_id());
$csrf = ab_csrf_token();

$ab_app_tab = 'chat';
$ab_app_title = 'Live chat';
require __DIR__ . '/_app_shell_start.php';
?>
<div class="p-4">
    <div class="flex gap-2 mb-3 overflow-x-auto app-scroll">
        <?php foreach (['unassigned' => 'Unassigned', 'mine' => 'Mine', 'human' => 'Needs human', 'open' => 'Open', 'closed' => 'Closed'] as $key => $label): ?>
        <a href="app-chat?filter=<?= ab_h($key) ?>"
            class="shrink-0 text-xs font-bold uppercase tracking-wide px-3 py-1.5 rounded-full <?= $filter === $key ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950' : 'bg-white dark:bg-dark-card text-neutral-500 dark:text-dark-muted' ?>">
            <?= ab_h($label) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="space-y-2">
        <?php if ($threads === []): ?>
        <div class="bg-white dark:bg-dark-card rounded-xl shadow-sm p-6 text-center text-sm text-neutral-400">No conversations here.</div>
        <?php else: foreach ($threads as $t): ?>
        <div class="flex items-center gap-3 bg-white dark:bg-dark-card rounded-xl shadow-sm p-3.5">
            <a href="app-chat-thread?id=<?= (int) $t['id'] ?>" class="flex items-center gap-3 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 flex items-center justify-center font-fancy font-bold text-sm shrink-0">
                    <?= ab_h(strtoupper(mb_substr((string) $t['customer_name'], 0, 1))) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $t['customer_name']) ?></p>
                        <?php if ((int) $t['unread'] > 0): ?>
                        <span class="shrink-0 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center"><?= (int) $t['unread'] ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-neutral-400 truncate"><?= ab_h((string) ($t['last_body'] ?? 'No messages yet')) ?></p>
                    <div class="flex items-center gap-1.5 mt-1">
                        <span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full <?= $t['mode'] === 'human' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' ?>">
                            <?= $t['mode'] === 'human' ? 'Human' : 'AI' ?>
                        </span>
                        <span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full <?= empty($t['assigned_name']) ? 'bg-neutral-100 text-neutral-500 dark:bg-white/5 dark:text-dark-muted' : 'bg-olive-100 text-olive-800 dark:bg-olive-900/30 dark:text-olive-300' ?>">
                            <?= empty($t['assigned_name']) ? 'Unassigned' : ab_h((string) $t['assigned_name']) ?>
                        </span>
                    </div>
                </div>
            </a>
            <?php if ($canManage && empty($t['assigned_admin_id'])): ?>
            <button type="button" data-take-thread="<?= (int) $t['id'] ?>"
                class="shrink-0 text-[10px] font-bold uppercase tracking-wide text-olive-700 dark:text-olive-300 border border-olive-200 dark:border-dark-border rounded-full px-2.5 py-1.5 hover:bg-olive-50 dark:hover:bg-white/5">
                Take
            </button>
            <?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<script>
(function () {
    var csrf = <?= json_encode($csrf) ?>;
    document.querySelectorAll('[data-take-thread]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var tid = parseInt(btn.getAttribute('data-take-thread'), 10);
            btn.disabled = true;
            fetch('chat-api', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ action: 'take', thread: tid, csrf: csrf })
            }).then(function () { window.location.reload(); });
        });
    });
})();
</script>
<?php require __DIR__ . '/_app_shell_end.php'; ?>
