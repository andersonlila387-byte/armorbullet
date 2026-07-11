<?php
declare(strict_types=1);
$legal_title = 'About us';
$legal_slug = 'about';
$legal_desc = 'Who we are and what Armorbullet Host stands for.';
$legal_updated = 'July 10, 2026';
$legal_sections = [
    [
        'h' => 'Bulletproof hosting, built for builders',
        'p' => [
            'Armorbullet Host delivers hosting, domains, and infrastructure with a focus on clarity, security defaults, and multi-gateway payments that match how real teams pay.',
            'We combine a modern customer panel with registrar-backed domains and practical ops: SSL, backups, DNS, and support that treats you like a human—not a ticket number.',
        ],
    ],
    [
        'h' => 'What we offer',
        'ul' => [
            'Web hosting plans with transparent pricing.',
            'Domain search, registration, and transfer workflows (via registrar partners).',
            'Customer dashboard for hosting, email, billing, and support.',
            'Payment options including cards, local rails, and crypto where enabled.',
        ],
    ],
    [
        'h' => 'Our principles',
        'ul' => [
            'No fake “free forever” hosting claims.',
            'Security and privacy treated as product features, not afterthoughts.',
            'Honest availability and refund language.',
            'Build in the open with policies you can actually read.',
        ],
    ],
    [
        'h' => 'Get in touch',
        'p' => 'Sales & support: support@armorbullet.host · Legal: legal@armorbullet.host · Web: armorbullet.host',
    ],
];
require __DIR__ . '/includes/legal_layout.php';
