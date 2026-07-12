<?php
declare(strict_types=1);
$ab_account_page = 'support';
$ab_account_title = 'Support';
$ab_account_crumb = [['label' => 'Support']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/chat.php';

$customerId = (int) $customer['id'];
$thread = ab_chat_get_or_create_thread($customerId);
$recentMessages = array_slice(ab_chat_messages((int) $thread['id'], 0, 200), -3);
$unread = ab_chat_unread_count_for_customer($customerId);
$hasMessages = $recentMessages !== [];
$statusLabel = $thread['mode'] === 'human' ? 'Connected with support' : 'Armor AI · online';

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Help</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Support</h2>
                    <p class="mt-2 text-sm text-neutral-400 max-w-2xl leading-relaxed">Chat with Armor AI or our support team about billing, hosting, or technical issues — replies land right here.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 max-w-4xl">
                    <a href="chat" data-chat-widget-link
                        class="lg:col-span-2 block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all group">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-300">Message support</h3>
                                <p class="mt-1 text-[12px] text-neutral-400 flex items-center gap-1.5">
                                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <?= ab_h($statusLabel) ?>
                                </p>
                            </div>
                            <?php if ($unread > 0): ?>
                            <span class="shrink-0 min-w-[1.5rem] h-6 px-1.5 rounded-full bg-red-500 text-white text-[11px] font-bold flex items-center justify-center"><?= $unread > 9 ? '9+' : $unread ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($hasMessages): ?>
                        <div class="space-y-2 mb-3">
                            <?php foreach ($recentMessages as $m): $mine = $m['sender_type'] === 'customer'; ?>
                            <div class="flex <?= $mine ? 'justify-end' : 'justify-start' ?>">
                                <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-[12.5px] leading-relaxed <?= $mine
                                    ? 'bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 rounded-br-sm'
                                    : 'bg-[#F4F5F7] dark:bg-dark text-neutral-700 dark:text-neutral-200 rounded-bl-sm' ?>">
                                    <?= ab_h(mb_strimwidth((string) $m['body'], 0, 140, '…')) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <span class="text-[12px] font-bold text-brand-500 dark:text-brand-400">Continue conversation →</span>
                        <?php else: ?>
                        <p class="text-[13px] text-neutral-400 leading-relaxed mb-3">No conversation yet — ask Armor AI anything about hosting, domains, or billing, and it'll bring in a human teammate whenever you need one.</p>
                        <span class="text-[12px] font-bold text-brand-500 dark:text-brand-400">Start a conversation →</span>
                        <?php endif; ?>
                    </a>

                    <a href="support-kb"
                        class="block bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 hover:ring-2 hover:ring-brand-500/15 transition-all group">
                        <h3 class="font-fancy font-bold text-base text-neutral-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-300">Knowledge base</h3>
                        <p class="mt-1.5 text-[13px] text-neutral-400 leading-relaxed">Guides and common fixes for DNS, SSL, email, and deployment.</p>
                        <span class="mt-3 inline-block text-[12px] font-bold text-brand-500 dark:text-brand-400">Open →</span>
                    </a>
                </div>

                <p class="mt-6 text-[12px] text-neutral-400 max-w-2xl">
                    Prefer email? Reach us at <a href="mailto:support@armorbullet.host" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline">support@armorbullet.host</a>.
                </p>

<?php require __DIR__ . '/_layout_end.php'; ?>
