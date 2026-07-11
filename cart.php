<?php
/**
 * Public cart — guests and signed-in users can view / edit.
 * Checkout always requires login (return here or go to account billing).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/site_helpers.php';
require_once __DIR__ . '/includes/ab_alert.php';
require_once __DIR__ . '/includes/ab_theme.php';
require_once __DIR__ . '/includes/fonts.php';

ab_cart_boot();
ab_session_start();
$cart = ab_cart_get();
$count = ab_cart_count();
$total = ab_cart_total();
$loggedIn = ab_customer_logged_in() && (bool) ab_customer();

// Checkout: must be signed in
$cartPath = ab_url('cart');
$accountCartPath = ab_account_url('cart');
if ($loggedIn) {
    $checkoutHref = ab_account_url('billing') . '?from=cart';
    $checkoutLabel = 'Checkout';
} else {
    // After login, send them to account cart (panel) then they can pay
    $checkoutHref = ab_auth_url('login') . '?redirect=' . rawurlencode($accountCartPath);
    $checkoutLabel = 'Sign in to checkout';
}
$signupHref = ab_auth_url('signup') . '?redirect=' . rawurlencode($accountCartPath);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php ab_theme_boot(); ?>
    <title>Cart — Armorbullet Host</title>
    <?php ab_fonts_link(); ab_alert_assets(''); ab_theme_assets(''); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: {
                fontFamily: { fancy: ['Violet Sans','system-ui','sans-serif'], sans: ['Violet Sans','system-ui','sans-serif'] },
                colors: {
                    olive: {50:'#f5f6f2',100:'#e6e9de',200:'#ced3be',300:'#abb295',400:'#868f6d',500:'#68714f',600:'#51593c',700:'#3f4430',800:'#2c3022',900:'#1d2016',950:'#0f110c'},
                    dark: { DEFAULT:'#0B0C0A', surface:'#121410', border:'#1E221A' }
                }
            }}
        }
    </script>
</head>
<body class="min-h-screen bg-neutral-100 dark:bg-dark text-neutral-900 dark:text-neutral-100 font-sans">
    <header class="border-b border-neutral-200 dark:border-dark-border bg-white dark:bg-dark-surface">
        <div class="max-w-3xl mx-auto px-4 py-4 flex items-center justify-between gap-3">
            <a href="./" class="flex items-center gap-2">
                <img src="logo/logo.png" alt="Armorbullet" class="h-9 w-auto object-contain">
            </a>
            <div class="flex items-center gap-3">
                <?php if ($loggedIn): ?>
                <a href="<?= htmlspecialchars(ab_account_url('cart'), ENT_QUOTES, 'UTF-8') ?>" class="text-[11px] font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 hover:underline">Panel cart</a>
                <?php else: ?>
                <a href="<?= htmlspecialchars(ab_auth_url('login') . '?redirect=' . rawurlencode($cartPath), ENT_QUOTES, 'UTF-8') ?>" class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 hover:text-olive-600">Sign in</a>
                <?php endif; ?>
                <a href="./" class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 hover:text-olive-600">← Continue shopping</a>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-10">
        <h1 class="font-fancy font-extrabold text-3xl tracking-tight mb-2">Your cart</h1>
        <p class="text-sm text-neutral-500 mb-8">
            Browse as a guest or while signed in. You’ll need an account to complete checkout.
        </p>

        <?php if ($count === 0): ?>
        <div class="bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-8 text-center">
            <p class="font-semibold mb-2">Cart is empty</p>
            <p class="text-sm text-neutral-500 mb-5">Search a domain on the homepage or pick a hosting plan.</p>
            <div class="flex flex-wrap gap-2 justify-center">
                <a href="./#domain-search" class="bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-4 py-2.5 text-xs font-bold uppercase tracking-wider">Search domain</a>
                <a href="pricing" class="border border-neutral-300 dark:border-neutral-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider">View plans</a>
            </div>
        </div>
        <?php else: ?>
        <ul class="space-y-3 mb-6" id="cart-list">
            <?php foreach ($cart['items'] as $item): ?>
            <li class="bg-white dark:bg-dark-surface border border-neutral-200 dark:border-dark-border p-4 flex flex-wrap items-center justify-between gap-3" data-key="<?= htmlspecialchars((string) $item['key'], ENT_QUOTES, 'UTF-8') ?>">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-olive-600 dark:text-olive-400"><?= htmlspecialchars((string) $item['type'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="font-semibold"><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="flex items-center gap-4">
                    <p class="font-mono font-bold"><?= htmlspecialchars(ab_money((float) $item['price'], 'USD'), ENT_QUOTES, 'UTF-8') ?></p>
                    <button type="button" class="text-xs font-bold uppercase tracking-wider text-red-500 hover:underline" onclick="removeCartItem('<?= htmlspecialchars((string) $item['key'], ENT_QUOTES, 'UTF-8') ?>')">Remove</button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-neutral-200 dark:border-dark-border pt-6">
            <p class="text-lg font-fancy font-extrabold">Total: <span id="cart-total"><?= htmlspecialchars(ab_money($total, 'USD'), ENT_QUOTES, 'UTF-8') ?></span></p>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="clearCart()" class="border border-neutral-300 dark:border-neutral-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider">Clear</button>
                <a href="<?= htmlspecialchars($checkoutHref, ENT_QUOTES, 'UTF-8') ?>" class="bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 px-5 py-2.5 text-xs font-bold uppercase tracking-wider">
                    <?= htmlspecialchars($checkoutLabel, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>
        <?php if (!$loggedIn): ?>
        <p class="mt-4 text-xs text-neutral-500 leading-relaxed">
            You can add items without an account. Checkout requires sign-in so we can attach services to your profile.
            <a href="<?= htmlspecialchars($signupHref, ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline">Create an account</a>
            — your cart stays in this browser after you sign in.
        </p>
        <?php else: ?>
        <p class="mt-4 text-xs text-neutral-500">
            Signed in — proceed to checkout when ready.
            <a href="<?= htmlspecialchars(ab_account_url('cart'), ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-olive-700 dark:text-olive-300 hover:underline">Open panel cart</a>
        </p>
        <?php endif; ?>
        <?php endif; ?>
    </main>
    <script>
        function removeCartItem(key) {
            fetch('api/cart', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ action: 'remove', key: key })
            }).then(r => r.json()).then(d => {
                if (d.ok) location.reload();
                else if (window.AbAlert) AbAlert.error(d.error || 'Could not remove item');
            });
        }
        function clearCart() {
            const go = () => fetch('api/cart', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'clear' })
            }).then(() => location.reload());
            if (window.AbAlert) {
                AbAlert.confirm({ title: 'Clear cart?', text: 'Remove all items?', confirmText: 'Clear', confirmDanger: true })
                    .then(ok => { if (ok) go(); });
            } else if (confirm('Clear cart?')) go();
        }
    </script>
    <?php
    $ab_cart_api = 'api/cart';
    $ab_cart_page = 'cart';
    $ab_cart_asset = '';
    require __DIR__ . '/includes/ab_cart_drawer.php';
    ?>
</body>
</html>
