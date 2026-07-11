<?php
declare(strict_types=1);
$legal_title = 'Terms of service';
$legal_slug = 'terms';
$legal_desc = 'The agreement between you and Armorbullet Host for use of our website, panel, hosting, domains, and related services.';
$legal_updated = 'July 10, 2026';
$legal_sections = [
    [
        'h' => '1. Agreement',
        'p' => 'By creating an account, placing an order, or using armorbullet.host, you agree to these Terms, our Privacy policy, Hosting agreement, Acceptable Use Policy (AUP), Data Processing Addendum (where you process personal data on our platform), Refund policy, and any plan-specific terms. If you use services on behalf of an organization, you represent that you have authority to bind it.',
    ],
    [
        'h' => '2. Services',
        'p' => 'We provide web hosting, related infrastructure, domain registration/transfer (via registrars), customer panel tools, and optional add-ons. Features may change as we improve the platform. Free trials or beta features, if offered, may be limited or withdrawn.',
    ],
    [
        'h' => '3. Accounts',
        'ul' => [
            'You must provide accurate registration and billing information.',
            'You are responsible for safeguarding credentials and all activity under your account.',
            'Notify us promptly of unauthorized access.',
            'We may suspend accounts that pose security, abuse, or billing risks.',
        ],
    ],
    [
        'h' => '4. Orders, fees, and renewals',
        'ul' => [
            'Prices are shown at checkout and may exclude taxes or registrar fees where stated.',
            'Subscriptions renew according to the selected billing cycle unless cancelled before renewal.',
            'Failed payments may result in suspension or termination after notice where practicable.',
            'Domain fees are often non-refundable once registered with a registry.',
        ],
    ],
    [
        'h' => '5. Acceptable use',
        'p' => 'You must comply with our AUP. Prohibited uses include malware, phishing, spam, unauthorized scanning, illegal content, and activities that harm our network or others. Violation may lead to suspension without refund where permitted.',
    ],
    [
        'h' => '6. Customer content',
        'p' => 'You retain ownership of content you upload. You grant us a limited license to host, back up, and process content solely to provide the services. You represent that you have rights to the content and that it does not infringe law or third-party rights.',
    ],
    [
        'h' => '7. Domains',
        'p' => 'Domain registration and transfers are subject to ICANN/registry rules and the policies of our registrar partners. WHOIS accuracy, transfer locks, and dispute processes may apply. We are not liable for registry outages or third-party domain disputes beyond our reasonable control.',
    ],
    [
        'h' => '8. Support and SLA',
        'p' => 'Support channels and response targets are described in our SLA and support documentation. We aim for high availability but do not guarantee uninterrupted service except as expressly stated in a written SLA for your plan.',
    ],
    [
        'h' => '9. Suspension and termination',
        'p' => 'You may cancel services per the Refund policy and panel tools. We may suspend or terminate for AUP breaches, non-payment, legal risk, or abuse. Upon termination, data may be deleted after a retention window; export your data before cancellation.',
    ],
    [
        'h' => '10. Disclaimers',
        'p' => 'Services are provided “as is” to the fullest extent permitted by law. We disclaim implied warranties of merchantability, fitness for a particular purpose, and non-infringement, except where such disclaimers are not allowed.',
    ],
    [
        'h' => '11. Limitation of liability',
        'p' => 'To the maximum extent permitted by law, our aggregate liability arising out of these Terms is limited to fees paid by you to us for the service giving rise to the claim in the three (3) months before the event. We are not liable for indirect, incidental, special, consequential, or punitive damages, or lost profits, data, or goodwill.',
    ],
    [
        'h' => '12. Indemnity',
        'p' => 'You will indemnify and hold us harmless from claims arising from your content, your use of the services, or your violation of these Terms or law.',
    ],
    [
        'h' => '13. Changes',
        'p' => 'We may update these Terms. Continued use after the effective date of changes constitutes acceptance where allowed. Material changes will be indicated by updating the date on this page.',
    ],
    [
        'h' => '14. Governing law',
        'p' => 'These Terms are governed by the laws applicable to Armorbullet Host’s principal place of business, without regard to conflict-of-law rules, unless mandatory consumer protections in your country require otherwise.',
    ],
    [
        'h' => '15. Contact',
        'p' => 'Legal: legal@armorbullet.host · Support: support@armorbullet.host · Web: armorbullet.host',
    ],
];
require __DIR__ . '/includes/legal_layout.php';
