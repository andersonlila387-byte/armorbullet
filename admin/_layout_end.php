            </main>

            <footer class="px-4 sm:px-6 lg:px-8 py-4 text-[11px] text-neutral-400 flex flex-wrap gap-x-4 gap-y-1 justify-between">
                <span>© <?= date('Y') ?> Armorbullet Host — Admin</span>
                <span class="flex gap-3">
                    <a href="<?= ab_h(ab_base_path() . '/') ?>" class="hover:text-brand-500" target="_blank" rel="noopener">Website</a>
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
    </script>
</body>
</html>
