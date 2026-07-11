<?php
declare(strict_types=1);
$legal_title = 'Service level agreement';
$legal_slug = 'sla';
$legal_desc = 'Availability targets and support expectations for Armorbullet Host services.';
$legal_updated = 'July 10, 2026';
$legal_sections = [
    [
        'h' => '1. Scope',
        'p' => 'This SLA describes network and infrastructure availability goals for paid hosting plans. It does not cover customer applications, third-party DNS/CDN, local ISP issues, or force majeure events.',
    ],
    [
        'h' => '2. Availability target',
        'p' => 'We target 99.9% monthly network uptime for core shared hosting connectivity, excluding scheduled maintenance announced in advance when practicable. Enterprise or dedicated plans may specify different targets in writing.',
    ],
    [
        'h' => '3. Maintenance',
        'p' => 'We may perform planned maintenance. We aim to notify customers of disruptive windows via email or panel notices. Emergency maintenance may occur without notice to protect security or stability.',
    ],
    [
        'h' => '4. Support response',
        'ul' => [
            'Critical (service down for multiple customers): best-effort rapid response 24/7.',
            'High (single customer outage): target first response within a few hours.',
            'Normal (how-to, billing): target first response within one business day.',
        ],
        'p' => 'Targets are goals, not guaranteed response times, unless your plan includes a written premium support addendum.',
    ],
    [
        'h' => '5. Service credits',
        'p' => 'If we fail the stated availability target due to our infrastructure fault, eligible customers may request a service credit by opening a ticket within 15 days of the incident, with evidence and impact window. Credits are calculated as a portion of the monthly fee for the affected service and are the sole remedy under this SLA. Credits are not cash refunds and exclude domain-only products.',
    ],
    [
        'h' => '6. Exclusions',
        'ul' => [
            'Customer misconfiguration, compromised sites, or resource overuse.',
            'Upstream transit, registry, or third-party provider failures outside our control.',
            'DDoS events mitigated in good faith or requiring traffic blackholing.',
            'Beta, free, or promotional services.',
        ],
    ],
];
require __DIR__ . '/includes/legal_layout.php';
