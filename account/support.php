<?php
declare(strict_types=1);
$ab_account_page = 'support';
$ab_account_title = 'Support tickets';
$ab_account_crumb = [['label' => 'Support']];
$section_heading = 'Support tickets';
$section_text = 'Open tickets for billing, hosting, or technical issues. Our team replies here.';
$section_cards = [
    ['title' => 'Knowledge base', 'desc' => 'Guides and common fixes.', 'href' => 'support-kb'],
];
$section_empty_title = 'No open tickets';
$section_empty_text = 'When you need help, open a ticket and track replies in this inbox.';
$section_cta_href = 'mailto:support@armorbullet.host';
$section_cta_label = 'Email support';
require __DIR__ . '/_section.php';
