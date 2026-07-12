            </main>

            <footer class="px-4 sm:px-6 lg:px-8 py-4 text-[11px] text-neutral-400 flex flex-wrap gap-x-4 gap-y-1 justify-between">
                <span>© <?= date('Y') ?> Armorbullet Host</span>
                <span class="flex gap-3">
                    <a href="support" class="hover:text-brand-500">Support</a>
                    <a href="../" class="hover:text-brand-500">Website</a>
                </span>
            </footer>
        </div>
    </div>

    <?php
    $ab_chat_unread = 0;
    if (!empty($customer['id']) && function_exists('ab_chat_unread_count_for_customer')) {
        try { $ab_chat_unread = ab_chat_unread_count_for_customer((int) $customer['id']); } catch (Throwable $e) {}
    }
    ?>
    <button type="button" id="chat-bubble-btn" aria-label="Live chat"
        class="fixed bottom-5 right-5 z-40 w-14 h-14 rounded-full bg-brand-500 dark:bg-brand-100 text-white dark:text-brand-950 shadow-xl flex items-center justify-center hover:opacity-90 transition-opacity"
        style="bottom: max(1.25rem, calc(env(safe-area-inset-bottom) + 1rem));">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
        <?php if ($ab_chat_unread > 0): ?>
        <span class="absolute -top-1 -right-1 min-w-[1.25rem] h-5 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-[#F4F5F7] dark:ring-dark">
            <?= $ab_chat_unread > 9 ? '9+' : (int) $ab_chat_unread ?>
        </span>
        <?php endif; ?>
    </button>

    <!-- Floating on desktop/tablet, full-screen on mobile (sm breakpoint = 640px) -->
    <div id="chat-widget" class="hidden fixed z-50 inset-0 sm:inset-auto sm:bottom-24 sm:right-5 sm:w-[380px] sm:h-[640px] sm:max-h-[80vh] sm:rounded-2xl sm:shadow-2xl bg-white dark:bg-dark overflow-hidden">
        <iframe id="chat-widget-frame" title="Live chat" class="w-full h-full border-0"></iframe>
    </div>

    <script>
        function openPanelNav() {
            document.getElementById('panel-sidebar')?.classList.add('is-open');
            document.getElementById('panel-backdrop')?.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
        function closePanelNav() {
            document.getElementById('panel-sidebar')?.classList.remove('is-open');
            document.getElementById('panel-backdrop')?.classList.remove('is-open');
            document.body.style.overflow = '';
        }
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) closePanelNav();
        });

        // Live chat widget — floating panel on desktop/tablet, full-screen on mobile.
        (function () {
            var bubble = document.getElementById('chat-bubble-btn');
            var widget = document.getElementById('chat-widget');
            var frame = document.getElementById('chat-widget-frame');
            if (!bubble || !widget || !frame) return;
            var loaded = false;

            function isMobile() { return window.innerWidth < 640; }

            function openWidget() {
                if (!loaded) { frame.src = 'chat?embed=1'; loaded = true; }
                widget.classList.remove('hidden');
                bubble.classList.add('hidden');
                if (isMobile()) document.body.style.overflow = 'hidden';
            }
            function closeWidget() {
                widget.classList.add('hidden');
                bubble.classList.remove('hidden');
                document.body.style.overflow = '';
            }

            bubble.addEventListener('click', openWidget);
            document.querySelectorAll('[data-chat-widget-link]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    openWidget();
                });
            });
            window.addEventListener('message', function (e) {
                if (e.origin !== window.location.origin) return;
                if (e.data && e.data.type === 'ab-chat-close') closeWidget();
            });
            window.addEventListener('resize', function () {
                if (!widget.classList.contains('hidden')) {
                    document.body.style.overflow = isMobile() ? 'hidden' : '';
                }
            });
        })();

        // Notifications dropdown
        (function () {
            const wrap = document.getElementById('notif-dropdown-wrap');
            const toggle = document.getElementById('notif-toggle');
            const panel = document.getElementById('notif-panel');
            const badge = document.getElementById('notif-badge');
            const markAll = document.getElementById('notif-mark-all');
            if (!wrap || !toggle || !panel) return;

            function setOpen(open) {
                panel.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                setOpen(panel.classList.contains('hidden'));
            });
            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) setOpen(false);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setOpen(false);
            });

            function updateBadge(n) {
                if (!badge) return;
                n = Number(n) || 0;
                badge.textContent = n > 9 ? '9+' : String(n);
                if (n > 0) {
                    badge.classList.remove('hidden');
                    badge.classList.add('flex');
                } else {
                    badge.classList.add('hidden');
                    badge.classList.remove('flex');
                }
                if (markAll) {
                    markAll.classList.toggle('opacity-40', n < 1);
                    markAll.classList.toggle('pointer-events-none', n < 1);
                }
            }

            markAll?.addEventListener('click', function () {
                fetch('../api/notifications', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ action: 'read_all' })
                }).then(r => r.json()).then(d => {
                    if (d && d.ok) {
                        updateBadge(0);
                        panel.querySelectorAll('.notif-item').forEach(function (el) {
                            el.classList.remove('bg-olive-50/50', 'dark:bg-olive-900/15');
                        });
                    }
                });
            });

            panel.querySelectorAll('.notif-item[data-notif-id]').forEach(function (a) {
                a.addEventListener('click', function () {
                    const id = parseInt(a.getAttribute('data-notif-id') || '0', 10);
                    if (!id) return;
                    fetch('../api/notifications', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({ action: 'read', id: id })
                    }).then(r => r.json()).then(d => {
                        if (d && d.ok) updateBadge(d.unread);
                    });
                });
            });
        })();
    </script>
    <?php
    // Account is already authenticated — full cart + checkout stay in panel
    $ab_cart_api = '../api/cart';
    $ab_cart_page = 'cart';
    $ab_cart_checkout = 'billing?from=cart';
    $ab_cart_checkout_label = 'Checkout';
    $ab_cart_asset = '../';
    require dirname(__DIR__) . '/includes/ab_cart_drawer.php';
    ?>
</body>
</html>
