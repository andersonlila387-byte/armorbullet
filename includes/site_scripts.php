<script>
        // Theme: handled by assets/js/ab-theme.js (localStorage key ab_theme)
        function updateWidgetClock() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            const timeStr = hours + ':' + minutes + ' ' + ampm;
            const dateStr = now.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });

            ['live-time', 'live-time-m', 'live-time-phone'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = timeStr;
            });
            ['live-date', 'live-date-m', 'live-date-phone'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = dateStr;
            });
        }

        function showToast(message, type = 'info') {
            // Prefer custom SweetAlert-style popup when available
            if (window.AbAlert) {
                if (type === 'success') return AbAlert.success(message);
                if (type === 'error') return AbAlert.error(message);
                return AbAlert.info(message);
            }
            const toastContainer = document.getElementById('toast-container');
            if (!toastContainer) return;
            const toast = document.createElement('div');
            toast.className = 'flex items-center gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-2xl shadow-2xl border text-[11px] sm:text-xs font-semibold tracking-wide transition-all duration-300 transform translate-y-2 opacity-0 mb-2 max-w-[min(100%,24rem)] pointer-events-auto';
            if (type === 'success') {
                toast.className += ' bg-olive-100 border-olive-300 text-olive-950 dark:bg-olive-900 dark:border-olive-800 dark:text-olive-100';
            } else {
                toast.className += ' bg-white border-neutral-200 text-neutral-800 dark:bg-neutral-800 dark:border-neutral-700 dark:text-neutral-100';
            }
            toast.innerHTML = '<span class="w-2 h-2 rounded-full bg-olive-500 animate-ping shrink-0"></span><span class="leading-snug">' + message + '</span>';
            toastContainer.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            });
            setTimeout(() => {
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            const btn = document.getElementById('mobile-menu-btn');
            if (!menu || !btn) return;
            const open = menu.classList.toggle('hidden') === false;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                document.getElementById('mobile-menu')?.classList.add('hidden');
            }
        });

        setInterval(updateWidgetClock, 1000);
        updateWidgetClock();
        if (typeof initTheme === 'function') initTheme();
    </script>
