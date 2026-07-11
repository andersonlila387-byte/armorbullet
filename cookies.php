<?php
declare(strict_types=1);
$legal_title = 'Cookie policy';
$legal_slug = 'cookies';
$legal_desc = 'How Armorbullet Host uses cookies and similar technologies on our sites and panel.';
$legal_updated = 'July 10, 2026';
$legal_sections = [
    [
        'h' => '1. What are cookies?',
        'p' => 'Cookies are small text files stored on your device. We also use local storage and similar technologies for sessions, preferences, and security.',
    ],
    [
        'h' => '2. Cookies we use',
        'ul' => [
            'Essential: login session, CSRF protection, shopping cart, load balancing.',
            'Preferences: theme (light/dark) stored in localStorage (ab_theme).',
            'Security: rate-limiting and fraud signals where applicable.',
            'Analytics (if enabled): aggregated traffic metrics to improve the site. We will disclose third-party analytics when activated.',
        ],
    ],
    [
        'h' => '3. Managing cookies',
        'p' => 'You can block or delete cookies in browser settings. Essential cookies are required for login, cart, and checkout; blocking them may break those features. Theme preference can be cleared by resetting site data for armorbullet.host.',
    ],
    [
        'h' => '4. Updates',
        'p' => 'We may update this policy when our tools change. Check the “Last updated” date above.',
    ],
];
require __DIR__ . '/includes/legal_layout.php';
