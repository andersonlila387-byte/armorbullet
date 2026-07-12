        </main>
    </div>

    <!-- BOTTOM TAB BAR (mobile only — desktop uses the sidebar instead) -->
    <nav id="app-bottom-nav" class="lg:hidden shrink-0 flex items-stretch bg-white dark:bg-dark-surface border-t border-neutral-100 dark:border-dark-border"
        style="padding-bottom: env(safe-area-inset-bottom);">
        <?php foreach ($AB_APP_TABS as $tab):
            $active = $tab['id'] === $ab_app_tab;
        ?>
        <a href="<?= ab_h($tab['href']) ?>"
            class="tab-btn <?= $active ? 'is-active' : '' ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-2.5 text-[10px] font-bold uppercase tracking-wide transition-colors
            <?= $active ? 'text-brand-500 dark:text-brand-100' : 'text-neutral-400 dark:text-dark-muted' ?>">
            <span class="tab-icon text-lg leading-none transition-transform"><?= ab_h($tab['icon']) ?></span>
            <?= ab_h($tab['label']) ?>
        </a>
        <?php endforeach; ?>
    </nav>
</div>
<script>
(function () {
    // Pin #app-shell to the *visual* viewport height, same fix as account/chat.php —
    // 100dvh alone doesn't reliably react to mobile browser chrome (URL bar)
    // showing/hiding, which was pushing the bottom tab bar below the fold.
    var shell = document.getElementById('app-shell');
    function setShellHeight() {
        var h = (window.visualViewport ? window.visualViewport.height : window.innerHeight);
        shell.style.height = h + 'px';
    }
    setShellHeight();
    window.addEventListener('resize', setShellHeight);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', setShellHeight);
        window.visualViewport.addEventListener('scroll', setShellHeight);
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('sw.js').catch(function () {});
        });
    }

    // Android/Chrome install prompt — dismissible, remembered per-browser.
    // Inserted in-flow directly above the bottom nav (NOT position:fixed) so it
    // can never visually cover the tab bar — it used to be a fixed overlay
    // pinned to the viewport bottom, which sat right on top of the nav.
    var deferredPrompt = null;
    var dismissed = localStorage.getItem('ab_support_install_dismissed') === '1';
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (dismissed || window.matchMedia('(display-mode: standalone)').matches) return;
        var bar = document.createElement('div');
        bar.style.cssText = 'display:flex;align-items:center;gap:10px;padding:8px 14px;background:#0B0C0A;color:#fff;font-size:12px;flex-shrink:0;';
        bar.innerHTML = '<span style="flex:1;">Install the support app for quick access</span>' +
            '<button type="button" id="ab-install-btn" style="background:#e6e9de;color:#0f110c;font-weight:700;font-size:11px;text-transform:uppercase;padding:6px 12px;border-radius:999px;border:0;">Install</button>' +
            '<button type="button" id="ab-install-dismiss" style="background:transparent;color:#8a9080;font-size:11px;border:0;">✕</button>';
        var bottomNav = document.getElementById('app-bottom-nav');
        bottomNav.parentNode.insertBefore(bar, bottomNav);
        document.getElementById('ab-install-btn').addEventListener('click', function () {
            bar.remove();
            if (deferredPrompt) deferredPrompt.prompt();
        });
        document.getElementById('ab-install-dismiss').addEventListener('click', function () {
            localStorage.setItem('ab_support_install_dismissed', '1');
            bar.remove();
        });
    });
})();
</script>
</body>
</html>
