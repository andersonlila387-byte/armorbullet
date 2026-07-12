<?php
/**
 * Account panel bootstrap — require at top of every account page.
 * Set $ab_account_page before including layout (e.g. 'home', 'hosting', 'domains').
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_once dirname(__DIR__) . '/includes/invoices.php';
require_once dirname(__DIR__) . '/includes/chat.php';
require_once dirname(__DIR__) . '/includes/ab_alert.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';

// Redirect to login with return URL if session expired
ab_require_customer();
$customer = ab_customer();
if (!$customer) {
    ab_set_intended_url((string) ($_SERVER['REQUEST_URI'] ?? ab_account_url()));
    header('Location: ' . ab_auth_url('login') . '?redirect=' . rawurlencode(ab_safe_return_url(
        (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ab_account_url()
    )));
    exit;
}
// Session cart works for logged-in users (same browser session)
ab_cart_boot();

// Welcome notification once per account (if empty inbox)
try {
    $cid = (int) $customer['id'];
    ab_notif_ensure_table();
    ab_invoice_ensure_tables();
    if (ab_notif_list($cid, 1) === []) {
        ab_notify(
            $cid,
            'Welcome to Armorbullet Host',
            'Your panel is ready. Register a domain, pick a plan, and check out from your cart to generate invoices.',
            'welcome',
            'domains-register'
        );
    }
} catch (Throwable $e) {
    // non-fatal
}

$ab_account_page = $ab_account_page ?? 'home';
$ab_account_title = $ab_account_title ?? 'Dashboard';
$ab_account_crumb = $ab_account_crumb ?? [];

/** @return list<array<string,mixed>> */
function ab_account_nav(): array
{
    return [
        [
            'id' => 'home',
            'label' => 'Home',
            'icon' => '⌂',
            'href' => 'index',
        ],
        [
            'id' => 'hosting',
            'label' => 'Hosting',
            'icon' => '▣',
            'children' => [
                ['id' => 'hosting', 'label' => 'Overview', 'href' => 'hosting'],
                ['id' => 'hosting-websites', 'label' => 'Websites', 'href' => 'hosting-websites'],
                ['id' => 'hosting-subdomains', 'label' => 'Subdomains', 'href' => 'hosting-subdomains'],
                ['id' => 'hosting-wordpress', 'label' => 'WordPress', 'href' => 'hosting-wordpress'],
                ['id' => 'hosting-databases', 'label' => 'Databases', 'href' => 'hosting-databases'],
                ['id' => 'hosting-files', 'label' => 'File manager', 'href' => 'hosting-files'],
                ['id' => 'hosting-backups', 'label' => 'Backups', 'href' => 'hosting-backups'],
                ['id' => 'hosting-ssl', 'label' => 'SSL certificates', 'href' => 'hosting-ssl'],
                ['id' => 'hosting-ssh', 'label' => 'SSH access', 'href' => 'hosting-ssh'],
                ['id' => 'hosting-cron', 'label' => 'Cron jobs', 'href' => 'hosting-cron'],
            ],
        ],
        [
            'id' => 'domains',
            'label' => 'Domains',
            'icon' => '◎',
            'children' => [
                ['id' => 'domains', 'label' => 'My domains', 'href' => 'domains'],
                ['id' => 'domains-register', 'label' => 'Register domain', 'href' => 'domains-register'],
                ['id' => 'domains-transfer', 'label' => 'Transfer domain', 'href' => 'domains-transfer'],
                ['id' => 'domains-dns', 'label' => 'DNS management', 'href' => 'domains-dns'],
            ],
        ],
        [
            'id' => 'emails',
            'label' => 'Emails',
            'icon' => '✉',
            'children' => [
                ['id' => 'emails', 'label' => 'Email accounts', 'href' => 'emails'],
                ['id' => 'emails-forwarders', 'label' => 'Forwarders', 'href' => 'emails-forwarders'],
            ],
        ],
        [
            'id' => 'vps',
            'label' => 'VPS',
            'icon' => '⬡',
            'children' => [
                ['id' => 'vps', 'label' => 'Overview', 'href' => 'vps'],
            ],
        ],
        [
            'id' => 'billing',
            'label' => 'Billing',
            'icon' => '◈',
            'children' => [
                ['id' => 'billing', 'label' => 'Subscriptions', 'href' => 'billing'],
                ['id' => 'pricing', 'label' => 'Plans & pricing', 'href' => 'pricing'],
                ['id' => 'billing-invoices', 'label' => 'Invoices', 'href' => 'billing-invoices'],
                ['id' => 'wallet', 'label' => 'Wallet', 'href' => 'wallet'],
            ],
        ],
        [
            'id' => 'notifications',
            'label' => 'Notifications',
            'icon' => '🔔',
            'href' => 'notifications',
        ],
        [
            'id' => 'chat',
            'label' => 'Live chat',
            'icon' => '💬',
            'href' => 'chat',
        ],
        [
            'id' => 'support',
            'label' => 'Support',
            'icon' => '?',
            'children' => [
                ['id' => 'support', 'label' => 'Tickets', 'href' => 'support'],
                ['id' => 'support-kb', 'label' => 'Knowledge base', 'href' => 'support-kb'],
            ],
        ],
        [
            'id' => 'settings',
            'label' => 'Account',
            'icon' => '⚙',
            'children' => [
                ['id' => 'profile', 'label' => 'Profile', 'href' => 'profile'],
                ['id' => 'password', 'label' => 'Password & security', 'href' => 'password'],
            ],
        ],
    ];
}

function ab_account_nav_open(string $page, array $item): bool
{
    if (($item['id'] ?? '') === $page) {
        return true;
    }
    foreach ($item['children'] ?? [] as $child) {
        if (($child['id'] ?? '') === $page) {
            return true;
        }
    }
    // group prefix match e.g. hosting-websites opens hosting
    $gid = (string) ($item['id'] ?? '');
    if ($gid !== '' && str_starts_with($page, $gid . '-')) {
        return true;
    }
    return false;
}

function ab_account_nav_active(string $page, string $id): bool
{
    return $page === $id;
}

/**
 * Shared empty-state / coming-soon panel.
 */
function ab_account_empty(string $title, string $text, string $ctaHref = '', string $ctaLabel = ''): void
{
    ?>
    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-8 sm:p-12 text-center max-w-xl mx-auto">
        <div class="w-14 h-14 mx-auto mb-4 rounded-[5px] bg-[#F4F5F7] dark:bg-dark flex items-center justify-center text-2xl text-brand-500 dark:text-brand-300">◇</div>
        <h2 class="font-fancy font-extrabold text-xl text-neutral-900 dark:text-white tracking-tight mb-2"><?= ab_h($title) ?></h2>
        <p class="text-sm text-neutral-400 leading-relaxed mb-6"><?= ab_h($text) ?></p>
        <?php if ($ctaHref !== ''): ?>
        <a href="<?= ab_h($ctaHref) ?>"
            class="inline-flex items-center gap-2 rounded-[5px] bg-brand-500 hover:bg-brand-600 text-white dark:bg-brand-100 dark:text-brand-950 dark:hover:bg-white font-bold text-xs uppercase tracking-wider px-5 py-3 hover:opacity-90 transition-opacity">
            <?= ab_h($ctaLabel ?: 'Continue') ?> <span>→</span>
        </a>
        <?php endif; ?>
    </div>
    <?php
}
