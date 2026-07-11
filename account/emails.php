<?php
declare(strict_types=1);
$ab_account_page = 'emails';
$ab_account_title = 'Email accounts';
$ab_account_crumb = [['label' => 'Emails']];
$section_heading = 'Email accounts';
$section_text = 'Create professional mailboxes on your domains — webmail, IMAP, and SMTP.';
$section_cards = [
    ['title' => 'Forwarders', 'desc' => 'Route mail to another address.', 'href' => 'emails-forwarders'],
];
$section_empty_title = 'No email accounts';
$section_empty_text = 'Email needs a domain and hosting mail slots. Create mailboxes once both are ready.';
$section_cta_href = 'domains';
$section_cta_label = 'Go to domains';
require __DIR__ . '/_section.php';
