<?php
declare(strict_types=1);
require_once __DIR__ . '/site_helpers.php';
?>
            <footer class="border-t border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface theme-transition">
                <div class="px-4 sm:px-6 md:px-10 lg:px-12 xl:px-16 py-10 sm:py-12">
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-8 mb-10">
                        <div class="col-span-2 md:col-span-4 lg:col-span-1">
                            <a href="<?= htmlspecialchars(ab_page(''), ENT_QUOTES, 'UTF-8') ?>" class="inline-block mb-3">
                                <img src="<?= htmlspecialchars(ab_base_path() . '/logo/logo.png', ENT_QUOTES, 'UTF-8') ?>" alt="Armorbullet" class="h-9 w-auto object-contain">
                            </a>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed max-w-xs">
                                Bulletproof hosting, domains, and infrastructure on armorbullet.host.
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Product</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="<?= htmlspecialchars(ab_section('clusters'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Hosting</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('pricing'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Pricing</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('') . '#domain-search', ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Domains</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('cart'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Cart</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Company</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="<?= htmlspecialchars(ab_page('about'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">About</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('contact'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Contact</a></li>
                                <li><a href="<?= htmlspecialchars(ab_section('trust'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">FAQ</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('auth/login'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Sign in</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Legal</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="<?= htmlspecialchars(ab_page('privacy'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Privacy policy</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('terms'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Terms of service</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('hosting-agreement'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Hosting agreement</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('aup'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Acceptable use</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('cookies'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Cookies</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('dpa'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Data processing (DPA)</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-400 mb-3">Policies</p>
                            <ul class="space-y-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <li><a href="<?= htmlspecialchars(ab_page('refund'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Refund policy</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('sla'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">SLA</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('security-policy'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Security</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('abuse'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Report abuse</a></li>
                                <li><a href="<?= htmlspecialchars(ab_page('domain-disputes'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-700 dark:hover:text-olive-300">Domain disputes</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="pt-6 border-t border-neutral-200 dark:border-dark-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[11px] text-neutral-400">
                        <p>© <?= date('Y') ?> Armorbullet Host. All rights reserved.</p>
                        <p class="flex flex-wrap gap-x-3 gap-y-1">
                            <a href="<?= htmlspecialchars(ab_page('privacy'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-600">Privacy</a>
                            <a href="<?= htmlspecialchars(ab_page('terms'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-600">Terms</a>
                            <a href="<?= htmlspecialchars(ab_page('cookies'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-olive-600">Cookies</a>
                        </p>
                    </div>
                </div>
            </footer>
        </div><!-- content column -->
    </div><!-- shell-grid -->
