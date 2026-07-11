<?php
/**
 * Cart slide-out drawer markup + assets.
 *
 * Optional before include:
 *   $ab_cart_api   = 'api/cart' or '../api/cart'
 *   $ab_cart_page  = 'cart' (account) or 'account/cart'
 *   $ab_cart_asset = '' or '../'  (prefix for assets/)
 */
declare(strict_types=1);

$ab_cart_api   = $ab_cart_api ?? 'api/cart';
$ab_cart_page  = $ab_cart_page ?? 'account/cart';
$ab_cart_asset = $ab_cart_asset ?? '';
$ab_cart_css   = $ab_cart_asset . 'assets/css/ab-cart-drawer.css';
$ab_cart_js    = $ab_cart_asset . 'assets/js/ab-cart-drawer.js';
?>
<link rel="stylesheet" href="<?= htmlspecialchars($ab_cart_css, ENT_QUOTES, 'UTF-8') ?>">

<div id="ab-cart-backdrop" class="ab-cart-backdrop" aria-hidden="true"></div>

<aside id="ab-cart-drawer" class="ab-cart-drawer" role="dialog" aria-modal="true" aria-labelledby="ab-cart-title" aria-hidden="true">
    <div class="ab-cart-drawer__head">
        <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-600 dark:text-olive-400">Cart</p>
            <h2 id="ab-cart-title" class="font-fancy font-extrabold text-lg text-neutral-900 dark:text-white tracking-tight">
                Your bag
                <span class="text-neutral-400 font-semibold text-sm">(<span id="ab-cart-count-label" data-cart-badge>0</span>)</span>
            </h2>
        </div>
        <button type="button" id="ab-cart-close"
            class="w-9 h-9 rounded-full border border-neutral-200 dark:border-dark-border flex items-center justify-center text-neutral-500 hover:text-neutral-900 dark:hover:text-white hover:bg-neutral-50 dark:hover:bg-white/5 transition-colors"
            aria-label="Close cart">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="ab-cart-drawer__body">
        <div id="ab-cart-empty" class="ab-cart-empty hidden">
            <p class="font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Cart is empty</p>
            <p class="text-xs leading-relaxed">Add a domain or hosting plan to get started.</p>
        </div>
        <div id="ab-cart-list"></div>
    </div>

    <div class="ab-cart-drawer__foot">
        <div class="flex items-center justify-between gap-3 mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-neutral-400">Total</span>
            <span id="ab-cart-total" class="font-mono font-extrabold text-lg text-neutral-900 dark:text-white">$0.00</span>
        </div>
        <div id="ab-cart-foot-actions" class="flex flex-col gap-2">
            <a href="<?= htmlspecialchars($ab_cart_page, ENT_QUOTES, 'UTF-8') ?>"
                class="w-full text-center bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 font-bold text-xs uppercase tracking-wider py-3.5 hover:opacity-90 transition-opacity">
                View full cart
            </a>
            <?php
            // Checkout CTA: guests → login first; signed-in account pages use billing
            $ab_cart_checkout = $ab_cart_checkout ?? null;
            if ($ab_cart_checkout === null) {
                $ab_cart_checkout = $ab_cart_page;
            }
            ?>
            <a id="ab-cart-checkout" href="<?= htmlspecialchars((string) $ab_cart_checkout, ENT_QUOTES, 'UTF-8') ?>"
                class="w-full text-center border border-olive-800/30 dark:border-olive-200/20 text-olive-900 dark:text-olive-100 font-bold text-[11px] uppercase tracking-wider py-2.5 hover:bg-olive-50 dark:hover:bg-olive-900/30 transition-colors">
                <?= !empty($ab_cart_checkout_label) ? htmlspecialchars((string) $ab_cart_checkout_label, ENT_QUOTES, 'UTF-8') : 'Checkout' ?>
            </a>
            <button type="button" id="ab-cart-clear"
                class="w-full text-center border border-neutral-200 dark:border-dark-border text-neutral-600 dark:text-neutral-300 font-bold text-[11px] uppercase tracking-wider py-2.5 hover:bg-neutral-50 dark:hover:bg-white/5 transition-colors">
                Clear cart
            </button>
            <p class="text-[10px] text-center text-neutral-400 leading-relaxed mt-0.5">
                Guests can add items. Sign in is required to complete checkout.
            </p>
        </div>
    </div>
</aside>

<script>
    window.AbCartConfig = {
        api: <?= json_encode($ab_cart_api, JSON_UNESCAPED_SLASHES) ?>,
        cartPage: <?= json_encode($ab_cart_page, JSON_UNESCAPED_SLASHES) ?>
    };
</script>
<script src="<?= htmlspecialchars($ab_cart_js, ENT_QUOTES, 'UTF-8') ?>" defer></script>
