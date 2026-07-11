<?php
declare(strict_types=1);
$legal_title = 'Acceptable use policy';
$legal_slug = 'aup';
$legal_desc = 'Rules for fair, lawful use of Armorbullet Host networks, servers, and services.';
$legal_updated = 'July 10, 2026';
$legal_sections = [
    [
        'h' => '1. Purpose',
        'p' => 'This Acceptable Use Policy (AUP) protects customers, the internet community, and our infrastructure. It forms part of our Terms of service.',
    ],
    [
        'h' => '2. Prohibited content and activity',
        'ul' => [
            'Illegal content or services under applicable law.',
            'Malware, ransomware, botnets, exploit kits, or command-and-control hosting.',
            'Phishing, credential theft, social engineering, or carding.',
            'Unsolicited bulk email (spam), snowshoe spam, or purchased email lists without consent.',
            'Unauthorized network scanning, port scanning, or intrusion attempts.',
            'DDoS attacks or amplification services.',
            'Open proxies, open relays, or traffic anonymization services used for abuse.',
            'Copyright or trademark infringement (including clear piracy hubs).',
            'Content that exploits minors in any form (zero tolerance).',
            'Crypto mining that degrades shared infrastructure without an authorized plan.',
            'Activities that threaten network stability or other customers’ service quality.',
        ],
    ],
    [
        'h' => '3. Resource use',
        'p' => 'Shared hosting must not monopolize CPU, RAM, I/O, or bandwidth in ways that harm neighbors. We may throttle, migrate, or require an upgrade for sustained abuse of fair use.',
    ],
    [
        'h' => '4. Security responsibilities',
        'ul' => [
            'Keep CMS, plugins, and applications patched.',
            'Use strong passwords and limit panel access.',
            'Do not host known vulnerable software without mitigation.',
            'Report compromise promptly so we can help contain incidents.',
        ],
    ],
    [
        'h' => '5. Enforcement',
        'p' => 'We may investigate reports, scan for malware indicators, and take action including warnings, content removal, traffic filtering, suspension, or termination. Emergency suspensions may occur without prior notice when risk is severe.',
    ],
    [
        'h' => '6. Reporting abuse',
        'p' => 'Report abuse to abuse@armorbullet.host with URLs, timestamps, headers, and evidence. We aim to respond to credible reports within a reasonable time.',
    ],
];
require __DIR__ . '/includes/legal_layout.php';
