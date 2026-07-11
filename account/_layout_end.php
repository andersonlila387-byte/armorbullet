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
