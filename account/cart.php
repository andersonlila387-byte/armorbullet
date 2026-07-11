<?php
declare(strict_types=1);
$ab_account_page = 'cart';
$ab_account_title = 'Cart';
$ab_account_crumb = [['label' => 'Cart']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/cart.php';

ab_cart_boot();
$cart = ab_cart_get();
$count = ab_cart_count();
$total = ab_cart_total();
$promoItem = ab_cart_promo_item();
// Account pages already require login — checkout can go straight to billing
$checkoutHref = 'billing?from=cart';

require __DIR__ . '/_layout_start.php';
?>

                <div class="mb-6 max-w-3xl">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400 mb-1">Checkout</p>
                    <h2 class="font-fancy font-extrabold text-xl sm:text-2xl text-neutral-900 dark:text-white tracking-tight">Your cart</h2>
                    <p class="mt-2 text-sm text-neutral-400 leading-relaxed">You’re signed in. Review items, then checkout to attach services to your account.</p>
                </div>

                <?php if ($count === 0): ?>
                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-8 sm:p-10 text-center">
                    <p class="font-semibold text-neutral-900 dark:text-white mb-2">Cart is empty</p>
                    <p class="text-sm text-neutral-400 mb-6">Search a domain or pick a hosting plan to get started.</p>
                    <div class="flex flex-wrap gap-2 justify-center">
                        <a href="domains-register" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-xs font-bold uppercase tracking-wider hover:opacity-90">Register domain</a>
                        <a href="pricing" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-white/5">View plans</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="max-w-3xl space-y-3 mb-4" id="cart-list">
                    <?php foreach ($cart['items'] as $item):
                        $isDiscount = ($item['type'] ?? '') === 'discount';
                    ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3 <?= $isDiscount ? 'border border-emerald-500/30' : '' ?>" data-key="<?= ab_h((string) $item['key']) ?>">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wider <?= $isDiscount ? 'text-emerald-600 dark:text-emerald-400' : 'text-olive-600 dark:text-olive-400' ?>"><?= ab_h((string) $item['type']) ?></p>
                            <p class="font-semibold text-neutral-900 dark:text-white truncate"><?= ab_h((string) $item['label']) ?></p>
                        </div>
                        <div class="flex items-center gap-4 shrink-0">
                            <p class="font-mono font-bold <?= $isDiscount ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-900 dark:text-white' ?>"><?= ab_h(ab_money((float) $item['price'], 'USD')) ?></p>
                            <button type="button"
                                class="text-[11px] font-bold uppercase tracking-wider text-red-500 hover:underline"
                                onclick="<?= $isDiscount ? 'removePromo()' : "removeCartItem('" . ab_h((string) $item['key']) . "')" ?>">Remove</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Promo code -->
                <div class="max-w-3xl mb-6">
                    <?php if (!$promoItem): ?>
                    <form id="promo-form" class="flex gap-2" onsubmit="return applyPromo(event)">
                        <input id="promo-code" name="code" type="text" placeholder="Promo code" autocomplete="off"
                            class="flex-1 max-w-xs rounded-[5px] bg-white dark:bg-dark-card border border-neutral-200 dark:border-dark-border px-3 py-2.5 text-sm uppercase focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        <button type="submit" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-white/5">
                            Apply
                        </button>
                    </form>
                    <p id="promo-msg" class="mt-1.5 text-[11px] text-red-500 hidden"></p>
                    <?php else: ?>
                    <p class="text-[12px] text-emerald-600 dark:text-emerald-400">Promo "<?= ab_h((string) ($promoItem['meta']['code'] ?? '')) ?>" applied.</p>
                    <?php endif; ?>
                </div>

                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
                    <p class="text-lg font-fancy font-extrabold text-neutral-900 dark:text-white">
                        Total: <span id="cart-total" class="font-mono"><?= ab_h(ab_money($total, 'USD')) ?></span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="clearCart()"
                            class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-white/5">
                            Clear
                        </button>
                        <a href="<?= ab_h($checkoutHref) ?>"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-5 py-2.5 text-xs font-bold uppercase tracking-wider hover:opacity-90">
                            Checkout
                        </a>
                    </div>
                </div>

                <p class="mt-4 max-w-3xl text-xs text-neutral-400">
                    Continue shopping:
                    <a href="domains-register" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline">Domains</a>
                    ·
                    <a href="pricing" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline">Plans</a>
                </p>
                <?php endif; ?>

                <script>
                function removeCartItem(key) {
                    fetch('../api/cart', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ action: 'remove', key: key })
                    }).then(r => r.json()).then(d => {
                        if (d.ok) {
                            if (window.AbCartDrawer) AbCartDrawer.setBadges(d.count);
                            location.reload();
                        } else if (window.AbAlert) AbAlert.error(d.error || 'Could not remove item');
                    });
                }
                function clearCart() {
                    const go = () => fetch('../api/cart', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'clear' })
                    }).then(() => {
                        if (window.AbCartDrawer) AbCartDrawer.setBadges(0);
                        location.reload();
                    });
                    if (window.AbAlert) {
                        AbAlert.confirm({ title: 'Clear cart?', text: 'Remove all items?', confirmText: 'Clear', confirmDanger: true })
                            .then(ok => { if (ok) go(); });
                    } else if (confirm('Clear cart?')) go();
                }
                function applyPromo(e) {
                    e.preventDefault();
                    var code = document.getElementById('promo-code').value.trim();
                    var msg = document.getElementById('promo-msg');
                    if (!code) return false;
                    fetch('../api/cart', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ action: 'apply_promo', code: code })
                    }).then(r => r.json()).then(d => {
                        if (d.ok) {
                            location.reload();
                        } else {
                            msg.textContent = d.error || 'Could not apply code';
                            msg.classList.remove('hidden');
                        }
                    });
                    return false;
                }
                function removePromo() {
                    fetch('../api/cart', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ action: 'remove_promo' })
                    }).then(r => r.json()).then(function () { location.reload(); });
                }
                </script>

<?php require __DIR__ . '/_layout_end.php'; ?>
